<?php

namespace App\Http\Controllers;

use App\Models\Echipament;
use App\Models\Sesizare;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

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
}