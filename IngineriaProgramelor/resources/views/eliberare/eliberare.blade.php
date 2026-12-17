<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Eliberare piese · M.E.S.H.</title>
    <link rel="stylesheet" href="{{ asset('css/inventar.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/eliberare.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=2">
    <script src="{{ asset('js/eliberare.js') }}?v=1" defer></script>
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
</head>
<body
    data-date="{{ route('eliberare-date', [], false) }}"
    data-trimite="{{ route('eliberare-trimite', [], false) }}"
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

    <main class="continut">
        <section class="titlu-pagina">
            <div>
                <h1>Eliberare piese</h1>
                <p>Alege echipamentul la care lucrezi, apoi piesa și numărul de bucăți. Fiecare eliberare rămâne în istoric și în raport.</p>
            </div>
        </section>

        <section class="pas">
            <h2><span class="nr-pas">1</span> Echipament (intervenția ta)</h2>
            <select id="interventie" aria-label="Echipament" class="camp-select"></select>
            <div class="detalii" id="detalii-interventie" hidden></div>
            <p class="gol" id="fara-interventii" hidden>Nu ai nicio intervenție deschisă. Preia mai întâi o sesizare, apoi poți elibera piese.</p>
        </section>

        <section class="pas">
            <h2><span class="nr-pas">2</span> Piesa</h2>
            <input type="search" id="cautare" class="camp-select" placeholder="Caută după cod sau denumire…" autocomplete="off" aria-label="Caută piesa">
            <div class="tabel-cadru">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>Cod</th>
                            <th>Denumire</th>
                            <th>Amplasare (hală · rotomat / raft)</th>
                            <th class="nr">Disponibil</th>
                            <th class="actiuni"></th>
                        </tr>
                    </thead>
                    <tbody id="corp-piese"></tbody>
                </table>
                <p class="gol" id="gol-piese" hidden>Nicio piesă disponibilă pentru căutarea făcută.</p>
            </div>
        </section>

        <form class="pas" id="form-eliberare" novalidate>
            <h2><span class="nr-pas">3</span> Număr de piese și observații</h2>
            <p class="detalii" id="piesa-aleasa">Nu ai ales încă o piesă.</p>

            <div class="grila">
                <label class="camp">Număr de piese
                    <input name="cantitate" type="number" min="1" step="1" inputmode="numeric" required>
                </label>
                <label class="camp camp-lat">Ce problemă a fost / ce ai făcut
                    <textarea name="observatii" rows="3" maxlength="255" required></textarea>
                </label>
            </div>

            <p class="msg" id="mesaj" role="alert" hidden></p>
            <button type="submit" class="btn btn-primar" id="btn-trimite">Eliberează piesele</button>
        </form>

        <section class="pas">
            <h2>Eliberările tale recente</h2>
            <div class="tabel-cadru">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>Data și ora</th>
                            <th>Piesă</th>
                            <th class="nr">Bucăți</th>
                            <th>Echipament</th>
                            <th>Observații</th>
                        </tr>
                    </thead>
                    <tbody id="corp-recente"></tbody>
                </table>
                <p class="gol" id="gol-recente" hidden>Nu ai eliberat încă nicio piesă.</p>
            </div>
        </section>
    </main>
</body>
</html>
