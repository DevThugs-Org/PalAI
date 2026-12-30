# Association President portal sprint progress

Date: 30 December 2026. Branch: `feature/association-president`.

## Delivered behavior

| Area | Before | After |
| --- | --- | --- |
| Workspace | Shared horizontal navigation | Association-only green/cream sidebar, responsive cards, tables, filters, badges, empty states and accessible browser confirmations |
| Dashboard | Three aggregate counts | Active members, separate membership/farm queues, farm totals, declared hectares, verification coverage, consented active seasons, premium/consent-gated recorded harvests, scoped audit activity and working shortcuts |
| Members | Unfiltered paginated list | Name/email/phone/membership-ID search, status filter, pagination preserving filters, detail page, membership timestamps, allowed domain transitions, confirmation and success messages |
| Farms | Submitted farms only | Search, all-status filters, member scope, detail pages, declared versus polygon-computed hectares, recorded SVG boundaries, plot/season information and review decisions |
| Farm review | Review without a browser-data snapshot | Snapshot checked while parent farm is locked; stale farm/plot data is rejected. Verification rechecks geometry containment and plot-area totals |
| Sharing | Active membership exposed detailed farming/financial records | Default-private membership permission, self-service farmer grant/withdrawal, auditable versioned purpose, automatic clearing on membership termination, no officer consent endpoint |
| Records | All active members' detailed records | Read-only records for active consenting members, organized by farm/plot/season, plus current association profile |
| Reports | All active members' expense and harvest CSV | Consent-scoped legacy CSV retained; date-filtered authorized production, harvest value, expense and net recorded income summaries; additional member/farm/hectare/financial summary CSV |
| Assistance | No association page | Read-only current/upcoming administrator-entered program information; no application decisions or beneficiary distribution claims |
| Subscription | Basic manual period form | Explained manual administrator-reviewed requests/history, provisional PHP 99 per verified enrolled hectare proposal, no payment charging or invented acreage |
| Announcements | Premium-gated message form | Preserved entitlement, longer message entry, confirmation and scoped recent send audit references |
| Language | Existing three locales | New portal strings in English, Filipino and Cebuano; fluent-speaker review remains recommended |

No new President-only privilege was introduced. Existing association officers retain their existing authority. Administrator association creation, officer provisioning, application/loss decisions and subscription confirmation remain in the administrator module.

## Interface refinement (30 December 2026, second pass)

- **Navigation and pages:** grouped sidebar with icons and queue counts, collapsible mobile menu, and redesigned dashboard, members, farms, records, reports, assistance, subscription and announcement pages. No official logo exists in the repository, so the existing "P" mark is kept.
- **Reports 403:** the generic page appeared because the demo subscription is pending and the premium policy denied access. The denial and its 403 status are unchanged; an officer of the association now sees an in-portal explanation with subscription status. Other users still get the standard denial, and CSV routes still deny.
- **Privacy fix:** crop seasons and draft-farm locations were visible without sharing permission. Both are now withheld, and the farmer consent text names them.
- **Analytics:** monthly harvest, harvest value and expenses, varieties and expense categories, all from consenting members' records and premium-gated.
- **Maps:** SVG drawn to scale from recorded boundaries and coordinates; labelled as not satellite or drone imagery.
- **Subscription:** amounts are entered and shown in pesos and stored as integer centavos.
- **Optional data:** `AssociationPortalShowcaseSeeder` adds 11 fictional farmers and 10 farms to the `[DEMO]` association. It is local/testing only, runs once, and activates nothing. Sharing stays off unless `PALAI_DEMO_SIMULATE_CONSENT=1` is set, which records simulated permission for 6 of the new fictional farmers only.

```powershell
$env:PALAI_DEMO_SIMULATE_CONSENT = '1'   # optional
& $palaiPhp artisan db:seed --class=AssociationPortalShowcaseSeeder
Remove-Item Env:PALAI_DEMO_SIMULATE_CONSENT
```

