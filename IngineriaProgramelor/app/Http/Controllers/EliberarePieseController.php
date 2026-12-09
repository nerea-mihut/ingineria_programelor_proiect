<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use RuntimeException;

// CONTROLLER: eliberarea pieselor de catre mecanic (RF-007, RF-009, RF-010 din SRS).
// Mecanicul alege doar dintre interventiile LUI deschise, vede doar stocul utilizabil
// si nu poate modifica direct cantitatile: orice scadere este o miscare de tip "eliberare",
// legata de interventie, scrisa in aceeasi tranzactie cu scaderea cantitatii.
class EliberarePieseController extends Controller
{
    private const MESAJE = [
        'required' => 'Completează câmpul „:attribute”.',
        'integer' => 'Câmpul „:attribute” trebuie să fie un număr întreg.',
        'min' => 'Valoarea din „:attribute” este prea mică.',
        'max' => 'Valoarea din „:attribute” depășește limita permisă.',
        'string' => 'Valoarea din „:attribute” nu este validă.',
    ];

    private const NUME_CAMPURI = [
        'id_interventie' => 'echipament',
        'id_stoc' => 'piesă',
        'cantitate' => 'număr de piese',
        'observatii' => 'observații',
    ];

    public function afiseaza(Request $request): View
    {
        return view('eliberare.eliberare', ['utilizator' => $request->user()->date()]);
    }

