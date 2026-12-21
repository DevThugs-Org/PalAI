# PalAI Modules Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Separate journal storage, journal UI and optional AI briefs into independently testable modules.

**Architecture:** Keep resources/js/app.jsx as the React entry point. Extract existing behavior into feature folders under resources/js. Retain Laravel's existing BriefController, web routes, configuration, migrations, Blade view and Vite setup.

**Tech Stack:** Laravel 12, React 19, SQLite, Vite, Node test runner and PHPUnit.

**Spec:** [README Project Structure](../../../README.md#project-structure)

## Global Constraints

Use PHP 8.2+ with SQLite, Composer and Node 22.12+. Keep notes in browser storage and briefs in memory. Only send the selected note on explicit request. Keep the API key on the server. Use fake AI responses during verification.

## Review Focus

- Existing notes survive the change.
- Malformed stored records cannot crash rendering or be silently overwritten.
- A failed save preserves the draft.
- Missing credentials leave the journal usable.
- Provider failures allow retry without losing notes.

### Task 1 — Journal storage

- [x] Run php artisan test and npm run build to establish the baseline.
- [x] Create tests/js/storage.test.js using node:test and a fake Storage object. Assert round-trip equality for legacy entries, empty results for a missing key, rejection of malformed JSON and invalid records, and propagation of write failures.
- [x] Run node --test tests/js/storage.test.js and confirm the missing module fails.
- [x] Create resources/js/journal/storage.js exporting loadEntries(storage) and saveEntries(storage, entries). Preserve palai.journal.v1 and the field, stage, note and numeric time properties. Throw on invalid data.
- [x] Rerun the storage tests and verify all pass.

### Task 2 — AI briefs

- [x] Extend tests/Feature/BriefTest.php with Http::fake cases for empty provider content (502), connection failure (503) and a sixth request within a minute (429). Verify existing 422, 503 and successful response cases with php artisan test --filter=BriefTest.
- [x] Create tests/js/brief.test.js with a fake fetch. Assert POST /brief sends only {note} with CSRF protection, returns the brief string and rejects unsuccessful responses. Run node --test tests/js/brief.test.js to confirm the missing import.
- [x] Create resources/js/briefs/requestBrief.js exporting async requestBrief(note, csrfToken, fetchImpl = fetch). Move the existing Brief component into resources/js/briefs/Brief.jsx and call the helper. Import Brief in app.jsx. Preserve loading, retry and temporary results.
- [x] Rerun both suites. Confirm a simulated 503 followed by success enables retry and displays the returned brief.

### Task 3 — Journal UI and integration

- [x] Reproduce the current render failure with a stored JSON object instead of an array in an isolated browser profile.
- [x] Move Journal into resources/js/journal/Journal.jsx with an enabled boolean prop. Use Task 1 storage functions and Task 2 Brief. Disable saving on unreadable data and show an explanation. Clear drafts only after successful writes.
- [x] Update resources/js/app.jsx to mount Journal with the Blade enable flag. Keep the existing stylesheet and form layout.
- [x] In an isolated browser verify corrupt data remains untouched, a failed write preserves input, and two observations for one field show correct counts after reload. Verify disabled AI hides brief controls and reloading clears generated briefs.
- [x] Update README.md with the extracted files. Run node --test tests/js/*.test.js, php artisan test and npm run build. Expect all checks to pass.
