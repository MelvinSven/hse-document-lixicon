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
| `form_code` | Free text, user-entered. Unique per SOP **per revision** — see below. |
| `form_name` | e.g. "Competency Matrix" |
| `sop_id` | Parent SOP |
| `current_revision` | **ASSUMPTION** — supplies the default for a record's revision |

One SOP may hold the same form code at two revisions (added 2026-08-21, extending
Q16). A reissued blank is a separate controlled document: the older one stays in
the master list while it is still in force, keeps its own uploaded template, and
keeps the records that were completed on it. Uniqueness is therefore on
`(sop_id, form_code, current_revision)`, mirroring the SOP rule one level up.

### Record
| Field | Notes |
|---|---|
| `form_id` | Parent form |
| `file` | The scanned PDF |
| `title` | Required, user-entered |
| `record_date` | Required. When the form was **filled**, not uploaded. Distinct from `created_at`. |
| `template_revision` | Which form revision it was completed on. Defaults to the form's current. |
| `uploaded_by` | The account that filed the scan. Individual since 2026-08-21 (§4 Roles). |
| `created_at` | Upload timestamp, distinct from `record_date` |

### Activity log
Records `upload` and `edit` events. The `user_id` column was reserved throughout
for individual accounts, and carries them since 2026-08-21 — which is why adding
roles needed no data migration. Readable by the Admin only (§4 Roles).

## 4. Decisions

| # | Decision | Chosen |
|---|---|---|
| Q9 | Scope | Records — completed forms, not blank templates |
| Q10 | Auth | ~~One shared HR password~~ **Reversed 2026-08-21 — one account per department, see §11** |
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
| Q25 | Landing screen | SOP list, drill down, search in header, **plus a form and template finder (added 2026-08-21)** |

### Roles

One account per department, each reaching only the SOPs its department owns, plus
an Admin reaching everything. Introduced 2026-08-21, reversing Q10 and §9 — see §11.

Two capabilities, split on 2026-08-24 at the user's request:

- **Full access** (`roles.has_full_access`) — reaches and writes every SOP, form,
  record and blank template, without consulting the grant table.
- **Administration** (`roles.is_admin`) — the above, plus managing accounts,
  editing the grant matrix, and reading the activity log.

HRD holds full access only. `admin` holds both and is the sole account that
administers the system. The `hr` login was folded into HRD on 2026-08-24 (same
department, same people), and the administration half moved to a dedicated
`admin` account when the split was drawn.

The `Gate::before` bypass answers every ability *except* `administer`, which is
what keeps a full-access role out of the account manager and the activity log.

A **role** holds the grants; a user belongs to one role. Grants are keyed on the
bare `sop_code`, not on an SOP row, so every revision of a document travels with
its family: reissuing `SOP-HRD-01` at Rev.2 does not need the grant re-cut.

| Role | Granted SOP codes |
|---|---|
| Admin | all, by bypass rather than by grant |
| Management | `IMM-01`, `SOP-MR-01`, `SOP-MOC-01` |
| Commercial | `SOP-COMC-01` |
| Finance | `SOP-ABMS-01`…`SOP-ABMS-04` |
| Purchasing | `SOP-PRC-01` |
| HRD | all, by bypass — the grants below are the fallback if full access is ever cleared: `SOP-HRD-01`…`SOP-HRD-03` |
| HSE | `SOP-HSE-01`…`SOP-HSE-04`, `SOP-COMM-01`, `SOP-ABMS-01`…`SOP-ABMS-03` |
| Project | `SOP-PRO-01`, `SOP-ENG-01` |
| Facility | `SOP-MTN-01`, `SOP-STR-01` |

`SOP-DOC-01`, `SOP-MRO-01` and `SOP-NCR-01` were named by no department and stay
admin-only until the Admin grants them.

**Only a full-access role adds, edits or deletes an SOP** (restricted 2026-08-21
to Admin, widened to full access 2026-08-24; see §11).
The master list is the controlled document register; a department reads the SOPs
it was granted and cannot change what is on the register.

**Within a granted SOP a role otherwise has full permissions** — create, read,
update, delete — over its forms, their blank templates, and the records filed
beneath them. Outside it, nothing: the master list is filtered, and a direct URL
to another department's SOP, form, record, blank, or streamed PDF returns 403.
Search is scoped the same way. The activity log is administration-only, its
subjects being polymorphic and not cheaply filterable — full access alone does
not open it.

Only an administering role manages accounts and edits the grant matrix, and a
full-access role's grants cannot be narrowed there — the editor refuses them, as
there is nothing to narrow. The seeded lists above
are a starting point, not a fixture — re-running the seeder never overwrites grants
the Admin has since curated.

Because only an Admin writes SOPs, the code namespace needs no further guarding.
It did while roles could create them — §11 records the rule and why it has to
return if that ever re-opens.

