# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

Laravel 12 records archive for PT Lixicon Indonesia: completed, signed, scanned ISO
forms organised as **SOP → Form → Record**, with per-role SOP access and metadata
search. Blade + Alpine 3 + Tailwind 4 (Vite). No API, no SPA, no queue workers in use.

**`SPEC.md` is authoritative for behaviour.** Read §7 (assumptions), §8 (known
exposure), §9 (deliberately excluded) and §11 (reversals) before changing or
"fixing" anything that looks wrong — several apparent bugs are recorded decisions.
`README.md` covers setup, accounts and the test-suite map. `PRs/user-roles.md` is
the roles brief.

## Commands

```bash
composer dev            # serve + queue + pail + vite together
php artisan serve       # http://127.0.0.1:8000
npm run dev             # only while changing CSS or JS
npm run build           # REQUIRED before committing any Blade/CSS/JS change
vendor/bin/pint         # format (Laravel preset, no pint.json)

php artisan test                             # everything
php artisan test --filter=RoleAccessTest     # one suite
php artisan test --filter=test_method_name   # one test

php artisan migrate --seed                   # schema + SOP catalogue
php artisan db:seed --class="Database\Seeders\UserSeeder"   # rotate passwords only
php artisan catalogue:import inject-data.md --dry-run       # TSV SOP/form catalogue
```

**`public/build/` is committed, and it is on you to keep it current.** The
production host has no Node, so a deploy is a bare `git pull` with no build step.
Tailwind emits only the classes it finds, so a Blade change that introduces a new
utility ships new HTML against old CSS — the markup is right, the rule does not
exist, and nothing anywhere reports it. Run `npm run build` and stage
`public/build` in the same commit as any change to a Blade template,
`resources/css/app.css` or `resources/js/app.js`. See "Deploying" in `README.md`
for the 2026-09-01 incident this rule came from.

MySQL is not a Windows service here — start it from the **XAMPP Control Panel**
before `php artisan serve`. `php artisan db:show` errors under MariaDB (queries a
MySQL-only `performance_schema` table); the connection is fine.

Tests run on SQLite in memory (`phpunit.xml`) with `Storage::fake('local')` — no
database or disk setup, and nothing local is touched.

## Authorization — the part to get right

Four layers, and they are not interchangeable:

1. **`Gate::before` in `AppServiceProvider`** — a role with `has_full_access`
   (or `is_admin`) bypasses every policy. It **must return `null`**, never
   `false`, for everyone else: a `false` there is a verdict that denies every
   gate before any policy runs.
2. **The `administer` gate is deliberately excluded from that bypass.** Full
   access is about *documents*; `administer` (accounts, grant matrix, activity
   log) is Admin only. That split is the whole point of the two flags —
   `User::isAdmin()` vs `User::hasFullAccess()`.
3. **Policies** (`app/Policies/`) answer per-object reads/writes via
   `User::canAccessSopCode()`. Two of them carry a flat `false`, which means
   "everyone without full access" — those roles never reach the method:
   - `SopPolicy::create` is open to any user with a role — every department adds
     to the master list (2026-08-27) — while `update`/`delete` are the flat
     `false`, so only full-access roles change a row already on it. Two guards in
     `SopController` make the open half safe: `grantCreator` (else a role files
     an SOP it cannot then see) and `unclaimedCode` (else a role files
     `SOP-HSE-01 / Rev.9`, collects the auto-grant on the code, and walks into
     every real HSE revision, form and record).
   - `FormTemplatePolicy::create` is the other (2026-08-27): only Admin and HRD
     issue a blank. `view` and `delete` still follow the SOP, so a granted
     department downloads — and can still delete — a blank it may not replace.
   - `SopDocumentPolicy` (2026-08-27) carries the flat `false` on **both**
     `create` and `delete` — Admin and HRD file the procedure and unfile it —
     while `view` follows the SOP so every granted department downloads it.
     Deliberately not a copy of the blank's shape; see its docblock.

   Read both docblocks before touching either.
4. **`scopeVisibleTo(?User)` on `Sop`, `Form`, `Record`** narrows *listings*.
   Scoped comboboxes and payloads are presentation only — the policy on the
   `store`/`update` route is what actually holds, because ids come straight from
   the client.

Grants live on the **role**, not the user, and key on the **`sop_code` string**
(`role_sop_access`), not an FK — so a grant covers a whole code family across all
its revisions. `Role::sopCodes()` re-queries every call on purpose: grants change
mid-request (SopController grants on create, cascades on rename) and a cached list
would answer with stale truth.

