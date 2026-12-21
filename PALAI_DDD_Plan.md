# PalAI Domain-Driven Design Plan

This plan covers the domain design, business rules and build order. The companion document, [PalAI_Project_Structre_Plan.md](PalAI_Project_Structre_Plan.md), shows where each file goes.

## 1. Current state and goal

| | Now | Goal |
|---|---|---|
| Users | No accounts | Farmers, associations and admins |
| Records | Notes in browser storage (`palai.journal.v1`) | Farm records in MySQL 8 |
| AI | Text briefs through OpenAI at `POST /brief` | Rice disease assessment through PalAI's own model |
| Interface | One React page | Blade pages for each role, in English, Filipino and Cebuano |
| Tables | Users, sessions, cache, jobs | Tables for every context in section 3 |

### Decisions

1. Keep the standard Laravel layout and add `app/Domain/<Context>/` for framework-free business rules.
2. Keep the React journal until farm activities replace it. Offer an import, then retire it.
3. Run the disease model as a separate inference API, called from a queued job.
4. Use MySQL 8, store boundaries as GeoJSON, and run tests on in-memory SQLite.

## 2. Glossary

Use these terms in code, screens and conversations.

| Term | Meaning |
|---|---|
| Farmer | A user who owns farm records |
| Association | A farmer organization that reviews its members' farms |
| Officer | A user who acts for an association |
| Farm | Land managed by one farmer, with a location and total area |
| Plot | A bounded part of one farm |
| Crop season | One planting cycle on one plot |
| Activity | Dated work or an observation during a season |
| Input record | Seed, fertilizer, pesticide or another material used in an activity |
| Assessment | A model's result for one leaf photo; not a confirmed diagnosis |
| Advisory | Reviewed guidance linked to an assessment |
| Program | Assistance offered to farmers for a limited period |
| Application | One farmer's request to join one program |
| Loss report | A farmer's claim of lost income, with a cause and an amount |
| Subscription | One paid period of service for an association |

## 3. Bounded contexts

Each model and service has exactly one owner.

| Context | Purpose | Models | Services |
|---|---|---|---|
| Identity | Accounts, roles, language | User, Role | none |
| Membership | Associations and who belongs to them | Association, AssociationMember | none |
| Farming | Land, seasons and farm records | Farm, FarmPlot, CropSeason, FarmActivity, InputRecord, Expense, Harvest | GeoService |
| CropHealth | Disease assessment and guidance | DiseaseAssessment, Advisory | DiseaseAssessmentService |
| Climate | Weather and farm forecasts | none | WeatherService, ForecastService |
| Knowledge | Learning materials | InfoMaterial | none |
| Assistance | Programs, applications, losses | AssistanceProgram, AssistanceApplication, IncomeLossReport | none |
| Billing | Association subscriptions | Subscription | SubscriptionBillingService |
| Oversight | Audit trail and reports | AuditLog | AuditLogService, ReportService |

Farming and CropHealth are the core of the product and deserve the most design effort. Identity, Knowledge and Billing should stay simple.

### How contexts relate

| Context | Uses | For |
|---|---|---|
| Membership | Identity | Linking users to associations |
| Farming | Identity, Membership | Ownership and officer review |
| CropHealth | Farming | Season being assessed |
| Climate | Farming | Farm location and past harvests |
| Assistance | Identity, Farming | Applicant and affected season |
| Billing | Membership | Subscribing association |
| Oversight | All | Audit events and read-only reports |

Dependencies follow this table only. For example, Farming must not know about Assistance.

## 4. Layer rules

| Layer | Location | Does | Must not |
|---|---|---|---|
| HTTP | `app/Http` | Authorize, validate, call a model or service, return a view | Contain business rules |
| Services | `app/Services` | Coordinate multi-step work, own transactions, call external systems | Read the request or return views |
| Models | `app/Models` | Persistence, relationships, enum casts, state-changing methods | Call external APIs |
| Domain | `app/Domain` | Enums, value objects, rules, events, contracts | Import `App\Models`, `App\Http`, `App\Services` or `Illuminate` |

- **State changes use named model methods**, such as `$application->approve($reviewerId)`. The method checks the Domain enum's `canTransitionTo()`, saves, and dispatches an event in one transaction. Controllers never assign a status directly.
- **Do not wrap Eloquent in repositories.** Contracts exist only for external systems: `DiseaseClassifier` and `WeatherProvider`.
- **Contexts refer to each other by ID.** Eloquent relationships across contexts are for reading only.
- **Domain events are plain objects** carrying IDs and scalar values, never models.
- **Create Domain classes only for real rules.** Knowledge, for example, needs just a status enum.

`AppServiceProvider` binds the contracts to their HTTP clients. It also registers `AuditLogService` as the listener for the `AuditableEvent` interface, so audited events are recorded in the same transaction as the change.

