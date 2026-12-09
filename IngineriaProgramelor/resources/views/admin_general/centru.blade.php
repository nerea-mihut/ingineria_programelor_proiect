<!doctype html>
<html lang="ro">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>Centru de Comandă &amp; Audit · M.E.S.H.</title>

    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=1" />
    <link rel="stylesheet" href="{{ asset('css/admin_general.css') }}?v=4" />
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
    <script src="{{ asset('js/admin_general.js') }}?v=4" defer></script>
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
    data-audit-url="{{ route('centru-admin.audit-date', [], false) }}"
    data-audit-export-url="{{ route('centru-admin.audit-export', [], false) }}"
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
          Harta live hală
        </a>
        <a class="ca-btn" href="{{ route('panou') }}">Înapoi la panou</a>
        <div class="ca-user-pill" title="{{ $utilizator['email'] ?? '' }}">
          <strong>{{ $utilizator['nume'] ?? 'Administrator general' }}</strong>
          <span>Administrator general</span>
        </div>
      </div>
    </header>

    <main class="ca-continut">
      <section class="ca-hero">
        <div>
          <span class="ca-eyebrow">Modul dedicat · Administrator General (C-01, C-02, C-08, C-24, C-26, C-27, C-32)</span>
          <h1>Centru de Comandă, Raportare &amp; Audit</h1>
          <p class="ca-subtitle">
            Supraveghere operațională cross-departament, rapoarte filtrate de inventar, praguri minime,
            analiză downtime, audit de securitate și export configurabil.
          </p>
        </div>

        <div class="ca-live-bar">
          <div class="ca-status-chip" id="live-status" role="status" aria-live="polite">
            <span class="ca-dot-live" id="live-dot" aria-hidden="true"></span>
            <span id="live-text">Se încarcă datele live…</span>
          </div>
          <label class="ca-toggle" title="Reîmprospătează automat datele la fiecare 30 de secunde">
            <input type="checkbox" id="toggle-auto" checked />
            <span>Auto 30s</span>
          </label>
          <button type="button" class="ca-btn ca-btn-primar" id="btn-reincarca">
            Reîncarcă
          </button>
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
          <span class="ca-tab-badge" id="badge-tab-tablou" hidden>0</span>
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
          <span class="ca-tab-tag">C-32</span>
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
          <span class="ca-tab-tag">C-08</span>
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
          <span class="ca-tab-tag">C-24/27</span>
        </button>

        <button
          type="button"
          class="ca-tab"
          role="tab"
          id="tab-btn-audit"
          data-tab="audit"
          aria-selected="false"
          aria-controls="panel-audit"
        >
          <span>5. Audit &amp; Securitate</span>
          <span class="ca-tab-tag">RNF</span>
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
          <span>6. Export Configurabil</span>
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

        <!-- 6 Carduri KPI -->
        <div class="ca-kpi-grid" aria-label="Indicatori cheie de performanță">
          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Disponibilitate hală</span>
              <span class="ca-chip ca-chip-verde" id="kpi-disp-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="kpi-disp-val">—</div>
            <p class="ca-kpi-sub" id="kpi-disp-sub">Se încarcă echipamentele…</p>
            <div class="ca-kpi-pills" id="kpi-disp-pills"></div>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Sesizări deschise</span>
              <span class="ca-chip" id="kpi-p1-badge">P1: —</span>
            </div>
            <div class="ca-kpi-valoare" id="kpi-sesizari-val">—</div>
            <p class="ca-kpi-sub" id="kpi-sesizari-sub">—</p>
            <div class="ca-kpi-pills" id="kpi-sesizari-pills"></div>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Alerte stoc (C-08)</span>
              <span class="ca-chip" id="kpi-stoc-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="kpi-stoc-val">—</div>
            <p class="ca-kpi-sub" id="kpi-stoc-sub">—</p>
            <div class="ca-kpi-pills" id="kpi-stoc-pills"></div>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Conturi &amp; Securitate</span>
              <span class="ca-chip" id="kpi-sec-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="kpi-sec-val">—</div>
            <p class="ca-kpi-sub" id="kpi-sec-sub">—</p>
            <div class="ca-kpi-pills" id="kpi-sec-pills"></div>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Downtime (30 zile)</span>
              <span class="ca-chip" id="kpi-down-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="kpi-down-val">—</div>
            <p class="ca-kpi-sub" id="kpi-down-sub">—</p>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">MTTR / MTTA (30 zile)</span>
              <span class="ca-chip ca-chip-neutru" id="kpi-mttr-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="kpi-mttr-val">—</div>
            <p class="ca-kpi-sub" id="kpi-mttr-sub">—</p>
          </article>
        </div>

        <!-- Alertă C-27: Reparație finalizată, dar producția nu a fost reluată -->
        <section class="ca-card ca-c27-card" id="bloc-alerte-c27" aria-labelledby="titlu-c27">
          <div class="ca-card-head">
            <div>
              <h2 id="titlu-c27">
                Verificare C-27 · Reparații finalizate fără reluare producție
                <span class="ca-count-badge" id="c27-count">0</span>
              </h2>
              <p class="ca-card-note">
                Conform RF-027, finalizarea intervenției de mentenanță nu marchează automat reluarea producției.
                Aici apar utilajele reparate care încă așteaptă confirmarea reluării de către operator.
              </p>
            </div>
          </div>

          <div id="c27-ok" class="ca-ok-strip" hidden>
            <span class="ca-ok-dot" aria-hidden="true"></span>
            Nu există utilaje blocate între finalizarea reparației și reluarea producției.
          </div>

          <div class="ca-table-wrap" id="c27-wrap" hidden>
            <table class="ca-table">
              <thead>
                <tr>
                  <th>Prioritate</th>
                  <th>Echipament / Hală</th>
                  <th>Problemă</th>
                  <th>Mecanic</th>
                  <th>Oprit la</th>
                  <th>Reparație finalizată</th>
                  <th>Așteaptă reluare de</th>
                  <th>Downtime total</th>
                </tr>
              </thead>
              <tbody id="c27-body"></tbody>
            </table>
          </div>
        </section>

        <!-- 2 Grafice native SVG -->
        <div class="ca-charts-grid">
          <section class="ca-card" aria-labelledby="titlu-grafic-hale">
            <div class="ca-card-head">
              <div>
                <h2 id="titlu-grafic-hale">Distribuția stării utilajelor pe hale</h2>
                <p class="ca-card-note">Situația curentă pe fiecare hală (RF-016, RF-017) · grafic SVG local.</p>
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
                Ordonată conform RF-019: sesizările de prioritate 1 apar primele, strict de la cea mai veche la cea mai nouă.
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
              <h2 id="titlu-inv-filtre">Rapoarte avansate de inventar (C-32, C-11, C-09)</h2>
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
                  <option value="complet">CSV complet (stoc + mișcări + C-11)</option>
                  <option value="stoc">CSV doar stoc curent</option>
                  <option value="miscari">CSV doar mișcări</option>
                  <option value="neutilizabil">CSV doar neutilizabil (C-11)</option>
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
              <span class="ca-kpi-label">Stoc neutilizabil (C-11)</span>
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
            3. Consum pe echipamente (C-09) &amp; Stoc neutilizabil (C-11)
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
                  <h2>Consum piese pe echipamente (C-09)</h2>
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
                <h2>Registru dedicat stoc neutilizabil (C-11) <span class="ca-count-badge" id="inv-neutil-count">0</span></h2>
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
                Alerte stoc &amp; Editor praguri minime (C-08)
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
                Read-only (C-24, C-26, C-27): descompunere completă a timpului de nefuncționare pe cele 4 faze,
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
              <span class="ca-kpi-label">Downtime total (C-26)</span>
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
              <span class="ca-kpi-label">Întârziere reluare (C-27)</span>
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
                  Rapoarte operator &amp; Opriri/Reluări (C-24, C-26, C-27)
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
                    <th class="ca-num">Așteptare (C-24)</th>
                    <th class="ca-num">Downtime (C-26)</th>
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
           TAB 5: AUDIT, SECURITATE & INTEGRITATE DATE — ETAPA 3
           ================================================================= -->
      <section
        class="ca-panel"
        id="panel-audit"
        role="tabpanel"
        aria-labelledby="tab-btn-audit"
        hidden
      >
        <div class="ca-eroare" id="audit-eroare" role="alert" hidden></div>

        <!-- Filtre & Export Tab 5 -->
        <section class="ca-card" aria-labelledby="titlu-audit-filtre">
          <div class="ca-card-head">
            <div>
              <h2 id="titlu-audit-filtre">Audit, Securitate &amp; Verificator Integritate DB (C-01, C-02, RNF-002..007)</h2>
              <p class="ca-card-note">
                Monitorizare brute-force (<code>incercare_acces</code>), audit istoric conturi &amp; parole
                (<code>cerere_cont</code>, <code>resetare_parola</code>), jurnal unificat și verificator automat de integritate DB.
              </p>
            </div>
            <div class="ca-policy-pills" id="audit-politica"></div>
          </div>

          <form class="ca-filter-grid" id="form-audit-filtre" autocomplete="off">
            <label class="ca-field">
              <span>De la</span>
              <input type="date" name="de_la" class="ca-control" />
            </label>
            <label class="ca-field">
              <span>Până la</span>
              <input type="date" name="pana_la" class="ca-control" />
            </label>
            <label class="ca-field">
              <span>Sursă jurnal unificat</span>
              <select name="sursa" class="ca-control">
                <option value="">Toate sursele</option>
                <option value="securitate">Securitate (incercare_acces)</option>
                <option value="conturi">Conturi (cerere_cont)</option>
                <option value="resetari">Parole (resetare_parola)</option>
                <option value="stoc">Stoc (miscare_stoc)</option>
                <option value="interventii">Intervenții (istoric_interventie)</option>
              </select>
            </label>
            <label class="ca-field">
              <span>Tip eveniment securitate</span>
              <select name="tip_securitate" class="ca-control">
                <option value="">Toate tipurile</option>
                <option value="autentificare">Autentificare</option>
                <option value="cerere_cont">Cerere cont</option>
                <option value="cerere_resetare">Cerere resetare</option>
                <option value="link_resetare">Link resetare</option>
                <option value="schimbare_parola">Schimbare parolă</option>
              </select>
            </label>
            <label class="ca-field ca-field-wide">
              <span>Căutare (IP, e-mail, utilizator, detalii eveniment)</span>
              <input type="search" name="cautare" class="ca-control" placeholder="Ex: 127.0.0.1, admin@mesh.test…" />
            </label>

            <div class="ca-filter-actions">
              <button type="submit" class="ca-btn ca-btn-primar" id="btn-audit-aplica">Aplică filtre</button>
              <button type="button" class="ca-btn" id="btn-audit-reset">Resetează</button>

              <div class="ca-export-inline">
                <select id="audit-export-sectiune" class="ca-control ca-control-sm" aria-label="Secțiune export CSV audit">
                  <option value="complet">CSV complet (Audit + Securitate + Integritate)</option>
                  <option value="jurnal">CSV doar Jurnal unificat</option>
                  <option value="securitate">CSV doar Securitate autentificare</option>
                  <option value="conturi">CSV doar Cereri cont &amp; Resetări</option>
                  <option value="integritate">CSV doar Verificator integritate</option>
                </select>
                <select id="audit-export-sep" class="ca-control ca-control-sm" aria-label="Delimitator CSV audit">
                  <option value=";">Delimitator ; (Excel RO)</option>
                  <option value=",">Delimitator , (Standard)</option>
                </select>
                <button type="button" class="ca-btn ca-btn-harta" id="btn-audit-export">
                  ⬇ Export CSV Audit
                </button>
              </div>
            </div>
          </form>
        </section>

        <!-- 4 KPI-uri Tab 5 -->
        <div class="ca-kpi-grid ca-kpi-4">
          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Blocări active (15 min)</span>
              <span class="ca-chip" id="audit-kpi-bloc-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="audit-kpi-blocari">—</div>
            <p class="ca-kpi-sub">IP-uri sau e-mailuri blocate de limita brute-force</p>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Tentative eșuate</span>
              <span class="ca-chip ca-chip-verde" id="audit-kpi-reusite-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="audit-kpi-esecuri">—</div>
            <p class="ca-kpi-sub">Înregistrate în <code>incercare_acces</code> (filtru curent)</p>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Cereri cont &amp; Resetări</span>
              <span class="ca-chip ca-chip-portocaliu" id="audit-kpi-link-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="audit-kpi-cereri">—</div>
            <p class="ca-kpi-sub" id="audit-kpi-cereri-sub">—</p>
          </article>

          <article class="ca-kpi-card">
            <div class="ca-kpi-head">
              <span class="ca-kpi-label">Integritate DB</span>
              <span class="ca-chip" id="audit-kpi-int-badge">—</span>
            </div>
            <div class="ca-kpi-valoare" id="audit-kpi-anomalii">—</div>
            <p class="ca-kpi-sub" id="audit-kpi-anomalii-sub">—</p>
          </article>
        </div>

        <!-- 3 Sub-taburi Tab 5 -->
        <div class="ca-subtabs" role="tablist" aria-label="Vederi audit și securitate">
          <button type="button" class="ca-subtab activ" data-audit-view="securitate" aria-selected="true">
            1. Monitor Securitate (incercare_acces)
          </button>
          <button type="button" class="ca-subtab" data-audit-view="conturi" aria-selected="false">
            2. Audit Conturi, Roluri &amp; Parole
          </button>
          <button type="button" class="ca-subtab" data-audit-view="integritate" aria-selected="false">
            3. Integritate DB &amp; Jurnal Unificat
          </button>
        </div>

        <!-- Vedere 5.1: Monitor Securitate -->
        <div class="ca-subpanel" id="audit-view-securitate">
          <section class="ca-card">
            <div class="ca-card-head">
              <div>
                <h2>Blocări active brute-force <span class="ca-count-badge" id="audit-bloc-count">0</span></h2>
                <p class="ca-card-note">Conturi sau adrese IP care au atins pragul din <code>config/securitate.php</code> în fereastra activă.</p>
              </div>
            </div>
            <div id="audit-bloc-ok" class="ca-ok-strip" hidden>
              <span class="ca-ok-dot" aria-hidden="true"></span>
              Nu există niciun cont sau IP blocat activ în acest moment.
            </div>
            <div class="ca-table-wrap" id="audit-bloc-wrap" hidden>
              <table class="ca-table">
                <thead>
                  <tr>
                    <th>Tip țintă</th>
                    <th>Țintă (E-mail / IP)</th>
                    <th>Tip eveniment</th>
                    <th class="ca-num">Încercări / Limită</th>
                    <th>Timp rămas blocare</th>
                    <th>Ultima încercare</th>
                  </tr>
                </thead>
                <tbody id="audit-bloc-body"></tbody>
              </table>
            </div>
          </section>

          <div class="ca-charts-grid">
            <section class="ca-card">
              <div class="ca-card-head">
                <div>
                  <h2>Distribuție evenimente pe tip (SVG)</h2>
                  <p class="ca-card-note">Comparație reușite vs eșuate pe cele 5 tipuri de acces.</p>
                </div>
              </div>
              <div class="ca-legenda">
                <span><i class="ca-sw ca-sw-verde"></i> Reușite</span>
                <span><i class="ca-sw ca-sw-rosu"></i> Eșuate</span>
              </div>
              <div class="ca-chart-box" id="chart-audit-tipuri"></div>
            </section>

            <section class="ca-card">
              <div class="ca-card-head">
                <div>
                  <h2>Top adrese IP &amp; E-mailuri cu eșecuri</h2>
                  <p class="ca-card-note">Cele mai frecvente surse de încercări nereușite în filtrul curent.</p>
                </div>
              </div>
              <div class="ca-table-wrap">
                <table class="ca-table">
                  <thead>
                    <tr>
                      <th>Tip</th>
                      <th>Adresă IP / E-mail</th>
                      <th class="ca-num">Eșecuri</th>
                      <th>Ultimul moment</th>
                    </tr>
                  </thead>
                  <tbody id="audit-top-body"></tbody>
                </table>
                <p class="ca-empty" id="audit-top-gol" hidden>Nu există eșecuri de autentificare înregistrate.</p>
              </div>
            </section>
          </div>

          <section class="ca-card">
            <div class="ca-card-head">
              <div>
                <h2>Evenimente recente de securitate <span class="ca-count-badge" id="audit-sec-count">0</span></h2>
                <p class="ca-card-note">Ultimele 100 de înregistrări din tabela <code>incercare_acces</code>.</p>
              </div>
            </div>
            <div class="ca-table-wrap">
              <table class="ca-table">
                <thead>
                  <tr>
                    <th>Moment</th>
                    <th>Tip</th>
                    <th>E-mail</th>
                    <th>Adresă IP</th>
                    <th>Rezultat</th>
                  </tr>
                </thead>
                <tbody id="audit-sec-body"></tbody>
              </table>
              <p class="ca-empty" id="audit-sec-gol" hidden>Nicio înregistrare în <code>incercare_acces</code> pentru filtrele alese.</p>
            </div>
          </section>
        </div>

        <!-- Vedere 5.2: Audit Conturi, Roluri & Parole -->
        <div class="ca-subpanel" id="audit-view-conturi" hidden>
          <div class="ca-charts-grid">
            <section class="ca-card">
              <div class="ca-card-head">
                <div>
                  <h2>Distribuție conturi pe roluri &amp; departamente (SVG)</h2>
                  <p class="ca-card-note">Conturi active vs dezactivate (C-02).</p>
                </div>
              </div>
              <div class="ca-legenda">
                <span><i class="ca-sw ca-sw-verde"></i> Active</span>
                <span><i class="ca-sw ca-sw-gri"></i> Dezactivate</span>
              </div>
              <div class="ca-chart-box" id="chart-audit-roluri"></div>
            </section>

            <section class="ca-card">
              <div class="ca-card-head">
                <div>
                  <h2>Matrice roluri &amp; departamente</h2>
                  <p class="ca-card-note">Structura exactă a utilizatorilor pe rol și departament.</p>
                </div>
              </div>
              <div class="ca-table-wrap">
                <table class="ca-table">
                  <thead>
                    <tr>
                      <th>Rol</th>
                      <th>Departament</th>
                      <th class="ca-num">Active</th>
                      <th class="ca-num">Dezactivate</th>
                      <th class="ca-num">Total</th>
                    </tr>
                  </thead>
                  <tbody id="audit-roluri-body"></tbody>
                </table>
              </div>
            </section>
          </div>

          <section class="ca-card">
            <div class="ca-card-head">
              <div>
                <h2>Istoric complet cereri de cont (<code>cerere_cont</code>) <span class="ca-count-badge" id="audit-cereri-count">0</span></h2>
                <p class="ca-card-note">Include cererile în așteptare, aprobate și respinse, cu administratorul care a decis.</p>
              </div>
            </div>
            <div class="ca-table-wrap">
              <table class="ca-table">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Solicitant</th>
                    <th>E-mail</th>
                    <th>Stare</th>
                    <th>Creată la</th>
                    <th>Procesată la</th>
                    <th>Procesată de</th>
                  </tr>
                </thead>
                <tbody id="audit-cereri-body"></tbody>
              </table>
              <p class="ca-empty" id="audit-cereri-gol" hidden>Nu există cereri de cont în istoric.</p>
            </div>
          </section>

          <section class="ca-card">
            <div class="ca-card-head">
              <div>
                <h2>Istoric complet resetări parolă (<code>resetare_parola</code>) <span class="ca-count-badge" id="audit-reset-count">0</span></h2>
                <p class="ca-card-note">Evidență linkuri active, expirate, folosite și anulate.</p>
              </div>
            </div>
            <div class="ca-table-wrap">
              <table class="ca-table">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Utilizator</th>
                    <th>Stare efectivă</th>
                    <th>Solicitată la</th>
                    <th>Procesată de / la</th>
                    <th>Expiră la</th>
                    <th>Folosită la</th>
                  </tr>
                </thead>
                <tbody id="audit-reset-body"></tbody>
              </table>
              <p class="ca-empty" id="audit-reset-gol" hidden>Nu există cereri sau linkuri de resetare în istoric.</p>
            </div>
          </section>
        </div>

        <!-- Vedere 5.3: Integritate DB & Jurnal Unificat -->
        <div class="ca-subpanel" id="audit-view-integritate" hidden>
          <div class="ca-integrity-grid">
            <section class="ca-card" id="int-card-stoc">
              <div class="ca-card-head">
                <div>
                  <h2>1. Reconciliere matematică stoc (RNF-005)</h2>
                  <p class="ca-card-note" id="int-stoc-note">Verifică <code>stoc_piesa.cantitate == SUM(miscare_stoc.variatie_cantitate)</code>.</p>
                </div>
                <span class="ca-chip" id="int-stoc-badge">—</span>
              </div>
              <div id="int-stoc-ok" class="ca-ok-strip" hidden>
                <span class="ca-ok-dot" aria-hidden="true"></span>
                Toate pozițiile de stoc corespund matematic cu registrul imutabil de mișcări.
              </div>
              <div class="ca-table-wrap" id="int-stoc-wrap" hidden>
                <table class="ca-table">
                  <thead>
                    <tr>
                      <th>Articol &amp; Amplasare</th>
                      <th>Stare</th>
                      <th class="ca-num">Stoc DB</th>
                      <th class="ca-num">Sumă mișcări</th>
                      <th class="ca-num">Diferență</th>
                    </tr>
                  </thead>
                  <tbody id="int-stoc-body"></tbody>
                </table>
              </div>
            </section>

            <section class="ca-card" id="int-card-opriri">
              <div class="ca-card-head">
                <div>
                  <h2>2. Consistență opriri &amp; reparații (C-27)</h2>
                  <p class="ca-card-note">Detectează reparații finalizate fără reluare sau intervale invalide.</p>
                </div>
                <span class="ca-chip" id="int-opriri-badge">—</span>
              </div>
              <div id="int-opriri-ok" class="ca-ok-strip" hidden>
                <span class="ca-ok-dot" aria-hidden="true"></span>
                Nu au fost detectate opriri inconsistente.
              </div>
              <div class="ca-table-wrap" id="int-opriri-wrap" hidden>
                <table class="ca-table">
                  <thead>
                    <tr>
                      <th>Echipament</th>
                      <th>Oprit / Finalizat</th>
                      <th>Motiv anomalie</th>
                    </tr>
                  </thead>
                  <tbody id="int-opriri-body"></tbody>
                </table>
              </div>
            </section>

            <section class="ca-card" id="int-card-harta">
              <div class="ca-card-head">
                <div>
                  <h2>3. Integritate hartă digitală (C-16)</h2>
                  <p class="ca-card-note">Detectează echipamente active fără cod permanent sau fără coordonate X/Y.</p>
                </div>
                <span class="ca-chip" id="int-harta-badge">—</span>
              </div>
              <div id="int-harta-ok" class="ca-ok-strip" hidden>
                <span class="ca-ok-dot" aria-hidden="true"></span>
                Toate echipamentele active au cod și poziție validă pe harta halei.
              </div>
              <div class="ca-table-wrap" id="int-harta-wrap" hidden>
                <table class="ca-table">
                  <thead>
                    <tr>
                      <th>Echipament</th>
                      <th>Hală</th>
                      <th>Lipsuri</th>
                    </tr>
                  </thead>
                  <tbody id="int-harta-body"></tbody>
                </table>
              </div>
            </section>
          </div>

          <section class="ca-card">
            <div class="ca-card-head">
              <div>
                <h2>Jurnal unificat de audit <span class="ca-count-badge" id="audit-jurnal-count">0</span></h2>
                <p class="ca-card-note">
                  Flux cronologic agregat din securitate, conturi, resetări parole, mișcări de stoc și istoric intervenții.
                </p>
              </div>
            </div>
            <div class="ca-table-wrap">
              <table class="ca-table">
                <thead>
                  <tr>
                    <th>Data și ora</th>
                    <th>Sursă</th>
                    <th>Eveniment</th>
                    <th>Actor / Țintă</th>
                    <th>Detalii</th>
                  </tr>
                </thead>
                <tbody id="audit-jurnal-body"></tbody>
              </table>
              <p class="ca-empty" id="audit-jurnal-gol" hidden>Niciun eveniment în jurnalul de audit pentru filtrele selectate.</p>
            </div>
          </section>
        </div>
      </section>

      <!-- =================================================================
           TAB 6: EXPORT CONFIGURABIL (CSV / JSON / PRINT-PDF) — ETAPA 4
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
