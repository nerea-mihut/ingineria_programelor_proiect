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

    // Triunghi galben cu semnul exclamarii (interventie in asteptare)
    $triunghi = fn (string $clasa) => '<svg class="' . $clasa . '" viewBox="0 0 24 22" role="img" aria-label="Intervenție în așteptare">'
        . '<path d="M12 1.5 23 20.5H1z" fill="#facc15" stroke="#111" stroke-width="1.2" stroke-linejoin="round"/>'
        . '<rect x="11" y="8" width="2" height="6.5" rx="1" fill="#111"/>'
        . '<circle cx="12" cy="17" r="1.2" fill="#111"/></svg>';
@endphp
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hala · M.E.S.H.</title>
    <link rel="stylesheet" href="{{ asset('css/harta.css') }}?v=3">
    <script src="{{ asset('js/harta.js') }}?v=3" defer></script>
</head>
<body>
    <header class="bara">
        <div class="marca">
            <span class="logo" aria-hidden="true">M</span>
            <div>
                <strong>M.E.S.H.</strong>
                <span>Monitor hală</span>
            </div>
        </div>

        <ul class="legenda">
            <li><i class="punct verde"></i>Funcțional</li>
            <li><i class="punct galben"></i>Intervenție în lucru</li>
            <li><i class="punct rosu"></i>Oprit, nepreluat</li>
            <li><i class="punct portocaliu"></i>Raportat, nepreluat</li>
            <li>{!! $triunghi('semn-legenda') !!}În așteptare</li>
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
                    {!! $triunghi('avertizare') !!}
                </div>
            @endforeach
        </div>
    </main>
</body>
</html>
