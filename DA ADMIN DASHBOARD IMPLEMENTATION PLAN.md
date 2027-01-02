# DA Admin Dashboard Implementation Plan

| | |
|---|---|
| Project | PalAI: Laravel 12, Blade, Tailwind CSS 4, Vite 7, MySQL 8 |
| Audience | The coding agent executing the work (Codex or Claude Code) |
| Written | 2026-12-30, against commit `af61f89` plus three uncommitted files. Revised the same day after a check against the code |
| Baseline | `php artisan test`: 22 passed, 438 assertions, on SQLite |
| Schema changes | None. Do not add migrations. |
| New packages | None |
| Start here | Read sections 1 to 3, then find the first unfinished phase in section 2.2 |

## 1. Goal

Turn the basic `/admin` area into a professional, working dashboard for Department of Agriculture (DA) administrators. It must deliver the six DA Administrator features on the product chart, using the existing admin modules.

| # | Chart feature | Today | After this plan |
|---|---|---|---|
| 1 | Farmer Management | Paginated list of edit forms | Search, filters, farmer profile, edit, membership actions |
| 2 | Association Management | Create association and officer | Search, profile, edit, member and officer lists |
| 3 | Assistance Management | Basic programs, applications and loss reviews | Program pages, review queues, case pages, peso input |
| 4 | Information Materials | One long page of forms | Filtered library, create/edit pages, PDF download |
| 5 | Agricultural Monitoring | **Does not exist** | Read-only monitoring page with filters, totals and trends |
| 6 | Report Generation | One unfiltered table | Four report types, filters, CSV and print view |

The dashboard home summarizes all six and links to the records behind each number.

### Feature trace

Every URL starts with `/admin`.

| # | Feature | Phase | Main pages | Test file |
|---|---|---|---|---|
| 1 | Farmer Management | 4 | `farmers`, `farmers/{farmer}` | `AdminPeopleTest` |
| 2 | Association Management | 4 | `associations`, `associations/create`, `associations/{association}`, `associations/{association}/edit` | `AdminPeopleTest` |
| 3 | Assistance Management | 5 | `assistance`, `applications`, `income-loss`, and their create, edit and case pages | `AdminAssistanceTest` |
| 4 | Information Materials | 6 | `materials`, `materials/create`, `materials/{material}/edit` | `AdminMaterialsTest` |
| 5 | Agricultural Monitoring | 7 | `monitoring` | `AdminMonitoringTest` |
| 6 | Report Generation | 8 | `reports`, `reports/export` | `AdminReportTest` |
| - | Overview of all six | 3 | `/admin` | `AdminDashboardTest` |
| - | Audit, shell and payments | 1, 2 | `audit`, `subscriptions` | `AdminAuditTest`, `AdminShellTest` |

### Out of scope

- Digital Farm Twin, maps, forecasts and scenario analysis. They are a separate product on the chart.
- Tracking the release of money or goods. `PALAI_DDD_Plan.md` excludes it.
- Admin registration of farmers. Only farmers self-register.
- Account deactivation. `users` has no status column.
- Farm verification by admins. `FarmPolicy::review` gives that to association officers.
- New roles, consent records or data-sharing workflows.

## 2. Rules for the executor

### 2.1 Rules

1. Work through the phases in order. Finish each phase's tests before starting the next.
2. **Preserve the uncommitted changes** in `app/Models/Farm.php`, `resources/views/farmer/farms/index.blade.php` and `tests/Feature/FarmingTest.php`. No phase needs to edit these files.
3. Do not commit, push, install packages or add migrations unless the user asks.
4. Never run `migrate:fresh`, `migrate:refresh`, `db:wipe` or `palai_db.sql`. That SQL file starts with `DROP DATABASE`.
5. Keep existing route names, URLs and POST field names. Existing tests use them.
6. Do not change the output of `ReportService::totals()`, `x-report` or `x-dashboard`. Farmer and association pages share them.
7. Enforce permissions on the server. Hiding a button is not authorization.
8. Use real query results. Never hard-code sample numbers or show controls that do nothing.
9. Every new translation key must exist in `lang/en`, `lang/fil` and `lang/ceb`. `tests/Architecture/DomainTest.php` checks this.
10. Keep `app/Domain` free of Laravel imports. The same test file checks this.
11. Report failures with their output. Do not weaken a test to make it pass.
12. Never undo work with `git reset --hard`, `git checkout .`, `git restore .`, `git clean` or `git stash`. They can destroy the user's uncommitted changes.
13. Never call `route()` for a page that a later phase creates. It throws an error. Section 2.3 says when to add each link.

### 2.2 Phase order and progress

Update the Status column after each phase: `Not started`, `In progress` or `Done`, with the date. A new session continues from the first phase that is not `Done`, after running the test suite.

| Phase | Section | Depends on | Main output | Test file | Status |
|---|---|---|---|---|---|
| 0 | 4 | None | App runs on a migrated MySQL database | Existing suite | Done 2026-12-30 |
| 1 | 5 | 0 | Audit coverage, stale-edit check, safety fixes | `AdminAuditTest` | Done 2026-12-30 |
| 2 | 6 | 1 | Shell, components, payments page | `AdminShellTest` | Done 2026-12-30 |
| 3 | 7 | 2 | Dashboard home and shared aggregates | `AdminDashboardTest` | Done 2026-12-30 |
| 4 | 8 | 2 | Farmers and associations | `AdminPeopleTest` | Done 2026-12-30 |
| 5 | 9 | 3, 4 | Programs, applications, loss reports | `AdminAssistanceTest` | Done 2026-12-30 |
| 6 | 10 | 3 | Information materials | `AdminMaterialsTest` | Done 2026-12-30 |
| 7 | 11 | 3, 4 | Monitoring page | `AdminMonitoringTest` | Done 2026-12-30 |
| 8 | 12 | 7 | Reports, CSV, print | `AdminReportTest` | Done 2026-12-30 |
| 9 | 13 | All | Demo data, full checks, README | All | Done 2026-12-30 |

**After every phase,** run `php artisan test`, `npm run build`, `vendor/bin/pint --test` and `git diff --check`. Then compare `git diff` for the three protected files with the copy saved in Phase 0.

### 2.3 Links between phases

Some pages link to pages that are built later. Add each link in the phase that creates its target:

| Link | On page | Add in phase |
|---|---|---|
| Farmer profile | Applications, loss reports | 5 |
| Case pages | Dashboard recent decisions, farmer profile | 5 |
| New program | Dashboard shortcuts | 5 |
| New material | Dashboard shortcuts | 6 |
| Farmer profile | Monitoring farm list | 7 |

Until then, show plain text or link to the existing list page. Dashboard numbers may use their final filter URLs from Phase 3, because the list pages already exist and ignore unknown query values. The filters start working in Phases 4 to 8.

### 2.4 Risks and rollback

| Risk | Prevention | If it happens |
|---|---|---|
| A command reaches the wrong database | Run `php artisan db:show` before migrating or seeding and check the name | Stop and tell the user. Do not try to repair the data |
| Farmer or association pages change | Do not edit `base.blade.php`, `app.css`, `x-report` or `x-dashboard` | Reverse only your own edit to the shared file |
| A shared model change affects other roles | Run `PlatformTest`, `FarmingTest` and `AssistanceTest` after editing `app/Models` | Reverse only your own edit and rerun them |
| A query passes on SQLite but fails on MySQL | Run the new test file on `palai_testing` in Phases 3, 7 and 8, not only in Phase 9 | Fix the query. Do not skip the test |
| The `.env` change breaks sign-in | Keep `.env.backup` | Restore the previous `DB_DATABASE` and `APP_TIMEZONE` lines, then run `php artisan config:clear` |

To undo part of a phase, edit the affected lines by hand. Before changing a file that already has uncommitted work, save a copy outside the repository.

## 3. Where the code goes

Extend these modules. Do not create a parallel `DA` folder, role or route prefix.

