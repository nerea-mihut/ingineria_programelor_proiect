<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use RuntimeException;

// CONTROLLER: operatiile pe sesizari (status echipamente).
// - Mecanicul si administratorul de mentenanta (care este si el mecanic) pot prelua o sesizare,
//   o pot pune "in asteptare" / reia lucrul si o pot marca drept reparata (cu piesele folosite).
// - Prioritatea si faptul ca un echipament este activ se seteaza in modulul "Echipamente".
class SesizariController extends Controller
{
    public function afiseaza(Request $request): View
    {
        return view('sesizari.sesizari', [
            'utilizator' => $request->user()->date(),
            // Mecanicul vede matricea de patrate, administratorul de mentenanta tabelul.
            'mecanic' => $request->route()?->getName() === 'sesizari',
        ]);
    }

    public function date(Request $request): JsonResponse
    {
        $idCurent = (int) $request->user()->id_utilizator;

        $echipamente = DB::table('echipament')
            ->where('scos_din_functiune', 0)
            ->orderBy('prioritate')
            ->orderBy('denumire')
            ->get(['id_echipament', 'denumire', 'hala', 'prioritate']);

        // Sesizarile deschise = nepreluate sau cu interventie nefinalizata.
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
                   o.oprita_la, o.reluata_la, o.necesita_reparatie,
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

        $dupaEchipament = [];

        foreach ($deschise as $r) {
            $dupaEchipament[(int) $r->id_echipament][] = [
                'id' => (int) $r->id_sesizare,
                'problema' => $r->descriere_problema,
                'raportata_la' => $r->raportata_la,
                'stadiu' => $r->id_interventie === null ? 'nepreluata' : $r->stare_interventie,
                'responsabil' => $r->responsabil,
                'al_meu' => $r->id_mecanic !== null && (int) $r->id_mecanic === $idCurent,
                'preluata_la' => $r->preluata_la,
                'ultim_eveniment_la' => $r->ultim_eveniment_la,
                'ultim_observatii' => $r->ultim_observatii,
                'oprita_la' => $r->oprita_la,
                'reluata_la' => $r->reluata_la,
                'necesita_reparatie' => $r->necesita_reparatie === null ? null : (bool) $r->necesita_reparatie,
                'minute_oprire' => $r->minute_oprire !== null ? (int) $r->minute_oprire : null,
            ];
        }

        $rang = ['nepreluata' => 0, 'in_lucru' => 1, 'in_asteptare' => 2];
        $rezultat = [];

        foreach ($echipamente as $e) {
            $sesizari = $dupaEchipament[(int) $e->id_echipament] ?? [];
            $stadiu = 'functioneaza';

            foreach ($sesizari as $s) {
                if ($stadiu === 'functioneaza' || $rang[$s['stadiu']] < $rang[$stadiu]) {
                    $stadiu = $s['stadiu'];
                }
            }

            $rezultat[] = [
                'id' => (int) $e->id_echipament,
                'cod' => $e->denumire,
                'hala' => $e->hala,
                'prioritate' => (int) $e->prioritate,
                'stadiu' => $stadiu,
                'sesizari' => $sesizari,
            ];
        }

        return response()
            ->json(['succes' => true, 'echipamente' => $rezultat])
            ->header('Cache-Control', 'no-store');
    }

