<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Istoric · M.E.S.H.</title>
    <link rel="stylesheet" href="{{ asset('css/operator.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/inventar.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/istoric-echipamente.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=1">
    <style>
        .pagina-istoric .filtre-istoric {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        @media (max-width: 900px) {
            .pagina-istoric .filtre-istoric {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <script src="{{ asset('js/istoric-operator.js') }}?v=1" defer></script>
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
</head>
<body
    data-date="{{ route('operator.istoric.date', [], false) }}"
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

    <main class="continut pagina-istoric">
        <section class="titlu-pagina">
            <div>
                <h1>Istoric</h1>
                <p>Toate sesizările raportate de tine, cu starea intervenției și momentul reluării activității.</p>
            </div>
        </section>

        <div class="perioade" role="group" aria-label="Perioadă rapidă">
            <button type="button" class="chip" data-perioada="7">7 zile</button>
            <button type="button" class="chip activ" data-perioada="30">30 zile</button>
            <button type="button" class="chip" data-perioada="90">90 zile</button>
            <button type="button" class="chip" data-perioada="tot">Tot</button>
        </div>

        <form class="filtre-istoric" id="filtre" autocomplete="off">
            <label class="camp">
                <span>Echipament</span>
                <select name="id_echipament">
                    <option value="">Toate echipamentele</option>
                    @foreach ($echipamente as $e)
                        <option value="{{ $e->id_echipament }}">{{ $e->denumire }}</option>
                    @endforeach
                </select>
            </label>
            <label class="camp">
                <span>De la</span>
                <input type="date" name="de_la" value="{{ now()->subDays(30)->toDateString() }}">
            </label>
            <label class="camp">
                <span>Până la</span>
                <input type="date" name="pana_la" value="{{ now()->toDateString() }}">
            </label>
        </form>

        <p class="sumar" id="sumar" role="status"></p>
        <p class="msg" id="mesaj" role="alert" hidden></p>

        <table class="tabel-istoric">
            <thead>
                <tr>
                    <th>Echipament</th>
                    <th>Data/ora sesizare</th>
                    <th>Operator</th>
                    <th>Data/ora reluare</th>
                    <th>Mecanic</th>
                    <th>Defecțiune</th>
                </tr>
            </thead>
            <tbody id="corp"></tbody>
        </table>

        <p class="gol" id="gol" hidden>Nicio sesizare pentru filtrele alese.</p>

        <nav class="paginare" aria-label="Paginare">
            <button type="button" class="btn btn-secundar" id="inapoi">← Înapoi</button>
            <span id="pagina-info"></span>
            <button type="button" class="btn btn-secundar" id="inainte">Înainte →</button>
        </nav>
    </main>
</body>
</html>