```text
app/Http/Controllers/Admin/
  DashboardController.php            edit
  FarmerController.php               edit: index, show, update
  AssociationController.php          edit: index, create, store, show, edit, update
  AssistanceProgramController.php    edit: index, create, edit, save
  ApplicationReviewController.php    edit: index, show
  IncomeLossReviewController.php     edit: index, show
  InfoMaterialController.php         edit: index, create, edit, save, download
  ReportController.php               edit: filters and report types
  AuditLogController.php             edit: view data only
  MonitoringController.php           NEW: minimal page in Phase 2, full page in Phase 7
  SubscriptionController.php         NEW: index only, Phase 2
app/Http/Requests/Admin/
  FilterFarmersRequest.php           NEW
  FilterAssociationsRequest.php      NEW
  FilterReviewsRequest.php           NEW
  FilterMaterialsRequest.php         NEW
  MonitoringFilterRequest.php        NEW
  ReportFilterRequest.php            NEW
  UpdateAssociationRequest.php       NEW
  ReviewLossRequest.php              edit: peso input
  SaveMaterialRequest.php            edit: remove_attachment
app/Services/
  AdminOverviewService.php           NEW: dashboard numbers
  AgriculturalMonitoringService.php  NEW: shared aggregates, started in Phase 3
  AdminReportService.php             NEW: report rows and CSV
  AuditLogService.php                edit: new action types
  EditVersion.php                    NEW: stale-edit check
routes/
  admin.php                          edit
  modules/admin-assistance.php       edit
  modules/admin-monitoring.php       NEW: loaded by the glob in admin.php
resources/
  css/admin.css                      NEW
  js/admin.js                        NEW
  views/layouts/admin.blade.php      rewrite
  views/components/admin/*.blade.php NEW
  views/admin/**                     edit and add
lang/{en,fil,ceb}/admin.php          NEW: started in Phase 1
database/seeders/AdminDemoSeeder.php NEW: local and testing only
tests/Feature/Admin*Test.php         NEW
vite.config.js                       edit: two new inputs
```

Two shared files need small edits: `Farmer/AssistanceController::evidence` (missing file, caching and audit of admin access) and `AssociationMember::transition` (readable error). Update `README.md` in the last phase.

## 4. Phase 0: Make the local app run

**Do this first. The configured database cannot run the current code.**

`.env` uses `DB_DATABASE=palai_db`. That database was built from `palai_db.sql`, has no migrations table, and uses different columns:

| Table | Application expects | `palai_db` has |
|---|---|---|
| `audit_logs` | `actor_id`, `subject_type`, `context` | `user_id`, `auditable_type`, `old_values` |
| `farms` | `area_ha`, `latitude`, `boundary` | `declared_area_ha`, `barangay_id` |
| `harvests` | `quantity_kg`, `harvested_on` | `yield_kg`, `harvest_date` |
| `income_loss_reports` | `claimed_centavos`, `evidence_path` | `estimated_loss_amount` |

Tests hide this problem because they use in-memory SQLite. When checked, `palai_db` held one user, three roles and no farm, association or assistance records.

Steps:

1. Save the output of `git status --short` and `git diff` to a file outside the repository. Run `php artisan test`.
2. Create a separate empty database named `palai`. If that name already exists and is not empty, stop and ask the user.
3. Create a second empty database named `palai_testing` for test runs on MySQL. Tests erase it, so stop and ask if it already exists and is not empty. Leave `palai_db` untouched. Do not try to migrate it.
4. Copy `.env` to `.env.backup` (already ignored by Git). In `.env`, change only `DB_DATABASE=palai` and add `APP_TIMEZONE=Asia/Manila`. Never print or replace `APP_KEY` or passwords.
5. Run:

```sh
php artisan config:clear
php artisan migrate --seed
php artisan migrate:status
npm ci
npm run build
```

6. Ask the user to run `php artisan palai:admin <their email>`, which prompts for a password. For a demo account, use the seeder in Phase 9.

The timezone matters: the fallback is UTC, so without it "today" and program opening dates are wrong for eight hours each day in the Philippines.

### Phase checklist

**Depends on:** nothing.

- [x] Starting state saved; existing tests pass
- [x] Empty `palai` and `palai_testing` databases created; `palai_db` untouched
- [x] `.env` backed up and updated
- [x] Migrations, seed and build finished
- [x] Administrator created by the user

**Done when:** all migrations show as run, and an administrator can sign in and open `/admin`.

```sh
php artisan migrate:status
php artisan test
```

## 5. Phase 1: Data safety fixes

### 5.1 Audit coverage

`AuditLogService::record()` labels any unknown action as `Report`. Add these actions to its `match`:

| Action | Subject type | Recorded when |
|---|---|---|
| `FarmerUpdated` | `User` | Admin edits a farmer |
| `AssociationCreated`, `AssociationUpdated` | `Association` | Association is saved |
| `ProgramCreated`, `ProgramUpdated` | `AssistanceProgram` | Program is saved |
| `MaterialCreated`, `MaterialUpdated`, `MaterialStatusChanged` | `InfoMaterial` | Material is saved or changes status |
| `EvidenceDownloaded` | `IncomeLossReport` | An admin downloads evidence |

Rules:

- Record inside the same database transaction as the change.
- Store changed field **names**, for example `['fields' => ['name', 'phone']]`. Never store names, phone numbers, emails, statements or passwords.
- Skip the entry when nothing changed.
- In `evidence()`, record only when the signed-in user is an admin. Authorize and check that the file exists first.
- When the evidence file is missing, return 404 and write no entry. Today this causes a server error.
- Send evidence with `Cache-Control: no-store, private`, so shared computers do not keep a copy.
- `AssociationUpdated` gets its type here. Phase 4 starts recording it, when the edit page exists.

### 5.2 Other fixes

| Problem | Fix |
|---|---|
| Unnamed throttles share one counter per user, so saving materials uses up the export allowance | `throttle:15,1,admin-materials` and `throttle:5,1,admin-export` |
| Farmer, association and payment lists have no order, so rows can repeat across pages | Add a unique final sort, such as `->orderBy('name')->orderBy('id')` |
| `members_count` includes officers and inactive members | Count only `status = active` and `position = member` |
| `firstOrCreate` silently ignores a duplicate association | Validate uniqueness of name + municipality + province and show an error |
| Activating a farmer who is active elsewhere shows a raw 422 page | In `AssociationMember::transition`, throw a `ValidationException` on `status` with a translated message for that case only |
| Admin saves show no confirmation | Return `->with('success', __('admin.saved'))` or a more specific message |
| Validation errors clear typed text | Use `old('field', $item?->field)` in every admin form |

Handle duplicates that slip past validation in a race: catch `UniqueConstraintViolationException` and return the same field error.

Create `lang/{en,fil,ceb}/admin.php` in this phase, because the messages above need it.

### 5.3 Stop admins from overwriting each other

Today, when two admins edit the same record, the last save silently wins. Add `App\Services\EditVersion` with two static methods:

| Method | Behavior |
|---|---|
| `of(Model $item, array $fields): string` | SHA-256 of the stored values of those fields, in a fixed order |
| `check(Model $item, array $fields, mixed $sent): void` | Does nothing when `$sent` is `null`. Otherwise throws a `ValidationException` on `version` if it is not a string or does not match |

| Record | Fields |
|---|---|
| Farmer | `name`, `phone` |
| Association (Phase 4) | `name`, `municipality`, `province`, `contact` |
| Program | `name`, `description`, `eligibility`, `opens_on`, `closes_on` |
| Material | `title`, `category`, `body`, `locale`, `file_path` |

- Hash the values with `getRawOriginal()`, before `fill()`. Do not use `updated_at`: it has one-second precision and can miss quick edits.
- Inside the transaction, load the record with `lockForUpdate()`, call `check()`, then save.
- Read the value with `$request->input('version')`. Do not add it to `UpdateProfileRequest`, which farmers also use, or pass it to `fill()`.
- The field is optional so that existing POST tests keep working. Every admin edit form must send it.
- After a stale-edit error, keep the typed text, show the currently saved values beside it, and put the **current** version in the form. The admin can then save on purpose. After any other error, keep the version that was sent:

```blade
<input type="hidden" name="version"
       value="{{ $errors->has('version') ? $version : old('version', $version) }}">
```

Reviews do not need this check. The models already lock the case and reject a second decision.

**Tests, `tests/Feature/AdminAuditTest.php`:** each action writes one entry with the correct subject type and no personal values; unchanged saves write none; 15 material saves do not block an export; counts exclude officers and inactive members; a duplicate association shows an error; a second active membership shows a message and leaves the data unchanged; a stale version is rejected, keeps the typed text and writes no audit entry; a request without a version still saves; missing evidence returns 404 with no audit entry; evidence is sent with `no-store`.

### Phase checklist

**Depends on:** Phase 0.

- [x] Audit actions and subject types added
- [x] `evidence()` fixed
- [x] Section 5.2 fixes applied
- [x] `EditVersion` used for farmers, programs and materials
- [x] `admin.php` language files created in three languages

**Done when:** every admin change is audited without personal values, and a stale save cannot overwrite newer data.

```sh
php artisan test --filter=AdminAuditTest
php artisan test
```

## 6. Phase 2: Admin shell and design system

### 6.1 Isolate the styles

`resources/css/app.css` styles bare elements such as `form`, `article`, `strong` and `p`. Those rules sit outside Tailwind's layers, so they override utilities. Avoid the conflict:

- Rewrite `layouts/admin.blade.php` as a **complete HTML document** that does not extend `layouts.base`. Leave `base.blade.php` unchanged for the other roles.
- Load only `resources/css/admin.css` and `resources/js/admin.js` in it.
- Add both files to `input` in `vite.config.js`, keeping the existing two.
- Start `admin.css` with `@import 'tailwindcss';`. Put component styles in `@layer components`.
- Keep these items from the base layout: `lang` attribute, viewport, CSRF meta tag, language form, notifications link with unread count, logout form, session messages, validation errors and the `scripts` stack.

