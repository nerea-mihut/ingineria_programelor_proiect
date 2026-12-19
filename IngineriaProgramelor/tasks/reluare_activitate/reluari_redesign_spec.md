# Task: Redesign `reluari.blade.php` from a Table into a Live-Polling Card Grid (Mirroring `echipamente.blade.php`)

## 0. Mandatory Agent Safety & Workspace Constraints (READ FIRST)

Before reading or editing any file, strictly obey every rule below:

1. **Stay strictly inside the project root folder.** Never read, list, create, modify, or delete any file or directory outside this Laravel project's root directory (no `../`, no system paths, no home/global config files).
2. **Edit ONLY these 5 Reluări files:**
   * `resources/views/operator/reluari.blade.php`
   * `public/css/reluari.css`
   * `public/js/reluari.js`
   * `app/Http/Controllers/OperatorController.php` *(only to add the operator-scoped JSON endpoint and distinguish `nepreluata` from `in_asteptare`)*
   * `routes/web.php` *(only to register the single GET JSON route inside the existing `rol:operator_cnc` group)* Do **not** create new files or modify any other existing file in the repository.
3. **No Git actions.** Do **not** run `git commit`, `git push`, `git pull`, `git checkout`, `git reset`, `git rebase`, `git clean`, `git stash`, or any other state-changing Git command.
4. **No destructive or environment-altering commands.** Do **not** run migrations, seeders, `composer`, `npm install`, `rm -rf`, database queries that modify data, or edits to `.env`, `config/*`, `vendor/*`, or `node_modules/*`.
5. **Pre-flight safety checks before making changes:**
   * Confirm you are in the project root and that all 5 target files exist.
   * Confirm the reference files (`resources/views/echipamente/echipamente.blade.php`, `public/css/echipamente.css`, `public/js/echipamente.js`) are **read-only** references—do not alter them.
   * Confirm `Sesizare.php`, `Interventie.php`, `/opriri-reluari` (`OpririController`), and all `echipamente` / `mentenanta-sesizari` files remain completely untouched.
   * **Stop and ask the user** if you encounter any unexpected conflict, missing file, or if a task requirement cannot be fulfilled inside the 5 allowed files.

---

## 1. Objective

Convert the operator **Reluarea activității** page (`resources/views/operator/reluari.blade.php`) from a static HTML `<table>` with inline dropdown rows into a **live-updating, responsive, touch-friendly grid of colored square cards** that opens a **large `<dialog>` modal** when a card is clicked.

Mirror `echipamente`'s exact architecture:

* **30-second background JSON polling** (`setInterval`) while the tab is visible and no `<dialog>` is open, so card colors update automatically across pages as mechanics claim, pause, or finalize interventions.
* **Immediate in-memory filtering & re-rendering** (`deseneaza()`) using the existing diacritic-insensitive `#search-sesizari` input and `#filter-stare` `<select>` dropdown.
* **Exact `echipamente.css` state colors** so the same report/machine state looks identical on every page.

---

## 2. Architecture & Domain Constraints (Do NOT Violate)

1. **Authentication (Confirmed `1a`):** The app's `autentificat` middleware imports `Illuminate\Support\Facades\Auth`. Keep `OperatorController.php`'s existing `auth()` lookup (`auth()->id() ?? auth()->user()?->id_utilizator`), and **never** copy `$utilizator` from `echipamente.blade.php` into `reluari.blade.php`.
2. **Strict Data Isolation:** The new JSON endpoint must sit inside `Route::middleware(['autentificat', 'rol:operator_cnc'])` and query **only** `where('id_operator', $idOperator)->whereNull('reluata_la')`. Never return other operators' reports or already-restarted reports.
3. **Do NOT call `/echipamente-date`** or copy any mechanic/admin `data-*` endpoints (`data-preia`, `data-stare`, `data-finalizeaza`, `data-piese`, `data-actualizeaza`, `data-preda`, `data-deconectare`). Those routes are blocked for `operator_cnc` by middleware and must never appear in `reluari.blade.php`.
4. **Keep the restart action as a standard POST form** with `@csrf` pointing to `route('operator.reluare.reia', $idSesizare)`. Do NOT convert the restart POST into a JSON endpoint unless strictly required (keep existing flash messages and server-side validation intact).
5. **Keep existing search & `<select>` filter controls:** Keep `#search-sesizari` and `#filter-stare` as a `<select>` dropdown (do NOT replace with `.filtre-stadiu` chips), and keep the diacritic-insensitive `normalizeaza()` search logic.
6. **CSS Isolation & Load Order:** Do NOT remove `operator.css` (it defines `color-scheme: dark`, `.btn-secundar`, and `.legaturi-operator`). Do NOT load `echipamente.css` directly onto `reluari.blade.php`—copy/adapt the needed grid, card, pulse animation, and dialog rules into `public/css/reluari.css`.

