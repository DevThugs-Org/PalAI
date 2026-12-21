# PalAI Project Structure Plan

This document shows where each file goes. Business rules, tables and build phases are in [PALAI_DDD_Plan.md](PALAI_DDD_Plan.md).

`[added]` marks files and folders that were not in the requested structure but are needed by the design. Everything else follows the requested structure.

## 1. Full structure

```text
palai/
├── app/
│   ├── Domain/                                  # [added] Business rules in plain PHP
│   │   ├── Identity/                            # [added]
│   │   │   ├── Enums/                           # [added] RoleName, Locale
│   │   │   └── Events/                          # [added] UserSignedIn, RoleChanged
│   │   ├── Membership/                          # [added]
│   │   │   ├── Enums/                           # [added] MembershipStatus, MemberPosition
│   │   │   └── Events/                          # [added] MembershipStatusChanged
│   │   ├── Farming/                             # [added]
│   │   │   ├── Enums/                           # [added] FarmStatus, SeasonStatus, ActivityType, GrowthStage, ExpenseCategory
│   │   │   ├── ValueObjects/                    # [added] Money, Area, Boundary
│   │   │   ├── Rules/                           # [added] PlotAreaRule, HarvestDateRule
│   │   │   └── Events/                          # [added] FarmReviewed
│   │   ├── CropHealth/                          # [added]
│   │   │   ├── Enums/                           # [added] AssessmentStatus, DiseaseLabel, Severity
│   │   │   ├── ValueObjects/                    # [added] Confidence, ClassificationResult
│   │   │   ├── Contracts/                       # [added] DiseaseClassifier
│   │   │   └── Events/                          # [added] AssessmentCompleted
│   │   ├── Climate/                             # [added]
│   │   │   ├── ValueObjects/                    # [added] WeatherSnapshot
│   │   │   ├── Rules/                           # [added] YieldEstimateRule
│   │   │   └── Contracts/                       # [added] WeatherProvider
│   │   ├── Knowledge/                           # [added]
│   │   │   └── Enums/                           # [added] MaterialStatus
│   │   ├── Assistance/                          # [added]
│   │   │   ├── Enums/                           # [added] ApplicationStatus, LossReportStatus, LossCause
│   │   │   ├── Rules/                           # [added] ProgramOpenRule
│   │   │   └── Events/                          # [added] ApplicationReviewed, LossReportReviewed
│   │   ├── Billing/                             # [added]
│   │   │   ├── Enums/                           # [added] SubscriptionStatus
│   │   │   ├── Rules/                           # [added] PeriodOverlapRule
│   │   │   └── Events/                          # [added] SubscriptionStatusChanged
│   │   └── Oversight/                           # [added]
│   │       └── Contracts/                       # [added] AuditableEvent
│   ├── Models/
│   │   ├── User.php                             # Account, role and language
│   │   ├── Role.php                             # Farmer, association or admin
│   │   ├── Association.php                      # Farmer organization
│   │   ├── AssociationMember.php                # Membership, position and status
│   │   ├── Farm.php                             # Farmer's land and review status
│   │   ├── FarmPlot.php                         # Part of a farm; starts seasons
│   │   ├── CropSeason.php                       # One planting cycle on a plot
│   │   ├── FarmActivity.php                     # Dated work or observation
│   │   ├── InputRecord.php                      # Materials used in an activity
│   │   ├── Expense.php                          # Season cost in centavos
│   │   ├── Harvest.php                          # Quantity and selling price
│   │   ├── DiseaseAssessment.php                # Photo, status and model result
│   │   ├── Advisory.php                         # Guidance for one assessment
│   │   ├── InfoMaterial.php                     # Learning material
│   │   ├── AssistanceProgram.php                # Program and application period
│   │   ├── AssistanceApplication.php            # Farmer's request and review
│   │   ├── IncomeLossReport.php                 # Claimed and verified loss
│   │   ├── Subscription.php                     # One paid association period
│   │   └── AuditLog.php                         # Append-only history
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Shared/
│   │   │   │   ├── AuthController.php           # Sign-in, registration, password reset
│   │   │   │   ├── LanguageController.php       # Change language
│   │   │   │   └── NotificationController.php   # List and mark as read
│   │   │   ├── Farmer/
│   │   │   │   ├── DashboardController.php      # Season and task summary
│   │   │   │   ├── ProfileController.php        # Profile and joining an association
│   │   │   │   ├── FarmController.php           # Farms, plots and crop seasons
│   │   │   │   ├── ActivityController.php       # Activities, inputs, journal import
│   │   │   │   ├── ExpenseController.php        # Season expenses
│   │   │   │   ├── HarvestController.php        # Season harvests
│   │   │   │   ├── DiseaseAssessmentController.php # Upload, results, private photo
│   │   │   │   ├── WeatherController.php        # Weather for a farm
│   │   │   │   ├── ForecastController.php       # Yield and expense estimates
│   │   │   │   ├── InfoMaterialController.php   # Read published materials
│   │   │   │   ├── AssistanceController.php     # Applications and loss reports
│   │   │   │   └── ReportController.php         # Farmer's own reports
│   │   │   ├── Association/
│   │   │   │   ├── DashboardController.php      # Member and review summary
│   │   │   │   ├── MemberController.php         # Approve and manage members
│   │   │   │   ├── FarmReviewController.php     # Verify or return farms
│   │   │   │   ├── RecordController.php         # Read member farm records
│   │   │   │   ├── SubscriptionController.php   # Request and view periods
│   │   │   │   ├── AnnouncementController.php   # Notify members
│   │   │   │   └── ReportController.php         # Association totals
│   │   │   └── Admin/
│   │   │       ├── DashboardController.php      # Platform summary
│   │   │       ├── FarmerController.php         # Manage farmers
│   │   │       ├── AssociationController.php    # Associations, officers, payments
│   │   │       ├── InfoMaterialController.php   # Write and publish materials
│   │   │       ├── AssistanceProgramController.php # Manage programs
│   │   │       ├── ApplicationReviewController.php # Decide applications
│   │   │       ├── IncomeLossReviewController.php # Decide loss reports
│   │   │       ├── ReportController.php         # Platform totals
│   │   │       └── AuditLogController.php       # Search the audit trail
│   │   ├── Middleware/
│   │   │   ├── EnsureRole.php                   # Blocks the wrong role
│   │   │   └── SetLocale.php                    # Applies the chosen language
│   │   └── Requests/
│   │       ├── Farmer/                          # StoreFarmRequest, StoreExpenseRequest, ...
│   │       ├── Association/                     # ReviewFarmRequest, StoreAnnouncementRequest, ...
│   │       └── Admin/                           # StoreProgramRequest, ReviewApplicationRequest, ...
│   ├── Jobs/                                    # [added]
│   │   └── ProcessDiseaseAssessment.php         # [added] Runs the model in the background
│   ├── Notifications/                           # [added]
│   │   ├── AssociationAnnouncement.php          # [added] Message to members
│   │   └── ReviewDecision.php                   # [added] Result of a review
│   ├── Policies/
│   │   ├── FarmPolicy.php                       # Farms and records without their own policy
│   │   ├── AssociationPolicy.php                # Members, subscriptions, announcements
│   │   ├── ExpensePolicy.php                    # Expense access
│   │   ├── IncomeLossReportPolicy.php           # Loss reports and evidence
│   │   └── AssistanceApplicationPolicy.php      # [added] Application access
│   ├── Providers/                               # [added] Already in the project
│   │   └── AppServiceProvider.php               # [added] Binds contracts and the audit listener
│   └── Services/
│       ├── DiseaseAssessmentService.php         # Assessment and advisory workflow
│       ├── ForecastService.php                  # Estimates from past seasons
│       ├── WeatherService.php                   # Weather retrieval and caching
│       ├── GeoService.php                       # Area and boundary calculations
│       ├── SubscriptionBillingService.php       # Activate, renew and expire
│       ├── ReportService.php                    # Read-only totals and exports
│       ├── AuditLogService.php                  # Writes audit entries
│       └── Clients/                             # [added] External API code
│           ├── HttpDiseaseClassifier.php        # [added] Calls the inference API
│           └── HttpWeatherProvider.php          # [added] Calls the weather API
├── bootstrap/                                   # [added] Already in the project
│   └── app.php                                  # [added] Routes and middleware
├── config/                                      # [added] Already in the project
│   └── services.php                             # [added] Inference and weather settings
├── database/                                    # [added] Already in the project
│   ├── factories/                               # [added] One per model
│   ├── migrations/                              # [added] Ordered by build phase
│   └── seeders/                                 # [added] Roles and demo data
├── resources/
│   ├── css/                                     # [added] Already in the project
│   ├── js/                                      # [added] Maps, uploads, journal import
│   └── views/
│       ├── layouts/
│       │   ├── farmer.blade.php                 # Farmer navigation
│       │   ├── association.blade.php            # Association navigation
│       │   └── admin.blade.php                  # Admin navigation
│       ├── components/
│       │   ├── map.blade.php                    # Show or draw a boundary
│       │   ├── weather-card.blade.php           # Weather and last updated time
│       │   ├── disease-result.blade.php         # Result, confidence, status
│       │   └── ai-disclaimer.blade.php          # Shown with every AI result
│       ├── auth/                                # Sign-in, registration, password reset
│       ├── farmer/
│       │   ├── dashboard.blade.php
│       │   ├── profile/
│       │   ├── farms/                           # Includes plots and seasons
│       │   ├── activities/                      # Includes inputs and journal import
│       │   ├── expenses/
│       │   ├── harvests/
│       │   ├── disease/
│       │   ├── weather/
│       │   ├── forecasts/
│       │   ├── materials/
│       │   ├── assistance/                      # Applications and loss reports
│       │   └── reports/
│       ├── association/
│       │   ├── dashboard.blade.php
│       │   ├── members/
│       │   ├── farms/
│       │   ├── records/
│       │   ├── subscription/
│       │   ├── announcements/
│       │   └── reports/
│       └── admin/
│           ├── dashboard.blade.php
│           ├── farmers/
│           ├── associations/                    # Includes payment confirmation
│           ├── materials/
│           ├── assistance/
│           ├── applications/
│           ├── income-loss/
│           ├── reports/
│           └── audit/
├── routes/
│   ├── web.php                                  # Home, language, notifications
│   ├── auth.php                                 # Sign-in and registration
│   ├── farmer.php                               # Farmer area
│   ├── association.php                          # Association area
│   ├── admin.php                                # Admin area
│   └── console.php                              # [added] Daily subscription expiry
├── lang/
│   ├── ceb/                                     # Cebuano
│   ├── fil/                                     # Filipino
│   └── en/                                      # English and fallback
└── tests/                                       # [added] Already in the project
    ├── Architecture/                            # [added] Domain import rules
    ├── Unit/Domain/                             # [added] Rules, grouped by context
    └── Feature/                                 # [added] Pages and flows, grouped by context
```