The admin layout supplies `@yield('title')` and `@yield('content')`. The shared notifications page may keep its current base layout.

### 6.2 Page structure

```text
+----------------------+--------------------------------------------------+
| PalAI                | Page title             Language  Alerts  Sign out|
| DA Administrator     +--------------------------------------------------+
|                      | Breadcrumb                                       |
| Overview             | H1 and one-line purpose          [Primary action]|
| Farmers              | Success or error message                         |
| Associations         |                                                  |
| Assistance           | Filters                                          |
| Information materials| Content                                          |
| Agri monitoring      |                                                  |
| Reports              |                                                  |
|                      |                                                  |
| PLATFORM             |                                                  |
| Subscription payments| DA access subject to authorization               |
| Audit log            |                                                  |
+----------------------+--------------------------------------------------+
```

- Seven main links: Overview plus the six chart features. Two platform links sit under a separate heading.
- **Assistance** has three tabs: Programs, Applications and Loss reports. The sidebar link stays active on all three.
- Mark the current link with `aria-current="page"`.

**Subscription payments:** move the payment list from the associations page to `GET /admin/subscriptions`. Do not delete it: it is the only place to activate a subscription, which unlocks association reports and announcements. Keep the existing confirm and cancel URLs and route names. In `PlatformTest`, change only the page that is expected to show payment `ABC`, from `/admin/associations` to `/admin/subscriptions`.

- Build this page now and register `GET subscriptions` as `subscriptions.index` in `routes/admin.php`, because the sidebar links to it.
- Show Confirm only when the payment is pending **and** `ends_on` is today or later. `Subscription::transition` rejects ended periods with a raw 422 page, and the daily expiry job skips pending ones.
- For a pending period that has ended, show "This period has ended and can no longer be confirmed." Keep Cancel available.

**Monitoring link:** also register `GET monitoring` as `monitoring.index` in `routes/modules/admin-monitoring.php` now. Until Phase 7, its page shows the header, "Monitoring is being prepared." and a link to Reports. Without the route, the sidebar would fail on every page.

### 6.3 Visual design

Use a calm government-service look: white surfaces, thin borders, one purple accent matching the DA column on the chart, and PalAI green for the brand mark.

| Token | Value | Use |
|---|---|---|
| `--da-bg` | `#f7f7fa` | Page background |
| `--da-surface` | `#ffffff` | Cards, tables, sidebar |
| `--da-border` | `#dedce6` | Decorative borders |
| `--da-control` | `#807b91` | Input borders |
| `--da-text` | `#211d2e` | Main text |
| `--da-muted` | `#5c576b` | Secondary text |
| `--da-accent` | `#4c1d95` | Primary buttons, active link, chart bars |
| `--da-accent-soft` | `#f1ecfa` | Active link background |
| `--da-brand` | `#15563c` | PalAI wordmark |
| Success | `#166534` on `#e9f6ee` | Approved, verified, published, active |
| Warning | `#854d0e` on `#fdf4dc` | Submitted, pending, returned |
| Danger | `#991b1b` on `#fdecec` | Rejected, suspended, errors |
| Info | `#1e4e8c` on `#e8f0fb` | Under review |
| Neutral | `#4b4658` on `#eeedf2` | Draft, archived, left, expired |

- Font: `system-ui`. H1 28px, H2 18px, body 15px, labels 14px. Metric values 28px with `font-variant-numeric: tabular-nums`.
- Spacing in steps of 4px. Card padding 20px, section gap 24px, radius 10px.
- Sidebar 256px. Content up to 1280px wide.
- Each page has at most one filled primary button in its header. Other actions are outlined; destructive actions use red text and an outline.
- No gradients, glass effects, decorative blobs, emoji icons or entrance animations.
- Icons: a small set of inline SVG outlines in one Blade component, with `aria-hidden="true"`. Always show a text label beside them.
- Light theme only: set `color-scheme: light`.

### 6.4 Components

Create these in `resources/views/components/admin/`:

| Component | Behavior |
|---|---|
| `page-header` | Breadcrumb, H1, short purpose, action slot |
| `metric` | Label, value, note on basis or period, optional link |
| `badge` | Status text plus color, never color alone |
| `filters` | GET form with visible labels, Apply and Clear |
| `table` | Caption, column headers with `scope`, horizontal scroll inside its own container |
| `empty` | Explains why it is empty and offers the next step |
| `field` | Label, control, hint and error linked with `aria-describedby`; sets `aria-invalid` |
| `bar-chart` | HTML/CSS bars plus an accessible data table |
| `pagination` | Previous, next and page position; called with `$items->links('components.admin.pagination')` |
| `confirm-dialog` | One native `<dialog>` in the layout |
| `icon` | Inline SVG set |

`admin.js` handles only the mobile menu and confirmation dialog. The rest works without JavaScript. The navigation must also remain visible without it.

### 6.5 Responsive and accessible behavior

- **1024px and wider:** fixed sidebar. **Below 1024px:** a menu button opens the navigation, updates `aria-expanded`, closes with Escape and returns focus.
- **Below 640px:** cards stack in one column, filters stack, and wide tables scroll inside their container. The page itself never scrolls sideways at 360px.
- Add a skip link, visible focus outlines, and 44px touch targets for buttons and navigation.
- Text contrast must be at least 4.5:1. Verify the token pairs above.
- One H1 per page and headings in order. Respect `prefers-reduced-motion`.
- Confirm before: suspend, reject, cancel subscription, archive, final application decision, final loss decision. State what will happen. Keep the clicked button's `name` and `value` when submitting, for example with `form.requestSubmit(button)`.

### 6.6 Text and formatting

- Put new admin text in `lang/*/admin.php`. Reuse existing `common`, `assistance`, `farming` and `billing` keys where the meaning matches.
- `common.active`, `common.rejected` and `common.suspended` are **action** labels. Use `common.status.*` for statuses. A suspended member's action must say "Reinstate", not "Approve".
- Write complete Filipino and Cebuano text, not English copies. List them for review by fluent speakers.
- Money: `₱1,234.50`. Area: `2.50 ha`. Harvest: `1,250 kg`. Dates: `30 Dec 2026`. Format integer centavos without float arithmetic.

### 6.7 Page designs

The wireframes show order and grouping, not exact sizes. `00` stands for a real query result. Never copy sample values into the code. All pages sit inside the shell from section 6.2.

**Dashboard home**

```text
Overview                                                   [Open reports]
Farmer, farm and assistance records as of 30 Dec 2026

NEEDS ATTENTION
+----------------+----------------+----------------+-------------------+
| Applications   | Applications   | Loss reports   | Loss reports      |
| to start    00 | in review   00 | to start    00 | in review      00 |
| Open queue     | Open queue     | Open queue     | Open queue        |
+----------------+----------------+----------------+-------------------+
Oldest waiting application: #00, submitted 12 Dec 2026

AT A GLANCE
+--------------------+----------------------+--------------------------+
| Farmers         00 | Associations      00 | Declared farm area 00 ha |
| 00 in associations |                      | 00 ha verified           |
+--------------------+----------------------+--------------------------+
| Active crop  00 ha | Open programs     00 | Published materials   00 |
+--------------------+----------------------+--------------------------+

+-- Harvest this year (kg) -------------+-- Loss reports by cause -----+
| Jan ||||||||  00                      | Storm   ||||||  00           |
| Feb |||||     00                      | Flood   |||     00           |
| [Show as table]                       | [Show as table]              |
+---------------------------------------+------------------------------+
+-- Recent decisions -------------------+-- Shortcuts -----------------+
| #00  Application   Approved   28 Dec  | New program                  |
| #00  Loss report   Returned   27 Dec  | New material                 |
+---------------------------------------+------------------------------+
```

Attention cards come first because they are the admin's daily work. A zero stays visible but uses muted text.

**List page.** Use the same pattern for farmers, associations, programs and materials.

```text
Farmers
Find a farmer and review their records

Search [name, email or phone]  Association [All v]  Status [All v]
[Apply]  Clear                                          00 results
+--------------+-------------+--------------+-------+---------+--------+
| Name         | Status      | Association  | Farms | Contact |        |
+--------------+-------------+--------------+-------+---------+--------+
| ...          | Active      | ...          |    00 | ...     | View   |
+--------------+-------------+--------------+-------+---------+--------+
Previous                     Page 1 of 00                         Next
```

| Page | Columns in order | Primary action |
|---|---|---|
| Farmers | Name, status, association, farms, contact | None |
| Associations | Name, municipality, province, active members | New association |
| Programs | Name, state, opens, closes, applications by status | New program |
| Materials | Title, status, category, language, PDF, updated | New material |

