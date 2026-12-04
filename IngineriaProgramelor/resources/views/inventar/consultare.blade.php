<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Consultare inventar · M.E.S.H.</title>
    <link rel="stylesheet" href="{{ asset('css/inventar.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=1">
    <script src="{{ asset('js/consultare_inventar.js') }}?v=1" defer></script>
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
</head>
<body
    data-date="{{ route('consultare-inventar-date', [], false) }}"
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
                <p>Cauți piese de schimb după cod sau denumire și verifici amplasarea și cantitatea utilizabilă disponibilă.</p>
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
                    </tr>
                </thead>
                <tbody id="corp-tabel"></tbody>
            </table>
            <p class="gol" id="mesaj-gol" hidden></p>
        </section>
    </main>
</body>
</html>