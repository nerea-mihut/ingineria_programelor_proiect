<?php

namespace App\Http\Controllers\AdminGeneral;

use App\Http\Controllers\Controller;
use App\Services\AdminGeneral\AuditIntegritateService;
use App\Services\AdminGeneral\ExportCsvService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

// CONTROLLER: Tab 5 — Audit, Securitate & Verificator Automat de Integritate DB
// (C-01, C-02, RNF-002, RNF-003, RNF-005, RNF-007 — 100% read-only).
class AuditSecuritateController extends Controller
{
    public function __construct(
        private readonly AuditIntegritateService $auditService,
        private readonly ExportCsvService $csvService
    ) {}

    public function date(Request $request): JsonResponse
    {
        $filtre = $this->valideazaFiltre($request);

        if ($filtre instanceof JsonResponse) {
            return $filtre;
        }

        try {
            $date = $this->auditService->colecteaza($filtre);

            return response()
                ->json(array_merge(['succes' => true], $date))
                ->header('Cache-Control', 'no-store');
        } catch (Throwable $e) {
            report($e);

            return $this->raspundeEroare(
                500,
                config('app.debug')
                    ? 'Eroare audit securitate: ' . $e->getMessage()
                    : 'Datele de audit și securitate nu au putut fi încărcate.'
            );
        }
    }

