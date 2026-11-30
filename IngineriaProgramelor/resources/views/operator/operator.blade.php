@php
    $utilizator = auth()->user();

    // Extrage automat lista unică de hale din tabela echipament, dacă nu este trimisă separat din controller
    $listaHale = $hale ?? collect($echipamente ?? [])
        ->pluck('hala')
        ->filter()
        ->unique()
        ->sort()
        ->values();
@endphp
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Operator · M.E.S.H.</title>

    <link rel="stylesheet" href="{{ asset('css/operator.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=1">
    <script src="{{ asset('js/comun.js') }}" defer></script>
    <script src="{{ asset('js/operator.js') }}?v=1" defer></script>
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
</head>
<body
    data-raporteaza="{{ route('operator-raporteaza', [], false) }}"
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

        <!-- Deconectarea se face din meniul din stânga sus; butonul rămâne ascuns. -->
        <button type="button" id="btn-deconectare" hidden>Deconectare</button>
    </header>

    <main class="continut">
        <section class="titlu-pagina">
            <div>
                <h1>Raportare operator</h1>
                <p>Completează datele echipamentului și stației pentru a înregistra o raportare în hală.</p>
            </div>
        </section>

        <section class="card-formular" aria-labelledby="titlu-formular">
            <form id="form-raportare" method="POST" action="{{ route('operator-raporteaza') }}">
                @csrf

                <!-- Date completate automat -->
                <fieldset class="bloc-campuri">
                    <legend id="titlu-formular">Date operator și moment raportare (completate automat)</legend>

                    <div class="grila patru">
                        <label class="camp">ID utilizator
                            <input
                                type="text"
                                id="id-utilizator"
                                name="utilizator_id"
                                value="{{ old('utilizator_id', $utilizator->id ?? '') }}"
                                readonly
                                required>
                        </label>

                        <label class="camp">Nume
                            <input
                                type="text"
                                id="nume-operator"
                                name="nume"
                                value="{{ old('nume', $utilizator->nume ?? '') }}"
                                readonly
                                required>
                        </label>

                        <label class="camp">Prenume
                            <input
                                type="text"
                                id="prenume-operator"
                                name="prenume"
                                value="{{ old('prenume', $utilizator->prenume ?? '') }}"
                                readonly
                                required>
                        </label>

                        <label class="camp">Data și ora raportării
                            <input
                                type="datetime-local"
                                id="data-ora"
                                name="data_ora_raportare"
                                value="{{ old('data_ora_raportare', now()->format('Y-m-d\TH:i')) }}"
                                required>
                        </label>
                    </div>
                </fieldset>

                <!-- Date selectate din tabela echipament și stație -->
                <fieldset class="bloc-campuri">
                    <legend>Localizare și echipament</legend>

                    <div class="grila trei">
                        <label class="camp">Hală
                            <select id="select-hala" name="hala" required>
                                <option value="">Selectează hala…</option>
                                @foreach ($listaHale as $hala)
                                    <option value="{{ $hala }}" @selected(old('hala') === $hala)>
                                        {{ $hala }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <label class="camp">Echipament
                            <select id="select-echipament" name="echipament_id" required>
                                <option value="">Selectează echipamentul…</option>
                                @foreach ($echipamente ?? [] as $echipament)
                                    @php
                                        $numeEchipament = $echipament->denumire ?? $echipament->nume ?? $echipament->cod ?? ('Echipament #' . $echipament->id);
                                    @endphp
                                    <option
                                        value="{{ $echipament->id }}"
                                        data-hala="{{ $echipament->hala ?? '' }}"
                                        @selected((string) old('echipament_id') === (string) $echipament->id)>
                                        {{ $numeEchipament }}@if(!empty($echipament->cod) && $numeEchipament !== $echipament->cod) ({{ $echipament->cod }})@endif
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <label class="camp">Stația (1–20)
                            <select id="select-statia" name="statia" required>
                                <option value="">Selectează stația…</option>
                                @for ($i = 1; $i <= 20; $i++)
                                    <option value="{{ $i }}" @selected((string) old('statia') === (string) $i)>
                                        Stația {{ $i }}
                                    </option>
                                @endfor
                            </select>
                        </label>
                    </div>
                </fieldset>

                <!-- Câmp opțional pentru descrierea problemei -->
                <label class="camp">
                    Problemă raportată <span class="indiciu">(opțional)</span>
                    <textarea
                        id="problema-raportata"
                        name="problema"
                        rows="4"
                        maxlength="1000"
                        placeholder="Descrie pe scurt problema observată la echipament sau stație (lasă gol dacă nu există o defecțiune)…">{{ old('problema') }}</textarea>
                </label>

                @if ($errors->any())
                    <p class="mesaj-form" id="mesaj-raportare" role="alert">
                        {{ $errors->first() }}
                    </p>
                @else
                    <p class="mesaj-form" id="mesaj-raportare" role="alert" hidden></p>
                @endif

                <footer class="form-subsol">
                    <button type="reset" class="btn btn-secundar" id="btn-reseteaza">Resetează</button>
                    <button type="submit" class="btn btn-primar" id="btn-trimite">Trimite raportarea</button>
                </footer>
            </form>
        </section>
    </main>

    @if (session('succes'))
        <div class="anunt vizibil" id="anunt" role="status" aria-live="polite">{{ session('succes') }}</div>
    @else
        <div class="anunt" id="anunt" role="status" aria-live="polite"></div>
    @endif
</body>
</html>