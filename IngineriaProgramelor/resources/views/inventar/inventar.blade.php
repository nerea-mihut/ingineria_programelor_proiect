<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Inventar · M.E.S.H.</title>
    <link rel="stylesheet" href="{{ asset('css/inventar.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('css/inventar-istoric.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=1">
    <script src="{{ asset('js/inventar.js') }}?v=8" defer></script>
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
</head>
@php
    $esteMecanic = ($utilizator['rol'] ?? '') === 'mecanic';
@endphp
<body
    data-este-mecanic="{{ $esteMecanic ? '1' : '0' }}"
    data-date="{{ route('inventar-date', [], false) }}"
    @unless($esteMecanic)
    data-adauga="{{ route('inventar-adauga', [], false) }}"
    data-actualizeaza="{{ route('inventar-actualizeaza', [], false) }}"
    data-arhiveaza="{{ route('inventar-arhiveaza', [], false) }}"
    data-istoric="{{ route('inventar-istoric', [], false) }}"
    data-raport="{{ route('inventar-raport', [], false) }}"
    @endunless
    data-stoc="{{ route('inventar-stoc', [], false) }}"
    data-istoricul-meu="{{ route('inventar-istoricul-meu', [], false) }}"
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

        <div style="display:none" aria-hidden="true">
            <button type="button" id="btn-deconectare">Deconectare</button>
        </div>
    </header>

    <main class="continut">
        <section class="titlu-pagina">
            <div>
                <h1>Inventar piese</h1>
                @if($esteMecanic)
                    <p>Vezi stocul și scazi piesele folosite. Fiecare modificare rămâne în istoric.</p>
                @else
                    <p>Vezi stocul, adaugi piese noi și ajustezi cantitățile. Fiecare modificare rămâne în istoric.</p>
                @endif
            </div>
            <div class="butoane-titlu">
                <a class="btn btn-secundar" href="{{ route('panou') }}">← Înapoi</a>
                @unless($esteMecanic)
                    <button type="button" class="btn btn-secundar" id="btn-istoric">Istoric și raport</button>
                    <button type="button" class="btn btn-primar" id="btn-adauga">+ Adaugă piesă</button>
                @endunless
            </div>
        </section>

        <section class="unelte">
            <input type="search" id="cautare" placeholder="Caută după cod sau denumire…" autocomplete="off"
                   aria-label="Caută după cod sau denumire">
            <label class="bifa">
                <input type="checkbox" id="arata-arhivate">
                Arată piesele arhivate
            </label>
            @if($esteMecanic)
                <button type="button" class="btn btn-secundar" id="btn-istoricul-meu">Istoricul meu</button>
            @endif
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
                        <th class="nr">Utilizabil</th>
                        <th class="nr">Defect</th>
                        <th class="nr">De verificat</th>
                        <th class="nr">Total</th>
                        <th class="nr">Prag minim</th>
                        <th>Stare</th>
                        <th class="actiuni">Acțiuni</th>
                    </tr>
                </thead>
                <tbody id="corp-tabel"></tbody>
            </table>
            <p class="gol" id="mesaj-gol" hidden></p>
        </section>
    </main>

    <datalist id="lista-hale"></datalist>

    @unless($esteMecanic)
    <!-- Adaugare / editare piesa -->
    <dialog id="dlg-articol" class="dialog">
        <form id="form-articol">
            <header class="dialog-cap">
                <h2 id="titlu-articol">Adaugă piesă</h2>
                <button type="button" class="inchide" data-inchide aria-label="Închide">×</button>
            </header>

            <div class="grila">
                <label class="camp">Cod piesă
                    <input name="cod" maxlength="60" required autocomplete="off">
                </label>
                <label class="camp">Denumire
                    <input name="denumire" maxlength="150" required autocomplete="off">
                </label>
                <label class="camp">Producător
                    <input name="producator" maxlength="120" required autocomplete="off">
                </label>
                <label class="camp">Categorie
                    <input name="categorie" maxlength="100" required list="lista-categorii" autocomplete="off">
                </label>
                <label class="camp">Prag minim
                    <input name="prag_minim" type="number" min="0" step="1" value="0" required>
                </label>
            </div>
            <datalist id="lista-categorii"></datalist>

            <fieldset class="initial" id="bloc-initial">
                <legend>Stoc inițial (opțional) · cantități pe stări</legend>
                <div class="grila trei">
                    <label class="camp">Hală
                        <input name="hala" maxlength="100" list="lista-hale" autocomplete="off" placeholder="Hala 1">
                    </label>
                    <label class="camp">Rotomat
                        <input name="rotomat" maxlength="30" autocomplete="off">
                    </label>
                    <label class="camp">Raft
                        <input name="raft" maxlength="30" autocomplete="off">
                    </label>
                </div>
                <div class="grila trei cantitati" id="cantitati-initiale"></div>
            </fieldset>

            <p class="mesaj-form" id="mesaj-articol" role="alert" hidden></p>

            <footer class="dialog-subsol">
                <button type="button" class="btn btn-pericol" id="btn-arhiveaza" hidden>Arhivează</button>
                <span class="spatiu"></span>
                <button type="button" class="btn btn-secundar" data-inchide>Anulează</button>
                <button type="submit" class="btn btn-primar">Salvează</button>
            </footer>
        </form>
    </dialog>
    @endunless

    <!-- Stoc: adaugare / scadere -->
    <dialog id="dlg-stoc" class="dialog lat">
        <form id="form-stoc">
            <header class="dialog-cap">
                <h2 id="titlu-stoc">Stoc</h2>
                <button type="button" class="inchide" data-inchide aria-label="Închide">×</button>
            </header>

            <div class="tabel-cadru mic">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>Hală</th>
                            <th>Rotomat</th>
                            <th>Raft</th>
                            <th>Stare</th>
                            <th class="nr">Cantitate</th>
                        </tr>
                    </thead>
                    <tbody id="corp-pozitii"></tbody>
                </table>
                <p class="gol" id="gol-pozitii" hidden>Piesa nu are încă stoc înregistrat.</p>
            </div>

            <div class="grila">
                <label class="camp">Operație
                    <select name="operatie">
                        @unless($esteMecanic)
                        <option value="receptie">Adaugă piese (recepție)</option>
                        @endunless
                        <option value="scadere">Scade piese (corecție)</option>
                        @unless($esteMecanic)
                        <option value="eliminare">Elimină din stoc (piese defecte)</option>
                        @endunless
                    </select>
                </label>
                <label class="camp">Cantitate
                    <input name="cantitate" type="number" min="1" step="1" required placeholder="Număr de bucăți">
                </label>
                <label class="camp lat-doua">Poziție
                    <select name="pozitie"></select>
                </label>
            </div>

            <div class="grila" id="bloc-nou" hidden>
                <label class="camp">Hală nouă
                    <input name="hala" maxlength="100" list="lista-hale" autocomplete="off" placeholder="Hala 1">
                </label>
                <label class="camp">Rotomat
                    <input name="rotomat" maxlength="30" autocomplete="off">
                </label>
                <label class="camp">Raft
                    <input name="raft" maxlength="30" autocomplete="off">
                </label>
                <label class="camp">Stare
                    <select name="stare"></select>
                </label>
            </div>

            <label class="camp">Motiv <span class="indiciu" id="indiciu-motiv">{{ $esteMecanic ? '(obligatoriu)' : '(opțional la recepție)' }}</span>
                <input name="motiv" maxlength="255" autocomplete="off" placeholder="{{ $esteMecanic ? 'De exemplu: piesă folosită la intervenție' : 'De exemplu: livrare nouă, piesă ruptă, inventariere' }}">
            </label>

            <p class="mesaj-form" id="mesaj-stoc" role="alert" hidden></p>

            <footer class="dialog-subsol">
                <span class="spatiu"></span>
                <button type="button" class="btn btn-secundar" data-inchide>Închide</button>
                <button type="submit" class="btn btn-primar">Salvează</button>
            </footer>
        </form>
    </dialog>

    @unless($esteMecanic)
    <!-- Istoric inventar + raport (pagina mare, butoane sus) -->
    <dialog id="dlg-istoric" class="ecran-intreg">
        <form id="form-istoric">
            <div class="bara-istoric">
                <button type="button" class="btn-mare btn-inapoi" data-inchide>← Înapoi</button>
                <button type="button" class="btn-mare btn-raport" id="btn-raport">⬇ Descarcă raport</button>
                <button type="button" class="btn-mare btn-filtre" id="btn-filtre" aria-expanded="false" aria-controls="panou-filtre">Filtre ▾</button>
            </div>

            <div class="corp-istoric-ecran">
                <h2 class="titlu-istoric">Istoric inventar</h2>

                <div class="perioade" role="group" aria-label="Perioadă">
                    <button type="button" class="chip activ" data-perioada="tot">Tot</button>
                    <button type="button" class="chip" data-perioada="0">Azi</button>
                    <button type="button" class="chip" data-perioada="6">7 zile</button>
                    <button type="button" class="chip" data-perioada="29">30 zile</button>
                </div>

                <div class="filtre-istoric" id="panou-filtre" hidden>
                    <label class="camp">De la
                        <input name="de_la" type="date">
                    </label>
                    <label class="camp">Până la
                        <input name="pana_la" type="date">
                    </label>
                    <label class="camp">Tip mișcare
                        <select name="tip">
                            <option value="">Toate</option>
                            <option value="receptie">Recepție</option>
                            <option value="eliberare">Eliberare</option>
                            <option value="corectie">Corecție</option>
                            <option value="eliminare">Eliminare</option>
                            <option value="reintroducere">Reintroducere</option>
                        </select>
                    </label>
                    <label class="camp">Cod sau denumire
                        <input name="cautare" type="search" maxlength="100" autocomplete="off">
                    </label>
                </div>

                <p class="sumar-istoric" id="sumar-istoric" role="status"></p>
                <p class="mesaj-form" id="mesaj-istoric" role="alert" hidden></p>

                <div class="istoric-cadru">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th>Data și ora</th>
                                <th>Tip</th>
                                <th>Cod</th>
                                <th>Denumire</th>
                                <th>Amplasare</th>
                                <th>Stare</th>
                                <th class="nr">Variație</th>
                                <th>Motiv</th>
                                <th>Utilizator</th>
                                <th>Intervenție / echipament</th>
                            </tr>
                        </thead>
                        <tbody id="corp-istoric"></tbody>
                    </table>
                    <p class="gol" id="gol-istoric" hidden>Nicio mișcare pentru filtrele alese.</p>
                </div>

                <div class="paginare">
                    <button type="button" class="btn-mare" id="istoric-inapoi">◀ Mai noi</button>
                    <button type="button" class="btn-mare" id="istoric-inainte">Mai vechi ▶</button>
                </div>
            </div>
        </form>
    </dialog>
    @endunless

    @if($esteMecanic)
    <!-- Istoricul personal al mecanicului: doar piesele scazute de el -->
    <dialog id="dlg-istoricul-meu" class="ecran-intreg">
        <div class="dlg-istoric-corp">
            <div class="bara-istoric">
                <button type="button" class="btn-mare btn-inapoi" data-inchide>← Înapoi</button>
                <input type="search" id="cautare-istoricul-meu" class="cautare-istoric" maxlength="100" autocomplete="off"
                       placeholder="Caută după piesă, echipament sau motiv…" aria-label="Caută în istoricul meu">
            </div>

            <div class="corp-istoric-ecran">
                <h2 class="titlu-istoric">Istoricul meu · piese scăzute din stoc</h2>

                <p class="sumar-istoric" id="sumar-istoricul-meu" role="status"></p>
                <p class="mesaj-form" id="mesaj-istoricul-meu" role="alert" hidden></p>

                <div class="istoric-cadru">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th>Data și ora</th>
                                <th>Tip</th>
                                <th>Cod</th>
                                <th>Denumire</th>
                                <th>Amplasare</th>
                                <th>Stare</th>
                                <th class="nr">Scăzut</th>
                                <th>Intervenție / echipament</th>
                                <th>Motiv</th>
                            </tr>
                        </thead>
                        <tbody id="corp-istoricul-meu"></tbody>
                    </table>
                    <p class="gol" id="gol-istoricul-meu" hidden>Nu ai înregistrat încă scăderi din stoc.</p>
                </div>

                <div class="paginare">
                    <button type="button" class="btn-mare" id="istoricul-meu-inapoi">◀ Mai noi</button>
                    <button type="button" class="btn-mare" id="istoricul-meu-inainte">Mai vechi ▶</button>
                </div>
            </div>
        </div>
    </dialog>
    @endif

    <div class="anunt" id="anunt" role="status" aria-live="polite"></div>
</body>
</html>
