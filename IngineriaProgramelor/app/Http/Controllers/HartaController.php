<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// CONTROLLER: harta halei, doar vizuala, afisata pe monitor.
class HartaController extends Controller
{
    public function afiseaza(): View
    {
        return view('harta.harta');
    }

    // Starea fiecarui utilaj, pentru actualizarea automata a hartii (in ordinea prioritatii):
    //   rosu       = oprire neinchisa, comanda in executie inainte de oprire,
    //                necesita reparatie si nicio interventie preluata
    //   portocaliu = sesizare raportata de operator, inca nepreluata (fara conditiile pentru rosu)
    //   galben     = interventie in lucru
    //   mov        = interventie in asteptare (de exemplu, lipseste o piesa)
    //   albastru   = reparat (interventie finalizata), dar operatorul nu a confirmat reluarea activitatii
    //   verde      = in rest
    // Echipamentele inactive (scoase din functiune) nu sunt trimise: harta le arata ca "necunoscut".
    public function date(): JsonResponse
    {
        $randuri = DB::select("
            SELECT e.cod,
                CASE
                    WHEN EXISTS (
                        SELECT 1
                        FROM sesizare s
                        JOIN oprire o ON o.id_sesizare = s.id_sesizare
                        LEFT JOIN interventie i ON i.id_sesizare = s.id_sesizare
                        WHERE s.id_echipament = e.id_echipament
                          AND o.reluata_la IS NULL
                          AND o.executa_comanda_inainte = 1
                          AND o.necesita_reparatie = 1
                          AND i.id_interventie IS NULL
                    ) THEN 'rosu'
                    WHEN EXISTS (
                        SELECT 1
                        FROM sesizare s
                        LEFT JOIN interventie i ON i.id_sesizare = s.id_sesizare
                        WHERE s.id_echipament = e.id_echipament
                          AND i.id_interventie IS NULL
                    ) THEN 'portocaliu'
                    WHEN EXISTS (
                        SELECT 1
                        FROM sesizare s
                        JOIN interventie i ON i.id_sesizare = s.id_sesizare
                        WHERE s.id_echipament = e.id_echipament
                          AND i.stare = 'in_lucru'
                    ) THEN 'galben'
                    WHEN EXISTS (
                        SELECT 1
                        FROM sesizare s
                        JOIN interventie i ON i.id_sesizare = s.id_sesizare
                        WHERE s.id_echipament = e.id_echipament
                          AND i.stare = 'in_asteptare'
                    ) THEN 'mov'
                    WHEN EXISTS (
                        SELECT 1
                        FROM sesizare s
                        JOIN interventie i ON i.id_sesizare = s.id_sesizare
                        WHERE s.id_echipament = e.id_echipament
                          AND i.stare = 'finalizata'
                          AND s.reluata_la IS NULL
                    ) THEN 'albastru'
                    ELSE 'verde'
                END AS stare
            FROM echipament e
            WHERE e.cod IS NOT NULL
              AND e.scos_din_functiune = 0
            ORDER BY e.id_echipament
        ");

        $utilaje = array_map(fn ($rand) => [
            'cod' => $rand->cod,
            'stare' => $rand->stare,
        ], $randuri);

        return response()
            ->json([
                'succes' => true,
                'actualizat' => now('Europe/Bucharest')->format('H:i:s'),
                'utilaje' => $utilaje,
            ])
            ->header('Cache-Control', 'no-store');
    }
}