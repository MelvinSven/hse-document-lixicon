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

One account per department, each reaching only its own SOPs. HRD reaches every
SOP and may add, edit and delete on the master list. Only `admin` manages
accounts, edits the grant matrix and reads the activity log. See SPEC.md §4 Roles
for the grants.

| Username | Role | Password |
|---|---|---|
| `admin` | Admin — every SOP, and manages the system | value of `ADMIN_PASSWORD` in `.env` |
| `hrd` | HRD — every SOP, full CRUD, administers nothing | value of `DEFAULT_ROLE_PASSWORD` |
| `management` | Management | " |
| `commercial` | Commercial | " |
| `finance` | Finance | " |
| `purchasing` | Purchasing | " |
| `hse` | HSE | " |
| `project` | Project | " |
| `facility` | Facility | " |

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
| `ActivityLogTest` | What is logged, what is deliberately not, ordering, pagination, the date filter, admin-only pruning one row at a time or in bulk |
| `DashboardTest` | Scoped totals and recent uploads, the five-row panels and their blank-template column, the admin-only activity panel, the help card's move |
| `VideoGalleryTest` | The gallery is open to every account, filing, editing and removing a video is Admin's alone, the YouTube link parse and reparse on edit, the required fields, the no-future date, the title search and project filter, and that no card links out to YouTube |

Every named route but Laravel's two internal `storage.local` ones is exercised.

## Where uploaded files live

Scans are written to the Laravel `local` disk, rooted at `storage/app/private`,
under `records/{form}/`. Blank templates sit beside them under `templates/{form}/`
and SOP documents under `sop-documents/{sop}/`.

None of it is web-accessible, and `php artisan storage:link` must never be run
against this directory — employee evaluations would become readable by anyone
holding the URL. Every read passes through an authenticated route
(`/records/{record}/view` and `/download`, `/templates/{template}/download`,
`/documents/{document}/download`), each of which checks the caller's role against
the owning SOP.

Moving to cloud storage means installing `league/flysystem-aws-s3-v3`, filling in
the S3 credentials in `.env`, and setting `FILESYSTEM_DISK=s3`. No application
code changes.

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
