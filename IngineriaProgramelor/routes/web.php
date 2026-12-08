<?php

use App\Http\Controllers\AdministrareConturiController;
use App\Http\Controllers\AutentificareController;
use App\Http\Controllers\ConsultareInventarController;
use App\Http\Controllers\ContController;
use App\Http\Controllers\EchipamenteController;
use App\Http\Controllers\EliberarePieseController;
use App\Http\Controllers\HartaController;
use App\Http\Controllers\InterventiiController;
use App\Http\Controllers\InventarController;
use App\Http\Controllers\IstoricEchipamenteController;
use App\Http\Controllers\PanouController;
use App\Http\Controllers\OperatorController;
use App\Http\Controllers\OpririController;
use App\Http\Controllers\SesizariController;
use Illuminate\Support\Facades\Route;


// Rutele aplicatiei M.E.S.H.
// O pagina noua se adauga aici, cu controllerul ei.


Route::get('/', fn () => redirect()->route('login'));


// ----- Pagini publice -----
Route::get('/login', [AutentificareController::class, 'afiseazaLogin'])->name('login');
Route::get('/creare-cont', [ContController::class, 'afiseazaCreareCont'])->name('creare-cont');
Route::get('/recuperare-parola', [ContController::class, 'afiseazaRecuperareParola'])->name('recuperare-parola');
Route::get('/parola-noua', [ContController::class, 'afiseazaParolaNoua'])->name('parola-noua');


// ----- Operatii publice, apelate din JavaScript -----
Route::post('/autentificare', [AutentificareController::class, 'autentifica'])->name('autentificare');
Route::post('/creare-cont', [ContController::class, 'solicitaCont']);
Route::post('/recuperare-parola', [ContController::class, 'solicitaResetare']);
Route::get('/verificare-link', [ContController::class, 'verificaLink'])->name('verificare-link');
Route::post('/parola-noua', [ContController::class, 'seteazaParolaNoua']);


// ----- Dupa autentificare, pentru orice rol -----
Route::middleware('autentificat')->group(function () {
    Route::get('/panou', [PanouController::class, 'afiseaza'])->name('panou');
    Route::get('/sesiune', [AutentificareController::class, 'sesiuneCurenta'])->name('sesiune');
    Route::post('/deconectare', [AutentificareController::class, 'deconecteaza'])->name('deconectare');
    Route::get('/schimbare-parola', [ContController::class, 'afiseazaSchimbareParola'])->name('schimbare-parola');
    Route::post('/schimbare-parola', [ContController::class, 'schimbaParola']);
});


// ----- Doar pentru administratorul general -----
Route::middleware(['autentificat', 'rol:administrator_general'])->group(function () {
    Route::get('/administrare-conturi', [AdministrareConturiController::class, 'afiseaza'])->name('administrare-conturi');
    Route::get('/administrare-conturi-date', [AdministrareConturiController::class, 'date']);
    Route::post('/aprobare-cerere-cont', [AdministrareConturiController::class, 'aprobaCerereCont']);
    Route::post('/respingere-cerere-cont', [AdministrareConturiController::class, 'respingeCerereCont']);
    Route::post('/actualizare-cont', [AdministrareConturiController::class, 'actualizeazaCont']);
    Route::post('/stare-cont', [AdministrareConturiController::class, 'schimbaStareCont']);
    Route::post('/generare-link-resetare', [AdministrareConturiController::class, 'genereazaLinkResetare']);
    Route::post('/respingere-cerere-resetare', [AdministrareConturiController::class, 'respingeCerereResetare']);
});


// ----- Harta halei, pe monitor (rolul monitor; administratorul general are acces peste tot) -----
Route::middleware(['autentificat', 'rol:monitor'])->group(function () {
    Route::get('/harta', [HartaController::class, 'afiseaza'])->name('harta');
    Route::get('/harta-date', [HartaController::class, 'date'])->name('harta-date');
});


