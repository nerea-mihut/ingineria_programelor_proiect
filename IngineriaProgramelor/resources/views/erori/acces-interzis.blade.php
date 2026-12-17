<!doctype html>
<html lang="ro">
  <head>
    <meta charset="UTF-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <title>Acces interzis · M.E.S.H.</title>

    <link rel="stylesheet" href="{{ asset('css/panou.css') }}?v=2" />
    <link rel="stylesheet" href="{{ asset('css/meniu.css') }}?v=2" />
    <script src="{{ asset('js/comun.js') }}" defer></script>
    <script src="{{ asset('js/meniu.js') }}?v=1" defer></script>
  </head>

  <body>
    <header class="topbar">
      <a class="brand" href="{{ route('panou') }}">
        <span class="logo" aria-hidden="true">M</span>

        <span class="brand-text">
          <strong>M.E.S.H.</strong>
          <span>Mentenanță, Erori, Stocuri, Hală</span>
        </span>
      </a>

      <div hidden>
        <p class="who" id="who" hidden></p>

        <button class="logout" id="logout" type="button">Deconectare</button>
      </div>
    </header>

    <main class="content narrow">
      <section class="card" aria-labelledby="denied-title">
        <h1 id="denied-title">Acces interzis</h1>

        <p class="subtitle">
          Contul tău nu are drept de acces la această pagină. Dacă ai nevoie de
          ea, vorbește cu administratorul general.
        </p>

        <div class="actions">
          <a class="button primary" href="{{ route('panou') }}">
            ← Înapoi
          </a>
        </div>
      </section>
    </main>
  </body>
</html>
