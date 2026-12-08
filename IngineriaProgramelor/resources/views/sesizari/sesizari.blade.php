<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sesizări · M.E.S.H.</title>
    <link rel="stylesheet" href="{{ asset('css/inventar.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/sesizari.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=1">
    <script src="{{ asset('js/sesizari.js') }}?v=2" defer></script>
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
</head>
<body
    data-mecanic="{{ $mecanic ? '1' : '0' }}"
    data-date="{{ route($mecanic ? 'sesizari-date' : 'mentenanta-sesizari-date', [], false) }}"
    @if ($mecanic)
    data-preia="{{ route('sesizari-preia', [], false) }}"
    @endif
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
                <h1>Sesizări și defecțiuni</h1>
                <p>
                    @if ($mecanic)
                        Fiecare pătrat este un echipament cu defecțiune, în ordinea priorității. Roșu = nepreluată. Atinge un pătrat pentru detalii și preluare.
                    @else
                        Vezi defecțiunile raportate de operatori, stadiul fiecărei intervenții și cât timp a stat oprit echipamentul.
                    @endif
                </p>
            </div>
            <span class="actualizare" id="actualizare" role="status"></span>
        </section>

        <section class="filtre-stadiu" id="filtre-stadiu" role="group" aria-label="Filtrează după stadiu"></section>

        <section class="unelte">
            <input type="search" id="cautare" placeholder="Caută după echipament sau problemă…" autocomplete="off"
                   aria-label="Caută după echipament sau problemă">
            <span class="sumar" id="sumar" role="status"></span>
        </section>

        <p class="msg" id="mesaj" role="alert" hidden></p>

        @if ($mecanic)
        <section class="matrice" id="matrice" aria-label="Sesizări după prioritate"></section>
        <p class="gol" id="gol" hidden>Nicio sesizare pentru filtrul ales.</p>
        @else
        <section class="tabel-cadru">
            <table class="tabel tabel-sesizari">
                <thead>
                    <tr>
                        <th>Prioritate</th>
                        <th>Echipament</th>
                        <th>Problemă raportată</th>
                        <th>Raportată la</th>
                        <th>Stadiu</th>
                        <th>Responsabil</th>
                        <th>Oprire</th>
                    </tr>
                </thead>
                <tbody id="corp-sesizari"></tbody>
            </table>
            <p class="gol" id="gol" hidden>Nicio sesizare pentru filtrul ales.</p>
        </section>
        @endif
    </main>

    @if ($mecanic)
    <dialog id="dlg-sesizare" class="dialog">
        <div class="dialog-cap">
            <h2 id="dlg-titlu">Sesizare</h2>
            <button type="button" class="inchide" data-inchide aria-label="Închide">×</button>
        </div>
        <div class="detalii-sesizare" id="dlg-corp"></div>
        <footer class="dialog-subsol">
            <span class="spatiu"></span>
            <button type="button" class="btn btn-secundar" data-inchide>Închide</button>
            <button type="button" class="btn btn-primar" id="dlg-preia" hidden>Preia sesizarea</button>
        </footer>
    </dialog>
    @endif
</body>
</html>
