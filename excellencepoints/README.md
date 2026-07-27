# Excellence Points (block_excellencepoints) — نقاط التميز

A Moodle block plugin that calculates and displays a student's **excellence
points** on their Dashboard, based on four criteria:

1. **Assignment submissions** — points the first time a student submits each assignment.
2. **Project submissions** — same, for assignments identified as projects (see below).
3. **Quiz completions** — points per finished quiz attempt (first attempt only by default).
4. **Attendance** — points per attendance record, mapped from the status acronym (requires the third-party `mod_attendance` plugin).

Target environment: **Moodle 4.5.x**, PHP 8.1+. Fully bilingual (English /
العربية) and RTL-aware via CSS logical properties. No external JS/CSS
dependencies.

## Architecture

```
Event fires (assign submitted / quiz attempt / attendance taken)
        │
        ▼
Observer (db/events.php → classes/observer.php)
        │  validates + classifies + dedupes via sourceid
        ▼
block_excellencepoints_log    (raw audit trail, 1 row per awarded action)
        │
        ▼
block_excellencepoints_totals (1 row per user, aggregated)
        │
        ▼
Block renders totals on the Dashboard — a single indexed lookup,
never recalculated from activity tables on page load.
        │
Nightly scheduled task (02:30) reconciles the log and totals against the
activity source tables to correct drift (missed events, course restores,
bulk imports, deleted submissions, edited attendance statuses).
```

Idempotency is guaranteed by a unique index on
`(criterion, sourceid, sourcetable)` in the log table: the same submission,
attempt or attendance record can never be counted twice, no matter how many
times its event fires.

## Installation

1. Copy this folder to `<moodle>/blocks/excellencepoints`.
2. Visit **Site administration → Notifications** to install.
3. Review the settings under **Site administration → Plugins → Blocks → Excellence Points**.
4. Students add the block to their Dashboard (or add it to the default
   Dashboard via **Site administration → Appearance → Default Dashboard page**).

The block can only be placed on the Dashboard (`my` page) and only once.

## Settings

| Setting | Default | Notes |
|---|---|---|
| Enable per criterion | on ×4 | Each criterion toggles independently. |
| Points per assignment submission | 10 | One award per student per assignment. |
| Points per project submission | 20 | One award per student per project. |
| Project ID number prefix | `PROJECT_` | See "Projects" below. |
| Quiz completion mode | First finished attempt | Or "any finished attempt" (can be farmed by repeat attempts — see below). |
| Points per quiz completion | 5 | Teacher previews never count. |
| Attendance status mapping | discovered acronyms, or `P=2 / L=1 / E=1 / A=0` | One `ACRONYM=points` per line, matched case-insensitively, site-wide. |

## ⚠️ Operational convention: Projects (read this, teachers!)

Moodle has **no native "project" activity type** — projects and assignments
are the same module. This plugin identifies a project by naming convention:

> When creating a project assignment, open **Common module settings** in the
> assignment's settings and set the **ID number** to start with the configured
> prefix, e.g. `PROJECT_ROBOTICS1`.

If the ID number is missing or doesn't match the prefix, the submission is
counted as a **regular assignment** instead. This is an operational
dependency: the convention must be part of your teachers' course-setup
checklist. (Alternatives — a dedicated course category or a custom field —
are possible but change the queries and settings UI.)

## Attendance

- `mod_attendance` is a third-party plugin. If it is **not installed** the
  attendance criterion silently disables itself: the settings page shows a
  notice, the block hides the row, observers and reconciliation skip it.
  Nothing throws.
- Mapping is by **status acronym**, site-wide (attendance statuses are
  per-course in Moodle, so acronyms are the only course-agnostic handle).
  The settings page lists the acronyms actually present in your database.
- If a teacher edits a student's status after the fact, the changed value is
  corrected by the nightly reconciliation run.

## Behaviour details

- **Resubmissions / reopened attempts** never earn extra points: awards for
  assignments, projects and quizzes (first-attempt mode) are one-per-student-
  per-activity.
- **Disabling a criterion** freezes it: no new awards, historical awards are
  neither extended nor purged, and the block hides that row (the displayed
  total only sums enabled criteria).
- **Changing a points value** applies to new awards only; historical awards
  keep the value they were granted with (the log is an audit trail).
- **Team/group submissions** with "students submit in groups" enabled create
  submission rows with `userid = 0`; these are not awarded to individual
  members. Flag this if you rely on group submissions.
- Users deleted from Moodle are cleaned up via the Privacy API; awards whose
  source rows disappear are revoked by the nightly reconciliation.

## GDPR

`classes/privacy/provider.php` implements the metadata, export and delete
interfaces for both tables (data lives in the user context).

## Running the tests

```bash
vendor/bin/phpunit --testsuite block_excellencepoints_testsuite
# or
vendor/bin/phpunit blocks/excellencepoints/tests
```

Attendance-related tests skip automatically when `mod_attendance` is absent.

## Rebuilding the AMD module

`amd/build/count_up.min.js` is committed so the plugin works without a build
step. If you edit `amd/src/count_up.js`, rebuild with Moodle's standard
tooling from the Moodle root: `npx grunt amd --root=blocks/excellencepoints`.

## Open items to confirm against the production database

1. **Attendance statuses**: confirm `mod_attendance` is installed and check
   the real `mdl_attendance_statuses` acronyms; then fill in the mapping
   setting (defaults are only a P/L/E/A assumption).
2. **Project convention**: confirm ID-number prefixing is workable for your
   teachers (see above).
3. **Quiz completion semantics**: default is *first finished attempt*; decide
   whether you instead want any attempt or a passing grade requirement (the
   latter is not yet implemented — it would need a grade check in the
   observer and reconciliation).

## License

GNU GPL v3 or later.
