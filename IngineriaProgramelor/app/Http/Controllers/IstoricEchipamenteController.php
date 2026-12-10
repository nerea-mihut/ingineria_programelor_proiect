<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IstoricEchipamenteController extends Controller
{
    private const PE_PAGINA = 50;

    public function afiseaza(Request $request)
    {
        if ($this->esteMecanic($request)) {
            return response()->view('erori.acces-interzis', [], 403);
        }

        return view('istoric_echipamente.istoric', [
            'echipamente' => DB::table('echipament')
                ->select('id_echipament', 'cod', 'denumire')
                ->orderBy('cod')
                ->get(),
        ]);
    }

    public function date(Request $request): JsonResponse
    {
        if ($this->esteMecanic($request)) {
            return response()->json(['succes' => false, 'mesaj' => 'Nu ai dreptul să accesezi istoricul echipamentelor.'], 403);
        }

        $baza = $this->baza($this->filtre($request));
        $total = (clone $baza)->count('s.id_sesizare');
        $pagina = max(1, (int) $request->query('pagina', 1));

        $randuri = $this->selectie($baza)
            ->orderByDesc('s.raportata_la')
            ->orderByDesc('s.id_sesizare')
            ->offset(($pagina - 1) * self::PE_PAGINA)
            ->limit(self::PE_PAGINA)
            ->get()
            ->map(fn ($r) => $this->rand($r))
            ->values();

        return response()->json([
            'succes' => true,
            'total' => $total,
            'pagina' => $pagina,
            'pe_pagina' => self::PE_PAGINA,
            'randuri' => $randuri,
        ]);
    }

    public function detalii(Request $request): JsonResponse
    {
        if ($this->esteMecanic($request)) {
            return response()->json(['succes' => false, 'mesaj' => 'Nu ai dreptul să accesezi istoricul echipamentelor.'], 403);
        }

        $id = (int) $request->query('id_sesizare');

        $s = DB::table('sesizare as s')
            ->join('echipament as e', 'e.id_echipament', '=', 's.id_echipament')
            ->leftJoin('utilizator as op', 'op.id_utilizator', '=', 's.id_operator')
            ->leftJoin('interventie as i', 'i.id_sesizare', '=', 's.id_sesizare')
            ->leftJoin('utilizator as mec', 'mec.id_utilizator', '=', 'i.id_mecanic')
            ->leftJoin('oprire as o', 'o.id_sesizare', '=', 's.id_sesizare')
            ->where('s.id_sesizare', $id)
            ->selectRaw(
                "s.id_sesizare, s.descriere_problema, s.raportata_la, e.cod, e.hala, e.prioritate,
                 op.nume_complet AS operator, mec.nume_complet AS mecanic,
                 i.id_interventie, i.preluata_la, i.finalizata_la, i.constatari, i.lucrari,
                 o.oprita_la, o.reluata_la,
                 COALESCE(i.stare, 'nepreluata') AS stadiu,
                 CASE WHEN o.oprita_la IS NULL THEN NULL
                      ELSE TIMESTAMPDIFF(MINUTE, o.oprita_la, COALESCE(o.reluata_la, NOW())) END AS minute_oprire"
            )
            ->first();

        if (! $s) {
            return response()->json(['succes' => false, 'mesaj' => 'Sesizarea nu a fost găsită.'], 404);
        }

        $evenimente = [];
        $miscari = [];

        if ($s->id_interventie) {
            $evenimente = DB::table('istoric_interventie as h')
                ->leftJoin('utilizator as autor', 'autor.id_utilizator', '=', 'h.id_autor')
                ->leftJoin('utilizator as mv', 'mv.id_utilizator', '=', 'h.id_mecanic_vechi')
                ->leftJoin('utilizator as mn', 'mn.id_utilizator', '=', 'h.id_mecanic_nou')
                ->where('h.id_interventie', $s->id_interventie)
                ->orderBy('h.inregistrat_la')->orderBy('h.id_eveniment')
                ->select(
                    'h.inregistrat_la', 'h.tip_eveniment', 'h.stare_veche', 'h.stare_noua', 'h.observatii',
                    'autor.nume_complet as autor', 'mv.nume_complet as mecanic_vechi', 'mn.nume_complet as mecanic_nou'
                )
                ->get();

            $miscari = DB::table('miscare_stoc as m')
                ->join('stoc_piesa as sp', 'sp.id_stoc', '=', 'm.id_stoc')
                ->join('articol as a', 'a.id_articol', '=', 'sp.id_articol')
                ->leftJoin('utilizator as u', 'u.id_utilizator', '=', 'm.id_utilizator')
                ->where('m.id_interventie', $s->id_interventie)
                ->orderBy('m.inregistrata_la')->orderBy('m.id_miscare')
                ->select(
                    'm.inregistrata_la', 'm.tip', 'm.variatie_cantitate', 'm.motiv',
                    'a.cod_articol', 'a.denumire as articol', 'u.nume_complet as utilizator'
                )
                ->get();
        }

        return response()->json([
            'succes' => true,
            'sesizare' => [
                'id' => $s->id_sesizare,
                'echipament' => $s->cod,
                'hala' => $s->hala,
                'prioritate' => $s->prioritate,
                'problema' => $s->descriere_problema,
                'operator' => $s->operator,
                'raportata_la' => $s->raportata_la,
                'stadiu' => $s->stadiu,
                'mecanic' => $s->mecanic,
                'preluata_la' => $s->preluata_la,
                'finalizata_la' => $s->finalizata_la,
                'oprita_la' => $s->oprita_la,
                'reluata_la' => $s->reluata_la,
                'minute_oprire' => $s->minute_oprire !== null ? (int) $s->minute_oprire : null,
                'constatari' => $s->constatari,
                'lucrari' => $s->lucrari,
            ],
            'evenimente' => $evenimente,
            'miscari' => $miscari,
        ]);
    }

    // Descarca raportul CSV (se deschide in Excel): antet cu filtre, apoi sesizarile.
    public function raport(Request $request)
    {
        if ($this->esteMecanic($request)) {
            return response()->json(['succes' => false, 'mesaj' => 'Nu ai dreptul să descarci raportul echipamentelor.'], 403);
        }

        $filtre = $this->filtre($request);
        [$idEchipament, $deLa, $panaLa] = $filtre;

        $randuri = $this->selectie($this->baza($filtre))
            ->orderByDesc('s.raportata_la')
            ->orderByDesc('s.id_sesizare')
            ->limit(5000)
            ->get();

        $echipament = 'toate';

        if ($idEchipament) {
            $e = DB::table('echipament')->where('id_echipament', $idEchipament)->first();
            $echipament = $e ? $e->cod . ' · ' . $e->denumire : 'toate';
        }

        $etichete = [
            'nepreluata' => 'Nepreluată',
            'in_lucru' => 'În lucru',
            'in_asteptare' => 'În așteptare',
            'finalizata' => 'Finalizată',
        ];
        $durata = function ($minute) {
            if ($minute === null) {
                return '';
            }

            $zile = intdiv($minute, 1440);
            $ore = intdiv($minute % 1440, 60);
            $min = $minute % 60;

            if ($zile > 0) {
                return $zile . ' z ' . $ore . ' h';
            }

            return $ore > 0 ? $ore . ' h ' . $min . ' min' : $min . ' min';
        };
        $data = fn ($v) => $v ? substr(str_replace('T', ' ', (string) $v), 0, 16) : '';

        $generatDe = $request->user()->date()['nume'] ?? '';
        $nume = 'raport_istoric_echipamente_' . now()->format('Y-m-d_Hi') . '.csv';

        return response()->streamDownload(function () use ($randuri, $etichete, $durata, $data, $generatDe, $echipament, $deLa, $panaLa) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");

            fputcsv($f, ['Raport istoric echipamente M.E.S.H.'], ';');
            fputcsv($f, ['Generat la', now()->format('Y-m-d H:i:s')], ';');
            fputcsv($f, ['Generat de', $this->celula($generatDe)], ';');
            fputcsv($f, ['Filtre', 'echipament: ' . $this->celula($echipament)
                . ' | de la: ' . ($deLa ?: '—')
                . ' | până la: ' . ($panaLa ?: '—')], ';');
            fputcsv($f, ['Total sesizări', count($randuri)], ';');
            fputcsv($f, [], ';');

            fputcsv($f, ['ISTORIC SESIZĂRI ȘI INTERVENȚII'], ';');
            fputcsv($f, ['Nr. sesizare', 'Raportată la', 'Echipament', 'Hală', 'Problemă', 'Raportat de', 'Stadiu',
                'Mecanic', 'Oprit la', 'Reluat la', 'Durată oprire', 'Piese eliberate'], ';');

            foreach ($randuri as $r) {
                fputcsv($f, [
                    $r->id_sesizare,
                    $data($r->raportata_la),
                    $this->celula((string) $r->cod),
                    $this->celula((string) $r->hala),
                    $this->celula((string) $r->descriere_problema),
                    $this->celula((string) $r->operator),
                    $etichete[$r->stadiu] ?? $r->stadiu,
                    $this->celula((string) $r->mecanic),
                    $data($r->oprita_la),
                    $r->oprita_la ? ($r->reluata_la ? $data($r->reluata_la) : 'Încă oprit') : '',
                    $r->minute_oprire !== null ? $durata((int) $r->minute_oprire) : '',
                    $this->celula((string) $r->piese),
                ], ';');
            }

            fclose($f);
        }, $nume, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function esteMecanic(Request $request): bool
    {
        return ($request->user()?->date()['rol'] ?? '') === 'mecanic';
    }

    // Evita ca Excel sa interpreteze textul ca formula (=, +, -, @).
    private function celula(string $text): string
    {
        return $text !== '' && strpbrk($text[0], '=+-@') !== false ? "'" . $text : $text;
    }

    private function filtre(Request $request): array
    {
        $data = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
        $deLa = $data($request->query('de_la'));
        $panaLa = $data($request->query('pana_la'));

        if ($deLa && $panaLa && $panaLa < $deLa) {
            [$deLa, $panaLa] = [$panaLa, $deLa];
        }

        return [((int) $request->query('id_echipament')) ?: null, $deLa, $panaLa];
    }

    private function baza(array $filtre)
    {
        [$idEchipament, $deLa, $panaLa] = $filtre;

        $q = DB::table('sesizare as s')
            ->join('echipament as e', 'e.id_echipament', '=', 's.id_echipament')
            ->leftJoin('utilizator as op', 'op.id_utilizator', '=', 's.id_operator')
            ->leftJoin('interventie as i', 'i.id_sesizare', '=', 's.id_sesizare')
            ->leftJoin('utilizator as mec', 'mec.id_utilizator', '=', 'i.id_mecanic')
            ->leftJoin('oprire as o', 'o.id_sesizare', '=', 's.id_sesizare');

        if ($idEchipament) {
            $q->where('s.id_echipament', $idEchipament);
        }

        if ($deLa) {
            $q->where('s.raportata_la', '>=', $deLa . ' 00:00:00');
        }

        if ($panaLa) {
            $q->where('s.raportata_la', '<', Carbon::parse($panaLa)->addDay()->format('Y-m-d 00:00:00'));
        }

        return $q;
    }

    private function selectie($q)
    {
        $piese = "(SELECT GROUP_CONCAT(CONCAT(a2.cod_articol, ' × ', ABS(ms.variatie_cantitate)) SEPARATOR ', ')
                   FROM miscare_stoc ms
                   JOIN stoc_piesa sp2 ON sp2.id_stoc = ms.id_stoc
                   JOIN articol a2 ON a2.id_articol = sp2.id_articol
                   WHERE ms.id_interventie = i.id_interventie AND ms.tip = 'eliberare')";

        return $q->selectRaw(
            "s.id_sesizare, s.descriere_problema, s.raportata_la,
             e.cod, e.hala, e.scos_din_functiune,
             op.nume_complet AS operator, mec.nume_complet AS mecanic,
             o.oprita_la, o.reluata_la,
             COALESCE(i.stare, 'nepreluata') AS stadiu,
             CASE WHEN o.oprita_la IS NULL THEN NULL
                  ELSE TIMESTAMPDIFF(MINUTE, o.oprita_la, COALESCE(o.reluata_la, NOW())) END AS minute_oprire,
             {$piese} AS piese"
        );
    }

    private function rand($r): array
    {
        return [
            'id' => $r->id_sesizare,
            'raportata_la' => $r->raportata_la,
            'echipament' => $r->cod,
            'hala' => $r->hala,
            'activ' => ! $r->scos_din_functiune,
            'problema' => $r->descriere_problema,
            'operator' => $r->operator,
            'stadiu' => $r->stadiu,
            'mecanic' => $r->mecanic,
            'oprita_la' => $r->oprita_la,
            'reluata_la' => $r->reluata_la,
            'minute_oprire' => $r->minute_oprire !== null ? (int) $r->minute_oprire : null,
            'piese' => $r->piese,
        ];
    }
}