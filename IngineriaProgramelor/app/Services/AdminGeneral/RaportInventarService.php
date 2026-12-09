<?php

namespace App\Services\AdminGeneral;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

// SERVICIU: logică server-side pentru Tab 2 (Rapoarte Avansate de Inventar C-32, C-11, C-09)
// și Tab 3 (Alerte Stoc & Editor Praguri Minime C-08).
// Citește din tabelele existente în gestiune_cnc.sql; singura scriere permisă este articol.prag_minim (C-08).
class RaportInventarService
{
    public const TIPURI_MISCARE = ['receptie', 'eliberare', 'corectie', 'eliminare', 'reintroducere'];

    public const STARI_STOC = ['utilizabila', 'defecta', 'de_verificat'];

    public const ETICHETE_TIP = [
        'receptie' => 'Recepție',
        'eliberare' => 'Eliberare',
        'corectie' => 'Corecție',
        'eliminare' => 'Eliminare',
        'reintroducere' => 'Reintroducere',
    ];

    public const ETICHETE_STARE = [
        'utilizabila' => 'Utilizabilă',
        'defecta' => 'Defectă',
        'de_verificat' => 'De verificat',
    ];

    private const PE_PAGINA_MISCARI = 40;

    /**
     * Liste distincte pentru dropdown-urile de filtrare din Tab 2.
     */
    public function optiuniFiltre(): array
    {
        $categorii = DB::table('articol')
            ->select('categorie')
            ->distinct()
            ->orderBy('categorie')
            ->pluck('categorie')
            ->all();

        $hale = DB::table('amplasare')
            ->select('hala')
            ->distinct()
            ->orderBy('hala')
            ->pluck('hala')
            ->all();

        $rotomate = DB::table('amplasare')
            ->select('rotomat')
            ->distinct()
            ->orderByRaw('LENGTH(rotomat), rotomat')
            ->pluck('rotomat')
            ->all();

        $rafturi = DB::table('amplasare')
            ->select('raft')
            ->distinct()
            ->orderByRaw('LENGTH(raft), raft')
            ->pluck('raft')
            ->all();

        $utilizatori = DB::table('utilizator')
            ->select('id_utilizator as id', 'nume_complet as nume', 'activ')
            ->orderBy('nume_complet')
            ->get()
            ->map(fn ($u) => [
                'id' => (int) $u->id,
                'nume' => $u->nume,
                'activ' => (bool) $u->activ,
            ])
            ->all();

        return [
            'categorii' => $categorii,
            'hale' => $hale,
            'rotomate' => $rotomate,
            'rafturi' => $rafturi,
            'stari' => self::STARI_STOC,
            'tipuri' => self::TIPURI_MISCARE,
            'utilizatori' => $utilizatori,
        ];
    }

    /**
     * Datele complete pentru Tab 2 (C-32 + C-09 + C-11), filtrate server-side.
     */
    public function raportComplet(array $filtre): array
    {
        $pagina = max(1, (int) ($filtre['pagina'] ?? 1));

        // 1. Stoc curent filtrat (pe articole & poziții) + sumar pe categorii și hale.
        $stocDate = $this->calculeazaStocCurent($filtre);

        // 2. Mișcări de stoc filtrate (paginate + totaluri intrări/ieșiri).
        $miscariDate = $this->calculeazaMiscari($filtre, $pagina);

        // 3. Analiză consum piese pe echipamente (C-09) + top articole consumate.
        $consumDate = $this->calculeazaConsumEchipamente($filtre);

        // 4. Registru dedicat stoc neutilizabil (C-11: defecta + de_verificat).
        $neutilizabilDate = $this->calculeazaStocNeutilizabil($filtre);

        return [
            'filtre_active' => $filtre,
            'optiuni' => $this->optiuniFiltre(),
            'sumar' => [
                'articole_potrivite' => count($stocDate['articole']),
                'unitati_totale' => $stocDate['totaluri']['total'],
                'unitati_utilizabile' => $stocDate['totaluri']['utilizabil'],
                'unitati_defecte' => $stocDate['totaluri']['defect'],
                'unitati_de_verificat' => $stocDate['totaluri']['de_verificat'],
                'articole_sub_prag' => $stocDate['totaluri']['sub_prag'],
                'pondere_neutilizabil_procent' => $stocDate['totaluri']['total'] > 0
                    ? round((($stocDate['totaluri']['defect'] + $stocDate['totaluri']['de_verificat']) / $stocDate['totaluri']['total']) * 100, 1)
                    : 0.0,
                'miscari_total' => $miscariDate['total'],
                'miscari_intrari' => $miscariDate['intrari'],
                'miscari_iesiri' => $miscariDate['iesiri'],
                'consum_eliberat_buc' => $consumDate['total_bucati'],
            ],
            'stoc_curent' => $stocDate['articole'],
            'agregare_categorii' => $stocDate['pe_categorii'],
            'agregare_hale' => $stocDate['pe_hale'],
            'miscari' => $miscariDate,
            'consum_echipamente' => $consumDate['pe_echipamente'],
            'top_articole_consum' => $consumDate['top_articole'],
            'stoc_neutilizabil' => $neutilizabilDate,
        ];
    }

