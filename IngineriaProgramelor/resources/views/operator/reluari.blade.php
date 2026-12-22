<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reluarea activității</title>

    <link rel="stylesheet" href="{{ asset('css/operator.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/inventar.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/reluari.css') }}?v=2">
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
</head>

<body
    data-date="{{ route('operator.reluare.date', [], false) }}"
    data-login="{{ route('login', [], false) }}">

    <header class="bara">
        <div class="marca">
            <span class="logo" aria-hidden="true">M</span>
            <div>
                <strong>M.E.S.H.</strong>
                <span>Mentenanță, Erori, Stocuri, Hală</span>
            </div>
        </div>

        <nav class="legaturi-operator" aria-label="Navigare operator">
            <a href="{{ route('raportare-defectiune') }}" class="{{ request()->routeIs('raportare-defectiune') ? 'activ' : '' }}">Raportare defecțiune</a>
            <a href="{{ route('operator.reluare.index') }}" class="{{ request()->routeIs('operator.reluare.*') ? 'activ' : '' }}">Reluarea activității</a>
            <a href="{{ route('operator.istoric.index') }}" class="{{ request()->routeIs('operator.istoric.*') ? 'activ' : '' }}">Istoric</a>
        </nav>
    </header>

    <main class="continut">
        <section class="titlu-pagina">
            <div>
                <h1>Reluarea activității</h1>
                <p>Sesizările tale active, cu starea intervenției și momentul în care poate fi reluată activitatea.</p>
            </div>
            <span class="actualizare" id="actualizare" role="status"></span>
        </section>

        @if (session('success'))
            <div class="flash flash-succes" role="status">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="flash flash-eroare" role="alert">{{ session('error') }}</div>
        @endif

        <section class="unelte" aria-label="Filtrează sesizările">
            <input
                type="search"
                id="search-sesizari"
                placeholder="Caută după echipament sau descriere…"
                autocomplete="off"
                aria-label="Caută după echipament sau descriere">

            <select id="filter-stare" aria-label="Filtrează după starea intervenției">
                <option value="all">Toate</option>
                <option value="finalizata" selected>Finalizate (Gata de reluare)</option>
                <option value="nepreluata">Nepreluate</option>
                <option value="in_lucru">În lucru</option>
                <option value="in_asteptare">În așteptare</option>
            </select>

            <span class="sumar" id="sumar" role="status"></span>
        </section>

        <p class="msg" id="mesaj" role="alert" hidden></p>

        <section class="matrice matrice-reluari" id="matrice-reluari" aria-label="Sesizările tale active"></section>

        <p class="gol" id="gol" hidden>Nu aveți sesizări active care așteaptă reluarea activității.</p>
        <p class="gol" id="gol-filtru" hidden>Nicio sesizare pentru filtrul ales.</p>
    </main>

    <dialog
        id="dlg-reluare"
        class="dialog dlg-mare"
        data-open-sesizare="{{ session('open_sesizare_id') }}"
        data-old-reluata="{{ old('reluata_la') }}"
        data-reluata-error="{{ $errors->first('reluata_la') ?: (session()->has('open_sesizare_id') ? (string) session('error') : '') }}">
        <div class="dlg-interior">
            <div class="dialog-cap">
                <h2 id="dlg-titlu">Sesizare</h2>
                <button type="button" class="inchide" data-inchide aria-label="Închide">×</button>
            </div>

            <div class="detalii-sesizare">
                <div class="rand-detaliu">
                    <span>Echipament</span>
                    <strong id="dlg-echipament">—</strong>
                </div>
                <div class="rand-detaliu">
                    <span>Problemă raportată</span>
                    <strong id="dlg-problema">—</strong>
                </div>
                <div class="rand-detaliu">
                    <span>Raportată la</span>
                    <strong id="dlg-raportata">—</strong>
                </div>
                <div class="rand-detaliu">
                    <span>Stare intervenție</span>
                    <strong id="dlg-stare">—</strong>
                </div>
                <div class="rand-detaliu" id="dlg-rand-finalizata" hidden>
                    <span>Finalizată la</span>
                    <strong id="dlg-finalizata">—</strong>
                </div>
                <div class="rand-detaliu" id="dlg-rand-constatari" hidden>
                    <span>Constatări</span>
                    <strong id="dlg-constatari">—</strong>
                </div>
                <div class="rand-detaliu" id="dlg-rand-lucrari" hidden>
                    <span>Lucrări efectuate</span>
                    <strong id="dlg-lucrari">—</strong>
                </div>
            </div>

            <form id="dlg-form-reluare" method="POST" hidden>
                @csrf

                <label for="dlg-reluata-la">Data și ora reluării activității</label>

                <input
                    type="datetime-local"
                    id="dlg-reluata-la"
                    name="reluata_la"
                    required>

                <p class="eroare-reluare" id="dlg-eroare" hidden></p>

                <div class="reluare-actiuni">
                    <button type="submit" class="btn btn-primar btn-mare btn-confirm-reluare">Confirmă reluarea</button>
                    <button type="button" class="btn btn-secundar btn-mare" data-inchide>Anulează</button>
                </div>
            </form>

            <p class="info-reluare" id="dlg-info-asteptare" hidden>
                Activitatea nu poate fi reluată până când intervenția nu este finalizată.
            </p>
        </div>
    </dialog>

    <script src="{{ asset('js/reluari.js') }}?v=2" defer></script>
</body>
</html>
