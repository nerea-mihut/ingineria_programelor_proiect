<!doctype html>
<html lang="ro">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Raport {{ $titlu }} · M.E.S.H.</title>
    <style>
      @page {
        size: A4 landscape;
        margin: 12mm;
      }

      * {
        box-sizing: border-box;
      }

      body {
        margin: 0;
        padding: 20px;
        background: #f4f4f6;
        color: #18181b;
        font-family: "Segoe UI", Inter, Arial, sans-serif;
        font-size: 12px;
        line-height: 1.4;
      }

      .toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        max-width: 1240px;
        margin: 0 auto 16px;
        padding: 12px 16px;
        border-radius: 10px;
        background: #1d1e21;
        color: #f6f6f8;
      }

      .toolbar-info {
        font-size: 13px;
      }

      .toolbar-actions {
        display: flex;
        gap: 8px;
      }

      .btn {
        padding: 8px 14px;
        border-radius: 8px;
        border: 1px solid #494b53;
        background: #25262a;
        color: #f6f6f8;
        font: inherit;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
      }

      .btn-primar {
        border-color: #ff951f;
        background: #ff951f;
        color: #17110a;
      }

      .foaie {
        max-width: 1240px;
        margin: 0 auto;
        padding: 24px 28px;
        background: #ffffff;
        border: 1px solid #d4d4d8;
        border-radius: 8px;
        box-shadow: 0 8px 28px rgba(0, 0, 0, 0.08);
      }

      .antet {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 20px;
        padding-bottom: 14px;
        border-bottom: 2px solid #ff951f;
        margin-bottom: 14px;
      }

      .marca {
        display: flex;
        align-items: center;
        gap: 10px;
      }

      .logo {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        background: #ff951f;
        color: #17110a;
        font-weight: 800;
        font-size: 16px;
        display: grid;
        place-items: center;
      }

      .marca strong {
        display: block;
        font-size: 16px;
        letter-spacing: 1.8px;
      }

      .marca span {
        display: block;
        font-size: 11px;
        color: #52525b;
      }

      .titlu-raport {
        text-align: right;
      }

      .titlu-raport h1 {
        margin: 0 0 4px;
        font-size: 18px;
        color: #111214;
      }

      .titlu-raport p {
        margin: 0;
        font-size: 11.5px;
        color: #52525b;
      }

      .meta {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 16px;
        padding: 10px 12px;
        border: 1px solid #e4e4e7;
        border-radius: 6px;
        background: #fafafa;
      }

      .meta-item strong {
        display: block;
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #71717a;
      }

      .meta-item span {
        font-size: 12px;
        font-weight: 600;
        color: #18181b;
        word-break: break-word;
      }

      .meta-wide {
        grid-column: 1 / -1;
        padding-top: 6px;
        border-top: 1px dashed #d4d4d8;
      }

      table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11px;
      }

      thead {
        display: table-header-group;
      }

      tr {
        break-inside: avoid;
      }

      th {
        text-align: left;
        padding: 7px 8px;
        background: #1d1e21;
        color: #ffffff;
        font-weight: 700;
        border: 1px solid #27272a;
        white-space: nowrap;
      }

      td {
        padding: 6px 8px;
        border: 1px solid #d4d4d8;
        vertical-align: top;
        word-break: break-word;
      }

      tbody tr:nth-child(even) {
        background: #f9fafb;
      }

      .gol {
        padding: 20px;
        text-align: center;
        color: #71717a;
        border: 1px dashed #d4d4d8;
        border-radius: 6px;
      }

      .subsol {
        margin-top: 14px;
        padding-top: 8px;
        border-top: 1px solid #e4e4e7;
        display: flex;
        justify-content: space-between;
        font-size: 10.5px;
        color: #71717a;
      }

      @media print {
        body {
          padding: 0;
          background: #ffffff;
        }

        .toolbar {
          display: none !important;
        }

        .foaie {
          max-width: none;
          border: none;
          border-radius: 0;
          box-shadow: none;
          padding: 0;
        }

        th {
          background: #27272a !important;
          color: #ffffff !important;
          -webkit-print-color-adjust: exact;
          print-color-adjust: exact;
        }
      }
    </style>
  </head>

  <body>
    <div class="toolbar">
      <div class="toolbar-info">
        Previzualizare raport printabil / PDF · <strong>{{ $titlu }}</strong> ({{ $total }} înregistrări)
      </div>
      <div class="toolbar-actions">
        <button type="button" class="btn btn-primar" onclick="window.print()">Tipărește / Salvează PDF</button>
        <button type="button" class="btn" onclick="window.close()">Închide</button>
      </div>
    </div>

    <div class="foaie">
      <header class="antet">
        <div class="marca">
          <div class="logo">M</div>
          <div>
            <strong>M.E.S.H.</strong>
            <span>Mentenanță, Erori, Stocuri, Hală · Centru Administrator General</span>
          </div>
        </div>
        <div class="titlu-raport">
          <h1>{{ $titlu }}</h1>
          <p>Raport executiv configurabil · Set date: <code>{{ $set }}</code></p>
        </div>
      </header>

      <section class="meta">
        <div class="meta-item">
          <strong>Generat la</strong>
          <span>{{ $generatLa }}</span>
        </div>
        <div class="meta-item">
          <strong>Generat de</strong>
          <span>{{ $generatDe }}</span>
        </div>
        <div class="meta-item">
          <strong>Total înregistrări</strong>
          <span>{{ $total }} (afișate: {{ count($randuri) }})</span>
        </div>
        <div class="meta-item">
          <strong>Sortare</strong>
          <span>{{ $sortare }}</span>
        </div>
        <div class="meta-item meta-wide">
          <strong>Filtre aplicate</strong>
          <span>{{ $rezumatFiltre }}</span>
        </div>
      </section>

      @if (count($randuri) === 0)
        <p class="gol">Nu există înregistrări care să corespundă filtrelor selectate.</p>
      @else
        <table>
          <thead>
            <tr>
              @foreach ($coloane as $col)
                <th>{{ $col['eticheta'] }}</th>
              @endforeach
            </tr>
          </thead>
          <tbody>
            @foreach ($randuri as $rand)
              <tr>
                @foreach ($coloane as $col)
                  <td>{{ $rand[$col['cheie']] ?? '' }}</td>
                @endforeach
              </tr>
            @endforeach
          </tbody>
        </table>
      @endif

      <footer class="subsol">
        <span>M.E.S.H. · Modul Administrator General — Export Configurabil</span>
        <span>Document generat automat din baza de date curentă la {{ $generatLa }}</span>
      </footer>
    </div>
  </body>
</html>
