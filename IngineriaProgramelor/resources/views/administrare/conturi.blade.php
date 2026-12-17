<!doctype html>
<html lang="ro">
  <head>
    <meta charset="UTF-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <title>Administrare conturi · M.E.S.H.</title>

    <link rel="stylesheet" href="{{ asset('css/panou.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/administrare_conturi.css') }}?v=2" />
    <script src="{{ asset('js/comun.js') }}" defer></script>
    <script src="{{ asset('js/administrare_conturi.js') }}?v=4" defer></script>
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

      <section class="card" aria-labelledby="create-account-title">
        <h2 id="create-account-title">Creează cont utilizator</h2>

        <p class="section-note">
          Creezi direct un cont activ și primești linkul prin care utilizatorul
          își setează singur parola.
        </p>

        <form
          class="create-form"
          id="create-account-form"
          data-email-domain="{{ $domeniuEmail }}"
          autocomplete="off"
        >
          <label class="choice">
            Nume complet
            <input
              id="create-name"
              name="name"
              type="text"
              placeholder="ex. Ion Popescu"
              minlength="2"
              maxlength="120"
              required
            />
          </label>

          <label class="choice">
            E-mail (generat automat)
            <input
              id="create-email"
              name="email"
              type="email"
              placeholder="{{ $domeniuEmail !== '' ? 'prenume.nume@' . $domeniuEmail : 'Se generează automat din nume' }}"
              maxlength="254"
              readonly
              required
            />
          </label>

          <label class="choice">
            Rol
            <select id="create-rol" name="rol" required></select>
          </label>

          <label class="choice">
            Departament
            <select id="create-departament" name="departament"></select>
          </label>

          <div class="create-submit">
            <button class="button primary" id="create-submit" type="submit">
              Creează cont
            </button>
          </div>
        </form>

        <div class="link-box created-box" id="created-account-box" hidden>
          <div class="created-head">
            <p class="link-title" id="created-title"></p>
            <button class="button" id="created-close" type="button">
              Închide
            </button>
          </div>

          <dl class="created-meta" id="created-meta"></dl>

          <div class="created-links">
            <label class="choice">
              Link setare parolă
              <input id="created-reset-link" type="text" readonly />
            </label>

            <label class="choice">
              Link autentificare
              <input id="created-login-link" type="text" readonly />
            </label>
          </div>

          <div class="created-actions">
            <button
              class="button primary"
              id="copy-created-message"
              type="button"
            >
              Copiază mesajul complet
            </button>
            <p class="link-note" id="created-note"></p>
          </div>
        </div>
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

        <div class="accounts-filters" role="search" aria-label="Filtrare conturi">
          <label class="choice">
            Căutare
            <input
              id="filter-search"
              type="search"
              placeholder="Nume complet sau e-mail…"
              autocomplete="off"
            />
          </label>

          <label class="choice">
            Departament
            <select id="filter-department">
              <option value="">Toate departamentele</option>
            </select>
          </label>

          <label class="choice">
            Rol
            <select id="filter-role">
              <option value="">Toate rolurile</option>
            </select>
          </label>

          <label class="choice">
            Stare
            <select id="filter-status">
              <option value="">Toate</option>
              <option value="activ">Active</option>
              <option value="dezactivat">Dezactivate</option>
            </select>
          </label>
        </div>

        <ul class="list" id="accounts"></ul>

        <p class="empty" id="no-accounts-filtered" hidden>
          Niciun cont nu corespunde filtrelor selectate.
        </p>
      </section>

      <p class="toast" id="toast" role="status" aria-live="polite" hidden></p>

      <noscript>
        <p class="feedback">
          Activează JavaScript pentru a administra conturile.
        </p>
      </noscript>
    </main>
  </body>
</html>
