<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

// CONTROLLER: gestionarea sesizarilor si interventiilor de mentenanta
class InterventiiController extends Controller
{
    private const STARI_PERMISE = ['in_lucru', 'in_asteptare', 'finalizata'];

    private const MESAJE = [
        'required' => 'Completează câmpul „:attribute”.',
        'string' => 'Valoarea din „:attribute” nu este validă.',
        'max' => 'Valoarea din „:attribute” depășește limita permisă.',
        'integer' => 'Câmpul „:attribute” trebuie să fie un număr întreg.',
        'exists' => 'Elementul ales nu există.',
        'in' => 'Starea selectată nu este validă.',
    ];

    private const NUME_CAMPURI = [
        'id_sesizare' => 'sesizare',
        'id_interventie' => 'intervenție',
        'stare' => 'stare intervenție',
        'constatari' => 'constatări tehnice',
        'lucrari_efectuate' => 'lucrări efectuate',
        'motiv_asteptare' => 'motiv așteptare',
    ];

    public function afiseaza(Request $request): View
    {
        return view('interventii.interventii', ['utilizator' => $request->user()->date()]);
    }

    // Lista sesizarilor si a interventiilor asociate, ordonate dupa prioritate (P1 primele, de la cea mai veche la cea mai noua).
    public function date(Request $request): JsonResponse
    {
        $coloaneUtilizator = Schema::getColumnListing('utilizator');
        $areNume = in_array('nume', $coloaneUtilizator, true);
        $arePrenume = in_array('prenume', $coloaneUtilizator, true);

        if ($areNume && $arePrenume) {
            $exprOp = "COALESCE(NULLIF(TRIM(CONCAT_WS(' ', op.prenume, op.nume)), ''), op.email)";
            $exprMec = "COALESCE(NULLIF(TRIM(CONCAT_WS(' ', mec.prenume, mec.nume)), ''), mec.email)";
            $exprIst = "COALESCE(NULLIF(TRIM(CONCAT_WS(' ', u.prenume, u.nume)), ''), u.email)";
        } elseif ($areNume) {
            $exprOp = "COALESCE(NULLIF(TRIM(op.nume), ''), op.email)";
            $exprMec = "COALESCE(NULLIF(TRIM(mec.nume), ''), mec.email)";
            $exprIst = "COALESCE(NULLIF(TRIM(u.nume), ''), u.email)";
        } else {
            $exprOp = "op.email";
            $exprMec = "mec.email";
            $exprIst = "u.email";
        }

        $areCodEchipament = Schema::hasColumn('echipament', 'cod');
        $exprCod = $areCodEchipament ? "e.cod" : "NULL";

        $randuri = DB::select("
            SELECT s.id_sesizare,
                   s.id_operator,
                   s.id_echipament,
                   s.descriere_problema,
                   s.status AS status_sesizare,
                   s.raportata_la,
                   e.denumire AS echipament_denumire,
                   e.hala AS echipament_hala,
                   e.prioritate AS echipament_prioritate,
                   {$exprCod} AS echipament_cod,
                   {$exprOp} AS operator_nume,
                   i.id_interventie,
                   i.id_utilizator AS id_mecanic,
                   i.stare AS stare_interventie,
                   i.constatari,
                   i.lucrari_efectuate,
                   i.motiv_asteptare,
                   i.preluata_la,
                   i.finalizata_la,
                   {$exprMec} AS mecanic_nume
            FROM sesizare s
            JOIN echipament e ON e.id_echipament = s.id_echipament
            LEFT JOIN utilizator op ON op.id_utilizator = s.id_operator
            LEFT JOIN interventie i ON i.id_sesizare = s.id_sesizare
            LEFT JOIN utilizator mec ON mec.id_utilizator = i.id_utilizator
            ORDER BY
                CASE WHEN COALESCE(i.stare, 'nepreluata') = 'finalizata' THEN 1 ELSE 0 END ASC,
                e.prioritate ASC,
                s.raportata_la ASC
        ");

        $istoricBrut = DB::select("
            SELECT ist.id_istoric,
                   ist.id_interventie,
                   ist.actiune,
                   ist.detalii,
                   ist.inregistrat_la,
                   {$exprIst} AS autor
            FROM istoric_interventie ist
            LEFT JOIN utilizator u ON u.id_utilizator = ist.id_utilizator
            ORDER BY ist.inregistrat_la DESC, ist.id_istoric DESC
        ");

        $istoric = [];
        foreach ($istoricBrut as $item) {
            $istoric[(int) $item->id_interventie][] = [
                'id' => (int) $item->id_istoric,
                'actiune' => $item->actiune,
                'detalii' => $item->detalii,
                'inregistrat_la' => $item->inregistrat_la,
                'autor' => $item->autor ?? 'Utilizator',
            ];
        }

        $idCurent = (int) $request->user()->id_utilizator;

        $sesizari = array_map(function ($r) use ($istoric, $idCurent) {
            $idInterventie = $r->id_interventie !== null ? (int) $r->id_interventie : null;

            return [
                'id_sesizare' => (int) $r->id_sesizare,
                'id_echipament' => (int) $r->id_echipament,
                'echipament_cod' => $r->echipament_cod,
                'echipament_denumire' => $r->echipament_denumire,
                'echipament_hala' => $r->echipament_hala,
                'prioritate' => (int) ($r->echipament_prioritate ?? 3),
                'descriere_problema' => $r->descriere_problema,
                'status_sesizare' => $r->status_sesizare,
                'raportata_la' => $r->raportata_la,
                'operator_nume' => $r->operator_nume ?? 'Operator',
                'id_interventie' => $idInterventie,
                'id_mecanic' => $r->id_mecanic !== null ? (int) $r->id_mecanic : null,
                'mecanic_nume' => $r->mecanic_nume,
                'este_a_mea' => $r->id_mecanic !== null && (int) $r->id_mecanic === $idCurent,
                'stare_interventie' => $r->stare_interventie ?? 'nepreluata',
                'constatari' => $r->constatari ?? '',
                'lucrari_efectuate' => $r->lucrari_efectuate ?? '',
                'motiv_asteptare' => $r->motiv_asteptare ?? '',
                'preluata_la' => $r->preluata_la,
                'finalizata_la' => $r->finalizata_la,
                'istoric' => $idInterventie !== null ? ($istoric[$idInterventie] ?? []) : [],
            ];
        }, $randuri);

        return response()
            ->json([
                'succes' => true,
                'sesizari' => $sesizari,
            ])
            ->header('Cache-Control', 'no-store');
    }

    // Preluarea unei sesizari nepreluate de catre mecanicul autentificat (RF-021).
    public function preia(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'id_sesizare' => ['required', 'integer', Rule::exists('sesizare', 'id_sesizare')],
        ], self::MESAJE, self::NUME_CAMPURI);

        if ($validator->fails()) {
            return $this->raspundeEroare(422, $validator->errors()->first());
        }

        $idSesizare = (int) $request->input('id_sesizare');
        $idUtilizator = (int) $request->user()->id_utilizator;

        try {
            DB::transaction(function () use ($idSesizare, $idUtilizator) {
                $existaInterventie = DB::table('interventie')
                    ->where('id_sesizare', $idSesizare)
                    ->lockForUpdate()
                    ->first();

                if ($existaInterventie !== null) {
                    throw new RuntimeException('Această sesizare a fost deja preluată.');
                }

                $acum = now('Europe/Bucharest')->format('Y-m-d H:i:s');

                $idInterventie = DB::table('interventie')->insertGetId([
                    'id_sesizare' => $idSesizare,
                    'id_utilizator' => $idUtilizator,
                    'stare' => 'in_lucru',
                    'constatari' => null,
                    'lucrari_efectuate' => null,
                    'motiv_asteptare' => null,
                    'preluata_la' => $acum,
                    'finalizata_la' => null,
                ]);

                DB::table('sesizare')
                    ->where('id_sesizare', $idSesizare)
                    ->update(['status' => 'preluata']);

                DB::table('istoric_interventie')->insert([
                    'id_interventie' => $idInterventie,
                    'id_utilizator' => $idUtilizator,
                    'actiune' => 'preluata',
                    'detalii' => 'Intervenția a fost preluată (stare: În lucru).',
                    'inregistrat_la' => $acum,
                ]);
            });
        } catch (RuntimeException $e) {
            return $this->raspundeEroare(422, $e->getMessage());
        }

        return response()->json([
            'succes' => true,
            'mesaj' => 'Sesizarea a fost preluată și trecută în lucru.',
        ]);
    }