`Record::scopeMatching()` keeps its whole term inside **one nested `where`**. It is
called beside `visibleTo()`; a bare `->orWhere(...)` at the same level would leak
the entire archive to any role. Both `/search` and the master-list finder run this
one definition so the two screens cannot disagree about a term.

## Domain rules that are not obvious

- **Uploaded files** go to the Laravel `local` disk (`storage/app/private`), never
  web-accessible. **Never run `php artisan storage:link` against it** — employee
  evaluations would be readable by URL. Every read goes through an authenticated
  route (`records.view`, `records.download`, `templates.download`).
- **Records are hard-deleted**, file and row together, and deletions are *not*
  logged. Both are recorded decisions (SPEC.md §8). Do not soften either without
  changing the spec first.
- **`ActivityLog::record()` logs uploads and edits only.** Descriptions are
  Indonesian, written at the call site.
- **An SOP document is the procedure itself** — the signed PDF a master-list row
  stands for, distinct from the blank (Word/Excel/PDF, printed and filled in) and
  from a record (that blank, filled in and scanned back). Uploaded from a panel
  above the form list on `sops/show`, downloaded from there or from the master
  list's own column. Since 2026-09-01 that column is also where one is filed:
  a row with no document yet renders `action-upload` in place of "Tidak ada"
  for a role that may file one, so the register where the gap is seen is where
  it is closed. Gated on the same `SopDocumentPolicy::create` — every other
  role still reads "Tidak ada", because an Unggah that 403s is a trap. Every upload is kept and the newest is offered, as with a
  blank — but the **revision does not advance**: an SOP carries its revision in a
  column and is unique on `(sop_code, current_revision)`, so a new edition of the
  procedure is a new `sops` row and a re-upload is a correction of the file. Each
  row is stamped with `$sop->current_revision` as it stood.
- **A blank template is never overwritten**, and since 2026-08-27 only a
  full-access role uploads one at all. Each upload is a new `form_templates`
  row stamped with `FormTemplate::nextRevision()` of the newest on file; only the
  trailing number moves, padding and prefix preserved, and a revision with no
  digits is copied forward untouched. The form's own `current_revision`
  deliberately does **not** advance — form codes are unique per
  `(sop_id, form_code, current_revision)` and moving it could collide with a
  sister row the archive holds on purpose.
- **Uploads post one file per request** (`records.store` returns JSON). The Alpine
  `uploader` component in `resources/js/app.js` drives the batch so a 40-scan
  upload never depends on `max_file_uploads`/`post_max_size` and each file reports
  its own result. Raw `File` handles are kept outside Alpine's reactive state —
  a Proxy-wrapped `File` fails `FormData`'s brand check.
- PDF only for records, 100 MB ceiling, no future `record_date`; Word, Excel or
  PDF for templates (PDF joined the set 2026-08-28 — keep the `mimes` rule, the
  `accept` attribute on both upload buttons and `templateDrop`'s extension list
  in step, or a drop refuses what a click would have taken).
- **The video gallery holds no file.** A video lives on YouTube; `videos` stores
  the metadata plus the eleven-character id every embed, thumbnail and share
  link is built from, which is why that table has no `file_path`, `file_size` or
  `mime_type`. `Video::youtubeId()` is the one definition of a valid link — the
  `youtubeId` helper in `app.js` mirrors it so the upload form can preview as
  you paste, but only the PHP one decides. The iframe `src` is always composed
  from the stored id, never from the stored URL.
- **The gallery's two controls are answered on the server** — Judul as a
  substring, Proyek as equality, the same split the master list draws. Not
  filtered in the browser like the master list's form rows: the gallery
  paginates at twelve, and narrowing the page you are on answers a different
  question from the one asked. The Proyek options are built from the projects
  actually filed, so the list can never offer an empty answer, and both
  controls are `appends()`-ed onto the page links.
- **Gallery access is per role, per verb** (2026-11-04): `video.view|create|
  edit|delete` and `photo.*`, gates listed in `Role::MEDIA_ABILITIES`, ticked on
  the Peran editor (`roles.media_access`, JSON). `Gate::before` excludes them
  like `administer`, so full access does **not** imply them — HRD's editor opens
  for these boxes alone. Admin always holds all eight. A `null` column means
  "never configured" and answers with the old rules (`Role::mediaAccess()`):
  everyone views, full access manages photos, only Admin files a video. Videos
  and photos hang off no SOP, so nothing here consults the grant matrix.

