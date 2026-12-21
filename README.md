# PalAI

A Laravel 12 and React 19 rice field journal. Notes persist in browser local storage, separate from Laravel's SQLite sessions and cache. Clearing site data removes notes.

## Local setup

Use PHP 8.2+ with SQLite, Composer and Node 22.12+.

```sh
composer install
cp -n .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci
npm run build
php artisan serve
```

Open http://127.0.0.1:8000. For live frontend edits run npm run dev in another terminal. Run php artisan test for backend checks and `node --test tests/js/*.test.js` for frontend checks.

## Project Structure

The main files for the journal and optional AI briefs are shown below.

```text
.
├── app/Http/Controllers/BriefController.php  # Validates notes and requests AI briefs
├── bootstrap/app.php                        # Laravel startup and routing
├── config/services.php                      # OpenAI key and model settings
├── database/migrations/                     # Users, sessions, cache and queue tables
├── public/index.php                         # HTTP entry point
├── resources/
│   ├── css/app.css                          # Journal styles
│   ├── js/
│   │   ├── app.jsx                          # React entry point
│   │   ├── journal/
│   │   │   ├── Journal.jsx                  # Observation form, counts and history
│   │   │   └── storage.js                   # Browser storage and record validation
│   │   └── briefs/
│   │       ├── Brief.jsx                    # Generate, retry and display a brief
│   │       └── requestBrief.js              # Send one observation to Laravel
│   └── views/welcome.blade.php              # React mount point and Vite assets
├── routes/web.php                           # GET / and rate-limited POST /brief
├── tests/Feature/BriefTest.php               # Brief validation, configuration and response tests
├── tests/js/                                # Storage and brief request tests
├── .env.example                             # Local environment template
├── composer.json                            # PHP dependencies and scripts
├── package.json                             # Frontend dependencies and scripts
└── vite.config.js                           # Frontend build configuration
```

## Optional AI briefs

Set OPENAI_API_KEY in .env and restart Laravel. OPENAI_MODEL defaults to gpt-4.1-mini. Clicking the brief button sends that observation text to OpenAI through Laravel and may incur charges. Review generated suggestions with a local agronomist. Briefs are temporary.

Keep this prototype local. The rate-limited AI route has no account authentication. Add access controls and usage limits before public deployment.
