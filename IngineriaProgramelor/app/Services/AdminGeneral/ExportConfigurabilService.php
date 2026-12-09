<?php

namespace App\Services\AdminGeneral;

use App\Models\Drepturi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// SERVICIU: Tab 6 — Export Configurabil (CSV / JSON / Print-PDF) pentru administrator_general.
// Definește 7 seturi de date cu whitelist strict de coloane și coloane de sortare
// (protecție completă împotriva SQL injection și expunerii de câmpuri sensibile precum parola_hash).
class ExportConfigurabilService
{
    public const LIMITA_PREVIZUALIZARE = 15;

    public const LIMITA_EXPORT = 10000;

    /**
     * Catalogul complet al celor 7 seturi de date, cu coloanele permise (whitelist),
     * filtrele suportate și coloanele sortabile.
     */
    public function catalogSeturi(): array
    {
        return [
            'sesizari' => [
                'titlu' => 'Rapoarte operator / Sesizări',
                'descriere' => 'Sesizările de defecțiune raportate de operatori (C-18, C-19), cu echipament, prioritate și stadiu.',
                'filtre' => ['de_la', 'pana_la', 'hala', 'id_echipament', 'prioritate', 'stadiu', 'id_operator', 'cautare'],
                'sort_implicit' => ['coloana' => 'raportata_la', 'directie' => 'desc'],
                'coloane' => [
                    'id_sesizare' => 'Nr. sesizare',
                    'raportata_la' => 'Raportată la',
                    'echipament_cod' => 'Cod echipament',
                    'echipament_denumire' => 'Echipament',
                    'hala' => 'Hală',
                    'prioritate' => 'Prioritate',
                    'operator' => 'Operator',
                    'descriere_problema' => 'Descriere problemă',
                    'stadiu' => 'Stadiu',
                    'mecanic' => 'Mecanic responsabil',
                ],
                'sortabile' => [
                    'id_sesizare' => 's.id_sesizare',
                    'raportata_la' => 's.raportata_la',
                    'echipament_denumire' => 'e.denumire',
                    'hala' => 'e.hala',
                    'prioritate' => 'e.prioritate',
                    'operator' => 'op.nume_complet',
                ],
            ],
            'opriri' => [
                'titlu' => 'Opriri și reluări',
                'descriere' => 'Evidența opririlor și reluărilor producției (C-25, C-26, C-27), cu cele 5 momente și durata totală.',
                'filtre' => ['de_la', 'pana_la', 'hala', 'id_echipament', 'id_operator', 'stare_oprire', 'cautare'],
                'sort_implicit' => ['coloana' => 'oprita_la', 'directie' => 'desc'],
                'coloane' => [
                    'id_oprire' => 'ID oprire',
                    'id_sesizare' => 'Nr. sesizare',
                    'echipament_cod' => 'Cod echipament',
                    'echipament_denumire' => 'Echipament',
                    'hala' => 'Hală',
                    'operator' => 'Operator',
                    'oprita_la' => '1. Oprit la',
                    'raportata_la' => '2. Raportat la',
                    'preluata_la' => '3. Preluat la',
                    'finalizata_la' => '4. Finalizat la',
                    'reluata_la' => '5. Reluat la',
                    'durata_oprire' => 'Durată oprire',
                    'executa_comanda_inainte' => 'Executa comandă înainte',
                    'necesita_reparatie' => 'Necesită reparație',
                    'stare_oprire' => 'Stare oprire',
                ],
                'sortabile' => [
                    'id_oprire' => 'o.id_oprire',
                    'oprita_la' => 'o.oprita_la',
                    'reluata_la' => 'o.reluata_la',
                    'echipament_denumire' => 'e.denumire',
                    'hala' => 'e.hala',
                ],
            ],
            'stoc_curent' => [
                'titlu' => 'Inventar — Stoc curent',
                'descriere' => 'Stocul curent pe poziții (hală, rotomat, raft) și stări (utilizabilă, defectă, de verificat) (C-03, C-08, C-32).',
                'filtre' => ['categorie', 'hala', 'rotomat', 'stare', 'sub_prag', 'include_arhivate', 'cautare'],
                'sort_implicit' => ['coloana' => 'cod_articol', 'directie' => 'asc'],
                'coloane' => [
                    'cod_articol' => 'Cod articol',
                    'denumire' => 'Denumire',
                    'producator' => 'Producător',
                    'categorie' => 'Categorie',
                    'hala' => 'Hală',
                    'rotomat' => 'Rotomat',
                    'raft' => 'Raft',
                    'stare' => 'Stare stoc',
                    'cantitate' => 'Cantitate',
                    'prag_minim' => 'Prag minim',
                    'sub_prag' => 'Sub prag minim',
                    'arhivat' => 'Arhivat',
                ],
                'sortabile' => [
                    'cod_articol' => 'a.cod_articol',
                    'denumire' => 'a.denumire',
                    'categorie' => 'a.categorie',
                    'hala' => 'am.hala',
                    'stare' => 'sp.stare',
                    'cantitate' => 'sp.cantitate',
                    'prag_minim' => 'a.prag_minim',
                ],
            ],
            'miscari_stoc' => [
                'titlu' => 'Inventar — Mișcări de stoc',
                'descriere' => 'Registrul imutabil de recepții, eliberări, corecții, eliminări și reintroduceri (C-07, C-09, C-32).',
                'filtre' => ['de_la', 'pana_la', 'categorie', 'hala', 'tip', 'stare', 'id_utilizator', 'cautare'],
                'sort_implicit' => ['coloana' => 'inregistrata_la', 'directie' => 'desc'],
                'coloane' => [
                    'id_miscare' => 'ID mișcare',
                    'inregistrata_la' => 'Data și ora',
                    'tip' => 'Tip mișcare',
                    'variatie_cantitate' => 'Variație cantitate',
                    'cod_articol' => 'Cod articol',
                    'denumire' => 'Denumire articol',
                    'categorie' => 'Categorie',
                    'hala' => 'Hală',
                    'rotomat' => 'Rotomat',
                    'raft' => 'Raft',
                    'stare' => 'Stare stoc',
                    'motiv' => 'Motiv',
                    'utilizator' => 'Utilizator',
                    'id_interventie' => 'ID intervenție',
                    'echipament' => 'Echipament',
                ],
                'sortabile' => [
                    'id_miscare' => 'm.id_miscare',
                    'inregistrata_la' => 'm.inregistrata_la',
                    'tip' => 'm.tip',
                    'variatie_cantitate' => 'm.variatie_cantitate',
                    'cod_articol' => 'a.cod_articol',
                    'utilizator' => 'u.nume_complet',
                ],
            ],
            'interventii' => [
                'titlu' => 'Istoric echipamente / Intervenții',
                'descriere' => 'Intervențiile de mentenanță cu responsabil, constatări, lucrări efectuate și piese consumate (C-23, C-24).',
                'filtre' => ['de_la', 'pana_la', 'hala', 'id_echipament', 'prioritate', 'stadiu_interventie', 'id_mecanic', 'cautare'],
                'sort_implicit' => ['coloana' => 'preluata_la', 'directie' => 'desc'],
                'coloane' => [
                    'id_interventie' => 'ID intervenție',
                    'id_sesizare' => 'Nr. sesizare',
                    'echipament_cod' => 'Cod echipament',
                    'echipament_denumire' => 'Echipament',
                    'hala' => 'Hală',
                    'prioritate' => 'Prioritate',
                    'descriere_problema' => 'Problemă raportată',
                    'stare' => 'Stare intervenție',
                    'mecanic' => 'Mecanic responsabil',
                    'preluata_la' => 'Preluată la',
                    'finalizata_la' => 'Finalizată la',
                    'durata_reparatie' => 'Durată reparație',
                    'constatari' => 'Constatări',
                    'lucrari' => 'Lucrări efectuate',
                    'piese_eliberate' => 'Piese eliberate',
                ],
                'sortabile' => [
                    'id_interventie' => 'i.id_interventie',
                    'preluata_la' => 'i.preluata_la',
                    'finalizata_la' => 'i.finalizata_la',
                    'stare' => 'i.stare',
                    'echipament_denumire' => 'e.denumire',
                    'mecanic' => 'mec.nume_complet',
                ],
            ],
            'utilizatori' => [
                'titlu' => 'Utilizatori și roluri',
                'descriere' => 'Evidența conturilor din sistem, rolul atribuit, departamentul și starea activ/dezactivat (C-01, C-02).',
                'filtre' => ['rol', 'departament', 'activ', 'cautare'],
                'sort_implicit' => ['coloana' => 'nume_complet', 'directie' => 'asc'],
                'coloane' => [
                    'id_utilizator' => 'ID utilizator',
                    'nume_complet' => 'Nume complet',
                    'email' => 'Adresă e-mail',
                    'rol' => 'Rol',
                    'departament' => 'Departament',
                    'activ' => 'Cont activ',
                ],
                'sortabile' => [
                    'id_utilizator' => 'u.id_utilizator',
                    'nume_complet' => 'u.nume_complet',
                    'email' => 'u.email',
                    'rol' => 'r.denumire',
                    'departament' => 'u.departament',
                    'activ' => 'u.activ',
                ],
            ],
            'audit_securitate' => [
                'titlu' => 'Jurnal Securitate și Audit',
                'descriere' => 'Înregistrările de securitate și control acces din incercare_acces (C-01, RNF-002, RNF-003).',
                'filtre' => ['de_la', 'pana_la', 'tip_securitate', 'reusita', 'cautare'],
                'sort_implicit' => ['coloana' => 'moment', 'directie' => 'desc'],
                'coloane' => [
                    'id_incercare' => 'ID eveniment',
                    'moment' => 'Data și ora',
                    'tip' => 'Tip eveniment',
                    'email' => 'Adresă e-mail',
                    'adresa_ip' => 'Adresă IP',
                    'reusita' => 'Rezultat',
                ],
                'sortabile' => [
                    'id_incercare' => 'id_incercare',
                    'moment' => 'moment',
                    'tip' => 'tip',
                    'email' => 'email',
                    'adresa_ip' => 'adresa_ip',
                    'reusita' => 'reusita',
                ],
            ],
        ];
    }

