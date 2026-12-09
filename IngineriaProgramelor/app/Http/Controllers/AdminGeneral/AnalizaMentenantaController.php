<?php

namespace App\Http\Controllers\AdminGeneral;

use App\Http\Controllers\Controller;
use App\Services\AdminGeneral\AnalizaDowntimeService;
use App\Services\AdminGeneral\ExportCsvService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

// CONTROLLER: Tab 4 — Analiză Mentenanță, Downtime pe 5 momente (C-24, C-26, C-27)
// și Rapoarte operator & Opriri/Reluări (100% read-only; fără C-15).
class AnalizaMentenantaController extends Controller
{
    public function __construct(
        private readonly AnalizaDowntimeService $downtimeService,
        private readonly ExportCsvService $csvService
    ) {}

    public function date(Request $request): JsonResponse
    {
        $filtre = $this->valideazaFiltre($request);

        if ($filtre instanceof JsonResponse) {
            return $filtre;
        }

        try {
            $date = $this->downtimeService->analizaCompleta($filtre);

            return response()
                ->json(array_merge(['succes' => true], $date))
                ->header('Cache-Control', 'no-store');
        } catch (Throwable $e) {
            report($e);

            return $this->raspundeEroare(
                500,
                config('app.debug')
                    ? 'Eroare analiză mentenanță: ' . $e->getMessage()
                    : 'Analiza de mentenanță și downtime nu a putut fi încărcată.'
            );
        }
    }

    public function exportCsv(Request $request): Response
    {
        $filtre = $this->valideazaFiltre($request);

        if ($filtre instanceof JsonResponse) {
            return $filtre;
        }

        $delimitator = (string) $request->query('delimitator', ';');
        $randuri = $this->downtimeService->incarcaEvenimenteComplete($filtre);
        $generatDe = (string) ($request->user()->date()['nume'] ?? 'Administrator general');
        $numeFisier = 'raport_mentenanta_downtime_' . now()->format('Y-m-d_Hi') . '.csv';

        $rezumatFiltre = sprintf(
            'perioadă: %s → %s | hală: %s | prioritate: %s | stadiu: %s',
            $filtre['de_la'] ?: '—',
            $filtre['pana_la'] ?: '—',
            $filtre['hala'] ?: 'toate',
            $filtre['prioritate'] ? 'P' . $filtre['prioritate'] : 'toate',
            $filtre['stadiu'] ?: 'toate'
        );

        return $this->csvService->descarca($numeFisier, function ($flux, string $sep) use ($randuri, $generatDe, $rezumatFiltre) {
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Raport extins Mentenanță, Downtime (5 momente) & Rapoarte Operator M.E.S.H.']), $sep);
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Generat la', now()->format('Y-m-d H:i:s')]), $sep);
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Generat de', $generatDe]), $sep);
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Filtre', $rezumatFiltre]), $sep);
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Total înregistrări', count($randuri)]), $sep);
            fputcsv($flux, [], $sep);

            fputcsv($flux, [
                'Nr. sesizare', 'Cod echipament', 'Echipament', 'Hală', 'Prioritate',
                'Operator', 'Descriere problemă', 'Executa comandă înainte', 'Necesită reparație',
                'Stadiu', 'Mecanic responsabil', 'Toți mecanicii implicați', 'Nr. predări',
                '1. Oprit la', '2. Raportat la', '3. Preluat la', '4. Finalizat la', '5. Reluat la',
                'Faza 1 (Oprire→Raportare)', 'Faza 2 MTTA (Raportare→Preluare)',
                'MTTR brut (Preluare→Finalizare)', 'Timp în așteptare (C-24)', 'MTTR net',
                'Faza 4 (Finalizare→Reluare)', 'Downtime total (C-26)',
                'Constatări', 'Lucrări efectuate', 'Piese consumate',
            ], $sep);

            foreach ($randuri as $r) {
                $execComanda = $r['executa_comanda_inainte'] === null
                    ? ''
                    : ($r['executa_comanda_inainte'] ? 'Da' : 'Nu');
                $necRep = $r['necesita_reparatie'] === null
                    ? ''
                    : ($r['necesita_reparatie'] ? 'Da' : 'Nu');

                fputcsv($flux, $this->csvService->sanitizeazaRand([
                    $r['id_sesizare'],
                    $r['echipament_cod'],
                    $r['echipament_denumire'],
                    $r['hala'],
                    'P' . $r['prioritate'],
                    $r['operator'],
                    $r['descriere_problema'],
                    $execComanda,
                    $necRep,
                    $r['stadiu_eticheta'],
                    $r['mecanic'],
                    implode(', ', $r['mecanici_implicati']),
                    $r['nr_predari'],
                    $r['oprita_la'] ?: '',
                    $r['raportata_la'] ?: '',
                    $r['preluata_la'] ?: '',
                    $r['finalizata_la'] ?: '',
                    $r['oprita_la'] ? ($r['reluata_la'] ?: 'Încă oprit') : '',
                    AnalizaDowntimeService::formateazaSecunde($r['faza_1_raportare_sec']),
                    AnalizaDowntimeService::formateazaSecunde($r['faza_2_mtta_sec']),
                    AnalizaDowntimeService::formateazaSecunde($r['mttr_brut_sec']),
                    AnalizaDowntimeService::formateazaSecunde($r['timp_asteptare_sec']),
                    AnalizaDowntimeService::formateazaSecunde($r['mttr_net_sec']),
                    AnalizaDowntimeService::formateazaSecunde($r['faza_4_reluare_sec']),
                    AnalizaDowntimeService::formateazaSecunde($r['downtime_total_sec']),
                    $r['constatari'],
                    $r['lucrari'],
                    $r['piese_lista'],
                ]), $sep);
            }
        }, $delimitator);
    }

