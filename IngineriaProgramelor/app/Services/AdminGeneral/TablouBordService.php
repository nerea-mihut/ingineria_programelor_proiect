<?php

namespace App\Services\AdminGeneral;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// SERVICIU: datele pentru Tab 1 — Tablou de Bord Executiv & Supraveghere Live
// (C-01, C-02, C-08, C-16, C-17, C-19, C-26, C-27 din SRS).
// Citește exclusiv din tabelele existente în gestiune_cnc.sql, fără a modifica date.
class TablouBordService
{
    public function colecteaza(int $zileGrafic = 14): array
    {
        $zile = in_array($zileGrafic, [14, 30], true) ? $zileGrafic : 14;
        $acum = Carbon::now();
        $areScos = Schema::hasColumn('echipament', 'scos_din_functiune');
        $colComanda = Schema::hasColumn('oprire', 'executa_comanda_inainte')
            ? 'executa_comanda_inainte'
            : (Schema::hasColumn('oprire', 'executa_comanda') ? 'executa_comanda' : null);

        $echipamente = $this->incarcaEchipamente($areScos);
        $sesizariDeschise = $this->incarcaSesizariDeschise($colComanda);

        // Grupăm sesizările deschise per echipament pentru a calcula starea fiecărui utilaj.
        $deschisePeEchipament = [];
        foreach ($sesizariDeschise as $s) {
            $deschisePeEchipament[(int) $s->id_echipament][] = $s;
        }

        $stareUtilaje = $this->calculeazaStareEchipamente($echipamente, $deschisePeEchipament, $areScos);
        $coadaOperativa = $this->construiesteCoadaOperativa($sesizariDeschise, $acum);
        $alerteC27 = $this->incarcaAlerteC27($acum);
        $kpiStoc = $this->calculeazaKpiStoc();
        $kpiSecuritate = $this->calculeazaKpiSecuritate($acum);
        $kpiPerformanta = $this->calculeazaKpiPerformanta($acum);
        $evolutie = $this->calculeazaEvolutieZilnica($zile, $acum);

        // Vechimea celei mai vechi sesizări P1 nepreluate.
        $p1Nepreluate = array_values(array_filter(
            $coadaOperativa,
            fn (array $r) => $r['prioritate'] === 1 && $r['stadiu'] === 'nepreluata'
        ));
        $vechimeMaxP1 = null;
        if ($p1Nepreluate !== []) {
            $vechimeMaxP1 = max(array_column($p1Nepreluate, 'vechime_secunde'));
        }

        $repaus = $this->numaraRepaus();

        $contorSesizari = [
            'deschise_total' => count($coadaOperativa),
            'nepreluate' => count(array_filter($coadaOperativa, fn (array $r) => $r['stadiu'] === 'nepreluata')),
            'in_lucru' => count(array_filter($coadaOperativa, fn (array $r) => $r['stadiu'] === 'in_lucru')),
            'in_asteptare' => count(array_filter($coadaOperativa, fn (array $r) => $r['stadiu'] === 'in_asteptare')),
            'repaus' => $repaus,
            'p1_nepreluate' => count($p1Nepreluate),
            'vechime_max_p1_secunde' => $vechimeMaxP1,
        ];

        return [
            'actualizat_la' => $acum->copy()->setTimezone('Europe/Bucharest')->format('H:i:s'),
            'data_curenta' => $acum->copy()->setTimezone('Europe/Bucharest')->format('d.m.Y'),
            'zile_grafic' => $zile,
            'kpi' => [
                'echipamente' => $stareUtilaje['sumar'],
                'sesizari' => $contorSesizari,
                'stoc' => $kpiStoc,
                'securitate' => $kpiSecuritate,
                'performanta_30z' => $kpiPerformanta,
            ],
            'alerte_c27' => $alerteC27,
            'coada_operativa' => $coadaOperativa,
            'distributie_hale' => $stareUtilaje['hale'],
            'evolutie_zilnica' => $evolutie,
        ];
    }

    // Intervenție finalizată, dar operatorul nu a confirmat încă reluarea (sesizare.reluata_la IS NULL).
    private function numaraRepaus(): int
    {
        return DB::table('sesizare as s')
            ->join('interventie as i', function ($join) {
                $join->on('i.id_sesizare', '=', 's.id_sesizare')
                    ->where('i.stare', 'finalizata');
            })
            ->whereNull('s.reluata_la')
            ->count();
    }

