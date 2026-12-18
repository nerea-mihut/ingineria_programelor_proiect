<!doctype html>
<html lang="ro">
  <head>
    <meta charset="UTF-8" />
    <title>Resetare parolă · M.E.S.H.</title>
  </head>
  <body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.5; margin: 0; padding: 24px;">
    <p>Bună, {{ $numeComplet }},</p>

    <p>
      A fost generat un link pentru resetarea parolei contului tău M.E.S.H.
      Apasă butonul de mai jos pentru a seta o parolă nouă:
    </p>

    <p style="margin: 24px 0;">
      <a
        href="{{ $linkResetare }}"
        style="display: inline-block; padding: 12px 20px; background: #ff951f; color: #17110a; text-decoration: none; font-weight: bold; border-radius: 8px;"
      >
        Resetează parola
      </a>
    </p>

    <p>
      Dacă butonul nu funcționează, copiază linkul în browser:<br />
      <a href="{{ $linkResetare }}">{{ $linkResetare }}</a>
    </p>

    <p>
      Linkul este valabil {{ $minuteValabilitate }} de minute și poate fi folosit o singură dată.
    </p>

    <p>
      Dacă nu ai cerut tu resetarea parolei, poți ignora acest mesaj.
    </p>
  </body>
</html>