    /**
     * Liste dinamice pentru dropdown-urile din Tab 6.
     */
    public function optiuniFiltre(): array
    {
        $haleEq = DB::table('echipament')->select('hala')->distinct()->pluck('hala')->all();
        $haleAmp = DB::table('amplasare')->select('hala')->distinct()->pluck('hala')->all();
        $hale = array_values(array_unique(array_merge($haleEq, $haleAmp)));
        sort($hale);

        $echipamente = DB::table('echipament')
            ->select('id_echipament as id', 'cod', 'denumire', 'hala')
            ->orderBy('denumire')
            ->get()
            ->map(fn ($e) => [
                'id' => (int) $e->id,
                'eticheta' => $e->denumire . ($e->cod ? " ({$e->cod})" : '') . " · {$e->hala}",
            ])
            ->all();

        $categorii = DB::table('articol')->select('categorie')->distinct()->orderBy('categorie')->pluck('categorie')->all();
        $rotomate = DB::table('amplasare')->select('rotomat')->distinct()->orderByRaw('LENGTH(rotomat), rotomat')->pluck('rotomat')->all();

        $utilizatori = DB::table('utilizator as u')
            ->join('rol as r', 'r.id_rol', '=', 'u.id_rol')
            ->select('u.id_utilizator as id', 'u.nume_complet as nume', 'r.denumire as rol')
            ->orderBy('u.nume_complet')
            ->get()
            ->map(fn ($u) => [
                'id' => (int) $u->id,
                'nume' => $u->nume,
                'rol' => $u->rol,
            ])
            ->all();

        $roluri = DB::table('rol')
            ->orderBy('denumire')
            ->pluck('denumire')
            ->map(fn ($r) => ['cod' => $r, 'eticheta' => Drepturi::eticheta((string) $r)])
            ->all();

        $departamente = DB::table('utilizator')
            ->whereNotNull('departament')
            ->where('departament', '<>', '')
            ->select('departament')
            ->distinct()
            ->orderBy('departament')
            ->pluck('departament')
            ->all();

        return [
            'hale' => $hale,
            'echipamente' => $echipamente,
            'categorii' => $categorii,
            'rotomate' => $rotomate,
            'utilizatori' => $utilizatori,
            'roluri' => $roluri,
            'departamente' => $departamente,
        ];
    }