    private function valideazaFiltre(Request $request): array|JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'de_la' => ['nullable', 'date_format:Y-m-d'],
            'pana_la' => ['nullable', 'date_format:Y-m-d'],
            'hala' => ['nullable', 'string', 'max:100'],
            'id_echipament' => ['nullable', 'integer', 'min:1'],
            'prioritate' => ['nullable', 'integer', 'between:1,3'],
            'stadiu' => ['nullable', Rule::in(AnalizaDowntimeService::STADII_VALIDE)],
            'id_mecanic' => ['nullable', 'integer', 'min:1'],
            'id_operator' => ['nullable', 'integer', 'min:1'],
            'cautare' => ['nullable', 'string', 'max:100'],
        ], [
            'date_format' => 'Formatul datei trebuie să fie AAAA-LL-ZZ.',
            'in' => 'Stadiul selectat nu este valid.',
            'between' => 'Prioritatea trebuie să fie 1, 2 sau 3.',
        ]);

        if ($validator->fails()) {
            return $this->raspundeEroare(422, $validator->errors()->first());
        }

        $deLa = trim((string) $request->query('de_la', '')) ?: null;
        $panaLa = trim((string) $request->query('pana_la', '')) ?: null;

        if ($deLa !== null && $panaLa !== null && $panaLa < $deLa) {
            [$deLa, $panaLa] = [$panaLa, $deLa];
        }

        return [
            'de_la' => $deLa,
            'pana_la' => $panaLa,
            'hala' => trim((string) $request->query('hala', '')) ?: null,
            'id_echipament' => $request->filled('id_echipament') ? (int) $request->query('id_echipament') : null,
            'prioritate' => $request->filled('prioritate') ? (int) $request->query('prioritate') : null,
            'stadiu' => trim((string) $request->query('stadiu', '')) ?: null,
            'id_mecanic' => $request->filled('id_mecanic') ? (int) $request->query('id_mecanic') : null,
            'id_operator' => $request->filled('id_operator') ? (int) $request->query('id_operator') : null,
            'cautare' => trim((string) $request->query('cautare', '')) ?: null,
        ];
    }
}