"View" links need an accessible name that includes the record, such as "View Juan Cruz". Align numbers to the right.

**Farmer profile**

```text
Farmers / Name
Name                                                    [Active]
Association name, Municipality

+-- Contact --------------------+-- Membership -----------------------+
| Name   [..................]   | Association       Active  [Suspend] |
| Phone  [..................]   | Other association Rejected          |
| Email  read-only              | The farmer can ask to join again.   |
| [Save changes]                |                                     |
+-------------------------------+-------------------------------------+
+-- Farms (00) ------------------------------------------------------+
| Farm | Status | Declared area | Plots                              |
+--------------------------------------------------------------------+
+-- Recent seasons --------------------------------------------------+
| Variety | Planted | Status | Harvest kg | Expenses                 |
+--------------------------------------------------------------------+
+-- Applications ---------------+-- Loss reports --------------------+
```

The association profile uses the same structure: contact and location with Edit; subscription status; member area total; then Active members, Pending requests, Other members and Officers. "Add officer" opens a form below the officer list.

**Review queue**

```text
Assistance
[ Programs ]  [ Applications (00) ]  [ Loss reports (00) ]

View [Needs action v]  Program [All v]  Search [name or case no.]
Submitted from [date]  to [date]                   [Apply]  Clear
+------+-------------+-----------------+--------------+-----------+------+
| Case | Status      | Farmer          | Program      | Submitted |      |
+------+-------------+-----------------+--------------+-----------+------+
| #00  | Submitted   | ...             | ...          | 12 Dec    | Open |
|      |             |                 |              | 18 days   |      |
+------+-------------+-----------------+--------------+-----------+------+
```

The tab numbers count cases that need action. The tabs are links, not JavaScript tabs, so use `<nav>` and `aria-current`, not `role="tab"`.

**Case page, loss report under review**

```text
Assistance / Loss reports / #00
Loss report #00                                         [Under review]
Farmer name, Association

+-- Loss details ---------------------+-- Decision -------------------+
| Cause          Flood                | Claimed          ₱1,234.50    |
| Date of loss   10 Dec 2026          | Verified (₱) [............]   |
| Farm, plot     ...                  | [ ] I confirm the verified    |
| Season         Variety, planted ... |     amount is above the claim |
| Farm status    Verified             |                               |
| [Download evidence]                 | Review note                   |
+-- Review history -------------------+ [...........................] |
| 14 Dec  Review started   Admin name | The farmer will see this note.|
|                                     | [Verify] [Return] [Reject]    |
+-------------------------------------+-------------------------------+
```

- Submitted cases show one button, "Start review", in the decision panel. Finished cases show the result and the latest review note.
- The confirmation checkbox stays visible with its explanation. It works without JavaScript because the server decides whether it is required.
- On the application case page, program eligibility and the applicant's statement replace the loss details. The buttons are Approve and Reject.

**Material editor**

```text
Information materials / New
Title     [........................................]
Category  [................]     Language [English v]
Text      [                                        ]
          [                                        ]
PDF       Current file: attached   Download   [ ] Remove file
          [Choose file]  PDF, up to 5 MB
[Save draft]  Cancel
```

Publish is a separate form shown after the draft is saved. It publishes the **saved** version, so place it away from the text fields and label it "Publish saved draft".

**Monitoring**

```text
Agricultural monitoring
Farm and harvest records from PalAI. Read-only.

Province [All v]  Municipality [All v]  [ ] No association
Farm status [All v]  From [date]  To [date]        [Apply]  Clear
Location uses the farmer's current association, not the farm position.

CURRENT STATUS, as of today         (period filter does not apply)
[Farmers 00] [Farms 00] [Declared 00 ha] [Active crop 00 ha]
Farms by status                     Active seasons by variety

SELECTED PERIOD, 1 Jan to 30 Dec 2026
[Harvest 00 kg] [Expenses ₱0.00] [Average yield 00 kg/ha] [Warnings 00]
Harvest trend                       Loss reports by cause

BY MUNICIPALITY
| Municipality | Farmers | Farms | Area | Active area | Harvest |
FARMS
| Farm | Farmer | Association | Area | Status | View farmer |
```

**Report, on screen**

```text
Reports
Type [Production v]  From [date]  To [date]
Province [All v]  Municipality [All v]               [Apply]  Clear

Production report                         [Download CSV]  [Print]
1 Jan to 30 Dec 2026. All provinces. Generated 30 Dec 2026, 14:05
+--------------+---------+-------+---------+-------------+----------+
| Municipality | Farmers | Farms | Area ha | Harvest kg  | Expenses |
+--------------+---------+-------+---------+-------------+----------+
| ...          |      00 |    00 |      00 |          00 |       00 |
| ...          |       2 |    00 |      00 | Withheld    | Withheld |
| Total        |      00 |    00 |      00 | Withheld    | Withheld |
+--------------+---------+-------+---------+-------------+----------+
Withheld: fewer than three farmers in at least one row.
```

**Report, in print:** A4 landscape. Show only the PalAI name, report title, period, location, generation time, table and notes. Use black text on white. Never split a row across pages.

### 6.8 States and messages

| State | Message | Next action |
|---|---|---|
| New system, no records | "No farmers yet. Farmers appear here after they register." Adapt it to each page | Primary action, when the admin can create the record |
| Filters match nothing | "No records match these filters." | Clear filters |
| Validation error | "Check the highlighted fields." plus one message beside each field | Correct the fields and save again |
| Stale edit | "Another administrator changed this record. Your text is still here. Compare it with the saved values, then save again." | Compare and save |
| Case already decided | Existing `assistance.invalid` message | Reload the case page |
| Read-only record | "This case is finished and cannot be changed." | Back to the queue |
| Returned loss report | "Returned. The farmer may be changing this report." | None |
| Withheld value | "Withheld" | Explanation below the table |
| Missing evidence or PDF | Standard 404 page | Browser Back |
| Chart without data | "No harvest recorded in this period." | Change the period |

**Confirmation dialogs.** The title asks the question, the text states the result, and the button repeats the verb. The other button is always "Go back".

| Action | Text | Button |
|---|---|---|
| Suspend member | "This farmer will lose active membership in {association}. You can reinstate them later." | Suspend |
| Reject request | "The request will be rejected. The farmer can ask to join again." | Reject request |
| Approve application | "The farmer will be notified. This decision cannot be changed. It does not record any release of aid." | Approve |
| Reject application | "The farmer will be notified and will see your note. This decision cannot be changed." | Reject application |
| Verify loss | "The farmer will be notified of the verified amount. This decision cannot be changed." | Verify |
| Return loss | "The farmer can correct and resubmit this report." | Return |
| Reject loss | "The farmer will be notified and will see your note. This decision cannot be changed." | Reject report |
| Cancel subscription | "The association will lose access that depends on this period." | Cancel subscription |
| Archive material | "Farmers will no longer see this material. You can reopen it as a draft." | Archive |

Never label a dialog button only "Cancel". It is unclear whether it cancels the dialog or the subscription.

**Other sample copy**

| Place | Text |
|---|---|
| Saved record | "Changes saved." |
| Unchanged save | "No changes to save." |
| Verified amount hint | "Enter pesos, for example 1500 or 1500.50. Enter 0 if no loss was verified." |
| Officer password hint | "Give this temporary password to the officer privately. Ask them to change it with Forgot password." |
| Municipality hint | "Changing this moves the association's current and past figures to the new location in reports." |

These are the English source texts. Section 6.6 covers the Filipino and Cebuano versions.

### 6.9 Status badges

This table decides the badge colors. Color names refer to section 6.3.

| Record | Status and color | Label key |
|---|---|---|
| Application | `submitted` Warning, `under_review` Info, `approved` Success, `rejected` Danger, `withdrawn` Neutral | `assistance.{status}` |
| Loss report | `submitted` Warning, `under_review` Info, `verified` Success, `returned` Warning, `rejected` Danger | `assistance.{status}` |
| Material | `draft` Neutral, `published` Success, `archived` Neutral | `assistance.{status}` |
| Membership | `pending` Warning, `active` Success, `suspended` Danger, `rejected` Danger, `left` Neutral | `common.status.{status}` |
| Subscription | `pending` Warning, `active` Success, `cancelled` Neutral, `expired` Neutral | `common.status.{status}` |
| Farm | `draft` Neutral, `submitted` Warning, `verified` Success, `returned` Warning | `farming.{status}` |
| Season | `planned` Neutral, `active` Success, `harvested` Info, `cancelled` Neutral, `abandoned` Neutral | `farming.{status}` |
| Program | Upcoming Info, Open Success, Closed Neutral | NEW: `admin.program.{state}` |

Do not use `assistance.closed` for the Closed badge. It is an error sentence.

### 6.10 Small screens

