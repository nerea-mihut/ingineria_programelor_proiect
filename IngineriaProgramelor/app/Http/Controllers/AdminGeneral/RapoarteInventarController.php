<?php

namespace App\Http\Controllers\AdminGeneral;

use App\Http\Controllers\Controller;
use App\Services\AdminGeneral\ExportCsvService;
use App\Services\AdminGeneral\RaportInventarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

// CONTROLLER: Tab 2 (Rapoarte Avansate de Inventar C-32 / C-11 / C-09)
// și Tab 3 (Alerte Stoc & Editor Praguri Minime C-08 — singura acțiune de scriere permisă).
class RapoarteInventarController extends Controller
{
    public function __construct(
        private readonly RaportInventarService $raportService,
        private readonly ExportCsvService $csvService
    ) {}

    // ----- Tab 2: Rapoarte avansate inventar (C-32, C-11, C-09) -----

    public function dateInventar(Request $request): JsonResponse
    {
        $filtre = $this->valideazaFiltreInventar($request);

        if ($filtre instanceof JsonResponse) {
            return $filtre;
        }

        try {
            $date = $this->raportService->raportComplet($filtre);

            return response()
                ->json(array_merge(['succes' => true], $date))
                ->header('Cache-Control', 'no-store');
        } catch (Throwable $e) {
            report($e);

            return $this->raspundeEroare(
                500,
                config('app.debug')
                    ? 'Eroare raport inventar: ' . $e->getMessage()
                    : 'Raportul de inventar nu a putut fi încărcat.'
            );
        }
    }

    public function exportInventarCsv(Request $request): Response
    {
        $filtre = $this->valideazaFiltreInventar($request);

        if ($filtre instanceof JsonResponse) {
            return $filtre;
        }

        $sectiune = (string) $request->query('sectiune', 'complet');
        if (!in_array($sectiune, ['complet', 'stoc', 'miscari', 'neutilizabil'], true)) {
            $sectiune = 'complet';
        }

        $delimitator = (string) $request->query('delimitator', ';');
        $date = $this->raportService->datePentruExportInventar($filtre);
        $generatDe = (string) ($request->user()->date()['nume'] ?? 'Administrator general');
        $numeFisier = 'raport_inventar_admin_' . $sectiune . '_' . now()->format('Y-m-d_Hi') . '.csv';

        $rezumatFiltre = sprintf(
            'perioadă: %s → %s | categorie: %s | hală: %s | rotomat: %s | raft: %s | stare: %s | tip: %s | sub prag: %s | arhivate: %s',
            $filtre['de_la'] ?: '—',
            $filtre['pana_la'] ?: '—',
            $filtre['categorie'] ?: 'toate',
            $filtre['hala'] ?: 'toate',
            $filtre['rotomat'] ?: 'toate',
            $filtre['raft'] ?: 'toate',
            $filtre['stare'] ?: 'toate',
            $filtre['tip'] ?: 'toate',
            $filtre['sub_prag'] ? 'Da' : 'Nu',
            $filtre['include_arhivate'] ? 'Da' : 'Nu'
        );

        return $this->csvService->descarca($numeFisier, function ($flux, string $sep) use ($date, $sectiune, $generatDe, $rezumatFiltre) {
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Raport avansat inventar M.E.S.H. (C-32 / C-11)']), $sep);
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Generat la', now()->format('Y-m-d H:i:s')]), $sep);
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Generat de', $generatDe]), $sep);
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Filtre active', $rezumatFiltre]), $sep);
            fputcsv($flux, [], $sep);

            if ($sectiune === 'complet' || $sectiune === 'stoc') {
                fputcsv($flux, ['STOC CURENT FILTRAT (PE ARTICOLE ȘI STĂRI)'], $sep);
                fputcsv($flux, [
                    'Cod articol', 'Denumire', 'Producător', 'Categorie', 'Amplasare',
                    'Utilizabil', 'Defect', 'De verificat', 'Total', 'Prag minim', 'Sub prag', 'Arhivat',
                ], $sep);

                foreach ($date['stoc_articole'] as $a) {
                    fputcsv($flux, $this->csvService->sanitizeazaRand([
                        $a['cod'],
                        $a['denumire'],
                        $a['producator'],
                        $a['categorie'],
                        $a['amplasare'],
                        $a['utilizabil'],
                        $a['defect'],
                        $a['de_verificat'],
                        $a['total'],
                        $a['prag_minim'],
                        $a['sub_prag'] ? 'Da' : 'Nu',
                        $a['arhivat'] ? 'Da' : 'Nu',
                    ]), $sep);
                }

                fputcsv($flux, [], $sep);
            }

            if ($sectiune === 'complet' || $sectiune === 'miscari') {
                fputcsv($flux, ['MIȘCĂRI DE STOC FILTRATE'], $sep);
                fputcsv($flux, [
                    'ID mișcare', 'Data și ora', 'Tip', 'Variație', 'Cod articol', 'Denumire',
                    'Categorie', 'Hală', 'Rotomat', 'Raft', 'Stare stoc', 'Motiv',
                    'Utilizator', 'ID intervenție', 'Echipament',
                ], $sep);

                foreach ($date['miscari'] as $m) {
                    $echipament = $m->echipament_denumire
                        ? ($m->echipament_cod ? "{$m->echipament_denumire} ({$m->echipament_cod})" : $m->echipament_denumire)
                        : '';

                    fputcsv($flux, $this->csvService->sanitizeazaRand([
                        $m->id_miscare,
                        $m->inregistrata_la,
                        RaportInventarService::ETICHETE_TIP[$m->tip] ?? $m->tip,
                        $m->variatie_cantitate,
                        $m->cod_articol,
                        $m->denumire,
                        $m->categorie,
                        $m->hala,
                        $m->rotomat,
                        $m->raft,
                        RaportInventarService::ETICHETE_STARE[$m->stare] ?? $m->stare,
                        $m->motiv,
                        $m->utilizator,
                        $m->id_interventie,
                        $echipament,
                    ]), $sep);
                }

                fputcsv($flux, [], $sep);
            }

            if ($sectiune === 'complet' || $sectiune === 'neutilizabil') {
                fputcsv($flux, ['REGISTRU STOC NEUTILIZABIL (C-11: DEFECTE / DE VERIFICAT)'], $sep);
                fputcsv($flux, [
                    'Cod articol', 'Denumire', 'Producător', 'Categorie',
                    'Hală', 'Rotomat', 'Raft', 'Stare', 'Cantitate',
                ], $sep);

                foreach ($date['neutilizabil'] as $n) {
                    fputcsv($flux, $this->csvService->sanitizeazaRand([
                        $n['cod'],
                        $n['denumire'],
                        $n['producator'],
                        $n['categorie'],
                        $n['hala'],
                        $n['rotomat'],
                        $n['raft'],
                        $n['stare_eticheta'],
                        $n['cantitate'],
                    ]), $sep);
                }
            }
        }, $delimitator);
    }