**Undecided:** whether a member/hectare export or announcements should be free. The repository plans define no free tier, so every CSV and announcement still requires an active subscription.

The verification figures below describe the first pass. The suite now has 36 tests.

## Consent and authorization contract

The additive nullable `association_members.records_shared_at` column is the current permission state. Its purpose is `association_records_v1`; grants/withdrawals are recorded in the existing append-only audit model with the farmer as actor and membership as subject. No parallel identity or authorization tables were created.

The farmer's explicit permission covers historical and current activities, inputs, expenses and harvest prices, plus inclusion in authorized reports/CSV. It does not authorize editing, assistance/loss evidence access or benefit distribution exports. Permission defaults to off for all existing memberships. Only the owning farmer with an active ordinary membership can change it. Suspension, leaving or rejection clears a prior grant; reactivation does not restore it.

Farm names, declared area and status remain available under existing membership boundaries. Crop seasons, and the location and boundary of draft farms, additionally require the sharing permission; submitting a farm for review makes its location visible to officers. Detailed records and production/financial aggregates use the additional sharing scope. Production analytics/report exports also retain premium requirements. Association requests additionally require an active officer membership and return private/no-store cache headers.

Withdrawing permission blocks subsequent server access; previously downloaded copies cannot be recalled. This limitation is shown in the farmer permission text.

## Database and preservation

Added and applied locally:

`database/migrations/2026_12_30_000001_add_record_sharing_to_association_members.php`

The migration adds one nullable timestamp. Existing migrations were not edited. No database wipe, import, migration reset or destructive operation was run against development MySQL. `palai_db.sql` was not imported. No dependencies, framework or frontend stack were replaced. Nothing was committed or pushed.

The working tree was clean before implementation. Source changes are scoped to the association workflows plus the minimum farmer sharing controls, shared report authorization, expense policy and layout asset hooks required to enforce them.

## Verification actually performed

- PHP executable: `C:laragoninphpphp-8.4.29-Win32-vs17-x64php.exe`, reporting PHP 8.4.29.
- Full PHPUnit suite: **30 tests, 603 assertions passed** on isolated SQLite `:memory:`. Includes existing farmer, DA assistance, crop-health, platform, domain and architecture regression tests.
- New tests exercise directory search/filtering/details, valid and invalid transitions, cross-association denial, default-private records and exports, farmer-only grants, withdrawal, suspension/reactivation, stale review rejection, farm return/verification, date filters, premium denial, localized/empty pages, summary CSV and synthetic seeder idempotence.
- Existing workflow tests were updated to explicitly grant farmer permission and submit the new farm snapshot. Existing isolation/security assertions were retained.
- PHP 8.4's SQLite extension was initially disabled; tests were rerun successfully with command-local `-d extension=pdo_sqlite`. The PHP installation configuration was not edited.
- `npm run build`: passed with association CSS emitted as its own Vite entry.
- JavaScript storage tests: **3 passed**.
- Pint for changed PHP files: passed after formatting.
- Route registration and `git diff --check`: passed.
- Headless Chrome inspected dashboard, members, farm detail and reports at **1440px** and **390px** viewport widths. No page-level horizontal overflow; farm SVG rendered a polygon; two native review confirmation dialogs were exercised and cancelled; no uncaught JavaScript errors.
- Browser inspection used static HTML rendered from isolated synthetic SQLite fixtures. It was not a live authenticated browser end-to-end test against development MySQL.
- Local MySQL: additive migration applied; consent column, dashboard queries and sharing-scope query smoke-tested. Premium MySQL report smoke test was skipped because the demo subscription intentionally remains pending. Full database regression tests were executed on SQLite, not local MySQL.

## Demonstration setup

The local database had no active officer account. The explicitly synthetic, local/testing-only `AssociationPortalDemoSeeder` was tested and run once. It created `[DEMO] PalAI Rice Growers`, sample farms/plots/seasons, a pending membership, sample expense/harvest records, a pending subscription and these demo accounts:

