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

The prototype uses one shared account for the whole HR team, per SPEC.md Q10.

| Email | Password |
|---|---|
| `hr@lixicon.co.id` | value of `HR_PASSWORD` in `.env` (`lixicon2026` by default) |

**Change `HR_PASSWORD` before this system holds real employee records**, then run
`php artisan db:seed --class=UserSeeder` to apply it — editing `.env` alone does
not change an account that already exists. Use the `--class` form: it rotates the
password without touching the document catalogue. Every
upload is attributed to this single account; `uploaded_by` and
`activity_logs.user_id` are real foreign keys, so individual accounts can be
introduced later without a data migration.

## Where uploaded files live

Scans are written to the Laravel `local` disk, rooted at `storage/app/private`.
They are **not** web-accessible, and `php artisan storage:link` must never be run
against this directory — employee evaluations would become readable by anyone
holding the URL. Every read passes through an authenticated route
(`/records/{record}/view` and `/download`).

Moving to cloud storage means installing `league/flysystem-aws-s3-v3`, filling in
the S3 credentials in `.env`, and setting `FILESYSTEM_DISK=s3`. No application
code changes.

## A note on MariaDB

Development here runs MariaDB 10.4 (bundled with XAMPP); production targets
MySQL. Nothing in the application depends on a MariaDB-specific feature. The one
piece of vendor SQL is the retention scope in `app/Models/Record.php`, which uses
`DATE_ADD(..., INTERVAL ... YEAR)` — valid on both MySQL and MariaDB, but not on
SQLite, so tests must run against a MySQL-family database.

`php artisan db:show` reports an error under MariaDB because it queries a
MySQL-only `performance_schema` table. The connection itself is fine.

## Layout

```
app/Models/            Sop, Form, Record, ActivityLog
app/Http/Controllers/  one per resource, plus Search, Retention, ActivityLog
database/seeders/      PrototypeSeeder — the SOP and form catalogue
resources/views/       Blade templates, Tailwind 4, Alpine for the upload panel
resources/js/app.js    the bulk upload component
```

## Deliberately not built

Blank template versioning, OCR and full-text search, per-form custom fields,
role-based permissions, approval workflow, and download logging. Each was
considered and rejected — the reasoning is in SPEC.md §9.

Retention tracking was specified and built, then withdrawn; SPEC.md §11 records
what was removed and how to reinstate it.
