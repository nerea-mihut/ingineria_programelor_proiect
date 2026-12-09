<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

// CONTROLLER: inventarul de piese (RF-003 ... RF-014 din SRS).
// Doar administratorul de departament Mentenanta (si administratorul general).
//
// Stocul se modifica numai prin miscari: fiecare modificare scrie o linie in
// "miscare_stoc" in aceeasi tranzactie cu actualizarea cantitatii (RNF-004, RNF-005).
// O amplasare este formata din hala, rotomat si raft.
class InventarController extends Controller
{
    private const MESAJE = [
        'required' => 'Completează câmpul „:attribute”.',
        'string' => 'Valoarea din „:attribute” nu este validă.',
        'max' => 'Valoarea din „:attribute” depășește limita permisă.',
        'min' => 'Valoarea din „:attribute” este prea mică.',
        'integer' => 'Câmpul „:attribute” trebuie să fie un număr întreg.',
        'boolean' => 'Valoarea din „:attribute” nu este validă.',
        'array' => 'Valoarea din „:attribute” nu este validă.',
        'in' => 'Valoarea din „:attribute” nu este validă.',
        'exists' => 'Elementul ales nu există.',
        'unique' => 'Există deja o piesă cu acest cod.',
        'date_format' => 'Data din „:attribute” nu este validă.',
    ];

    private const NUME_CAMPURI = [
        'cod' => 'cod piesă',
        'denumire' => 'denumire',
        'producator' => 'producător',
        'categorie' => 'categorie',
        'prag_minim' => 'prag minim',
        'cantitate' => 'cantitate',
        'stoc_initial' => 'stoc inițial',
        'stoc_initial.*' => 'cantitate din stocul inițial',
        'hala' => 'hală',
        'rotomat' => 'rotomat',
        'raft' => 'raft',
        'stare' => 'stare',
        'motiv' => 'motiv',
        'operatie' => 'operație',
        'id_articol' => 'piesă',
        'id_stoc' => 'poziție',
        'arhivat' => 'arhivare',
        'de_la' => 'de la',
        'pana_la' => 'până la',
        'tip' => 'tip mișcare',
        'cautare' => 'căutare',
        'pagina' => 'pagină',
    ];

    private const TIPURI_MISCARE = ['receptie', 'eliberare', 'corectie', 'eliminare', 'reintroducere'];

    private const ETICHETE_TIP = [
        'receptie' => 'Recepție',
        'eliberare' => 'Eliberare',
        'corectie' => 'Corecție',
        'eliminare' => 'Eliminare',
        'reintroducere' => 'Reintroducere',
    ];

    private const PE_PAGINA = 50;

    public function afiseaza(Request $request): View
    {
        return view('inventar.inventar', ['utilizator' => $request->user()->date()]);
    }

