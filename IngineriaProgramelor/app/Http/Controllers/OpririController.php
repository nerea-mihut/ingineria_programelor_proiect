<?php

namespace App\Http\Controllers;

use App\Models\Echipament;
use App\Models\Oprire;
use App\Models\Sesizare;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class OpririController extends Controller
{
    /**
     * Afișează formularul de oprire, opririle active și istoricul complet (C-25, C-26, C-27).
     */
    public function index(Request $request): View
    {
        $echipamente = Echipament::orderBy('hala')
            ->orderBy('denumire')
            ->get();

        $sesizariDeschise = Sesizare::orderByDesc('id_sesizare')
            ->limit(50)
            ->get();

        // 1. Opriri active (reluata_la IS NULL) — finalizarea reparației NU le închide automat (C-27)
        $opririActive = Oprire::with('sesizare.echipament')
            ->whereNull('reluata_la')
            ->orderBy('oprita_la')
            ->get()
            ->map(fn (Oprire $oprire) => $this->ataseazaDetaliiMentenanta($oprire));

        // 2. Istoric opriri și reluări, filtrabil după echipament (C-27)
        $queryIstoric = Oprire::with('sesizare.echipament')
            ->orderByDesc('oprita_la');

        if ($request->filled('echipament')) {
            $idEchipament = (int) $request->input('echipament');
            $queryIstoric->whereHas('sesizare', function ($q) use ($idEchipament) {
                $q->where('id_echipament', $idEchipament);
            });
        }

        $istoricOpriri = $queryIstoric
            ->limit(100)
            ->get()
            ->map(fn (Oprire $oprire) => $this->ataseazaDetaliiMentenanta($oprire));

        return view('operator.opriri', [
            'echipamente'      => $echipamente,
            'sesizariDeschise' => $sesizariDeschise,
            'opririActive'     => $opririActive,
            'istoricOpriri'    => $istoricOpriri,
        ]);
    }

    /**
     * Înregistrează momentul efectiv al opririi echipamentului (C-25).
     */
    public function store(Request $request): RedirectResponse
    {
        $date = $request->validate([
            'id_echipament'      => ['required', 'integer', 'exists:echipament,id_echipament'],
            'oprita_la'          => ['required', 'date'],
            'id_sesizare'        => ['nullable', 'integer', 'exists:sesizare,id_sesizare'],
            'descriere'          => ['required_without:id_sesizare', 'nullable', 'string', 'max:255'],
            'executa_comanda'    => ['nullable', 'boolean'],
            'necesita_reparatie' => ['nullable', 'boolean'],
        ], [
            'descriere.required_without' => 'Introdu motivul opririi sau selectează o sesizare existentă.',
        ]);

        $dejaOprit = Oprire::whereNull('reluata_la')
            ->whereHas('sesizare', fn ($q) => $q->where('id_echipament', $date['id_echipament']))
            ->exists();

        if ($dejaOprit) {
            return back()
                ->withInput()
                ->withErrors(['id_echipament' => 'Echipamentul selectat are deja o oprire activă înregistrată.']);
        }

        $idOperator = auth()->id() ?? auth()->user()?->id_utilizator;

        DB::transaction(function () use ($request, $date, $idOperator) {
            $idSesizare = $date['id_sesizare'] ?? null;

            if (!$idSesizare) {
                $coloanaOperator = Schema::hasColumn('sesizare', 'id_operator') ? 'id_operator' : 'id_utilizator';
                $coloanaData = Schema::hasColumn('sesizare', 'raportata_la') ? 'raportata_la' : 'data_raportarii';

                $dateSesizare = [
                    'id_echipament'  => $date['id_echipament'],
                    $coloanaOperator => $idOperator,
                    'descriere'      => $date['descriere'],
                ];

                if (Schema::hasColumn('sesizare', $coloanaData)) {
                    $dateSesizare[$coloanaData] = $date['oprita_la'];
                }

                $sesizare = Sesizare::create($dateSesizare);
                $idSesizare = $sesizare->id_sesizare;
            }

            Oprire::create([
                'id_sesizare'        => $idSesizare,
                'oprita_la'          => $date['oprita_la'],
                'reluata_la'         => null,
                'executa_comanda'    => $request->boolean('executa_comanda'),
                'necesita_reparatie' => $request->boolean('necesita_reparatie'),
            ]);
        });

        return redirect()
            ->route('opriri-reluari')
            ->with('succes', 'Oprirea efectivă a echipamentului a fost înregistrată.');
    }

    /**
     * Confirmă momentul efectiv al reluării producției și calculează durata totală (C-25, C-26).
     */
    public function relua(Request $request, Oprire $oprire): RedirectResponse
    {
        if ($oprire->reluata_la !== null) {
            return back()->withErrors(['reluata_la' => 'Această oprire are deja reluarea confirmată.']);
        }

        $limitaMinima = $oprire->oprita_la->format('Y-m-d H:i:s');

        $date = $request->validate([
            'reluata_la' => ['required', 'date', 'after_or_equal:' . $limitaMinima],
        ], [
            'reluata_la.after_or_equal' => 'Data și ora reluării nu pot fi anterioare momentului opririi (' . $oprire->oprita_la->format('d.m.Y H:i') . ').',
        ]);

        $oprire->update([
            'reluata_la' => $date['reluata_la'],
        ]);

        return redirect()
            ->route('opriri-reluari')
            ->with('succes', 'Reluarea producției a fost confirmată. Durată totală staționare: ' . $oprire->durataFormatata() . '.');
    }

    /**
     * Atașează cele 5 momente din istoricul opririi și stadiul intervenției (C-26, C-27).
     */
    private function ataseazaDetaliiMentenanta(Oprire $oprire): Oprire
    {
        $sesizare = $oprire->sesizare;

        $raportataRaw = $sesizare?->raportata_la
            ?? $sesizare?->data_raportarii
            ?? $sesizare?->created_at
            ?? null;
        $oprire->raportata_la_fmt = $raportataRaw ? Carbon::parse($raportataRaw)->format('d.m.Y H:i') : '—';

        $interventie = null;
        if ($sesizare && Schema::hasTable('interventie')) {
            $interventie = DB::table('interventie')
                ->where('id_sesizare', $sesizare->id_sesizare)
                ->orderByDesc('id_interventie')
                ->first();
        }

        $preluataRaw = $interventie?->preluata_la ?? $interventie?->inceputa_la ?? null;
        $finalizataRaw = $interventie?->finalizata_la ?? $interventie?->incheiata_la ?? null;

        $oprire->preluata_la_fmt = $preluataRaw ? Carbon::parse($preluataRaw)->format('d.m.Y H:i') : '—';
        $oprire->finalizata_la_fmt = $finalizataRaw ? Carbon::parse($finalizataRaw)->format('d.m.Y H:i') : '—';

        $stadiu = strtolower((string) ($interventie?->stadiu ?? $interventie?->stare ?? ''));

        if ($finalizataRaw || str_contains($stadiu, 'finaliz')) {
            $oprire->stadiu_text = 'Reparație finalizată — așteaptă reluare';
            $oprire->clasa_stadiu = 'ok';
        } elseif (str_contains($stadiu, 'astept')) {
            $oprire->stadiu_text = 'Intervenție în așteptare';
            $oprire->clasa_stadiu = 'scazut';
        } elseif ($preluataRaw || str_contains($stadiu, 'lucru')) {
            $oprire->stadiu_text = 'Intervenție în lucru';
            $oprire->clasa_stadiu = 'scazut';
        } elseif ($oprire->necesita_reparatie) {
            $oprire->stadiu_text = 'Sesizare nepreluată';
            $oprire->clasa_stadiu = 'rosu';
        } else {
            $oprire->stadiu_text = 'Oprit fără reparație';
            $oprire->clasa_stadiu = 'arhivat';
        }

        return $oprire;
    }
}