| Account | Role |
| --- | --- |
| `portal.officer@example.test` | Association officer |
| `portal.farmer@example.test` | Farmer with sample records |
| `portal.applicant@example.test` | Farmer with pending membership |
| `portal.admin@example.test` | Synthetic administrator for confirmation demonstrations |

The generated password was printed once in the development session and is not stored in this document. The seeder refuses email collisions and leaves an existing demo workspace/passwords unchanged. No existing records were overwritten. No sharing was pre-granted and no subscription was activated automatically. The portal visibly labels the workspace as synthetic.

Start the app using the correct PHP installation:

```powershell
$palaiPhp = 'C:laragoninphpphp-8.4.29-Win32-vs17-x64php.exe'
& $palaiPhp artisan serve
```

Open `http://127.0.0.1:8000`.

Suggested coach demonstration:

1. Sign in as the demo officer. Show the real database-backed dashboard, pending actions, member search/filtering and member details.
2. Open the submitted `[DEMO] North Rice Field`. Compare declared hectares to polygon-computed hectares. Verify it or return it with a reason. Only currently submitted farms can be reviewed.
3. Show that association Records is initially empty because the sample farmer has not granted permission.
4. Sign in as the demo farmer. In Profile, read the sharing scope and explicitly allow sharing with the demo association.
5. Sign in as the demo administrator. In Associations, confirm only the `[DEMO] Manual period` request for `[DEMO] PalAI Rice Growers`. This exercises the existing manual confirmation; it does not charge money.
6. Return to the officer portal. Show the authorized farming records, recorded production and date-filtered reports. Download both CSV variants.
7. Sign in as the farmer and withdraw sharing. Return as officer to demonstrate that individual financial records and their report contributions disappear.
8. Show assistance information and the announcement entitlement behavior without representing application approval as benefit delivery.

Optional seeder command for another local checkout (not needed again on this machine):

```powershell
& $palaiPhp artisan db:seed --class=AssociationPortalDemoSeeder
```

Safe test command in a separate PowerShell session:

```powershell
$palaiPhp = 'C:laragoninphpphp-8.4.29-Win32-vs17-x64php.exe'
$env:APP_ENV = 'testing'
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = ':memory:'
$env:DB_URL = ''
$env:CACHE_STORE = 'array'
$env:SESSION_DRIVER = 'array'
$env:QUEUE_CONNECTION = 'sync'
$env:BCRYPT_ROUNDS = '4'
& $palaiPhp -d extension=pdo_sqlite vendor/phpunit/phpunit/phpunit --do-not-cache-result
```

Do not point database-refresh tests at `palai`. The existing CI disposable MySQL database remains supported by the new tests.

## Partial features and team dependencies

- **President designation:** still generic officer authority. President/officer distinctions and tenure require an agreed team model.
- **Verified hectares:** farm status is stored, not a separate immutable verified-area/enrolment snapshot. Declared and computed values are labelled accurately. No verified hectare is invented for billing.
- **Shared farming issue:** the existing farmer `Farm::addPlot()` can add plots after verification without resetting farm status, and permits additions while submitted. Snapshot checks protect the review decision from changes after the form was opened, but do not repair subsequent shared-module mutations. Coordinate a focused farming-domain change before treating farm status as a durable acreage certification. This sprint did not alter that teammate-owned logic.
- **Finance:** harvest value is quantity times recorded price; net recorded income subtracts recorded expenses. It is not audited profit or DA-verified loss compensation. Consolidated claimed/verified losses and evidence access remain pending a separate permission contract.
- **Exports:** summary and legacy CSV work. PDF/XLSX and beneficiary exports remain pending. No incompatible packages were added.
- **Assisted encoding:** deliberately not enabled; it still needs delegated write permissions, attribution and validation rules beyond this read-only sharing grant.
- **Billing:** authoritative plans, verified enrolled hectares, invoices, payment ledger, renewal reminders and real payment integration remain pending. PHP 99/ha is provisional.
- **Announcements:** sending still requires premium, conflicting with any proposed free announcement tier. A team decision is needed before changing entitlements. History shows audit send references, not an editable announcement archive or delivery guarantee.
- **Assistance:** read-only official program coordination works; no DA approvals, benefit distribution records or unauthorized application details were added.
- **Historical access:** sharing intentionally covers the farmer's historical/current records while membership and permission are active, as disclosed. Historical association attribution and retention/deletion policies still require agreement.