| Page | At 360px |
|---|---|
| Dashboard | Attention cards first, one per row, then metrics, charts, decisions and shortcuts |
| Lists | Filters stack. The table scrolls inside its container, with the name or case number first and status second |
| Profiles | Contact, membership, farms, seasons, cases |
| Case page | Case details, then the decision panel, then history |
| Monitoring | Filters, current status, period, charts, tables |
| Reports | Filters stack. Download and Print take the full width |

The column order is the same at every width. Do not reorder columns with CSS, because screen readers and keyboard users would get a different order.

**Tests, `tests/Feature/AdminShellTest.php`:** `/admin` links to the six features and shows the authorization footer; guests are redirected; farmers and officers get 403 on every admin GET page; each admin page works in all three languages; farmer and association dashboards still load; an ended pending payment shows Cancel but not Confirm; a pending payment that has not ended can still be confirmed; every status in section 6.9 renders a translated label.

### Phase checklist

**Depends on:** Phase 1.

- [x] Admin layout, CSS and JavaScript separated from the shared files
- [x] Components from section 6.4 created
- [x] Payments page moved. Retained payment reference links on associations for compatibility with unchanged PlatformTest.
- [x] Minimal monitoring page registered
- [x] Existing admin pages display correctly in the new shell
- [x] Menu and dialogs work by keyboard; navigation works without JavaScript

**Done when:** all sidebar links open, and farmer and association pages look the same as before.

```sh
php artisan test --filter=AdminShellTest
php artisan test
```

## 7. Phase 3: Dashboard home

`AdminOverviewService::summary(): array` supplies all data. The controller only passes it to the view.

**Create `AgriculturalMonitoringService` in this phase,** using the farm scope code in section 11. The dashboard needs the same totals as monitoring, and writing them twice would let the numbers drift apart. Start with these methods. Phase 7 adds the rest.

| Method | Returns |
|---|---|
| `currentStatus(array $filters)` | Farmers with farms, farms by status, declared and verified area, area under active crop |
| `harvestByMonth(array $filters, CarbonInterface $from, CarbonInterface $to)` | Month and kg, including months with zero |
| `lossesByCause(array $filters, CarbonInterface $from, CarbonInterface $to)` | Cause and number of non-draft reports |

`AdminOverviewService` calls them with no filters and adds the counts that belong only to the dashboard. "This year" means 1 January to today.

### Layout

1. **Needs attention:** applications to start, applications in review, loss reports to start, loss reports in review. Each links to its filtered queue. Show the oldest waiting application.
2. **At a glance:** farmers, associations, declared farm area, area under active crop, open programs, published materials.
3. **This year:** monthly harvest chart beside loss reports by cause.
4. **Recent decisions:** the last five application and loss decisions.
5. **Shortcuts:** new program, new material, open reports.

When there is no data, show zeros and an empty state, not a blank panel.

### Metric definitions

| Metric | Exact source |
|---|---|
| Farmers | `users` whose `roles.name = 'farmer'` |
| Farmers in an association | Distinct `association_members.user_id`, `status = active`, `position = member` |
| Associations | Count of `associations` |
| Applications to start / in review | `assistance_applications.status` = `submitted` / `under_review` |
| Loss reports to start / in review | `income_loss_reports.status` = `submitted` / `under_review` |
| Oldest waiting application | Minimum `submitted_at` where `status = submitted` |
| Open programs | `opens_on` ≤ today ≤ `closes_on` |
| Declared farm area | Sum of `farms.area_ha`, all statuses; show the verified part as a note |
| Area under active crop | Sum of `farm_plots.area_ha` where an active season **exists** |
| Harvest this year | Sum of `harvests.quantity_kg` by `harvested_on` |
| Loss reports by cause | Non-draft reports by `cause` and `occurred_on` |
| Published materials | `info_materials.status = published` |
| Recent decisions | `audit_logs` with action `ApplicationReviewed` or `LossReportReviewed` and `context` state `approved`, `rejected`, `verified` or `returned` |

For recent decisions, filter the state in SQL with `whereIn('context->state', [...])`, which Laravel supports on both databases. Load related records in batches. Show the case number, type and decision, not the farmer's private details.

### Rules that keep the numbers correct

- **Do not add farm area and plot area.** Plots are part of farms.
- **Aggregate harvests and expenses per season before joining.** A direct join multiplies both.
- **Do not add claimed and verified loss.** They describe the same event.
- **"Approved" does not mean aid was released.** Label it "Approved applications".
- `submitted_at` survives withdrawal, so always filter by status as well.
- **Date filters:** use `>= $from` and `< day after $to`. SQLite stores Eloquent dates with a midnight time, so `<= '2026-12-30'` misses that day. For single-day program checks use `whereDate`.
- Calculate dates with `today()`, not SQL `NOW()`.
- Avoid `DATE_FORMAT` and `strftime`; they are not portable. Group by date in SQL and combine into months in PHP.
- Group statuses in one query where possible. The query count must not grow with the number of records.

**Tests, `tests/Feature/AdminDashboardTest.php`:** a mixed-status dataset gives exact values; two active-season edge cases do not double plot area; both dates at the edges of the range count; an empty database works; the query count is equal for 1 and 10 records; dashboard harvest, area and loss totals equal the `AgriculturalMonitoringService` results.

### Phase checklist

**Depends on:** Phase 2.

- [x] Shared farm scope and three aggregate methods created
- [x] `AdminOverviewService` returns every metric in the table
- [x] Dashboard matches the layout in section 6.7
- [x] Links follow section 2.3

**Done when:** exact-value tests pass on SQLite and MySQL, and the page works with an empty database.

```sh
php artisan test --filter=AdminDashboardTest
DB_CONNECTION=mysql DB_DATABASE=palai_testing vendor/bin/phpunit --filter=AdminDashboardTest
```

## 8. Phase 4: Farmers and associations

### Routes, in `routes/admin.php`

| Method and URL | Name |
|---|---|
| GET `farmers/{farmer}` | `farmers.show` |
| GET `associations/create` | `associations.create` |
| GET `associations/{association}` | `associations.show` |
| GET `associations/{association}/edit` | `associations.edit` |
| PUT `associations/{association}` | `associations.update` |

Phase 2 already added `subscriptions.index`. Register `create` before `{association}` and add `whereNumber` to the new ID routes. The group already adds the `admin.` name prefix.

### Filter requests

All filter requests in this plan follow these rules:

- Trim text and limit it to 100 characters. Allowlist every status and sort value.
- Set `protected $redirectRoute` to that page's index route, so a bad query string cannot cause a redirect loop.
- Escape `%`, `_` and the escape character in `LIKE` searches, with an explicit `ESCAPE` clause that works on MySQL and SQLite.
- Group search `OR` conditions inside one closure so they cannot bypass other filters.
- Call `withQueryString()` on pagination.

### Farmer Management

- **List:** name, membership status, association, farm count, contact and View. 25 per page.
- **Filters:** name, email or phone; association; membership status, including "No active association".
- **Profile:** contact and edit form; memberships and allowed actions; farms with status, area and plots; recent seasons with harvest and expense totals; non-draft applications and loss reports with links.
- Return 404 when the requested user is not a farmer. Keep the existing 403 on update.
- Paginate farms. Limit other lists to the latest 10 and use aggregate queries for totals.
- Do not show coordinates, boundaries or draft applications and reports.
- Hide "Approve" or "Reinstate" while the farmer has another active membership, and explain why.
- Some memberships have no admin action. Show a short explanation instead of an empty space:

| Status | Admin actions | Explanation |
|---|---|---|
| `pending` | Approve, Reject | None |
| `active` | Suspend | None |
| `suspended` | Reinstate | None |
| `rejected` | None | "The farmer can ask to join again." |
| `left` | None | "The farmer left this association. This membership cannot be reopened." |

### Association Management

- **List:** name, municipality, province, active members, View. Filter by text and province.
- **Profile:** contact; active members; pending requests; other members; officers; combined member farm area; subscription status as read-only text.
- **Officer form:** keep the existing endpoint and fields. Tell the admin to give the officer the temporary password privately and ask them to change it with "Forgot password". Never return the password in old input or logs.
- Officers are read-only because `MemberController` rejects officer changes.
- Editing the municipality moves the association's farms and history to the new location in reports. Say this beside the field.
- The edit form sends the `version` field from section 5.3, and a real change records `AssociationUpdated`.

**Tests, `tests/Feature/AdminPeopleTest.php`:** search and combined filters; a search for `%` is literal; filters survive paging; a non-farmer ID gives 404; other roles get 403; drafts and coordinates are absent; association edits validate and are audited; editing without changing the name passes the uniqueness check; a stale association edit is rejected; rejected and left memberships show an explanation and no buttons.

### Phase checklist

**Depends on:** Phase 2.

- [x] Shared filter rules implemented and tested
- [x] Farmer list and profile
- [x] Association list, create, profile and edit
- [x] Officer form gives password guidance
- [x] Membership actions match the table above