---

## 3. Files to Edit

1. `routes/web.php` (add 1 GET JSON route inside `rol:operator_cnc`)
2. `app/Http/Controllers/OperatorController.php` (extract shared loader helper + add JSON endpoint method + detect `nepreluata` when no intervention row exists)
3. `resources/views/operator/reluari.blade.php` (replace `<table>` with `.matrice` grid shell, `data-*` route attributes, `#actualizare` timestamp, and `<dialog id="dlg-reluare">`)
4. `public/css/reluari.css` (bump `?v=1` to `?v=2` in the `<link>` tag)
5. `public/js/reluari.js` (bump `?v=1` to `?v=2` in the `<script>` tag)

---

## 4. State & Color Mapping (Strictly Aligned with `echipamente.css`)

Use the exact colors, text contrast, and animations from `public/css/echipamente.css` so states match across all pages:

| State key | Meaning on Reluări | Label | Sort rank | Background Color | Text Color | Extra styling |
| --- | --- | --- | --- | --- | --- | --- |
| `finalizata` | Solved, awaiting operator restart (`reluata_la IS NULL`) | `Finalizată (Gata de reluare)` | 0 | `#4fc3f7` (light blue) | `#04222a` | Matches `.stadiu-repaus` in `echipamente.css` (repaired, awaiting operator restart confirmation). |
| `nepreluata` | No row in `interventie` yet | `Nepreluată` | 1 | `#c62828` (red) | `#fff` | Matches `.stadiu-nepreluata` with pulsing `@keyframes puls` animation (disabled if `prefers-reduced-motion: reduce`). |
| `in_lucru` | Mechanic actively working | `În lucru` | 2 | `#f9a825` (yellow) | `#1b1400` | Matches `.stadiu-in_lucru`. |
| `in_asteptare` | Mechanic paused / waiting for parts | `În așteptare` | 3 | `#7e57c2` (purple) | `#fff` | Matches `.stadiu-in_asteptare`. |

* **Status badge/pill inside card:** `background: rgba(0, 0, 0, 0.28); border-radius: 999px;` (matching `.patrat-stadiu`).
* **Hover & focus states:** `transform: translateY(-2px); box-shadow: 0 6px 18px rgba(0, 0, 0, 0.45);` and `outline: 3px solid #fff; outline-offset: 2px;` on `:focus-visible`.

---

## 5. Backend Changes (`routes/web.php` & `OperatorController.php`)

### 5.1 `routes/web.php`

Inside the existing `Route::middleware(['autentificat', 'rol:operator_cnc'])->group(...)` block, directly next to `operator.reluare.index` and `operator.reluare.reia`:

* Add one `GET` route: `/reluare-activitate-date` → `[OperatorController::class, 'reluareActivitateDate']`, named `operator.reluare.date`.

### 5.2 `app/Http/Controllers/OperatorController.php`

* Extract a private helper (e.g., `incarcaSesizariOperator(int|string|null $idOperator)`) used by both `reluareActivitate()` and `reluareActivitateDate()` so Blade rendering and JSON polling always return the exact same state calculation.
* **Fix the `nepreluata` collapse:** When fetching the latest row from `interventie` for each `$sesizare`:
  * If **no** `interventie` row exists (`$ultimaInterventie === null`), set `$stare = 'nepreluata'` (instead of letting `Interventie::getStareBySesizare()` collapse it into `in_asteptare`).
  * Otherwise use `$ultimaInterventie->stare` (`in_lucru`, `in_asteptare`, or `finalizata`).
  * Set `$sesizare->poate_fi_reluata = ($stare === Interventie::STARE_FINALIZATA)`.