Create folders when their phase begins, not all at once. Other standard Laravel files stay where they are.

## 2. Ownership by context

A context is a business area. It owns its models and services even though they sit in shared Laravel folders.

| Context | Models | Services and jobs | Controllers |
|---|---|---|---|
| Identity | User, Role | none | Shared/Auth, Shared/Language, Farmer/Profile, Admin/Farmer |
| Membership | Association, AssociationMember | none | Association/Member, Association/Announcement, Admin/Association |
| Farming | Farm, FarmPlot, CropSeason, FarmActivity, InputRecord, Expense, Harvest | GeoService | Farmer/Farm, Farmer/Activity, Farmer/Expense, Farmer/Harvest, Association/FarmReview, Association/Record |
| CropHealth | DiseaseAssessment, Advisory | DiseaseAssessmentService, ProcessDiseaseAssessment | Farmer/DiseaseAssessment |
| Climate | none | WeatherService, ForecastService | Farmer/Weather, Farmer/Forecast |
| Knowledge | InfoMaterial | none | Farmer/InfoMaterial, Admin/InfoMaterial |
| Assistance | AssistanceProgram, AssistanceApplication, IncomeLossReport | none | Farmer/Assistance, Admin/AssistanceProgram, Admin/ApplicationReview, Admin/IncomeLossReview |
| Billing | Subscription | SubscriptionBillingService | Association/Subscription |
| Oversight | AuditLog | AuditLogService, ReportService | Shared/Notification, Farmer/Dashboard, Association/Dashboard, Admin/Dashboard, Farmer/Report, Association/Report, Admin/Report, Admin/AuditLog |