### Language
English interface, labels, and codes. Indonesian appears inside the scanned PDFs, and record
titles may be entered in Indonesian. No translation or special handling required.

### Reissuing a blank template
Every upload of a blank is kept, and each new one is stamped with the revision
after the newest already on file — Rev.0, then Rev.1, then Rev.2 (added
2026-08-24). The first upload takes the form's own `current_revision` as its
starting point.

Only the trailing number moves, and whatever prefix and zero padding it came with
is preserved: `Rev.9` becomes `Rev.10`, `2024-03` becomes `2024-04`. A revision
with no number in it, such as `Rev.A`, is copied forward untouched rather than
guessed at — an upload never fails over a revision format.

The form's own `current_revision` deliberately does **not** move with it. Form
codes are unique per `(sop_id, form_code, current_revision)`, so advancing the
form could collide with the sister row an SOP holds on purpose when two revisions
are in force at once. Reissuing a blank versions the blank; moving the register
entry stays a manual edit on the form.

### Finding a blank template
The master list carries a finder above the SOP table: typing a form code, a form
name, an SOP name or a template's filename narrows a list of every form the role
can reach, each with its blank offered for download. It exists so a blank can be
reached without drilling SOP → form first, which was the only route before
2026-08-21.

Filtering runs in the browser over rows already on the page — 25 SOPs and ~72
forms make the whole set cheaper to send than the round trip it saves. The rows
are scoped server side by the same `visibleTo()` result that draws the SOP table,
because an unmatched row is still a row in the page source.

### Search
Over metadata: record title, record date, SOP name/code, form name/code.
This is the header search, and it returns **records** only — the finder above is a
separate thing and does not change it.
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

**Widened 2026-08-21.** This was accepted when one trusted HR account existed.
Seven department accounts now hold the same delete right inside their own SOPs,
and HRD and `admin` hold it across the whole archive, so nine accounts in total
can destroy a record without leaving a trace. The user was
shown this and chose full CRUD per role regardless (§11). The mitigation, if one is
ever wanted, is unchanged: a delete-log row costs one migration.

## 9. Deliberately excluded

| Excluded | Rationale |
|---|---|
| Blank template storage & versioning | Out of scope per Q9; would roughly double the build |
| OCR / full-text search | Poor accuracy on handwritten Indonesian; real ongoing cost |
| Per-form custom fields | Fixed field set until real usage shows what is needed |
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

### Q10 / §9 — Roles (reversed 2026-08-21)

Auth was specified as one shared HR password (Q10), and role-based permissions
were listed under §9 as deliberately excluded — "HR-only for now; user column
reserved throughout". `PRs/user-roles.md` asked for both back: one account per
department, each scoped to its own SOPs, and an Admin able to redefine the
scoping. The reserved `uploaded_by` and `activity_logs.user_id` columns meant no
data migration was needed, which is the reason they were reserved.

Replaced with: a `roles` table, a `role_sop_access` table of (role, SOP code)
grants, and `users.role_id`. Enforcement is a `Gate::before` admin bypass plus
four policies (`Sop`, `Form`, `Record`, `FormTemplate`), with `visibleTo` scopes
narrowing the listings. See §4 Roles.

Two decisions inside this worth keeping legible:

- **Grants key on `sop_code`, not `sop_id`.** `sops` is unique on
  `(sop_code, current_revision)`, so reissuing an SOP creates a new row; a
  foreign key would have dropped the grant on the day of a revision. The cost is
  no referential integrity, so `SopController` cascades the code by hand on
  rename and clears it when the last revision is deleted.
- **Full CRUD per role, not upload-only.** Recommended against during planning
  because it multiplies §8's exposure; chosen by the user anyway. Recorded there.

### SOP writing narrowed to Admin (2026-08-21)

`PRs/user-roles.md` line 15 asked that each role be able to "add SOPs and forms to
the Master List", and full CRUD per role was chosen during planning. SOPs were
then pulled back out of that at the user's request: only an Admin adds, edits or
deletes an SOP. Forms, blank templates and records are unchanged — a department
still has full CRUD over those inside a granted SOP.

Removed with it, both now unreachable and both **required back if SOP writing is
ever re-opened to roles**:

- **Auto-grant on create.** A role that filed an SOP was granted its code, or it
  would have created a document it could not then see.
- **The code-namespace guard.** Grants cover a whole code family, and `sops` is
  unique on `(sop_code, current_revision)` — so a role could file
  "SOP-HSE-01 / Rev.9", collect the auto-grant on `SOP-HSE-01`, and reach every
  real HSE revision, form and record. Renaming its own SOP onto a foreign code
  reached the same place through the grant cascade. The rule refused any code
  already carried by an SOP outside the caller's grants.

`SopPolicy` carries the same warning at the point where it would be undone.

The grant cascade on rename and the grant cleanup on delete both stay: an Admin
still renames and deletes SOPs, and grants are code-keyed strings with no foreign
key to follow.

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
