<?php

namespace App\Services\AdminGeneral;

use App\Models\Drepturi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// SERVICIU: Tab 5 — Audit, Securitate & Integritate Date (C-01, C-02, RNF-002, RNF-003, RNF-005, RNF-007).
// Expune incercare_acces, istoricul procesat cerere_cont & resetare_parola,
// jurnalul unificat cross-sistem și verificatorul automat de integritate DB (100% read-only).
class AuditIntegritateService
{
    public const SURSE_JURNAL = ['securitate', 'conturi', 'resetari', 'stoc', 'interventii'];

    public const TIPURI_SECURITATE = [
        'autentificare' => 'Autentificare',
        'cerere_cont' => 'Cerere cont',
        'cerere_resetare' => 'Cerere resetare',
        'link_resetare' => 'Link resetare',
        'schimbare_parola' => 'Schimbare parolă',
    ];

    public function colecteaza(array $filtre): array
    {
        $acum = Carbon::now();
        $politica = [
            'minute_inactivitate' => (int) config('securitate.minute_inactivitate', 30),
            'incercari_pe_email' => (int) config('securitate.incercari_pe_email', 5),
            'incercari_pe_ip' => (int) config('securitate.incercari_pe_ip', 20),
            'minute_blocare' => (int) config('securitate.minute_blocare', 15),
            'cereri_pe_ora' => (int) config('securitate.cereri_pe_ora', 10),
            'minute_valabilitate_link' => (int) config('securitate.minute_valabilitate_link', 60),
        ];

        $securitate = $this->analizeazaSecuritate($filtre, $politica, $acum);
        $conturiAudit = $this->analizeazaConturiSiParole($acum);
        $integritate = $this->verificaIntegritateDb();
        $jurnalUnificat = $this->construiesteJurnalUnificat($filtre);

        $anomaliiTotal = count($integritate['reconciliere_stoc'])
            + count($integritate['opriri_inconsistente'])
            + count($integritate['echipamente_fara_harta']);

        return [
            'politica_securitate' => $politica,
            'sumar' => [
                'esecuri_total_filtru' => $securitate['sumar']['esecuri'],
                'reusite_total_filtru' => $securitate['sumar']['reusite'],
                'blocari_active' => count($securitate['blocari_active']),
                'cereri_cont_total' => count($conturiAudit['cereri_cont']),
                'resetari_total' => count($conturiAudit['resetari_parola']),
                'linkuri_active' => count(array_filter(
                    $conturiAudit['resetari_parola'],
                    fn (array $r) => $r['stare_efectiva'] === 'link_activ'
                )),
                'anomalii_integritate' => $anomaliiTotal,
                'evenimente_jurnal' => count($jurnalUnificat),
            ],
            'securitate' => $securitate,
            'conturi_audit' => $conturiAudit,
            'integritate' => $integritate,
            'jurnal_unificat' => $jurnalUnificat,
        ];
    }

    // =========================================================================
    // 5.1 Monitor Securitate Autentificare (incercare_acces + config/securitate)
    // =========================================================================

