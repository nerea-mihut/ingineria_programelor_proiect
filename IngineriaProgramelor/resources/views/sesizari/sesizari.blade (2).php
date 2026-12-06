<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Status echipamente · M.E.S.H.</title>
    <link rel="stylesheet" href="{{ asset('css/inventar.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/sesizari.css') }}?v=4">
    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=1">
    <script src="{{ asset('js/sesizari.js') }}?v=4" defer></script>
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
</head>
<body
    data-mecanic="{{ $mecanic ? '1' : '0' }}"
    data-date="{{ route($mecanic ? 'sesizari-date' : 'mentenanta-sesizari-date', [], false) }}"
    data-preia="{{ route($mecanic ? 'sesizari-preia' : 'mentenanta-sesizari-preia', [], false) }}"
    data-stare="{{ route($mecanic ? 'sesizari-stare' : 'mentenanta-sesizari-stare', [], false) }}"
    data-login="{{ route('login', [], false) }}"
    data-deconectare="{{ route('deconectare', [], false) }}">

    <header class="bara">
        <div class="marca">
            <span class="logo" aria-hidden="true">M</span>
            <div>
                <strong>M.E.S.H.</strong>
                <span>Mentenanță, Erori, Stocuri, Hală</span>
            </div>
        </div>

        <div style="display:none" aria-hidden="true">
            <button type="button" id="btn-deconectare">Deconectare</button>
        </div>
    </header>

    <main class="continut pagina-sesizari">
        <section class="titlu-pagina">
            <div>
                <h1>Status echipamente</h1>
                <p>
                    Verde = funcționează. Dacă un echipament are o defecțiune raportată, își schimbă culoarea (roșu = nepreluată).
                    @if ($mecanic)
                        Atinge un pătrat pentru detalii și preluare.
                    @else
                        Deschide un echipament pentru detalii și preluare. Prioritatea și echipamentele active se setează din modulul Echipamente.
                    @endif
                </p>
            </div>
            <span class="actualizare" id="actualizare" role="status"></span>
        </section>

        <section class="filtre-stadiu" id="filtre-stadiu" role="group" aria-label="Filtrează echipamentele"></section>

        <section class="unelte">
            <input type="search" id="cautare" placeholder="Caută după echipament, hală sau problemă…" autocomplete="off"
                   aria-label="Caută echipament">
            <span class="sumar" id="sumar" role="status"></span>
        </section>

        <p class="msg" id="mesaj" role="alert" hidden></p>

        @if ($mecanic)
        <section class="matrice" id="matrice" aria-label="Echipamente după prioritate"></section>
        <p class="gol" id="gol" hidden>Niciun echipament pentru filtrul ales.</p>
        @else
        <section class="tabel-cadru">
            <table class="tabel tabel-sesizari">
                <thead>
                    <tr>
                        <th>Prioritate</th>
                        <th>Echipament</th>
                        <th>Stadiu</th>
                        <th>Probleme raportate</th>
                        <th>Responsabil</th>
                        <th>Oprire</th>
                        <th class="actiuni">Acțiune</th>
                    </tr>
                </thead>
                <tbody id="corp-sesizari"></tbody>
            </table>
            <p class="gol" id="gol" hidden>Niciun echipament pentru filtrul ales.</p>
        </section>
        @endif
    </main>

    <dialog id="dlg-sesizare" class="dialog dlg-mare">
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
