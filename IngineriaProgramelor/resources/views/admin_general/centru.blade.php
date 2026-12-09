<!doctype html>
<html lang="ro">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>Centru de Comandă &amp; Audit · M.E.S.H.</title>

    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=1" />
    <link rel="stylesheet" href="{{ asset('css/admin_general.css') }}?v=1" />
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
    <script src="{{ asset('js/admin_general.js') }}?v=1" defer></script>
  </head>

  <body
    data-tablou-url="{{ route('centru-admin.tablou-date', [], false) }}"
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
           TAB 2: RAPOARTE AVANSATE DE INVENTAR (ETAPA 2)
           ================================================================= -->
      <section
        class="ca-panel"
        id="panel-inventar"
        role="tabpanel"
        aria-labelledby="tab-btn-inventar"
        hidden
      >
        <div class="ca-card ca-placeholder">
          <span class="ca-placeholder-badge">Etapa 2 · Urmează implementarea</span>
          <h2>Rapoarte Avansate de Inventar (C-32 / RF-032) &amp; Stoc Neutilizabil (C-11)</h2>
          <p>
            Această secțiune va oferi filtrare server-side completă după perioadă, categorie, amplasare
            (hală / rotomat / raft), stare stoc, tip mișcare și utilizator — atât pe stocul curent, cât și
            pe mișcările de stoc, analiză de consum pe echipamente (C-09) și registrul dedicat pieselor
            defecte / de verificat (C-11).
          </p>
        </div>
      </section>

      <!-- =================================================================
           TAB 3: ALERTE STOC & EDITOR PRAGURI MINIME (ETAPA 2)
           ================================================================= -->
      <section
        class="ca-panel"
        id="panel-praguri"
        role="tabpanel"
        aria-labelledby="tab-btn-praguri"
        hidden
      >
        <div class="ca-card ca-placeholder">
          <span class="ca-placeholder-badge">Etapa 2 · Urmează implementarea</span>
          <h2>Alerte de Stoc &amp; Editor Praguri Minime (C-08 / Use Case Administrator General)</h2>
          <p>
            Singura acțiune de scriere a modulului: clasificare automată a articolelor la stoc 0 sau sub pragul
            minim, calcul deficit &amp; consum recent, editare rapidă/în masă a pragurilor minime
            (<code>articol.prag_minim</code>) și export CSV pentru lista de reaprovizionare.
          </p>
        </div>
      </section>

      <!-- =================================================================
           TAB 4: ANALIZĂ MENTENANȚĂ, DOWNTIME & RAPOARTE OPERATOR (ETAPA 3)
           ================================================================= -->
      <section
        class="ca-panel"
        id="panel-mentenanta"
        role="tabpanel"
        aria-labelledby="tab-btn-mentenanta"
        hidden
      >
        <div class="ca-card ca-placeholder">
          <span class="ca-placeholder-badge">Etapa 3 · Urmează implementarea</span>
          <h2>Analiză Mentenanță, Downtime pe 5 Momente (C-24, C-26, C-27) &amp; Rapoarte Operator</h2>
          <p>
            Va include filtrare după perioadă, hală, echipament, prioritate, stadiu, mecanic și operator,
            descompunerea downtime-ului pe cele 4 faze (inclusiv durata intervalelor „în așteptare” calculată
            din <code>istoric_interventie</code>), clasament fiabilitate utilaje / activitate mecanici și
            tabel read-only dedicat pentru „Rapoarte operator &amp; Opriri/Reluări”.
          </p>
        </div>
      </section>

      <!-- =================================================================
           TAB 5: AUDIT, SECURITATE & INTEGRITATE DB (ETAPA 3)
           ================================================================= -->
      <section
        class="ca-panel"
        id="panel-audit"
        role="tabpanel"
        aria-labelledby="tab-btn-audit"
        hidden
      >
        <div class="ca-card ca-placeholder">
          <span class="ca-placeholder-badge">Etapa 3 · Urmează implementarea</span>
          <h2>Audit de Securitate, Conturi &amp; Verificator de Integritate DB (C-01, C-02, RNF-005/007)</h2>
          <p>
            Va expune jurnalul <code>incercare_acces</code> (tentative eșuate și blocări brute-force active),
            istoricul procesat din <code>cerere_cont</code> și <code>resetare_parola</code>, matricea rolurilor
            pe departamente și verificarea automată de reconciliere între <code>stoc_piesa</code> și suma
            mișcărilor din <code>miscare_stoc</code>.
          </p>
        </div>
      </section>

      <!-- =================================================================
           TAB 6: EXPORT CONFIGURABIL (ETAPA 4)
           ================================================================= -->
      <section
        class="ca-panel"
        id="panel-export"
        role="tabpanel"
        aria-labelledby="tab-btn-export"
        hidden
      >
        <div class="ca-card ca-placeholder">
          <span class="ca-placeholder-badge">Etapa 4 · Urmează implementarea</span>
          <h2>Export Configurabil (CSV UTF-8 BOM / JSON / Print-PDF)</h2>
          <p>
            Va permite selectarea din 7 seturi de date, aplicarea filtrelor specifice, alegerea exactă a
            coloanelor prin checkbox-uri (validate prin whitelist server-side), previzualizare rapidă
            (primele 15 rânduri + total) și descărcare în CSV (<code>;</code> sau <code>,</code> cu protecție
            formula injection), JSON formatat sau Raport Print/PDF.
          </p>
        </div>
      </section>

      <div class="ca-tooltip" id="ca-tooltip" hidden role="tooltip"></div>
    </main>
  </body>
</html>
