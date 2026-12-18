<!doctype html>
<html lang="ro">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>Centru de Comandă · M.E.S.H.</title>

    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=1" />
    <link rel="stylesheet" href="{{ asset('css/admin_general.css') }}?v=5" />
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
    <script src="{{ asset('js/admin_general.js') }}?v=7" defer></script>
  </head>

  <body
    data-tablou-url="{{ route('centru-admin.tablou-date', [], false) }}"
    data-inventar-url="{{ route('centru-admin.inventar-date', [], false) }}"
    data-inventar-export-url="{{ route('centru-admin.inventar-export', [], false) }}"
    data-praguri-url="{{ route('centru-admin.praguri-date', [], false) }}"
    data-praguri-salveaza-url="{{ route('centru-admin.praguri-salveaza', [], false) }}"
    data-praguri-export-url="{{ route('centru-admin.praguri-export', [], false) }}"
    data-mentenanta-url="{{ route('centru-admin.mentenanta-date', [], false) }}"
    data-mentenanta-export-url="{{ route('centru-admin.mentenanta-export', [], false) }}"
    data-export-config-url="{{ route('centru-admin.export-config', [], false) }}"
    data-export-preview-url="{{ route('centru-admin.export-previzualizare', [], false) }}"
    data-export-descarca-url="{{ route('centru-admin.export-descarca', [], false) }}"
    data-harta-url="{{ route('harta', [], false) }}"
    data-login-url="{{ route('login', [], false) }}"
    data-deconectare-url="{{ route('deconectare', [], false) }}"
  >
    <header class="topbar">
      <a class="brand" href="{{ route('panou') }}">
        <span class="logo" aria-hidden="true">
          <svg
            width="22"
            height="22"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
          >
            <rect x="4" y="3" width="16" height="18" rx="2"></rect>
            <path d="M8 3v7h8V3M12 10v4M8 17h8"></path>
          </svg>
        </span>
        <span class="brand-text">
          <strong>M.E.S.H.</strong>
          <span>Mentenanță, Erori, Stocuri, Hală</span>
        </span>
      </a>

      <div class="topbar-actions">
        <a class="ca-btn ca-btn-harta" href="{{ route('harta') }}" target="_blank" rel="noopener">
          <span class="ca-dot-live" aria-hidden="true"></span>
          Hartă live
        </a>
      </div>
    </header>

    <main class="ca-continut">
      <section class="ca-hero">
        <div>
          <span class="ca-eyebrow">Modul dedicat · Administrator General</span>
          <h1>Centru de Comandă &amp; Raportare</h1>
          <p class="ca-subtitle">
            Supraveghere operațională cross-departament, rapoarte filtrate de inventar, praguri minime,
            analiză downtime și export configurabil.
          </p>
        </div>
      </section>

      <nav class="ca-tabs" role="tablist" aria-label="Secțiuni Centru de Comandă">
        <button
          type="button"
          class="ca-tab activ"
          role="tab"
          id="tab-btn-tablou"
          data-tab="tablou"
          aria-selected="true"
          aria-controls="panel-tablou"
        >
          <span>1. Tablou de Bord &amp; Live</span>
        </button>

        <button
          type="button"
          class="ca-tab"
          role="tab"
          id="tab-btn-inventar"
          data-tab="inventar"
          aria-selected="false"
          aria-controls="panel-inventar"
        >
          <span>2. Rapoarte Inventar</span>
        </button>

        <button
          type="button"
          class="ca-tab"
          role="tab"
          id="tab-btn-praguri"
          data-tab="praguri"
          aria-selected="false"
          aria-controls="panel-praguri"
        >
          <span>3. Alerte &amp; Praguri</span>
        </button>

        <button
          type="button"
          class="ca-tab"
          role="tab"
          id="tab-btn-mentenanta"
          data-tab="mentenanta"
          aria-selected="false"
          aria-controls="panel-mentenanta"
        >
          <span>4. Mentenanță &amp; Downtime</span>
        </button>

        <button
          type="button"
          class="ca-tab"
          role="tab"
          id="tab-btn-export"
          data-tab="export"
          aria-selected="false"
          aria-controls="panel-export"
        >
          <span>5. Export Configurabil</span>
          <span class="ca-tab-tag">CSV/PDF</span>
        </button>
      </nav>

      <!-- =================================================================
           TAB 1: TABLOU DE BORD EXECUTIV & SUPRAVEGHERE LIVE (ETAPA 1)
           ================================================================= -->
      <section
        class="ca-panel"
        id="panel-tablou"
        role="tabpanel"
        aria-labelledby="tab-btn-tablou"
      >
        <div class="ca-eroare" id="tablou-eroare" role="alert" hidden></div>

        <!-- 4 Carduri KPI -->
        <div class="ca-kpi-grid ca-kpi-4" aria-label="Indicatori cheie de performanță">
          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Echipamente</span>
            </div>
            <div class="ca-kpi-valoare" id="kpi-disp-val">—</div>
            <p class="ca-kpi-sub" id="kpi-disp-sub">Se încarcă echipamentele…</p>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Sesizări deschise</span>
            </div>
            <div class="ca-kpi-valoare" id="kpi-sesizari-val">—</div>
            <div class="ca-kpi-stats" id="kpi-sesizari-stats">
              <span>Nepreluate: <strong id="kpi-ses-nepreluate">0</strong></span>
              <span>În lucru: <strong id="kpi-ses-in-lucru">0</strong></span>
              <span>În așteptare: <strong id="kpi-ses-in-asteptare">0</strong></span>
              <span>Repaus: <strong id="kpi-ses-repaus">0</strong></span>
            </div>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Alerte stoc</span>
            </div>
            <div class="ca-kpi-valoare">
              <span id="kpi-stoc-val">—</span>
              <span class="ca-kpi-unit" id="kpi-stoc-unit"></span>
            </div>
            <p class="ca-kpi-sub" id="kpi-stoc-sub">—</p>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Conturi</span>
            </div>
            <div class="ca-kpi-valoare">
              <span id="kpi-conturi-val">—</span>
              <span class="ca-kpi-unit" id="kpi-conturi-unit"></span>
            </div>
            <p class="ca-kpi-sub" id="kpi-conturi-sub">—</p>
          </article>
        </div>

        <!-- 2 Grafice native SVG -->
        <div class="ca-charts-grid">
          <section class="ca-card" aria-labelledby="titlu-grafic-hale">
            <div class="ca-card-head">
              <div>
                <h2 id="titlu-grafic-hale">Distribuția stării utilajelor pe hale</h2>
                <p class="ca-card-note">Situația curentă pe fiecare hală · grafic SVG local.</p>
              </div>
              <a class="ca-link-mic" href="{{ route('harta') }}" target="_blank" rel="noopener">
                Deschide harta →
              </a>
            </div>

            <div class="ca-legenda" aria-label="Legendă stări utilaje">
              <span><i class="ca-sw ca-sw-verde"></i> Funcționează</span>
              <span><i class="ca-sw ca-sw-rosu"></i> Nepreluat</span>
              <span><i class="ca-sw ca-sw-galben"></i> În lucru</span>
              <span><i class="ca-sw ca-sw-albastru"></i> În așteptare</span>
              <span><i class="ca-sw ca-sw-gri"></i> Inactiv</span>
            </div>

            <div class="ca-chart-box" id="chart-hale"></div>
          </section>

          <section class="ca-card" aria-labelledby="titlu-grafic-evolutie">
            <div class="ca-card-head">
              <div>
                <h2 id="titlu-grafic-evolutie">Evoluție zilnică: Sesizări vs Mișcări de stoc</h2>
                <p class="ca-card-note">Volumul zilnic al defecțiunilor raportate și al operațiilor de inventar.</p>
              </div>
              <div class="ca-segment" role="group" aria-label="Interval grafic">
                <button type="button" class="ca-seg-btn activ" data-zile="14">14 zile</button>
                <button type="button" class="ca-seg-btn" data-zile="30">30 zile</button>
              </div>
            </div>

            <div class="ca-legenda" aria-label="Legendă evoluție zilnică">
              <span><i class="ca-sw ca-sw-portocaliu"></i> Mișcări stoc (total)</span>
              <span><i class="ca-sw ca-sw-rosu"></i> Sesizări raportate</span>
              <span><i class="ca-sw ca-sw-albastru"></i> Eliberări piese</span>
            </div>

            <div class="ca-chart-box" id="chart-evolutie"></div>
          </section>
        </div>

        <!-- Coadă operativă live (RF-019) -->
        <section class="ca-card" aria-labelledby="titlu-coada">
          <div class="ca-card-head">
            <div>
              <h2 id="titlu-coada">
                Coadă operativă live · Sesizări deschise
                <span class="ca-count-badge" id="coada-count">0</span>
              </h2>
              <p class="ca-card-note">
                Sesizările de prioritate 1 apar primele, strict de la cea mai veche la cea mai nouă.
              </p>
            </div>
            <div class="ca-coada-filtre">
              <div class="ca-chip-group" id="coada-filtre-stadiu" role="group" aria-label="Filtrează coada">
                <button type="button" class="ca-filter-chip activ" data-filtru="toate">Toate</button>
                <button type="button" class="ca-filter-chip" data-filtru="p1">Doar P1</button>
                <button type="button" class="ca-filter-chip" data-filtru="nepreluata">Nepreluate</button>
                <button type="button" class="ca-filter-chip" data-filtru="in_lucru">În lucru</button>
                <button type="button" class="ca-filter-chip" data-filtru="in_asteptare">În așteptare</button>
              </div>
              <input
                type="search"
                id="coada-cautare"
                class="ca-input"
                placeholder="Caută echipament, hală, problemă…"
                autocomplete="off"
                aria-label="Caută în coada operativă"
              />
            </div>
          </div>

          <div class="ca-table-wrap">
            <table class="ca-table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Prioritate</th>
                  <th>Echipament &amp; Hală</th>
                  <th>Problemă raportată</th>
                  <th>Operator</th>
                  <th>Stadiu</th>
                  <th>Responsabil</th>
                  <th>Raportată / Vechime</th>
                  <th>Oprire</th>
                </tr>
              </thead>
              <tbody id="coada-body"></tbody>
            </table>
            <p class="ca-empty" id="coada-gol" hidden>
              Nu există sesizări deschise pentru filtrul selectat. Toate utilajele sunt în parametri normali.
            </p>
          </div>
        </section>
      </section>

      <!-- =================================================================
           TAB 2: RAPOARTE AVANSATE DE INVENTAR (C-32, C-11, C-09) — ETAPA 2
           ================================================================= -->
      <section
        class="ca-panel"
        id="panel-inventar"
        role="tabpanel"
        aria-labelledby="tab-btn-inventar"
        hidden
      >
        <div class="ca-eroare" id="inv-eroare" role="alert" hidden></div>

        <!-- Filtre server-side (C-32) -->
        <section class="ca-card" aria-labelledby="titlu-inv-filtre">
          <div class="ca-card-head">
            <div>
              <h2 id="titlu-inv-filtre">Rapoarte avansate de inventar</h2>
              <p class="ca-card-note">
                Filtrare server-side după perioadă, categorie, amplasare completă (hală / rotomat / raft),
                stare stoc, tip mișcare, utilizator și prag minim. Exportul CSV respectă integral filtrele active.
              </p>
            </div>
            <div class="ca-chip-group" id="inv-perioade-rapide" role="group" aria-label="Perioade rapide">
              <button type="button" class="ca-filter-chip activ" data-zile="">Tot</button>
              <button type="button" class="ca-filter-chip" data-zile="0">Azi</button>
              <button type="button" class="ca-filter-chip" data-zile="6">7 zile</button>
              <button type="button" class="ca-filter-chip" data-zile="29">30 zile</button>
              <button type="button" class="ca-filter-chip" data-zile="89">90 zile</button>
            </div>
          </div>

          <form class="ca-filter-grid" id="form-inv-filtre" autocomplete="off">
            <label class="ca-field">
              <span>De la</span>
              <input type="date" name="de_la" class="ca-control" />
            </label>
            <label class="ca-field">
              <span>Până la</span>
              <input type="date" name="pana_la" class="ca-control" />
            </label>
            <label class="ca-field">
              <span>Categorie</span>
              <select name="categorie" id="inv-sel-categorie" class="ca-control">
                <option value="">Toate categoriile</option>
              </select>
            </label>
            <label class="ca-field">
              <span>Hală</span>
              <select name="hala" id="inv-sel-hala" class="ca-control">
                <option value="">Toate halele</option>
              </select>
            </label>
            <label class="ca-field">
              <span>Rotomat</span>
              <select name="rotomat" id="inv-sel-rotomat" class="ca-control">
                <option value="">Toate rotomatele</option>
              </select>
            </label>
            <label class="ca-field">
              <span>Raft</span>
              <select name="raft" id="inv-sel-raft" class="ca-control">
                <option value="">Toate rafturile</option>
              </select>
            </label>
            <label class="ca-field">
              <span>Stare stoc</span>
              <select name="stare" class="ca-control">
                <option value="">Toate stările</option>
                <option value="utilizabila">Utilizabilă</option>
                <option value="defecta">Defectă</option>
                <option value="de_verificat">De verificat</option>
              </select>
            </label>
            <label class="ca-field">
              <span>Tip mișcare</span>
              <select name="tip" class="ca-control">
                <option value="">Toate tipurile</option>
                <option value="receptie">Recepție</option>
                <option value="eliberare">Eliberare</option>
                <option value="corectie">Corecție</option>
                <option value="eliminare">Eliminare</option>
                <option value="reintroducere">Reintroducere</option>
              </select>
            </label>
            <label class="ca-field">
              <span>Utilizator mișcare</span>
              <select name="id_utilizator" id="inv-sel-utilizator" class="ca-control">
                <option value="">Toți utilizatorii</option>
              </select>
            </label>
            <label class="ca-field ca-field-wide">
              <span>Căutare (cod, denumire, producător sau motiv)</span>
              <input type="search" name="cautare" class="ca-control" placeholder="Ex: DEMO-SNZ, Senzor, livrare…" />
            </label>

            <div class="ca-filter-checks">
              <label class="ca-toggle">
                <input type="checkbox" name="sub_prag" value="1" />
                <span>Doar sub prag minim</span>
              </label>
              <label class="ca-toggle">
                <input type="checkbox" name="include_arhivate" value="1" />
                <span>Include piese arhivate</span>
              </label>
            </div>

            <div class="ca-filter-actions">
              <button type="submit" class="ca-btn ca-btn-primar" id="btn-inv-aplica">Aplică filtre</button>
              <button type="button" class="ca-btn" id="btn-inv-reset">Resetează</button>

              <div class="ca-export-inline">
                <select id="inv-export-sectiune" class="ca-control ca-control-sm" aria-label="Secțiune export CSV">
                  <option value="complet">CSV complet (stoc + mișcări + neutilizabil)</option>
                  <option value="stoc">CSV doar stoc curent</option>
                  <option value="miscari">CSV doar mișcări</option>
                  <option value="neutilizabil">CSV doar stoc neutilizabil</option>
                </select>
                <select id="inv-export-sep" class="ca-control ca-control-sm" aria-label="Delimitator CSV">
                  <option value=";">Delimitator ; (Excel RO)</option>
                  <option value=",">Delimitator , (Standard)</option>
                </select>
                <button type="button" class="ca-btn ca-btn-harta" id="btn-inv-export">
                  ⬇ Export CSV
                </button>
              </div>
            </div>
          </form>
        </section>

        <!-- Sumar KPI Tab 2 -->
        <div class="ca-kpi-grid ca-kpi-4">
          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Articole în filtru</span>
              <span class="ca-chip" id="inv-kpi-subprag-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="inv-kpi-articole">—</div>
            <p class="ca-kpi-sub" id="inv-kpi-articole-sub">—</p>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Stoc total / utilizabil</span>
              <span class="ca-chip ca-chip-verde" id="inv-kpi-util-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="inv-kpi-total">—</div>
            <p class="ca-kpi-sub" id="inv-kpi-total-sub">—</p>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Stoc neutilizabil</span>
              <span class="ca-chip ca-chip-portocaliu" id="inv-kpi-neutil-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="inv-kpi-neutil">—</div>
            <p class="ca-kpi-sub" id="inv-kpi-neutil-sub">—</p>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Mișcări filtrate</span>
              <span class="ca-chip ca-chip-albastru" id="inv-kpi-consum-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="inv-kpi-miscari">—</div>
            <p class="ca-kpi-sub" id="inv-kpi-miscari-sub">—</p>
          </article>
        </div>

        <!-- 3 Vederi agregate -->
        <div class="ca-subtabs" role="tablist" aria-label="Vederi raport inventar">
          <button type="button" class="ca-subtab activ" data-inv-view="stoc" aria-selected="true">
            1. Stoc curent filtrat &amp; Categorii
          </button>
          <button type="button" class="ca-subtab" data-inv-view="miscari" aria-selected="false">
            2. Mișcări de stoc filtrate
          </button>
          <button type="button" class="ca-subtab" data-inv-view="consum" aria-selected="false">
            3. Consum pe echipamente &amp; Stoc neutilizabil
          </button>
        </div>

        <!-- Vedere 2.1: Stoc curent filtrat + Categorii & Hale -->
        <div class="ca-subpanel" id="inv-view-stoc">
          <div class="ca-charts-grid">
            <section class="ca-card">
              <div class="ca-card-head">
                <div>
                  <h2>Distribuție stoc pe categorii (SVG)</h2>
                  <p class="ca-card-note">Cantități utilizabile, defecte și de verificat agregate pe categorie.</p>
                </div>
              </div>
              <div class="ca-legenda">
                <span><i class="ca-sw ca-sw-verde"></i> Utilizabil</span>
                <span><i class="ca-sw ca-sw-rosu"></i> Defect</span>
                <span><i class="ca-sw ca-sw-galben"></i> De verificat</span>
              </div>
              <div class="ca-chart-box" id="chart-inv-categorii"></div>
            </section>

            <section class="ca-card">
              <div class="ca-card-head">
                <div>
                  <h2>Agregare stoc pe hale</h2>
                  <p class="ca-card-note">Total unități disponibile și blocate în fiecare hală.</p>
                </div>
              </div>
              <div class="ca-table-wrap">
                <table class="ca-table">
                  <thead>
                    <tr>
                      <th>Hală</th>
                      <th class="ca-num">Utilizabil</th>
                      <th class="ca-num">Defect</th>
                      <th class="ca-num">De verificat</th>
                      <th class="ca-num">Total</th>
                    </tr>
                  </thead>
                  <tbody id="inv-hale-body"></tbody>
                </table>
                <p class="ca-empty" id="inv-hale-gol" hidden>Nicio poziție de stoc pentru filtrele selectate.</p>
              </div>
            </section>
          </div>

          <section class="ca-card">
            <div class="ca-card-head">
              <div>
                <h2>Stoc curent filtrat pe articole <span class="ca-count-badge" id="inv-stoc-count">0</span></h2>
                <p class="ca-card-note">Include amplasarea (hală · rotomat/raft) și defalcarea exactă pe stări.</p>
              </div>
            </div>
            <div class="ca-table-wrap">
              <table class="ca-table">
                <thead>
                  <tr>
                    <th>Cod</th>
                    <th>Denumire &amp; Producător</th>
                    <th>Categorie</th>
                    <th>Amplasare</th>
                    <th class="ca-num">Utilizabil</th>
                    <th class="ca-num">Defect</th>
                    <th class="ca-num">De verif.</th>
                    <th class="ca-num">Total</th>
                    <th class="ca-num">Prag</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody id="inv-stoc-body"></tbody>
              </table>
              <p class="ca-empty" id="inv-stoc-gol" hidden>Niciun articol nu corespunde filtrelor alese.</p>
            </div>
          </section>
        </div>

        <!-- Vedere 2.2: Mișcări de stoc filtrate -->
        <div class="ca-subpanel" id="inv-view-miscari" hidden>
          <section class="ca-card">
            <div class="ca-card-head">
              <div>
                <h2>Mișcări de stoc filtrate <span class="ca-count-badge" id="inv-miscari-count">0</span></h2>
                <p class="ca-card-note" id="inv-miscari-sumar">Toate operațiile imutabile din miscare_stoc conform filtrelor.</p>
              </div>
              <div class="ca-paginare">
                <button type="button" class="ca-btn" id="inv-pag-prev">◀ Anterioara</button>
                <span class="ca-pag-info" id="inv-pag-info">Pagina 1 / 1</span>
                <button type="button" class="ca-btn" id="inv-pag-next">Următoarea ▶</button>
              </div>
            </div>
            <div class="ca-table-wrap">
              <table class="ca-table">
                <thead>
                  <tr>
                    <th>Data și ora</th>
                    <th>Tip</th>
                    <th class="ca-num">Variație</th>
                    <th>Articol</th>
                    <th>Amplasare</th>
                    <th>Stare</th>
                    <th>Motiv</th>
                    <th>Utilizator</th>
                    <th>Intervenție / Echipament</th>
                  </tr>
                </thead>
                <tbody id="inv-miscari-body"></tbody>
              </table>
              <p class="ca-empty" id="inv-miscari-gol" hidden>Nicio mișcare de stoc pentru filtrele selectate.</p>
            </div>
          </section>
        </div>

        <!-- Vedere 2.3: Consum pe echipamente (C-09) & Registru neutilizabil (C-11) -->
        <div class="ca-subpanel" id="inv-view-consum" hidden>
          <div class="ca-charts-grid">
            <section class="ca-card">
              <div class="ca-card-head">
                <div>
                  <h2>Consum piese pe echipamente</h2>
                  <p class="ca-card-note">Eliberările din perioada și filtrele selectate, grupate pe utilaj.</p>
                </div>
              </div>
              <div class="ca-table-wrap">
                <table class="ca-table">
                  <thead>
                    <tr>
                      <th>Echipament / Hală</th>
                      <th class="ca-num">Intervenții</th>
                      <th class="ca-num">Eliberări</th>
                      <th class="ca-num">Bucăți</th>
                      <th>Piese principale</th>
                    </tr>
                  </thead>
                  <tbody id="inv-consum-eq-body"></tbody>
                </table>
                <p class="ca-empty" id="inv-consum-eq-gol" hidden>Nu există eliberări pentru intervenții în filtrul curent.</p>
              </div>
            </section>

            <section class="ca-card">
              <div class="ca-card-head">
                <div>
                  <h2>Top articole consumate</h2>
                  <p class="ca-card-note">Piesele cu cel mai mare volum de eliberări pentru reparații.</p>
                </div>
              </div>
              <div class="ca-table-wrap">
                <table class="ca-table">
                  <thead>
                    <tr>
                      <th>Articol</th>
                      <th>Categorie</th>
                      <th class="ca-num">Eliberări</th>
                      <th class="ca-num">Bucăți</th>
                      <th class="ca-num">Utilaje</th>
                    </tr>
                  </thead>
                  <tbody id="inv-consum-art-body"></tbody>
                </table>
                <p class="ca-empty" id="inv-consum-art-gol" hidden>Nu există consum înregistrat în filtrul curent.</p>
              </div>
            </section>
          </div>

          <section class="ca-card">
            <div class="ca-card-head">
              <div>
                <h2>Registru dedicat stoc neutilizabil <span class="ca-count-badge" id="inv-neutil-count">0</span></h2>
                <p class="ca-card-note">
                  Piese păstrate în evidență în stare „defectă” sau „de verificat”, excluse din cantitatea disponibilă pentru intervenții.
                </p>
              </div>
            </div>
            <div class="ca-table-wrap">
              <table class="ca-table">
                <thead>
                  <tr>
                    <th>Cod</th>
                    <th>Denumire &amp; Producător</th>
                    <th>Categorie</th>
                    <th>Amplasare</th>
                    <th>Stare</th>
                    <th class="ca-num">Cantitate blocată</th>
                  </tr>
                </thead>
                <tbody id="inv-neutil-body"></tbody>
              </table>
              <p class="ca-empty" id="inv-neutil-gol" hidden>Nu există stoc neutilizabil (defect / de verificat) pentru filtrele alese.</p>
            </div>
          </section>
        </div>
      </section>

      <!-- =================================================================
           TAB 3: ALERTE STOC & EDITOR PRAGURI MINIME (C-08) — ETAPA 2
           ================================================================= -->
      <section
        class="ca-panel"
        id="panel-praguri"
        role="tabpanel"
        aria-labelledby="tab-btn-praguri"
        hidden
      >
        <div class="ca-eroare" id="prag-eroare" role="alert" hidden></div>

        <!-- KPI Alerte C-08 -->
        <div class="ca-kpi-grid ca-kpi-4">
          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Stoc 0 (Critic)</span>
              <span class="ca-chip ca-chip-rosu">Prioritate maximă</span>
            </div>
            <div class="ca-kpi-valoare" id="prag-kpi-zero">—</div>
            <p class="ca-kpi-sub">Articole fără nicio bucată utilizabilă</p>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Sub prag minim</span>
              <span class="ca-chip ca-chip-portocaliu">Reaprovizionare</span>
            </div>
            <div class="ca-kpi-valoare" id="prag-kpi-sub">—</div>
            <p class="ca-kpi-sub">Utilizabil strict mai mic decât pragul</p>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">La prag minim</span>
              <span class="ca-chip ca-chip-galben">Atenție</span>
            </div>
            <div class="ca-kpi-valoare" id="prag-kpi-la">—</div>
            <p class="ca-kpi-sub">Utilizabil exact egal cu pragul configurat</p>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Deficit total prag</span>
              <span class="ca-chip ca-chip-albastru" id="prag-kpi-active-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="prag-kpi-deficit">—</div>
            <p class="ca-kpi-sub">Unități lipsă pentru atingerea pragurilor minime</p>
          </article>
        </div>

        <section class="ca-card" aria-labelledby="titlu-praguri">
          <div class="ca-card-head">
            <div>
              <h2 id="titlu-praguri">
                Alerte stoc &amp; Editor praguri minime
                <span class="ca-count-badge" id="prag-count">0</span>
              </h2>
              <p class="ca-card-note">
                Use case dedicat Administratorului General: sortează articolele după criticitate (stoc 0 primul)
                și permite ajustarea rapidă (individuală sau în masă) a câmpului <code>articol.prag_minim</code>.
              </p>
            </div>

            <div class="ca-prag-actiuni">
              <button type="button" class="ca-btn ca-btn-primar" id="btn-prag-salveaza-tot" disabled>
                Salvează modificările (0)
              </button>
              <button type="button" class="ca-btn" id="btn-prag-anuleaza" disabled>
                Anulează
              </button>
              <button type="button" class="ca-btn ca-btn-harta" id="btn-prag-export">
                ⬇ Export CSV Listă reaprovizionare
              </button>
            </div>
          </div>

          <div class="ca-prag-toolbar">
            <label class="ca-toggle">
              <input type="checkbox" id="prag-doar-alerte" />
              <span>Arată doar articolele în alertă (utilizabil ≤ prag)</span>
            </label>

            <select id="prag-sel-categorie" class="ca-control ca-control-sm" aria-label="Filtrează după categorie">
              <option value="">Toate categoriile</option>
            </select>

            <input
              type="search"
              id="prag-cautare"
              class="ca-input"
              placeholder="Caută cod, denumire sau producător…"
              autocomplete="off"
              aria-label="Caută articole în editorul de praguri"
            />
          </div>

          <div class="ca-table-wrap">
            <table class="ca-table">
              <thead>
                <tr>
                  <th>Criticitate</th>
                  <th>Articol</th>
                  <th>Categorie &amp; Producător</th>
                  <th>Amplasare</th>
                  <th class="ca-num">Utilizabil</th>
                  <th class="ca-num">Prag minim (editabil)</th>
                  <th class="ca-num">Deficit</th>
                  <th class="ca-num">Consum 30z</th>
                  <th>Estimare epuizare</th>
                  <th class="ca-num">Recomandat</th>
                  <th>Salvare</th>
                </tr>
              </thead>
              <tbody id="prag-body"></tbody>
            </table>
            <p class="ca-empty" id="prag-gol" hidden>Niciun articol pentru filtrul selectat.</p>
          </div>
        </section>
      </section>

      <!-- =================================================================
           TAB 4: ANALIZĂ MENTENANȚĂ, DOWNTIME & RAPOARTE OPERATOR — ETAPA 3
           ================================================================= -->
      <section
        class="ca-panel"
        id="panel-mentenanta"
        role="tabpanel"
        aria-labelledby="tab-btn-mentenanta"
        hidden
      >
        <div class="ca-eroare" id="ment-eroare" role="alert" hidden></div>

        <!-- Filtre server-side Tab 4 -->
        <section class="ca-card" aria-labelledby="titlu-ment-filtre">
          <div class="ca-card-head">
            <div>
              <h2 id="titlu-ment-filtre">Analiză Mentenanță, Downtime (5 momente) &amp; Rapoarte Operator</h2>
              <p class="ca-card-note">
                Consultare detaliată: descompunere completă a timpului de nefuncționare pe cele 4 faze,
                calcul exact al intervalelor „în așteptare” din <code>istoric_interventie</code> și rapoarte operator.
              </p>
            </div>
            <div class="ca-chip-group" id="ment-perioade-rapide" role="group" aria-label="Perioade rapide mentenanță">
              <button type="button" class="ca-filter-chip activ" data-zile="">Tot</button>
              <button type="button" class="ca-filter-chip" data-zile="6">7 zile</button>
              <button type="button" class="ca-filter-chip" data-zile="29">30 zile</button>
              <button type="button" class="ca-filter-chip" data-zile="89">90 zile</button>
            </div>
          </div>

          <form class="ca-filter-grid" id="form-ment-filtre" autocomplete="off">
            <label class="ca-field">
              <span>De la</span>
              <input type="date" name="de_la" class="ca-control" />
            </label>
            <label class="ca-field">
              <span>Până la</span>
              <input type="date" name="pana_la" class="ca-control" />
            </label>
            <label class="ca-field">
              <span>Hală</span>
              <select name="hala" id="ment-sel-hala" class="ca-control">
                <option value="">Toate halele</option>
              </select>
            </label>
            <label class="ca-field">
              <span>Echipament</span>
              <select name="id_echipament" id="ment-sel-echipament" class="ca-control">
                <option value="">Toate echipamentele</option>
              </select>
            </label>
            <label class="ca-field">
              <span>Prioritate</span>
              <select name="prioritate" class="ca-control">
                <option value="">Toate (P1–P3)</option>
                <option value="1">P1 — Maximă</option>
                <option value="2">P2 — Medie</option>
                <option value="3">P3 — Scăzută</option>
              </select>
            </label>
            <label class="ca-field">
              <span>Stadiu</span>
              <select name="stadiu" class="ca-control">
                <option value="">Toate stadiile</option>
                <option value="nepreluata">Nepreluată</option>
                <option value="in_lucru">În lucru</option>
                <option value="in_asteptare">În așteptare</option>
                <option value="finalizata">Finalizată</option>
              </select>
            </label>
            <label class="ca-field">
              <span>Mecanic (responsabil / implicat)</span>
              <select name="id_mecanic" id="ment-sel-mecanic" class="ca-control">
                <option value="">Toți mecanicii</option>
              </select>
            </label>
            <label class="ca-field">
              <span>Operator (raportare)</span>
              <select name="id_operator" id="ment-sel-operator" class="ca-control">
                <option value="">Toți operatorii</option>
              </select>
            </label>
            <label class="ca-field ca-field-wide">
              <span>Căutare (echipament, problemă, constatări, lucrări)</span>
              <input type="search" name="cautare" class="ca-control" placeholder="Ex: Flexomat, reboot, senzor…" />
            </label>

            <div class="ca-filter-actions">
              <button type="submit" class="ca-btn ca-btn-primar" id="btn-ment-aplica">Aplică filtre</button>
              <button type="button" class="ca-btn" id="btn-ment-reset">Resetează</button>

              <div class="ca-export-inline">
                <select id="ment-export-sep" class="ca-control ca-control-sm" aria-label="Delimitator CSV mentenanță">
                  <option value=";">Delimitator ; (Excel RO)</option>
                  <option value=",">Delimitator , (Standard)</option>
                </select>
                <button type="button" class="ca-btn ca-btn-harta" id="btn-ment-export">
                  ⬇ Export CSV Extins (5 momente + constatări)
                </button>
              </div>
            </div>
          </form>
        </section>

        <!-- 4 KPI-uri Tab 4 -->
        <div class="ca-kpi-grid ca-kpi-4">
          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Sesizări &amp; Opriri</span>
              <span class="ca-chip ca-chip-albastru" id="ment-kpi-fin-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="ment-kpi-sesizari">—</div>
            <p class="ca-kpi-sub" id="ment-kpi-sesizari-sub">—</p>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Downtime total</span>
              <span class="ca-chip ca-chip-rosu" id="ment-kpi-active-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="ment-kpi-downtime">—</div>
            <p class="ca-kpi-sub" id="ment-kpi-downtime-sub">—</p>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">MTTR net / brut</span>
              <span class="ca-chip ca-chip-galben" id="ment-kpi-mtta-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="ment-kpi-mttr">—</div>
            <p class="ca-kpi-sub" id="ment-kpi-mttr-sub">—</p>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Întârziere reluare</span>
              <span class="ca-chip ca-chip-portocaliu" id="ment-kpi-piese-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="ment-kpi-reluare">—</div>
            <p class="ca-kpi-sub" id="ment-kpi-reluare-sub">—</p>
          </article>
        </div>

        <!-- 2 Grafice SVG Tab 4 -->
        <div class="ca-charts-grid">
          <section class="ca-card">
            <div class="ca-card-head">
              <div>
                <h2>Descompunerea medie a opririi pe 4 faze (SVG)</h2>
                <p class="ca-card-note">
                  Durata medie între cele 5 momente (Oprire → Raportare → Preluare → Finalizare [net + așteptare] → Reluare).
                </p>
              </div>
            </div>
            <div class="ca-chart-box" id="chart-ment-faze"></div>
          </section>

          <section class="ca-card">
            <div class="ca-card-head">
              <div>
                <h2>Top utilaje după Downtime &amp; Defecte (SVG)</h2>
                <p class="ca-card-note">Echipamentele cu cel mai mare timp cumulat de staționare în filtrul selectat.</p>
              </div>
            </div>
            <div class="ca-chart-box" id="chart-ment-utilaje"></div>
          </section>
        </div>

        <!-- 3 Sub-taburi Tab 4 -->
        <div class="ca-subtabs" role="tablist" aria-label="Vederi mentenanță și downtime">
          <button type="button" class="ca-subtab activ" data-ment-view="rapoarte" aria-selected="true">
            1. Rapoarte operator &amp; Opriri/Reluări (Read-Only)
          </button>
          <button type="button" class="ca-subtab" data-ment-view="fiabilitate" aria-selected="false">
            2. Clasament fiabilitate utilaje
          </button>
          <button type="button" class="ca-subtab" data-ment-view="mecanici" aria-selected="false">
            3. Clasament activitate mecanici
          </button>
        </div>

        <!-- Vedere 4.1: Rapoarte operator & Opriri/Reluări (Read-Only) -->
        <div class="ca-subpanel" id="ment-view-rapoarte">
          <section class="ca-card">
            <div class="ca-card-head">
              <div>
                <h2>
                  Rapoarte operator &amp; Opriri/Reluări
                  <span class="ca-count-badge" id="ment-rap-count">0</span>
                </h2>
                <p class="ca-card-note">
                  Citește direct <code>sesizare.descriere_problema</code> și <code>oprire.executa_comanda_inainte</code>,
                  cu cele 5 momente distincte, durata „în așteptare” și constatările tehnice.
                </p>
              </div>
            </div>
            <div class="ca-table-wrap">
              <table class="ca-table">
                <thead>
                  <tr>
                    <th># / Prio</th>
                    <th>Echipament &amp; Hală</th>
                    <th>Operator &amp; Problemă raportată</th>
                    <th>Comandă / Reparație</th>
                    <th>Stadiu &amp; Mecanici</th>
                    <th>Cele 5 momente (Oprire → Reluare)</th>
                    <th class="ca-num">Așteptare</th>
                    <th class="ca-num">Downtime</th>
                    <th>Constatări / Lucrări &amp; Piese</th>
                  </tr>
                </thead>
                <tbody id="ment-rap-body"></tbody>
              </table>
              <p class="ca-empty" id="ment-rap-gol" hidden>Nicio sesizare sau oprire nu corespunde filtrelor selectate.</p>
            </div>
          </section>
        </div>

        <!-- Vedere 4.2: Fiabilitate utilaje -->
        <div class="ca-subpanel" id="ment-view-fiabilitate" hidden>
          <section class="ca-card">
            <div class="ca-card-head">
              <div>
                <h2>Clasament fiabilitate utilaje <span class="ca-count-badge" id="ment-fiab-count">0</span></h2>
                <p class="ca-card-note">
                  Disponibilitatea (%) este calculată raportat la fereastra perioadei selectate (implicit 30 zile).
                </p>
              </div>
            </div>
            <div class="ca-table-wrap">
              <table class="ca-table">
                <thead>
                  <tr>
                    <th>Echipament &amp; Hală</th>
                    <th>Prioritate</th>
                    <th class="ca-num">Defecte</th>
                    <th class="ca-num">Opriri</th>
                    <th class="ca-num">Downtime total</th>
                    <th class="ca-num">Timp așteptare</th>
                    <th class="ca-num">MTTR mediu</th>
                    <th class="ca-num">Piese consumate</th>
                    <th class="ca-num">Disponibilitate</th>
                  </tr>
                </thead>
                <tbody id="ment-fiab-body"></tbody>
              </table>
              <p class="ca-empty" id="ment-fiab-gol" hidden>Niciun echipament pentru filtrele selectate.</p>
            </div>
          </section>
        </div>

        <!-- Vedere 4.3: Activitate mecanici -->
        <div class="ca-subpanel" id="ment-view-mecanici" hidden>
          <section class="ca-card">
            <div class="ca-card-head">
              <div>
                <h2>Clasament activitate mecanici <span class="ca-count-badge" id="ment-mec-count">0</span></h2>
                <p class="ca-card-note">Intervenții preluate, finalizate, predări făcute/primite, MTTR mediu și piese eliberate.</p>
              </div>
            </div>
            <div class="ca-table-wrap">
              <table class="ca-table">
                <thead>
                  <tr>
                    <th>Mecanic</th>
                    <th class="ca-num">Preluări</th>
                    <th class="ca-num">Finalizate</th>
                    <th class="ca-num">În lucru</th>
                    <th class="ca-num">În așteptare</th>
                    <th class="ca-num">Predări (făcute / primite)</th>
                    <th class="ca-num">MTTR mediu</th>
                    <th class="ca-num">Piese eliberate</th>
                  </tr>
                </thead>
                <tbody id="ment-mec-body"></tbody>
              </table>
              <p class="ca-empty" id="ment-mec-gol" hidden>Nu există activitate de mentenanță înregistrată în filtrul curent.</p>
            </div>
          </section>
        </div>
      </section>

      <!-- =================================================================
           TAB 5: EXPORT CONFIGURABIL (CSV / JSON / PRINT-PDF) — ETAPA 4
           ================================================================= -->
      <section
        class="ca-panel"
        id="panel-export"
        role="tabpanel"
        aria-labelledby="tab-btn-export"
        hidden
      >
        <div class="ca-eroare" id="exp-eroare" role="alert" hidden></div>

        <section class="ca-card" aria-labelledby="titlu-exp-config">
          <div class="ca-card-head">
            <div>
              <h2 id="titlu-exp-config">Export Configurabil (CSV / JSON / Print-PDF)</h2>
              <p class="ca-card-note">
                Alege unul dintre cele 7 seturi de date, configurează filtrele, sortarea și coloanele exacte
                (validate server-side prin whitelist strict), previzualizează primele 15 rânduri și descarcă raportul.
              </p>
            </div>
          </div>

          <!-- Pas 1: Set de date + Sortare -->
          <div class="ca-exp-top-grid">
            <label class="ca-field ca-field-wide">
              <span>1. Set de date</span>
              <select id="exp-sel-set" class="ca-control"></select>
              <small class="ca-cell-sub" id="exp-set-descriere">—</small>
            </label>

            <label class="ca-field">
              <span>Sortare după coloană</span>
              <select id="exp-sel-sort" class="ca-control"></select>
            </label>

            <label class="ca-field">
              <span>Direcție sortare</span>
              <select id="exp-sel-dir" class="ca-control">
                <option value="desc">Descrescător (DESC)</option>
                <option value="asc">Crescător (ASC)</option>
              </select>
            </label>
          </div>

          <!-- Pas 2: Filtre dinamice (specifice setului ales) -->
          <div class="ca-exp-section">
            <div class="ca-exp-section-head">
              <h3>2. Filtre specifice setului ales</h3>
              <button type="button" class="ca-btn ca-btn-sm" id="btn-exp-reset-filtre">Resetează filtre</button>
            </div>
            <form class="ca-filter-grid" id="form-exp-filtre" autocomplete="off"></form>
          </div>

          <!-- Pas 3: Selecție coloane (checkbox-uri + whitelist server-side) -->
          <div class="ca-exp-section">
            <div class="ca-exp-section-head">
              <h3>
                3. Coloane incluse în export
                <span class="ca-count-badge" id="exp-col-count">0 / 0</span>
              </h3>
              <div class="ca-prag-actiuni">
                <button type="button" class="ca-btn ca-btn-sm" id="btn-exp-sel-tot">Selectează tot</button>
                <button type="button" class="ca-btn ca-btn-sm" id="btn-exp-desel-tot">Deselectează tot</button>
              </div>
            </div>
            <div class="ca-col-grid" id="exp-col-grid"></div>
          </div>

          <!-- Pas 4: Previzualizare & Acțiuni descărcare -->
          <div class="ca-filter-actions">
            <button type="button" class="ca-btn ca-btn-primar" id="btn-exp-preview">
              Previzualizare live (primele 15 rânduri)
            </button>

            <div class="ca-export-inline">
              <select id="exp-csv-sep" class="ca-control ca-control-sm" aria-label="Delimitator CSV">
                <option value=";">CSV delimitator ; (Excel RO)</option>
                <option value=",">CSV delimitator , (Standard)</option>
              </select>
              <button type="button" class="ca-btn ca-btn-harta" id="btn-exp-csv">⬇ Export CSV</button>
              <button type="button" class="ca-btn" id="btn-exp-json">⬇ Export JSON</button>
              <button type="button" class="ca-btn" id="btn-exp-print">🖨 Print / PDF</button>
            </div>
          </div>
        </section>

        <!-- Rezultat Previzualizare -->
        <section class="ca-card" aria-labelledby="titlu-exp-preview">
          <div class="ca-card-head">
            <div>
              <h2 id="titlu-exp-preview">
                Previzualizare rezultate
                <span class="ca-count-badge" id="exp-total-badge">0</span>
              </h2>
              <p class="ca-card-note" id="exp-preview-meta">
                Apasă „Previzualizare live” sau schimbă setul de date pentru a verifica datele înainte de export.
              </p>
            </div>
          </div>

          <div class="ca-table-wrap">
            <table class="ca-table">
              <thead id="exp-preview-head"></thead>
              <tbody id="exp-preview-body"></tbody>
            </table>
            <p class="ca-empty" id="exp-preview-gol">Nicio înregistrare pentru configurația curentă.</p>
          </div>
        </section>
      </section>

      <div class="ca-tooltip" id="ca-tooltip" hidden role="tooltip"></div>
      <div class="ca-toast" id="ca-toast" role="status" aria-live="polite" hidden></div>
    </main>
  </body>
</html>
