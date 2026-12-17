@php
    // cod, eticheta, stanga %, sus %, latime %, inaltime %, forma (null = dreptunghi, 'l' = forma de L)
    $utilaje = [
        ['FLEX_FST',    'Flexomat FST',     6.3, 10.3, 14.0, 15.4, null],
        ['FLEX_FSG',    'Flexomat FSG',    39.1, 10.3, 15.6, 15.4, null],
        ['ROBOT_CNC',   'CNC/robot mic',   84.0,  7.8, 12.0, 11.0, null],
        ['ELECTROD',    'Electrod',        84.0, 20.0, 12.0, 11.0, null],
        ['SIEMENS_FSG', 'Siemens FSG',      3.1, 33.5, 18.8, 60.4, null],
        ['PRESA',       'Presă automată',  24.9, 48.9,  9.5, 11.5, null],
        ['LASER',       'Laser gravură',   24.9, 61.0,  9.5, 11.5, null],
        ['UNS_CLEME',   'Uns cleme',       24.9, 73.1,  9.5, 11.5, null],
        ['AAP11_U13',   'AAP 11 U 13',     40.7, 32.2, 54.7, 40.2, 'l'],
        ['AEB35',       'AEB 35',          68.0, 56.0, 24.0, 14.5, null],
        ['SIEMENS_FST', 'Siemens FST',     54.7, 77.0, 14.1, 15.4, null],
    ];
@endphp
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hala · M.E.S.H.</title>
    <link rel="stylesheet" href="{{ asset('css/harta.css') }}?v=5">
    <script src="{{ asset('js/harta.js') }}?v=5" defer></script>
</head>
<body>
    <header class="bara"> 
        <a href="{{ route('logout') }}" class="marca">
            <span class="logo" aria-hidden="true">M</span>
            <div>
                <strong>M.E.S.H.</strong>
                <span>Monitor hală</span>
            </div>
        </a>
        <ul class="legenda">
            <li><i class="punct verde"></i>Funcționează</li>
            <li><i class="punct rosu"></i>Raportat, nepreluat</li>
            <li><i class="punct galben"></i>Intervenție în lucru</li>
            <li><i class="punct mov"></i>În așteptare</li>
            <li><i class="punct albastru"></i>În repaus (reparat)</li>
        </ul>

        <div class="stare-conexiune" id="stare-conexiune">Se încarcă…</div>
    </header>

    <main class="scena">
        <div class="hala" id="hala" data-url="{{ route('harta-date', [], false) }}">
            @foreach ($utilaje as [$cod, $eticheta, $stanga, $sus, $latime, $inaltime, $forma])
                <div class="utilaj stare-necunoscut {{ $forma === 'l' ? 'forma-l' : '' }}" data-cod="{{ $cod }}"
                     style="left: {{ $stanga }}%; top: {{ $sus }}%; width: {{ $latime }}%; height: {{ $inaltime }}%;">
                    @if ($forma === 'l')
                        <svg class="contur" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                            <polygon points="0,0 100,0 100,50 17,50 17,100 0,100"/>
                        </svg>
                    @endif
                    <span>{{ $eticheta }}</span>
                </div>
            @endforeach
        </div>
    </main>
</body>
</html>