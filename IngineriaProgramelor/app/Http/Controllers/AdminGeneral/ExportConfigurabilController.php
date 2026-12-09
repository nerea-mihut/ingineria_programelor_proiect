<?php

namespace App\Http\Controllers\AdminGeneral;

use App\Http\Controllers\Controller;
use App\Services\AdminGeneral\ExportConfigurabilService;
use App\Services\AdminGeneral\ExportCsvService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

// CONTROLLER: Tab 6 — Export Configurabil (CSV UTF-8 BOM / JSON / Print-PDF)
// cu whitelist strict server-side pentru seturi, coloane și sortare.
class ExportConfigurabilController extends Controller
{
    public function __construct(
        private readonly ExportConfigurabilService $exportService,
        private readonly ExportCsvService $csvService
    ) {}

    public function config(): JsonResponse
    {
        try {
            $catalog = $this->exportService->catalogSeturi();
            $seturi = [];

            foreach ($catalog as $cheie => $def) {
                $coloane = [];
                foreach ($def['coloane'] as $colCheie => $colEticheta) {
                    $coloane[] = [
                        'cheie' => $colCheie,
                        'eticheta' => $colEticheta,
                        'sortabila' => isset($def['sortabile'][$colCheie]),
                    ];
                }

                $seturi[$cheie] = [
                    'cheie' => $cheie,
                    'titlu' => $def['titlu'],
                    'descriere' => $def['descriere'],
                    'filtre' => $def['filtre'],
                    'sort_implicit' => $def['sort_implicit'],
                    'coloane' => $coloane,
                ];
            }

            return response()
                ->json([
                    'succes' => true,
                    'seturi' => $seturi,
                    'optiuni' => $this->exportService->optiuniFiltre(),
                ])
                ->header('Cache-Control', 'no-store');
        } catch (Throwable $e) {
            report($e);

            return $this->raspundeEroare(500, 'Configurația de export nu a putut fi încărcată.');
        }
    }

    public function previzualizare(Request $request): JsonResponse
    {
        $parametri = $this->valideazaCerere($request);

        if ($parametri instanceof JsonResponse) {
            return $parametri;
        }

        try {
            $rezultat = $this->exportService->executa(
                $parametri['set'],
                $parametri['coloane'],
                $parametri['filtre'],
                $parametri['sort_by'],
                $parametri['sort_dir'],
                ExportConfigurabilService::LIMITA_PREVIZUALIZARE
            );

            return response()
                ->json(array_merge(['succes' => true, 'limita' => ExportConfigurabilService::LIMITA_PREVIZUALIZARE], $rezultat))
                ->header('Cache-Control', 'no-store');
        } catch (Throwable $e) {
            report($e);

            return $this->raspundeEroare(
                500,
                config('app.debug')
                    ? 'Eroare previzualizare export: ' . $e->getMessage()
                    : 'Previzualizarea nu a putut fi generată.'
            );
        }
    }

    public function descarca(Request $request): Response
    {
        $parametri = $this->valideazaCerere($request);

        if ($parametri instanceof JsonResponse) {
            return $parametri;
        }

        $format = strtolower((string) $request->query('format', 'csv'));
        if (!in_array($format, ['csv', 'json', 'print'], true)) {
            return $this->raspundeEroare(422, 'Formatul de export ales nu este suportat (permis: csv, json, print).');
        }

        $delimitator = (string) $request->query('delimitator', ';');
        $rezultat = $this->exportService->executa(
            $parametri['set'],
            $parametri['coloane'],
            $parametri['filtre'],
            $parametri['sort_by'],
            $parametri['sort_dir'],
            ExportConfigurabilService::LIMITA_EXPORT
        );

        $generatDe = (string) ($request->user()->date()['nume'] ?? 'Administrator general');
        $generatLa = now('Europe/Bucharest')->format('Y-m-d H:i:s');
        $bazaNume = 'export_' . $parametri['set'] . '_' . now()->format('Y-m-d_Hi');

        if ($format === 'json') {
            $payload = [
                'aplicatie' => 'M.E.S.H. — Centru de Comandă, Raportare & Audit',
                'set_date' => $rezultat['set'],
                'titlu' => $rezultat['titlu'],
                'generat_la' => $generatLa,
                'generat_de' => $generatDe,
                'filtre' => $rezultat['rezumat_filtre'],
                'sortare' => $rezultat['sort_by'] . ' ' . strtoupper($rezultat['sort_dir']),
                'total' => $rezultat['total'],
                'coloane' => $rezultat['coloane'],
                'randuri' => $rezultat['randuri'],
            ];

            return response(
                json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                200,
                [
                    'Content-Type' => 'application/json; charset=UTF-8',
                    'Content-Disposition' => 'attachment; filename="' . $bazaNume . '.json"',
                    'Cache-Control' => 'no-store',
                ]
            );
        }

        if ($format === 'print') {
            return response()
                ->view('admin_general.raport-print', [
                    'titlu' => $rezultat['titlu'],
                    'set' => $rezultat['set'],
                    'generatLa' => $generatLa,
                    'generatDe' => $generatDe,
                    'rezumatFiltre' => $rezultat['rezumat_filtre'],
                    'sortare' => $rezultat['sort_by'] . ' (' . strtoupper($rezultat['sort_dir']) . ')',
                    'total' => $rezultat['total'],
                    'coloane' => $rezultat['coloane'],
                    'randuri' => $rezultat['randuri'],
                ])
                ->header('Cache-Control', 'no-store');
        }

        // Format CSV UTF-8 cu BOM + protecție formula injection
        return $this->csvService->descarca($bazaNume . '.csv', function ($flux, string $sep) use ($rezultat, $generatDe, $generatLa) {
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Export configurabil M.E.S.H. — ' . $rezultat['titlu']]), $sep);
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Generat la', $generatLa]), $sep);
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Generat de', $generatDe]), $sep);
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Filtre', $rezultat['rezumat_filtre']]), $sep);
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Total înregistrări', $rezultat['total']]), $sep);
            fputcsv($flux, [], $sep);

            $antet = array_map(fn (array $c) => $c['eticheta'], $rezultat['coloane']);
            fputcsv($flux, $this->csvService->sanitizeazaRand($antet), $sep);

            foreach ($rezultat['randuri'] as $rand) {
                $valori = [];
                foreach ($rezultat['coloane'] as $c) {
                    $valori[] = $rand[$c['cheie']] ?? '';
                }
                fputcsv($flux, $this->csvService->sanitizeazaRand($valori), $sep);
            }
        }, $delimitator);
    }

