<!doctype html>
<html lang="ro">
  <head>
    <meta charset="UTF-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <title>Pagina principală · M.E.S.H.</title>

    <link rel="stylesheet" href="{{ asset('css/panou.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=1" />
    <script src="{{ asset('js/comun.js') }}" defer></script>
    <script src="{{ asset('js/panou.js') }}?v=2" defer></script>
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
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

      <!-- Elementele de mai jos rămân ascunse: deconectarea se face din meniul din stânga sus. -->
      <div hidden>
        <p class="who" id="who" hidden></p>

        <button class="logout" id="logout" type="button">Deconectare</button>
      </div>
    </header>

    <main class="content centered">
      <section class="card panou" aria-labelledby="modules-title">
        <ul class="modules" id="modules"></ul>
      </section>

      <noscript>
        <p class="feedback">
          Activează JavaScript pentru a vedea modulele și pentru deconectare.
        </p>
      </noscript>
    </main>
  </body>
</html>
