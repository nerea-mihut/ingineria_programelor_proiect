<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Consultare inventar · M.E.S.H.</title>
    <link rel="stylesheet" href="{{ asset('css/inventar.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=1">
    <script src="{{ asset('js/consultare_inventar.js') }}?v=2" defer></script>
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
</head>
<body
    data-date="{{ route('consultare-inventar-date', [], false) }}"
    data-elibereaza="{{ route('consultare-inventar-elibereaza', [], false) }}"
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

        <button type="button" id="btn-deconectare" hidden>Deconectare</button>
    </header>

    <main class="continut">
        <section class="titlu-pagina">
            <div>
                <h1>Consultare inventar</h1>
                <p>Cauți piese de schimb după cod sau denumire și înregistrezi eliberarea pieselor utilizabile din stoc.</p>
            </div>
        </section>

        <section class="unelte">
            <input type="search" id="cautare" placeholder="Caută după cod sau denumire…" autocomplete="off"
                   aria-label="Caută după cod sau denumire">
            <select id="filtru-categorie" aria-label="Filtrează după categorie" style="max-width: 240px;">
                <option value="">Toate categoriile</option>
            </select>
            <label class="bifa">
                <input type="checkbox" id="doar-disponibile">
                Doar piese în stoc
            </label>
            <span class="sumar" id="sumar" role="status"></span>
        </section>

        <section class="tabel-cadru">
            <table class="tabel">
                <thead>
                    <tr>
                        <th>Cod</th>
                        <th>Denumire</th>
                        <th>Producător</th>
                        <th>Categorie</th>
                        <th>Amplasare (hală · rotomat / raft)</th>
                        <th class="nr">Disponibil (utilizabil)</th>
                        <th>Stare stoc</th>
                        <th class="actiuni">Acțiuni</th>
                    </tr>
                </thead>
                <tbody id="corp-tabel"></tbody>
            </table>
            <p class="gol" id="mesaj-gol" hidden></p>
        </section>
    </main>

    <!-- Scadere / eliberare piese utilizabile din stoc -->
    <dialog id="dlg-eliberare" class="dialog lat">
        <form id="form-eliberare">
            <header class="dialog-cap">
                <h2 id="titlu-eliberare">Scade stoc</h2>
                <button type="button" class="inchide" data-inchide aria-label="Închide">×</button>
            </header>

            <div class="tabel-cadru mic">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>Hală</th>
                            <th>Rotomat</th>
                            <th>Raft</th>
                            <th class="nr">Disponibil (utilizabil)</th>
                        </tr>
                    </thead>
                    <tbody id="corp-pozitii"></tbody>
                </table>
                <p class="gol" id="gol-pozitii" hidden>Piesa nu are stoc utilizabil disponibil.</p>
            </div>

            <div class="grila">
                <label class="camp lat-doua">Poziție din care se scade stocul
                    <select name="pozitie" required></select>
                </label>
                <label class="camp">Cantitate de scăzut
                    <input name="cantitate" type="number" min="1" step="1" required placeholder="Număr de bucăți">
                </label>
                <label class="camp">Motiv <span class="indiciu">(obligatoriu)</span>
                    <input name="motiv" maxlength="255" required autocomplete="off"
                           placeholder="De exemplu: înlocuire senzor la intervenție">
                </label>
            </div>

            <p class="mesaj-form" id="mesaj-eliberare" role="alert" hidden></p>

            <footer class="dialog-subsol">
                <span class="spatiu"></span>
                <button type="button" class="btn btn-secundar" data-inchide>Închide</button>
                <button type="submit" class="btn btn-primar" id="btn-salveaza-eliberare">Salvează</button>
            </footer>
        </form>
    </dialog>

    <div class="anunt" id="anunt" role="status" aria-live="polite"></div>
</body>
</html>