## 5. Aggregates and rules

An aggregate is a group of records changed together through its root.

| Root | Contains | Rules |
|---|---|---|
| User | none | Has exactly one role. Email is unique. |
| Association | AssociationMember | A farmer has at most one active membership. Only an officer of that association or an admin can approve members. |
| Farm | FarmPlot | Belongs to one farmer. Total plot area cannot exceed farm area. Changing the area or boundary of a verified farm returns it to `draft`. |
| CropSeason | FarmActivity, InputRecord, Expense, Harvest | A plot has at most one active season. Harvests fall within the season and not in the future. Quantities and amounts are positive. |
| DiseaseAssessment | Advisory | Results are written once. A retry is allowed only after failure. |
| InfoMaterial | none | Farmers see published materials only. |
| AssistanceProgram | none | The closing date is not before the opening date. |
| AssistanceApplication | none | One per farmer and program. Submitted only while the program is open. |
| IncomeLossReport | none | Refers to a season owned by the reporting farmer. |
| Subscription | none | Periods for one association cannot overlap. |
| AuditLog | none | Append-only. |

Farmers can edit applications and loss reports only in `draft` or, for loss reports, `returned`.

**Enforcing one active season:** `FarmPlot::startSeason()` locks the plot row, checks for an active season, then saves in the same transaction. Membership and subscription overlap checks follow the same pattern, locking the user or association row.

### Value objects

| Context | Object | Protects |
|---|---|---|
| Farming | `Money` | Integer centavos; no floating-point amounts |
| Farming | `Area` | Positive hectares |
| Farming | `Boundary` | Valid, closed GeoJSON polygon |
| CropHealth | `Confidence` | Value from 0 to 1 and the "uncertain" threshold |
| CropHealth | `ClassificationResult` | Label, confidence and model version together |

Billing and Assistance store plain integer centavos rather than depending on Farming's `Money`. If they later need money calculations, move `Money` to `app/Domain/Shared`.

## 6. State machines

Transitions not listed are rejected.

| Record | Transitions |
|---|---|
| Farm | `draft → submitted`; `submitted → verified, returned`; `returned → submitted`; `verified → draft` |
| Membership | `pending → active, rejected`; `rejected → pending`; `active → suspended, left`; `suspended → active, left` |
| Crop season | `planned → active, cancelled`; `active → harvested, abandoned` |
| Assessment | `queued → processing`; `processing → completed, failed`; `failed → queued` |
| Material | `draft → published`; `published → archived`; `archived → draft` |
| Application | `draft → submitted`; `submitted → under_review, withdrawn`; `under_review → approved, rejected`; `withdrawn → draft` |
| Loss report | `draft → submitted`; `submitted → under_review`; `under_review → verified, rejected, returned`; `returned → submitted` |
| Subscription | `pending → active, cancelled`; `active → expired, cancelled` |

## 7. Key flows

### Disease assessment

1. The farmer selects a season and uploads a JPEG, PNG or WebP photo.
2. The server validates and re-encodes it to remove location metadata, then stores it on the private disk under a random name.
3. `DiseaseAssessmentService` creates a `queued` assessment and dispatches `ProcessDiseaseAssessment` after commit.
4. The job marks it `processing` and calls `DiseaseClassifier`.
5. The service stores the label, confidence and model version, marks it `completed`, and creates the advisory.
6. The result page shows the result, advisory and AI disclaimer.

- **Low confidence:** show "Uncertain. Consult an agronomist" and no disease-specific advice.
- **API failure:** retry with increasing delays, then mark `failed` and offer a manual retry. The photo is kept.
- **Repeated jobs:** a job for a completed assessment exits without changes.
- **Advice text:** comes from versioned language files reviewed by an agronomist, not generated by the model.

Proposed inference contract:

```http
POST /v1/classify
Authorization: Bearer <service token>
Content-Type: multipart/form-data   (field: image)

200 {"label": "leaf_blast", "confidence": 0.91, "model_version": "2026.12.1"}
```

The label list must match the trained model's classes, including `healthy`. An unknown label is treated as a failure.

### Farm review

The farmer submits a farm. An officer of the farmer's active association verifies it, or returns it with a reason. Farmers can keep records before verification.

### Assistance application

The farmer drafts and submits an application while the program is open. An admin starts the review, then approves or rejects it with a reason. The farmer is notified. Tracking the release of money or goods is outside this plan.

### Loss report

The farmer reports the season, cause, date, estimated amount and evidence. An admin verifies, rejects or returns it with a reason. The original claimed amount is kept separately from the verified amount.

### Subscription

1. An officer requests a period and enters a payment reference, creating a `pending` subscription.
2. An admin checks the payment and activates it.
3. A daily scheduled command expires finished periods.

