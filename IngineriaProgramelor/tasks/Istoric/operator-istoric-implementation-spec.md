# M.E.S.H. — Operator "Istoric" Tab Specification

## 0. Constraints & AI Engineering Rules (READ FIRST)

Before taking any action, strictly obey all of the following rules:

 1. **Workspace Boundary:** Do NOT read, list, modify, create, delete, or execute any action on files or directories **outside** the project's root folder.
 2. **No Git Commands:** Do NOT run any `git` commands (`git status`, `git diff`, `git add`, `git commit`, `git checkout`, `git push`, etc.).
 3. **Strict File Scope (Allowlist Only):** Only create or modify the **exact files** listed in the Allowed Files table below. Do NOT touch any other file in the repository.
 4. **Minimal, Surgical Diffs:** Do NOT refactor, reformat, rename, or remove existing working code, comments, imports, or methods outside the scope of this task.
 5. **No Database / Environment Changes:** Do NOT create or run migrations, seeders, `.env` edits, or destructive shell/SQL commands.
 6. **No Extra Dependencies:** Do NOT install or update Composer or npm packages.
 7. **Reuse Existing Patterns:** Follow the project's existing Romanian naming conventions, CSS variables/classes, Blade structure, and Laravel routing/middleware conventions.
 8. **Security First:** Never bypass authentication or role middleware, never expose another operator's data, and always sanitize/escape dynamic content rendered in the DOM.
 9. **No Guessing:** If a file path, route name, or database column differs unexpectedly from this spec, stop and report the discrepancy instead of inventing workarounds.
10. **Clean Output:** Do not leave debug statements, temporary files, or unused imports behind.

### Allowed Files

| Action | File Path | Responsibility |
| --- | --- | --- |
| **Modify** | `routes/web.php` | Register the history page route and its JSON data route inside the `operator_cnc` middleware group. |
| **Modify** | `app/Http/Controllers/OperatorController.php` | Add the two new handler methods for the operator history page and its JSON endpoint. Do NOT modify existing methods. |
| **Modify** | `resources/views/operator/operator.blade.php` | Add the `Istoric` navigation link to the operator header bar only. |
| **Modify** | `resources/views/operator/reluari.blade.php` | Add the `Istoric` navigation link to the operator header bar only. |
| **Create** | `resources/views/operator/istoric.blade.php` | New Blade view rendering the operator history UI, mirroring `istoric_echipamente.istoric`. |
| **Create** | `public/js/istoric-operator.js` | New client-side script managing filters, period chips, data fetching, rendering, and pagination. |
| **Read-only** | `public/css/istoric-echipamente.css` | Reference and reuse existing classes as-is. Do NOT modify this file. |

---

## 1. Objective & Context

Operators (`operator_cnc` role) currently have two views in M.E.S.H.:

1. **Raportare defecțiune** (`/raportare-defectiune`) — submit a new fault report (`sesizare`).
2. **Reluarea activității** (`/reluare-activitate`) — view **active** (unresumed) reports as a card grid and confirm resumption when maintenance finishes.

**Task:** Add a third view, **Istoric**, accessible via a new navigation button placed inline with and to the right of **Reluarea activității** in the top-right operator navbar. It must display **all** fault reports submitted by the **currently logged-in operator** from any time (both active and resumed), styled to match the existing **Istoric echipamente** page.

---

## 2. Inputs & Data Sources

### A. Authenticated User Context

* Resolved via the existing session auth (`autentificat` and `rol:operator_cnc` middleware).
* The logged-in operator's identifier (`auth()->id()` or `auth()->user()->id_utilizator`) is the **mandatory** data-scoping key.

### B. Query Parameters (JSON Endpoint Input)

The client sends optional GET parameters to the data endpoint:

* `id_echipament` *(optional integer)* — filters reports to a single equipment item; empty/omitted means all equipment.
* `de_la` *(optional `YYYY-MM-DD` string)* — inclusive start date filter against `sesizare.raportata_la`.
* `pana_la` *(optional `YYYY-MM-DD` string)* — inclusive end date filter against `sesizare.raportata_la` (treat as covering the full day up to `23:59:59` / `< next day 00:00:00`).
  * If both `de_la` and `pana_la` are provided and `pana_la < de_la`, swap them gracefully.
* `pagina` *(optional integer, default `1`)* — 1-indexed page number for pagination (50 rows per page).

### C. Database Tables (Read-Only)

* `sesizare` — primary source (`id_sesizare`, `id_echipament`, `id_operator`, `descriere_problema`, `raportata_la`, `reluata_la`).
* `echipament` — equipment metadata (`id_echipament`, `cod`, `denumire`, `hala`).
* `utilizator` — joined twice: once for the reporting operator (`s.id_operator`) and once for the assigned mechanic (`i.id_mecanic`).
* `interventie` — latest intervention per report (to obtain `id_mecanic` and `stare`). Must **not** duplicate report rows if a report has multiple intervention records.
* `oprire` — fallback source for `reluata_la` if not stored directly on `sesizare`.

---

## 3. Expected Outputs & Behavior

### A. Navigation Integration

* All three operator pages (`operator.blade.php`, `reluari.blade.php`, `istoric.blade.php`) must render the same horizontal `<nav class="legaturi-operator">` containing, in order:
  1. `Raportare defecțiune`
  2. `Reluarea activității`
  3. `Istoric`
* The active route must receive the existing `.activ` pill highlight class.

### B. Page Route Output (HTML View)