Recommended next work: coordinate farm verification invalidation and verified-area snapshots; confirm officer/President and retention rules; implement delegated encoding; then finalize plans/enrolment/billing and approved export formats.

## Source file inventory

### Created

- `app/Http/Controllers/Association/AssistanceController.php`
- `app/Http/Controllers/Farmer/RecordSharingController.php`
- `app/Http/Middleware/EnsureAssociationOfficer.php`
- `app/Http/Requests/Association/PortalFilterRequest.php`
- `app/Http/Requests/Farmer/ShareAssociationRecordsRequest.php`
- `app/Services/AssociationPortalService.php`
- `database/migrations/2026_12_30_000001_add_record_sharing_to_association_members.php`
- `database/seeders/AssociationPortalDemoSeeder.php`
- `docs/association-president-sprint.md`
- `lang/ceb/portal.php`
- `lang/en/portal.php`
- `lang/fil/portal.php`
- `resources/css/association.css`
- `resources/views/association/assistance/index.blade.php`
- `resources/views/association/farms/show.blade.php`
- `resources/views/association/members/show.blade.php`
- `resources/views/components/association/member-actions.blade.php`
- `resources/views/components/association/status.blade.php`
- `tests/Feature/AssociationPortalTest.php`

### Modified

- `app/Http/Controllers/Association/AnnouncementController.php`
- `app/Http/Controllers/Association/DashboardController.php`
- `app/Http/Controllers/Association/FarmReviewController.php`
- `app/Http/Controllers/Association/MemberController.php`
- `app/Http/Controllers/Association/RecordController.php`
- `app/Http/Controllers/Association/ReportController.php`
- `app/Http/Controllers/Association/SubscriptionController.php`
- `app/Http/Requests/Association/ReviewFarmRequest.php`
- `app/Models/AssociationMember.php`
- `app/Policies/ExpensePolicy.php`
- `app/Services/AuditLogService.php`
- `app/Services/ReportService.php`
- `bootstrap/app.php`
- `resources/js/app.js`
- `resources/views/association/announcements/index.blade.php`
- `resources/views/association/dashboard.blade.php`
- `resources/views/association/farms/index.blade.php`
- `resources/views/association/members/index.blade.php`
- `resources/views/association/records/index.blade.php`
- `resources/views/association/reports/index.blade.php`
- `resources/views/association/subscription/index.blade.php`
- `resources/views/farmer/profile/index.blade.php`
- `resources/views/layouts/association.blade.php`
- `resources/views/layouts/base.blade.php`
- `routes/association.php`
- `routes/farmer.php`
- `routes/modules/association-farming.php`
- `tests/Feature/FarmingTest.php`
- `tests/Feature/PlatformTest.php`
- `vite.config.js`

## Geographic map and prototype workspace

### Map

Leaflet 1.9.4 is bundled by Vite (`resources/js/association-map.js`) and used on the dashboard, Farm Monitoring, farm details and verification, member profiles and Reports. `AssociationPortalService::mapFeatures()` is the only source of map data. It removes withheld draft locations on the server and adds crop seasons only for members who share records. Each map loads at most the 300 newest farms.

| Layer | Source |
| --- | --- |
| Satellite (default) | MapTiler `satellite-v2` tiles |
| Hybrid | MapTiler `hybrid-v4` map |
| Street | OpenStreetMap, also the backup when imagery fails |

The browser reads zoom limits and attribution from MapTiler's TileJSON before requesting tiles, which also reveals a refused key. If one layer fails, the map says so and switches to another. If all fail, the page returns to the local boundary drawing and offers "Try again".

