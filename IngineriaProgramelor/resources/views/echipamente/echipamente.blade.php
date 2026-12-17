<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Echipamente · M.E.S.H.</title>
    <link rel="stylesheet" href="{{ asset('css/inventar.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('css/echipamente.css') }}?v=8">
    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=2">
    <script src="{{ asset('js/echipamente.js') }}?v=9" defer></script>
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
</head>
@php
    $esteMecanic = ($utilizator['rol'] ?? '') === 'mecanic';
@endphp
<body
    data-este-mecanic="{{ $esteMecanic ? '1' : '0' }}"
    data-date="{{ route('echipamente-date', [], false) }}"
    @unless($esteMecanic)
    data-actualizeaza="{{ route('echipamente-actualizeaza', [], false) }}"
    data-preda="{{ route('echipamente-preda', [], false) }}"
    @endunless
    data-preia="{{ route('mentenanta-sesizari-preia', [], false) }}"
    data-stare="{{ route('mentenanta-sesizari-stare', [], false) }}"
    data-finalizeaza="{{ route('mentenanta-sesizari-finalizeaza', [], false) }}"
    data-piese="{{ route('mentenanta-sesizari-piese', [], false) }}"
    data-login="{{ route('login', [], false) }}"
    data-deconectare="{{ route('deconectare', [], false) }}">

    <header class="bara">
        <a class="marca" href="{{ route('panou') }}">
            <span class="logo" aria-hidden="true">M</span>
            <div>
                <strong>M.E.S.H.</strong>
                <span>Mentenanță, Erori, Stocuri, Hală</span>
            </div>
        </a>

        <div style="display:none" aria-hidden="true">
            <button type="button" id="btn-deconectare">Deconectare</button>
        </div>
    </header>

    <main class="continut pagina-echipamente">
        <section class="titlu-pagina">
            <div>
                <h1>Echipamente</h1>
                @if($esteMecanic)
                    <p>Toate echipamentele, cu culoarea stării lor. Filtrele de sus arată aceleași culori. Apasă pe un echipament pentru detalii, preluare, punere în așteptare și marcare ca reparat cu piesele folosite.</p>
                @else
                    <p>Toate echipamentele, cu culoarea stării lor. Filtrele de sus arată aceleași culori. Apasă pe un echipament pentru detalii, preluare, marcare ca reparat cu piesele folosite, schimbarea responsabilului și modificare.</p>
                @endif
            </div>
            <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
                <a class="btn btn-secundar" href="{{ route('panou') }}">← Înapoi</a>
                @unless($esteMecanic)
                    <a class="btn btn-secundar" href="{{ route('istoric-echipamente') }}">Istoric echipamente</a>
                @endunless
                <span class="actualizare" id="actualizare" role="status"></span>
            </div>
        </section>

        <section class="filtre-stadiu" id="filtre" role="group" aria-label="Filtrează echipamentele"></section>

        <section class="unelte">
            <input type="search" id="cautare" placeholder="Caută după cod, hală sau problemă…" autocomplete="off" aria-label="Caută echipament">
            <span class="sumar" id="sumar" role="status"></span>
        </section>

        <p class="msg" id="mesaj" role="alert" hidden></p>

        <section class="matrice" id="matrice" aria-label="Echipamente după prioritate"></section>
        <p class="gol" id="gol" hidden>Niciun echipament pentru filtrul ales.</p>
    </main>

    <dialog id="dlg" class="dialog dlg-mare">
        <div class="dlg-interior">
            <div class="dialog-cap">
                <h2 id="dlg-titlu">Echipament</h2>
                <button type="button" class="inchide" data-inchide aria-label="Închide">×</button>
            </div>
            <p class="msg" id="dlg-mesaj" role="alert" hidden></p>
            <div class="detalii-sesizare" id="dlg-corp"></div>
            <footer class="dialog-subsol">
                <span class="spatiu"></span>
                <button type="button" class="btn btn-secundar" data-inchide>Închide</button>
            </footer>
        </div>
    </dialog>
</body>
</html>