    private function analizeazaSecuritate(array $filtre, array $politica, Carbon $acum): array
    {
        $fereastraBlocare = $acum->copy()->subMinutes($politica['minute_blocare']);
        $fereastraStr = $fereastraBlocare->format('Y-m-d H:i:s');

        // 1. Blocări active în fereastra de 15 minute (e-mail și IP)
        $esecuriRecente = DB::table('incercare_acces')
            ->where('reusita', 0)
            ->where('moment', '>=', $fereastraStr)
            ->orderByDesc('moment')
            ->orderByDesc('id_incercare')
            ->get(['tip', 'email', 'adresa_ip', 'moment']);

        $peEmailTip = [];
        $peIpTip = [];

        foreach ($esecuriRecente as $e) {
            if ($e->email) {
                $k = $e->tip . '|' . strtolower((string) $e->email);
                $peEmailTip[$k][] = $e;
            }
            if ($e->adresa_ip) {
                $k = $e->tip . '|' . $e->adresa_ip;
                $peIpTip[$k][] = $e;
            }
        }

        $blocariActive = [];

        foreach ($peEmailTip as $lista) {
            if (count($lista) >= $politica['incercari_pe_email']) {
                $pragItem = $lista[$politica['incercari_pe_email'] - 1];
                $expira = Carbon::parse($pragItem->moment)->addMinutes($politica['minute_blocare']);
                $ramase = max(0, (int) $acum->diffInSeconds($expira, false));
                if ($ramase > 0) {
                    $blocariActive[] = [
                        'tinta_tip' => 'E-mail',
                        'tinta' => $lista[0]->email,
                        'tip' => $lista[0]->tip,
                        'tip_eticheta' => self::TIPURI_SECURITATE[$lista[0]->tip] ?? $lista[0]->tip,
                        'incercari' => count($lista),
                        'limita' => $politica['incercari_pe_email'],
                        'secunde_ramase' => $ramase,
                        'ultima_incercare' => $lista[0]->moment,
                    ];
                }
            }
        }

        foreach ($peIpTip as $lista) {
            if (count($lista) >= $politica['incercari_pe_ip']) {
                $pragItem = $lista[$politica['incercari_pe_ip'] - 1];
                $expira = Carbon::parse($pragItem->moment)->addMinutes($politica['minute_blocare']);
                $ramase = max(0, (int) $acum->diffInSeconds($expira, false));
                if ($ramase > 0) {
                    $blocariActive[] = [
                        'tinta_tip' => 'Adresă IP',
                        'tinta' => $lista[0]->adresa_ip,
                        'tip' => $lista[0]->tip,
                        'tip_eticheta' => self::TIPURI_SECURITATE[$lista[0]->tip] ?? $lista[0]->tip,
                        'incercari' => count($lista),
                        'limita' => $politica['incercari_pe_ip'],
                        'secunde_ramase' => $ramase,
                        'ultima_incercare' => $lista[0]->moment,
                    ];
                }
            }
        }

        // 2. Evenimente filtrate din incercare_acces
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
        if (!empty($filtre['cautare'])) {
            $like = '%' . addcslashes($filtre['cautare'], '%_\\') . '%';
            $q->where(function ($w) use ($like) {
                $w->where('email', 'like', $like)
                    ->orWhere('adresa_ip', 'like', $like)
                    ->orWhere('tip', 'like', $like);
            });
        }

        $toate = $q->orderByDesc('moment')->orderByDesc('id_incercare')->limit(500)->get();

        $peTip = [];
        $topIp = [];
        $topEmail = [];
        $esecuri = 0;
        $reusite = 0;

        foreach (self::TIPURI_SECURITATE as $cod => $et) {
            $peTip[$cod] = [
                'tip' => $cod,
                'eticheta' => $et,
                'reusite' => 0,
                'esecuri' => 0,
                'total' => 0,
            ];
        }

        foreach ($toate as $r) {
            $cod = (string) $r->tip;
            if (!isset($peTip[$cod])) {
                $peTip[$cod] = ['tip' => $cod, 'eticheta' => $cod, 'reusite' => 0, 'esecuri' => 0, 'total' => 0];
            }

            $ok = (int) $r->reusita === 1;
            $peTip[$cod]['total']++;

            if ($ok) {
                $reusite++;
                $peTip[$cod]['reusite']++;
            } else {
                $esecuri++;
                $peTip[$cod]['esecuri']++;

                $ip = (string) $r->adresa_ip;
                if (!isset($topIp[$ip])) {
                    $topIp[$ip] = ['ip' => $ip, 'esecuri' => 0, 'ultim_moment' => $r->moment];
                }
                $topIp[$ip]['esecuri']++;

                if ($r->email) {
                    $em = strtolower((string) $r->email);
                    if (!isset($topEmail[$em])) {
                        $topEmail[$em] = ['email' => $em, 'esecuri' => 0, 'ultim_moment' => $r->moment];
                    }
                    $topEmail[$em]['esecuri']++;
                }
            }
        }

        usort($topIp, fn ($a, $b) => $b['esecuri'] <=> $a['esecuri']);
        usort($topEmail, fn ($a, $b) => $b['esecuri'] <=> $a['esecuri']);

        $recente = $toate->take(100)->map(fn ($r) => [
            'id' => (int) $r->id_incercare,
            'moment' => $r->moment,
            'tip' => $r->tip,
            'tip_eticheta' => self::TIPURI_SECURITATE[$r->tip] ?? $r->tip,
            'email' => $r->email ?: '—',
            'adresa_ip' => $r->adresa_ip,
            'reusita' => (int) $r->reusita === 1,
        ])->values()->all();

        return [
            'sumar' => [
                'total' => count($toate),
                'reusite' => $reusite,
                'esecuri' => $esecuri,
            ],
            'blocari_active' => $blocariActive,
            'pe_tip' => array_values($peTip),
            'top_ip' => array_slice(array_values($topIp), 0, 10),
            'top_email' => array_slice(array_values($topEmail), 0, 10),
            'evenimente_recente' => $recente,
        ];
    }

