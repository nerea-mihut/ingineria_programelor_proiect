<?php

namespace App\Services\AdminGeneral;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// SERVICIU: Tab 4 — Analiză Mentenanță, Downtime pe 5 momente (C-24, C-26, C-27)
// și Rapoarte operator & Opriri/Reluări (100% read-only).
// Citește direct coloanele reale din gestiune_cnc.sql cu verificări defensive Schema::hasColumn().
class AnalizaDowntimeService
{
    public const STADII_VALIDE = ['nepreluata', 'in_lucru', 'in_asteptare', 'finalizata'];

    public const ETICHETE_STADIU = [
        'nepreluata' => 'Nepreluată',
        'in_lucru' => 'În lucru',
        'in_asteptare' => 'În așteptare',
        'finalizata' => 'Finalizată',
    ];

    /**
     * Liste distincte pentru dropdown-urile de filtrare din Tab 4.
     */
    public function optiuniFiltre(): array
    {
        $hale = DB::table('echipament')
            ->select('hala')
            ->distinct()
            ->orderBy('hala')
            ->pluck('hala')
            ->all();

        $echipamente = DB::table('echipament')
            ->select('id_echipament as id', 'cod', 'denumire', 'hala', 'prioritate')
            ->orderBy('hala')
            ->orderBy('denumire')
            ->get()
            ->map(fn ($e) => [
                'id' => (int) $e->id,
                'cod' => $e->cod ?: $e->denumire,
                'denumire' => $e->denumire,
                'hala' => $e->hala,
                'prioritate' => (int) $e->prioritate,
            ])
            ->all();

        $mecanici = DB::table('utilizator as u')
            ->join('rol as r', 'r.id_rol', '=', 'u.id_rol')
            ->where(function ($q) {
                $q->whereRaw("LOWER(r.denumire) = 'mecanic'")
                    ->orWhereRaw("LOWER(r.denumire) = 'administrator_departament'")
                    ->orWhereIn('u.id_utilizator', function ($sub) {
                        $sub->select('id_mecanic')->from('interventie');
                    });
            })
            ->select('u.id_utilizator as id', 'u.nume_complet as nume', 'u.activ')
            ->distinct()
            ->orderBy('u.nume_complet')
            ->get()
            ->map(fn ($u) => [
                'id' => (int) $u->id,
                'nume' => $u->nume,
                'activ' => (bool) $u->activ,
            ])
            ->all();

        $operatori = DB::table('utilizator as u')
            ->join('rol as r', 'r.id_rol', '=', 'u.id_rol')
            ->where(function ($q) {
                $q->whereRaw("LOWER(r.denumire) LIKE 'operator%'")
                    ->orWhereIn('u.id_utilizator', function ($sub) {
                        $sub->select('id_operator')->from('sesizare');
                    });
            })
            ->select('u.id_utilizator as id', 'u.nume_complet as nume', 'u.activ')
            ->distinct()
            ->orderBy('u.nume_complet')
            ->get()
            ->map(fn ($u) => [
                'id' => (int) $u->id,
                'nume' => $u->nume,
                'activ' => (bool) $u->activ,
            ])
            ->all();

        return [
            'hale' => $hale,
            'echipamente' => $echipamente,
            'mecanici' => $mecanici,
            'operatori' => $operatori,
            'prioritati' => [1, 2, 3],
            'stadii' => self::STADII_VALIDE,
        ];
    }