// ----- Administratorul de departament Mentenanta (si administratorul general) -----
Route::middleware(['autentificat', 'rol:administrator_departament,departament=Mentenanță'])->group(function () {
    // Inventar
    Route::get('/inventar', [InventarController::class, 'afiseaza'])->name('inventar');
    Route::get('/inventar-date', [InventarController::class, 'date'])->name('inventar-date');
    Route::post('/inventar-adauga', [InventarController::class, 'adauga'])->name('inventar-adauga');
    Route::post('/inventar-actualizeaza', [InventarController::class, 'actualizeaza'])->name('inventar-actualizeaza');
    Route::post('/inventar-arhiveaza', [InventarController::class, 'arhiveaza'])->name('inventar-arhiveaza');
    Route::post('/inventar-stoc', [InventarController::class, 'ajusteazaStoc'])->name('inventar-stoc');
    Route::get('/inventar-istoric', [InventarController::class, 'istoric'])->name('inventar-istoric');
    Route::get('/inventar-raport', [InventarController::class, 'raport'])->name('inventar-raport');

    // Status echipamente (cu preluare si "in asteptare", ca mecanic)
    Route::get('/mentenanta-sesizari', [SesizariController::class, 'afiseaza'])->name('mentenanta-sesizari');
    Route::get('/mentenanta-sesizari-date', [SesizariController::class, 'date'])->name('mentenanta-sesizari-date');
    Route::post('/mentenanta-sesizari-preia', [SesizariController::class, 'preia'])->name('mentenanta-sesizari-preia');
    Route::post('/mentenanta-sesizari-stare', [SesizariController::class, 'schimbaStare'])->name('mentenanta-sesizari-stare');

    // Modulul Echipamente: prioritate si activ/inactiv
    Route::get('/echipamente', [EchipamenteController::class, 'afiseaza'])->name('echipamente');
    Route::get('/echipamente-date', [EchipamenteController::class, 'date'])->name('echipamente-date');
    Route::post('/echipamente-actualizeaza', [EchipamenteController::class, 'actualizeaza'])->name('echipamente-actualizeaza');
    Route::post('/echipamente-preda', [EchipamenteController::class, 'preda'])->name('echipamente-preda');


    // Istoric echipamente si raport
    Route::get('/istoric-echipamente', [IstoricEchipamenteController::class, 'afiseaza'])->name('istoric-echipamente');
    Route::get('/istoric-echipamente-date', [IstoricEchipamenteController::class, 'date'])->name('istoric-echipamente-date');
    Route::get('/istoric-echipamente-detalii', [IstoricEchipamenteController::class, 'detalii'])->name('istoric-echipamente-detalii');
    Route::get('/istoric-echipamente-raport', [IstoricEchipamenteController::class, 'raport'])->name('istoric-echipamente-raport');
});

// ----- Consultare inventar: mecanic (si administratorul general) -----
Route::middleware(['autentificat', 'rol:mecanic'])->group(function () {
    Route::get('/consultare-inventar', [ConsultareInventarController::class, 'afiseaza'])->name('consultare-inventar');
    Route::get('/consultare-inventar-date', [ConsultareInventarController::class, 'date'])->name('consultare-inventar-date');
    Route::post('/consultare-inventar-elibereaza', [ConsultareInventarController::class, 'elibereaza'])->name('consultare-inventar-elibereaza');
});

// ----- Mecanic: status echipamente (cu preluare), interventii si eliberare piese -----
Route::middleware(['autentificat', 'rol:mecanic'])->group(function () {
    Route::get('/sesizari', [SesizariController::class, 'afiseaza'])->name('sesizari');
    Route::get('/sesizari-date', [SesizariController::class, 'date'])->name('sesizari-date');
    Route::post('/sesizari-preia', [SesizariController::class, 'preia'])->name('sesizari-preia');
    Route::post('/sesizari-stare', [SesizariController::class, 'schimbaStare'])->name('sesizari-stare');

    Route::get('/eliberare-piese', [EliberarePieseController::class, 'afiseaza'])->name('eliberare');
    Route::get('/eliberare-piese-date', [EliberarePieseController::class, 'date'])->name('eliberare-date');
    Route::post('/eliberare-piese', [EliberarePieseController::class, 'elibereaza'])->name('eliberare-trimite');

    Route::get('/interventii', [InterventiiController::class, 'afiseaza'])->name('interventii');
    Route::get('/interventii-date', [InterventiiController::class, 'date'])->name('interventii-date');
    Route::post('/interventii-preia', [InterventiiController::class, 'preia'])->name('interventii-preia');
    Route::post('/interventii-actualizeaza', [InterventiiController::class, 'actualizeaza'])->name('interventii-actualizeaza');
});


// ----- Paginile colegilor -----
Route::middleware(['autentificat', 'rol:operator_cnc'])->group(function () {
    Route::get('/raportare-defectiune', [OperatorController::class, 'afiseaza'])->name('raportare-defectiune');
    Route::post('/raportare-defectiune', [OperatorController::class, 'raporteaza'])->name('operator-raporteaza');

    // Modulul Opriri și reluări (C-25, C-26, C-27)
    Route::get('/opriri-reluari', [OpririController::class, 'index'])->name('opriri-reluari');
    Route::post('/opriri-reluari', [OpririController::class, 'store'])->name('operator-oprire-store');
    Route::patch('/opriri-reluari/{oprire}/relua', [OpririController::class, 'relua'])->name('operator-oprire-relua');
});