    // =========================================================================
    // 5.2 Audit Conturi, Roluri & Parole (utilizator, rol, cerere_cont, resetare_parola)
    // =========================================================================

    private function analizeazaConturiSiParole(Carbon $acum): array
    {
        $utilizatori = DB::table('utilizator as u')
            ->join('rol as r', 'r.id_rol', '=', 'u.id_rol')
            ->select(['u.id_utilizator', 'u.departament', 'u.activ', 'r.denumire as rol'])
            ->get();

        $peRolDept = [];
        foreach ($utilizatori as $u) {
            $rolCod = (string) $u->rol;
            $dept = $u->departament ?: 'Fără departament';
            $cheie = $rolCod . '|' . $dept;

            if (!isset($peRolDept[$cheie])) {
                $peRolDept[$cheie] = [
                    'rol' => $rolCod,
                    'rol_eticheta' => Drepturi::eticheta($rolCod),
                    'departament' => $dept,
                    'active' => 0,
                    'dezactivate' => 0,
                    'total' => 0,
                ];
            }

            $peRolDept[$cheie]['total']++;
            if ((int) $u->activ === 1) {
                $peRolDept[$cheie]['active']++;
            } else {
                $peRolDept[$cheie]['dezactivate']++;
            }
        }
        usort($peRolDept, fn ($a, $b) => ($b['total'] <=> $a['total']) ?: strcmp($a['rol_eticheta'], $b['rol_eticheta']));

        $cereriCont = DB::table('cerere_cont as c')
            ->leftJoin('utilizator as adm', 'adm.id_utilizator', '=', 'c.procesata_de')
            ->select([
                'c.id_cerere',
                'c.nume_complet',
                'c.email',
                'c.stare',
                'c.creata_la',
                'c.procesata_la',
                'adm.nume_complet as procesata_de_nume',
            ])
            ->orderByDesc('c.creata_la')
            ->orderByDesc('c.id_cerere')
            ->limit(200)
            ->get()
            ->map(fn ($r) => [
                'id' => (int) $r->id_cerere,
                'nume' => $r->nume_complet,
                'email' => $r->email,
                'stare' => $r->stare,
                'creata_la' => $r->creata_la,
                'procesata_la' => $r->procesata_la,
                'procesata_de' => $r->procesata_de_nume ?: '—',
            ])
            ->all();

        $resetari = DB::table('resetare_parola as rp')
            ->join('utilizator as u', 'u.id_utilizator', '=', 'rp.id_utilizator')
            ->leftJoin('utilizator as adm', 'adm.id_utilizator', '=', 'rp.procesata_de')
            ->select([
                'rp.id_resetare',
                'u.nume_complet as utilizator',
                'u.email',
                'rp.stare',
                'rp.solicitata_la',
                'rp.expira_la',
                'rp.procesata_la',
                'rp.folosita_la',
                'adm.nume_complet as procesata_de_nume',
            ])
            ->orderByDesc('rp.solicitata_la')
            ->orderByDesc('rp.id_resetare')
            ->limit(200)
            ->get()
            ->map(function ($r) use ($acum) {
                $stareEfectiva = (string) $r->stare;
                if ($r->stare === 'link_generat') {
                    $expira = $r->expira_la ? Carbon::parse($r->expira_la) : null;
                    $stareEfectiva = ($expira && $expira->gt($acum)) ? 'link_activ' : 'link_expirat';
                }

                return [
                    'id' => (int) $r->id_resetare,
                    'utilizator' => $r->utilizator,
                    'email' => $r->email,
                    'stare' => $r->stare,
                    'stare_efectiva' => $stareEfectiva,
                    'solicitata_la' => $r->solicitata_la,
                    'procesata_la' => $r->procesata_la,
                    'procesata_de' => $r->procesata_de_nume
                        ?: ($r->procesata_la !== null || $r->stare !== 'solicitata' ? 'automat' : '—'),
                    'expira_la' => $r->expira_la,
                    'folosita_la' => $r->folosita_la,
                ];
            })
            ->all();

        return [
            'distributie_roluri' => array_values($peRolDept),
            'cereri_cont' => $cereriCont,
            'resetari_parola' => $resetari,
        ];
    }