    /**
     * Calculează raportul complet pentru Tab 4: KPI-uri, descompunere 4 faze / 5 momente,
     * fiabilitate utilaje, activitate mecanici și tabelul read-only Rapoarte operator & Opriri/Reluări.
     */
    public function analizaCompleta(array $filtre): array
    {
        $acum = Carbon::now();
        $randuri = $this->incarcaEvenimenteComplete($filtre, $acum);

        $fereastraSecunde = $this->calculeazaFereastraSecunde($filtre, $acum);
        $faze = $this->agregheazaFaze($randuri);
        $fiabilitate = $this->calculeazaFiabilitateUtilaje($filtre, $randuri, $fereastraSecunde);
        $activitateMecanici = $this->calculeazaActivitateMecanici($randuri);

        $totalOpriri = count(array_filter($randuri, fn (array $r) => $r['oprita_la'] !== null));
        $opririActive = count(array_filter($randuri, fn (array $r) => $r['oprita_la'] !== null && $r['reluata_la'] === null));
        $finalizate = count(array_filter($randuri, fn (array $r) => $r['stadiu'] === 'finalizata'));
        $downtimeTotal = array_sum(array_map(fn (array $r) => (int) ($r['downtime_total_sec'] ?? 0), $randuri));
        $asteptareTotal = array_sum(array_map(fn (array $r) => (int) $r['timp_asteptare_sec'], $randuri));
        $pieseTotal = array_sum(array_map(fn (array $r) => (int) $r['piese_bucati'], $randuri));

        return [
            'filtre_active' => $filtre,
            'optiuni' => $this->optiuniFiltre(),
            'sumar' => [
                'total_sesizari' => count($randuri),
                'finalizate' => $finalizate,
                'deschise' => count($randuri) - $finalizate,
                'total_opriri' => $totalOpriri,
                'opriri_active' => $opririActive,
                'downtime_total_sec' => $downtimeTotal,
                'timp_asteptare_total_sec' => $asteptareTotal,
                'mtta_mediu_sec' => $faze['faza_2_mtta_sec'],
                'mttr_brut_mediu_sec' => $faze['mttr_brut_sec'],
                'mttr_net_mediu_sec' => $faze['faza_3a_mttr_net_sec'],
                'intarziere_reluare_mediu_sec' => $faze['faza_4_reluare_sec'],
                'piese_consumate_total' => $pieseTotal,
            ],
            'faze_medii' => $faze,
            'fiabilitate_utilaje' => $fiabilitate,
            'activitate_mecanici' => $activitateMecanici,
            'rapoarte_opriri' => $randuri,
        ];
    }

