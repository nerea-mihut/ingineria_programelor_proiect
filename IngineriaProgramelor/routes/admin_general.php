<?php

use App\Http\Controllers\AdminGeneral\CentruAdminController;
use App\Http\Controllers\AdminGeneral\RapoarteInventarController;
use Illuminate\Support\Facades\Route;

// Rutele modulului izolat „Centru de Comandă, Raportare & Audit” (administrator_general).
// Încărcat automat din AppServiceProvider sub grupul middleware 'web', fără a modifica routes/web.php.
Route::middleware(['autentificat', 'rol:administrator_general'])
    ->prefix('centru-admin')
    ->group(function () {
        // Etapa 1: Layout principal (6 tab-uri) + Tab 1 (Tablou de Bord Executiv & Supraveghere Live)
        Route::get('/', [CentruAdminController::class, 'afiseaza'])->name('centru-admin');
        Route::get('/tablou-date', [CentruAdminController::class, 'dateTablou'])->name('centru-admin.tablou-date');

        // Etapa 2: Tab 2 (Rapoarte Avansate Inventar C-32 & C-11) + Tab 3 (Alerte Stoc & Praguri Minime C-08)
        Route::get('/inventar-date', [RapoarteInventarController::class, 'dateInventar'])->name('centru-admin.inventar-date');
        Route::get('/inventar-export', [RapoarteInventarController::class, 'exportInventarCsv'])->name('centru-admin.inventar-export');
        Route::get('/praguri-date', [RapoarteInventarController::class, 'datePraguri'])->name('centru-admin.praguri-date');
        Route::post('/praguri-salveaza', [RapoarteInventarController::class, 'salveazaPraguri'])->name('centru-admin.praguri-salveaza');
        Route::get('/praguri-export', [RapoarteInventarController::class, 'exportReaprovizionareCsv'])->name('centru-admin.praguri-export');
    });
