<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// CONTROLLER: consultarea inventarului de piese pentru mecanici.
// Mecanicul (si administratorul general) poate cauta piese dupa cod sau denumire
// si poate vizualiza amplasarea si cantitatea utilizabila disponibila, fara modificari de stoc.
class ConsultareInventarController extends Controller
{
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
}