    // =========================================================================
    // 5.3 Verificator Automat de Integritate DB (RNF-004, RNF-005, C-16, C-27)
    // =========================================================================

    private function verificaIntegritateDb(): array
    {
        // 1. Reconciliere matematică stoc_piesa.cantitate vs SUM(miscare_stoc.variatie_cantitate)
        $pozitii = DB::table('stoc_piesa as sp')
            ->join('articol as a', 'a.id_articol', '=', 'sp.id_articol')
            ->join('amplasare as am', 'am.id_amplasare', '=', 'sp.id_amplasare')
            ->leftJoin('miscare_stoc as m', 'm.id_stoc', '=', 'sp.id_stoc')
            ->groupBy('sp.id_stoc', 'sp.cantitate', 'sp.stare', 'a.cod_articol', 'a.denumire', 'am.hala', 'am.rotomat', 'am.raft')
            ->selectRaw("
                sp.id_stoc,
                sp.cantitate AS stoc_curent,
                sp.stare,
                a.cod_articol,
                a.denumire,
                am.hala,
                am.rotomat,
                am.raft,
                COALESCE(SUM(m.variatie_cantitate), 0) AS suma_miscari
            ")
            ->get();

        $discrepanteStoc = [];
        foreach ($pozitii as $p) {
            $stoc = (int) $p->stoc_curent;
            $suma = (int) $p->suma_miscari;
            if ($stoc !== $suma) {
                $discrepanteStoc[] = [
                    'id_stoc' => (int) $p->id_stoc,
                    'cod' => $p->cod_articol,
                    'denumire' => $p->denumire,
                    'amplasare' => "{$p->hala} · R{$p->rotomat}/{$p->raft}",
                    'stare' => $p->stare,
                    'stoc_curent' => $stoc,
                    'suma_miscari' => $suma,
                    'diferenta' => $stoc - $suma,
                ];
            }
        }

        // 2. Opriri inconsistente: reparație finalizată dar reluata_la IS NULL (C-27)
        // sau reluata_la < oprita_la.
        $opririInconsistente = DB::table('oprire as o')
            ->join('sesizare as s', 's.id_sesizare', '=', 'o.id_sesizare')
            ->join('echipament as e', 'e.id_echipament', '=', 's.id_echipament')
            ->leftJoin('interventie as i', 'i.id_sesizare', '=', 's.id_sesizare')
            ->where(function ($w) {
                $w->where(function ($sub) {
                    $sub->whereNull('o.reluata_la')->where('i.stare', 'finalizata');
                })->orWhere(function ($sub) {
                    $sub->whereNotNull('o.reluata_la')->whereColumn('o.reluata_la', '<', 'o.oprita_la');
                });
            })
            ->select([
                'o.id_oprire',
                's.id_sesizare',
                'e.cod as echipament_cod',
                'e.denumire as echipament_denumire',
                'e.hala',
                'o.oprita_la',
                'o.reluata_la',
                'i.stare as stare_interventie',
                'i.finalizata_la',
            ])
            ->orderByDesc('o.oprita_la')
            ->get()
            ->map(function ($r) {
                $motiv = ($r->reluata_la === null && $r->stare_interventie === 'finalizata')
                    ? 'Reparație finalizată, dar producția nu are confirmată reluarea'
                    : 'Timestamp reluare anterior momentului opririi';

                return [
                    'id_oprire' => (int) $r->id_oprire,
                    'id_sesizare' => (int) $r->id_sesizare,
                    'echipament' => ($r->echipament_cod ? "{$r->echipament_cod} · " : '') . $r->echipament_denumire,
                    'hala' => $r->hala,
                    'oprita_la' => $r->oprita_la,
                    'finalizata_la' => $r->finalizata_la,
                    'reluata_la' => $r->reluata_la,
                    'motiv' => $motiv,
                ];
            })
            ->all();

        // 3. Echipamente active fără cod sau fără coordonate (pozitie_x / pozitie_y) pe hartă (C-16)
        $areScos = Schema::hasColumn('echipament', 'scos_din_functiune');
        $eqQ = DB::table('echipament')
            ->where(function ($w) {
                $w->whereNull('cod')
                    ->orWhere('cod', '')
                    ->orWhereNull('pozitie_x')
                    ->orWhereNull('pozitie_y');
            });
        if ($areScos) {
            $eqQ->where('scos_din_functiune', 0);
        }

        $echipamenteFaraHarta = $eqQ
            ->select(['id_echipament', 'cod', 'denumire', 'hala', 'pozitie_x', 'pozitie_y'])
            ->orderBy('denumire')
            ->get()
            ->map(function ($e) {
                $lipsuri = [];
                if ($e->cod === null || trim((string) $e->cod) === '') {
                    $lipsuri[] = 'cod lipsă';
                }
                if ($e->pozitie_x === null || $e->pozitie_y === null) {
                    $lipsuri[] = 'coordonate X/Y lipsă';
                }

                return [
                    'id_echipament' => (int) $e->id_echipament,
                    'cod' => $e->cod ?: '—',
                    'denumire' => $e->denumire,
                    'hala' => $e->hala,
                    'lipsuri' => implode(', ', $lipsuri),
                ];
            })
            ->all();

        return [
            'pozitii_stoc_verificate' => $pozitii->count(),
            'reconciliere_stoc' => $discrepanteStoc,
            'opriri_inconsistente' => $opririInconsistente,
            'echipamente_fara_harta' => $echipamenteFaraHarta,
        ];
    }

    // =========================================================================
    // 5.4 Jurnal Unificat de Audit (cronologie cross-sistem)
    // =========================================================================

    private function construiesteJurnalUnificat(array $filtre): array
    {
        $sursa = $filtre['sursa'] ?? null;
        $deLa = !empty($filtre['de_la']) ? $filtre['de_la'] . ' 00:00:00' : null;
        $panaLa = !empty($filtre['pana_la'])
            ? Carbon::parse($filtre['pana_la'])->addDay()->format('Y-m-d 00:00:00')
            : null;
        $cautare = !empty($filtre['cautare']) ? mb_strtolower($filtre['cautare']) : null;

        $evenimente = [];

        // 1. Securitate (incercare_acces)
        if ($sursa === null || $sursa === 'securitate') {
            $q = DB::table('incercare_acces')->orderByDesc('moment')->limit(80);
            if ($deLa) {
                $q->where('moment', '>=', $deLa);
            }
            if ($panaLa) {
                $q->where('moment', '<', $panaLa);
            }
            foreach ($q->get() as $r) {
                $tipEt = self::TIPURI_SECURITATE[$r->tip] ?? $r->tip;
                $evenimente[] = [
                    'moment' => $r->moment,
                    'sursa' => 'securitate',
                    'sursa_eticheta' => 'Securitate',
                    'severitate' => (int) $r->reusita === 1 ? 'ok' : 'alerta',
                    'eveniment' => $tipEt . ((int) $r->reusita === 1 ? ' (reușită)' : ' (eșuată)'),
                    'actor' => $r->email ?: 'Anonim',
                    'detalii' => "IP: {$r->adresa_ip}",
                ];
            }
        }

        // 2. Cereri cont (cerere_cont)
        if ($sursa === null || $sursa === 'conturi') {
            $q = DB::table('cerere_cont as c')
                ->leftJoin('utilizator as adm', 'adm.id_utilizator', '=', 'c.procesata_de')
                ->select(['c.*', 'adm.nume_complet as adm_nume'])
                ->orderByDesc('c.creata_la')
                ->limit(60);
            if ($deLa) {
                $q->whereRaw('COALESCE(c.procesata_la, c.creata_la) >= ?', [$deLa]);
            }
            if ($panaLa) {
                $q->whereRaw('COALESCE(c.procesata_la, c.creata_la) < ?', [$panaLa]);
            }
            foreach ($q->get() as $r) {
                $evenimente[] = [
                    'moment' => $r->procesata_la ?: $r->creata_la,
                    'sursa' => 'conturi',
                    'sursa_eticheta' => 'Conturi',
                    'severitate' => $r->stare === 'respinsa' ? 'atentie' : 'ok',
                    'eveniment' => "Cerere cont #{$r->id_cerere} ({$r->stare})",
                    'actor' => $r->adm_nume ?: $r->nume_complet,
                    'detalii' => "Solicitant: {$r->nume_complet} ({$r->email})",
                ];
            }
        }

        // 3. Resetări parolă (resetare_parola)
        if ($sursa === null || $sursa === 'resetari') {
            $q = DB::table('resetare_parola as rp')
                ->join('utilizator as u', 'u.id_utilizator', '=', 'rp.id_utilizator')
                ->leftJoin('utilizator as adm', 'adm.id_utilizator', '=', 'rp.procesata_de')
                ->select(['rp.*', 'u.nume_complet as u_nume', 'u.email as u_email', 'adm.nume_complet as adm_nume'])
                ->orderByDesc('rp.solicitata_la')
                ->limit(60);
            if ($deLa) {
                $q->whereRaw('COALESCE(rp.folosita_la, rp.procesata_la, rp.solicitata_la) >= ?', [$deLa]);
            }
            if ($panaLa) {
                $q->whereRaw('COALESCE(rp.folosita_la, rp.procesata_la, rp.solicitata_la) < ?', [$panaLa]);
            }
            foreach ($q->get() as $r) {
                $evenimente[] = [
                    'moment' => $r->folosita_la ?: ($r->procesata_la ?: $r->solicitata_la),
                    'sursa' => 'resetari',
                    'sursa_eticheta' => 'Parole',
                    'severitate' => $r->stare === 'anulata' ? 'atentie' : 'info',
                    'eveniment' => "Resetare parolă #{$r->id_resetare} ({$r->stare})",
                    'actor' => $r->adm_nume
                        ?: ($r->procesata_la !== null || $r->stare !== 'solicitata' ? 'automat' : $r->u_nume),
                    'detalii' => "Cont țintă: {$r->u_nume} ({$r->u_email})",
                ];
            }
        }

        // 4. Mișcări stoc (miscare_stoc)
        if ($sursa === null || $sursa === 'stoc') {
            $q = DB::table('miscare_stoc as m')
                ->join('stoc_piesa as sp', 'sp.id_stoc', '=', 'm.id_stoc')
                ->join('articol as a', 'a.id_articol', '=', 'sp.id_articol')
                ->join('utilizator as u', 'u.id_utilizator', '=', 'm.id_utilizator')
                ->select(['m.inregistrata_la', 'm.tip', 'm.variatie_cantitate', 'm.motiv', 'a.cod_articol', 'a.denumire', 'u.nume_complet'])
                ->orderByDesc('m.inregistrata_la')
                ->limit(80);
            if ($deLa) {
                $q->where('m.inregistrata_la', '>=', $deLa);
            }
            if ($panaLa) {
                $q->where('m.inregistrata_la', '<', $panaLa);
            }
            foreach ($q->get() as $r) {
                $var = (int) $r->variatie_cantitate;
                $varStr = $var > 0 ? "+{$var}" : (string) $var;
                $evenimente[] = [
                    'moment' => $r->inregistrata_la,
                    'sursa' => 'stoc',
                    'sursa_eticheta' => 'Stoc',
                    'severitate' => in_array($r->tip, ['eliminare', 'corectie'], true) ? 'atentie' : 'info',
                    'eveniment' => "Mișcare stoc ({$r->tip}: {$varStr} buc.)",
                    'actor' => $r->nume_complet,
                    'detalii' => "{$r->cod_articol} · {$r->denumire} — {$r->motiv}",
                ];
            }
        }

        // 5. Istoric intervenții (istoric_interventie)
        if ($sursa === null || $sursa === 'interventii') {
            $q = DB::table('istoric_interventie as h')
                ->join('interventie as i', 'i.id_interventie', '=', 'h.id_interventie')
                ->join('sesizare as s', 's.id_sesizare', '=', 'i.id_sesizare')
                ->join('echipament as e', 'e.id_echipament', '=', 's.id_echipament')
                ->leftJoin('utilizator as a', 'a.id_utilizator', '=', 'h.id_autor')
                ->leftJoin('utilizator as mn', 'mn.id_utilizator', '=', 'h.id_mecanic_nou')
                ->select(['h.inregistrat_la', 'h.tip_eveniment', 'h.stare_veche', 'h.stare_noua', 'h.observatii', 'e.denumire as eq', 'a.nume_complet as autor', 'mn.nume_complet as mecanic_nou', 'i.id_interventie'])
                ->orderByDesc('h.inregistrat_la')
                ->limit(80);
            if ($deLa) {
                $q->where('h.inregistrat_la', '>=', $deLa);
            }
            if ($panaLa) {
                $q->where('h.inregistrat_la', '<', $panaLa);
            }
            foreach ($q->get() as $r) {
                $det = "Intervenție #{$r->id_interventie} ({$r->eq})";
                if ($r->tip_eveniment === 'predare' && $r->mecanic_nou) {
                    $det .= " → predată lui {$r->mecanic_nou}";
                } elseif ($r->stare_noua) {
                    $det .= " → {$r->stare_noua}";
                }
                if ($r->observatii) {
                    $det .= " · {$r->observatii}";
                }
                $evenimente[] = [
                    'moment' => $r->inregistrat_la,
                    'sursa' => 'interventii',
                    'sursa_eticheta' => 'Intervenții',
                    'severitate' => $r->stare_noua === 'in_asteptare' ? 'atentie' : 'info',
                    'eveniment' => "Intervenție: {$r->tip_eveniment}",
                    'actor' => $r->autor ?: '—',
                    'detalii' => $det,
                ];
            }
        }

        if ($cautare !== null) {
            $evenimente = array_values(array_filter($evenimente, function (array $ev) use ($cautare) {
                $hay = mb_strtolower($ev['sursa_eticheta'] . ' ' . $ev['eveniment'] . ' ' . $ev['actor'] . ' ' . $ev['detalii']);

                return str_contains($hay, $cautare);
            }));
        }

        usort($evenimente, fn ($a, $b) => strcmp((string) $b['moment'], (string) $a['moment']));

        return array_slice($evenimente, 0, 200);
    }
}
