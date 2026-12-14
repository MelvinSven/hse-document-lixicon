# Document Master List

Records archive for PT Lixicon Indonesia. Stores completed, signed, scanned ISO
forms organised as **SOP → Form → Record**, with per-form retention periods and
metadata search.

The behaviour of this system is specified in [SPEC.md](SPEC.md). Read §7
(assumptions) and §8 (known exposure) before extending it.

## Requirements

- PHP 8.2+ with `pdo_mysql`, `fileinfo`, `mbstring`, `zip`
- MySQL 8 or MariaDB 10.4+
- Node 20+ and Composer 2

## Setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# create the schema, then load the SOP catalogue
php artisan migrate --seed
npm run build
```

Set the database name, user, and password in `.env` before migrating.

## Running locally

MySQL must be started first. On this machine that means opening the **XAMPP
Control Panel and pressing Start next to MySQL** — it is not installed as a
Windows service, so it does not come up on its own after a reboot.

```bash
php artisan serve      # http://127.0.0.1:8000
npm run dev            # only while changing CSS or JS
```

## Signing in

Three roles: Admin, HRD and HSE (the others were removed 2026-12-09, this
archive being HSE's). HSE reaches only its granted SOPs. HRD reaches every
SOP and may add, edit and delete on the master list. Only `admin` manages
accounts, edits the grant matrix and reads the activity log. See SPEC.md §4 Roles
for the grants.

| Username | Role | Password |
|---|---|---|
| `admin` | Admin — every SOP, and manages the system | value of `ADMIN_PASSWORD` in `.env` |
| `hrd` | HRD — every SOP, full CRUD, administers nothing | value of `DEFAULT_ROLE_PASSWORD` |
| `hse` | HSE | " |

Both variables default to `lixicon2026`.

**Change them before this system holds real employee records**, then run
`php artisan db:seed --class="Database\Seeders\UserSeeder"` to apply it — editing
`.env` alone does not change accounts that already exist. Use the `--class` form:
it rotates passwords without touching the document catalogue.

The Admin adds, edits and removes accounts under **Users**, and edits which SOPs
each role reaches under **Roles**. Re-running `RoleSeeder` will not undo those
edits: it only writes grants for a role that has none.

Every upload is attributed to the account that filed it.

## Testing

```bash
php artisan test                       # everything
php artisan test --filter=RoleAccess   # one suite
```

Runs against SQLite in memory (`phpunit.xml`) — no database setup, nothing touched
on disk. Uploads are faked with `Storage::fake('local')`.

| Suite | Covers |
|---|---|
| `AuthTest` | Sign in and out, bad credentials, guest redirects, login throttle, password hashing |
| `SopCrudTest` | SOP create/edit/delete, delete blocked while forms exist, grant cleanup on delete, no revision marker in the code or name |
| `FormCrudTest` | Form create/edit/delete, delete blocked while records exist, template files removed from disk |
| `FormRevisionTest` | The same form code at two revisions under one SOP |
| `RecordUploadTest` | PDF-only, 100 MB ceiling, no future dates, revision default, duplicate-filename warning |
| `RecordLifecycleTest` | Inline view vs. download, missing-file 404, edit, hard delete takes the file |
| `FormTemplateTest` | Word/Excel/PDF blanks, rejection of anything else, download, delete promotes the previous, upload is full-access only |
| `SopDocumentTest` | The SOP's own procedure PDF: Admin/HRD upload, everyone granted the code downloads, revision stamp, delete promotes the previous |
| `SearchTest` | Title, form code/name, SOP code/name, revision, date; no reach inside the PDF |
| `TemplateFinderTest` | The master-list finder: rows, blanks, download links, the Kode SOP and Kategori filters, and the scoping behind them |
| `RoleAccessTest` | Scoping, 403s on direct URLs, upload gate, search leaks, code-namespace guard |
| `AdminManagementTest` | Account CRUD, last-admin guards, grant matrix add/remove, the user list's columns |
| `ProjectTest` | Project CRUD (Admin only), posting an account to a project, unassigned on project delete, and the grouped navigation (ISO Documents, HSE Operations) |
| `ActivityLogTest` | What is logged, what is deliberately not, ordering, pagination, the date filter, admin-only pruning one row at a time or in bulk |
| `DashboardTest` | Scoped totals and recent uploads, the five-row panels and their blank-template column, the admin-only activity panel, the help card's move |
| `VideoGalleryTest` | The gallery is open to every account, filing, editing and removing a video is Admin's alone by default (per-role gallery access is in `AdminManagementTest`), the YouTube link parse and reparse on edit, the required fields, the no-future date, the title search and project filter, and that no card links out to YouTube |
| `PhotoDocumentationTest` | Individual image grid; Admin/HRD writes, single-file validation, optional projects, private originals/thumbnails, filters, pagination and file deletion |
| `PhotoGalleryMigrationTest` | Existing album images retain files, metadata and ids; rollback/reapply preserves new images and independent edits |
| `TbmTest` | Toolbox Meeting Reports: the role's TBM checkbox (or full access) gates every route, JSON save with computed manpower totals, required header/materi/group rows, edit, project and date filters, one-photo-per-request JPG/PNG uploads with a kategori, private reads, file-first deletion, and the checkbox kept apart from SOP grants |
| `TbmTemplateTest` | TBM templates per project: saved from the report form for the account's own project (never a client-named one), same name replaces, prefill via `?template=`, other projects' templates invisible and undeletable, no project means no templates |

Every named route but Laravel's two internal `storage.local` ones is exercised.

Single-image form and viewer behavior is checked with `node --test tests/js/photos.test.mjs`; the TBM form's totals, photo queue and save-once retry with `tests/js/tbm.test.mjs`.

Run `npm test` for all JavaScript tests, including Basecoat dropdown keyboard
navigation, native form values, validation, Alpine filter clearing, and mobile
navigation. These use jsdom and do not require a browser or database.

## Basecoat UI

[Basecoat UI](https://basecoatui.com/installation/) is installed through npm and
bundled by Vite with the Vega stylesheet. Only the Select and Dropdown Menu
JavaScript controllers are loaded, alongside the Basecoat runtime.

`resources/js/dropdowns.js` enhances every single-value `<select>` in the app
layout. Keep the real select's unique `id`, `name`, options, validation and change
handler: it remains the submitted control and the no-JavaScript fallback. The
enhancer connects Basecoat selections to that control and its Alpine `x-model`,
including the master-list finder's Bersihkan action.

The SOP/form upload pickers and photo project suggestions use Basecoat combobox
styles with Alpine managing their existing dependent selection and free-text
behavior. Mobile navigation becomes a Basecoat Dropdown Menu; its original
`details`/`summary` markup remains usable when JavaScript is unavailable.

Dropdown tokens are mapped to the archive's ink palette in `resources/css/app.css`.
Text, date, URL, password, file and checkbox controls use Basecoat's `input`
class; descriptions use `textarea`. Search fields share
`resources/views/partials/search-icon.blade.php` and reserve space with `ps-9`.
The activity log's select-all checkbox retains its native indeterminate state,
with a mixed-state dash styled alongside the other Basecoat controls.
Editor forms, upload panels, dashboard panels and gallery entries use Basecoat's
`card` component. Cards containing a picker use `overflow-visible` so dropdowns
remain usable. Gallery media remains full bleed; sheet tables retain their grid.

Icons come from `lucide-static` and are rendered by the shared Blade icon partial.
To change the semantic mapping, edit `scripts/sync-icons.mjs`, run
`npm run icons:sync`, then rebuild. The generated partial and Lucide license are
committed, so production needs no icon JavaScript or Node installation.

As with other UI changes, run `npm run build` and include `public/build/` when
committing changes to these components.

## Where uploaded files live

Scans are written to the Laravel `local` disk, rooted at `storage/app/private`,
under `records/{form}/`. Blank templates sit beside them under `templates/{form}/`
and SOP documents under `sop-documents/{sop}/`.
New photo originals and previews live under `photos/individual/` on the same private disk.
Older photo paths remain unchanged.
All signed-in accounts can view and download photos; Admin and HRD manage individual images.

None of it is web-accessible, and `php artisan storage:link` must never be run
against this directory — employee evaluations would become readable by anyone
holding the URL. Every read passes through an authenticated route
(`/records/{record}/view` and `/download`, `/templates/{template}/download`,
`/documents/{document}/download`), each of which checks the caller's role against
the owning SOP.

For photo documentation, JPEG/PNG/WebP originals are preserved at up to 10 MB
each, with exactly one image per upload. GD creates smaller private previews;
EXIF enables JPEG orientation correction. Without GD, previews use the original.
For the gallery transition, use maintenance mode (`php artisan down`), update
the code, run `php artisan migrate --force` and `php artisan optimize:clear`,
then `php artisan up`. The migration preserves every existing image. Pair code
and schema versions on rollback; new uploads survive the schema rollback.

Moving to cloud storage means installing `league/flysystem-aws-s3-v3`, filling in
the S3 credentials in `.env`, and setting `FILESYSTEM_DISK=s3`. No application
code changes.

## Deploying

The production host has no Node, so **the compiled assets are committed**.
`public/build/` is tracked in git — deliberately, and it is the one build output
in this repository. A deploy is a `git pull`; there is no build step on the
server and there cannot be one.

The cost of that is a rule with no automation behind it:

> **Run `npm run build` and commit `public/build/` in the same commit as any
> change to a Blade template, `resources/css/app.css`, or `resources/js/app.js`.**

Tailwind emits only the classes it finds in the source it scans. Ship a template
that uses a class no previous build produced and the browser gets new HTML with
old CSS — the markup is right, the rule behind it does not exist, and the change
silently does nothing. That is not a visible error anywhere: no console warning,
no failed request, no failing test. The page just renders wrong.

This happened once already, on 2026-09-01, and is what put this section here.
The merge added `lg:flex` and `lg:hidden` to the layout and the `act-*` colours
to the action controls. Neither existed in the deployed stylesheet, so:

- every action button lost its colour and rendered white, and
- the navigation stuck in its mobile layout at every width — the desktop `<nav>`
  is `hidden lg:flex`, and with no `.lg\:flex` rule the `hidden` simply won.

Both looked like two separate bugs in the new code. Both were one stale file.

### Deploy

```bash
# locally, before pushing
npm run build
git add public/build
git commit
git push

