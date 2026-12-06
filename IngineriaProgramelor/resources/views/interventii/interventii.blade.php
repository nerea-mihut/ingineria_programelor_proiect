<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Intervenții și sesizări · M.E.S.H.</title>
    <link rel="stylesheet" href="{{ asset('css/inventar.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=1">
    <script src="{{ asset('js/interventii.js') }}?v=1" defer></script>
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
</head>
<body
    data-date="{{ route('interventii-date', [], false) }}"
    data-preia="{{ route('interventii-preia', [], false) }}"
    data-actualizeaza="{{ route('interventii-actualizeaza', [], false) }}"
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
                <h1>Intervenții și sesizări</h1>
                <p>Preiei sesizările raportate, consemnezi constatările tehnice și actualizezi stadiul intervenției.</p>
            </div>
        </section>

        <section class="unelte">
            <input type="search" id="cautare" placeholder="Caută după echipament, hală sau problemă…" autocomplete="off"
                   aria-label="Caută după echipament, hală sau problemă">
            <select id="filtru-stare" aria-label="Filtrează după stadiu" style="max-width: 240px;">
                <option value="">Toate stadiile</option>
                <option value="nepreluata">Nepreluate</option>
                <option value="in_lucru">În lucru (preluate)</option>
                <option value="in_asteptare">În așteptare</option>
                <option value="finalizata">Finalizate (Done)</option>
            </select>
            <label class="bifa">
                <input type="checkbox" id="doar-active" checked>
                Ascunde finalizate (Done)
            </label>
            <span class="sumar" id="sumar" role="status"></span>
        </section>

        <section class="tabel-cadru">
            <table class="tabel">
                <thead>
                    <tr>
                        <th>Prioritate</th>
                        <th>Echipament (Hală)</th>
                        <th>Sesizare raportată</th>
                        <th>Raportată la</th>
                        <th>Mecanic</th>
                        <th>Stadiu</th>
                        <th class="actiuni">Acțiuni</th>
                    </tr>
                </thead>
                <tbody id="corp-tabel"></tbody>
            </table>
            <p class="gol" id="mesaj-gol" hidden></p>
        </section>
    </main>

    <!-- Precizare constatari, lucrari si schimbare stadiu interventie -->
    <dialog id="dlg-interventie" class="dialog lat">
        <form id="form-interventie">
            <header class="dialog-cap">
                <h2 id="titlu-interventie">Intervenție</h2>
                <button type="button" class="inchide" data-inchide aria-label="Închide">×</button>
            </header>

            <div class="tabel-cadru mic" style="padding: 12px 14px; margin-bottom: 14px;">
                <p style="margin: 0 0 6px 0; font-size: 0.85rem; opacity: 0.8;" id="meta-sesizare"></p>
                <p style="margin: 0; font-weight: 500;" id="text-sesizare"></p>
            </div>

            <div class="grila">
                <label class="camp lat-doua">Stadiu intervenție
                    <select name="stare" required>
                        <option value="in_lucru">În lucru (preluată)</option>
                        <option value="in_asteptare">În așteptare</option>
                        <option value="finalizata">Finalizată (Done)</option>
                    </select>
                </label>

                <label class="camp lat-doua" id="bloc-motiv" hidden>Motiv trecere în așteptare <span class="indiciu">(obligatoriu)</span>
                    <input name="motiv_asteptare" maxlength="2000" autocomplete="off"
                           placeholder="De exemplu: lipsă senzor în stoc, piesă comandată">
                </label>

                <label class="camp lat-doua">Constatări tehnice <span class="indiciu">(obligatoriu la Done)</span>
                    <textarea name="constatari" rows="3" maxlength="5000"
                              placeholder="Descrie cauza defecțiunii constatate (ce și cum a fost problema)…"></textarea>
                </label>

                <label class="camp lat-doua">Lucrări efectuate <span class="indiciu">(opțional)</span>
                    <textarea name="lucrari_efectuate" rows="3" maxlength="5000"
                              placeholder="Descrie operațiile realizate și piesele înlocuite…"></textarea>
                </label>
            </div>

            <div class="tabel-cadru mic" style="margin-top: 14px;">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>Moment</th>
                            <th>Mecanic</th>
                            <th>Acțiune</th>
                            <th>Detalii</th>
                        </tr>
                    </thead>
                    <tbody id="corp-istoric"></tbody>
                </table>
                <p class="gol" id="gol-istoric" hidden>Nu există înregistrări în istoric.</p>
            </div>

            <p class="mesaj-form" id="mesaj-interventie" role="alert" hidden></p>

            <footer class="dialog-subsol">
                <span class="spatiu"></span>
                <button type="button" class="btn btn-secundar" data-inchide>Închide</button>
                <button type="submit" class="btn btn-primar">Salvează</button>
            </footer>
        </form>
    </dialog>

    <div class="anunt" id="anunt" role="status" aria-live="polite"></div>
</body>
</html>