Renewal creates a new subscription, which preserves history. An expired subscription never blocks farmers from their own records.

### Journal import

1. In the browser that holds the notes, the farmer signs in and opens the import page.
2. The page reads `palai.journal.v1` using the existing `loadEntries`.
3. The farmer matches each field name to a plot season.
4. The server saves each note as an `observation` activity, keeping its time and growth stage.
5. The page reports what was saved and offers to clear the local notes. Nothing is deleted automatically.

A unique import key prevents duplicates if the import is repeated.

> **Important:** browser storage belongs to one web address. Notes saved at `127.0.0.1:8000` cannot be read from a production domain or even from `localhost:8000`. If real users have notes at another address, add a file export to the old journal before moving.

## 8. Data model

All tables have `id` and timestamps. Foreign keys restrict deletion unless stated. Statuses are strings cast to Domain enums.

| Table | Key columns | Constraints and indexes |
|---|---|---|
| `roles` | name | unique `name` |
| `users` (extend) | role_id, phone, locale | index `role_id` |
| `associations` | name, municipality, province, contact details | unique `name, municipality, province` |
| `association_members` | association_id, user_id, position (`member`, `officer`), status, joined_at | unique `association_id, user_id`; index `user_id, status` |
| `farms` | user_id, name, area_ha, latitude, longitude, boundary (JSON), status, reviewed_by, review_note | index `user_id, status` |
| `farm_plots` | farm_id, name, area_ha, boundary (JSON) | unique `farm_id, name` |
| `crop_seasons` | farm_plot_id, variety, planted_on, ended_on, status | index `farm_plot_id, status` |
| `farm_activities` | crop_season_id, type, growth_stage, performed_at, notes, import_key | unique `crop_season_id, import_key`; index `crop_season_id, performed_at` |
| `input_records` | farm_activity_id, category, name, quantity, unit | cascade with activity |
| `expenses` | crop_season_id, category, amount_centavos, spent_on, description | index `crop_season_id, spent_on` |
| `harvests` | crop_season_id, harvested_on, quantity_kg, price_per_kg_centavos | index `crop_season_id, harvested_on` |
| `disease_assessments` | crop_season_id, requested_by, image_path, status, label, confidence, model_version, failure_reason, completed_at | index `crop_season_id, created_at`; index `status` |
| `advisories` | disease_assessment_id, template_key, template_version, severity | unique `disease_assessment_id` |
| `info_materials` | author_id, title, category, locale, body, file_path, status, published_at | index `status, locale, category` |
| `assistance_programs` | name, description, eligibility, opens_on, closes_on | index `opens_on, closes_on` |
| `assistance_applications` | assistance_program_id, user_id, details (JSON), status, submitted_at, reviewed_by, review_note | unique `assistance_program_id, user_id`; index `status` |
| `income_loss_reports` | user_id, crop_season_id, cause, occurred_on, claimed_centavos, verified_centavos, evidence_path, status, reviewed_by, review_note | index `user_id, status`; index `status` |
| `subscriptions` | association_id, plan, price_centavos, starts_on, ends_on, payment_reference, confirmed_by, status | unique `payment_reference`; index `association_id, status` |
| `audit_logs` | actor_id (nullable), action, subject_type, subject_id, context (JSON), created_at | index `subject_type, subject_id`; index `actor_id, created_at` |
| `notifications` | Laravel's standard table | Laravel's standard indexes |

- Use decimals for area and quantity, and big integers for centavos.
- `GeoService` calculates area and containment in PHP, so results are the same on MySQL and SQLite.
- The import key combines the original field name and timestamp. It is null for ordinary activities.
- Announcements use Laravel notifications, one per member, sharing an announcement ID. The audit log keeps the sending history.

## 9. Security and privacy

- **Two checks:** role middleware protects each area, and policies protect each record. A role alone never grants access to a farm.
- **Association access:** officers see farms only through active memberships in their own association. Access ends when membership does.
- **Accounts:** only farmers can self-register. Admins create officer accounts. Role is never mass assignable.
- **Files:** store photos and evidence privately and serve them through authorized routes. Limit type, size and dimensions.
- **Locations:** exact boundaries are visible only to the farmer, their officers and admins. Reports use municipality-level totals.
- **External services:** the weather provider receives rounded coordinates and no identity. The inference API receives only the photo.
- **Limits:** throttle login, uploads and exports.
- **Audit:** record sign-ins, membership and role changes, reviews, billing changes and exports. Never log passwords, tokens or full documents.
- **Data privacy:** PalAI will hold personal and financial records. Set consent, retention and deletion rules under the Philippine Data Privacy Act before real farmers use it.

## 10. Build phases

Each phase ends with working software, and `php artisan test` and `npm run build` must pass. Run `node --test tests/js/*.test.js` while JavaScript tests exist.