# on the server
git pull
php artisan optimize:clear     # compiled Blade views are cached too
```

Hard-refresh once after the first pull. Asset filenames are content-hashed so the
stylesheet busts its own cache, but the HTML page that references it may not.

### Checking a deploy landed

The filename in `public/build/manifest.json` is the build's fingerprint. If the
`<link>` on the deployed page names a different file than the manifest in the
commit you just pushed, the server is serving a stale build.

```bash
# what this commit expects
php -r 'echo json_decode(file_get_contents("public/build/manifest.json"), true)["resources/css/app.css"]["file"], PHP_EOL;'

# what production is actually serving
curl -s https://YOUR-HOST/ | grep -o 'assets/app-[^"]*\.css'
```

### Notes

- `public/hot` stays ignored. It is the dev server's marker file; committing it
  points production at `localhost:5173` and the site loses every stylesheet.
- `npm run dev` overwrites `public/build`. Check `git status` before committing
  after a session with the dev server running.
- Two branches that both rebuilt will conflict on `public/build` — the filenames
  are content hashes, so they differ. Resolve it by taking either side and
  running `npm run build` again; the output is generated, never merged by hand.
- If the host ever does get Node, the better shape is to ignore `public/build`
  again and build on the server. This arrangement exists for the constraint, not
  because committing build output is good practice.

## A note on MariaDB

Development here runs MariaDB 10.4 (bundled with XAMPP); production targets
MySQL. Nothing in the application depends on a MariaDB-specific feature. The one
piece of vendor SQL was the retention scope, removed 2026-08-19 (SPEC.md §11), so
no raw SQL remains and the test suite runs on SQLite in memory — see `phpunit.xml`.

`php artisan db:show` reports an error under MariaDB because it queries a
MySQL-only `performance_schema` table. The connection itself is fine.

## Layout

```
app/Models/            Sop, SopDocument, Form, FormTemplate, Record, ActivityLog, Role
app/Http/Controllers/  one per resource, plus Dashboard, Search and ActivityLog
app/Http/Controllers/Admin/  user accounts and the role grant matrix
app/Policies/          SOP access, one policy per resource
database/seeders/      RoleSeeder (roles and grants), UserSeeder (accounts),
                       PrototypeSeeder (the SOP and form catalogue)
resources/views/       Blade templates, Tailwind 4, Alpine for the upload panel
resources/js/app.js    the bulk upload component, the master-list finder,
                       and the drag-and-drop for single-file uploads
tests/Feature/         one suite per feature area — see Testing above
database/factories/    model factories used by the suites
```

## Deliberately not built

OCR and full-text search, per-form custom fields, approval workflow, and download
logging. Each was considered and rejected — the reasoning is in SPEC.md §9.

Role-based permissions were on that list until 2026-08-21, when they were built;
SPEC.md §11 records the reversal and the two decisions inside it worth knowing.

Retention tracking was specified and built, then withdrawn; SPEC.md §11 records
what was removed and how to reinstate it.
