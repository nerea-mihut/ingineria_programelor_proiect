<?php

namespace App\Http\Controllers\AdminGeneral;

use App\Http\Controllers\Controller;
use App\Services\AdminGeneral\TablouBordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

// CONTROLLER: pagina principală a modulului izolat „Centru de Comandă, Raportare & Audit”
// dedicat rolului administrator_general (RF-002, RF-019, RF-026, RF-027, RF-032).
class CentruAdminController extends Controller
{
    public function __construct(
        private readonly TablouBordService $tablouBordService
    ) {}

    public function afiseaza(Request $request): View
    {
        return view('admin_general.centru', [
            'utilizator' => $request->user()->date(),
        ]);
    }

    public function dateTablou(Request $request): JsonResponse
    {
        $zile = (int) $request->query('zile', 14);
        if (!in_array($zile, [14, 30], true)) {
            $zile = 14;
        }

        try {
            $date = $this->tablouBordService->colecteaza($zile);

            return response()
                ->json(array_merge(['succes' => true], $date))
                ->header('Cache-Control', 'no-store');
        } catch (Throwable $e) {
            report($e);

            return $this->raspundeEroare(
                500,
                config('app.debug')
                    ? 'Eroare la încărcarea tabloului de bord: ' . $e->getMessage()
                    : 'Datele tabloului de bord nu au putut fi încărcate.'
            );
        }
    }
}