    /**
     * Validează strict coloanele cerute față de whitelist-ul setului de date.
     * Returnează [coloaneValide, coloaneRespinse].
     */
    public function valideazaColoane(string $set, array $cerute): array
    {
        $catalog = $this->catalogSeturi();
        if (!isset($catalog[$set])) {
            return [[], $cerute];
        }

        $permise = array_keys($catalog[$set]['coloane']);
        $valide = [];
        $respinse = [];

        foreach ($cerute as $col) {
            $cheie = trim((string) $col);
            if ($cheie === '') {
                continue;
            }
            if (in_array($cheie, $permise, true)) {
                if (!in_array($cheie, $valide, true)) {
                    $valide[] = $cheie;
                }
            } else {
                $respinse[] = $cheie;
            }
        }

        return [$valide, $respinse];
    }

    /**
     * Execută interogarea pentru setul ales, filtrând, sortând (prin whitelist) și
     * proiectând strict doar coloanele selectate.
     */
    public function executa(
        string $set,
        array $coloaneSelectate,
        array $filtre,
        ?string $sortBy = null,
        string $sortDir = 'desc',
        ?int $limita = null
    ): array {
        $def = $this->catalogSeturi()[$set];
        $directie = strtolower($sortDir) === 'asc' ? 'asc' : 'desc';

        $sortColoanaCheie = ($sortBy !== null && isset($def['sortabile'][$sortBy]))
            ? $sortBy
            : $def['sort_implicit']['coloana'];
        $sortSql = $def['sortabile'][$sortColoanaCheie];

        $limitaEfectiva = $limita !== null ? min($limita, self::LIMITA_EXPORT) : self::LIMITA_EXPORT;

        [$total, $randuriBrute] = match ($set) {
            'sesizari' => $this->querySesizari($filtre, $sortSql, $directie, $limitaEfectiva),
            'opriri' => $this->queryOpriri($filtre, $sortSql, $directie, $limitaEfectiva),
            'stoc_curent' => $this->queryStocCurent($filtre, $sortSql, $directie, $limitaEfectiva),
            'miscari_stoc' => $this->queryMiscariStoc($filtre, $sortSql, $directie, $limitaEfectiva),
            'interventii' => $this->queryInterventii($filtre, $sortSql, $directie, $limitaEfectiva),
            'utilizatori' => $this->queryUtilizatori($filtre, $sortSql, $directie, $limitaEfectiva),
            'audit_securitate' => $this->queryAuditSecuritate($filtre, $sortSql, $directie, $limitaEfectiva),
        };

        // Proiectăm strict doar coloanele permise și selectate.
        $coloaneMeta = array_map(
            fn (string $k) => ['cheie' => $k, 'eticheta' => $def['coloane'][$k]],
            $coloaneSelectate
        );

        $randuriProiectate = [];
        foreach ($randuriBrute as $r) {
            $linie = [];
            foreach ($coloaneSelectate as $k) {
                $linie[$k] = $r[$k] ?? '';
            }
            $randuriProiectate[] = $linie;
        }

        return [
            'set' => $set,
            'titlu' => $def['titlu'],
            'total' => $total,
            'afisate' => count($randuriProiectate),
            'sort_by' => $sortColoanaCheie,
            'sort_dir' => $directie,
            'coloane' => $coloaneMeta,
            'randuri' => $randuriProiectate,
            'rezumat_filtre' => $this->rezumatFiltre($filtre, $def['filtre']),
        ];
    }