    // Actualizarea constatarilor tehnice, a lucrarilor si a starii interventiei:
    // in_lucru | in_asteptare (cu motiv) | finalizata / done (RF-022, RF-023, RF-027).
    public function actualizeaza(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'id_interventie' => ['required', 'integer', Rule::exists('interventie', 'id_interventie')],
            'stare' => ['required', 'string', Rule::in(self::STARI_PERMISE)],
            'constatari' => ['nullable', 'string', 'max:5000'],
            'lucrari_efectuate' => ['nullable', 'string', 'max:5000'],
            'motiv_asteptare' => ['nullable', 'string', 'max:2000'],
        ], self::MESAJE, self::NUME_CAMPURI);

        if ($validator->fails()) {
            return $this->raspundeEroare(422, $validator->errors()->first());
        }

        $idInterventie = (int) $request->input('id_interventie');
        $stareNoua = (string) $request->input('stare');
        $constatari = trim((string) ($request->input('constatari') ?? ''));
        $lucrari = trim((string) ($request->input('lucrari_efectuate') ?? ''));
        $motivAsteptare = trim((string) ($request->input('motiv_asteptare') ?? ''));
        $idUtilizator = (int) $request->user()->id_utilizator;

        if ($stareNoua === 'in_asteptare' && $motivAsteptare === '') {
            return $this->raspundeEroare(422, 'Completează motivul trecerii în așteptare (ex. lipsă piese).');
        }

        if ($stareNoua === 'finalizata' && $constatari === '') {
            return $this->raspundeEroare(422, 'Completează constatările tehnice înainte de a marca intervenția ca finalizată (Done).');
        }

        try {
            DB::transaction(function () use (
                $idInterventie,
                $stareNoua,
                $constatari,
                $lucrari,
                $motivAsteptare,
                $idUtilizator
            ) {
                $interventie = DB::table('interventie')
                    ->where('id_interventie', $idInterventie)
                    ->lockForUpdate()
                    ->first();

                if ($interventie === null) {
                    throw new RuntimeException('Intervenția nu a fost găsită.');
                }

                $acum = now('Europe/Bucharest')->format('Y-m-d H:i:s');
                $stareVeche = (string) $interventie->stare;

                $dateActualizare = [
                    'stare' => $stareNoua,
                    'constatari' => $constatari !== '' ? $constatari : null,
                    'lucrari_efectuate' => $lucrari !== '' ? $lucrari : null,
                    'motiv_asteptare' => $stareNoua === 'in_asteptare' ? $motivAsteptare : null,
                ];

                if ($stareNoua === 'finalizata') {
                    $dateActualizare['finalizata_la'] = $interventie->finalizata_la ?? $acum;
                } else {
                    $dateActualizare['finalizata_la'] = null;
                }

                DB::table('interventie')
                    ->where('id_interventie', $idInterventie)
                    ->update($dateActualizare);

                $statusSesizare = $stareNoua === 'finalizata' ? 'finalizata' : 'preluata';
                DB::table('sesizare')
                    ->where('id_sesizare', $interventie->id_sesizare)
                    ->update(['status' => $statusSesizare]);

                $actiune = match ($stareNoua) {
                    'in_asteptare' => 'in_asteptare',
                    'finalizata' => 'finalizata',
                    default => $stareVeche === 'in_asteptare' ? 'reluata' : 'actualizata',
                };

                $partiDetalii = [];
                if ($stareVeche !== $stareNoua) {
                    $etichete = [
                        'in_lucru' => 'În lucru',
                        'in_asteptare' => 'În așteptare',
                        'finalizata' => 'Finalizată (Done)',
                    ];
                    $partiDetalii[] = 'Stare: ' . ($etichete[$stareNoua] ?? $stareNoua);
                }
                if ($stareNoua === 'in_asteptare') {
                    $partiDetalii[] = 'Motiv așteptare: ' . $motivAsteptare;
                }
                if ($constatari !== '') {
                    $partiDetalii[] = 'Constatări: ' . $constatari;
                }
                if ($lucrari !== '') {
                    $partiDetalii[] = 'Lucrări: ' . $lucrari;
                }

                DB::table('istoric_interventie')->insert([
                    'id_interventie' => $idInterventie,
                    'id_utilizator' => $idUtilizator,
                    'actiune' => $actiune,
                    'detalii' => count($partiDetalii) > 0
                        ? implode(' | ', $partiDetalii)
                        : 'Fișa intervenției a fost actualizată.',
                    'inregistrat_la' => $acum,
                ]);
            });
        } catch (RuntimeException $e) {
            return $this->raspundeEroare(422, $e->getMessage());
        }

        $mesaj = match ($stareNoua) {
            'in_asteptare' => 'Intervenția a fost trecută în așteptare.',
            'finalizata' => 'Intervenția a fost marcată ca finalizată (Done).',
            default => 'Constatările și lucrările au fost salvate.',
        };

        return response()->json([
            'succes' => true,
            'mesaj' => $mesaj,
        ]);
    }
}