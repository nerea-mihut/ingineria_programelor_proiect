<?php

namespace App\Http\Controllers;

use App\Models\Echipament;
use App\Models\Interventie;
use App\Models\Sesizare;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OperatorController extends Controller
{
    /**
     * Afișează formularul operatorului cu echipamentele din baza de date.
     */
    public function afiseaza()
    {
        $echipamente = Echipament::orderBy('hala')
            ->orderBy('denumire')
            ->get();

        return view('operator.operator', [
            'echipamente' => $echipamente,
        ]);
    }

    /**
     * Validează și salvează raportarea în tabela sesizare.
     */
    public function raporteaza(Request $request)
    {
        $dateValidate = $request->validate([
            'hala'               => ['required', 'string', 'max:100'],
            'id_echipament'      => ['required', 'integer', 'exists:echipament,id_echipament'],
            'statia'             => ['required', 'integer', 'between:1,20'],
            'data_ora_raportare' => ['required', 'date'],
            'problema'           => ['nullable', 'string', 'max:1000'],
        ], [
            'hala.required'               => 'Selectează hala.',
            'id_echipament.required'      => 'Selectează echipamentul.',
            'id_echipament.exists'        => 'Echipamentul selectat nu există în baza de date.',
            'statia.required'             => 'Selectează stația (1–20).',
            'statia.between'              => 'Stația trebuie să fie între 1 și 20.',
            'data_ora_raportare.required' => 'Completează data și ora raportării.',
        ]);

        $textProblema = trim((string) ($dateValidate['problema'] ?? ''));

        // Coloana descriere_problema nu permite NULL în tabela sesizare
        $descriere = 'Stația ' . $dateValidate['statia']
            . ($textProblema !== '' ? ' — ' . $textProblema : ' (fără detalii suplimentare)');

        $idOperator = auth()->id() ?? auth()->user()?->id_utilizator;

        $sesizare = Sesizare::create([
            'id_echipament'      => $dateValidate['id_echipament'],
            'id_operator'        => $idOperator,
            'descriere_problema' => $descriere,
            'raportata_la'       => Carbon::parse($dateValidate['data_ora_raportare'])->format('Y-m-d H:i:s'),
        ]);

        return redirect()
            ->route('raportare-defectiune')
            ->with('succes', 'Sesizarea #' . $sesizare->id_sesizare . ' a fost înregistrată!');
    }

    /**
     * Afișează sesizările active ale operatorului care pot fi reluate.
     */
    public function reluareActivitate(Request $request)
    {
        $idOperator = auth()->id() ?? auth()->user()?->id_utilizator;

        try {
            $sesizari = Sesizare::with('echipament')
                ->where('id_operator', $idOperator)
                ->whereNull('reluata_la')
                ->orderBy('raportata_la', 'asc')
                ->get();
        } catch (\TypeError) {
            // Modelul Sesizare declară relația fără importul BelongsTo; atașăm echipamentele separat.
            $sesizari = Sesizare::where('id_operator', $idOperator)
                ->whereNull('reluata_la')
                ->orderBy('raportata_la', 'asc')
                ->get();

            $echipamente = Echipament::whereIn('id_echipament', $sesizari->pluck('id_echipament')->unique())
                ->get()
                ->keyBy('id_echipament');

            foreach ($sesizari as $sesizare) {
                $sesizare->setRelation('echipament', $echipamente->get($sesizare->id_echipament));
            }
        }

        foreach ($sesizari as $sesizare) {
            $stare = Interventie::getStareBySesizare($sesizare->id_sesizare);

            $sesizare->stare_interventie = $stare;
            $sesizare->poate_fi_reluata = $stare === Interventie::STARE_FINALIZATA;

            $ultimaInterventie = DB::table('interventie')
                ->where('id_sesizare', $sesizare->id_sesizare)
                ->orderByDesc('id_interventie')
                ->first();

            $sesizare->constatari = $ultimaInterventie->constatari ?? null;
            $sesizare->lucrari = $ultimaInterventie->lucrari ?? null;
            $sesizare->finalizata_la = $ultimaInterventie->finalizata_la ?? null;
        }

        return view('operator.reluari', compact('sesizari'));
    }

    /**
     * Confirmă reluarea activității pentru o sesizare finalizată.
     */
    public function reiaActivitate(Request $request, int $idSesizare)
    {
        $validator = Validator::make($request->all(), [
            'reluata_la' => ['required', 'date'],
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput()
                ->with('open_sesizare_id', $idSesizare);
        }

        $validated = $validator->validated();
        $idOperator = auth()->id() ?? auth()->user()?->id_utilizator;

        return DB::transaction(function () use ($idSesizare, $idOperator, $validated) {
            $sesizare = Sesizare::where('id_sesizare', $idSesizare)
                ->where('id_operator', $idOperator)
                ->lockForUpdate()
                ->firstOrFail();

            if ($sesizare->reluata_la !== null) {
                return redirect()
                    ->back()
                    ->with('error', 'Această sesizare a fost deja reluată.');
            }

            if (Interventie::getStareBySesizare($sesizare->id_sesizare) !== Interventie::STARE_FINALIZATA) {
                return redirect()
                    ->back()
                    ->with('error', 'Activitatea nu poate fi reluată până când intervenția nu este finalizată.');
            }

            $dataReluare = Carbon::parse($validated['reluata_la']);

            $ultimaInterventie = DB::table('interventie')
                ->where('id_sesizare', $idSesizare)
                ->orderByDesc('id_interventie')
                ->first();

            if (
                $ultimaInterventie !== null
                && $ultimaInterventie->finalizata_la !== null
                && $dataReluare->lt(Carbon::parse($ultimaInterventie->finalizata_la))
            ) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('open_sesizare_id', $idSesizare)
                    ->with('error', 'Data și ora reluării nu pot fi anterioare finalizării intervenției.');
            }

            // reluata_la nu face parte din $fillable pe modelul Sesizare.
            $sesizare->forceFill([
                'reluata_la' => $dataReluare->format('Y-m-d H:i:s'),
            ])->save();

            return redirect()
                ->route('operator.reluare.index')
                ->with('success', 'Activitatea a fost reluată cu succes.');
        });
    }
}