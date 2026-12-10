<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

// CONTROLLER: modulul "Echipamente" al administratorului de mentenanta.
// Arata TOATE echipamentele, cu culoarea starii lor. De aici administratorul:
//  - vede sesizarile deschise si poate prelua o sesizare (preluarea/pauza/reparatul se fac prin SesizariController);
//  - schimba mecanicul responsabil de o interventie (predare);
//  - seteaza prioritatea si daca echipamentul este activ;
//  - deschide istoricul echipamentului.
// Stadiul "repaus" = interventie finalizata, dar operatorul nu a confirmat inca reluarea activitatii
// (sesizare.reluata_la este NULL; o confirma pagina "Reluarea activitatii" a operatorului).
class EchipamenteController extends Controller
{
    public function afiseaza(Request $request): View
    {
        return view('echipamente.echipamente', [
            'utilizator' => $request->user()->date(),
        ]);
    }

    public function date(Request $request): JsonResponse
    {
        try {
            $idCurent = (int) $request->user()->id_utilizator;
            $esteMecanic = $this->esteMecanic($request);

            $echipamente = DB::table('echipament')
                ->orderBy('prioritate')
                ->orderBy('denumire')
                ->get(['id_echipament', 'cod', 'denumire', 'hala', 'prioritate', 'scos_din_functiune']);

            $deschise = DB::select("
                SELECT s.id_sesizare, s.id_echipament, s.descriere_problema, s.raportata_la,
                       i.id_interventie, i.stare AS stare_interventie, i.id_mecanic,
                       i.preluata_la, u.nume_complet AS responsabil,
                       (SELECT h.inregistrat_la FROM istoric_interventie h
                         WHERE h.id_interventie = i.id_interventie
                         ORDER BY h.id_eveniment DESC LIMIT 1) AS ultim_eveniment_la,
                       (SELECT h.observatii FROM istoric_interventie h
                         WHERE h.id_interventie = i.id_interventie
                         ORDER BY h.id_eveniment DESC LIMIT 1) AS ultim_observatii,
                       o.oprita_la, o.reluata_la,
                       TIMESTAMPDIFF(MINUTE, o.oprita_la, COALESCE(o.reluata_la, NOW())) AS minute_oprire
                FROM sesizare s
                LEFT JOIN interventie i ON i.id_sesizare = s.id_sesizare
                LEFT JOIN utilizator u ON u.id_utilizator = i.id_mecanic
                LEFT JOIN oprire o ON o.id_oprire = (
                    SELECT MAX(o2.id_oprire) FROM oprire o2 WHERE o2.id_sesizare = s.id_sesizare
                )
                WHERE i.id_interventie IS NULL OR i.stare <> 'finalizata'
                ORDER BY s.raportata_la ASC, s.id_sesizare ASC
            ");

            // Reparate, dar neconfirmate de operator = "in repaus".
            $reparate = DB::select("
                SELECT s.id_sesizare, s.id_echipament, i.finalizata_la
                FROM sesizare s
                JOIN interventie i ON i.id_sesizare = s.id_sesizare AND i.stare = 'finalizata'
                WHERE s.reluata_la IS NULL
                ORDER BY i.finalizata_la DESC, s.id_sesizare DESC
            ");

            $repausPeEchipament = [];

            foreach ($reparate as $r) {
                $idE = (int) $r->id_echipament;

                // Pastram cea mai recenta reparatie neconfirmata.
                if (! isset($repausPeEchipament[$idE])) {
                    $repausPeEchipament[$idE] = [
                        'id_sesizare' => (int) $r->id_sesizare,
                        'reparata_la' => $r->finalizata_la,
                    ];
                }
            }

            $dupaEchipament = [];

            foreach ($deschise as $r) {
                $dupaEchipament[(int) $r->id_echipament][] = [
                    'id' => (int) $r->id_sesizare,
                    'problema' => $r->descriere_problema,
                    'raportata_la' => $r->raportata_la,
                    'stadiu' => $r->id_interventie === null ? 'nepreluata' : $r->stare_interventie,
                    'id_responsabil' => $r->id_mecanic !== null ? (int) $r->id_mecanic : null,
                    'responsabil' => $r->responsabil,
                    'al_meu' => $r->id_mecanic !== null && (int) $r->id_mecanic === $idCurent,
                    'ultim_eveniment_la' => $r->ultim_eveniment_la,
                    'ultim_observatii' => $r->ultim_observatii,
                    'oprita_la' => $r->oprita_la,
                    'reluata_la' => $r->reluata_la,
                    'minute_oprire' => $r->minute_oprire !== null ? (int) $r->minute_oprire : null,
                ];
            }

            $rang = ['nepreluata' => 0, 'in_lucru' => 1, 'in_asteptare' => 2];
            $rezultat = [];

            foreach ($echipamente as $e) {
                $sesizari = $dupaEchipament[(int) $e->id_echipament] ?? [];
                $repaus = $repausPeEchipament[(int) $e->id_echipament] ?? null;
                $stadiu = 'functioneaza';

                foreach ($sesizari as $s) {
                    if ($stadiu === 'functioneaza' || $rang[$s['stadiu']] < $rang[$stadiu]) {
                        $stadiu = $s['stadiu'];
                    }
                }

                // Sesizarile deschise au prioritate; "repaus" apare doar daca nu mai e nimic deschis.
                if ($stadiu === 'functioneaza' && $repaus !== null) {
                    $stadiu = 'repaus';
                }

                $activ = (int) $e->scos_din_functiune === 0;

                $rezultat[] = [
                    'id' => (int) $e->id_echipament,
                    'cod' => $e->cod !== null && $e->cod !== '' ? $e->cod : $e->denumire,
                    'denumire' => $e->denumire,
                    'hala' => $e->hala,
                    'prioritate' => (int) $e->prioritate,
                    'activ' => $activ,
                    'stadiu' => $activ ? $stadiu : 'inactiv',
                    'repaus' => $repaus,
                    'sesizari' => $sesizari,
                ];
            }

            // Mecanicii (si administratorii de mentenanta, care lucreaza ca mecanici) cui li se poate preda o interventie.
            $mecanici = $esteMecanic
                ? []
                : DB::select("
                    SELECT u.id_utilizator AS id, u.nume_complet AS nume
                    FROM utilizator u
                    JOIN rol r ON r.id_rol = u.id_rol
                    WHERE u.activ = 1
                      AND (LOWER(r.denumire) = 'mecanic'
                           OR (LOWER(r.denumire) = 'administrator_departament' AND u.departament = 'Mentenanță'))
                    ORDER BY u.nume_complet
                ");

            return response()
                ->json([
                    'succes' => true,
                    'este_mecanic' => $esteMecanic,
                    'echipamente' => $rezultat,
                    'mecanici' => array_map(fn ($m) => ['id' => (int) $m->id, 'nume' => $m->nume], $mecanici),
                ])
                ->header('Cache-Control', 'no-store');
        } catch (Throwable $e) {
            report($e);

            // In modul debug (local) vezi motivul exact direct in pagina.
            return $this->eroare(500, config('app.debug') ? 'Eroare server: ' . $e->getMessage() : 'Datele nu au putut fi încărcate.');
        }
    }

    // Seteaza prioritatea si daca echipamentul este activ.
    public function actualizeaza(Request $request): JsonResponse
    {
        if ($this->esteMecanic($request)) {
            return $this->eroare(403, 'Nu ai dreptul să modifici echipamentele.');
        }

        $validator = Validator::make($request->all(), [
            'id_echipament' => ['required', 'integer', 'min:1'],
            'prioritate' => ['required', 'integer', 'between:1,3'],
            'activ' => ['required', 'boolean'],
        ], [
            'required' => 'Cererea nu este completă.',
            'integer' => 'Valoarea trimisă nu este validă.',
            'between' => 'Prioritatea trebuie să fie 1, 2 sau 3.',
            'boolean' => 'Valoarea trimisă nu este validă.',
        ]);

        if ($validator->fails()) {
            return $this->eroare(422, $validator->errors()->first());
        }

        $id = (int) $request->input('id_echipament');
        $activ = $request->boolean('activ');

        $echipament = DB::table('echipament')->where('id_echipament', $id)->first();

        if ($echipament === null) {
            return $this->eroare(404, 'Echipamentul nu mai există.');
        }

        $dejaActiv = (int) $echipament->scos_din_functiune === 0;

        DB::table('echipament')->where('id_echipament', $id)->update([
            'prioritate' => (int) $request->input('prioritate'),
            'scos_din_functiune' => $activ ? 0 : 1,
            'scos_la' => $activ ? null : ($dejaActiv ? now() : $echipament->scos_la),
            'motiv_scoatere' => null,
        ]);

        return response()->json([
            'succes' => true,
            'mesaj' => "{$echipament->denumire}: modificările au fost salvate.",
        ]);
    }

    // Schimba mecanicul responsabil de o interventie. Se salveaza in istoric ca "predare".
    public function preda(Request $request): JsonResponse
    {
        if ($this->esteMecanic($request)) {
            return $this->eroare(403, 'Nu ai dreptul să schimbi responsabilul.');
        }

        $validator = Validator::make($request->all(), [
            'id_sesizare' => ['required', 'integer', 'min:1'],
            'id_mecanic_nou' => ['required', 'integer', 'min:1'],
            'motiv' => ['nullable', 'string', 'max:255'],
        ], [
            'required' => 'Alege mecanicul căruia îi predai intervenția.',
            'integer' => 'Cererea nu este validă.',
            'max' => 'Motivul poate avea cel mult 255 de caractere.',
        ]);

        if ($validator->fails()) {
            return $this->eroare(422, $validator->errors()->first());
        }

        $idSesizare = (int) $request->input('id_sesizare');
        $idNou = (int) $request->input('id_mecanic_nou');
        $motiv = trim((string) $request->input('motiv', ''));
        $idAutor = (int) $request->user()->id_utilizator;
        $numeNou = '';

        try {
            DB::transaction(function () use ($idSesizare, $idNou, $motiv, $idAutor, &$numeNou) {
                $interventie = DB::table('interventie')->where('id_sesizare', $idSesizare)->lockForUpdate()->first();

                if ($interventie === null) {
                    throw new RuntimeException('Sesizarea nu a fost încă preluată. Poți să o preiei tu.');
                }

                if ($interventie->stare === 'finalizata') {
                    throw new RuntimeException('Intervenția este deja finalizată.');
                }

                if ((int) $interventie->id_mecanic === $idNou) {
                    throw new RuntimeException('Mecanicul ales este deja responsabil de această intervenție.');
                }

                $nou = DB::selectOne("
                    SELECT u.id_utilizator, u.nume_complet
                    FROM utilizator u
                    JOIN rol r ON r.id_rol = u.id_rol
                    WHERE u.id_utilizator = ? AND u.activ = 1
                      AND (LOWER(r.denumire) = 'mecanic'
                           OR (LOWER(r.denumire) = 'administrator_departament' AND u.departament = 'Mentenanță'))
                ", [$idNou]);

                if ($nou === null) {
                    throw new RuntimeException('Mecanicul ales nu este valid sau contul este dezactivat.');
                }

                $numeNou = $nou->nume_complet;

                DB::table('interventie')
                    ->where('id_interventie', $interventie->id_interventie)
                    ->update(['id_mecanic' => $idNou]);

                DB::table('istoric_interventie')->insert([
                    'id_interventie' => $interventie->id_interventie,
                    'id_autor' => $idAutor,
                    'tip_eveniment' => 'predare',
                    'id_mecanic_vechi' => $interventie->id_mecanic,
                    'id_mecanic_nou' => $idNou,
                    'observatii' => $motiv !== '' ? $motiv : null,
                ]);
            });
        } catch (RuntimeException $e) {
            return $this->eroare(422, $e->getMessage());
        }

        return response()->json([
            'succes' => true,
            'mesaj' => "Sesizarea #{$idSesizare} a fost predată lui {$numeNou}.",
        ]);
    }

    private function esteMecanic(Request $request): bool
    {
        return ($request->user()?->date()['rol'] ?? '') === 'mecanic';
    }

    private function eroare(int $cod, string $mesaj): JsonResponse
    {
        return response()->json(['succes' => false, 'mesaj' => $mesaj], $cod);
    }
}