    // =========================================================================
    // Cele 7 interogări read-only (compatibile MySQL 8 & SQLite)
    // =========================================================================

    private function querySesizari(array $filtre, string $sortSql, string $dir, int $limita): array
    {
        $colDesc = Schema::hasColumn('sesizare', 'descriere_problema') ? 'descriere_problema' : 'descriere';

        $q = DB::table('sesizare as s')
            ->join('echipament as e', 'e.id_echipament', '=', 's.id_echipament')
            ->leftJoin('utilizator as op', 'op.id_utilizator', '=', 's.id_operator')
            ->leftJoin('interventie as i', 'i.id_sesizare', '=', 's.id_sesizare')
            ->leftJoin('utilizator as mec', 'mec.id_utilizator', '=', 'i.id_mecanic');

        if (!empty($filtre['de_la'])) {
            $q->where('s.raportata_la', '>=', $filtre['de_la'] . ' 00:00:00');
        }
        if (!empty($filtre['pana_la'])) {
            $q->where('s.raportata_la', '<', Carbon::parse($filtre['pana_la'])->addDay()->format('Y-m-d 00:00:00'));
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
        if (!empty($filtre['cautare'])) {
            $like = '%' . addcslashes($filtre['cautare'], '%_\\') . '%';
            $q->where(function ($w) use ($like, $colDesc) {
                $w->where('e.cod', 'like', $like)
                    ->orWhere('e.denumire', 'like', $like)
                    ->orWhere("s.{$colDesc}", 'like', $like);
            });
        }

        $total = (clone $q)->count('s.id_sesizare');

        $rows = $q->selectRaw("
                s.id_sesizare, s.raportata_la, s.{$colDesc} AS descriere_problema,
                e.cod AS echipament_cod, e.denumire AS echipament_denumire, e.hala, e.prioritate,
                op.nume_complet AS operator, i.stare AS stare_interventie, mec.nume_complet AS mecanic
            ")
            ->orderBy($sortSql, $dir)
            ->orderByDesc('s.id_sesizare')
            ->limit($limita)
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $st = $r->stare_interventie ?: 'nepreluata';
            $out[] = [
                'id_sesizare' => (int) $r->id_sesizare,
                'raportata_la' => (string) $r->raportata_la,
                'echipament_cod' => $r->echipament_cod ?: '',
                'echipament_denumire' => (string) $r->echipament_denumire,
                'hala' => (string) $r->hala,
                'prioritate' => 'P' . (int) $r->prioritate,
                'operator' => $r->operator ?: '—',
                'descriere_problema' => (string) $r->descriere_problema,
                'stadiu' => AnalizaDowntimeService::ETICHETE_STADIU[$st] ?? $st,
                'mecanic' => $r->mecanic ?: '—',
            ];
        }

        return [$total, $out];
    }

    private function queryOpriri(array $filtre, string $sortSql, string $dir, int $limita): array
    {
        $colComanda = Schema::hasColumn('oprire', 'executa_comanda_inainte')
            ? 'executa_comanda_inainte'
            : (Schema::hasColumn('oprire', 'executa_comanda') ? 'executa_comanda' : null);
        $selectComanda = $colComanda !== null ? "o.{$colComanda} AS executa_comanda_inainte" : 'NULL AS executa_comanda_inainte';

        $q = DB::table('oprire as o')
            ->join('sesizare as s', 's.id_sesizare', '=', 'o.id_sesizare')
            ->join('echipament as e', 'e.id_echipament', '=', 's.id_echipament')
            ->leftJoin('utilizator as op', 'op.id_utilizator', '=', 's.id_operator')
            ->leftJoin('interventie as i', 'i.id_sesizare', '=', 's.id_sesizare');

        if (!empty($filtre['de_la'])) {
            $q->where('o.oprita_la', '>=', $filtre['de_la'] . ' 00:00:00');
        }
        if (!empty($filtre['pana_la'])) {
            $q->where('o.oprita_la', '<', Carbon::parse($filtre['pana_la'])->addDay()->format('Y-m-d 00:00:00'));
        }
        if (!empty($filtre['hala'])) {
            $q->where('e.hala', $filtre['hala']);
        }
        if (!empty($filtre['id_echipament'])) {
            $q->where('s.id_echipament', (int) $filtre['id_echipament']);
        }
        if (!empty($filtre['id_operator'])) {
            $q->where('s.id_operator', (int) $filtre['id_operator']);
        }
        if (!empty($filtre['stare_oprire'])) {
            if ($filtre['stare_oprire'] === 'activa') {
                $q->whereNull('o.reluata_la');
            } elseif ($filtre['stare_oprire'] === 'inchisa') {
                $q->whereNotNull('o.reluata_la');
            }
        }
        if (!empty($filtre['cautare'])) {
            $like = '%' . addcslashes($filtre['cautare'], '%_\\') . '%';
            $q->where(function ($w) use ($like) {
                $w->where('e.cod', 'like', $like)->orWhere('e.denumire', 'like', $like);
            });
        }

        $total = (clone $q)->count('o.id_oprire');

        $rows = $q->selectRaw("
                o.id_oprire, o.id_sesizare, o.oprita_la, o.reluata_la, o.necesita_reparatie, {$selectComanda},
                s.raportata_la, i.preluata_la, i.finalizata_la,
                e.cod AS echipament_cod, e.denumire AS echipament_denumire, e.hala,
                op.nume_complet AS operator
            ")
            ->orderBy($sortSql, $dir)
            ->orderByDesc('o.id_oprire')
            ->limit($limita)
            ->get();

        $acum = Carbon::now();
        $out = [];
        foreach ($rows as $r) {
            $durataSec = $r->oprita_la
                ? max(0, (int) Carbon::parse($r->oprita_la)->diffInSeconds($r->reluata_la ? Carbon::parse($r->reluata_la) : $acum, false))
                : null;

            $out[] = [
                'id_oprire' => (int) $r->id_oprire,
                'id_sesizare' => (int) $r->id_sesizare,
                'echipament_cod' => $r->echipament_cod ?: '',
                'echipament_denumire' => (string) $r->echipament_denumire,
                'hala' => (string) $r->hala,
                'operator' => $r->operator ?: '—',
                'oprita_la' => (string) $r->oprita_la,
                'raportata_la' => (string) ($r->raportata_la ?: ''),
                'preluata_la' => (string) ($r->preluata_la ?: ''),
                'finalizata_la' => (string) ($r->finalizata_la ?: ''),
                'reluata_la' => $r->reluata_la ? (string) $r->reluata_la : 'Încă oprit',
                'durata_oprire' => AnalizaDowntimeService::formateazaSecunde($durataSec),
                'executa_comanda_inainte' => $r->executa_comanda_inainte === null ? '' : ((int) $r->executa_comanda_inainte === 1 ? 'Da' : 'Nu'),
                'necesita_reparatie' => $r->necesita_reparatie === null ? '' : ((int) $r->necesita_reparatie === 1 ? 'Da' : 'Nu'),
                'stare_oprire' => $r->reluata_la ? 'Reluată' : 'Activă (oprit)',
            ];
        }

        return [$total, $out];
    }

    private function queryStocCurent(array $filtre, string $sortSql, string $dir, int $limita): array
    {
        $q = DB::table('articol as a')
            ->leftJoin('stoc_piesa as sp', 'sp.id_articol', '=', 'a.id_articol')
            ->leftJoin('amplasare as am', 'am.id_amplasare', '=', 'sp.id_amplasare');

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
        if (!empty($filtre['stare'])) {
            $q->where('sp.stare', $filtre['stare']);
        }
        if (!empty($filtre['sub_prag'])) {
            $q->whereRaw("
                (SELECT COALESCE(SUM(CASE WHEN sp2.stare = 'utilizabila' THEN sp2.cantitate ELSE 0 END), 0)
                 FROM stoc_piesa sp2 WHERE sp2.id_articol = a.id_articol) <= a.prag_minim
            ");
        }
        if (!empty($filtre['cautare'])) {
            $like = '%' . addcslashes($filtre['cautare'], '%_\\') . '%';
            $q->where(function ($w) use ($like) {
                $w->where('a.cod_articol', 'like', $like)
                    ->orWhere('a.denumire', 'like', $like)
                    ->orWhere('a.producator', 'like', $like);
            });
        }

        $total = (clone $q)->count();

        $utilGlobal = DB::table('stoc_piesa')
            ->where('stare', 'utilizabila')
            ->groupBy('id_articol')
            ->selectRaw('id_articol, COALESCE(SUM(cantitate), 0) AS util')
            ->pluck('util', 'id_articol');

        $rows = $q->select([
            'a.id_articol', 'a.cod_articol', 'a.denumire', 'a.producator', 'a.categorie',
            'a.prag_minim', 'a.arhivat', 'am.hala', 'am.rotomat', 'am.raft', 'sp.stare', 'sp.cantitate',
        ])
            ->orderBy($sortSql, $dir)
            ->orderBy('a.cod_articol')
            ->limit($limita)
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $util = (int) ($utilGlobal[$r->id_articol] ?? 0);
            $subPrag = !(bool) $r->arhivat && $util <= (int) $r->prag_minim;

            $out[] = [
                'cod_articol' => (string) $r->cod_articol,
                'denumire' => (string) $r->denumire,
                'producator' => (string) $r->producator,
                'categorie' => (string) $r->categorie,
                'hala' => (string) ($r->hala ?: '—'),
                'rotomat' => (string) ($r->rotomat ?: '—'),
                'raft' => (string) ($r->raft ?: '—'),
                'stare' => $r->stare ? (RaportInventarService::ETICHETE_STARE[$r->stare] ?? $r->stare) : '—',
                'cantitate' => $r->cantitate !== null ? (int) $r->cantitate : 0,
                'prag_minim' => (int) $r->prag_minim,
                'sub_prag' => $subPrag ? 'Da' : 'Nu',
                'arhivat' => (bool) $r->arhivat ? 'Da' : 'Nu',
            ];
        }

        return [$total, $out];
    }

    private function queryMiscariStoc(array $filtre, string $sortSql, string $dir, int $limita): array
    {
        $q = DB::table('miscare_stoc as m')
            ->join('stoc_piesa as sp', 'sp.id_stoc', '=', 'm.id_stoc')
            ->join('articol as a', 'a.id_articol', '=', 'sp.id_articol')
            ->join('amplasare as am', 'am.id_amplasare', '=', 'sp.id_amplasare')
            ->join('utilizator as u', 'u.id_utilizator', '=', 'm.id_utilizator')
            ->leftJoin('interventie as i', 'i.id_interventie', '=', 'm.id_interventie')
            ->leftJoin('sesizare as s', 's.id_sesizare', '=', 'i.id_sesizare')
            ->leftJoin('echipament as e', 'e.id_echipament', '=', 's.id_echipament');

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
        if (!empty($filtre['tip'])) {
            $q->where('m.tip', $filtre['tip']);
        }
        if (!empty($filtre['stare'])) {
            $q->where('sp.stare', $filtre['stare']);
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

        $total = (clone $q)->count('m.id_miscare');

        $rows = $q->select([
            'm.id_miscare', 'm.inregistrata_la', 'm.tip', 'm.variatie_cantitate', 'm.motiv', 'm.id_interventie',
            'a.cod_articol', 'a.denumire', 'a.categorie', 'am.hala', 'am.rotomat', 'am.raft',
            'sp.stare', 'u.nume_complet as utilizator', 'e.denumire as echipament',
        ])
            ->orderBy($sortSql, $dir)
            ->orderByDesc('m.id_miscare')
            ->limit($limita)
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id_miscare' => (int) $r->id_miscare,
                'inregistrata_la' => (string) $r->inregistrata_la,
                'tip' => RaportInventarService::ETICHETE_TIP[$r->tip] ?? $r->tip,
                'variatie_cantitate' => (int) $r->variatie_cantitate,
                'cod_articol' => (string) $r->cod_articol,
                'denumire' => (string) $r->denumire,
                'categorie' => (string) $r->categorie,
                'hala' => (string) $r->hala,
                'rotomat' => (string) $r->rotomat,
                'raft' => (string) $r->raft,
                'stare' => RaportInventarService::ETICHETE_STARE[$r->stare] ?? $r->stare,
                'motiv' => (string) $r->motiv,
                'utilizator' => (string) $r->utilizator,
                'id_interventie' => $r->id_interventie !== null ? (int) $r->id_interventie : '',
                'echipament' => (string) ($r->echipament ?: ''),
            ];
        }

        return [$total, $out];
    }

    private function queryInterventii(array $filtre, string $sortSql, string $dir, int $limita): array
    {
        $colDesc = Schema::hasColumn('sesizare', 'descriere_problema') ? 'descriere_problema' : 'descriere';

        $q = DB::table('interventie as i')
            ->join('sesizare as s', 's.id_sesizare', '=', 'i.id_sesizare')
            ->join('echipament as e', 'e.id_echipament', '=', 's.id_echipament')
            ->leftJoin('utilizator as mec', 'mec.id_utilizator', '=', 'i.id_mecanic');

        if (!empty($filtre['de_la'])) {
            $q->where('i.preluata_la', '>=', $filtre['de_la'] . ' 00:00:00');
        }
        if (!empty($filtre['pana_la'])) {
            $q->where('i.preluata_la', '<', Carbon::parse($filtre['pana_la'])->addDay()->format('Y-m-d 00:00:00'));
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
        if (!empty($filtre['stadiu_interventie'])) {
            $q->where('i.stare', $filtre['stadiu_interventie']);
        }
        if (!empty($filtre['id_mecanic'])) {
            $q->where('i.id_mecanic', (int) $filtre['id_mecanic']);
        }
        if (!empty($filtre['cautare'])) {
            $like = '%' . addcslashes($filtre['cautare'], '%_\\') . '%';
            $q->where(function ($w) use ($like, $colDesc) {
                $w->where('e.denumire', 'like', $like)
                    ->orWhere("s.{$colDesc}", 'like', $like)
                    ->orWhere('i.constatari', 'like', $like)
                    ->orWhere('i.lucrari', 'like', $like);
            });
        }

        $total = (clone $q)->count('i.id_interventie');

        $rows = $q->selectRaw("
                i.id_interventie, i.id_sesizare, i.stare, i.preluata_la, i.finalizata_la, i.constatari, i.lucrari,
                s.{$colDesc} AS descriere_problema,
                e.cod AS echipament_cod, e.denumire AS echipament_denumire, e.hala, e.prioritate,
                mec.nume_complet AS mecanic
            ")
            ->orderBy($sortSql, $dir)
            ->orderByDesc('i.id_interventie')
            ->limit($limita)
            ->get();

        $ids = $rows->pluck('id_interventie')->map(fn ($id) => (int) $id)->all();
        $pieseMap = [];
        if ($ids !== []) {
            $misc = DB::table('miscare_stoc as m')
                ->join('stoc_piesa as sp', 'sp.id_stoc', '=', 'm.id_stoc')
                ->join('articol as a', 'a.id_articol', '=', 'sp.id_articol')
                ->whereIn('m.id_interventie', $ids)
                ->where('m.tip', 'eliberare')
                ->get(['m.id_interventie', 'a.cod_articol', 'm.variatie_cantitate']);
            foreach ($misc as $m) {
                $pieseMap[(int) $m->id_interventie][] = $m->cod_articol . ' × ' . abs((int) $m->variatie_cantitate);
            }
        }

        $out = [];
        foreach ($rows as $r) {
            $durataSec = ($r->preluata_la && $r->finalizata_la)
                ? max(0, (int) Carbon::parse($r->preluata_la)->diffInSeconds(Carbon::parse($r->finalizata_la), false))
                : null;

            $out[] = [
                'id_interventie' => (int) $r->id_interventie,
                'id_sesizare' => (int) $r->id_sesizare,
                'echipament_cod' => $r->echipament_cod ?: '',
                'echipament_denumire' => (string) $r->echipament_denumire,
                'hala' => (string) $r->hala,
                'prioritate' => 'P' . (int) $r->prioritate,
                'descriere_problema' => (string) $r->descriere_problema,
                'stare' => AnalizaDowntimeService::ETICHETE_STADIU[$r->stare] ?? $r->stare,
                'mecanic' => $r->mecanic ?: '—',
                'preluata_la' => (string) $r->preluata_la,
                'finalizata_la' => (string) ($r->finalizata_la ?: ''),
                'durata_reparatie' => AnalizaDowntimeService::formateazaSecunde($durataSec),
                'constatari' => (string) ($r->constatari ?: ''),
                'lucrari' => (string) ($r->lucrari ?: ''),
                'piese_eliberate' => isset($pieseMap[(int) $r->id_interventie])
                    ? implode(', ', $pieseMap[(int) $r->id_interventie])
                    : '',
            ];
        }

        return [$total, $out];
    }

    private function queryUtilizatori(array $filtre, string $sortSql, string $dir, int $limita): array
    {
        $q = DB::table('utilizator as u')
            ->join('rol as r', 'r.id_rol', '=', 'u.id_rol');

        if (!empty($filtre['rol'])) {
            $q->where('r.denumire', $filtre['rol']);
        }
        if (!empty($filtre['departament'])) {
            $q->where('u.departament', $filtre['departament']);
        }
        if (isset($filtre['activ']) && $filtre['activ'] !== '' && $filtre['activ'] !== null) {
            $q->where('u.activ', (int) $filtre['activ']);
        }
        if (!empty($filtre['cautare'])) {
            $like = '%' . addcslashes($filtre['cautare'], '%_\\') . '%';
            $q->where(function ($w) use ($like) {
                $w->where('u.nume_complet', 'like', $like)->orWhere('u.email', 'like', $like);
            });
        }

        $total = (clone $q)->count('u.id_utilizator');

        $rows = $q->select([
            'u.id_utilizator', 'u.nume_complet', 'u.email', 'u.departament', 'u.activ', 'r.denumire as rol',
        ])
            ->orderBy($sortSql, $dir)
            ->orderBy('u.id_utilizator')
            ->limit($limita)
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id_utilizator' => (int) $r->id_utilizator,
                'nume_complet' => (string) $r->nume_complet,
                'email' => (string) $r->email,
                'rol' => Drepturi::eticheta((string) $r->rol),
                'departament' => (string) ($r->departament ?: 'Fără departament'),
                'activ' => (int) $r->activ === 1 ? 'Activ' : 'Dezactivat',
            ];
        }

        return [$total, $out];
    }

    private function queryAuditSecuritate(array $filtre, string $sortSql, string $dir, int $limita): array
    {
        $q = DB::table('incercare_acces');

        if (!empty($filtre['de_la'])) {
            $q->where('moment', '>=', $filtre['de_la'] . ' 00:00:00');
        }
        if (!empty($filtre['pana_la'])) {
            $q->where('moment', '<', Carbon::parse($filtre['pana_la'])->addDay()->format('Y-m-d 00:00:00'));
        }
        if (!empty($filtre['tip_securitate'])) {
            $q->where('tip', $filtre['tip_securitate']);
        }
        if (isset($filtre['reusita']) && $filtre['reusita'] !== '' && $filtre['reusita'] !== null) {
            $q->where('reusita', (int) $filtre['reusita']);
        }
        if (!empty($filtre['cautare'])) {
            $like = '%' . addcslashes($filtre['cautare'], '%_\\') . '%';
            $q->where(function ($w) use ($like) {
                $w->where('email', 'like', $like)
                    ->orWhere('adresa_ip', 'like', $like)
                    ->orWhere('tip', 'like', $like);
            });
        }

        $total = (clone $q)->count('id_incercare');

        $rows = $q->select(['id_incercare', 'moment', 'tip', 'email', 'adresa_ip', 'reusita'])
            ->orderBy($sortSql, $dir)
            ->orderByDesc('id_incercare')
            ->limit($limita)
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id_incercare' => (int) $r->id_incercare,
                'moment' => (string) $r->moment,
                'tip' => AuditIntegritateService::TIPURI_SECURITATE[$r->tip] ?? $r->tip,
                'email' => (string) ($r->email ?: '—'),
                'adresa_ip' => (string) $r->adresa_ip,
                'reusita' => (int) $r->reusita === 1 ? 'Reușită' : 'Eșuată',
            ];
        }