    private function incarcaEchipamente(bool $areScos)
    {
        $coloane = ['id_echipament', 'cod', 'denumire', 'hala', 'prioritate'];
        if ($areScos) {
            $coloane[] = 'scos_din_functiune';
        }

        return DB::table('echipament')
            ->orderBy('hala')
            ->orderBy('prioritate')
            ->orderBy('denumire')
            ->get($coloane);
    }

    private function incarcaSesizariDeschise(?string $colComanda)
    {
        $selectComanda = $colComanda !== null
            ? "o.{$colComanda} AS executa_comanda_inainte"
            : '0 AS executa_comanda_inainte';

        return DB::table('sesizare as s')
            ->join('echipament as e', 'e.id_echipament', '=', 's.id_echipament')
            ->leftJoin('utilizator as op', 'op.id_utilizator', '=', 's.id_operator')
            ->leftJoin('interventie as i', 'i.id_sesizare', '=', 's.id_sesizare')
            ->leftJoin('utilizator as mec', 'mec.id_utilizator', '=', 'i.id_mecanic')
            ->leftJoin('oprire as o', function ($join) {
                $join->on('o.id_sesizare', '=', 's.id_sesizare')
                    ->whereRaw('o.id_oprire = (SELECT MAX(o2.id_oprire) FROM oprire o2 WHERE o2.id_sesizare = s.id_sesizare)');
            })
            ->where(function ($q) {
                $q->whereNull('i.id_interventie')
                    ->orWhere('i.stare', '<>', 'finalizata');
            })
            ->selectRaw("
                s.id_sesizare,
                s.id_echipament,
                s.descriere_problema,
                s.raportata_la,
                e.cod AS echipament_cod,
                e.denumire AS echipament_denumire,
                e.hala,
                e.prioritate,
                op.nume_complet AS operator_nume,
                i.id_interventie,
                i.stare AS stare_interventie,
                i.preluata_la,
                mec.nume_complet AS mecanic_nume,
                o.id_oprire,
                o.oprita_la,
                o.reluata_la,
                o.necesita_reparatie,
                {$selectComanda}
            ")
            // Ordonare RF-019: P1 primele, strict de la cea mai veche la cea mai nouă.
            ->orderBy('e.prioritate')
            ->orderByRaw("CASE WHEN i.id_interventie IS NULL THEN 0 WHEN i.stare = 'in_lucru' THEN 1 ELSE 2 END")
            ->orderBy('s.raportata_la')
            ->orderBy('s.id_sesizare')
            ->get();
    }

    private function calculeazaStareEchipamente($echipamente, array $deschisePeEchipament, bool $areScos): array
    {
        $rang = ['nepreluata' => 0, 'in_lucru' => 1, 'in_asteptare' => 2];

        $sumar = [
            'total' => 0,
            'active' => 0,
            'inactive' => 0,
            'functioneaza' => 0,
            'nepreluate' => 0,
            'in_lucru' => 0,
            'in_asteptare' => 0,
            'disponibilitate_procent' => 100.0,
        ];

        $hale = [];

        foreach ($echipamente as $e) {
            $sumar['total']++;
            $hala = (string) ($e->hala ?: 'Fără hală');

            if (!isset($hale[$hala])) {
                $hale[$hala] = [
                    'hala' => $hala,
                    'total' => 0,
                    'active' => 0,
                    'functioneaza' => 0,
                    'nepreluate' => 0,
                    'in_lucru' => 0,
                    'in_asteptare' => 0,
                    'inactive' => 0,
                    'disponibilitate_procent' => 100.0,
                ];
            }

            $hale[$hala]['total']++;
            $inactiv = $areScos && (int) ($e->scos_din_functiune ?? 0) === 1;

            if ($inactiv) {
                $sumar['inactive']++;
                $hale[$hala]['inactive']++;
                continue;
            }

            $sumar['active']++;
            $hale[$hala]['active']++;

            $sesizari = $deschisePeEchipament[(int) $e->id_echipament] ?? [];
            $stadiu = 'functioneaza';

            foreach ($sesizari as $s) {
                $st = $s->id_interventie === null ? 'nepreluata' : (string) $s->stare_interventie;
                if ($stadiu === 'functioneaza' || ($rang[$st] ?? 9) < ($rang[$stadiu] ?? 9)) {
                    $stadiu = $st;
                }
            }

            if ($stadiu === 'nepreluata') {
                $sumar['nepreluate']++;
                $hale[$hala]['nepreluate']++;
            } elseif ($stadiu === 'in_lucru') {
                $sumar['in_lucru']++;
                $hale[$hala]['in_lucru']++;
            } elseif ($stadiu === 'in_asteptare') {
                $sumar['in_asteptare']++;
                $hale[$hala]['in_asteptare']++;
            } else {
                $sumar['functioneaza']++;
                $hale[$hala]['functioneaza']++;
            }
        }

        if ($sumar['active'] > 0) {
            $sumar['disponibilitate_procent'] = round(($sumar['functioneaza'] / $sumar['active']) * 100, 1);
        }

        foreach ($hale as &$h) {
            if ($h['active'] > 0) {
                $h['disponibilitate_procent'] = round(($h['functioneaza'] / $h['active']) * 100, 1);
            }
        }
        unset($h);

        return [
            'sumar' => $sumar,
            'hale' => array_values($hale),
        ];
    }

    private function construiesteCoadaOperativa($sesizariDeschise, Carbon $acum): array
    {
        $coada = [];

        foreach ($sesizariDeschise as $r) {
            $stadiu = $r->id_interventie === null ? 'nepreluata' : (string) $r->stare_interventie;
            $raportata = $r->raportata_la ? Carbon::parse($r->raportata_la) : null;
            $vechimeSec = $raportata ? max(0, (int) $raportata->diffInSeconds($acum, false)) : 0;

            $secundeOprire = null;
            if ($r->oprita_la) {
                $oprita = Carbon::parse($r->oprita_la);
                $sfarsit = $r->reluata_la ? Carbon::parse($r->reluata_la) : $acum;
                $secundeOprire = max(0, (int) $oprita->diffInSeconds($sfarsit, false));
            }

            // Semnalizare roșu critic (RF-017): nepreluată + oprire deschisă + executa comandă + necesită reparație.
            $criticRosu = $stadiu === 'nepreluata'
                && $r->id_oprire !== null
                && $r->reluata_la === null
                && (int) $r->executa_comanda_inainte === 1
                && (int) $r->necesita_reparatie === 1;

            $coada[] = [
                'id_sesizare' => (int) $r->id_sesizare,
                'prioritate' => (int) $r->prioritate,
                'echipament_cod' => $r->echipament_cod ?: $r->echipament_denumire,
                'echipament_denumire' => $r->echipament_denumire,
                'hala' => $r->hala,
                'problema' => $r->descriere_problema,
                'operator' => $r->operator_nume ?: '—',
                'raportata_la' => $r->raportata_la,
                'vechime_secunde' => $vechimeSec,
                'stadiu' => $stadiu,
                'critic_rosu' => $criticRosu,
                'mecanic' => $r->mecanic_nume,
                'preluata_la' => $r->preluata_la,
                'oprita_la' => $r->oprita_la,
                'secunde_oprire' => $secundeOprire,
            ];
        }

        // Pentru prioritatea 1, RF-019 impune strict ordinea de la cea mai veche la cea mai nouă.
        usort($coada, function (array $a, array $b) {
            if ($a['prioritate'] !== $b['prioritate']) {
                return $a['prioritate'] <=> $b['prioritate'];
            }

            if ($a['prioritate'] === 1) {
                return strcmp((string) $a['raportata_la'], (string) $b['raportata_la'])
                    ?: ($a['id_sesizare'] <=> $b['id_sesizare']);
            }

            $ordStadiu = ['nepreluata' => 0, 'in_lucru' => 1, 'in_asteptare' => 2];
            $cmpStadiu = ($ordStadiu[$a['stadiu']] ?? 9) <=> ($ordStadiu[$b['stadiu']] ?? 9);

            return $cmpStadiu !== 0
                ? $cmpStadiu
                : (strcmp((string) $a['raportata_la'], (string) $b['raportata_la'])
                    ?: ($a['id_sesizare'] <=> $b['id_sesizare']));
        });

        return $coada;
    }

    // C-27 / RF-027: Finalizarea reparației nu înseamnă automat reluarea producției.
    // Semnalează utilajele a căror intervenție este finalizată, dar oprirea are reluata_la IS NULL.
    private function incarcaAlerteC27(Carbon $acum): array
    {
        $randuri = DB::table('oprire as o')
            ->join('sesizare as s', 's.id_sesizare', '=', 'o.id_sesizare')
            ->join('echipament as e', 'e.id_echipament', '=', 's.id_echipament')
            ->join('interventie as i', 'i.id_sesizare', '=', 's.id_sesizare')
            ->leftJoin('utilizator as mec', 'mec.id_utilizator', '=', 'i.id_mecanic')
            ->whereNull('o.reluata_la')
            ->where('i.stare', 'finalizata')
            ->select([
                'o.id_oprire',
                'o.oprita_la',
                's.id_sesizare',
                's.descriere_problema',
                'e.cod as echipament_cod',
                'e.denumire as echipament_denumire',
                'e.hala',
                'e.prioritate',
                'i.id_interventie',
                'i.finalizata_la',
                'mec.nume_complet as mecanic_nume',
            ])
            ->orderBy('i.finalizata_la')
            ->get();

        $alerte = [];

        foreach ($randuri as $r) {
            $oprita = $r->oprita_la ? Carbon::parse($r->oprita_la) : null;
            $finalizata = $r->finalizata_la ? Carbon::parse($r->finalizata_la) : null;

            $alerte[] = [
                'id_oprire' => (int) $r->id_oprire,
                'id_sesizare' => (int) $r->id_sesizare,
                'id_interventie' => (int) $r->id_interventie,
                'echipament_cod' => $r->echipament_cod ?: $r->echipament_denumire,
                'echipament_denumire' => $r->echipament_denumire,
                'hala' => $r->hala,
                'prioritate' => (int) $r->prioritate,
                'problema' => $r->descriere_problema,
                'mecanic' => $r->mecanic_nume ?: '—',
                'oprita_la' => $r->oprita_la,
                'finalizata_la' => $r->finalizata_la,
                'secunde_de_la_finalizare' => $finalizata ? max(0, (int) $finalizata->diffInSeconds($acum, false)) : 0,
                'secunde_oprire_total' => $oprita ? max(0, (int) $oprita->diffInSeconds($acum, false)) : 0,
            ];
        }

        return $alerte;
    }

    private function calculeazaKpiStoc(): array
    {
        $articole = DB::table('articol as a')
            ->leftJoin('stoc_piesa as sp', 'sp.id_articol', '=', 'a.id_articol')
            ->where('a.arhivat', 0)
            ->groupBy('a.id_articol', 'a.prag_minim')
            ->selectRaw("
                a.id_articol,
                a.prag_minim,
                COALESCE(SUM(CASE WHEN sp.stare = 'utilizabila' THEN sp.cantitate ELSE 0 END), 0) AS utilizabil,
                COALESCE(SUM(CASE WHEN sp.stare <> 'utilizabila' THEN sp.cantitate ELSE 0 END), 0) AS neutilizabil
            ")
            ->get();

        $subPrag = 0;
        $stocZero = 0;
        $unitatiUtilizabile = 0;
        $unitatiNeutilizabile = 0;

        foreach ($articole as $a) {
            $util = (int) $a->utilizabil;
            $neutil = (int) $a->neutilizabil;
            $prag = (int) $a->prag_minim;

            $unitatiUtilizabile += $util;
            $unitatiNeutilizabile += $neutil;

            if ($util === 0) {
                $stocZero++;
            }
            if ($util <= $prag) {
                $subPrag++;
            }
        }

        return [
            'articole_active' => $articole->count(),
            'sub_prag' => $subPrag,
            'stoc_zero' => $stocZero,
            'unitati_utilizabile' => $unitatiUtilizabile,
            'unitati_neutilizabile' => $unitatiNeutilizabile,
        ];
    }

    private function calculeazaKpiSecuritate(Carbon $acum): array
    {
        $prag24h = $acum->copy()->subHours(24)->format('Y-m-d H:i:s');

        $cereriCont = DB::table('cerere_cont')
            ->where('stare', 'in_asteptare')
            ->count();

        $cereriResetare = DB::table('resetare_parola as rp')
            ->join('utilizator as u', 'u.id_utilizator', '=', 'rp.id_utilizator')
            ->where('rp.stare', 'solicitata')
            ->where('u.activ', 1)
            ->count();

        $esecuri24h = DB::table('incercare_acces')
            ->where('reusita', 0)
            ->where('moment', '>=', $prag24h)
            ->count();

        $utilizatoriActivi = DB::table('utilizator')
            ->where('activ', 1)
            ->count();

        $utilizatoriTotal = DB::table('utilizator')->count();

        return [
            'cereri_cont_asteptare' => $cereriCont,
            'cereri_resetare_asteptare' => $cereriResetare,
            'esecuri_24h' => $esecuri24h,
            'utilizatori_activi' => $utilizatoriActivi,
            'utilizatori_total' => $utilizatoriTotal,
        ];
    }

    private function calculeazaKpiPerformanta(Carbon $acum): array
    {
        $deLa30z = $acum->copy()->subDays(30);
        $deLa30zStr = $deLa30z->format('Y-m-d H:i:s');

        // Opriri active sau care se suprapun peste ultimele 30 de zile.
        $opriri = DB::table('oprire')
            ->where(function ($q) use ($deLa30zStr) {
                $q->whereNull('reluata_la')
                    ->orWhere('reluata_la', '>=', $deLa30zStr);
            })
            ->get(['oprita_la', 'reluata_la']);

        $downtimeTotalSec = 0;
        $opririActive = 0;

        foreach ($opriri as $o) {
            if ($o->reluata_la === null) {
                $opririActive++;
            }

            if (!$o->oprita_la) {
                continue;
            }

            $start = Carbon::parse($o->oprita_la);
            if ($start->lt($deLa30z)) {
                $start = $deLa30z->copy();
            }

            $sfarsit = $o->reluata_la ? Carbon::parse($o->reluata_la) : $acum;
            if ($sfarsit->gt($start)) {
                $downtimeTotalSec += (int) $start->diffInSeconds($sfarsit, false);
            }
        }

        // MTTA (raportare -> preluare) și MTTR (preluare -> finalizare) pe ultimele 30 zile.
        $interventii = DB::table('interventie as i')
            ->join('sesizare as s', 's.id_sesizare', '=', 'i.id_sesizare')
            ->where('i.preluata_la', '>=', $deLa30zStr)
            ->get(['s.raportata_la', 'i.preluata_la', 'i.finalizata_la', 'i.stare']);

        $mttaValori = [];
        $mttrValori = [];
        $finalizate = 0;

        foreach ($interventii as $iv) {
            if ($iv->raportata_la && $iv->preluata_la) {
                $diff = Carbon::parse($iv->raportata_la)->diffInSeconds(Carbon::parse($iv->preluata_la), false);
                if ($diff >= 0) {
                    $mttaValori[] = (int) $diff;
                }
            }

            if ($iv->stare === 'finalizata' && $iv->preluata_la && $iv->finalizata_la) {
                $finalizate++;
                $diff = Carbon::parse($iv->preluata_la)->diffInSeconds(Carbon::parse($iv->finalizata_la), false);
                if ($diff >= 0) {
                    $mttrValori[] = (int) $diff;
                }
            }
        }

        return [
            'downtime_total_secunde' => $downtimeTotalSec,
            'opriri_active' => $opririActive,
            'mtta_secunde' => $mttaValori !== [] ? (int) round(array_sum($mttaValori) / count($mttaValori)) : null,
            'mttr_secunde' => $mttrValori !== [] ? (int) round(array_sum($mttrValori) / count($mttrValori)) : null,
            'interventii_preluate_30z' => $interventii->count(),
            'interventii_finalizate_30z' => $finalizate,
        ];
    }

    private function calculeazaEvolutieZilnica(int $zile, Carbon $acum): array
    {
        $inceput = $acum->copy()->startOfDay()->subDays($zile - 1);
        $inceputStr = $inceput->format('Y-m-d H:i:s');

        $sesizariBrut = DB::table('sesizare')
            ->where('raportata_la', '>=', $inceputStr)
            ->pluck('raportata_la');

        $miscariBrut = DB::table('miscare_stoc')
            ->where('inregistrata_la', '>=', $inceputStr)
            ->get(['inregistrata_la', 'tip']);

        $peZi = [];
        for ($i = 0; $i < $zile; $i++) {
            $zi = $inceput->copy()->addDays($i);
            $cheie = $zi->format('Y-m-d');
            $peZi[$cheie] = [
                'data' => $cheie,
                'eticheta' => $zi->format('d.m'),
                'sesizari' => 0,
                'miscari_stoc' => 0,
                'eliberari' => 0,
            ];
        }

        foreach ($sesizariBrut as $moment) {
            $cheie = substr((string) $moment, 0, 10);
            if (isset($peZi[$cheie])) {
                $peZi[$cheie]['sesizari']++;
            }
        }

        foreach ($miscariBrut as $m) {
            $cheie = substr((string) $m->inregistrata_la, 0, 10);
            if (isset($peZi[$cheie])) {
                $peZi[$cheie]['miscari_stoc']++;
                if ($m->tip === 'eliberare') {
                    $peZi[$cheie]['eliberari']++;
                }
            }
        }

        return array_values($peZi);
    }
}