    public function exportCsv(Request $request): Response
    {
        $filtre = $this->valideazaFiltre($request);

        if ($filtre instanceof JsonResponse) {
            return $filtre;
        }

        $sectiune = (string) $request->query('sectiune', 'complet');
        if (!in_array($sectiune, ['complet', 'jurnal', 'securitate', 'conturi', 'integritate'], true)) {
            $sectiune = 'complet';
        }

        $delimitator = (string) $request->query('delimitator', ';');
        $date = $this->auditService->colecteaza($filtre);
        $generatDe = (string) ($request->user()->date()['nume'] ?? 'Administrator general');
        $numeFisier = 'raport_audit_securitate_' . $sectiune . '_' . now()->format('Y-m-d_Hi') . '.csv';

        return $this->csvService->descarca($numeFisier, function ($flux, string $sep) use ($date, $sectiune, $generatDe) {
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Raport Audit, Securitate & Integritate DB M.E.S.H.']), $sep);
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Generat la', now()->format('Y-m-d H:i:s')]), $sep);
            fputcsv($flux, $this->csvService->sanitizeazaRand(['Generat de', $generatDe]), $sep);
            fputcsv($flux, [], $sep);

            if ($sectiune === 'complet' || $sectiune === 'jurnal') {
                fputcsv($flux, ['JURNAL UNIFICAT DE AUDIT (CRONOLOGIE CROSS-SISTEM)'], $sep);
                fputcsv($flux, ['Data și ora', 'Sursă', 'Severitate', 'Eveniment', 'Actor / Țintă', 'Detalii'], $sep);

                foreach ($date['jurnal_unificat'] as $ev) {
                    fputcsv($flux, $this->csvService->sanitizeazaRand([
                        $ev['moment'],
                        $ev['sursa_eticheta'],
                        $ev['severitate'],
                        $ev['eveniment'],
                        $ev['actor'],
                        $ev['detalii'],
                    ]), $sep);
                }
                fputcsv($flux, [], $sep);
            }

            if ($sectiune === 'complet' || $sectiune === 'securitate') {
                fputcsv($flux, ['EVENIMENTE SECURITATE AUTENTIFICARE (incercare_acces)'], $sep);
                fputcsv($flux, ['ID', 'Moment', 'Tip', 'E-mail', 'Adresă IP', 'Rezultat'], $sep);

                foreach ($date['securitate']['evenimente_recente'] as $e) {
                    fputcsv($flux, $this->csvService->sanitizeazaRand([
                        $e['id'],
                        $e['moment'],
                        $e['tip_eticheta'],
                        $e['email'],
                        $e['adresa_ip'],
                        $e['reusita'] ? 'Reușită' : 'Eșuată',
                    ]), $sep);
                }
                fputcsv($flux, [], $sep);
            }

            if ($sectiune === 'complet' || $sectiune === 'conturi') {
                fputcsv($flux, ['ISTORIC CERERI CONT (cerere_cont)'], $sep);
                fputcsv($flux, ['ID', 'Nume solicitant', 'E-mail', 'Stare', 'Creată la', 'Procesată la', 'Procesată de'], $sep);

                foreach ($date['conturi_audit']['cereri_cont'] as $c) {
                    fputcsv($flux, $this->csvService->sanitizeazaRand([
                        $c['id'],
                        $c['nume'],
                        $c['email'],
                        $c['stare'],
                        $c['creata_la'],
                        $c['procesata_la'] ?: '',
                        $c['procesata_de'],
                    ]), $sep);
                }
                fputcsv($flux, [], $sep);

                fputcsv($flux, ['ISTORIC RESETĂRI PAROLĂ (resetare_parola)'], $sep);
                fputcsv($flux, ['ID', 'Utilizator', 'E-mail', 'Stare efectivă', 'Solicitată la', 'Procesată la', 'Procesată de', 'Expiră la', 'Folosită la'], $sep);

                foreach ($date['conturi_audit']['resetari_parola'] as $r) {
                    fputcsv($flux, $this->csvService->sanitizeazaRand([
                        $r['id'],
                        $r['utilizator'],
                        $r['email'],
                        $r['stare_efectiva'],
                        $r['solicitata_la'],
                        $r['procesata_la'] ?: '',
                        $r['procesata_de'],
                        $r['expira_la'] ?: '',
                        $r['folosita_la'] ?: '',
                    ]), $sep);
                }
                fputcsv($flux, [], $sep);
            }

            if ($sectiune === 'complet' || $sectiune === 'integritate') {
                fputcsv($flux, ['VERIFICATOR INTEGRITATE DB — DISCREPANȚE RECONCILIERE STOC'], $sep);
                fputcsv($flux, ['ID stoc', 'Cod', 'Denumire', 'Amplasare', 'Stare', 'Stoc DB', 'Sumă mișcări', 'Diferență'], $sep);

                foreach ($date['integritate']['reconciliere_stoc'] as $d) {
                    fputcsv($flux, $this->csvService->sanitizeazaRand([
                        $d['id_stoc'],
                        $d['cod'],
                        $d['denumire'],
                        $d['amplasare'],
                        $d['stare'],
                        $d['stoc_curent'],
                        $d['suma_miscari'],
                        $d['diferenta'],
                    ]), $sep);
                }
                fputcsv($flux, [], $sep);

                fputcsv($flux, ['OPRIRI INCONSISTENTE (REPARAȚIE FINALIZATĂ / TIMESTAMP)'], $sep);
                fputcsv($flux, ['ID oprire', 'ID sesizare', 'Echipament', 'Hală', 'Oprit la', 'Finalizat la', 'Reluat la', 'Motiv'], $sep);

                foreach ($date['integritate']['opriri_inconsistente'] as $o) {
                    fputcsv($flux, $this->csvService->sanitizeazaRand([
                        $o['id_oprire'],
                        $o['id_sesizare'],
                        $o['echipament'],
                        $o['hala'],
                        $o['oprita_la'],
                        $o['finalizata_la'] ?: '',
                        $o['reluata_la'] ?: '',
                        $o['motiv'],
                    ]), $sep);
                }
                fputcsv($flux, [], $sep);

                fputcsv($flux, ['ECHIPAMENTE ACTIVE FĂRĂ COORDONATE / COD PE HARTĂ'], $sep);
                fputcsv($flux, ['ID echipament', 'Cod', 'Denumire', 'Hală', 'Lipsuri'], $sep);

                foreach ($date['integritate']['echipamente_fara_harta'] as $e) {
                    fputcsv($flux, $this->csvService->sanitizeazaRand([
                        $e['id_echipament'],
                        $e['cod'],
                        $e['denumire'],
                        $e['hala'],
                        $e['lipsuri'],
                    ]), $sep);
                }
            }
        }, $delimitator);
    }

    private function valideazaFiltre(Request $request): array|JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'de_la' => ['nullable', 'date_format:Y-m-d'],
            'pana_la' => ['nullable', 'date_format:Y-m-d'],
            'sursa' => ['nullable', Rule::in(AuditIntegritateService::SURSE_JURNAL)],
            'tip_securitate' => ['nullable', Rule::in(array_keys(AuditIntegritateService::TIPURI_SECURITATE))],
            'cautare' => ['nullable', 'string', 'max:100'],
        ], [
            'date_format' => 'Formatul datei trebuie să fie AAAA-LL-ZZ.',
            'in' => 'Valoarea aleasă pentru filtru nu este validă.',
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
            'sursa' => trim((string) $request->query('sursa', '')) ?: null,
            'tip_securitate' => trim((string) $request->query('tip_securitate', '')) ?: null,
            'cautare' => trim((string) $request->query('cautare', '')) ?: null,
        ];
    }
}