    // Preia o sesizare nepreluata: se creeaza interventia si evenimentul din istoric.
    public function preia(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'id_sesizare' => ['required', 'integer', 'min:1'],
        ], [
            'required' => 'Alege sesizarea pe care o preiei.',
            'integer' => 'Sesizarea aleasă nu este validă.',
            'min' => 'Sesizarea aleasă nu este validă.',
        ]);

        if ($validator->fails()) {
            return $this->eroare(422, $validator->errors()->first());
        }

        $idSesizare = (int) $request->input('id_sesizare');
        $idMecanic = (int) $request->user()->id_utilizator;
        $idInterventie = 0;

        try {
            DB::transaction(function () use ($idSesizare, $idMecanic, &$idInterventie) {
                $sesizare = DB::table('sesizare')->where('id_sesizare', $idSesizare)->lockForUpdate()->first();

                if ($sesizare === null) {
                    throw new RuntimeException('Sesizarea nu mai există.');
                }

                if (DB::table('interventie')->where('id_sesizare', $idSesizare)->exists()) {
                    throw new RuntimeException('Sesizarea a fost deja preluată.');
                }

                $idInterventie = (int) DB::table('interventie')->insertGetId([
                    'id_sesizare' => $idSesizare,
                    'id_mecanic' => $idMecanic,
                    'stare' => 'in_lucru',
                ]);

                DB::table('istoric_interventie')->insert([
                    'id_interventie' => $idInterventie,
                    'id_autor' => $idMecanic,
                    'tip_eveniment' => 'preluare',
                    'stare_noua' => 'in_lucru',
                    'id_mecanic_nou' => $idMecanic,
                ]);
            });
        } catch (RuntimeException $e) {
            return $this->eroare(422, $e->getMessage());
        } catch (QueryException $e) {
            return $this->eroare(422, 'Sesizarea a fost deja preluată.');
        }

        return response()->json([
            'succes' => true,
            'mesaj' => "Ai preluat sesizarea #{$idSesizare}. Intervenția #{$idInterventie} este în lucru.",
        ]);
    }

    // Mecanicul responsabil pune interventia "in asteptare" (de ex. nu are piesa) sau reia lucrul.
    // Schimbarea se salveaza in istoric, in aceeasi tranzactie.
    public function schimbaStare(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'id_sesizare' => ['required', 'integer', 'min:1'],
            'stare_noua' => ['required', 'in:in_lucru,in_asteptare'],
            'motiv' => ['nullable', 'string', 'max:255'],
        ], [
            'required' => 'Cererea nu este completă.',
            'integer' => 'Sesizarea aleasă nu este validă.',
            'in' => 'Starea cerută nu este validă.',
            'max' => 'Motivul poate avea cel mult 255 de caractere.',
        ]);

        if ($validator->fails()) {
            return $this->eroare(422, $validator->errors()->first());
        }

        $idSesizare = (int) $request->input('id_sesizare');
        $stareNoua = (string) $request->input('stare_noua');
        $motiv = trim((string) $request->input('motiv', ''));
        $idUtilizator = (int) $request->user()->id_utilizator;

        if ($stareNoua === 'in_asteptare' && mb_strlen($motiv) < 3) {
            return $this->eroare(422, 'Scrie motivul pentru care pui lucrarea în așteptare (de exemplu: aștept piesa).');
        }

        try {
            DB::transaction(function () use ($idSesizare, $stareNoua, $motiv, $idUtilizator) {
                $interventie = DB::table('interventie')->where('id_sesizare', $idSesizare)->lockForUpdate()->first();

                if ($interventie === null) {
                    throw new RuntimeException('Sesizarea nu a fost încă preluată.');
                }

                if ((int) $interventie->id_mecanic !== $idUtilizator) {
                    throw new RuntimeException('Doar mecanicul care a preluat sesizarea îi poate schimba starea.');
                }

                if ($interventie->stare === 'finalizata') {
                    throw new RuntimeException('Intervenția este deja finalizată.');
                }

                if ($interventie->stare === $stareNoua) {
                    throw new RuntimeException('Intervenția este deja în această stare.');
                }

                DB::table('interventie')
                    ->where('id_interventie', $interventie->id_interventie)
                    ->update(['stare' => $stareNoua]);

                DB::table('istoric_interventie')->insert([
                    'id_interventie' => $interventie->id_interventie,
                    'id_autor' => $idUtilizator,
                    'tip_eveniment' => 'schimbare_stare',
                    'stare_veche' => $interventie->stare,
                    'stare_noua' => $stareNoua,
                    'observatii' => $motiv !== '' ? $motiv : null,
                ]);
            });
        } catch (RuntimeException $e) {
            return $this->eroare(422, $e->getMessage());
        }

        return response()->json([
            'succes' => true,
            'mesaj' => $stareNoua === 'in_asteptare'
                ? "Sesizarea #{$idSesizare} este acum în așteptare."
                : "Ai reluat lucrul la sesizarea #{$idSesizare}.",
        ]);
    }

    // Mecanicul responsabil marcheaza interventia ca finalizata (reparat) si, optional,
    // consemneaza piesele folosite: stocul scade in aceeasi tranzactie, cu miscare "eliberare".
    // Reluarea productiei ramane separata: o consemneaza operatorul.
    public function finalizeaza(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'id_sesizare' => ['required', 'integer', 'min:1'],
            'constatari' => ['nullable', 'string', 'max:2000'],
            'lucrari' => ['required', 'string', 'min:3', 'max:2000'],
            'piese' => ['nullable', 'array', 'max:30'],
            'piese.*.id_stoc' => ['required', 'integer', 'min:1'],
            'piese.*.cantitate' => ['required', 'integer', 'min:1', 'max:1000000'],
        ], [
            'lucrari.required' => 'Scrie ce lucrări ai făcut.',
            'lucrari.min' => 'Descrie pe scurt lucrările făcute.',
            'required' => 'Cererea nu este completă.',
            'integer' => 'Valorile trimise nu sunt valide.',
            'min' => 'Valorile trimise nu sunt valide.',
            'array' => 'Lista de piese nu este validă.',
            'max' => 'Textul sau lista de piese este prea lungă.',
        ]);

        if ($validator->fails()) {
            return $this->eroare(422, $validator->errors()->first());
        }

        $idSesizare = (int) $request->input('id_sesizare');
        $constatari = trim((string) $request->input('constatari', ''));
        $lucrari = trim((string) $request->input('lucrari'));
        $idUtilizator = (int) $request->user()->id_utilizator;

        // Aceeasi pozitie aleasa de doua ori se aduna.
        $piese = [];

        foreach ((array) $request->input('piese', []) as $p) {
            $idStoc = (int) $p['id_stoc'];
            $piese[$idStoc] = ($piese[$idStoc] ?? 0) + (int) $p['cantitate'];
        }

        try {
            DB::transaction(function () use ($idSesizare, $constatari, $lucrari, $idUtilizator, $piese) {
                $interventie = DB::table('interventie')->where('id_sesizare', $idSesizare)->lockForUpdate()->first();

                if ($interventie === null) {
                    throw new RuntimeException('Sesizarea nu a fost încă preluată.');
                }

                if ((int) $interventie->id_mecanic !== $idUtilizator) {
                    throw new RuntimeException('Doar mecanicul care a preluat sesizarea o poate marca drept reparată.');
                }

                if ($interventie->stare === 'finalizata') {
                    throw new RuntimeException('Intervenția este deja finalizată.');
                }

                foreach ($piese as $idStoc => $cantitate) {
                    $stoc = DB::table('stoc_piesa as sp')
                        ->join('articol as a', 'a.id_articol', '=', 'sp.id_articol')
                        ->where('sp.id_stoc', $idStoc)
                        ->lockForUpdate()
                        ->select('sp.stare', 'sp.cantitate', 'a.cod_articol', 'a.arhivat')
                        ->first();

                    if ($stoc === null) {
                        throw new RuntimeException('Una dintre pozițiile de stoc alese nu mai există.');
                    }

                    if ((int) $stoc->arhivat === 1) {
                        throw new RuntimeException("Piesa {$stoc->cod_articol} este arhivată.");
                    }

                    if ($stoc->stare !== 'utilizabila') {
                        throw new RuntimeException("Piesa {$stoc->cod_articol} nu este în stare utilizabilă.");
                    }

                    $afectate = DB::table('stoc_piesa')
                        ->where('id_stoc', $idStoc)
                        ->where('cantitate', '>=', $cantitate)
                        ->decrement('cantitate', $cantitate);

                    if ($afectate === 0) {
                        $disponibil = (int) DB::table('stoc_piesa')->where('id_stoc', $idStoc)->value('cantitate');

                        throw new RuntimeException("Stoc insuficient pentru {$stoc->cod_articol}. Disponibil: {$disponibil} buc.");
                    }

                    DB::table('miscare_stoc')->insert([
                        'id_stoc' => $idStoc,
                        'id_utilizator' => $idUtilizator,
                        'id_interventie' => $interventie->id_interventie,
                        'tip' => 'eliberare',
                        'variatie_cantitate' => -$cantitate,
                        'motiv' => "Reparație sesizarea #{$idSesizare}",
                    ]);
                }

                DB::table('interventie')
                    ->where('id_interventie', $interventie->id_interventie)
                    ->update([
                        'stare' => 'finalizata',
                        'finalizata_la' => DB::raw('CURRENT_TIMESTAMP'),
                        'constatari' => $constatari !== '' ? $constatari : null,
                        'lucrari' => $lucrari,
                    ]);

                DB::table('istoric_interventie')->insert([
                    'id_interventie' => $interventie->id_interventie,
                    'id_autor' => $idUtilizator,
                    'tip_eveniment' => 'schimbare_stare',
                    'stare_veche' => $interventie->stare,
                    'stare_noua' => 'finalizata',
                    'observatii' => 'Reparat',
                ]);
            });
        } catch (RuntimeException $e) {
            return $this->eroare(422, $e->getMessage());
        }

        $nrPiese = count($piese);

        return response()->json([
            'succes' => true,
            'mesaj' => "Sesizarea #{$idSesizare} a fost marcată ca reparată"
                . ($nrPiese > 0 ? ', iar stocul pieselor folosite a fost actualizat.' : '.'),
        ]);
    }

    // Pozitiile de stoc din care se pot folosi piese: utilizabile, nearhivate, cu cantitate.
    public function piese(): JsonResponse
    {
        $randuri = DB::select("
            SELECT sp.id_stoc, a.cod_articol, a.denumire, am.hala, am.rotomat, am.raft, sp.cantitate
            FROM stoc_piesa sp
            JOIN articol a ON a.id_articol = sp.id_articol
            JOIN amplasare am ON am.id_amplasare = sp.id_amplasare
            WHERE a.arhivat = 0 AND sp.stare = 'utilizabila' AND sp.cantitate > 0
            ORDER BY a.cod_articol, am.hala, am.rotomat, am.raft
        ");

        return response()
            ->json([
                'succes' => true,
                'piese' => array_map(fn ($r) => [
                    'id_stoc' => (int) $r->id_stoc,
                    'cod' => $r->cod_articol,
                    'denumire' => $r->denumire,
                    'locatie' => $r->hala . ' · ' . $r->rotomat . ' · ' . $r->raft,
                    'cantitate' => (int) $r->cantitate,
                ], $randuri),
            ])
            ->header('Cache-Control', 'no-store');
    }

    private function eroare(int $cod, string $mesaj): JsonResponse
    {
        return response()->json(['succes' => false, 'mesaj' => $mesaj], $cod);
    }
}