    // Intervențiile mecanicului, piesele utilizabile si ultimele lui eliberari.
    public function date(Request $request): JsonResponse
    {
        $idMecanic = (int) $request->user()->id_utilizator;

        $interventii = DB::select("
            SELECT i.id_interventie, i.stare, i.preluata_la,
                   e.denumire AS echipament, e.hala, s.descriere_problema
            FROM interventie i
            JOIN sesizare s ON s.id_sesizare = i.id_sesizare
            JOIN echipament e ON e.id_echipament = s.id_echipament
            WHERE i.id_mecanic = ? AND i.stare <> 'finalizata'
            ORDER BY i.preluata_la DESC
        ", [$idMecanic]);

        $piese = DB::select("
            SELECT sp.id_stoc, a.cod_articol, a.denumire, sp.cantitate,
                   am.hala, am.rotomat, am.raft
            FROM stoc_piesa sp
            JOIN articol a ON a.id_articol = sp.id_articol
            JOIN amplasare am ON am.id_amplasare = sp.id_amplasare
            WHERE sp.stare = 'utilizabila' AND sp.cantitate > 0 AND a.arhivat = 0
            ORDER BY a.cod_articol, am.hala, am.rotomat, am.raft
        ");

        $recente = DB::select("
            SELECT m.inregistrata_la, a.cod_articol, a.denumire, m.variatie_cantitate,
                   m.motiv, m.id_interventie, e.denumire AS echipament
            FROM miscare_stoc m
            JOIN stoc_piesa sp ON sp.id_stoc = m.id_stoc
            JOIN articol a ON a.id_articol = sp.id_articol
            LEFT JOIN interventie i ON i.id_interventie = m.id_interventie
            LEFT JOIN sesizare s ON s.id_sesizare = i.id_sesizare
            LEFT JOIN echipament e ON e.id_echipament = s.id_echipament
            WHERE m.id_utilizator = ? AND m.tip = 'eliberare'
            ORDER BY m.inregistrata_la DESC, m.id_miscare DESC
            LIMIT 10
        ", [$idMecanic]);

        return response()
            ->json([
                'succes' => true,
                'interventii' => array_map(fn ($r) => [
                    'id' => (int) $r->id_interventie,
                    'stare' => $r->stare,
                    'echipament' => $r->echipament,
                    'hala' => $r->hala,
                    'problema' => $r->descriere_problema,
                ], $interventii),
                'piese' => array_map(fn ($r) => [
                    'id_stoc' => (int) $r->id_stoc,
                    'cod' => $r->cod_articol,
                    'denumire' => $r->denumire,
                    'cantitate' => (int) $r->cantitate,
                    'hala' => $r->hala,
                    'rotomat' => $r->rotomat,
                    'raft' => $r->raft,
                ], $piese),
                'recente' => array_map(fn ($r) => [
                    'moment' => $r->inregistrata_la,
                    'cod' => $r->cod_articol,
                    'denumire' => $r->denumire,
                    'cantitate' => -((int) $r->variatie_cantitate),
                    'motiv' => $r->motiv,
                    'interventie' => $r->id_interventie !== null ? (int) $r->id_interventie : null,
                    'echipament' => $r->echipament,
                ], $recente),
            ])
            ->header('Cache-Control', 'no-store');
    }

    // Elibereaza piese din stocul utilizabil pentru o interventie a mecanicului curent.
    public function elibereaza(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'id_interventie' => ['required', 'integer', 'min:1'],
            'id_stoc' => ['required', 'integer', 'min:1'],
            'cantitate' => ['required', 'integer', 'min:1', 'max:100000'],
            'observatii' => ['required', 'string', 'max:255'],
        ], self::MESAJE, self::NUME_CAMPURI);

        if ($validator->fails()) {
            return $this->eroare(422, $validator->errors()->first());
        }

        $idMecanic = (int) $request->user()->id_utilizator;
        $idInterventie = (int) $request->input('id_interventie');
        $idStoc = (int) $request->input('id_stoc');
        $cantitate = (int) $request->input('cantitate');
        $observatii = trim((string) $request->input('observatii'));

        if ($observatii === '') {
            return $this->eroare(422, 'Completează câmpul „observații”.');
        }

        $rest = 0;

        try {
            DB::transaction(function () use ($idMecanic, $idInterventie, $idStoc, $cantitate, $observatii, &$rest) {
                // Doar interventiile mecanicului curent, neterminate.
                $interventie = DB::table('interventie')
                    ->where('id_interventie', $idInterventie)
                    ->where('id_mecanic', $idMecanic)
                    ->where('stare', '<>', 'finalizata')
                    ->lockForUpdate()
                    ->first();

                if ($interventie === null) {
                    throw new RuntimeException('Intervenția aleasă nu este a ta sau este deja finalizată.');
                }

                // Doar stoc utilizabil, blocat pe rand ca doua cereri simultane sa nu scada sub zero.
                $stoc = DB::table('stoc_piesa')
                    ->where('id_stoc', $idStoc)
                    ->where('stare', 'utilizabila')
                    ->lockForUpdate()
                    ->first();

                if ($stoc === null) {
                    throw new RuntimeException('Poziția aleasă nu este disponibilă pentru eliberare.');
                }

                $arhivat = DB::table('articol')->where('id_articol', $stoc->id_articol)->value('arhivat');

                if ((int) $arhivat === 1) {
                    throw new RuntimeException('Piesa aleasă este arhivată.');
                }

                if ((int) $stoc->cantitate < $cantitate) {
                    throw new RuntimeException('Stoc insuficient. Disponibil: ' . (int) $stoc->cantitate . ' buc.');
                }

                DB::table('stoc_piesa')->where('id_stoc', $idStoc)->decrement('cantitate', $cantitate);

                DB::table('miscare_stoc')->insert([
                    'id_stoc' => $idStoc,
                    'id_utilizator' => $idMecanic,
                    'id_interventie' => $idInterventie,
                    'tip' => 'eliberare',
                    'variatie_cantitate' => -$cantitate,
                    'motiv' => $observatii,
                ]);

                $rest = (int) $stoc->cantitate - $cantitate;
            });
        } catch (RuntimeException $e) {
            return $this->eroare(422, $e->getMessage());
        }

        return response()->json([
            'succes' => true,
            'mesaj' => "Eliberat: {$cantitate} buc. pentru intervenția #{$idInterventie}. Au rămas {$rest} buc. în această poziție.",
        ]);
    }

    private function eroare(int $cod, string $mesaj): JsonResponse
    {
        return response()->json(['succes' => false, 'mesaj' => $mesaj], $cod);
    }
}
