# PalAI

PalAI is a Laravel 12 and Blade application for rice farmers, association officers and administrators. It provides English, Filipino and Cebuano interfaces. See the [project structure](PalAI_Project_Structre_Plan.md) and [domain design](PALAI_DDD_Plan.md).

## Local setup

Use PHP 8.2+ with GD, PDO MySQL and SQLite, Composer, Node 22.12+ and MySQL 8. Create an empty database named `palai` and grant the application account access. Configure the database and mail settings in `.env`. Use Laravel migrations for the schema. Keep database dumps outside the web root and version control.

```sh
composer install
cp -n .env.example .env
# On a new installation only, generate the application key.
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
php artisan palai:admin admin@example.test
php artisan serve
```

Use the admin command once with your own email. It prompts for a password. For a separate local demo database, `php artisan db:seed --class=DemoSeeder` creates sample accounts and prints random passwords. Run the demo seeder once per database. Never regenerate an existing application key.

Open http://127.0.0.1:8000. In separate terminals run `php artisan queue:work` for photo assessments and `php artisan schedule:work` for subscription expiry. Use `npm run dev` for live asset updates. Set `APP_TIMEZONE` consistently across workers and the web process. New installations default to Asia/Manila in the example environment.

## Project structure

| Location | Responsibility |
| --- | --- |
| `app/Domain` | Framework-free Identity, Membership, Farming, CropHealth, Climate, Knowledge, Assistance, Billing and Oversight logic |
| `app/Models`, `database` | Eloquent records, transitions, migrations, factories and seeders |
| `app/Http`, `app/Policies` | Controllers, form validation, language and role middleware, ownership checks |
| `app/Services`, `app/Jobs`, `app/Notifications` | API clients, assessment processing, journal import, geometry, reports, billing, audit and notifications |
| `routes` | Shared and role entry points. Files in `routes/modules` inherit the matching area’s middleware and prefixes |
| `resources/views`, `resources/js`, `lang` | Blade layouts, map grid, journal import and translations |
| `tests` | Architecture, domain, feature and browser storage tests |

### Workflows

- Farmers self-register at `/register`. In `/farmer` they can request membership, record farm boundaries, plots and crop seasons, log inputs, expenses and harvests, request assessments, see weather and estimates, read materials, apply for assistance and submit loss evidence.
- Administrators use `/admin` to create associations and officer accounts, manage farmers, publish materials, open programs, review applications and losses, confirm payments and search audit history.
- Officers use `/association` to manage members, verify submitted farms, read active members’ records and request subscription periods. Active paid periods enable announcements and association reports. Farmers retain their own records after membership ends.
- Reports aggregate farm counts, expenses in centavos and harvest kilograms by current association municipality. Farms without a membership appear separately. CSV downloads are rate limited and audited. The municipality is an association grouping, not a geocoded farm location.

### Import an earlier browser journal

Use the original browser profile, protocol, hostname and port. For example, localhost and 127.0.0.1 have separate storage. Create plots and seasons, then open `/farmer/activities/import`. Match each field to a season. The import reads `palai.journal.v1`, keeps timestamps and growth stages and processes batches of up to 500. Retrying the same mapping skips matching notes. Clearing the local copy requires confirmation after successful import. The old React page and OpenAI brief endpoint have been retired.

### Integration settings

- Set `INFERENCE_URL` to the inference server base and `INFERENCE_TOKEN` to its bearer token. The worker sends a re-encoded JPEG in `image` to `POST /v1/classify`. It expects JSON with `label`, numeric `confidence` and `model_version`. Current labels are `healthy` and `leaf_blast`. Results below 0.80 are uncertain. Unknown labels fail and trigger retries. Validate the trained model’s classes and threshold before use.
- Keep `ADVISORIES_REVIEWED=false` until an agronomist approves every versioned guidance entry in all three languages. Missing guidance never falls back to another language.
- Set `WEATHER_URL` to a GET endpoint accepting `latitude` and `longitude` rounded to two decimals and returning `temperature_c` and ISO 8601 `observed_at`. `WEATHER_TOKEN` is optional. Results cache for 15 minutes with a last-known snapshot retained for one day. Confirm commercial licensing before rollout.
- Yield and expense estimates are historical means with a minimum of three harvested seasons per measure. Photos, loss evidence and material files use the local private disk. Configure PHP upload and POST limits to accept the documented 5 MB files.

## Verification and release

```sh
php artisan test
node --test tests/js/*.test.js
npm run build
vendor/bin/pint --test
```

PHPUnit defaults to in-memory SQLite. The GitHub Actions workflow also runs the suite against a disposable MySQL 8.4 service. Only use disposable test databases because database tests recreate tables.

Before real use, verify the inference and weather endpoints, arrange fluent-speaker and agronomist reviews, and finalize consent, retention and deletion rules. Configure HTTPS, secure cookies, production mail, debug off, monitored queue workers, a minute-by-minute scheduler and alerts for failed jobs and the `/up` health check. Back up MySQL, private files and the application key securely. Rehearse restoration and deployment rollback in staging with representative data before release.

## DA administrator dashboard

Sign in at `/login` with an administrator account. The overview links to the records behind the review queues and summary figures. The admin area supports English, Filipino and Cebuano.

- **Farmers** — Search by name, email or phone. Review memberships, farms, season totals and non-draft cases. Edit contact details and manage membership.
- **Associations** — Create and edit associations, review membership lists and register officers. Payment confirmation and cancellation live under Subscription payments.
- **Assistance** — Manage program dates and eligibility. Start reviews before deciding cases. Enter verified losses in pesos without thousands separators. Amounts above the claim require confirmation. Farmers receive the decision note. Approval does not record disbursement.
- **Information materials** — Save drafts, attach a PDF up to 5 MB, publish the saved version, archive or reopen. Reselect uploads after validation errors.
- **Agricultural monitoring** — Inspect current farm and crop figures, harvest trends, expenses, yield, loss causes and possible disease warnings. This internal view includes small groups.
- **Reports** — Apply filters before exporting production, assistance, income loss or membership reports. Use Download CSV or Print for an A4 landscape copy. The audit log records exports and administrative changes.