**Done when:** an admin can find, open and edit any farmer or association without seeing drafts or coordinates.

```sh
php artisan test --filter=AdminPeopleTest
php artisan test
```

## 9. Phase 5: Assistance Management

### Routes, in `routes/modules/admin-assistance.php`

| Method and URL | Name |
|---|---|
| GET `assistance/create` | `assistance.create` |
| GET `assistance/{program}/edit` | `assistance.edit` |
| GET `applications/{item}` | `applications.show` |
| GET `income-loss/{item}` | `income-loss.show` |

Keep all current POST routes.

### Programs

- **List:** name, dates, a calculated Upcoming, Open or Closed badge, and application counts by status. Filter by text and state.
- Use one query with `withCount`. Add an `applications()` relation to `AssistanceProgram`.
- If applications exist, show a warning on the edit page that changed dates or eligibility affect current applicants. Allow the edit and audit it.

### Applications and loss reports

- **Default view, "Needs action":** `submitted` and `under_review`, oldest first. Sort applications by `submitted_at` and loss reports by `updated_at`; loss reports have no submission date.
- **Loss date column:** the farmer cannot edit a submitted report, so `updated_at` is the submission time until a review starts. Starting the review changes it. Show "Waiting since" for `submitted` and "Review started" for `under_review`. For other statuses, show "Last updated".
- **Other filters:** status, program (applications), cause (loss reports), farmer name or case number, date range. Label the loss date filter "Date of loss". Decided views show newest first.
- **List:** case number, status, farmer, program or cause, date, Open. Do not print the applicant's statement in the list.
- **Case page:** farmer summary, program eligibility or season and farm, full statement or loss details, evidence download, history from `audit_logs`, and the allowed action.
- **History limits:** `audit_logs` records review starts and decisions, not submissions, withdrawals or notes. Show the state, date and reviewer only, and title the section "Review history". For applications, show `submitted_at` with the case details instead.
- **Review notes:** each decision replaces `review_note`. Label it "Latest review note", with its status. A report that was returned and sent again still carries the old note, so label that one "Note from the previous review".
- **Returned loss reports:** the farmer can edit them at any time. Show "Returned. The farmer may be changing this report." and no action.
- Authorize `show` with the existing `view` policy, which rejects drafts.
- Submitted cases show "Start review". Cases under review show the decision form. Finished cases are read-only.
- Require a reason and state that the farmer will see it. Keep row locking, transitions and notifications in the models.
- After an action, return to the case page with a success message.

### Peso input for verified loss

The form must show pesos. Keep storing `verified_centavos` and keep accepting that field, because existing tests post it. Do not use the `Money` value object: it rejects zero, which is a valid verified amount.

```php
protected function prepareForValidation(): void
{
    if ($this->input('decision') !== 'verified') {
        $this->merge(['verified_pesos' => null, 'verified_centavos' => null]);

        return;
    }

    $pesos = $this->input('verified_pesos');

    if (is_string($pesos) && preg_match('/^(\d{1,13})(?:\.(\d{1,2}))?$/D', trim($pesos), $m)) {
        $this->merge([
            'verified_centavos' => (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0'),
        ]);
    }
}
```

- Add a `verified_pesos` rule with the same pattern so invalid text gets an error on the visible field. Show any `verified_centavos` error there too.
- Laravel's middleware turns blank input into `null`, so the rule must be `nullable`.
- When `decision` is `verified` and the amount is above the claim, require a `confirm_over_claim` checkbox. Check it in `after()` and explain why. Skip the check when earlier rules already failed.
- For `returned` and `rejected`, ignore the amount and do not ask for confirmation. The model already stores no verified amount for them. In `prepareForValidation`, clear `verified_pesos` for those decisions so leftover text cannot block them.
- Show claimed and verified amounts side by side.

**Tests, `tests/Feature/AdminAssistanceTest.php`:** `1.50` stores 150; `0` is accepted; `1.505`, `-1` and `abc` fail; an amount above the claim needs confirmation when verifying, but not when returning or rejecting; leftover amount text does not block a return; the history shows no notes; returned reports show no action; draft case pages return 403; repeated decisions are rejected and send one notification; oldest cases come first; statements are absent from the list; evidence downloads are audited for admins only.

### Phase checklist

**Depends on:** Phases 3 and 4, because it adds the links listed in section 2.3.

- [x] Program list, create and edit pages
- [x] Application and loss queues with filters and tabs
- [x] Case pages with history and decision panel
- [x] Peso input and over-claim confirmation
- [x] Dashboard and farmer profile links connected

**Done when:** an admin can take an application and a loss report from submission to decision, entering pesos only.

```sh
php artisan test --filter=AdminAssistanceTest
php artisan test --filter=AssistanceTest
php artisan test
```

## 10. Phase 6: Information Materials

### Routes, in `routes/modules/admin-assistance.php`

| Method and URL | Name |
|---|---|
| GET `materials/create` | `materials.create` |
| GET `materials/{material}/edit` | `materials.edit` |
| GET `materials/{material}/download` | `materials.download` |

- **List:** title, status, category, language, PDF indicator, updated date. Filter by text, category, language and status.
- **Create/edit page:** title, category with suggestions from existing categories, language names instead of codes, body, PDF. Show the current file with Download and a "Remove file" checkbox.
- The edit route shows published and archived items as a read-only preview with the allowed status action. Only drafts are editable, as now.
- Escape the body with `{{ }}` and keep line breaks with CSS. Do not render raw HTML.
- Download uses `Gate::authorize('view', $material)` and returns 404 when the file is missing.
- Add `remove_attachment` as `nullable|boolean`. A new upload takes priority over removal.
- Show the 5 MB limit and warn that a file must be chosen again after a validation error.
- The edit form sends the `version` field from section 5.3. It covers `file_path`, so a replaced PDF also counts as a change.
- Publishing uses the last saved draft. Keep the Publish form separate from the editor, as in section 6.7.

Clean up files safely:

1. Store the new file and keep its path in a variable.
2. Run the transaction. If it throws, delete the **new** file and rethrow.
3. Delete the **old** file only after commit, as the code does now.

**Tests, `tests/Feature/AdminMaterialsTest.php`:** admin download works; a farmer cannot download a draft; published items reject edits; replacing and removing files deletes the old file after commit; a failed save leaves no new file and keeps the old one; script tags in the body are escaped; a stale edit is rejected and its uploaded file is deleted.

### Phase checklist

**Depends on:** Phase 3, because it adds a dashboard shortcut.

- [x] Filtered list
- [x] Create, edit and read-only pages
- [x] Download with a 404 for missing files
- [x] File replacement, removal and cleanup
- [x] Dashboard shortcut connected

**Done when:** a material can go from draft to published to archived, and no save leaves an orphan file.

```sh
php artisan test --filter=AdminMaterialsTest
php artisan test
```

## 11. Phase 7: Agricultural Monitoring

Replace the minimal page from Phase 2 at `GET monitoring`, named `monitoring.index`. The page is read-only.

**Monitoring is an internal working view.** It shows real values even for small groups, because admins can already open each farmer's records. It therefore has no CSV or print button. Reports are the version for sharing, and they withhold small groups. Say this in one line at the bottom of the page, with a link to Reports.

### Filters

| Field | Rule |
|---|---|
| `province`, `municipality` | Must exist in `associations`; a municipality must match its province when both are set |
| `unassigned` | Boolean; farmers with no active association; cannot be combined with a location |
| `farm_status` | `FarmStatus` value |
| `from`, `to` | `Y-m-d`, `to` ≥ `from`, not in the future, at most five years; default is 1 January to today |

### Service

Phase 3 created the service with this scope and three methods. Extend it here with municipality rows, expenses, yield, varieties and warnings. Build all queries on one farm scope so the page, dashboard and reports agree:

```php
private function memberships(): Builder
{
    return DB::table('association_members')
        ->where('status', 'active')
        ->where('position', 'member')
        ->groupBy('user_id')
        ->selectRaw('user_id, min(association_id) as association_id');
}

private function farms(array $filters): Builder
{
    return DB::table('farms as f')
        ->leftJoinSub($this->memberships(), 'm', 'm.user_id', '=', 'f.user_id')
        ->leftJoin('associations as a', 'a.id', '=', 'm.association_id')
        ->when($filters['province'] ?? null, fn ($q, $v) => $q->where('a.province', $v))
        ->when($filters['municipality'] ?? null, fn ($q, $v) => $q->where('a.municipality', $v))
        ->when($filters['unassigned'] ?? false, fn ($q) => $q->whereNull('a.id'))
        ->when($filters['farm_status'] ?? null, fn ($q, $v) => $q->where('f.status', $v));
}
```

`Builder` is `Illuminate\Database\Query\Builder`. The grouped membership query guarantees one row per farmer, even if bad data contains two active memberships.

