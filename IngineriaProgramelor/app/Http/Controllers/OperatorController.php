<?php

namespace App\Http\Controllers;

use App\Models\Echipament;
use App\Models\Sesizare;
use Illuminate\Http\Request;

class OperatorController extends Controller
{
    /**
     * Afișează formularul operatorului cu echipamentele din baza de date.
     */
    public function afiseaza()
    {
        $echipamente = Echipament::orderBy('hala')
            ->orderBy('denumire') // înlocuiește cu 'nume' sau 'cod' dacă coloana are alt nume
            ->get();

        return view('operator', [
            'echipamente' => $echipamente,
        ]);
    }

    /**
     * Validează și salvează raportarea în tabela sesizare.
     */
    public function raporteaza(Request $request)
    {
        // Verifică dacă cheia primară în tabela echipament este 'id_echipament' sau 'id'
        $cheieEchipament = (new Echipament())->getKeyName();

        $dateValidate = $request->validate([
            'hala'               => ['required', 'string', 'max:100'],
            'echipament_id'      => ['required', 'integer', "exists:echipament,{$cheieEchipament}"],
            'statia'             => ['required', 'integer', 'between:1,20'],
            'data_ora_raportare' => ['required', 'date'],
            'problema'           => ['nullable', 'string', 'max:1000'],
        ], [
            'hala.required'          => 'Selectează hala.',
            'echipament_id.required' => 'Selectează echipamentul.',
            'echipament_id.exists'   => 'Echipamentul selectat nu este valid.',
            'statia.required'        => 'Selectează stația (1–20).',
            'statia.between'         => 'Stația trebuie să fie între 1 și 20.',
        ]);

        $textProblema = trim((string) ($dateValidate['problema'] ?? ''));

        // Construim descrierea astfel încât să includă stația și să nu fie niciodată NULL
        $descriere = 'Stația ' . $dateValidate['statia']
            . ($textProblema !== '' ? ' — ' . $textProblema : ' (fără detalii suplimentare)');

        $sesizare = Sesizare::create([
            'id_echipament'      => $dateValidate['echipament_id'],
            'id_operator'        => auth()->id(),
            'descriere_problema' => $descriere,
            'raportata_la'       => $dateValidate['data_ora_raportare'],
        ]);

        return redirect()
            ->route('raportare-defectiune')
            ->with('succes', 'Sesizarea #' . $sesizare->id_sesizare . ' a fost înregistrată!');
    }
}