* Returns the Blade view `operator.istoric`.
* Passes the list of equipment items (ordered consistently) to populate the equipment filter dropdown.
* Reuses the existing dark-theme stylesheets (`operator.css`, `inventar.css`, `istoric-echipamente.css`, `meniu.css`) without modifying `istoric-echipamente.css`.
* Because this page has **3 filter controls** (`Echipament`, `De la`, `Până la`) instead of 4 (no CSV export button), apply a **locally scoped** grid override inside `istoric.blade.php` so the filter bar aligns cleanly in 3 equal columns on desktop and stacks on mobile (`<= 900px`).

### C. Data Route Output (JSON Contract)

* Protected by the same `autentificat` and `rol:operator_cnc` middleware.
* Always responds with `Cache-Control: no-store`.
* If unauthenticated, returns HTTP `401` with `{ succes: false, mesaj: "..." }`.
* On success, returns HTTP `200` with:
  * `succes`: boolean (`true`)
  * `total`: total number of matching reports for the logged-in operator
  * `pagina`: current page number
  * `pe_pagina`: page size (`50`)
  * `randuri`: ordered newest-first (`raportata_la DESC, id_sesizare DESC`), each item containing the equipment display name/code, hall (`hala`), report timestamp (`raportata_la`), operator full name, resume timestamp (`reluata_la`, resolving from `sesizare` first and falling back to `oprire`), mechanic full name, fault description (`descriere_problema`), and intervention status (`stadiu`, defaulting to `nepreluata`).

### D. Table Layout & Columns

The table must match the look and feel of `Istoric echipamente` (including the subtle left-border status accent per row and mobile `data-label` stacking) with these **6 columns in this exact order**:

1. **Echipament** (equipment name/code; hall name may be shown as secondary muted subtext like in `Istoric echipamente`)
2. **Data/ora sesizare** (formatted `YYYY-MM-DD HH:MM`)
3. **Operator** (reporting operator's full name)
4. **Data/ora reluare** (formatted `YYYY-MM-DD HH:MM`, or `—` if not yet resumed)
5. **Mecanic** (mechanic's full name, or `—` if unassigned)
6. **Defecțiune** (reported problem description, wrapped safely)

### E. Interactive Client Behavior (`istoric-operator.js`)

* **On initial load:** Fetch page 1 using the default filter state (`30 zile` active chip, `de_la` = 30 days ago, `pana_la` = today, all equipment).
* **Quick period chips:** `7 zile`, `30 zile`, `90 zile`, `Tot`.
  * Clicking a numeric chip sets `de_la` / `pana_la` accordingly, highlights that chip, resets to page 1, and refetches.
  * Clicking `Tot` clears both date inputs (showing all-time reports), highlights `Tot`, resets to page 1, and refetches.
* **Manual filters:** Changing the equipment dropdown or either date input resets to page 1 and refetches. Manual date edits clear the active state on the period chips.
* **States:**
  * Show a concise summary count (`1 sesizare găsită` / `N sesizări găsite`).
  * Show an empty-state message when no rows match the selected filters.
  * Show an inline error message on network/server failure; redirect to the login page on HTTP `401`.
* **Pagination:** `← Înapoi`, `Pagina X din Y`, `Înainte →`. Disable buttons at boundaries.

---

## 4. Integration with Other M.E.S.H. Modules

* **Raportare defecțiune (`OperatorController::raporteaza`):** Any new report submitted by the logged-in operator must immediately appear in **Istoric** (with `Data/ora reluare` = `—` and `Mecanic` = `—` until picked up).
* **Mentenanță / Echipamente (`SesizariController`):** When a mechanic claims, updates, or finishes an intervention, the **Istoric** row reflects the updated mechanic name and left-border status accent on the next fetch/reload.
* **Reluarea activității (`OperatorController::reiaActivitate`):** Once the operator confirms resumption, the report disappears from the active card grid in `Reluarea activității` and remains visible in **Istoric** with its populated `Data/ora reluare` timestamp.
* **Istoric echipamente (`IstoricEchipamenteController`):** Completely unaffected. No routes, controllers, views, or CSS belonging to `Istoric echipamente` may be modified.

---

## 5. Edge Cases & Security Guarantees

* **Cross-operator isolation:** Never accept `id_operator` from query parameters. Always bind the filter to the authenticated session user.
* **Multiple interventions per report:** Ensure the join to `interventie` selects only the **latest** intervention per `id_sesizare` so rows are never duplicated.
* **Null/missing values:** Display `—` for missing `reluata_la`, `mecanic`, or `operator`.
* **XSS prevention:** Escape all server-supplied strings before inserting them into the DOM.
* **Responsive layout:** At viewport widths `<= 900px`, the table must collapse cleanly into stacked rows using the `data-label` pattern from `istoric-echipamente.css`.

---

## 6. Acceptance Criteria

* \[ \] Only the allowed files were created/modified; `public/css/istoric-echipamente.css` is untouched.
* \[ \] `Istoric` button appears inline to the right of `Reluarea activității` on all 3 operator pages with proper active styling.
* \[ \] Table displays the exact 6 columns in the specified order and matches the dark `Istoric echipamente` aesthetic.
* \[ \] Strictly returns only reports belonging to the currently logged-in operator.
* \[ \] `Tot` chip clears date bounds and returns all-time history.
* \[ \] Active reports display `—` for `Data/ora reluare`; resumed reports display their resumption timestamp.
* \[ \] Pagination, empty states, error states, and `401` redirect all behave as specified.