    // ----- Tab 3: Alerte stoc & Editor praguri minime (C-08) -----

    public function datePraguri(Request $request): JsonResponse
    {
        $doarAlerte = $request->boolean('doar_alerte', false);
        $categorie = trim((string) $request->query('categorie', ''));
        $cautare = trim((string) $request->query('cautare', ''));

        if (mb_strlen($cautare) > 100 || mb_strlen($categorie) > 100) {
            return $this->raspundeEroare(422, 'Parametrii de filtrare depășesc lungimea admisă.');
        }

        try {
            $date = $this->raportService->dateAlerteSiPraguri(
                $doarAlerte,
                $categorie !== '' ? $categorie : null,
                $cautare !== '' ? $cautare : null
            );

            return response()
                ->json(array_merge(['succes' => true], $date))
                ->header('Cache-Control', 'no-store');
        } catch (Throwable $e) {
            report($e);

            return $this->raspundeEroare(
                500,
                config('app.debug')
                    ? 'Eroare la încărcarea pragurilor: ' . $e->getMessage()
                    : 'Alertele și pragurile minime nu au putut fi încărcate.'
            );
        }
    }

    public function salveazaPraguri(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'praguri' => ['required', 'array', 'min:1', 'max:500'],
            'praguri.*.id_articol' => ['required', 'integer', 'min:1', Rule::exists('articol', 'id_articol')],
            'praguri.*.prag_minim' => ['required', 'integer', 'min:0', 'max:1000000'],
        ], [
            'praguri.required' => 'Nu ai trimis nicio modificare de prag minim.',
            'praguri.min' => 'Trimite cel puțin un articol de actualizat.',
            'praguri.*.id_articol.exists' => 'Unul dintre articolele selectate nu mai există.',
            'praguri.*.prag_minim.integer' => 'Pragul minim trebuie să fie un număr întreg.',
            'praguri.*.prag_minim.min' => 'Pragul minim nu poate fi negativ.',
            'praguri.*.prag_minim.max' => 'Pragul minim depășește limita maximă admisă.',
        ]);

        if ($validator->fails()) {
            return $this->raspundeEroare(422, $validator->errors()->first());
        }

        try {
            $lista = $request->input('praguri', []);
            $actualizate = $this->raportService->salveazaPraguriMinime($lista);

            return response()->json([
                'succes' => true,
                'actualizate' => $actualizate,
                'mesaj' => $actualizate === 1
                    ? 'Pragul minim a fost actualizat pentru 1 articol.'
                    : "Pragurile minime au fost actualizate ({$actualizate} articole modificate).",
            ]);
        } catch (Throwable $e) {
            report($e);

            return $this->raspundeEroare(500, 'Pragurile minime nu au putut fi salvate.');
        }
    }

    public function exportReaprovizionareCsv(Request $request): Response
    {
        $categorie = trim((string) $request->query('categorie', ''));
        $cautare = trim((string) $request->query('cautare', ''));
        $delimitator = (string) $request->query('delimitator', ';');

        $date = $this->raportService->dateAlerteSiPraguri(
            true,
            $categorie !== '' ? $categorie : null,
            $cautare !== '' ? $cautare : null
        );

        $generatDe = (string) ($request->user()->date()['nume'] ?? 'Administrator general');
        $numeFisier = 'lista_reaprovizionare_C08_' . now()->format('Y-m-d_Hi') . '.csv';

        $eticheteCriticitate = [
            'critic_zero' => 'CRITIC (stoc 0)',
            'sub_prag' => 'Sub prag minim',
            'la_prag' => 'La prag minim',
            'ok' => 'OK',
        ];

        return $this->csvService->descarca($numeFisier, function ($flux, string $sep) use ($date, $generatDe, $eticheteCriticitate) {
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Listă reaprovizionare M.E.S.H. (C-08 · Alerte prag minim)']), $sep);
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Generat la', now()->format('Y-m-d H:i:s')]), $sep);
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Generat de', $generatDe]), $sep);
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Total articole în alertă', count($date['articole'])]), $sep);
            fputcsv($flux, [], $sep);

            fputcsv($flux, [
                'Criticitate', 'Cod articol', 'Denumire', 'Producător', 'Categorie', 'Amplasare',
                'Utilizabil curent', 'Prag minim', 'Deficit exact', 'Consum 30 zile',
                'Estimare epuizare (zile)', 'Cantitate recomandată comandă', 'Neutilizabil depozit',
            ], $sep);

            foreach ($date['articole'] as $a) {
                $estimare = $a['zile_epuizare'] === null
                    ? 'Fără consum 30z'
                    : ($a['zile_epuizare'] === 0.0 ? '0 (epuizat)' : (string) $a['zile_epuizare']);

                fputcsv($flux, $this->csvService->sanitizeazaRand([
                    $eticheteCriticitate[$a['criticitate']] ?? $a['criticitate'],
                    $a['cod'],
                    $a['denumire'],
                    $a['producator'],
                    $a['categorie'],
                    $a['amplasare'],
                    $a['utilizabil'],
                    $a['prag_minim'],
                    $a['deficit'],
                    $a['consum_30z'],
                    $estimare,
                    $a['recomandat_comanda'],
                    $a['neutilizabil'],
                ]), $sep);
            }
        }, $delimitator);
    }

    // ----- Validare filtre Tab 2 -----

    private function valideazaFiltreInventar(Request $request): array|JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'de_la' => ['nullable', 'date_format:Y-m-d'],
            'pana_la' => ['nullable', 'date_format:Y-m-d'],
            'categorie' => ['nullable', 'string', 'max:100'],
            'hala' => ['nullable', 'string', 'max:100'],
            'rotomat' => ['nullable', 'string', 'max:30'],
            'raft' => ['nullable', 'string', 'max:30'],
            'stare' => ['nullable', Rule::in(RaportInventarService::STARI_STOC)],
            'tip' => ['nullable', Rule::in(RaportInventarService::TIPURI_MISCARE)],
            'id_utilizator' => ['nullable', 'integer', 'min:1'],
            'sub_prag' => ['nullable', 'boolean'],
            'include_arhivate' => ['nullable', 'boolean'],
            'cautare' => ['nullable', 'string', 'max:100'],
            'pagina' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ], [
            'date_format' => 'Formatul datei trebuie să fie AAAA-LL-ZZ.',
            'in' => 'Valoarea aleasă pentru filtru nu este validă.',
            'integer' => 'Parametrul numeric de filtrare nu este valid.',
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
            'categorie' => trim((string) $request->query('categorie', '')) ?: null,
            'hala' => trim((string) $request->query('hala', '')) ?: null,
            'rotomat' => trim((string) $request->query('rotomat', '')) ?: null,
            'raft' => trim((string) $request->query('raft', '')) ?: null,
            'stare' => trim((string) $request->query('stare', '')) ?: null,
            'tip' => trim((string) $request->query('tip', '')) ?: null,
            'id_utilizator' => $request->filled('id_utilizator') ? (int) $request->query('id_utilizator') : null,
            'sub_prag' => $request->boolean('sub_prag', false),
            'include_arhivate' => $request->boolean('include_arhivate', false),
            'cautare' => trim((string) $request->query('cautare', '')) ?: null,
            'pagina' => max(1, (int) $request->query('pagina', 1)),
        ];
    }
}
