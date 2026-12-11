<!doctype html>
<html lang="ro">
  <head>
    <meta charset="UTF-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <title>Administrare conturi · M.E.S.H.</title>

    <link rel="stylesheet" href="{{ asset('css/panou.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/administrare_conturi.css') }}" />
    <style>
      .accounts-filters {
        display: grid;
        grid-template-columns: minmax(200px, 1.4fr) minmax(170px, 1fr) minmax(170px, 1fr) auto;
        align-items: end;
        gap: 12px;
        margin-bottom: 14px;
        padding: 12px 14px;
        border: 1px solid var(--line);
        border-radius: 14px;
        background: var(--input);
      }
      .accounts-filters input[type="search"] {
        width: 100%;
        height: 40px;
        padding: 0 12px;
        border: 1px solid var(--line);
        border-radius: 10px;
        background: var(--card);
        color: var(--text);
        font: inherit;
        font-size: 13px;
      }
      .accounts-filters input[type="search"]:focus {
        outline: 2px solid var(--orange);
        outline-offset: 2px;
        border-color: var(--orange);
      }
      .accounts-filter-reset {
        height: 40px;
      }
      #accounts .row[hidden] {
        display: none !important;
      }
      #no-filtered-accounts {
        margin-top: 12px;
      }
      @media (max-width: 900px) {
        .accounts-filters {
          grid-template-columns: repeat(2, minmax(0, 1fr));
        }
      }
      @media (max-width: 560px) {
        .accounts-filters {
          grid-template-columns: 1fr;
        }
      }
    </style>
    <script src="{{ asset('js/comun.js') }}" defer></script>
    <script src="{{ asset('js/administrare_conturi.js') }}" defer></script>
  </head>

  <body>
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
        <p class="who" id="who" hidden></p>

        <button class="logout" id="logout" type="button">Deconectare</button>
      </div>
    </header>

    <main class="content wide">
      <div class="page-head">
        <div>
          <h1>Administrare conturi</h1>

          <p class="subtitle">
            Aprobi cereri de cont, stabilești roluri și departamente și ajuți la
            resetarea parolelor.
          </p>
        </div>

        <a class="button" href="{{ route('panou') }}">
          Înapoi la pagina principală
        </a>
      </div>

      <section class="card" aria-labelledby="requests-title">
        <h2 id="requests-title">
          Cereri de cont
          <span class="badge" id="requests-count" hidden></span>
        </h2>

        <p class="section-note">
          Alege rolul și departamentul, apoi aprobă. Contul poate fi folosit
          imediat după aprobare.
        </p>

        <ul class="list" id="requests"></ul>

        <p class="empty" id="no-requests" hidden>
          Nu există cereri de cont în așteptare.
        </p>
      </section>

      <section class="card" aria-labelledby="resets-title">
        <h2 id="resets-title">
          Cereri de resetare a parolei
          <span class="badge" id="resets-count" hidden></span>
        </h2>

        <p class="section-note">
          Generezi un link și îl transmiți persoanei. Ea își alege singură noua
          parolă.
        </p>

        <div class="link-box" id="link-box" hidden>
          <p class="link-title" id="link-title"></p>

          <div class="link-line">
            <input id="link-value" type="text" readonly aria-labelledby="link-title" />

            <button class="button primary" id="link-copy" type="button">
              Copiază
            </button>
          </div>

          <p class="link-note" id="link-note"></p>
        </div>

        <ul class="list" id="resets"></ul>

        <p class="empty" id="no-resets" hidden>
          Nu există cereri de resetare în așteptare.
        </p>
      </section>

      <section class="card" aria-labelledby="accounts-title">
        <h2 id="accounts-title">
          Conturi
          <span class="badge" id="accounts-count" hidden></span>
        </h2>

        <p class="section-note">
          Schimbarea rolului și dezactivarea au efect imediat, chiar dacă
          persoana este autentificată.
        </p>

        <div class="accounts-filters" aria-label="Filtrare conturi">
          <label class="choice">
            Caută după nume sau e-mail
            <input
              type="search"
              id="filter-account-name"
              placeholder="Caută după nume sau e-mail…"
              autocomplete="off"
            />
          </label>

          <label class="choice">
            Rol
            <select id="filter-account-role" aria-label="Filtrează după rol">
              <option value="">Toate rolurile</option>
              @foreach (\App\Models\Drepturi::roluriPentruInterfata() as $rolOpt)
                <option value="{{ $rolOpt['cod'] }}">{{ $rolOpt['eticheta'] }}</option>
              @endforeach
            </select>
          </label>

          <label class="choice">
            Departament
            <select id="filter-account-dept" aria-label="Filtrează după departament">
              <option value="">Toate departamentele</option>
              @foreach (config('roluri.departamente', []) as $deptOpt)
                <option value="{{ $deptOpt }}">{{ $deptOpt }}</option>
              @endforeach
              <option value="__fara__">Fără departament</option>
            </select>
          </label>

          <button type="button" class="button accounts-filter-reset" id="filter-account-reset">
            Resetează filtrele
          </button>
        </div>

        <ul class="list" id="accounts"></ul>

        <p class="empty" id="no-filtered-accounts" hidden>
          Nu există conturi care să corespundă filtrelor.
        </p>
      </section>

      <p class="toast" id="toast" role="status" aria-live="polite" hidden></p>

      <noscript>
        <p class="feedback">
          Activează JavaScript pentru a administra conturile.
        </p>
      </noscript>
    </main>

    <script>
      (function () {
        "use strict";

        const listaConturi = document.getElementById("accounts");
        const contorConturi = document.getElementById("accounts-count");
        const mesajGolFiltrare = document.getElementById("no-filtered-accounts");
        const inputNume = document.getElementById("filter-account-name");
        const selectRol = document.getElementById("filter-account-role");
        const selectDept = document.getElementById("filter-account-dept");
        const btnReset = document.getElementById("filter-account-reset");

        if (!listaConturi || !inputNume || !selectRol || !selectDept || !btnReset) {
          return;
        }

        function normalizeaza(text) {
          return String(text || "")
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .toLowerCase();
        }

        function extrageNumeFaraBadge(elementStrong) {
          if (!elementStrong) {
            return "";
          }
          let rezultat = "";
          elementStrong.childNodes.forEach((nod) => {
            if (nod.nodeType === Node.TEXT_NODE) {
              rezultat += nod.textContent;
            }
          });
          return rezultat.trim();
        }

        function asiguraOptiuneSelect(selectEl, valoare, eticheta) {
          if (!valoare) {
            return;
          }
          const exista = Array.from(selectEl.options).some((o) => o.value === valoare);
          if (!exista) {
            selectEl.append(new Option(eticheta, valoare));
          }
        }

        function indexeazaRanduri() {
          const randuri = Array.from(listaConturi.children);

          randuri.forEach((li) => {
            const strong = li.querySelector(".person strong");
            const emailSpan = li.querySelector(".person > span");
            const selecturi = li.querySelectorAll("select");
            const selRolRand = selecturi[0];
            const selDeptRand = selecturi[1];

            let codRol = selRolRand ? selRolRand.value : "";
            let etichetaRol = selRolRand?.selectedOptions[0]?.textContent?.trim() || "";
            if (codRol === "" && etichetaRol !== "" && etichetaRol !== "Alege rolul") {
              codRol = etichetaRol.replace(/\s*\(necunoscut\)$/, "");
              asiguraOptiuneSelect(selectRol, codRol, etichetaRol);
            } else if (codRol !== "") {
              asiguraOptiuneSelect(selectRol, codRol, etichetaRol || codRol);
            }

            const valDept = selDeptRand ? selDeptRand.value : "";
            const codDept = valDept === "" ? "__fara__" : valDept;
            if (valDept !== "") {
              asiguraOptiuneSelect(selectDept, valDept, valDept);
            }

            li.dataset.filtruNume = extrageNumeFaraBadge(strong);
            li.dataset.filtruEmail = emailSpan ? emailSpan.textContent.trim() : "";
            li.dataset.filtruRol = codRol;
            li.dataset.filtruDept = codDept;
          });
        }

        function aplicaFiltre() {
          const textCautat = normalizeaza(inputNume.value.trim());
          const rolAles = selectRol.value;
          const deptAles = selectDept.value;
          const areFiltre = textCautat !== "" || rolAles !== "" || deptAles !== "";

          const randuri = Array.from(listaConturi.children);
          const total = randuri.length;
          let vizibile = 0;

          randuri.forEach((li) => {
            const numeNorm = normalizeaza(li.dataset.filtruNume);
            const emailNorm = normalizeaza(li.dataset.filtruEmail);

            const okNume =
              textCautat === "" ||
              numeNorm.includes(textCautat) ||
              emailNorm.includes(textCautat);
            const okRol = rolAles === "" || li.dataset.filtruRol === rolAles;
            const okDept = deptAles === "" || li.dataset.filtruDept === deptAles;
            const vizibil = okNume && okRol && okDept;

            li.hidden = !vizibil;
            if (vizibil) {
              vizibile++;
            }
          });

          if (contorConturi) {
            if (total === 0) {
              contorConturi.hidden = true;
            } else if (areFiltre) {
              contorConturi.textContent = vizibile + " / " + total;
              contorConturi.hidden = false;
            } else {
              contorConturi.textContent = String(total);
              contorConturi.hidden = false;
            }
          }

          if (mesajGolFiltrare) {
            mesajGolFiltrare.hidden = !(total > 0 && vizibile === 0);
          }
        }

        const observer = new MutationObserver(() => {
          indexeazaRanduri();
          aplicaFiltre();
        });
        observer.observe(listaConturi, { childList: true });

        inputNume.addEventListener("input", aplicaFiltre);
        selectRol.addEventListener("change", aplicaFiltre);
        selectDept.addEventListener("change", aplicaFiltre);
        btnReset.addEventListener("click", () => {
          inputNume.value = "";
          selectRol.value = "";
          selectDept.value = "";
          aplicaFiltre();
          inputNume.focus();
        });

        indexeazaRanduri();
        aplicaFiltre();
      })();
    </script>
  </body>
</html>