    // Lista pieselor, cu cantitatile pe stari si pozitiile de stoc.
    public function date(): JsonResponse
    {
        $articole = DB::select("
            SELECT a.id_articol, a.cod_articol, a.denumire, a.producator, a.categorie,
                   a.prag_minim, a.arhivat,
                   COALESCE(SUM(sp.cantitate), 0) AS total,
                   COALESCE(SUM(CASE WHEN sp.stare = 'utilizabila' THEN sp.cantitate END), 0) AS utilizabil,
                   COALESCE(SUM(CASE WHEN sp.stare = 'defecta' THEN sp.cantitate END), 0) AS defect
            FROM articol a
            LEFT JOIN stoc_piesa sp ON sp.id_articol = a.id_articol
            GROUP BY a.id_articol, a.cod_articol, a.denumire, a.producator, a.categorie,
                     a.prag_minim, a.arhivat
            ORDER BY a.cod_articol
        ");

        $pozitiiBrute = DB::select("
            SELECT sp.id_stoc, sp.id_articol, sp.stare, sp.cantitate, am.hala, am.rotomat, am.raft
            FROM stoc_piesa sp
            JOIN amplasare am ON am.id_amplasare = sp.id_amplasare
            ORDER BY am.hala, am.rotomat, am.raft, sp.stare
        ");

        $pozitii = [];

        foreach ($pozitiiBrute as $p) {
            $pozitii[$p->id_articol][] = [
                'id_stoc' => (int) $p->id_stoc,
                'hala' => $p->hala,
                'rotomat' => $p->rotomat,
                'raft' => $p->raft,
                'stare' => $p->stare,
                'cantitate' => (int) $p->cantitate,
            ];
        }

        $rezultat = array_map(function ($a) use ($pozitii) {
            $total = (int) $a->total;
            $utilizabil = (int) $a->utilizabil;
            $defect = (int) $a->defect;

            return [
                'id' => (int) $a->id_articol,
                'cod' => $a->cod_articol,
                'denumire' => $a->denumire,
                'producator' => $a->producator,
                'categorie' => $a->categorie,
                'prag_minim' => (int) $a->prag_minim,
                'arhivat' => (bool) $a->arhivat,
                'total' => $total,
                'utilizabil' => $utilizabil,
                'defect' => $defect,
                'de_verificat' => max(0, $total - $utilizabil - $defect),
                'pozitii' => $pozitii[$a->id_articol] ?? [],
            ];
        }, $articole);

        $hale = array_map(
            fn ($rand) => $rand->hala,
            DB::select('SELECT DISTINCT hala FROM amplasare ORDER BY hala')
        );

        return response()
            ->json([
                'succes' => true,
                'stari' => $this->stariStoc(),
                'hale' => $hale,
                'articole' => $rezultat,
            ])
            ->header('Cache-Control', 'no-store');
    }

    // Adauga o piesa noua, cu stoc initial optional: cantitati pe stari, in aceeasi hala, rotomat si raft.
    public function adauga(Request $request): JsonResponse
    {
        if ($this->esteMecanic($request)) {
            return $this->eroare(403, 'Nu ai dreptul să adaugi piese.');
        }

        $eroare = $this->valideaza($request, [
            'cod' => ['required', 'string', 'max:60', Rule::unique('articol', 'cod_articol')],
            'denumire' => ['required', 'string', 'max:150'],
            'producator' => ['required', 'string', 'max:120'],
            'categorie' => ['required', 'string', 'max:100'],
            'prag_minim' => ['required', 'integer', 'min:0', 'max:1000000'],
            'hala' => ['nullable', 'string', 'max:100'],
            'rotomat' => ['nullable', 'string', 'max:30'],
            'raft' => ['nullable', 'string', 'max:30'],
            'stoc_initial' => ['nullable', 'array'],
            'stoc_initial.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);

        if ($eroare !== null) {
            return $eroare;
        }

        $stari = $this->stariStoc();
        $stocInitial = [];

        foreach ((array) $request->input('stoc_initial', []) as $stareStoc => $cantitate) {
            $cantitate = (int) $cantitate;

            if ($cantitate <= 0) {
                continue;
            }

            if (!in_array($stareStoc, $stari, true)) {
                return $this->eroare(422, 'Starea stocului nu este validă.');
            }

            $stocInitial[$stareStoc] = $cantitate;
        }

        $hala = trim((string) $request->input('hala'));
        $rotomat = trim((string) $request->input('rotomat'));
        $raft = trim((string) $request->input('raft'));

        if ($stocInitial !== [] && ($hala === '' || $rotomat === '' || $raft === '')) {
            return $this->eroare(422, 'Pentru stocul inițial completează hala, rotomatul și raftul.');
        }

        DB::transaction(function () use ($request, $stocInitial, $hala, $rotomat, $raft) {
            $idArticol = DB::table('articol')->insertGetId([
                'cod_articol' => trim((string) $request->input('cod')),
                'denumire' => trim((string) $request->input('denumire')),
                'producator' => trim((string) $request->input('producator')),
                'categorie' => trim((string) $request->input('categorie')),
                'prag_minim' => (int) $request->input('prag_minim'),
            ], 'id_articol');

            foreach ($stocInitial as $stareStoc => $cantitate) {
                $idStoc = $this->pozitieNoua($idArticol, $hala, $rotomat, $raft, $stareStoc);

                $this->inregistreazaMiscare(
                    $idStoc,
                    (int) $request->user()->id_utilizator,
                    'receptie',
                    $cantitate,
                    'Stoc inițial la adăugarea piesei (' . str_replace('_', ' ', $stareStoc) . ')'
                );
            }
        });

        return response()->json(['succes' => true, 'mesaj' => 'Piesa a fost adăugată.']);
    }

    // Modifica datele piesei (codul ramane neschimbat).
    public function actualizeaza(Request $request): JsonResponse
    {
        if ($this->esteMecanic($request)) {
            return $this->eroare(403, 'Nu ai dreptul să modifici piese.');
        }

        $eroare = $this->valideaza($request, [
            'id_articol' => ['required', 'integer', Rule::exists('articol', 'id_articol')],
            'denumire' => ['required', 'string', 'max:150'],
            'producator' => ['required', 'string', 'max:120'],
            'categorie' => ['required', 'string', 'max:100'],
            'prag_minim' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        if ($eroare !== null) {
            return $eroare;
        }

        DB::table('articol')
            ->where('id_articol', (int) $request->input('id_articol'))
            ->update([
                'denumire' => trim((string) $request->input('denumire')),
                'producator' => trim((string) $request->input('producator')),
                'categorie' => trim((string) $request->input('categorie')),
                'prag_minim' => (int) $request->input('prag_minim'),
            ]);

        return response()->json(['succes' => true, 'mesaj' => 'Piesa a fost actualizată.']);
    }

    // Arhiveaza sau restaureaza o piesa. Istoricul miscarilor se pastreaza.
    public function arhiveaza(Request $request): JsonResponse
    {
        if ($this->esteMecanic($request)) {
            return $this->eroare(403, 'Nu ai dreptul să arhivezi sau să restaurezi piese.');
        }

        $eroare = $this->valideaza($request, [
            'id_articol' => ['required', 'integer', Rule::exists('articol', 'id_articol')],
            'arhivat' => ['required', 'boolean'],
        ]);

        if ($eroare !== null) {
            return $eroare;
        }

        $arhivat = $request->boolean('arhivat');

        DB::table('articol')
            ->where('id_articol', (int) $request->input('id_articol'))
            ->update(['arhivat' => $arhivat ? 1 : 0]);

        return response()->json([
            'succes' => true,
            'mesaj' => $arhivat ? 'Piesa a fost arhivată.' : 'Piesa a fost restaurată.',
        ]);
    }

    // Adauga sau scade stoc. Fiecare operatie scrie o miscare in registru.
    //   receptie   = adauga piese (miscare pozitiva), intr-o pozitie existenta
    //                sau intr-una noua (hala, rotomat, raft), in starea aleasa
    //   scadere    = corectie in minus
    //   eliminare  = scoate piese din stoc (de exemplu cele defecte)
    public function ajusteazaStoc(Request $request): JsonResponse
    {
        $eroare = $this->valideaza($request, [
            'id_articol' => ['required', 'integer', Rule::exists('articol', 'id_articol')],
            'id_stoc' => ['nullable', 'integer'],
            'hala' => ['nullable', 'string', 'max:100'],
            'rotomat' => ['nullable', 'string', 'max:30'],
            'raft' => ['nullable', 'string', 'max:30'],
            'stare' => ['nullable', 'string', Rule::in($this->stariStoc())],
            'operatie' => ['required', Rule::in(['receptie', 'scadere', 'eliminare'])],
            'cantitate' => ['required', 'integer', 'min:1', 'max:1000000'],
            'motiv' => ['nullable', 'string', 'max:255'],
        ]);

        if ($eroare !== null) {
            return $eroare;
        }

        if ($this->esteMecanic($request) && (string) $request->input('operatie') !== 'scadere') {
            return $this->eroare(403, 'Mecanicul poate efectua doar scădere din stoc.');
        }

        $idArticol = (int) $request->input('id_articol');
        $operatie = (string) $request->input('operatie');
        $cantitate = (int) $request->input('cantitate');
        $idStoc = $request->filled('id_stoc') ? (int) $request->input('id_stoc') : null;
        $hala = trim((string) $request->input('hala'));
        $rotomat = trim((string) $request->input('rotomat'));
        $raft = trim((string) $request->input('raft'));
        $stare = (string) ($request->input('stare') ?: 'utilizabila');
        $motiv = trim((string) $request->input('motiv'));

        if (DB::table('articol')->where('id_articol', $idArticol)->value('arhivat')) {
            return $this->eroare(422, 'Piesa este arhivată. Restaureaz-o înainte să modifici stocul.');
        }

        if ($operatie !== 'receptie' && $motiv === '') {
            return $this->eroare(422, 'Completează motivul pentru scădere sau eliminare.');
        }

        if ($operatie !== 'receptie' && $idStoc === null) {
            return $this->eroare(422, 'Alege poziția din care scazi piesele.');
        }

        if ($idStoc === null && ($hala === '' || $rotomat === '' || $raft === '')) {
            return $this->eroare(422, 'Completează hala, rotomatul și raftul pentru poziția nouă.');
        }

        if ($idStoc !== null) {
            $apartine = DB::table('stoc_piesa')
                ->where('id_stoc', $idStoc)
                ->where('id_articol', $idArticol)
                ->exists();

            if (!$apartine) {
                return $this->eroare(422, 'Poziția aleasă nu aparține acestei piese.');
            }
        }

        try {
            DB::transaction(function () use ($request, $idArticol, $idStoc, $hala, $rotomat, $raft, $stare, $operatie, $cantitate, $motiv) {
                $idStocFolosit = $idStoc ?? $this->pozitieNoua($idArticol, $hala, $rotomat, $raft, $stare);

                $tip = match ($operatie) {
                    'receptie' => 'receptie',
                    'scadere' => 'corectie',
                    default => 'eliminare',
                };

                $variatie = $operatie === 'receptie' ? $cantitate : -$cantitate;

                $this->inregistreazaMiscare(
                    $idStocFolosit,
                    (int) $request->user()->id_utilizator,
                    $tip,
                    $variatie,
                    $motiv !== '' ? $motiv : 'Recepție stoc'
                );
            });
        } catch (RuntimeException $e) {
            return $this->eroare(422, $e->getMessage());
        }

        return response()->json(['succes' => true, 'mesaj' => 'Stocul a fost actualizat.']);
    }

    // ----- Istoric si raport -----
    // Istoricul vine din registrul "miscare_stoc". Piesele arhivate si cele eliminate
    // NU sunt excluse: nimic nu se sterge, iar legaturile cu interventia sunt LEFT JOIN.

    private function reguliFiltru(): array
    {
        return [
            'de_la' => ['nullable', 'date_format:Y-m-d'],
            'pana_la' => ['nullable', 'date_format:Y-m-d'],
            'tip' => ['nullable', Rule::in(self::TIPURI_MISCARE)],
            'cautare' => ['nullable', 'string', 'max:100'],
            'pagina' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }

    private function miscari(Request $request)
    {
        $q = DB::table('miscare_stoc as m')
            ->join('stoc_piesa as sp', 'sp.id_stoc', '=', 'm.id_stoc')
            ->join('articol as a', 'a.id_articol', '=', 'sp.id_articol')
            ->join('amplasare as am', 'am.id_amplasare', '=', 'sp.id_amplasare')
            ->join('utilizator as u', 'u.id_utilizator', '=', 'm.id_utilizator')
            ->leftJoin('interventie as i', 'i.id_interventie', '=', 'm.id_interventie')
            ->leftJoin('sesizare as s', 's.id_sesizare', '=', 'i.id_sesizare')
            ->leftJoin('echipament as e', 'e.id_echipament', '=', 's.id_echipament');

        if ($request->filled('de_la')) {
            $q->where('m.inregistrata_la', '>=', $request->input('de_la') . ' 00:00:00');
        }

        if ($request->filled('pana_la')) {
            $q->where('m.inregistrata_la', '<', Carbon::parse($request->input('pana_la'))->addDay()->format('Y-m-d'));
        }

        if ($request->filled('tip')) {
            $q->where('m.tip', $request->input('tip'));
        }

        if ($request->filled('cautare')) {
            $text = '%' . addcslashes(trim((string) $request->input('cautare')), '%_\\') . '%';

            $q->where(function ($w) use ($text) {
                $w->where('a.cod_articol', 'like', $text)->orWhere('a.denumire', 'like', $text);
            });
        }

        return $q;
    }

    private function coloaneIstoric(): array
    {
        return [
            'm.id_miscare', 'm.inregistrata_la', 'm.tip', 'm.variatie_cantitate', 'm.motiv', 'm.id_interventie',
            'a.cod_articol', 'a.denumire', 'a.producator', 'a.categorie', 'a.arhivat',
            'am.hala', 'am.rotomat', 'am.raft', 'sp.stare',
            'u.nume_complet as utilizator', 'e.denumire as echipament',
        ];
    }

    // Istoricul personal al utilizatorului autentificat: doar piesele scazute de el din stoc
    // (atat prin eliberari la interventii, cat si prin scaderi directe din Inventar).
    public function istoriculMeu(Request $request): JsonResponse
    {
        $eroare = $this->valideaza($request, [
            'cautare' => ['nullable', 'string', 'max:100'],
            'pagina' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        if ($eroare !== null) {
            return $eroare;
        }

        $pagina = max(1, (int) $request->input('pagina', 1));
        $idUtilizator = (int) $request->user()->id_utilizator;

        $baza = DB::table('miscare_stoc as m')
            ->join('stoc_piesa as sp', 'sp.id_stoc', '=', 'm.id_stoc')
            ->join('articol as a', 'a.id_articol', '=', 'sp.id_articol')
            ->join('amplasare as am', 'am.id_amplasare', '=', 'sp.id_amplasare')
            ->leftJoin('interventie as i', 'i.id_interventie', '=', 'm.id_interventie')
            ->leftJoin('sesizare as s', 's.id_sesizare', '=', 'i.id_sesizare')
            ->leftJoin('echipament as e', 'e.id_echipament', '=', 's.id_echipament')
            ->where('m.id_utilizator', $idUtilizator)
            ->where('m.variatie_cantitate', '<', 0);

        if ($request->filled('cautare')) {
            $text = '%' . addcslashes(trim((string) $request->input('cautare')), '%_\\') . '%';

            $baza->where(function ($w) use ($text) {
                $w->where('a.cod_articol', 'like', $text)
                    ->orWhere('a.denumire', 'like', $text)
                    ->orWhere('m.motiv', 'like', $text)
                    ->orWhere('e.cod', 'like', $text)
                    ->orWhere('e.denumire', 'like', $text);
            });
        }

        $total = (clone $baza)
            ->selectRaw('COUNT(*) AS nr, COALESCE(SUM(-m.variatie_cantitate), 0) AS bucati')
            ->first();

        $randuri = $baza
            ->select([
                'm.id_miscare', 'm.inregistrata_la', 'm.tip', 'm.variatie_cantitate', 'm.motiv', 'm.id_interventie',
                'a.cod_articol', 'a.denumire', 'a.arhivat',
                'am.hala', 'am.rotomat', 'am.raft', 'sp.stare',
                's.id_sesizare', 's.descriere_problema',
                'e.cod as echipament_cod', 'e.denumire as echipament',
            ])
            ->orderByDesc('m.inregistrata_la')
            ->orderByDesc('m.id_miscare')
            ->forPage($pagina, self::PE_PAGINA)
            ->get()
            ->map(fn ($r) => [
                'id' => (int) $r->id_miscare,
                'moment' => $r->inregistrata_la,
                'tip' => $r->tip,
                'cantitate' => -(int) $r->variatie_cantitate,
                'cod' => $r->cod_articol,
                'denumire' => $r->denumire,
                'arhivat' => (bool) $r->arhivat,
                'hala' => $r->hala,
                'rotomat' => $r->rotomat,
                'raft' => $r->raft,
                'stare' => $r->stare,
                'motiv' => $r->motiv,
                'interventie' => $r->id_interventie !== null ? (int) $r->id_interventie : null,
                'sesizare' => $r->id_sesizare !== null ? (int) $r->id_sesizare : null,
                'echipament_cod' => $r->echipament_cod,
                'echipament' => $r->echipament,
                'problema' => $r->descriere_problema,
            ])
            ->all();

        return response()
            ->json([
                'succes' => true,
                'pagina' => $pagina,
                'pe_pagina' => self::PE_PAGINA,
                'total' => (int) $total->nr,
                'bucati' => (int) $total->bucati,
                'randuri' => $randuri,
            ])
            ->header('Cache-Control', 'no-store');
    }

    // Fereastra "Istoric inventar": miscarile filtrate, paginate, cu totaluri.
    public function istoric(Request $request): JsonResponse
    {
        if ($this->esteMecanic($request)) {
            return $this->eroare(403, 'Nu ai dreptul să accesezi istoricul inventarului.');
        }

        $eroare = $this->valideaza($request, $this->reguliFiltru());

        if ($eroare !== null) {
            return $eroare;
        }

        $pagina = max(1, (int) $request->input('pagina', 1));
        $baza = $this->miscari($request);

        $total = (clone $baza)
            ->selectRaw("COUNT(*) AS nr,
                         COALESCE(SUM(CASE WHEN m.variatie_cantitate > 0 THEN m.variatie_cantitate END), 0) AS intrari,
                         COALESCE(SUM(CASE WHEN m.variatie_cantitate < 0 THEN -m.variatie_cantitate END), 0) AS iesiri")
            ->first();

        $randuri = $baza
            ->select($this->coloaneIstoric())
            ->orderByDesc('m.inregistrata_la')
            ->orderByDesc('m.id_miscare')
            ->forPage($pagina, self::PE_PAGINA)
            ->get()
            ->map(fn ($r) => [
                'id' => (int) $r->id_miscare,
                'moment' => $r->inregistrata_la,
                'tip' => $r->tip,
                'variatie' => (int) $r->variatie_cantitate,
                'motiv' => $r->motiv,
                'cod' => $r->cod_articol,
                'denumire' => $r->denumire,
                'producator' => $r->producator,
                'categorie' => $r->categorie,
                'arhivat' => (bool) $r->arhivat,
                'hala' => $r->hala,
                'rotomat' => $r->rotomat,
                'raft' => $r->raft,
                'stare' => $r->stare,
                'utilizator' => $r->utilizator,
                'interventie' => $r->id_interventie !== null ? (int) $r->id_interventie : null,
                'echipament' => $r->echipament,
            ])
            ->all();

        return response()
            ->json([
                'succes' => true,
                'pagina' => $pagina,
                'pe_pagina' => self::PE_PAGINA,
                'total' => (int) $total->nr,
                'intrari' => (int) $total->intrari,
                'iesiri' => (int) $total->iesiri,
                'randuri' => $randuri,
            ])
            ->header('Cache-Control', 'no-store');
    }

    // Descarca raportul CSV (Excel): miscarile cu filtrele curente + stocul curent al TUTUROR pieselor.
    public function raport(Request $request): Response
    {
        if ($this->esteMecanic($request)) {
            return $this->eroare(403, 'Nu ai dreptul să descarci raportul de inventar.');
        }

        $eroare = $this->valideaza($request, $this->reguliFiltru());

        if ($eroare !== null) {
            return $eroare;
        }

        $generatDe = $request->user()->date()['nume'] ?? '';
        $nume = 'raport_inventar_' . now()->format('Y-m-d_Hi') . '.csv';

        return response()->streamDownload(function () use ($request, $generatDe) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");

            fputcsv($f, ['Raport inventar M.E.S.H.'], ';');
            fputcsv($f, ['Generat la', now()->format('Y-m-d H:i:s')], ';');
            fputcsv($f, ['Generat de', $this->celula($generatDe)], ';');
            fputcsv($f, ['Filtre', 'de la: ' . ($request->input('de_la') ?: '—')
                . ' | până la: ' . ($request->input('pana_la') ?: '—')
                . ' | tip: ' . ($request->input('tip') ?: 'toate')
                . ' | căutare: ' . ($request->input('cautare') ?: '—')], ';');
            fputcsv($f, [], ';');

            fputcsv($f, ['ISTORIC MIȘCĂRI DE STOC (include piesele arhivate și eliminate)'], ';');
            fputcsv($f, ['ID', 'Data și ora', 'Tip', 'Variație', 'Cod piesă', 'Denumire', 'Producător', 'Categorie',
                'Piesă arhivată', 'Hală', 'Rotomat', 'Raft', 'Stare stoc', 'Motiv', 'Utilizator',
                'ID intervenție', 'Echipament'], ';');

            $cursor = $this->miscari($request)
                ->select($this->coloaneIstoric())
                ->orderByDesc('m.inregistrata_la')
                ->orderByDesc('m.id_miscare')
                ->cursor();

            foreach ($cursor as $r) {
                fputcsv($f, [
                    $r->id_miscare,
                    $r->inregistrata_la,
                    self::ETICHETE_TIP[$r->tip] ?? $r->tip,
                    $r->variatie_cantitate,
                    $this->celula($r->cod_articol),
                    $this->celula($r->denumire),
                    $this->celula($r->producator),
                    $this->celula($r->categorie),
                    $r->arhivat ? 'Da' : 'Nu',
                    $this->celula($r->hala),
                    $this->celula($r->rotomat),
                    $this->celula($r->raft),
                    str_replace('_', ' ', (string) $r->stare),
                    $this->celula($r->motiv),
                    $this->celula($r->utilizator),
                    $r->id_interventie,
                    $this->celula((string) $r->echipament),
                ], ';');
            }

            fputcsv($f, [], ';');
            fputcsv($f, ['STOC CURENT PE POZIȚII (toate piesele, inclusiv arhivate; fără filtre)'], ';');
            fputcsv($f, ['Cod piesă', 'Denumire', 'Producător', 'Categorie', 'Arhivată', 'Prag minim',
                'Hală', 'Rotomat', 'Raft', 'Stare stoc', 'Cantitate'], ';');

            $stoc = DB::table('articol as a')
                ->leftJoin('stoc_piesa as sp', 'sp.id_articol', '=', 'a.id_articol')
                ->leftJoin('amplasare as am', 'am.id_amplasare', '=', 'sp.id_amplasare')
                ->select('a.cod_articol', 'a.denumire', 'a.producator', 'a.categorie', 'a.arhivat', 'a.prag_minim',
                    'am.hala', 'am.rotomat', 'am.raft', 'sp.stare', 'sp.cantitate')
                ->orderBy('a.cod_articol')
                ->orderBy('am.hala')->orderBy('am.rotomat')->orderBy('am.raft')->orderBy('sp.stare')
                ->cursor();

            foreach ($stoc as $r) {
                fputcsv($f, [
                    $this->celula($r->cod_articol),
                    $this->celula($r->denumire),
                    $this->celula($r->producator),
                    $this->celula($r->categorie),
                    $r->arhivat ? 'Da' : 'Nu',
                    $r->prag_minim,
                    $this->celula((string) $r->hala),
                    $this->celula((string) $r->rotomat),
                    $this->celula((string) $r->raft),
                    str_replace('_', ' ', (string) $r->stare),
                    $r->cantitate,
                ], ';');
            }

            fclose($f);
        }, $nume, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    // Evita ca Excel sa interpreteze textul ca formula (=, +, -, @).
    private function celula(string $text): string
    {
        return $text !== '' && strpbrk($text[0], '=+-@') !== false ? "'" . $text : $text;
    }

    // ----- Ajutatoare -----

    // Starile de stoc permise, citite direct din coloana "stare" a tabelului.
    private function stariStoc(): array
    {
        $coloana = DB::selectOne("SHOW COLUMNS FROM stoc_piesa LIKE 'stare'");

        if ($coloana === null || !preg_match_all("/'([^']+)'/", (string) $coloana->Type, $gasite)) {
            return ['utilizabila', 'defecta'];
        }

        return $gasite[1];
    }

    // Gaseste (sau creeaza) randul de stoc al piesei pe hala, rotomat, raft si stare.
    private function pozitieNoua(int $idArticol, string $hala, string $rotomat, string $raft, string $stare): int
    {
        DB::table('amplasare')->insertOrIgnore([
            'hala' => $hala,
            'rotomat' => $rotomat,
            'raft' => $raft,
        ]);

        $idAmplasare = (int) DB::table('amplasare')
            ->where('hala', $hala)
            ->where('rotomat', $rotomat)
            ->where('raft', $raft)
            ->value('id_amplasare');

        DB::table('stoc_piesa')->insertOrIgnore([
            'id_articol' => $idArticol,
            'id_amplasare' => $idAmplasare,
            'stare' => $stare,
            'cantitate' => 0,
        ]);

        return (int) DB::table('stoc_piesa')
            ->where('id_articol', $idArticol)
            ->where('id_amplasare', $idAmplasare)
            ->where('stare', $stare)
            ->value('id_stoc');
    }

    // Actualizeaza cantitatea si scrie miscarea in aceeasi tranzactie.
    // Scaderea reuseste doar daca raman suficiente piese (nu se scade sub zero).
    private function inregistreazaMiscare(int $idStoc, int $idUtilizator, string $tip, int $variatie, string $motiv): void
    {
        if ($variatie > 0) {
            DB::table('stoc_piesa')->where('id_stoc', $idStoc)->increment('cantitate', $variatie);
        } else {
            $scazut = -$variatie;

            $afectate = DB::table('stoc_piesa')
                ->where('id_stoc', $idStoc)
                ->where('cantitate', '>=', $scazut)
                ->decrement('cantitate', $scazut);

            if ($afectate === 0) {
                $disponibil = (int) DB::table('stoc_piesa')->where('id_stoc', $idStoc)->value('cantitate');

                throw new RuntimeException("Stoc insuficient în această poziție. Disponibil: {$disponibil} buc.");
            }
        }

        DB::table('miscare_stoc')->insert([
            'id_stoc' => $idStoc,
            'id_utilizator' => $idUtilizator,
            'id_interventie' => null,
            'tip' => $tip,
            'variatie_cantitate' => $variatie,
            'motiv' => $motiv,
        ]);
    }

    private function valideaza(Request $request, array $reguli): ?JsonResponse
    {
        $validator = Validator::make($request->all(), $reguli, self::MESAJE, self::NUME_CAMPURI);

        if ($validator->fails()) {
            return $this->eroare(422, $validator->errors()->first());
        }

        return null;
    }

    private function esteMecanic(Request $request): bool
    {
        return ($request->user()?->date()['rol'] ?? '') === 'mecanic';
    }

    private function eroare(int $cod, string $mesaj): JsonResponse
    {
        return response()->json(['succes' => false, 'mesaj' => $mesaj], $cod);
    }
}