* Add `reluareActivitateDate(Request $request)` returning JSON:
  * `{ "sesizari": [ ... ] }` where each item contains only:
    * `id_sesizare` (int)
    * `echipament` (string, `$sesizare->echipament->denumire ?? '—'`)
    * `descriere_problema` (string)
    * `raportata_la` (string)
    * `stare_interventie` (`finalizata` | `nepreluata` | `in_lucru` | `in_asteptare`)
    * `poate_fi_reluata` (bool)
    * `constatari` (string|null)
    * `lucrari` (string|null)
    * `finalizata_la` (string|null)
    * `action_url` (string, `route('operator.reluare.reia', $sesizare->id_sesizare)` when `poate_fi_reluata` is true, else `null`)
  * Keep `$idOperator = auth()->id() ?? auth()->user()?->id_utilizator;` and query **only** `where('id_operator', $idOperator)->whereNull('reluata_la')`.

---

## 6. Detailed Requirements for `reluari.blade.php`

### 6.1 `<body>` Data Attributes (Mirroring `echipamente.blade.php`)

Add these attributes on `<body>` so JS has zero hardcoded URLs:

* `data-date="{{ route('operator.reluare.date', [], false) }}"`
* `data-login="{{ route('login', [], false) }}"`

### 6.2 Header, Title & Status Bar

* Keep `<header class="bara">` with logo (`M` / `M.E.S.H.`) and the existing `<nav class="legaturi-operator">` tabs (`Raportare defecțiune` / `Reluarea activității`).
* In `.titlu-pagina`, add `<span class="actualizare" id="actualizare" role="status"></span>` to display `"Actualizat la HH:MM"` after each poll (matching `echipamente.blade.php`).
* Keep `session('success')` / `session('error')` flash banners (`.flash.flash-succes` and `.flash.flash-eroare`).

### 6.3 Search & Filter Toolbar (`.unelte`)

* Keep `#search-sesizari` (`type="search"`, placeholder `"Caută după echipament sau descriere…"`).
* Keep `<select id="filter-stare">` with options:
  * `all` — `Toate` *(default)*
  * `finalizata` — `Finalizate (Gata de reluare)`
  * `nepreluata` — `Nepreluate`
  * `in_lucru` — `În lucru`
  * `in_asteptare` — `În așteptare`
* Add `<span class="sumar" id="sumar" role="status"></span>` showing `"X sesizări · Y gata de reluare"`.

### 6.4 Card Grid Container

* Replace the entire `<section class="tabel-cadru"><table>...</table></section>` with:
  * `<section class="matrice matrice-reluari" id="matrice-reluari" aria-label="Sesizările tale active"></section>`
  * `<p class="gol" id="gol" hidden>Nu aveți sesizări active care așteaptă reluarea activității.</p>`
  * `<p class="gol" id="gol-filtru" hidden>Nicio sesizare pentru filtrul ales.</p>`
  * *(Optional: keep a `<p class="msg" id="mesaj" role="alert" hidden></p>` for fetch errors, matching `echipamente.blade.php`.)*
* Note: You may either leave `#matrice-reluari` empty for the immediate `incarca()` fetch (identical to `echipamente.blade.php`) or render initial cards via Blade `@forelse` and replace them on poll. Either way, `reluari.js` must take over rendering from `stare.sesizari` after `incarca()`.

### 6.5 Large Details & Restart `<dialog>` Modal

Add a single shared `<dialog id="dlg-reluare" class="dialog dlg-mare">` modeled after `#dlg` in `echipamente.blade.php`:

* Store server validation re-open metadata as attributes on `<dialog>`:
  * `data-open-sesizare="{{ session('open_sesizare_id') }}"`
  * `data-old-reluata="{{ old('reluata_la') }}"`
  * `data-reluata-error="{{ $errors->first('reluata_la') }}"`