Use separate queries for farm totals and season totals, because joining plots would repeat farm area. In SQL, group by association ID. Combine associations into municipalities in PHP, using a trimmed, lowercase province + municipality key. This avoids MySQL and SQLite treating letter case differently.

### Page sections

1. **Current status (as of today):** farmers with farms, farms by status, declared area, area under active crop, active seasons by variety.
2. **Selected period:** harvest in kg, recorded expenses, average yield, loss reports by cause, possible disease warnings.
3. **Harvest trend:** monthly bars, or yearly when the period is longer than 24 months. Include months with zero.
4. **By municipality:** farmers, farms, area, active area, harvest, and a "No association" row.
5. **Farms:** paginated list with farm, farmer, association, area, status and a link to the farmer profile.

Definitions:

- **Average yield** = total harvest ÷ total plot area, for seasons with `status = harvested`, `ended_on` in the period and at least one harvest. Count each season's plot area once. Show "Not enough data" when there are none.
- **Possible disease warnings** = distinct seasons with a completed assessment in the period (`completed_at`) and an advisory of severity `warning`. Show the `x-ai-disclaimer` text. Do not call these confirmed cases.
- Farm status and location filters apply to every section. The period applies only to section 2 and the trend. Show this on the page.
- Municipality comes from the farmer's **current association**, not the farm's position. Show this note. Past harvests follow the farmer when they change association.
- Municipality is free text, so different spellings appear separately.
- Do not label wet or dry seasons; the database does not record them.
- Never send coordinates or boundaries to the page.

**Tests, `tests/Feature/AdminMonitoringTest.php`:** several plots, harvests and expenses do not multiply totals; bad data with two active memberships does not double totals; the no-association row works; dates on both edges count; the yield calculation is exact; filters combine; no coordinates in the HTML; farmers and officers get 403; the page has no export or print action; unfiltered totals for this year equal the dashboard.

### Phase checklist

**Depends on:** Phases 3 and 4.

- [x] Filters validated, including the municipality and province pair
- [x] Remaining aggregates added to the shared service
- [x] All five page sections
- [x] Notes on location basis, period and disease warnings visible

**Done when:** every total matches a hand-calculated test dataset on SQLite and MySQL.

```sh
php artisan test --filter=AdminMonitoringTest
DB_CONNECTION=mysql DB_DATABASE=palai_testing vendor/bin/phpunit --filter=AdminMonitoringTest
```

## 12. Phase 8: Report Generation

`AdminReportService` returns one structure used by the screen, print view and CSV:

```php
['type' => string, 'columns' => array, 'rows' => array, 'totals' => ?array, 'filters' => array, 'generated_at' => CarbonInterface]
```

| Type | One row per | Columns | Period applies to |
|---|---|---|---|
| `production` (default) | Municipality | Farmers, farms, declared area, harvest kg, expenses | Harvest and expense dates |
| `assistance` | Program | Submitted, under review, approved, rejected, total | `submitted_at` |
| `losses` | Municipality | Farmers, reports, verified reports, claimed, verified | `occurred_on` |
| `membership` | Association | Active members, pending, officers | None; as of today |

- `production` reuses `AgriculturalMonitoringService`. Do not repeat the queries.
- `assistance` and `losses` exclude drafts and withdrawn applications. The claimed column covers all included reports; the verified column covers only `verified` reports.
- Accept `type`, `from`, `to`, `province` and `municipality`. Program reports ignore location, so hide those fields for that type.
- Show the period, location basis and generation time above the table.

**Protect small groups.** In `production` and `losses`, show "Withheld" for harvest and money when a row has fewer than three distinct farmers. If any row is withheld, withhold that column's total too, since it could reveal the value. Apply the same rule to the screen, print view and CSV. Explain it below the table. This reduces exposure but does not make the data anonymous. Someone can still compare reports with different dates or locations to work out a withheld value, so share each report only with people who are allowed to see it.

Withhold values as the last step, in `AdminReportService`, after all totals are calculated. The screen, print view and CSV then receive the same finished rows. Check agreement with monitoring using the values **before** this step.

**CSV, using the existing `reports.export` route:**

- Reuse the selected filters. The numbers must match the screen.
- Add period columns to dated reports. Write pesos with two decimals and unformatted numbers.
- Prefix text cells that begin with `=`, `+`, `-`, `@`, tab or carriage return with an apostrophe, including after leading spaces.
- Write a UTF-8 BOM so Excel shows `ñ` correctly.
- File name: `palai-production-2026-01-01-to-2026-12-30.csv`, built only from validated values.
- Record `ReportExported` with report type and filters before sending the file.
- Send the file with `Cache-Control: no-store, private`.

**Print:** a Print button calls `window.print()`. The print stylesheet hides navigation, filters and buttons, repeats table headers and keeps the title, basis and generation time. The browser can save this as PDF, so no PDF package is needed.

After this phase, remove the `admin` branch from `ReportService::dashboard()` if nothing uses it. Keep `totals()` and `export()` for the other roles.

**Tests, `tests/Feature/AdminReportTest.php`:** each type gives exact values; parsed CSV rows equal the screen data; a two-farmer group and its total are withheld while a three-farmer group is shown; formula text is neutralized; filters reach the audit entry; an invalid type is rejected; farmer and association reports still pass their tests; production totals before withholding equal monitoring for the same filters; the CSV is sent with `no-store`; withheld raw values do not appear anywhere in the HTML or CSV.

### Phase checklist

**Depends on:** Phase 7.

- [x] Four report types with exact totals
- [x] Small-group rule applied once, for all outputs
- [x] CSV safety, encoding and file name
- [x] Print stylesheet
- [ ] Unused `admin` branch removed from `ReportService::dashboard()` — Deferred to preserve the section 3 module boundary. The admin dashboard uses AdminOverviewService.

**Done when:** all four reports match on screen, in print and in CSV.

```sh
php artisan test --filter=AdminReportTest
DB_CONNECTION=mysql DB_DATABASE=palai_testing vendor/bin/phpunit --filter=AdminReportTest
php artisan test
```

## 13. Phase 9: Demo data and final checks

### Demo seeder

`AdminDemoSeeder` makes the interface reviewable:

- Refuse to run outside `local` and `testing`, as `DemoSeeder` does.
- Create fictional names, `example.test` emails and at least: 3 municipalities, 12 farmers, farms in every status, active and harvested seasons, 12 months of harvests, programs that are open, upcoming and closed, and applications, loss reports and materials in every status.
- Generate a random admin password and print it once.
- Stop with a message if its admin email already exists.
- Place a small generated image behind each demo loss report so evidence downloads work.

Run it only in a separate demo database:

```sh
DB_DATABASE=palai_demo php artisan migrate --seed
DB_DATABASE=palai_demo php artisan db:seed --class=AdminDemoSeeder
DB_DATABASE=palai_demo php artisan serve --no-reload
```

Create `palai_demo` first. Run `php artisan config:clear` beforehand, because cached configuration ignores these variables.

### Automated checks

```sh
php artisan test
node --test tests/js/*.test.js
npm run build
vendor/bin/pint --test
git diff --check
```

Run the suite on MySQL as well, using a **disposable** database. The tests erase it:

```sh
DB_CONNECTION=mysql DB_DATABASE=palai_testing vendor/bin/phpunit
```

Never point tests at `palai`, `palai_db` or `palai_demo`.

### Browser checks

With the demo database, check at 360, 768 and 1440 pixels wide:

- [ ] Every sidebar link opens and is highlighted. No dead buttons or console errors.
- [x] Each dashboard number matches the filtered page it opens.
- [x] Two browser sessions edit the same program: the second save shows the stale-edit message and keeps its text.
- [ ] Each page matches its design in section 6.7, and the states in section 6.8 appear.
- [x] Create and edit an association, program and material.
- [x] Review one application and one loss report from start to decision.
- [x] Download evidence, a material PDF and all four CSV reports.
- [x] Confirmation dialogs submit the correct decision and cancel safely.
- [x] Keyboard only: skip link, menu, filters, forms and dialogs.
- [x] Filipino and Cebuano labels fit. Long names do not break the layout.
- [x] Empty states appear with a new database.
- [x] Print preview is clean.
- [ ] Farmer and association pages look the same as before.

If a browser tool is unavailable, say which checks were not done. Do not mark them complete.

### Documentation

Update `README.md` with the admin features, monitoring definitions, small-group rule and demo command.

### Phase checklist

**Depends on:** Phases 0 to 8.

- [x] Demo seeder works in `palai_demo` only
- [x] Automated checks pass on SQLite and MySQL
- [x] Browser checks done, or listed as not done
- [x] README updated
- [x] Progress table in section 2.2 complete

**Done when:** section 14 is complete.

## 14. Definition of done