    /**
     * Încarcă toate sesizările filtrate cu cele 5 momente, intervale de așteptare (C-24),
     * predări, mecanici implicați, constatări/lucrări și piese consumate.
     */
    public function incarcaEvenimenteComplete(array $filtre, ?Carbon $acum = null): array
    {
        $acum ??= Carbon::now();

        $colDescriere = Schema::hasColumn('sesizare', 'descriere_problema')
            ? 'descriere_problema'
            : (Schema::hasColumn('sesizare', 'descriere') ? 'descriere' : null);

        $colComanda = Schema::hasColumn('oprire', 'executa_comanda_inainte')
            ? 'executa_comanda_inainte'
            : (Schema::hasColumn('oprire', 'executa_comanda') ? 'executa_comanda' : null);

        $areScos = Schema::hasColumn('echipament', 'scos_din_functiune');

        $selectDescriere = $colDescriere !== null
            ? "s.{$colDescriere} AS descriere_problema"
            : "'' AS descriere_problema";

        $selectComanda = $colComanda !== null
            ? "o.{$colComanda} AS executa_comanda_inainte"
            : 'NULL AS executa_comanda_inainte';

        $selectScos = $areScos
            ? 'e.scos_din_functiune'
            : '0 AS scos_din_functiune';

        $q = DB::table('sesizare as s')
            ->join('echipament as e', 'e.id_echipament', '=', 's.id_echipament')
            ->leftJoin('utilizator as op', 'op.id_utilizator', '=', 's.id_operator')
            ->leftJoin('interventie as i', 'i.id_sesizare', '=', 's.id_sesizare')
            ->leftJoin('utilizator as mec', 'mec.id_utilizator', '=', 'i.id_mecanic')
            ->leftJoin('oprire as o', function ($join) {
                $join->on('o.id_sesizare', '=', 's.id_sesizare')
                    ->whereRaw('o.id_oprire = (SELECT MAX(o2.id_oprire) FROM oprire o2 WHERE o2.id_sesizare = s.id_sesizare)');
            });

        if (!empty($filtre['de_la'])) {
            $deLa = $filtre['de_la'] . ' 00:00:00';
            $q->where(function ($w) use ($deLa) {
                $w->where('s.raportata_la', '>=', $deLa)
                    ->orWhere('o.oprita_la', '>=', $deLa);
            });
        }

        if (!empty($filtre['pana_la'])) {
            $panaLa = Carbon::parse($filtre['pana_la'])->addDay()->format('Y-m-d 00:00:00');
            $q->where('s.raportata_la', '<', $panaLa);
        }

        if (!empty($filtre['hala'])) {
            $q->where('e.hala', $filtre['hala']);
        }

        if (!empty($filtre['id_echipament'])) {
            $q->where('s.id_echipament', (int) $filtre['id_echipament']);
        }

        if (!empty($filtre['prioritate'])) {
            $q->where('e.prioritate', (int) $filtre['prioritate']);
        }

        if (!empty($filtre['stadiu'])) {
            if ($filtre['stadiu'] === 'nepreluata') {
                $q->whereNull('i.id_interventie');
            } else {
                $q->where('i.stare', $filtre['stadiu']);
            }
        }

        if (!empty($filtre['id_operator'])) {
            $q->where('s.id_operator', (int) $filtre['id_operator']);
        }

        if (!empty($filtre['id_mecanic'])) {
            $idMec = (int) $filtre['id_mecanic'];
            $q->where(function ($w) use ($idMec) {
                $w->where('i.id_mecanic', $idMec)
                    ->orWhereExists(function ($sub) use ($idMec) {
                        $sub->select(DB::raw(1))
                            ->from('istoric_interventie as hi')
                            ->whereColumn('hi.id_interventie', 'i.id_interventie')
                            ->where(function ($hw) use ($idMec) {
                                $hw->where('hi.id_autor', $idMec)
                                    ->orWhere('hi.id_mecanic_vechi', $idMec)
                                    ->orWhere('hi.id_mecanic_nou', $idMec);
                            });
                    });
            });
        }

        if (!empty($filtre['cautare'])) {
            $like = '%' . addcslashes($filtre['cautare'], '%_\\') . '%';
            $q->where(function ($w) use ($like, $colDescriere) {
                $w->where('e.cod', 'like', $like)
                    ->orWhere('e.denumire', 'like', $like)
                    ->orWhere('i.constatari', 'like', $like)
                    ->orWhere('i.lucrari', 'like', $like);
                if ($colDescriere !== null) {
                    $w->orWhere("s.{$colDescriere}", 'like', $like);
                }
            });
        }

        $sesizari = $q
            ->selectRaw("
                s.id_sesizare,
                s.id_echipament,
                s.id_operator,
                s.raportata_la,
                {$selectDescriere},
                e.cod AS echipament_cod,
                e.denumire AS echipament_denumire,
                e.hala,
                e.prioritate,
                {$selectScos},
                op.nume_complet AS operator_nume,
                i.id_interventie,
                i.id_mecanic,
                i.stare AS stare_interventie,
                i.preluata_la,
                i.finalizata_la,
                i.constatari,
                i.lucrari,
                mec.nume_complet AS mecanic_nume,
                o.id_oprire,
                o.oprita_la,
                o.reluata_la,
                o.necesita_reparatie,
                {$selectComanda}
            ")
            ->orderByDesc('s.raportata_la')
            ->orderByDesc('s.id_sesizare')
            ->limit(2000)
            ->get();

        $idInterventii = $sesizari
            ->pluck('id_interventie')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $istoricPeInterventie = $this->incarcaIstoricInterventii($idInterventii);
        $piesePeInterventie = $this->incarcaPieseInterventii($idInterventii);

        $rezultat = [];

        foreach ($sesizari as $r) {
            $idInt = $r->id_interventie !== null ? (int) $r->id_interventie : null;
            $stadiu = $idInt === null ? 'nepreluata' : (string) $r->stare_interventie;

            $oprita = $r->oprita_la ? Carbon::parse($r->oprita_la) : null;
            $raportata = $r->raportata_la ? Carbon::parse($r->raportata_la) : null;
            $preluata = $r->preluata_la ? Carbon::parse($r->preluata_la) : null;
            $finalizata = $r->finalizata_la ? Carbon::parse($r->finalizata_la) : null;
            $reluata = $r->reluata_la ? Carbon::parse($r->reluata_la) : null;

            // Faza 1: Oprire -> Raportare
            $faza1Sec = null;
            if ($oprita && $raportata) {
                $diff = (int) $oprita->diffInSeconds($raportata, false);
                $faza1Sec = max(0, $diff);
            }

            // Faza 2: Raportare -> Preluare (MTTA)
            $faza2Sec = null;
            if ($raportata && $preluata) {
                $diff = (int) $raportata->diffInSeconds($preluata, false);
                $faza2Sec = max(0, $diff);
            }

            // Calcul exact timp petrecut în starea „in_asteptare” din istoric_interventie (C-24)
            $evenimente = $idInt !== null ? ($istoricPeInterventie[$idInt] ?? []) : [];
            $detaliiIstoric = $this->proceseazaIstoricInterventie(
                $evenimente,
                $stadiu,
                $finalizata,
                $acum,
                $r->mecanic_nume
            );

            // Faza 3: Preluare -> Finalizare (MTTR brut & net)
            $mttrBrutSec = null;
            $mttrNetSec = null;
            if ($preluata && $finalizata) {
                $mttrBrutSec = max(0, (int) $preluata->diffInSeconds($finalizata, false));
                $mttrNetSec = max(0, $mttrBrutSec - $detaliiIstoric['timp_asteptare_sec']);
            }

            // Faza 4: Finalizare -> Reluare producție (inclusiv întârziere activă C-27)
            $faza4Sec = null;
            if ($finalizata && $oprita) {
                $sfarsitReluare = $reluata ?? $acum;
                $diff = (int) $finalizata->diffInSeconds($sfarsitReluare, false);
                $faza4Sec = max(0, $diff);
            }

            // Downtime total (C-26: între oprire efectivă și reluare efectivă / NOW, indiferent de așteptare)
            $downtimeTotalSec = null;
            if ($oprita) {
                $sfarsitOprire = $reluata ?? $acum;
                $downtimeTotalSec = max(0, (int) $oprita->diffInSeconds($sfarsitOprire, false));
            }

            $pieseInfo = $idInt !== null ? ($piesePeInterventie[$idInt] ?? ['bucati' => 0, 'lista' => '']) : ['bucati' => 0, 'lista' => ''];

            $rezultat[] = [
                'id_sesizare' => (int) $r->id_sesizare,
                'id_echipament' => (int) $r->id_echipament,
                'id_interventie' => $idInt,
                'id_oprire' => $r->id_oprire !== null ? (int) $r->id_oprire : null,
                'echipament_cod' => $r->echipament_cod ?: $r->echipament_denumire,
                'echipament_denumire' => $r->echipament_denumire,
                'hala' => $r->hala,
                'prioritate' => (int) $r->prioritate,
                'echipament_activ' => (int) $r->scos_din_functiune === 0,
                'operator' => $r->operator_nume ?: '—',
                'descriere_problema' => (string) $r->descriere_problema,
                'executa_comanda_inainte' => $r->executa_comanda_inainte === null ? null : (bool) $r->executa_comanda_inainte,
                'necesita_reparatie' => $r->necesita_reparatie === null ? null : (bool) $r->necesita_reparatie,
                'stadiu' => $stadiu,
                'stadiu_eticheta' => self::ETICHETE_STADIU[$stadiu] ?? $stadiu,
                'id_mecanic' => $r->id_mecanic !== null ? (int) $r->id_mecanic : null,
                'mecanic' => $r->mecanic_nume ?: '—',
                'mecanici_implicati' => $detaliiIstoric['mecanici_implicati'],
                'nr_predari' => $detaliiIstoric['nr_predari'],
                'predari_evenimente' => $detaliiIstoric['predari_evenimente'],
                'oprita_la' => $r->oprita_la,
                'raportata_la' => $r->raportata_la,
                'preluata_la' => $r->preluata_la,
                'finalizata_la' => $r->finalizata_la,
                'reluata_la' => $r->reluata_la,
                'faza_1_raportare_sec' => $faza1Sec,
                'faza_2_mtta_sec' => $faza2Sec,
                'mttr_brut_sec' => $mttrBrutSec,
                'timp_asteptare_sec' => $detaliiIstoric['timp_asteptare_sec'],
                'intervale_asteptare' => $detaliiIstoric['intervale_asteptare'],
                'mttr_net_sec' => $mttrNetSec,
                'faza_4_reluare_sec' => $faza4Sec,
                'downtime_total_sec' => $downtimeTotalSec,
                'asteapta_reluare_c27' => $stadiu === 'finalizata' && $r->oprita_la !== null && $r->reluata_la === null,
                'constatari' => $r->constatari ?: '',
                'lucrari' => $r->lucrari ?: '',
                'piese_bucati' => $pieseInfo['bucati'],
                'piese_lista' => $pieseInfo['lista'],
            ];
        }

        return $rezultat;
    }

    // =========================================================================
    // Helperi interni
    // =========================================================================

    private function incarcaIstoricInterventii(array $idInterventii): array
    {
        if ($idInterventii === []) {
            return [];
        }

        $randuri = DB::table('istoric_interventie as h')
            ->leftJoin('utilizator as autor', 'autor.id_utilizator', '=', 'h.id_autor')
            ->leftJoin('utilizator as mv', 'mv.id_utilizator', '=', 'h.id_mecanic_vechi')
            ->leftJoin('utilizator as mn', 'mn.id_utilizator', '=', 'h.id_mecanic_nou')
            ->whereIn('h.id_interventie', $idInterventii)
            ->orderBy('h.id_interventie')
            ->orderBy('h.inregistrat_la')
            ->orderBy('h.id_eveniment')
            ->select([
                'h.id_interventie',
                'h.tip_eveniment',
                'h.inregistrat_la',
                'h.stare_veche',
                'h.stare_noua',
                'h.id_mecanic_vechi',
                'h.id_mecanic_nou',
                'autor.nume_complet as autor_nume',
                'mv.nume_complet as mecanic_vechi_nume',
                'mn.nume_complet as mecanic_nou_nume',
            ])
            ->get();

        $grupat = [];
        foreach ($randuri as $ev) {
            $grupat[(int) $ev->id_interventie][] = $ev;
        }

        return $grupat;
    }

    private function incarcaPieseInterventii(array $idInterventii): array
    {
        if ($idInterventii === []) {
            return [];
        }

        $randuri = DB::table('miscare_stoc as m')
            ->join('stoc_piesa as sp', 'sp.id_stoc', '=', 'm.id_stoc')
            ->join('articol as a', 'a.id_articol', '=', 'sp.id_articol')
            ->whereIn('m.id_interventie', $idInterventii)
            ->where('m.tip', 'eliberare')
            ->select([
                'm.id_interventie',
                'm.variatie_cantitate',
                'a.cod_articol',
            ])
            ->get();

        $peInt = [];
        foreach ($randuri as $r) {
            $idInt = (int) $r->id_interventie;
            $cant = abs((int) $r->variatie_cantitate);
            if (!isset($peInt[$idInt])) {
                $peInt[$idInt] = ['bucati' => 0, 'coduri' => []];
            }
            $peInt[$idInt]['bucati'] += $cant;
            $peInt[$idInt]['coduri'][$r->cod_articol] = ($peInt[$idInt]['coduri'][$r->cod_articol] ?? 0) + $cant;
        }

        $rezultat = [];
        foreach ($peInt as $idInt => $info) {
            $pieseStr = [];
            foreach ($info['coduri'] as $cod => $c) {
                $pieseStr[] = "{$cod} × {$c}";
            }
            $rezultat[$idInt] = [
                'bucati' => $info['bucati'],
                'lista' => implode(', ', $pieseStr),
            ];
        }

        return $rezultat;
    }

    private function proceseazaIstoricInterventie(
        array $evenimente,
        string $stadiuCurent,
        ?Carbon $finalizataLa,
        Carbon $acum,
        ?string $mecanicResponsabil
    ): array {
        $startAsteptare = null;
        $timpAsteptareSec = 0;
        $intervaleAsteptare = 0;
        $nrPredari = 0;
        $mecanici = [];
        $predariEvenimente = [];

        if ($mecanicResponsabil) {
            $mecanici[$mecanicResponsabil] = true;
        }

        foreach ($evenimente as $ev) {
            if ($ev->mecanic_vechi_nume) {
                $mecanici[$ev->mecanic_vechi_nume] = true;
            }
            if ($ev->mecanic_nou_nume) {
                $mecanici[$ev->mecanic_nou_nume] = true;
            }
            if ($ev->tip_eveniment === 'preluare' && $ev->autor_nume) {
                $mecanici[$ev->autor_nume] = true;
            }

            if ($ev->tip_eveniment === 'predare') {
                $nrPredari++;
                $predariEvenimente[] = [
                    'id_vechi' => $ev->id_mecanic_vechi !== null ? (int) $ev->id_mecanic_vechi : null,
                    'nume_vechi' => $ev->mecanic_vechi_nume,
                    'id_nou' => $ev->id_mecanic_nou !== null ? (int) $ev->id_mecanic_nou : null,
                    'nume_nou' => $ev->mecanic_nou_nume,
                ];
            }

            if ($ev->tip_eveniment === 'schimbare_stare' && $ev->inregistrat_la) {
                $moment = Carbon::parse($ev->inregistrat_la);
                if ($ev->stare_noua === 'in_asteptare' && $startAsteptare === null) {
                    $startAsteptare = $moment;
                } elseif ($ev->stare_noua !== 'in_asteptare' && $startAsteptare !== null) {
                    $timpAsteptareSec += max(0, (int) $startAsteptare->diffInSeconds($moment, false));
                    $intervaleAsteptare++;
                    $startAsteptare = null;
                }
            }
        }

        // Dacă intervenția este încă „in_asteptare” sau s-a finalizat fără un eveniment explicit de ieșire:
        if ($startAsteptare !== null) {
            $capat = ($stadiuCurent === 'finalizata' && $finalizataLa !== null) ? $finalizataLa : $acum;
            $timpAsteptareSec += max(0, (int) $startAsteptare->diffInSeconds($capat, false));
            $intervaleAsteptare++;
        }

        return [
            'timp_asteptare_sec' => $timpAsteptareSec,
            'intervale_asteptare' => $intervaleAsteptare,
            'nr_predari' => $nrPredari,
            'mecanici_implicati' => array_keys($mecanici),
            'predari_evenimente' => $predariEvenimente,
        ];
    }

    private function agregheazaFaze(array $randuri): array
    {
        $colectii = [
            'f1' => [],
            'f2' => [],
            'mttr_brut' => [],
            'mttr_net' => [],
            'asteptare' => [],
            'f4' => [],
            'downtime' => [],
        ];

        foreach ($randuri as $r) {
            if ($r['faza_1_raportare_sec'] !== null) {
                $colectii['f1'][] = $r['faza_1_raportare_sec'];
            }
            if ($r['faza_2_mtta_sec'] !== null) {
                $colectii['f2'][] = $r['faza_2_mtta_sec'];
            }
            if ($r['mttr_brut_sec'] !== null) {
                $colectii['mttr_brut'][] = $r['mttr_brut_sec'];
                $colectii['mttr_net'][] = $r['mttr_net_sec'];
                $colectii['asteptare'][] = $r['timp_asteptare_sec'];
            } elseif ($r['timp_asteptare_sec'] > 0) {
                $colectii['asteptare'][] = $r['timp_asteptare_sec'];
            }
            if ($r['faza_4_reluare_sec'] !== null) {
                $colectii['f4'][] = $r['faza_4_reluare_sec'];
            }
            if ($r['downtime_total_sec'] !== null) {
                $colectii['downtime'][] = $r['downtime_total_sec'];
            }
        }

        $medie = fn (array $v) => $v !== [] ? (int) round(array_sum($v) / count($v)) : null;

        return [
            'faza_1_raportare_sec' => $medie($colectii['f1']),
            'faza_2_mtta_sec' => $medie($colectii['f2']),
            'mttr_brut_sec' => $medie($colectii['mttr_brut']),
            'faza_3a_mttr_net_sec' => $medie($colectii['mttr_net']),
            'faza_3b_asteptare_sec' => $medie($colectii['asteptare']),
            'faza_4_reluare_sec' => $medie($colectii['f4']),
            'downtime_mediu_sec' => $medie($colectii['downtime']),
            'esantion_opriri' => count($colectii['downtime']),
            'esantion_finalizate' => count($colectii['mttr_brut']),
        ];
    }

    private function calculeazaFereastraSecunde(array $filtre, Carbon $acum): int
    {
        if (!empty($filtre['de_la']) && !empty($filtre['pana_la'])) {
            $start = Carbon::parse($filtre['de_la'])->startOfDay();
            $end = Carbon::parse($filtre['pana_la'])->endOfDay();
            if ($end->gt($acum)) {
                $end = $acum->copy();
            }

            return max(3600, (int) $start->diffInSeconds($end, false));
        }

        if (!empty($filtre['de_la'])) {
            $start = Carbon::parse($filtre['de_la'])->startOfDay();

            return max(3600, (int) $start->diffInSeconds($acum, false));
        }

        // Implicit 30 de zile pentru calculul disponibilității (%) când nu e aleasă o perioadă.
        return 30 * 86400;
    }

    private function calculeazaFiabilitateUtilaje(array $filtre, array $randuri, int $fereastraSecunde): array
    {
        $areScos = Schema::hasColumn('echipament', 'scos_din_functiune');
        $eqQuery = DB::table('echipament');

        if (!empty($filtre['hala'])) {
            $eqQuery->where('hala', $filtre['hala']);
        }
        if (!empty($filtre['id_echipament'])) {
            $eqQuery->where('id_echipament', (int) $filtre['id_echipament']);
        }
        if (!empty($filtre['prioritate'])) {
            $eqQuery->where('prioritate', (int) $filtre['prioritate']);
        }

        $coloane = ['id_echipament', 'cod', 'denumire', 'hala', 'prioritate'];
        if ($areScos) {
            $coloane[] = 'scos_din_functiune';
        }

        $echipamente = $eqQuery->get($coloane);

        $stat = [];
        foreach ($echipamente as $e) {
            $stat[(int) $e->id_echipament] = [
                'id_echipament' => (int) $e->id_echipament,
                'cod' => $e->cod ?: $e->denumire,
                'denumire' => $e->denumire,
                'hala' => $e->hala,
                'prioritate' => (int) $e->prioritate,
                'activ' => !$areScos || (int) ($e->scos_din_functiune ?? 0) === 0,
                'nr_defecte' => 0,
                'nr_opriri' => 0,
                'downtime_total_sec' => 0,
                'timp_asteptare_sec' => 0,
                'piese_consumate' => 0,
                'mttr_valori' => [],
            ];
        }

        foreach ($randuri as $r) {
            $id = $r['id_echipament'];
            if (!isset($stat[$id])) {
                continue;
            }
            $stat[$id]['nr_defecte']++;
            if ($r['oprita_la'] !== null) {
                $stat[$id]['nr_opriri']++;
            }
            $stat[$id]['downtime_total_sec'] += (int) ($r['downtime_total_sec'] ?? 0);
            $stat[$id]['timp_asteptare_sec'] += (int) $r['timp_asteptare_sec'];
            $stat[$id]['piese_consumate'] += (int) $r['piese_bucati'];
            if ($r['mttr_brut_sec'] !== null) {
                $stat[$id]['mttr_valori'][] = $r['mttr_brut_sec'];
            }
        }

        $lista = [];
        foreach ($stat as $s) {
            $downClamped = min($fereastraSecunde, $s['downtime_total_sec']);
            $disponibilitate = round((1 - ($downClamped / max(1, $fereastraSecunde))) * 100, 2);
            $mttr = $s['mttr_valori'] !== [] ? (int) round(array_sum($s['mttr_valori']) / count($s['mttr_valori'])) : null;

            $lista[] = [
                'id_echipament' => $s['id_echipament'],
                'cod' => $s['cod'],
                'denumire' => $s['denumire'],
                'hala' => $s['hala'],
                'prioritate' => $s['prioritate'],
                'activ' => $s['activ'],
                'nr_defecte' => $s['nr_defecte'],
                'nr_opriri' => $s['nr_opriri'],
                'downtime_total_sec' => $s['downtime_total_sec'],
                'timp_asteptare_sec' => $s['timp_asteptare_sec'],
                'disponibilitate_procent' => max(0.0, min(100.0, $disponibilitate)),
                'mttr_mediu_sec' => $mttr,
                'piese_consumate' => $s['piese_consumate'],
            ];
        }

        usort($lista, function (array $a, array $b) {
            return ($b['downtime_total_sec'] <=> $a['downtime_total_sec'])
                ?: ($b['nr_defecte'] <=> $a['nr_defecte'])
                ?: strcmp($a['denumire'], $b['denumire']);
        });

        return $lista;
    }

    private function calculeazaActivitateMecanici(array $randuri): array
    {
        $stat = [];

        $asigura = function (int $id, string $nume) use (&$stat) {
            if (!isset($stat[$id])) {
                $stat[$id] = [
                    'id_mecanic' => $id,
                    'nume' => $nume,
                    'preluate' => 0,
                    'finalizate' => 0,
                    'in_lucru' => 0,
                    'in_asteptare' => 0,
                    'predari_facute' => 0,
                    'predari_primite' => 0,
                    'piese_consumate' => 0,
                    'mttr_valori' => [],
                ];
            }
        };

        foreach ($randuri as $r) {
            if ($r['id_mecanic'] !== null) {
                $asigura($r['id_mecanic'], $r['mecanic']);
                $id = $r['id_mecanic'];
                $stat[$id]['preluate']++;
                $stat[$id]['piese_consumate'] += (int) $r['piese_bucati'];

                if ($r['stadiu'] === 'finalizata') {
                    $stat[$id]['finalizate']++;
                } elseif ($r['stadiu'] === 'in_lucru') {
                    $stat[$id]['in_lucru']++;
                } elseif ($r['stadiu'] === 'in_asteptare') {
                    $stat[$id]['in_asteptare']++;
                }

                if ($r['mttr_brut_sec'] !== null) {
                    $stat[$id]['mttr_valori'][] = $r['mttr_brut_sec'];
                }
            }

            foreach ($r['predari_evenimente'] as $p) {
                if ($p['id_vechi'] !== null && $p['nume_vechi']) {
                    $asigura($p['id_vechi'], $p['nume_vechi']);
                    $stat[$p['id_vechi']]['predari_facute']++;
                }
                if ($p['id_nou'] !== null && $p['nume_nou']) {
                    $asigura($p['id_nou'], $p['nume_nou']);
                    $stat[$p['id_nou']]['predari_primite']++;
                }
            }
        }

        $lista = [];
        foreach ($stat as $s) {
            $mttr = $s['mttr_valori'] !== [] ? (int) round(array_sum($s['mttr_valori']) / count($s['mttr_valori'])) : null;
            $lista[] = [
                'id_mecanic' => $s['id_mecanic'],
                'nume' => $s['nume'],
                'preluate' => $s['preluate'],
                'finalizate' => $s['finalizate'],
                'in_lucru' => $s['in_lucru'],
                'in_asteptare' => $s['in_asteptare'],
                'predari_facute' => $s['predari_facute'],
                'predari_primite' => $s['predari_primite'],
                'piese_consumate' => $s['piese_consumate'],
                'mttr_mediu_sec' => $mttr,
            ];
        }

        usort($lista, fn ($a, $b) => ($b['preluate'] <=> $a['preluate']) ?: strcmp($a['nume'], $b['nume']));

        return $lista;
    }

    public static function formateazaSecunde(?int $secunde): string
    {
        if ($secunde === null) {
            return '';
        }
        $s = max(0, $secunde);
        $zile = intdiv($s, 86400);
        $ore = intdiv($s % 86400, 3600);
        $min = intdiv($s % 3600, 60);
        $sec = $s % 60;

        if ($zile > 0) {
            return "{$zile}z {$ore}h {$min}m {$sec}s";
        }
        if ($ore > 0) {
            return "{$ore}h {$min}m {$sec}s";
        }
        if ($min > 0) {
            return "{$min}m {$sec}s";
        }

        return "{$sec}s";
    }
}
