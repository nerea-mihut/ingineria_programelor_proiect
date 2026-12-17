<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reluarea activității</title>

    <link rel="stylesheet" href="{{ asset('css/operator.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('css/inventar.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/reluari.css') }}?v=1">
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
</head>

@php
    $eticheteStare = [
        \App\Models\Interventie::STARE_IN_ASTEPTARE => 'În așteptare',
        \App\Models\Interventie::STARE_IN_LUCRU => 'În lucru',
        \App\Models\Interventie::STARE_FINALIZATA => 'Finalizată',
    ];
@endphp

<body>
    <header class="bara">
        <a class="marca" href="{{ route('panou') }}">
            <span class="logo" aria-hidden="true">M</span>
            <div>
                <strong>M.E.S.H.</strong>
                <span>Mentenanță, Erori, Stocuri, Hală</span>
            </div>
        </a>

        <nav class="legaturi-operator" aria-label="Navigare operator">
            <a href="{{ route('raportare-defectiune') }}" class="{{ request()->routeIs('raportare-defectiune') ? 'activ' : '' }}">Raportare defecțiune</a>
            <a href="{{ route('operator.reluare.index') }}" class="{{ request()->routeIs('operator.reluare.*') ? 'activ' : '' }}">Reluarea activității</a>
        </nav>
    </header>

    <main class="continut">
        <section class="titlu-pagina">
            <div>
                <h1>Reluarea activității</h1>
                <p>Sesizările tale active, cu starea intervenției și momentul în care poate fi reluată activitatea.</p>
            </div>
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
                <option value="finalizata">Finalizate (Gata de reluare)</option>
                <option value="in_lucru">În lucru</option>
                <option value="in_asteptare">În așteptare</option>
            </select>
        </section>

        <section class="tabel-cadru">
            <table class="tabel tabel-reluari">
                <thead>
                    <tr>
                        <th>Echipament</th>
                        <th>Descriere problemă</th>
                        <th>Raportată la</th>
                        <th>Detalii intervenție</th>
                        <th>Stare intervenție</th>
                        <th class="actiuni">Acțiune</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sesizari as $sesizare)
                        <tr
                            class="rand-sesizare"
                            data-sesizare="{{ $sesizare->id_sesizare }}"
                            data-echipament="{{ $sesizare->echipament->denumire ?? '' }}"
                            data-descriere="{{ $sesizare->descriere_problema }}"
                            data-stare="{{ $sesizare->stare_interventie }}">
                            <td>
                                <strong>{{ $sesizare->echipament->denumire ?? '—' }}</strong>
                            </td>
                            <td>{{ $sesizare->descriere_problema }}</td>
                            <td class="nr">{{ $sesizare->raportata_la }}</td>
                            <td>
                                @if ($sesizare->constatari || $sesizare->lucrari)
                                    <div class="detalii-interventie">
                                        @if ($sesizare->constatari)
                                            <span><strong>Constatări:</strong> {{ $sesizare->constatari }}</span>
                                        @endif
                                        @if ($sesizare->lucrari)
                                            <span><strong>Lucrări:</strong> {{ $sesizare->lucrari }}</span>
                                        @endif
                                    </div>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <span class="stare-badge stare-{{ $sesizare->stare_interventie }}">
                                    {{ $eticheteStare[$sesizare->stare_interventie] ?? $sesizare->stare_interventie }}
                                </span>
                            </td>
                            <td class="actiuni">
                                @if ($sesizare->poate_fi_reluata)
                                    <button
                                        type="button"
                                        class="btn btn-primar btn-mic btn-toggle-reluare"
                                        data-target="dropdown-{{ $sesizare->id_sesizare }}"
                                        aria-expanded="{{ session('open_sesizare_id') == $sesizare->id_sesizare ? 'true' : 'false' }}">
                                        Reia activitatea
                                    </button>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>

                        @if ($sesizare->poate_fi_reluata)
                            <tr
                                id="dropdown-{{ $sesizare->id_sesizare }}"
                                class="reluare-dropdown-row {{ session('open_sesizare_id') == $sesizare->id_sesizare ? '' : 'is-hidden' }}"
                                data-sesizare="{{ $sesizare->id_sesizare }}">
                                <td colspan="6">
                                    <form
                                        method="POST"
                                        action="{{ route('operator.reluare.reia', $sesizare->id_sesizare) }}"
                                        class="reluare-inline-form">
                                        @csrf

                                        <label for="reluata_la_{{ $sesizare->id_sesizare }}">Data și ora reluării activității</label>

                                        <input
                                            type="datetime-local"
                                            id="reluata_la_{{ $sesizare->id_sesizare }}"
                                            name="reluata_la"
                                            value="{{ session('open_sesizare_id') == $sesizare->id_sesizare ? old('reluata_la') : '' }}"
                                            required>

                                        @if (session('open_sesizare_id') == $sesizare->id_sesizare && $errors->has('reluata_la'))
                                            <p class="eroare-reluare">{{ $errors->first('reluata_la') }}</p>
                                        @endif

                                        <div class="reluare-actiuni">
                                            <button type="submit" class="btn btn-primar btn-confirm-reluare">Confirmă reluarea</button>
                                            <button
                                                type="button"
                                                class="btn btn-secundar btn-cancel-reluare"
                                                data-target="dropdown-{{ $sesizare->id_sesizare }}">
                                                Anulează
                                            </button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="6" class="gol">Nu aveți sesizări active care așteaptă reluarea activității.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </main>

    <script src="{{ asset('js/reluari.js') }}?v=1" defer></script>
</body>
</html>