* `.dlg-interior` wrapper containing:
  * `.dialog-cap` with `<h2 id="dlg-titlu">Sesizare</h2>` and `<button type="button" class="inchide" data-inchide aria-label="Închide">×</button>`.
  * Read-only detail rows (`.detalii-sesizare` with `.rand-detaliu` pairs), populated via `textContent` (never `innerHTML`):
    * **Echipament**
    * **Problemă raportată**
    * **Raportată la**
    * **Stare intervenție**
    * **Finalizată la** *(hidden if empty)*
    * **Constatări** *(hidden if empty)*
    * **Lucrări efectuate** *(hidden if empty)*
  * **Restart Form block** (`id="dlg-form-reluare"`):
    * `method="POST"` with `@csrf`. Action URL is set dynamically from `s.action_url`.
    * Shown **only** when `s.poate_fi_reluata === true`.
    * `<label for="dlg-reluata-la">Data și ora reluării activității</label>` + `<input type="datetime-local" id="dlg-reluata-la" name="reluata_la" required>`.
    * Keep input **blank** when opening a new card (unless reopening from a validation error).
    * `<p class="eroare-reluare" id="dlg-eroare" hidden></p>` inside the form.
    * Large touch-friendly buttons (`.btn-mare`, `min-height: 52px`):
      * `<button type="submit" class="btn btn-primar btn-mare btn-confirm-reluare">Confirmă reluarea</button>`
      * `<button type="button" class="btn btn-secundar btn-mare" data-inchide>Anulează</button>`
  * **Read-only notice** (`id="dlg-info-asteptare"`):
    * Shown when `s.poate_fi_reluata === false`, explaining that activity cannot be restarted until the intervention is finalized.

---

## 7. Detailed Requirements for `public/css/reluari.css`

1. **Grid layout (`.matrice-reluari`):**
   * `display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; max-width: 900px; margin: 0 auto 24px;`
   * `@media (max-width: 640px)`: `grid-template-columns: repeat(2, minmax(0, 1fr));`
2. **Card styling (`.patrat`):**
   * Square aspect ratio (`aspect-ratio: 1 / 1`), centered flex column, `padding: 12px`, `border-radius: 16px`, `cursor: pointer`, bold typography (`clamp(...)`), `transition: transform 0.12s ease, background-color 0.4s ease, box-shadow 0.12s ease;`, hover lift, and `:focus-visible` outline.
   * State classes matching `echipamente.css`:
     * `.patrat.stadiu-finalizata` → `#4fc3f7` bg, `#04222a` text *(matches `repaus` on Echipamente)*.
     * `.patrat.stadiu-nepreluata` → `#c62828` bg, `#fff` text + `animation: puls 1.8s ease-in-out infinite;` (copy `@keyframes puls` and `@media (prefers-reduced-motion: reduce)` from `echipamente.css`).
     * `.patrat.stadiu-in_lucru` → `#f9a825` bg, `#1b1400` text.
     * `.patrat.stadiu-in_asteptare` → `#7e57c2` bg, `#fff` text.
   * `.patrat-cod`, `.patrat-hala` (with `-webkit-line-clamp: 2` for long descriptions), `.patrat-stadiu`, `.patrat-prio`.
3. **Dialog styling (`#dlg-reluare.dlg-mare`):**
   * Copy `#dlg.dlg-mare`, `.dlg-interior`, `.detalii-sesizare`, `.rand-detaliu`, and `.btn-mare` rules from `echipamente.css`, scoped to `#dlg-reluare`.
   * Explicitly style `#dlg-reluare input[type="datetime-local"]` (`width: 100%; min-height: 48px; padding: 0 14px; font-size: 1rem; color: var(--text); background: var(--fundal); border: 1px solid var(--contur); border-radius: 10px;`).
4. **Cleanup:** Remove obsolete table-only rules (`.reluare-dropdown-row`, `.reluare-inline-form`). Keep `.flash`, `.flash-succes`, `.flash-eroare`, `#filter-stare`, `.eroare-reluare`, `.actualizare`, and `.is-hidden`.

---