    // ----- Validare strictă server-side (whitelist set, coloane, sortare, filtre) -----

    private function valideazaCerere(Request $request): array|JsonResponse
    {
        $catalog = $this->exportService->catalogSeturi();
        $seturiValide = array_keys($catalog);

        $validator = Validator::make($request->query(), [
            'set' => ['required', 'string', Rule::in($seturiValide)],
            'sort_by' => ['nullable', 'string', 'max:60'],
            'sort_dir' => ['nullable', Rule::in(['asc', 'desc', 'ASC', 'DESC'])],
            'de_la' => ['nullable', 'date_format:Y-m-d'],
            'pana_la' => ['nullable', 'date_format:Y-m-d'],
            'prioritate' => ['nullable', 'integer', 'between:1,3'],
            'id_echipament' => ['nullable', 'integer', 'min:1'],
            'id_operator' => ['nullable', 'integer', 'min:1'],
            'id_mecanic' => ['nullable', 'integer', 'min:1'],
            'id_utilizator' => ['nullable', 'integer', 'min:1'],
            'cautare' => ['nullable', 'string', 'max:100'],
        ], [
            'set.required' => 'Alege un set de date pentru export.',
            'set.in' => 'Setul de date solicitat nu este permis.',
            'date_format' => 'Formatul datei trebuie să fie AAAA-LL-ZZ.',
        ]);

        if ($validator->fails()) {
            return $this->raspundeEroare(422, $validator->errors()->first());
        }

        $set = (string) $request->query('set');
        $rawColoane = $request->query('coloane');

        if (is_string($rawColoane)) {
            $listaCeruta = array_filter(array_map('trim', explode(',', $rawColoane)), fn ($v) => $v !== '');
        } elseif (is_array($rawColoane)) {
            $listaCeruta = $rawColoane;
        } else {
            $listaCeruta = array_keys($catalog[$set]['coloane']);
        }

        [$valide, $respinse] = $this->exportService->valideazaColoane($set, $listaCeruta);

        if ($respinse !== []) {
            return $this->raspundeEroare(
                422,
                'Coloane nepermise în cererea de export: ' . implode(', ', $respinse) . '.'
            );
        }

        if ($valide === []) {
            return $this->raspundeEroare(422, 'Selectează cel puțin o coloană validă pentru export.');
        }

        $sortBy = trim((string) $request->query('sort_by', '')) ?: null;
        if ($sortBy !== null && !isset($catalog[$set]['sortabile'][$sortBy])) {
            return $this->raspundeEroare(422, 'Coloana de sortare solicitată nu este permisă.');
        }

        $deLa = trim((string) $request->query('de_la', '')) ?: null;
        $panaLa = trim((string) $request->query('pana_la', '')) ?: null;
        if ($deLa !== null && $panaLa !== null && $panaLa < $deLa) {
            [$deLa, $panaLa] = [$panaLa, $deLa];
        }

        $filtre = [
            'de_la' => $deLa,
            'pana_la' => $panaLa,
            'hala' => trim((string) $request->query('hala', '')) ?: null,
            'id_echipament' => $request->filled('id_echipament') ? (int) $request->query('id_echipament') : null,
            'prioritate' => $request->filled('prioritate') ? (int) $request->query('prioritate') : null,
            'stadiu' => trim((string) $request->query('stadiu', '')) ?: null,
            'stadiu_interventie' => trim((string) $request->query('stadiu_interventie', '')) ?: null,
            'id_operator' => $request->filled('id_operator') ? (int) $request->query('id_operator') : null,
            'id_mecanic' => $request->filled('id_mecanic') ? (int) $request->query('id_mecanic') : null,
            'id_utilizator' => $request->filled('id_utilizator') ? (int) $request->query('id_utilizator') : null,
            'stare_oprire' => trim((string) $request->query('stare_oprire', '')) ?: null,
            'categorie' => trim((string) $request->query('categorie', '')) ?: null,
            'rotomat' => trim((string) $request->query('rotomat', '')) ?: null,
            'stare' => trim((string) $request->query('stare', '')) ?: null,
            'tip' => trim((string) $request->query('tip', '')) ?: null,
            'rol' => trim((string) $request->query('rol', '')) ?: null,
            'departament' => trim((string) $request->query('departament', '')) ?: null,
            'activ' => $request->query('activ', ''),
            'tip_securitate' => trim((string) $request->query('tip_securitate', '')) ?: null,
            'reusita' => $request->query('reusita', ''),
            'sub_prag' => $request->boolean('sub_prag', false),
            'include_arhivate' => $request->boolean('include_arhivate', false),
            'cautare' => trim((string) $request->query('cautare', '')) ?: null,
        ];

        return [
            'set' => $set,
            'coloane' => $valide,
            'sort_by' => $sortBy,
            'sort_dir' => strtolower((string) $request->query('sort_dir', $catalog[$set]['sort_implicit']['directie'])),
            'filtre' => $filtre,
        ];
    }
}
