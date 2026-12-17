<!doctype html>
<html lang="ro">
  <head>
    <meta charset="UTF-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <title>Creare cont · M.E.S.H.</title>

    <link rel="stylesheet" href="{{ asset('css/acces_cont.css') }}" />
    <script src="{{ asset('js/acces_cont.js') }}" defer></script>
  </head>

  <body class="compact">
    <div class="layout">
      <header class="brand">
        <span class="logo" aria-hidden="true">
          <svg
            width="26"
            height="26"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
          >
            <rect x="4" y="3" width="16" height="18" rx="2"></rect>

            <path d="M8 3v7h8V3M12 10v4M8 17h8"></path>
          </svg>
        </span>

        <div>
          <strong>M.E.S.H.</strong>
          <span>Mentenanță, Erori, Stocuri, Hală</span>
        </div>
      </header>

      <main class="card" aria-labelledby="register-title">
        <h1 id="register-title">Bun venit!</h1>

        <p class="subtitle">Creare cont</p>

        <form
          data-kind="register"
          data-email-domain="{{ $domeniuEmail }}"
          method="post"
          action="{{ url('creare-cont') }}"
        >
          @csrf
          <div class="field">
            <label for="name">Nume complet</label>

            <input
              id="name"
              name="name"
              type="text"
              placeholder="Introdu numele complet"
              autocomplete="name"
              minlength="2"
              maxlength="120"
              required
            />
          </div>

          <div class="field">
            <label for="email">Adresă de e-mail</label>

            <input
              id="email"
              name="email"
              type="email"
              placeholder="{{ $domeniuEmail !== '' ? 'prenume.nume@' . $domeniuEmail : 'Se generează automat din nume' }}"
              maxlength="254"
              readonly
              aria-describedby="email-hint"
              required
            />

            <p class="hint" id="email-hint">
              Se generează automat din numele complet.
            </p>
          </div>

          <div class="field">
            <label for="password">Parolă</label>

            <input
              id="password"
              name="password"
              type="password"
              placeholder="Alege o parolă"
              autocomplete="new-password"
              minlength="8"
              maxlength="72"
              aria-describedby="password-hint"
              required
            />

            <p class="hint" id="password-hint">
              Cel puțin 8 caractere, cu o literă și o cifră.
            </p>
          </div>

          <div class="field">
            <label for="confirm">Confirmă parola</label>

            <input
              id="confirm"
              name="confirm"
              type="password"
              placeholder="Reintrodu parola"
              autocomplete="new-password"
              maxlength="72"
              required
            />
          </div>

          <label class="check" for="show-passwords">
            <input
              id="show-passwords"
              type="checkbox"
              data-passwords="password,confirm"
              aria-controls="password confirm"
            />

            Arată parolele
          </label>

          <button class="primary" type="submit" disabled>
            Trimite cererea
            <span aria-hidden="true">→</span>
          </button>
        </form>

        <p class="feedback" role="status" aria-live="polite" hidden></p>

        <div class="bottom">
          Ai deja cont?

          <a href="{{ route('login') }}"> Autentifică-te </a>
        </div>

        <noscript>
          <p class="feedback">
            Activează JavaScript pentru a putea trimite cererea de cont.
          </p>
        </noscript>
      </main>
    </div>
  </body>
</html>