- **A Toolbox Meeting Report (TBM, F-COMM-01.03) is data, not a scan**
  (2026-11-18). Filled in on screen; `materi` and `manpower` (groups of
  `{name, rows: [{jabatan, jumlah}]}`) are JSON on the `tbms` row, and every
  total is computed (`Tbm::groupTotal`, `totalManpower`), never stored. Access
  is the role's own `can_tbm` checkbox behind the `tbm` gate — **not** an SOP
  grant — and full-access roles get it through `Gate::before`. The checkbox sits
  outside the role editor's "Pilih semua", so selecting every SOP never grants
  it. The form (`tbmForm`, `resources/js/tbm.js`) saves the report as JSON once,
  then posts each photo to `tbm.photos.store` on its own; a retry resends only
  the photos. TBM photos (`tbm_photos`) are private, JPG/PNG up to 50 MB, and
  never appear in the gallery. `tbm/print` copies the company's Excel form
  (F-COMM-01.03.Rev.0): Times New Roman, the boxed header on every sheet, the
  form's English labels, three photos per documentation sheet. It carries its
  own CSS in mm/pt rather than Tailwind, so it needs no build and does not
  move when the app's styles do.
- **TBM templates are per project** (2026-12-11). `tbm_templates` holds a
  report's header, materi and manpower (`TbmTemplate::FIELDS`) under a
  `project_id` that is always the signed-in account's own — never taken from
  the request. Saved from the report form (`saveTemplate` in `tbm.js`; a name
  saved twice replaces), listed on `tbm/create`, applied by reloading it with
  `?template=ID`, which fills the form from an unsaved `Tbm`. An account with
  no project gets neither panel. Validation is `TbmController::validatedReport`
  for both, so a template cannot hold what a report would refuse. Since
  2026-12-14 a template also carries Nomor TBM, the partner logo and the
  documentation photos — only the date stays out. Files are the template's
  **own copies** under `tbm-templates/{id}/` (never shared paths, so deleting
  a report or template never takes the other's files): `store` copies what is
  already on the server (`tbm_id`, `template_id` + `template_photos`), then
  photos picked on the form post to `tbm.templates.photos.store` one by one.
  A report made from a template copies the logo on save and each photo via
  `tbm.photos.store` with `template_id` + `template_photo` (a position in the
  `photos` JSON). Project delete removes template files before the cascade.
- **TBM Nama Proyek is a select over `projects`** (2026-12-11), preselecting
  the account's own project; the store/update rule is `exists:projects,name`.
  An edit may keep the name a report already carries (`keepProyek`), so a
  report filed under a free-text or since-removed name still saves. The
  `proyek` column stays a string, not an FK; records, videos and photos keep
  their free-text fields.

- **Projects** (2026-12-11): a `projects` table managed by Admin
  (`admin.projects.*`, its own page and nav link under Peran), and `users.project_id` posts an
  HSE account to one project (null on project delete). It grants nothing yet —
  the free-text `proyek` columns on records, videos, photos and TBMs are not
  tied to it.

## UI conventions

- **The navigation has groups** (2026-12-11): an entry in the layout's `$nav`
  is a link `['Label', 'area']` or a group keyed by its heading — **ISO
  Documents** (Master List, Unggahan) and **HSE Operations** (Video, Foto).
  `partials/nav-items` renders both the sidebar and the small-screen menu; a
  group with no visible link is dropped.

- **The interface is Indonesian** — all user-facing strings, flash messages and
  nav labels (`config/app.php` locale `id`, `lang/id/`). SPEC.md §4 "Language"
  still says English and is stale on this point. Code, comments, identifiers and
  commit messages stay English.
- **One hue means one thing everywhere**: blue SOP, violet form, green record,
  amber activity log, rose account, cyan grant, magenta video, orange photo, olive TBM, indigo project; dashboard has no
  hue on purpose.
  Tokens and reasoning live in `resources/css/app.css`; the route→area map is the
  `$areas` array in `resources/views/layouts/app.blade.php`, read by both the sidebar
  bar and the heading badge. Hues belong to **icons and their chips only** —
  buttons, links, table headers and flash colours keep `--color-accent`.
- **The action hues are the one stated exception** (2026-09-01). The five verbs
  an Aksi column offers each carry their own colour — `--color-act-view`
  (accent blue), `-download` (green), `-upload` (grey), `-edit` (amber),
  `-delete` (red), each with a `-soft` tint for the hairline. Entity hues say
  *what you are looking at* and live in the nav, headings and dashboard;
  action hues say *what this will do to it* and live only on the controls in
  `partials/action-*`. The two sets never land on the same mark. Quiet by
  default — coloured glyph and label on white — and the button fills with its
  own hue on hover; filled at rest, a 25-row master list would be a carnival.
  Separation is measured within the five, not against the seven entity hues.
- Tailwind class names in Blade/PHP must be **written out in full**, never
  composed (`"text-{$hue}-600"` is invisible to the scanner).
- Every glyph lives in `resources/views/partials/icon.blade.php` — one file, one
  meaning per icon.
- `partials/action-view.blade.php` is the labelled read control, beside
  `action-download`. `$blank` opens a new tab and is right for a PDF read
  inline; a link to another page of this application leaves it off. The master
  list carries both readings at once (2026-09-01): **Dokumen SOP** holds the
  procedure's Lihat + Unduh (`$blank`, it is a file), and **Aksi** holds a Lihat
  onto `sops.show` (same tab, it is a page) beside Ubah and Hapus. One column
  acts on the file, the other on the row. Aksi is unconditional now — its Lihat
  is on every row — so the `$showAksi` flag is gone; only Kategori still comes
  and goes.
- **An edit screen's delete lives in the card, as a button** (2026-08-29). It
  was a red text link under the card, which read as a footnote rather than as
  one of the two things the screen does. A delete posts to another route with
  another verb and cannot be nested inside the edit form, so it is two halves:
  `partials/delete-form` renders the empty form after the card, and
  `partials/action-delete-button` renders the button inside the card's button
  row, reaching it by id through the HTML `form` attribute — the same mechanism
  the activity log's bulk delete uses. Both halves must be on the page or the
  button is inert; the ids are matched by hand, so keep them in step. The button
  carries `ml-auto`: a permanent delete must not sit next to Simpan perubahan.
- `partials/action-upload.blade.php` is the one single-file upload control
  (`$name`, `$accept`, `$component`). `$component` names the Alpine drop handler
  — `templateDrop` or `documentDrop`, both built by the `fileDrop` factory in
  `app.js`. One handler per accepted set, because the refusal message has to name
  the right types and the drop has to fill the right input when two upload forms
  share a page.
- `.sheet` is the spreadsheet grid the whole archive is read through; it is
  deliberately left out of the colour system. The video gallery is the one
  screen that is not a sheet — a video is read by looking at it, so it is cards.
- The gallery's play/pause and fullscreen controls are the `videoPlayer`
  component in `app.js`. Play and pause are `postMessage` commands to the
  YouTube frame (which is why `embedUrl()` carries `enablejsapi=1`), and the
  label follows the player's own reported state rather than the last click, so
  YouTube's built-in controls cannot desync it. No YouTube script is loaded.
- **The card offers no way out to YouTube** (2026-08-29): no share control and
  no watch link, which is why `Video` has an `embedUrl()` and no `watchUrl()`
  and why the pasted `youtube_url` is stored but never printed. The gallery is
  where a company video is watched. What the embedded player still shows of
  YouTube's own cannot be turned off from here — `modestbranding` has been
  ignored since 2023 and no supported parameter removes it.
- **The master list finder is one box and two filters** (`sops/_finder`, the
  `templateFinder` Alpine component). The box is a substring question over a
  row's `data-hay`; Kode SOP and Kategori are equality questions over `data-sop`
  and `data-kategori`. All three narrow the server-queried uploads half too,
  through the `?fragment=1` query — keep the halves reading the same three
  parameters or the screen answers itself twice.
- **Three blocks narrow together, in the order the screen reads**: the master
  list's own SOP table, the form rows under it, then the uploads. The SOP table
  filters in place (`sopTable` in `app.js`) instead of being swapped out whole
  (2026-08-29). Matching lives on the `finder` **store**, not in
  `templateFinder`: two tables keep their own row lists and a second copy of the
  rule would let one answer a term the other ignores.
- **The screen is one Alpine component in three files**: `sops/index` carries the
  `x-data="templateFinder(...)"` wrapper — the controls (`sops/_finder`), the
  master list, then the answers (`sops/_finder-results`) — because Alpine scope
  is DOM scope and the SOP table sits between the box and the results. Rows are
  marked `data-row="sop"` or `data-row="form"`, and each component scans only its
  own: the two row sets share one element.

## Tests

One Feature suite per area (`tests/Feature/`); `README.md` maps suite → coverage.
`tests/TestCase.php` provides the three account shapes — use them rather than
hand-rolling roles:

- `admin()` — full document access **and** `administer`
- `fullAccessMember()` — every document, administers nothing (the HRD shape)
- `member([...sopCodes])` — a department role granted specific codes

They `updateOrCreate` the role because migrations already insert an `admin` role
on that slug. Every named route but Laravel's two internal `storage.local` ones is
exercised; keep it that way when adding routes.
