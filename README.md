# PalAI

PalAI is a Laravel 12 and Blade application for rice farmers, association officers and administrators. It provides English, Filipino and Cebuano interfaces. See the [project structure](PalAI_Project_Structre_Plan.md) and [domain design](PALAI_DDD_Plan.md).

## Local setup

Use PHP 8.4.1 or later with GD, PDO MySQL and SQLite, Composer, Node 22.12+ and MySQL 8. Create an empty database named `palai` and grant the application account access. Configure the database and mail settings in `.env`. Use Laravel migrations for the schema. Keep database dumps outside the web root and version control.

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

Open http://127.0.0.1:8000. The public `/` route renders the landing page. Landing styles and scripts are isolated in `resources/css/landing.css` and `resources/js/landing.js`. In separate terminals run `php artisan queue:work` for photo assessments and `php artisan schedule:work` for subscription expiry. Use `npm run dev` for live asset updates. Set `APP_TIMEZONE` consistently across workers and the web process. New installations default to Asia/Manila in the example environment.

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

PHPUnit defaults to in-memory SQLite. The GitHub Actions workflow uses PHP 8.4 and also runs the suite against a disposable MySQL 8.4 service. Only use disposable test databases because database tests recreate tables.

Before real use, verify the inference and weather endpoints, arrange fluent-speaker and agronomist reviews, and finalize consent, retention and deletion rules. Configure HTTPS, secure cookies, production mail, debug off, monitored queue workers, a minute-by-minute scheduler and alerts for failed jobs and the `/up` health check. Back up MySQL, private files and the application key securely. Rehearse restoration and deployment rollback in staging with representative data before release.
