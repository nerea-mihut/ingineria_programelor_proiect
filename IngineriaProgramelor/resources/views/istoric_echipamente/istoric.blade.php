<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Istoric echipamente · M.E.S.H.</title>
    <link rel="stylesheet" href="{{ asset('css/inventar.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('css/istoric-echipamente.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=2">
    <script src="{{ asset('js/istoric-echipamente.js') }}?v=1" defer></script>
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
</head>
<body
    data-date="{{ route('istoric-echipamente-date', [], false) }}"
    data-detalii="{{ route('istoric-echipamente-detalii', [], false) }}"
    data-raport="{{ route('istoric-echipamente-raport', [], false) }}"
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

    <main class="continut pagina-istoric">
        <section class="titlu-pagina">
            <div>
                <h1>Istoric echipamente</h1>
                <p>Alege echipamentul (sau toate) și perioada. Apasă „Detalii" pentru cronologia unei sesizări și piesele folosite.</p>
            </div>
            <div class="butoane-titlu">
                <a class="btn btn-secundar" href="{{ route('panou') }}">← Înapoi</a>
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
            <div class="camp">
                <span>&nbsp;</span>
                <button type="button" class="btn btn-secundar" id="btn-raport">Export CSV</button>
            </div>
        </form>

        <p class="sumar" id="sumar" role="status"></p>
        <p class="msg" id="mesaj" role="alert" hidden></p>

        <table class="tabel-istoric">
            <thead>
                <tr>
                    <th>Raportată</th>
                    <th>Echipament</th>
                    <th>Problemă</th>
                    <th>Raportat de</th>
                    <th>Stadiu</th>
                    <th>Mecanic</th>
                    <th>Oprire</th>
                    <th>Piese</th>
                    <th></th>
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

    <dialog id="dlg" class="dialog dlg-mare">
        <div class="dlg-interior">
            <div class="dialog-cap">
                <h2 id="dlg-titlu">Sesizare</h2>
                <button type="button" class="inchide" data-inchide aria-label="Închide">×</button>
            </div>
            <div class="detalii-sesizare" id="dlg-corp"></div>
            <footer class="dialog-subsol">
                <span class="spatiu"></span>
                <button type="button" class="btn btn-secundar" data-inchide>Închide</button>
            </footer>
        </div>
    </dialog>
</body>
</html>