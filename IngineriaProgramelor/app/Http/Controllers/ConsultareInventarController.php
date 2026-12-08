<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

// CONTROLLER: consultarea inventarului si eliberarea pieselor utilizabile de catre mecanici
class ConsultareInventarController extends Controller
{
    private const MESAJE = [
        'required' => 'Completează câmpul „:attribute”.',
        'string' => 'Valoarea din „:attribute” nu este validă.',
        'max' => 'Valoarea din „:attribute” depășește limita permisă.',
        'min' => 'Cantitatea trebuie să fie cel puțin 1.',
        'integer' => 'Câmpul „:attribute” trebuie să fie un număr întreg.',
        'exists' => 'Elementul ales nu există.',
    ];

    private const NUME_CAMPURI = [
        'id_articol' => 'piesă',
        'id_stoc' => 'poziție',
        'cantitate' => 'cantitate',
        'motiv' => 'motiv',
    ];

    public function afiseaza(Request $request): View
    {
        return view('inventar.consultare', ['utilizator' => $request->user()->date()]);
    }

    // Lista pieselor active, cu cantitatea utilizabila si pozitiile in care sunt disponibile.
    public function date(): JsonResponse
    {
        $articole = DB::select("
            SELECT a.id_articol, a.cod_articol, a.denumire, a.producator, a.categorie,
                   a.prag_minim,
                   COALESCE(SUM(CASE WHEN sp.stare = 'utilizabila' THEN sp.cantitate END), 0) AS utilizabil
            FROM articol a
            LEFT JOIN stoc_piesa sp ON sp.id_articol = a.id_articol
            WHERE a.arhivat = 0
            GROUP BY a.id_articol, a.cod_articol, a.denumire, a.producator, a.categorie,
                     a.prag_minim
            ORDER BY a.cod_articol
        ");

        $pozitiiBrute = DB::select("
            SELECT sp.id_stoc, sp.id_articol, sp.cantitate, am.hala, am.rotomat, am.raft
            FROM stoc_piesa sp
            JOIN amplasare am ON am.id_amplasare = sp.id_amplasare
            JOIN articol a ON a.id_articol = sp.id_articol
            WHERE a.arhivat = 0
              AND sp.stare = 'utilizabila'
              AND sp.cantitate > 0
            ORDER BY am.hala, am.rotomat, am.raft
        ");

        $pozitii = [];

        foreach ($pozitiiBrute as $p) {
            $pozitii[$p->id_articol][] = [
                'id_stoc' => (int) $p->id_stoc,
                'hala' => $p->hala,
                'rotomat' => $p->rotomat,
                'raft' => $p->raft,
                'cantitate' => (int) $p->cantitate,
            ];
        }

        $rezultat = array_map(function ($a) use ($pozitii) {
            return [
                'id' => (int) $a->id_articol,
                'cod' => $a->cod_articol,
                'denumire' => $a->denumire,
                'producator' => $a->producator,
                'categorie' => $a->categorie,
                'prag_minim' => (int) $a->prag_minim,
                'utilizabil' => (int) $a->utilizabil,
                'pozitii' => $pozitii[$a->id_articol] ?? [],
            ];
        }, $articole);

        return response()
            ->json([
                'succes' => true,
                'articole' => $rezultat,
            ])
            ->header('Cache-Control', 'no-store');
    }

    // Scade cantitatea din pozitia utilizabila aleasa si salveaza miscarea in istoricul "miscare_stoc".
    public function elibereaza(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'id_articol' => ['required', 'integer', Rule::exists('articol', 'id_articol')],
            'id_stoc' => ['required', 'integer'],
            'cantitate' => ['required', 'integer', 'min:1', 'max:1000000'],
            'motiv' => ['required', 'string', 'max:255'],
        ], self::MESAJE, self::NUME_CAMPURI);

        if ($validator->fails()) {
            return $this->raspundeEroare(422, $validator->errors()->first());
        }

        $idArticol = (int) $request->input('id_articol');
        $idStoc = (int) $request->input('id_stoc');
        $cantitate = (int) $request->input('cantitate');
        $motiv = trim((string) $request->input('motiv'));

        if ($motiv === '') {
            return $this->raspundeEroare(422, 'Completează motivul eliberării piesei.');
        }

        $articol = DB::table('articol')
            ->select('arhivat')
            ->where('id_articol', $idArticol)
            ->first();

        if ($articol === null || $articol->arhivat) {
            return $this->raspundeEroare(422, 'Piesa este arhivată și nu poate fi eliberată din stoc.');
        }

        $pozitie = DB::table('stoc_piesa')
            ->select('id_stoc', 'stare')
            ->where('id_stoc', $idStoc)
            ->where('id_articol', $idArticol)
            ->first();

        if ($pozitie === null) {
            return $this->raspundeEroare(422, 'Poziția aleasă nu aparține acestei piese.');
        }

        if ($pozitie->stare !== 'utilizabila') {
            return $this->raspundeEroare(422, 'Pot fi eliberate doar piesele aflate în starea utilizabilă.');
        }

        try {
            DB::transaction(function () use ($request, $idStoc, $cantitate, $motiv) {
                $afectate = DB::table('stoc_piesa')
                    ->where('id_stoc', $idStoc)
                    ->where('stare', 'utilizabila')
                    ->where('cantitate', '>=', $cantitate)
                    ->decrement('cantitate', $cantitate);

                if ($afectate === 0) {
                    $disponibil = (int) DB::table('stoc_piesa')
                        ->where('id_stoc', $idStoc)
                        ->value('cantitate');

                    throw new RuntimeException("Stoc insuficient în această poziție. Disponibil: {$disponibil} buc.");
                }

                DB::table('miscare_stoc')->insert([
                    'id_stoc' => $idStoc,
                    'id_utilizator' => (int) $request->user()->id_utilizator,
                    'id_interventie' => null,
                    'tip' => 'eliberare',
                    'variatie_cantitate' => -$cantitate,
                    'motiv' => $motiv,
                ]);
            });
        } catch (RuntimeException $e) {
            return $this->raspundeEroare(422, $e->getMessage());
        }

        return response()->json([
            'succes' => true,
            'mesaj' => 'Eliberarea a fost înregistrată în istoric și stocul a fost actualizat.',
        ]);
    }
}