Two controllers cross context boundaries:

- `Admin/AssociationController` calls `SubscriptionBillingService` to confirm payments.
- `Farmer/ProfileController` calls Membership to request or leave a membership.

If `FarmController` or `AssistanceController` becomes too large, split out `PlotController`, `SeasonController` or `IncomeLossController`.

## 3. Authorization

| Policy | Covers |
|---|---|
| `FarmPolicy` | Farms, plots, seasons, activities, inputs, harvests, assessments, weather, forecasts |
| `ExpensePolicy` | Expenses, following the owner of the farm |
| `AssociationPolicy` | Members, announcements, subscriptions |
| `AssistanceApplicationPolicy` | Applications |
| `IncomeLossReportPolicy` | Loss reports and evidence |

Role middleware is enough for admin-only pages such as audit logs and program management. Farmers can read published materials only, so filter those in the query.

## 4. Routes

| File | URL prefix | Name prefix | Middleware |
|---|---|---|---|
| `web.php` | none | none | `web`; add `auth` for notifications |
| `auth.php` | none | none | `web`; `guest` or `auth` per route |
| `farmer.php` | `/farmer` | `farmer.` | `web`, `auth`, `role:farmer` |
| `association.php` | `/association` | `association.` | `web`, `auth`, `role:association` |
| `admin.php` | `/admin` | `admin.` | `web`, `auth`, `role:admin` |