        return [$total, $out];
    }

    private function rezumatFiltre(array $filtre, array $permise): string
    {
        $parti = [];
        $etichete = [
            'de_la' => 'De la',
            'pana_la' => 'Până la',
            'hala' => 'Hală',
            'id_echipament' => 'ID echipament',
            'prioritate' => 'Prioritate',
            'stadiu' => 'Stadiu',
            'stadiu_interventie' => 'Stare intervenție',
            'id_operator' => 'ID operator',
            'id_mecanic' => 'ID mecanic',
            'id_utilizator' => 'ID utilizator',
            'stare_oprire' => 'Stare oprire',
            'categorie' => 'Categorie',
            'rotomat' => 'Rotomat',
            'stare' => 'Stare stoc',
            'tip' => 'Tip mișcare',
            'rol' => 'Rol',
            'departament' => 'Departament',
            'activ' => 'Activ',
            'tip_securitate' => 'Tip securitate',
            'reusita' => 'Rezultat',
            'sub_prag' => 'Doar sub prag',
            'include_arhivate' => 'Include arhivate',
            'cautare' => 'Căutare',
        ];

        foreach ($permise as $k) {
            if (!isset($filtre[$k]) || $filtre[$k] === '' || $filtre[$k] === null || $filtre[$k] === false) {
                continue;
            }
            $val = is_bool($filtre[$k]) ? ($filtre[$k] ? 'Da' : 'Nu') : (string) $filtre[$k];
            $parti[] = ($etichete[$k] ?? $k) . ': ' . $val;
        }

        return $parti !== [] ? implode(' | ', $parti) : 'Fără filtre (set complet)';
    }
}
