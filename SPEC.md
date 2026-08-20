# Document Master List — Specification

**Client:** PT Lixicon Indonesia
**Purpose:** Store and retrieve completed ISO form records
**Status:** Draft for confirmation — derived from grilling session, 2026-08-19
**Supersedes:** ambiguities in `product-requirement.md`

---

## 1. What this system is

A **records archive**. It stores completed, filled-in, signed forms that have been
scanned to PDF. Each uploaded PDF is one record.

**What it is not:** a register of controlled documents. It does not store blank form
templates, SOP texts, or their revision history. Those stay in your existing process.

> In ISO terms this is a *Daftar Induk Rekaman* (records), not a *Daftar Induk Dokumen*
> (documents). `product-requirement.md` used the second name for the first thing.
> Resolved in favour of the described behaviour — uploading completed forms.

## 2. Structure

    SOP  ──has many──▶  Form  ──has many──▶  Record (one PDF)

Example: `SOP: Training` → `Attendance Form` → 40 scanned attendance sheets.

## 3. Data model

### SOP
| Field | Notes |
|---|---|
| `sop_code` | Free text. Format in use: `SOP-ENG-01/Rev.0`. Not validated. |
| `sop_name` | e.g. "Control of Design & Development" |

### Form
| Field | Notes |
|---|---|
| `form_code` | Free text, user-entered |
| `form_name` | e.g. "Competency Matrix" |
| `sop_id` | Parent SOP |
| `current_revision` | **ASSUMPTION** — supplies the default for a record's revision |

### Record
| Field | Notes |
|---|---|
| `form_id` | Parent form |
| `file` | The scanned PDF |
| `title` | Required, user-entered |
| `record_date` | Required. When the form was **filled**, not uploaded. Distinct from `created_at`. |
| `template_revision` | Which form revision it was completed on. Defaults to the form's current. |
| `uploaded_by` | Reserved for future individual accounts |
| `created_at` | Upload timestamp, distinct from `record_date` |

### Activity log
Records `upload` and `edit` events. A `user_id` column is reserved throughout so
individual accounts can be introduced later without a data migration.

## 4. Decisions

| # | Decision | Chosen |
|---|---|---|
| Q9 | Scope | Records — completed forms, not blank templates |
| Q10 | Auth | One shared HR password |
| Q11 | Environment | Local for development, cloud for production, switched by config |
| Q12 | Stack | Laravel + MySQL |
| Q13 | Codes | Manually entered, unvalidated |
| Q14 | Seeding | 5 SOPs as seed data; manual entry also available |
| Q16 | Revision tracking | Revision string stored per record |
| Q17 | Deletion | Hard delete |
| Q18 | Retention | ~~Per-form field, 5-year default, flagged at expiry~~ **Reversed 2026-08-19 — removed entirely, see §11** |
| Q20 | Search | Metadata only. No OCR. |
| Q22 | Upload fields | Title + record date |
| Q23 | File storage | Laravel local disk driver → S3-compatible bucket later |
| Q24 | Delete logging | None retained |
| Q25 | Landing screen | SOP list, drill down, search in header |

### Roles
HR only. Full permissions: create, read, update, delete.

### Language
English interface, labels, and codes. Indonesian appears inside the scanned PDFs, and record
titles may be entered in Indonesian. No translation or special handling required.

### Search
Over metadata: record title, record date, SOP name/code, form name/code.
Scans carry no text layer, so PDF contents are not searchable. OCR was considered and
rejected — handwritten Indonesian entries return unreliable results for real cost.
It remains addable later over the existing archive.

## 5. Scale

| Metric | Estimate |
|---|---|
| Uploads | 200–500 / month |
| Average file | ~1.5 MB scan |
| 5-year total | 10–50 GB, roughly 30,000 files |
| SOPs | 5 at prototype, 25+ in production |
| Concurrent users | Low single digits |

This is a small archive. "Fast and scalable" is satisfied by ordinary indexing and
pagination; it requires no unusual architecture.

## 6. Storage path

    Prototype     local disk driver, files under storage/
    Production    S3-compatible bucket (AWS, Cloudflare R2, or Indonesian provider)