Load them in `bootstrap/app.php`:

```php
->withRouting(
    web: [__DIR__.'/../routes/web.php', __DIR__.'/../routes/auth.php'],
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
    then: function (): void {
        foreach (['farmer', 'association', 'admin'] as $area) {
            Route::middleware(['web', 'auth', "role:{$area}"])
                ->prefix($area)
                ->name("{$area}.")
                ->group(base_path("routes/{$area}.php"));
        }
    },
)
->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias(['role' => EnsureRole::class]);
    $middleware->web(append: [SetLocale::class]);
})
```

Import `Route`, `EnsureRole` and `SetLocale` at the top of the file. Add this loop only once the three route files and the middleware exist.

## 5. Where new code goes

| You are adding | Put it in |
|---|---|
| Input format checks, such as required or numeric | `Http/Requests/<Role>` |
| Who may view or change a record | `Policies` |
| A status and its allowed transitions | `Domain/<Context>/Enums` |
| A calculation or business condition | `Domain/<Context>/Rules` or `ValueObjects` |
| A state change on one record | A named method on its model |
| Work involving several records or an API | `Services` |
| Slow work | `Jobs`, calling a service |
| Code for an external API | `Services/Clients`, behind a Domain contract |
| Repeated page elements | `resources/views/components` |

Example: approving an application.

```text
routes/admin.php
  → ReviewApplicationRequest           checks the input
  → ApplicationReviewController        authorizes and calls the model
  → AssistanceApplication::approve()   changes and saves the state
      → ApplicationStatus              confirms the transition is allowed
      → ApplicationReviewed            triggers the audit entry
  → ReviewDecision                     notifies the farmer
```

## 6. Naming

| Item | Convention | Example |
|---|---|---|
| Domain namespace | `App\Domain\<Context>\<Type>` | `App\Domain\Farming\ValueObjects\Money` |
| Events | Past tense | `ApplicationReviewed` |
| Requests | Verb, subject, `Request` | `StoreExpenseRequest` |
| Tables | Plural snake case | `crop_seasons` |
| Money columns | End in `_centavos` | `amount_centavos` |
| Date and time columns | `_on` for dates, `_at` for times | `harvested_on`, `completed_at` |
| Route names | Area, resource, action | `farmer.expenses.store` |
| Views | Match the route area | `farmer/expenses/index.blade.php` |

Controllers with the same name are separated by namespace. When a file needs two of them, import each with an alias such as `AdminReportController`.

## 7. Languages

Each language folder uses the same files and keys:

| File | Contents |
|---|---|
| `common.php` | Buttons, navigation, dates |
| `auth.php`, `validation.php` | Account and form messages |
| `farming.php`, `health.php`, `assistance.php`, `billing.php` | Labels and statuses by subject |
| `advisories.php` | Agronomist-reviewed disease guidance |

English is the fallback for interface text. A test should compare keys across languages. Do not silently fall back for advisories; every language needs reviewed text before release.

## 8. Existing files

| File | Action | Phase |
|---|---|---|
| `bootstrap/app.php` | Change: load routes and middleware | 0 to 1 |
| `.env.example` | Change: MySQL, then inference and weather settings | 0, 5, 6 |
| `phpunit.xml` | Change: add the Architecture suite; keep in-memory SQLite | 0 |
| `app/Models/User.php`, `UserFactory.php` | Change: role, phone, language | 1 |
| `app/Providers/AppServiceProvider.php` | Change: audit listener, then API contracts | 1, 5, 6 |
| `routes/web.php` | Change: keep `/` and `/brief` until phase 4 | 1, 4 |
| `resources/js/journal/storage.js`, `tests/js/storage.test.js` | Keep for the import, then remove | After the import period |
| `resources/js/journal/Journal.jsx`, `resources/js/briefs/`, `resources/js/app.jsx` | Remove | 4 |
| `app/Http/Controllers/BriefController.php`, `tests/Feature/BriefTest.php`, `tests/js/brief.test.js` | Remove | 4 |
| `resources/views/welcome.blade.php` | Replace with a sign-in or home page | 4 |
| `package.json`, `vite.config.js` | Change: remove React and add the new entry files | 4 |
| `config/services.php` | Change: remove OpenAI, then add inference and weather | 4, 5, 6 |
| `README.md` | Change: update setup and structure | 0, 4 |
| Existing migrations | Keep unchanged; add new migrations | All |
