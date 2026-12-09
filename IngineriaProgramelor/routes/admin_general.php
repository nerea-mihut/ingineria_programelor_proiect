<?php

use App\Http\Controllers\AdminGeneral\CentruAdminController;
use Illuminate\Support\Facades\Route;

// Rutele modulului izolat „Centru de Comandă, Raportare & Audit” (administrator_general).
// Încărcat automat din AppServiceProvider sub grupul middleware 'web', fără a modifica routes/web.php.
Route::middleware(['autentificat', 'rol:administrator_general'])
    ->prefix('centru-admin')
    ->group(function () {
        // Etapa 1: Layout principal (6 tab-uri) + Tab 1 (Tablou de Bord Executiv & Supraveghere Live)
        Route::get('/', [CentruAdminController::class, 'afiseaza'])->name('centru-admin');
        Route::get('/tablou-date', [CentruAdminController::class, 'dateTablou'])->name('centru-admin.tablou-date');
    });