### Phase 0: Foundation

- [ ] Commit the current project as a baseline; the repository has no commits yet.
- [ ] Configure MySQL 8 in `.env.example` and add a MySQL test run to catch differences from SQLite.
- [ ] Add empty route files for authentication and each role.
- [ ] Add an architecture test that rejects forbidden imports in `app/Domain`.

**Done when:** migrations run on MySQL and SQLite, and the journal still works.

### Phase 1: Identity and oversight

- [ ] Add roles, user columns, seeders, and login, registration and password reset.
- [ ] Add `EnsureRole`, `SetLocale` and the three layouts, then load the role routes in `bootstrap/app.php`.
- [ ] Add `AuditLogService` and the `AuditableEvent` listener.

**Tests:** each role is blocked from the other areas; language persists; audit logs cannot be changed.
**Done when:** each role can sign in and see its own dashboard.

### Phase 2: Membership

- [ ] Build association management for admins and member management for officers.
- [ ] Add membership states and `AssociationPolicy`.

**Tests:** all membership transitions; an officer cannot see another association.
**Done when:** a farmer can join, be approved and leave.

### Phase 3: Farming

- [ ] Build farms, plots, maps, `GeoService`, `FarmPolicy` and farm review.
- [ ] Build seasons, activities, inputs, expenses and harvests.

**Tests:** area limits, one active season, harvest dates, centavo calculations, access after membership ends.
**Done when:** a farmer can record a full season and an officer can review the farm.

### Phase 4: Journal retirement

- [ ] Build and test the import page.
- [ ] Remove the React journal, `/brief`, their tests, React packages and OpenAI settings.
- [ ] Keep `storage.js` and its test until the import period ends.
- [ ] Update `README.md`.

**Tests:** repeated import, invalid notes, failed saves, importing into another farmer's season.
**Done when:** imported notes match the originals and React is gone.

### Phase 5: Crop health

- [ ] Add the classifier contract, a fake for tests, and the HTTP client.
- [ ] Add upload, queued processing, results and agronomist-reviewed advisories.

**Tests:** success, low confidence, unknown label, timeout, retry, repeated job, private photo access.
**Done when:** the full flow works against the real inference API.

### Phase 6: Climate

- [ ] Add the weather client with caching and a "last updated" time.
- [ ] Add yield and expense estimates from past seasons.

**Tests:** provider failure shows cached data; too little history shows no estimate.
**Done when:** every forecast states its basis and limits.

### Phase 7: Knowledge and assistance

- [ ] Build materials, programs, applications and loss reports.
- [ ] Add admin reviews, policies and notifications.

**Tests:** closed programs, duplicate applications, edits after submission, access to evidence.
**Done when:** both review flows work from draft to decision.

### Phase 8: Billing, announcements and reports

- [ ] Build subscriptions, payment confirmation and scheduled expiry.
- [ ] Build announcements and the reports for each role.

**Tests:** overlapping periods, duplicate references, expiry, report totals, association boundaries.
**Done when:** report totals match the source records.

### Phase 9: Release

- [ ] Complete security and privacy reviews.
- [ ] Test slow pages with realistic data and add missing indexes.
- [ ] Have fluent speakers review the Filipino and Cebuano text.
- [ ] Set up queue workers, the scheduler, backups and monitoring, and test a restore.

**Done when:** a staging release and rollback both succeed.

Phases 5 to 8 can be reordered. Each depends on phases 1 to 3, not on the others.

## 11. Assumptions to confirm

| # | Assumption | Confirm before |
|---|---|---|
| 1 | Sign-in uses email. Farmers without email would need phone sign-in. | Phase 1 |
| 2 | Each user has one role, and only farmers self-register. | Phase 1 |
| 3 | A farmer belongs to one active association at a time. | Phase 2 |
| 4 | "Forecasts" means yield and expense estimates, separate from weather. | Phase 6 |
| 5 | The weather provider is undecided. Its licence must allow commercial use because PalAI charges subscriptions. | Phase 6 |
| 6 | Admins, not officers, review applications and loss reports. | Phase 7 |
| 7 | Associations pay, and admins confirm payments manually in `Admin/AssociationController`. | Phase 8 |
| 8 | Expiry limits association reports and announcements, not member records. | Phase 8 |

## 12. Main risks

| Risk | Response |
|---|---|
| The model is less accurate on real field photos | Test with local photos, show uncertainty, store the model version |
| Users treat an assessment as a diagnosis | Always show the disclaimer and refer uncertain cases to an agronomist |
| Too much DDD structure slows development | Add Domain classes only for real rules |
| Poor rural connectivity | Keep pages light and make uploads easy to retry |
| SQLite tests miss MySQL behavior | Also run tests on MySQL before each release |