Migration is one line in `config/filesystems.php`. No application code changes.
MySQL BLOB storage was considered and rejected: it offers no prototyping advantage,
inflates every database backup, and would require two migrations instead of one.

## 7. Assumptions — correct these

These were not settled in session. Each is a default, not a requirement.

1. **ISO 9001** is the governing standard. Never confirmed. Now that retention is gone
   (§11) nothing in the build depends on it, but it would decide whether retention
   needs reinstating.
2. **No audit date** is driving the schedule.
3. **Data residency unknown.** Asked, unanswered. If Lixicon requires data to remain in
   Indonesia, the production storage provider list narrows — decide before go-live, not after.
4. **Deployment:** VPS running Laravel. Not Laravel Cloud, not shared hosting.
5. **Backups:** nightly, database plus file directory, 30-day retention.
6. **Upload UX:** bulk drag-and-drop, with title and record date entered per file.
7. **File limits:** PDF only, 20 MB maximum per file.
8. **Duplicates:** permitted. A warning shows if an identical filename already exists
   under the same form.
9. **Access:** office desktops primarily; responsive enough for a tablet or laptop
   during an audit.
10. **Form `current_revision`** exists as a field, to supply the per-record default.
    Populated from the `.Rev.N` suffix on each form code at import.
11. ~~**The 5 prototype SOPs are not yet named.**~~ **Resolved 2026-08-19.** The real
    catalogue — 24 SOPs and 69 forms — was supplied as `inject-data.md` and loaded with
    `php artisan catalogue:import`. Internal Audit (`SOP-IA-01/Rev.0`) was entered by hand
    beforehand and is not in that file, giving 25 SOPs and 72 forms in total.
12. **`F-HSE-01.02.Rev.0` is filed under `SOP-HSE-01`.** The source listed it under both
    `SOP-ABMS-03` and `SOP-HSE-01`; form codes are globally unique, so it went to the SOP
    its own code names. A form belongs to exactly one SOP and the editor cannot move it.

## 8. Known exposure

**Hard delete with no retained log.** Chosen deliberately (Q17, Q24). A record inside its
retention period can be permanently destroyed, leaving no trace of what was removed, when,
or by whom. An auditor asking "has anything been deleted from this archive?" cannot be
answered from the system.

Documented here so the decision is visible, not to reopen it. Reversible later —
soft delete or a delete-log row can be added without touching stored records.

## 9. Deliberately excluded

| Excluded | Rationale |
|---|---|
| Blank template storage & versioning | Out of scope per Q9; would roughly double the build |
| OCR / full-text search | Poor accuracy on handwritten Indonesian; real ongoing cost |
| Per-form custom fields | Fixed field set until real usage shows what is needed |
| Role-based permissions | HR-only for now; user column reserved throughout |
| Approval workflow | This archives finished records; approval happens on paper |
| Download logging | Noise without a stated confidentiality requirement |
| Retention tracking of any kind | Specified under Q18, built, then withdrawn — see §11 |

## 10. Build order

1. Schema, migrations, seed data for 5 SOPs
2. Shared-password authentication
3. SOP and Form CRUD
4. Record upload (local disk driver) with title and record date
5. SOP → Form → Record navigation, per Q25
6. Metadata search
7. Activity log

## 11. Reversals

Decisions that were made during the grilling session and later withdrawn. Recorded
so the reasoning behind the current shape stays legible.

### Q18 — Retention (removed 2026-08-19)

Originally specified as a per-form `retention_years` field with a 5-year default,
a review page listing records past their retention period, and no automatic
deletion. Built as specified, then removed at the user's request.

Removed: the `forms.retention_years` column (migration
`2026_08_19_100000_drop_retention_years_from_forms_table`), the retention field on
the form editor, the Retention columns on the SOP and record tables, the
`/retention` page and its controller and view, the navigation entry, and the
`retentionExpiresAt`, `isDueForReview`, and `scopeDueForReview` methods on
`Record`.

The migration's `down()` restores the column, so reinstating this means a schema
rollback plus reverting the view and model changes — not a toggle. Note that
retention periods per record type are something ISO auditors do ask about; the
governing standard is still unconfirmed (§7.1), so this may need revisiting.
