@php
    $utilizator = auth()->user();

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
    <title>Opriri și reluări · M.E.S.H.</title>

    <link rel="stylesheet" href="{{ asset('css/operator.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=1">
    <script src="{{ asset('js/comun.js') }}" defer></script>
    <script src="{{ asset('js/opriri.js') }}?v=1" defer></script>
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
</head>
<body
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

    <main class="continut lat">
        <section class="titlu-pagina">
            <div>
                <h1>Opriri și reluări producție</h1>
                <p>Înregistrează oprirea efectivă a echipamentelor, confirmă reluarea producției și consultă istoricul staționărilor.</p>
            </div>
        </section>

        <!-- 1. Formular înregistrare oprire nouă (C-25) -->
        <section class="card-formular" aria-labelledby="titlu-oprire">
            <form id="form-oprire" method="POST" action="{{ route('operator-oprire-store') }}">
                @csrf

                <fieldset class="bloc-campuri">
                    <legend id="titlu-oprire">Înregistrare oprire echipament</legend>

                    <div class="grila patru">
                        <label class="camp">Operator
                            <input
                                type="text"
                                value="{{ $utilizator->nume_complet ?? '' }}"
                                readonly>
                        </label>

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
                            <select id="select-echipament" name="id_echipament" required>
                                <option value="">Selectează echipamentul…</option>
                                @foreach ($echipamente ?? [] as $echipament)
                                    <option
                                        value="{{ $echipament->id_echipament }}"
                                        data-hala="{{ $echipament->hala ?? '' }}"
                                        @selected((string) old('id_echipament') === (string) $echipament->id_echipament)>
                                        {{ $echipament->denumire }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <label class="camp">Data și ora efectivă a opririi
                            <input
                                type="datetime-local"
                                id="data-ora-oprire"
                                name="oprita_la"
                                value="{{ old('oprita_la', now()->format('Y-m-d\TH:i')) }}"
                                required>
                        </label>
                    </div>
                </fieldset>

                <fieldset class="bloc-campuri">
                    <legend>Asociere sesizare și stare producție</legend>

                    <div class="grila trei">
                        <label class="camp">Sesizare asociată <span class="indiciu">(opțional — altfel se creează automat)</span>
                            <select id="select-sesizare" name="id_sesizare">
                                <option value="">Creează automat sesizare pentru această oprire</option>
                                @foreach ($sesizariDeschise ?? [] as $sesizare)
                                    <option
                                        value="{{ $sesizare->id_sesizare }}"
                                        data-echipament="{{ $sesizare->id_echipament }}"
                                        @selected((string) old('id_sesizare') === (string) $sesizare->id_sesizare)>
                                        #{{ $sesizare->id_sesizare }} · {{ \Illuminate\Support\Str::limit($sesizare->descriere, 45) }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <label class="camp">Descriere / motiv oprire <span class="indiciu">(necesar dacă nu alegi o sesizare)</span>
                            <input
                                type="text"
                                id="motiv-oprire"
                                name="descriere"
                                maxlength="255"
                                value="{{ old('descriere') }}"
                                placeholder="Ex. Defecțiune ax principal, lipsă material…">
                        </label>

                        <div class="camp">Stare la momentul opririi
                            <label class="bifa-optiune">
                                <input type="checkbox" name="executa_comanda" value="1" @checked(old('executa_comanda'))>
                                <span>Executa o comandă în momentul opririi</span>
                            </label>
                            <label class="bifa-optiune">
                                <input type="checkbox" name="necesita_reparatie" value="1" @checked(old('necesita_reparatie', true))>
                                <span>Necesită reparație (mentenanță)</span>
                            </label>
                        </div>
                    </div>
                </fieldset>

                @if ($errors->any())
                    <p class="mesaj-form" role="alert">{{ $errors->first() }}</p>
                @endif

                <footer class="form-subsol">
                    <button type="reset" class="btn btn-secundar">Resetează</button>
                    <button type="submit" class="btn btn-primar" id="btn-inregistreaza-oprire">Înregistrează oprirea</button>
                </footer>
            </form>
        </section>

        <!-- 2. Opriri active - așteaptă confirmarea reluării producției (C-25, C-26, C-27) -->
        <section class="sectiune-bloc" aria-labelledby="titlu-active">
            <div class="cap-sectiune">
                <h2 id="titlu-active">Echipamente oprite în prezent</h2>
                <span class="indiciu">Finalizarea reparației nu închide automat oprirea; confirmă momentul efectiv al reluării.</span>
            </div>

            <div class="tabel-cadru">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>Hală / Echipament</th>
                            <th>Oprit efectiv la</th>
                            <th>Detalii oprire</th>
                            <th>Stadiu mentenanță</th>
                            <th>Durată scursă</th>
                            <th>Data și ora reluării producției</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($opririActive ?? [] as $oprire)
                            <tr>
                                <td>
                                    <strong>{{ $oprire->echipament->denumire ?? '—' }}</strong>
                                    <div class="subtext">{{ $oprire->echipament->hala ?? '' }} · Sesizare #{{ $oprire->id_sesizare }}</div>
                                </td>
                                <td class="nr">{{ $oprire->oprita_la?->format('d.m.Y H:i') ?? '—' }}</td>
                                <td>
                                    <span class="eticheta {{ $oprire->executa_comanda ? 'scazut' : 'arhivat' }}">
                                        {{ $oprire->executa_comanda ? 'În comandă' : 'Fără comandă' }}
                                    </span>
                                    @if ($oprire->necesita_reparatie)
                                        <span class="eticheta rosu">Necesită reparație</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="eticheta {{ $oprire->clasa_stadiu ?? 'scazut' }}">
                                        {{ $oprire->stadiu_text ?? 'Oprit — în așteptarea reluării' }}
                                    </span>
                                </td>
                                <td class="nr" data-oprita-la="{{ $oprire->oprita_la?->toIso8601String() }}">
                                    {{ $oprire->durataFormatata() }}
                                </td>
                                <td>
                                    <form class="form-reluare" method="POST" action="{{ route('operator-oprire-relua', $oprire->id_oprire) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input
                                            type="datetime-local"
                                            name="reluata_la"
                                            value="{{ now()->format('Y-m-d\TH:i') }}"
                                            required>
                                        <button type="submit" class="btn btn-primar btn-mic">Confirmă reluarea</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="gol">Nu există echipamente oprite în acest moment.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- 3. Istoricul opririlor și reluărilor (C-26, C-27) -->
        <section class="sectiune-bloc" aria-labelledby="titlu-istoric">
            <div class="cap-sectiune">
                <h2 id="titlu-istoric">Istoric opriri și reluări</h2>

                <form method="GET" action="{{ route('opriri-reluari') }}" class="filtru-istoric">
                    <select name="echipament" onchange="this.form.submit()">
                        <option value="">Toate echipamentele</option>
                        @foreach ($echipamente ?? [] as $echipament)
                            <option
                                value="{{ $echipament->id_echipament }}"
                                @selected((string) request('echipament') === (string) $echipament->id_echipament)>
                                {{ $echipament->hala }} · {{ $echipament->denumire }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="tabel-cadru">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>Echipament</th>
                            <th>1. Oprire efectivă</th>
                            <th>2. Raportare sesizare</th>
                            <th>3. Preluare intervenție</th>
                            <th>4. Finalizare reparație</th>
                            <th>5. Reluare producție</th>
                            <th class="nr">Durată totală</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($istoricOpriri ?? [] as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->echipament->denumire ?? '—' }}</strong>
                                    <div class="subtext">{{ $item->echipament->hala ?? '' }}</div>
                                </td>
                                <td class="nr">{{ $item->oprita_la?->format('d.m.Y H:i') ?? '—' }}</td>
                                <td class="nr">{{ $item->raportata_la_fmt ?? '—' }}</td>
                                <td class="nr">{{ $item->preluata_la_fmt ?? '—' }}</td>
                                <td class="nr">{{ $item->finalizata_la_fmt ?? '—' }}</td>
                                <td class="nr">
                                    @if ($item->reluata_la)
                                        {{ $item->reluata_la->format('d.m.Y H:i') }}
                                    @else
                                        <span class="eticheta scazut">Încă oprit</span>
                                    @endif
                                </td>
                                <td class="nr"><strong>{{ $item->durataFormatata() }}</strong></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="gol">Nu există înregistrări în istoricul opririlor.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    @if (session('succes'))
        <div class="anunt vizibil" id="anunt" role="status" aria-live="polite">{{ session('succes') }}</div>
    @else
        <div class="anunt" id="anunt" role="status" aria-live="polite"></div>
    @endif
</body>
</html>