## 8. Detailed Requirements for `public/js/reluari.js`

Mirror `public/js/echipamente.js`'s polling and rendering loop:

1. **State & Route Setup:**
   * Read `data-date` and `data-login` from `document.body.dataset`, and CSRF token from `meta[name="csrf-token"]`.
   * Maintain `const stare = { sesizari: [], filtru: "all", text: "", deschis: null };`.
   * Define `STARI` map with Romanian labels and sort rank matching Section 4 (`finalizata: 0`, `nepreluata: 1`, `in_lucru: 2`, `in_asteptare: 3`).
2. **Safe DOM Helper & Fetch Wrapper (`cere()`):**
   * Use `el()` / `textContent` for **all** dynamic values—never `innerHTML` (prevents XSS).
   * `cere(url)` uses `fetch` with `Accept: application/json`, `X-CSRF-TOKEN`, `credentials: "same-origin"`, `cache: "no-store"`. Redirect to `rute.login` on `raspuns.redirected || 401 || 419`.
3. **Data Loading (`incarca()`):**
   * Calls `cere(rute.date)`, updates `stare.sesizari`, calls `deseneaza()`, and stamps `#actualizare` with `"Actualizat la HH:MM"`.
   * Checks `dlg.dataset.openSesizare` **once** after the initial load: if non-empty, finds the matching report, calls `deschideDialog(s)`, populates `#dlg-reluata-la.value` with `dlg.dataset.oldReluata`, and shows `dlg.dataset.reluataError` in `#dlg-eroare`.
4. **30-Second Live Polling:**
   * Mirror `echipamente.js` exactly:

     ```
     setInterval(() => {
         if (!document.hidden && !dlg.open) {
             incarca().catch(() => {});
         }
     }, 30000);
     ```
5. **Filtering & Rendering (`deseneaza()`):**
   * Reuse `normalizeaza()` (NFD diacritic removal).
   * Filter `stare.sesizari` by `#filter-stare` (`all` or exact `stare_interventie` match) and `#search-sesizari` (matching `echipament` or `descriere_problema`).
   * Sort by `STARI[x.stare_interventie].rang` ascending so `finalizata` (ready to restart) cards always appear first.
   * Build `<button type="button" class="patrat stadiu-<stare_interventie>">` cards via `replaceChildren(...)` containing:
     * `.patrat-prio`: `#<id_sesizare>`
     * `.patrat-cod`: `s.echipament`
     * `.patrat-hala`: truncated `s.descriere_problema`
     * `.patrat-stadiu`: `STARI[s.stare_interventie].eticheta`
   * Update `#sumar` (`"X sesizări · Y gata de reluare"`), `#gol` (when `stare.sesizari.length === 0`), and `#gol-filtru` (when filtered list is empty but `stare.sesizari.length > 0`).
6. **Dialog Lifecycle (`deschideDialog(s)` & closing):**
   * Populate read-only rows via `textContent`; hide optional rows (`finalizata_la`, `constatari`, `lucrari`) when empty.
   * If `s.poate_fi_reluata`, set `form.action = s.action_url`, show `#dlg-form-reluare`, hide `#dlg-info-asteptare`, leave `#dlg-reluata-la` blank (unless reopening from validation error).
   * Else hide `#dlg-form-reluare` and show `#dlg-info-asteptare`.
   * On `[data-inchide]` click call `dlg.close()`. On `close` event reset `stare.deschis = null`, clear `#dlg-eroare`, and reset `.btn-confirm-reluare` (`disabled = false`, text `"Confirmă reluarea"`).
   * On `#dlg-form-reluare` `submit`, disable `.btn-confirm-reluare` and set its text to `"Se confirmă…"`.

---

## 9. Optional Note for the Developer (Out of Scope for This Pass)

* `app/Models/Sesizare.php` is missing `use Illuminate\Database\Eloquent\Relations\BelongsTo;`, which is why `OperatorController::reluareActivitate()` currently catches `\TypeError`. Adding that single import cleans it up.
* Consider adding `->whereNumber('idSesizare')` to the `operator.reluare.reia` route in `routes/web.php`.