    /**
     * Date nepaginate pentru exportul CSV din Tab 2 (respectând toate filtrele active).
     */
    public function datePentruExportInventar(array $filtre): array
    {
        $stoc = $this->calculeazaStocCurent($filtre);

        $miscari = $this->queryMiscari($filtre)
            ->select($this->coloaneMiscari())
            ->orderByDesc('m.inregistrata_la')
            ->orderByDesc('m.id_miscare')
            ->limit(10000)
            ->get();

        $neutilizabil = $this->calculeazaStocNeutilizabil($filtre);

        return [
            'stoc_articole' => $stoc['articole'],
            'miscari' => $miscari,
            'neutilizabil' => $neutilizabil,
        ];
    }

    /**
     * Date pentru Tab 3: Alerte stoc & Editor praguri minime (C-08).
     */
    public function dateAlerteSiPraguri(bool $doarAlerte = false, ?string $categorie = null, ?string $cautare = null): array
    {
        $acum = Carbon::now();
        $deLa30z = $acum->copy()->subDays(30)->format('Y-m-d H:i:s');

        $queryArticole = DB::table('articol as a')
            ->leftJoin('stoc_piesa as sp', 'sp.id_articol', '=', 'a.id_articol')
            ->where('a.arhivat', 0)
            ->groupBy('a.id_articol', 'a.cod_articol', 'a.denumire', 'a.producator', 'a.categorie', 'a.prag_minim')
            ->selectRaw("
                a.id_articol,
                a.cod_articol,
                a.denumire,
                a.producator,
                a.categorie,
                a.prag_minim,
                COALESCE(SUM(CASE WHEN sp.stare = 'utilizabila' THEN sp.cantitate ELSE 0 END), 0) AS utilizabil,
                COALESCE(SUM(CASE WHEN sp.stare = 'defecta' THEN sp.cantitate ELSE 0 END), 0) AS defect,
                COALESCE(SUM(CASE WHEN sp.stare = 'de_verificat' THEN sp.cantitate ELSE 0 END), 0) AS de_verificat,
                COALESCE(SUM(sp.cantitate), 0) AS total
            ");

        if ($categorie !== null && $categorie !== '') {
            $queryArticole->where('a.categorie', $categorie);
        }

        if ($cautare !== null && $cautare !== '') {
            $like = '%' . addcslashes($cautare, '%_\\') . '%';
            $queryArticole->where(function ($w) use ($like) {
                $w->where('a.cod_articol', 'like', $like)
                    ->orWhere('a.denumire', 'like', $like)
                    ->orWhere('a.producator', 'like', $like);
            });
        }

        $articole = $queryArticole->get();

        // Amplasări per articol (cu cantitate > 0).
        $amplasariBrut = DB::table('stoc_piesa as sp')
            ->join('amplasare as am', 'am.id_amplasare', '=', 'sp.id_amplasare')
            ->where('sp.cantitate', '>', 0)
            ->orderBy('am.hala')
            ->orderBy('am.rotomat')
            ->orderBy('am.raft')
            ->get(['sp.id_articol', 'am.hala', 'am.rotomat', 'am.raft']);

        $amplasariPeArticol = [];
        foreach ($amplasariBrut as $am) {
            $eticheta = "{$am->hala} · R{$am->rotomat}/{$am->raft}";
            $amplasariPeArticol[(int) $am->id_articol][$eticheta] = true;
        }

        // Consum ultimele 30 de zile (doar eliberări) per articol.
        $consum30zBrut = DB::table('miscare_stoc as m')
            ->join('stoc_piesa as sp', 'sp.id_stoc', '=', 'm.id_stoc')
            ->where('m.tip', 'eliberare')
            ->where('m.inregistrata_la', '>=', $deLa30z)
            ->groupBy('sp.id_articol')
            ->selectRaw('sp.id_articol, COALESCE(SUM(ABS(m.variatie_cantitate)), 0) AS consum_30z')
            ->get();

        $consumPeArticol = [];
        foreach ($consum30zBrut as $c) {
            $consumPeArticol[(int) $c->id_articol] = (int) $c->consum_30z;
        }

        $sumar = [
            'total_active' => 0,
            'critic_zero' => 0,
            'sub_prag' => 0,
            'la_prag' => 0,
            'ok' => 0,
            'deficit_total' => 0,
        ];

        $randuri = [];

        foreach ($articole as $a) {
            $id = (int) $a->id_articol;
            $util = (int) $a->utilizabil;
            $defect = (int) $a->defect;
            $deVerif = (int) $a->de_verificat;
            $prag = (int) $a->prag_minim;
            $consum30 = $consumPeArticol[$id] ?? 0;

            $criticitate = 'ok';
            $rang = 3;

            if ($util === 0) {
                $criticitate = 'critic_zero';
                $rang = 0;
                $sumar['critic_zero']++;
            } elseif ($util < $prag) {
                $criticitate = 'sub_prag';
                $rang = 1;
                $sumar['sub_prag']++;
            } elseif ($util === $prag && $prag > 0) {
                $criticitate = 'la_prag';
                $rang = 2;
                $sumar['la_prag']++;
            } else {
                $sumar['ok']++;
            }

            $sumar['total_active']++;

            $deficit = max(0, $prag - $util);
            $esteAlerta = $util <= $prag;

            if ($esteAlerta) {
                $sumar['deficit_total'] += $deficit;
            }

            if ($doarAlerte && !$esteAlerta) {
                continue;
            }

            // Estimare zile până la epuizare pe baza ritmului mediu zilnic din ultimele 30 de zile.
            $zileEstimare = null;
            if ($util === 0) {
                $zileEstimare = 0.0;
            } elseif ($consum30 > 0) {
                $ritmZilnic = $consum30 / 30.0;
                $zileEstimare = round($util / $ritmZilnic, 1);
            }

            // Cantitate recomandată pentru reaprovizionare: acoperă deficitul față de prag + consumul lunar (minim 1 dacă e alertă).
            $recomandat = 0;
            if ($esteAlerta) {
                $tinta = max($prag, $prag + (int) ceil($consum30 * 0.5));
                $recomandat = max(1, $tinta - $util);
            }

            $locuri = isset($amplasariPeArticol[$id]) ? array_keys($amplasariPeArticol[$id]) : [];

            $randuri[] = [
                'id_articol' => $id,
                'cod' => $a->cod_articol,
                'denumire' => $a->denumire,
                'producator' => $a->producator,
                'categorie' => $a->categorie,
                'amplasare' => $locuri !== [] ? implode(', ', $locuri) : '—',
                'utilizabil' => $util,
                'neutilizabil' => $defect + $deVerif,
                'defect' => $defect,
                'de_verificat' => $deVerif,
                'total' => (int) $a->total,
                'prag_minim' => $prag,
                'deficit' => $deficit,
                'consum_30z' => $consum30,
                'zile_epuizare' => $zileEstimare,
                'recomandat_comanda' => $recomandat,
                'criticitate' => $criticitate,
                'este_alerta' => $esteAlerta,
                '_rang' => $rang,
            ];
        }

        // Sortare: stoc 0 (critic) -> sub prag -> la prag -> ok; apoi deficit desc, apoi cod asc.
        usort($randuri, function (array $a, array $b) {
            return ($a['_rang'] <=> $b['_rang'])
                ?: ($b['deficit'] <=> $a['deficit'])
                ?: ($b['consum_30z'] <=> $a['consum_30z'])
                ?: strcmp($a['cod'], $b['cod']);
        });

        $randuri = array_map(function (array $r) {
            unset($r['_rang']);
            return $r;
        }, $randuri);

        $categorii = DB::table('articol')
            ->where('arhivat', 0)
            ->select('categorie')
            ->distinct()
            ->orderBy('categorie')
            ->pluck('categorie')
            ->all();

        return [
            'sumar' => $sumar,
            'categorii' => $categorii,
            'articole' => $randuri,
        ];
    }

    /**
     * Singura operație de scriere a modulului: actualizează prag_minim (individual sau în masă)
     * într-o tranzacție atomică (C-08 / Use Case Administrator General).
     *
     * @param  array<int, array{id_articol: int, prag_minim: int}>  $modificari
     */
    public function salveazaPraguriMinime(array $modificari): int
    {
        $actualizate = 0;

        DB::transaction(function () use ($modificari, &$actualizate) {
            foreach ($modificari as $item) {
                $afectate = DB::table('articol')
                    ->where('id_articol', (int) $item['id_articol'])
                    ->update(['prag_minim' => (int) $item['prag_minim']]);

                if ($afectate > 0) {
                    $actualizate++;
                }
            }
        });

        return $actualizate;
    }

    // =========================================================================
    // Interogări interne Tab 2
    // =========================================================================

    private function calculeazaStocCurent(array $filtre): array
    {
        $query = DB::table('articol as a')
            ->leftJoin('stoc_piesa as sp', 'sp.id_articol', '=', 'a.id_articol')
            ->leftJoin('amplasare as am', 'am.id_amplasare', '=', 'sp.id_amplasare');

        if (empty($filtre['include_arhivate'])) {
            $query->where('a.arhivat', 0);
        }

        if (!empty($filtre['categorie'])) {
            $query->where('a.categorie', $filtre['categorie']);
        }

        if (!empty($filtre['hala'])) {
            $query->where('am.hala', $filtre['hala']);
        }

        if (!empty($filtre['rotomat'])) {
            $query->where('am.rotomat', $filtre['rotomat']);
        }

        if (!empty($filtre['raft'])) {
            $query->where('am.raft', $filtre['raft']);
        }

        if (!empty($filtre['stare'])) {
            $query->where('sp.stare', $filtre['stare']);
        }

        if (!empty($filtre['cautare'])) {
            $like = '%' . addcslashes($filtre['cautare'], '%_\\') . '%';
            $query->where(function ($w) use ($like) {
                $w->where('a.cod_articol', 'like', $like)
                    ->orWhere('a.denumire', 'like', $like)
                    ->orWhere('a.producator', 'like', $like);
            });
        }

        $pozitii = $query
            ->select([
                'a.id_articol',
                'a.cod_articol',
                'a.denumire',
                'a.producator',
                'a.categorie',
                'a.prag_minim',
                'a.arhivat',
                'sp.id_stoc',
                'sp.stare',
                'sp.cantitate',
                'am.hala',
                'am.rotomat',
                'am.raft',
            ])
            ->orderBy('a.cod_articol')
            ->orderBy('am.hala')
            ->orderBy('am.rotomat')
            ->orderBy('am.raft')
            ->get();

        // Dacă se filtrează doar după un tip/utilizator/perioadă de mișcare, nu restricționăm
        // stocul curent decât pe filtrele de catalog/amplasare/stare/sub_prag (semantic corect C-32).
        $peArticol = [];
        $peCategorii = [];
        $peHale = [];

        foreach ($pozitii as $r) {
            $id = (int) $r->id_articol;

            if (!isset($peArticol[$id])) {
                $peArticol[$id] = [
                    'id_articol' => $id,
                    'cod' => $r->cod_articol,
                    'denumire' => $r->denumire,
                    'producator' => $r->producator,
                    'categorie' => $r->categorie,
                    'prag_minim' => (int) $r->prag_minim,
                    'arhivat' => (bool) $r->arhivat,
                    'utilizabil' => 0,
                    'defect' => 0,
                    'de_verificat' => 0,
                    'total' => 0,
                    'locatii_set' => [],
                    'pozitii' => [],
                ];
            }

            if ($r->id_stoc !== null) {
                $cant = (int) $r->cantitate;
                $st = (string) $r->stare;

                if ($st === 'utilizabila') {
                    $peArticol[$id]['utilizabil'] += $cant;
                } elseif ($st === 'defecta') {
                    $peArticol[$id]['defect'] += $cant;
                } else {
                    $peArticol[$id]['de_verificat'] += $cant;
                }

                $peArticol[$id]['total'] += $cant;

                if ($cant > 0 && $r->hala !== null) {
                    $loc = "{$r->hala} · R{$r->rotomat}/{$r->raft}";
                    $peArticol[$id]['locatii_set'][$loc] = true;
                }

                $peArticol[$id]['pozitii'][] = [
                    'hala' => $r->hala,
                    'rotomat' => $r->rotomat,
                    'raft' => $r->raft,
                    'stare' => $st,
                    'cantitate' => $cant,
                ];
            }
        }

        $utilizabilGlobal = DB::table('stoc_piesa')
            ->where('stare', 'utilizabila')
            ->groupBy('id_articol')
            ->selectRaw('id_articol, COALESCE(SUM(cantitate), 0) AS util')
            ->pluck('util', 'id_articol');

        $articoleFinal = [];
        $totaluri = ['total' => 0, 'utilizabil' => 0, 'defect' => 0, 'de_verificat' => 0, 'sub_prag' => 0];

        foreach ($peArticol as $art) {
            $utilTotalArticol = (int) ($utilizabilGlobal[$art['id_articol']] ?? 0);
            $subPrag = !$art['arhivat'] && ($utilTotalArticol <= $art['prag_minim']);

            if (!empty($filtre['sub_prag']) && !$subPrag) {
                continue;
            }

            $locatii = array_keys($art['locatii_set']);
            unset($art['locatii_set']);
            $art['amplasare'] = $locatii !== [] ? implode(', ', $locatii) : '—';
            $art['sub_prag'] = $subPrag;

            $articoleFinal[] = $art;

            $totaluri['total'] += $art['total'];
            $totaluri['utilizabil'] += $art['utilizabil'];
            $totaluri['defect'] += $art['defect'];
            $totaluri['de_verificat'] += $art['de_verificat'];
            if ($subPrag) {
                $totaluri['sub_prag']++;
            }

            $cat = $art['categorie'] ?: 'Fără categorie';
            if (!isset($peCategorii[$cat])) {
                $peCategorii[$cat] = [
                    'categorie' => $cat,
                    'articole' => 0,
                    'utilizabil' => 0,
                    'defect' => 0,
                    'de_verificat' => 0,
                    'total' => 0,
                    'sub_prag' => 0,
                ];
            }
            $peCategorii[$cat]['articole']++;
            $peCategorii[$cat]['utilizabil'] += $art['utilizabil'];
            $peCategorii[$cat]['defect'] += $art['defect'];
            $peCategorii[$cat]['de_verificat'] += $art['de_verificat'];
            $peCategorii[$cat]['total'] += $art['total'];
            if ($subPrag) {
                $peCategorii[$cat]['sub_prag']++;
            }

            foreach ($art['pozitii'] as $p) {
                $h = (string) ($p['hala'] ?: 'Fără hală');
                if (!isset($peHale[$h])) {
                    $peHale[$h] = [
                        'hala' => $h,
                        'utilizabil' => 0,
                        'defect' => 0,
                        'de_verificat' => 0,
                        'total' => 0,
                    ];
                }
                $c = (int) $p['cantitate'];
                if ($p['stare'] === 'utilizabila') {
                    $peHale[$h]['utilizabil'] += $c;
                } elseif ($p['stare'] === 'defecta') {
                    $peHale[$h]['defect'] += $c;
                } else {
                    $peHale[$h]['de_verificat'] += $c;
                }
                $peHale[$h]['total'] += $c;
            }
        }

        usort($peCategorii, fn ($a, $b) => $b['total'] <=> $a['total'] ?: strcmp($a['categorie'], $b['categorie']));
        usort($peHale, fn ($a, $b) => $b['total'] <=> $a['total'] ?: strcmp($a['hala'], $b['hala']));

        return [
            'articole' => $articoleFinal,
            'totaluri' => $totaluri,
            'pe_categorii' => array_values($peCategorii),
            'pe_hale' => array_values($peHale),
        ];
    }

    private function queryMiscari(array $filtre)
    {
        $q = DB::table('miscare_stoc as m')
            ->join('stoc_piesa as sp', 'sp.id_stoc', '=', 'm.id_stoc')
            ->join('articol as a', 'a.id_articol', '=', 'sp.id_articol')
            ->join('amplasare as am', 'am.id_amplasare', '=', 'sp.id_amplasare')
            ->join('utilizator as u', 'u.id_utilizator', '=', 'm.id_utilizator')
            ->leftJoin('interventie as i', 'i.id_interventie', '=', 'm.id_interventie')
            ->leftJoin('sesizare as s', 's.id_sesizare', '=', 'i.id_sesizare')
            ->leftJoin('echipament as e', 'e.id_echipament', '=', 's.id_echipament');

        if (empty($filtre['include_arhivate'])) {
            $q->where('a.arhivat', 0);
        }

        if (!empty($filtre['de_la'])) {
            $q->where('m.inregistrata_la', '>=', $filtre['de_la'] . ' 00:00:00');
        }

        if (!empty($filtre['pana_la'])) {
            $q->where('m.inregistrata_la', '<', Carbon::parse($filtre['pana_la'])->addDay()->format('Y-m-d 00:00:00'));
        }

        if (!empty($filtre['categorie'])) {
            $q->where('a.categorie', $filtre['categorie']);
        }

        if (!empty($filtre['hala'])) {
            $q->where('am.hala', $filtre['hala']);
        }

        if (!empty($filtre['rotomat'])) {
            $q->where('am.rotomat', $filtre['rotomat']);
        }

        if (!empty($filtre['raft'])) {
            $q->where('am.raft', $filtre['raft']);
        }

        if (!empty($filtre['stare'])) {
            $q->where('sp.stare', $filtre['stare']);
        }

        if (!empty($filtre['tip'])) {
            $q->where('m.tip', $filtre['tip']);
        }

        if (!empty($filtre['id_utilizator'])) {
            $q->where('m.id_utilizator', (int) $filtre['id_utilizator']);
        }

        if (!empty($filtre['cautare'])) {
            $like = '%' . addcslashes($filtre['cautare'], '%_\\') . '%';
            $q->where(function ($w) use ($like) {
                $w->where('a.cod_articol', 'like', $like)
                    ->orWhere('a.denumire', 'like', $like)
                    ->orWhere('m.motiv', 'like', $like);
            });
        }

        if (!empty($filtre['sub_prag'])) {
            $q->whereRaw("
                (SELECT COALESCE(SUM(CASE WHEN sp2.stare = 'utilizabila' THEN sp2.cantitate ELSE 0 END), 0)
                 FROM stoc_piesa sp2 WHERE sp2.id_articol = a.id_articol) <= a.prag_minim
            ");
        }

        return $q;
    }

    private function coloaneMiscari(): array
    {
        return [
            'm.id_miscare',
            'm.inregistrata_la',
            'm.tip',
            'm.variatie_cantitate',
            'm.motiv',
            'm.id_interventie',
            'a.cod_articol',
            'a.denumire',
            'a.producator',
            'a.categorie',
            'a.arhivat',
            'am.hala',
            'am.rotomat',
            'am.raft',
            'sp.stare',
            'u.nume_complet as utilizator',
            'e.cod as echipament_cod',
            'e.denumire as echipament_denumire',
        ];
    }

    private function calculeazaMiscari(array $filtre, int $pagina): array
    {
        $baza = $this->queryMiscari($filtre);

        $agregat = (clone $baza)
            ->selectRaw("
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN m.variatie_cantitate > 0 THEN m.variatie_cantitate ELSE 0 END), 0) AS intrari,
                COALESCE(SUM(CASE WHEN m.variatie_cantitate < 0 THEN -m.variatie_cantitate ELSE 0 END), 0) AS iesiri
            ")
            ->first();

        $randuri = $baza
            ->select($this->coloaneMiscari())
            ->orderByDesc('m.inregistrata_la')
            ->orderByDesc('m.id_miscare')
            ->forPage($pagina, self::PE_PAGINA_MISCARI)
            ->get()
            ->map(fn ($r) => [
                'id' => (int) $r->id_miscare,
                'moment' => $r->inregistrata_la,
                'tip' => $r->tip,
                'tip_eticheta' => self::ETICHETE_TIP[$r->tip] ?? $r->tip,
                'variatie' => (int) $r->variatie_cantitate,
                'motiv' => $r->motiv,
                'cod' => $r->cod_articol,
                'denumire' => $r->denumire,
                'categorie' => $r->categorie,
                'arhivat' => (bool) $r->arhivat,
                'amplasare' => "{$r->hala} · R{$r->rotomat}/{$r->raft}",
                'stare' => $r->stare,
                'stare_eticheta' => self::ETICHETE_STARE[$r->stare] ?? $r->stare,
                'utilizator' => $r->utilizator,
                'id_interventie' => $r->id_interventie !== null ? (int) $r->id_interventie : null,
                'echipament' => $r->echipament_denumire
                    ? ($r->echipament_cod ? "{$r->echipament_denumire} ({$r->echipament_cod})" : $r->echipament_denumire)
                    : null,
            ])
            ->all();

        $total = (int) ($agregat->total ?? 0);

        return [
            'pagina' => $pagina,
            'pe_pagina' => self::PE_PAGINA_MISCARI,
            'total_pagini' => max(1, (int) ceil($total / self::PE_PAGINA_MISCARI)),
            'total' => $total,
            'intrari' => (int) ($agregat->intrari ?? 0),
            'iesiri' => (int) ($agregat->iesiri ?? 0),
            'randuri' => $randuri,
        ];
    }

    private function calculeazaConsumEchipamente(array $filtre): array
    {
        $filtreEliberare = array_merge($filtre, ['tip' => 'eliberare']);

        $eliberari = $this->queryMiscari($filtreEliberare)
            ->select([
                'm.id_interventie',
                'm.variatie_cantitate',
                'a.id_articol',
                'a.cod_articol',
                'a.denumire as articol_denumire',
                'a.categorie',
                'e.id_echipament',
                'e.cod as echipament_cod',
                'e.denumire as echipament_denumire',
                'e.hala as echipament_hala',
            ])
            ->get();

        $peEchipament = [];
        $peArticol = [];
        $totalBucati = 0;

        foreach ($eliberari as $r) {
            $cant = abs((int) $r->variatie_cantitate);
            $totalBucati += $cant;

            $cheieEq = $r->id_echipament !== null ? (string) $r->id_echipament : 'neidentificat';
            if (!isset($peEchipament[$cheieEq])) {
                $peEchipament[$cheieEq] = [
                    'echipament_cod' => $r->echipament_cod ?: '—',
                    'echipament_denumire' => $r->echipament_denumire ?: 'Fără echipament asociat',
                    'hala' => $r->echipament_hala ?: '—',
                    'eliberari' => 0,
                    'bucati' => 0,
                    'interventii_set' => [],
                    'articole_cant' => [],
                ];
            }

            $peEchipament[$cheieEq]['eliberari']++;
            $peEchipament[$cheieEq]['bucati'] += $cant;
            if ($r->id_interventie !== null) {
                $peEchipament[$cheieEq]['interventii_set'][(int) $r->id_interventie] = true;
            }
            $codPiesa = (string) $r->cod_articol;
            $peEchipament[$cheieEq]['articole_cant'][$codPiesa] =
                ($peEchipament[$cheieEq]['articole_cant'][$codPiesa] ?? 0) + $cant;

            $idArt = (int) $r->id_articol;
            if (!isset($peArticol[$idArt])) {
                $peArticol[$idArt] = [
                    'cod' => $r->cod_articol,
                    'denumire' => $r->articol_denumire,
                    'categorie' => $r->categorie,
                    'eliberari' => 0,
                    'bucati' => 0,
                    'echipamente_set' => [],
                ];
            }
            $peArticol[$idArt]['eliberari']++;
            $peArticol[$idArt]['bucati'] += $cant;
            if ($r->echipament_denumire) {
                $peArticol[$idArt]['echipamente_set'][$r->echipament_denumire] = true;
            }
        }

        $echipamenteList = [];
        foreach ($peEchipament as $eq) {
            arsort($eq['articole_cant']);
            $topPiese = [];
            foreach (array_slice($eq['articole_cant'], 0, 3, true) as $cod => $c) {
                $topPiese[] = "{$cod} × {$c}";
            }

            $echipamenteList[] = [
                'echipament_cod' => $eq['echipament_cod'],
                'echipament_denumire' => $eq['echipament_denumire'],
                'hala' => $eq['hala'],
                'interventii' => count($eq['interventii_set']),
                'eliberari' => $eq['eliberari'],
                'bucati' => $eq['bucati'],
                'piese_principale' => implode(', ', $topPiese),
            ];
        }
        usort($echipamenteList, fn ($a, $b) => $b['bucati'] <=> $a['bucati']);

        $articoleList = [];
        foreach ($peArticol as $a) {
            $articoleList[] = [
                'cod' => $a['cod'],
                'denumire' => $a['denumire'],
                'categorie' => $a['categorie'],
                'eliberari' => $a['eliberari'],
                'bucati' => $a['bucati'],
                'echipamente_distincte' => count($a['echipamente_set']),
            ];
        }
        usort($articoleList, fn ($a, $b) => $b['bucati'] <=> $a['bucati']);

        return [
            'total_bucati' => $totalBucati,
            'pe_echipamente' => $echipamenteList,
            'top_articole' => array_slice($articoleList, 0, 15),
        ];
    }

    // C-11 / RF-011: Registru dedicat pieselor din depozit în stare 'defecta' sau 'de_verificat'.
    private function calculeazaStocNeutilizabil(array $filtre): array
    {
        $q = DB::table('stoc_piesa as sp')
            ->join('articol as a', 'a.id_articol', '=', 'sp.id_articol')
            ->join('amplasare as am', 'am.id_amplasare', '=', 'sp.id_amplasare')
            ->whereIn('sp.stare', ['defecta', 'de_verificat'])
            ->where('sp.cantitate', '>', 0);

        if (empty($filtre['include_arhivate'])) {
            $q->where('a.arhivat', 0);
        }

        if (!empty($filtre['categorie'])) {
            $q->where('a.categorie', $filtre['categorie']);
        }

        if (!empty($filtre['hala'])) {
            $q->where('am.hala', $filtre['hala']);
        }

        if (!empty($filtre['rotomat'])) {
            $q->where('am.rotomat', $filtre['rotomat']);
        }

        if (!empty($filtre['raft'])) {
            $q->where('am.raft', $filtre['raft']);
        }

        if (!empty($filtre['stare']) && in_array($filtre['stare'], ['defecta', 'de_verificat'], true)) {
            $q->where('sp.stare', $filtre['stare']);
        }

        if (!empty($filtre['cautare'])) {
            $like = '%' . addcslashes($filtre['cautare'], '%_\\') . '%';
            $q->where(function ($w) use ($like) {
                $w->where('a.cod_articol', 'like', $like)
                    ->orWhere('a.denumire', 'like', $like);
            });
        }

        return $q
            ->select([
                'sp.id_stoc',
                'a.cod_articol as cod',
                'a.denumire',
                'a.producator',
                'a.categorie',
                'a.arhivat',
                'am.hala',
                'am.rotomat',
                'am.raft',
                'sp.stare',
                'sp.cantitate',
            ])
            ->orderByDesc('sp.cantitate')
            ->orderBy('a.cod_articol')
            ->get()
            ->map(fn ($r) => [
                'id_stoc' => (int) $r->id_stoc,
                'cod' => $r->cod,
                'denumire' => $r->denumire,
                'producator' => $r->producator,
                'categorie' => $r->categorie,
                'arhivat' => (bool) $r->arhivat,
                'hala' => $r->hala,
                'rotomat' => $r->rotomat,
                'raft' => $r->raft,
                'amplasare' => "{$r->hala} · R{$r->rotomat}/{$r->raft}",
                'stare' => $r->stare,
                'stare_eticheta' => self::ETICHETE_STARE[$r->stare] ?? $r->stare,
                'cantitate' => (int) $r->cantitate,
            ])
            ->all();
    }
}