The admin interface loads only `resources/css/admin.css` and `resources/js/admin.js`. Build pages from the `x-admin.*` components. Use `x-admin.button` for every action: `primary` for the main action, `danger` for actions that reject or remove access, and the default for the rest. Add new text to `lang/en`, `lang/fil` and `lang/ceb` together. Navigation, filters, forms and reports also work without JavaScript.

When another administrator changes a record, compare the saved fields with your text before saving again. Case history records review starts and decisions. Only the latest review note is retained.

### How figures are calculated

Overview charts cover the last 12 months, including the current month so far. In Monitoring and Reports, the date range defaults to 1 January through today in Asia/Manila, inclusive. Declared area sums farms across statuses. Active area counts a plot once if it has an active season. Current status and the farm list are independent of the selected dates. The municipality table shows year-to-date harvest. Location follows the farmer’s current active association, so moving an association or changing membership can move earlier results. Different spellings can create separate rows.

Harvest and expense totals use their recording dates (`harvested_on` and `spent_on`). Average yield divides the full harvest of harvested seasons ending in the period by their combined plot area, counting the area once per season with harvest records. Warning counts cover distinct seasons with a completed assessment and warning advisory in the period. These are possible issues, not diagnoses.

Application reports use submission dates across all locations and exclude drafts and withdrawals. Loss reports use occurrence dates and exclude drafts. Claimed amounts cover all included reports. Verified amounts cover verified reports only. Membership reports show current counts.

For production and loss reports, fewer than three distinct farmers in a municipality means harvest and monetary figures are withheld, including the corresponding totals. Counts and area remain visible. Comparing date ranges or locations may reveal private information. Share only with authorized recipients.

### Tandag City associations

Run `php artisan db:seed --class=TandagAssociationSeeder` to add the 21 rice sector associations. It leaves existing associations unchanged, so it can be run again. Pins are approximate barangay positions from OpenStreetMap. An administrator can move a pin on the association's edit page.

### Farming guides

`php artisan db:seed --class=PhilippineGuideSeeder` downloads nine official rice guides from the Department of Agriculture (Caraga and PhilRice), publishes them with credit to the publisher, and archives the sample materials. It needs an internet connection and an administrator account. It refuses a file that differs from the checked version, and adds nothing twice. The PDFs stay in private storage, not in Git. Ask the publisher before using them for profit.

To upload PDFs up to 5 MB by hand, set `upload_max_filesize = 5M` and `post_max_size = 8M` in `php.ini`. PHP's default of 2 MB rejects larger files.

### Sample farmers

`php artisan db:seed --class=SampleFarmerSeeder` brings the Tandag City associations to 750 invented farmers, in groups of 250, with farms, harvests, loss reports, applications, programs and materials for the last 12 months. It works only in local or testing environments keeps existing sample farmers, and changes nothing once all 750 exist. Each of the 750 farmers has a distinct first name. They use fictional `firstname.lastname@gmail.com` addresses with Laravel mail notifications suppressed for matching sample contacts, `0900` numbers and random passwords that nobody knows. Sample officers and the sample reviewer use `@staff.palai.test`. Reports and CSV exports include sample records without a sample data label.

Before using real records, run `php artisan palai:remove-samples`. It lists what it will delete and asks for confirmation. It stops without changes when a real record depends on a sample record.

### Maps

Set `MAPBOX_ACCESS_TOKEN` to a public Mapbox token (`pk.`). Browsers can see this token, so restrict it to your website address in your Mapbox account. Without a token, pages show addresses instead of maps. Mapbox receives map positions and the viewer's IP address, never farmer names. Farm positions are not shown to administrators.

### Optional isolated local demonstration

Create an empty MySQL database named `palai_demo` first. Keep the main application on `palai`. Leave the legacy `palai_db` untouched. Use the existing application key. Clear cached configuration and verify that the Database line names `palai_demo` before migrating or seeding.

```sh
php artisan config:clear
npm run build
(
  export DB_CONNECTION=mysql DB_DATABASE=palai_demo DB_URL='' SESSION_COOKIE=palai_demo_session APP_URL=http://127.0.0.1:8199
  php artisan db:show
)
```

Once verified, run the following in the same project directory.

```sh
(
  set -e
  export DB_CONNECTION=mysql DB_DATABASE=palai_demo DB_URL='' SESSION_COOKIE=palai_demo_session APP_URL=http://127.0.0.1:8199
  php artisan migrate --seed
  php artisan db:seed --class=AdminDemoSeeder
  php artisan serve --no-reload --host=127.0.0.1 --port=8199
)
```

Open http://127.0.0.1:8199/login. The seeder prints random passwords once for `admin@example.test`, `association@example.test` and `farmer@example.test`. Store them privately. Testing environments only allow MySQL `palai_demo`. It stops if the demo administrator exists. To restart, run only the server command with the same exported variables. Demo files are stored under the private disk’s `demo/` directory. Keep the demo local.

For MySQL verification use only a disposable `palai_testing` database. Check its name with `DB_CONNECTION=mysql DB_DATABASE=palai_testing DB_URL='' php artisan db:show` before running `DB_CONNECTION=mysql DB_DATABASE=palai_testing DB_URL='' vendor/bin/phpunit`. The suite recreates tables.