- [x] All six chart features work with stored data and are reachable from the sidebar.
- [x] The app runs on the migrated MySQL database, not only in tests.
- [ ] Only admins can reach admin pages; every sensitive action is audited.
- [x] Dashboard, monitoring and report numbers agree for the same filters, compared before small groups are withheld.
- [x] A stale edit never overwrites newer data.
- [ ] All pages meet the responsive and accessibility rules and work in three languages.
- [x] Existing and new tests pass on SQLite and MySQL; build and Pint pass.
- [x] No migration or package was added.
- [x] The three files listed in section 2 keep their original changes.

The final report must list completed phases, changed files, commands with results, skipped checks and open issues.

## 15. Decisions for the project owner

The plan uses these defaults. None blocks the work.

| Topic | Default | Owner action |
|---|---|---|
| Subscription payments | Separate platform page, outside the six DA features | Confirm whether DA staff should confirm payments at all |
| DA authorization | Footer notice; every `admin` can see all farmer data | Settle legal basis, consent and data sharing under RA 10173 before using real data |
| Small groups | Withhold values below three farmers | Confirm the threshold |
| Declared area for small groups | Shown, because only harvest and money are withheld | Decide whether to withhold it too. With one farmer in a row, it reveals that farmer's area |
| `palai_db` | Kept and unused | Decide later whether to archive it |
| `palai_db.sql` | Kept and unused | It describes the old schema and is committed to Git, although `README.md` says to keep dumps out. Its one user is a placeholder demo account. Decide whether to remove it |

### Follow-ups that need schema changes

These are **out of scope**. Do not start them without a separate request.

| Follow-up | Why |
|---|---|
| Review history table with notes | Each new decision replaces the previous review note |
| `submitted_at` on `income_loss_reports` | The original submission time is lost when a review starts |
| Indexes on `harvested_on`, `spent_on`, `occurred_on` and `ended_on` | Existing indexes do not lead with these dates, so date reports may slow down as records grow. Measure first |
| Municipality and province codes | Free text lets different spellings split one municipality into several rows |

## 16. Completion report (30 December 2026)

Phases 0–9 delivered the six admin features. The main database is palai, with a recorded administrator sign-in. Browser work used the isolated palai_demo database. The demo server used port 8199 and a separate cookie. An extra fictional administrator was created for empty-state checks. The seeder created 16 farmers and three cooperatives across three municipalities, 12 months of harvests, cases, payments and private attachments. A second seeding attempt stopped without changes. Live checks added and edited demo records.

### Verification

| Command or check | Result |
|---|---|
| php artisan migrate --seed and migrate:status on palai and palai_demo | Eight existing migrations ran on each |
| php artisan db:seed --class=AdminDemoSeeder on palai_demo | Passed including duplicate check |
| php artisan test | SQLite, 58 passed, 1,393 assertions |
| DB_CONNECTION=mysql DB_DATABASE=palai_testing vendor/bin/phpunit | 58 passed, 1,393 assertions |
| node --test tests/js/*.test.js | One passed |
| npm run build, vendor/bin/pint --test, git diff --check | Passed |
| Original protected diffs compared with Phase 0 snapshot | Byte-identical |

Initial full MySQL run reported “Failed asserting that the value at [programs] fulfills the expectations defined by the closure.” Changed the conditional application aggregate from SUM to COUNT to return integer counts consistently. Both suites passed with the original assertion.

### Live Chromium results and limits

- Checked empty pages, sidebar destinations and active states, dashboard and detail layouts at 360, 768 and 1440 px. Checked all three languages on main pages. No browser errors were recorded. Keyboard checks included skip link, mobile menu, search, amount and review fields, Escape, cancel and confirmation. Navigation also worked with JavaScript disabled.
- All ten overview metrics matched their destinations. At all widths Bogo showed 21,850 kg and ₱45,150.00 in both monitoring and production. Automated tests cover agreement before withholding and duplicate membership data.
- Created and edited an association, program and material. Added an officer, edited farmer contact details, verified conflicting edits in separate sessions, and completed application approval and loss verification with over-claim confirmation. Checked upload, replacement, removal, publication, archive and reopening. Downloaded PNG evidence, a PDF and all four CSVs. Inspected four A4 landscape print outputs including withheld totals.
- Compared representative screenshots with section 6. Confirmed responsive grids, queue links, decision controls and history. No pixel baseline was captured before changes for farmer and officer views. Their dashboards and reports loaded and shared layouts were preserved. Full accessibility conformance, fluent-speaker review, every control in every locale and width, and exhaustive event coverage remain unverified. Most record-changing browser workflows ran at desktop width. Role and audit regression tests passed.
- Section 3 took precedence for shared files. Retained the unused shared ReportService dashboard branch, grouped program counts in the controller and preserved the association payment reference link for PlatformTest. The admin overview uses its own service. No packages, migrations, commits or pushes were added. The legacy palai_db database was not modified. Section 15 lists pending owner decisions.

### Changed files

The list excludes the three preserved user diffs. The ignored local files .env and .env.backup were also updated or created during Phase 0. No credentials are included.

- README.md
- app/Http/Controllers/Admin/ApplicationReviewController.php
- app/Http/Controllers/Admin/AssistanceProgramController.php
- app/Http/Controllers/Admin/AssociationController.php
- app/Http/Controllers/Admin/DashboardController.php
- app/Http/Controllers/Admin/FarmerController.php
- app/Http/Controllers/Admin/IncomeLossReviewController.php
- app/Http/Controllers/Admin/InfoMaterialController.php
- app/Http/Controllers/Admin/ReportController.php
- app/Http/Controllers/Farmer/AssistanceController.php
- app/Http/Requests/Admin/ReviewLossRequest.php
- app/Http/Requests/Admin/SaveMaterialRequest.php
- app/Models/AssociationMember.php
- app/Services/AuditLogService.php
- resources/views/admin/applications/index.blade.php
- resources/views/admin/assistance/index.blade.php
- resources/views/admin/associations/index.blade.php
- resources/views/admin/audit/index.blade.php
- resources/views/admin/dashboard.blade.php
- resources/views/admin/farmers/index.blade.php
- resources/views/admin/income-loss/index.blade.php
- resources/views/admin/materials/index.blade.php
- resources/views/admin/reports/index.blade.php
- resources/views/layouts/admin.blade.php
- routes/admin.php
- routes/modules/admin-assistance.php
- vite.config.js
- DA ADMIN DASHBOARD IMPLEMENTATION PLAN.md
- app/Http/Controllers/Admin/MonitoringController.php
- app/Http/Controllers/Admin/SubscriptionController.php
- app/Http/Requests/Admin/FilterAssociationsRequest.php
- app/Http/Requests/Admin/FilterFarmersRequest.php
- app/Http/Requests/Admin/FilterMaterialsRequest.php
- app/Http/Requests/Admin/FilterReviewsRequest.php
- app/Http/Requests/Admin/MonitoringFilterRequest.php
- app/Http/Requests/Admin/ReportFilterRequest.php
- app/Http/Requests/Admin/UpdateAssociationRequest.php
- app/Services/AdminOverviewService.php
- app/Services/AdminReportService.php
- app/Services/AgriculturalMonitoringService.php
- app/Services/EditVersion.php
- database/seeders/AdminDemoSeeder.php
- lang/ceb/admin.php
- lang/en/admin.php
- lang/fil/admin.php
- resources/css/admin.css
- resources/js/admin.js
- resources/views/admin/applications/show.blade.php
- resources/views/admin/assistance/case.blade.php
- resources/views/admin/assistance/form.blade.php
- resources/views/admin/assistance/queue.blade.php
- resources/views/admin/associations/form.blade.php
- resources/views/admin/associations/show.blade.php
- resources/views/admin/farmers/show.blade.php
- resources/views/admin/income-loss/show.blade.php
- resources/views/admin/materials/edit.blade.php
- resources/views/admin/monitoring/index.blade.php
- resources/views/admin/subscriptions/index.blade.php
- resources/views/components/admin/badge.blade.php
- resources/views/components/admin/bar-chart.blade.php
- resources/views/components/admin/confirm-dialog.blade.php
- resources/views/components/admin/empty.blade.php
- resources/views/components/admin/field.blade.php
- resources/views/components/admin/filters.blade.php
- resources/views/components/admin/icon.blade.php
- resources/views/components/admin/metric.blade.php
- resources/views/components/admin/page-header.blade.php
- resources/views/components/admin/pagination.blade.php
- resources/views/components/admin/table.blade.php
- resources/views/components/admin/version.blade.php
- routes/modules/admin-monitoring.php
- tests/Feature/AdminAssistanceTest.php
- tests/Feature/AdminAuditTest.php
- tests/Feature/AdminDashboardTest.php
- tests/Feature/AdminDemoTest.php
- tests/Feature/AdminMaterialsTest.php
- tests/Feature/AdminMonitoringTest.php
- tests/Feature/AdminPeopleTest.php
- tests/Feature/AdminReportTest.php
- tests/Feature/AdminShellTest.php