Farm card previews are small Leaflet maps built from the same page data and tiles, loaded as they scroll into view. MapTiler's Static Maps API is not used because it needs a paid plan. A withheld farm has no map data, so it has no preview.

Tile requests send the site origin and tile coordinates, so the provider can tell which area is viewed. Names, boundaries and page addresses are not sent.

| Setting | Purpose |
| --- | --- |
| `MAP_PROVIDER` | `maptiler`, or `custom` for another provider's template. |
| `MAP_DEFAULT_LAYER` | `satellite`, `hybrid` or `street`. |
| `MAP_SATELLITE_KEY` | The provider's browser key. Visitors can see it, so restrict it to the site's address. |
| `MAP_SATELLITE_URL`, `MAP_SATELLITE_ATTRIBUTION`, `MAP_SATELLITE_MAX_ZOOM` | Used only with `custom`. |
| `MAP_STREET_URL`, `MAP_STREET_ATTRIBUTION`, `MAP_STREET_MAX_ZOOM` | Street layer. Defaults to OpenStreetMap. |

Run `php artisan config:clear` after changing `.env`. The MapTiler key must allow the address in the browser bar, for example both `127.0.0.1` and `localhost`.

MapTiler's free plan is for prototypes, research and non-commercial use, needs its logo on the map, and pauses when the monthly quota runs out. Move to a paid plan before launch. Its [terms](https://www.maptiler.com/terms/cloud/) allow tracing only for non-commercial use or OpenStreetMap, so do not digitize farms from this imagery without checking the plan. OpenStreetMap's public tiles also have a [usage policy](https://operations.osmfoundation.org/policies/tiles/).

### Prototype field outlines

`database/seeders/data/bukid-likha-fields.json` holds 34 field outlines from [Fields of The World](https://source.coop/ftw/global-data/predictions/vectors) (Taylor Geospatial and Microsoft AI for Good Research Lab, CC BY 4.0). They were machine-made from Sentinel-2 images. We removed holes, straightened pixel steps, pulled each outline in by 6 m, left out fields touching roads, waterways or buildings mapped in OpenStreetMap, and split six larger fields into two plots. Keep the credit under the map.

They are illustrative. They are not cadastral parcels, and the farm and farmer names attached to them are fictional.

PalAI's boundary rule accepts one closed polygon per farm, so MultiPolygon farms cannot be recorded.

### Prototype workspace

`php artisan db:seed --class=AssociationPrototypeSeeder` creates one fictional association in Butuan City: 30 members, 34 farms, 40 plots and about 150 crop seasons. It runs once and never edits existing rows.

`php artisan db:seed --class=AssociationPrototypeGeometrySeeder` moves an older copy onto the current outlines in one transaction. It changes only that association's simulated farms, scales crop quantities and costs with plot area, and updates the price of the unconfirmed simulated request. Statuses, reviews, consent and dates stay. A second run changes nothing.

Both refuse to run outside a local or testing environment or on a remote database host.

`associations.contact` starts with "Prototype workspace", which turns on the header label, the printed notice and "simulated" in CSV file names. Do not remove it. Assistance programs are shared by the whole system, so the three examples carry "(simulated)" in their names.

To unlock reports, sign in as the prototype administrator, open Associations and choose Confirm payment on the pending "Digital Farm Twin, dry season" request. No seeder activates it.

Wet and dry labels come from the planting date (wet: March 16 to September 15). Estimated harvest is planting plus 115 days. Neither is a stored field.


## Final independent review addendum

See [the final review](association-president-final-review.md) for current findings and validation. AssociationPrototypeGeometrySeeder rewrites existing synthetic records and now requires explicit PALAI_DEMO_UPDATE_GEOMETRY=1 in addition to environment/localhost guards. Back up the synthetic database before an intentional rewrite and unset the flag afterward. Do not use it on real farming records. No MySQL data was changed during this review.
