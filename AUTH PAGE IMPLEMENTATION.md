# PalAI authentication implementation plan

2 January 2027 · Working-tree and read-only MySQL audit · Future implementation only

## 1. Executive Summary

Extend the working Laravel session login, farmer registration and password broker. Keep one identity per user, one role per identity and the existing dashboard route groups. Add a shared split-screen experience, explicit Remember Me, accessible password feedback, verified email for newly enrolled farmers and consistent server-side access decisions. Continue to accept existing credentials.

One proposed additive field records which registrations must verify. No replacement identity schema, permission package, mobile login or data import. Preserve existing accounts even when their verification timestamp is empty. Make email delivery and testing prerequisites for enabling enrollment. Sections 3–5 record observations. Subsequent sections specify future changes unless marked existing.

## 2. Project Overview

**Audience.** Growers on low-cost phones, association officers using shared devices and DA staff accessing protected records. A successful visit ends at the right workspace or a clear next action, without requiring someone to choose a role.

**Boundaries.** Implement only authentication views, account entry links, shared access enforcement and necessary delivery, security and tests. Leave agricultural data, mapping, billing, reporting, dashboard presentation and existing provisioning authorities intact. No social login, OTP, unsolicited account conversions or new public institutional signup.

**Decision order.** Use the installed framework, live schema and executable rules for behavior. Use [homepage specification](HOME%20PAGE%20IMPLEMENTATION.md) §10 for visual identity and its §§15–20 for assets and localization. Align feedback and focus with [DA UI guidance](ENHANCING%20DA%20ADMIN%20UI%20%26%20UX%20PLAN.md) and [dashboard specification](DA%20ADMIN%20DASHBOARD%20IMPLEMENTATION%20PLAN.md). Consult [domain plan](PALAI_DDD_Plan.md) and [structure plan](PalAI_Project_Structre_Plan.md) for boundaries. The latter filename is spelled Structre in this checkout.

## 3. Existing Codebase Analysis

| Evidence | Verified finding and consequence |
|---|---|
| composer.json, lock and installed framework | PHP constraint ^8.2, CLI 8.5.14, Laravel ^12.0 installed 12.77.0. No Breeze, Jetstream, Fortify or Sanctum integration identified. No starter kit required. |
| package.json, installed tree, vite.config.js | Vite 7.3.8, Tailwind 4.3.5 and matching Vite plugin, Laravel Vite plugin 2.1.0, native JS. Axios and Mapbox GL have no auth role. Four existing inputs cover app and admin CSS and JS. |
| resources/views, resources/css and resources/js | Blade auth.login, register, forgot and reset extend layouts.base. Global app styles affect form, button, header, input and article. app.js imports farming.js. Admin primitives depend on admin styling. No shared public auth kit or implemented home bundle found. |
| public, root artwork | Root PalAI_Logo.svg exists. Preferred shared directory absent at inspection. No approved four-slide auth photo set identified. Never edit generated assets or hot marker. |
| routes/web.php and welcome | GET / named home has guest login/register links and a signed-in dashboard link. POST language persists locale. Both notification routes use auth. Homepage plan describes a future richer shell. |
| bootstrap/app.php | Registers web and auth files, adds web, auth and role middleware to three prefixed route groups, redirects signed-in guests to role dashboard and appends SetLocale. |
| Models, policies, services | User belongs to Role, has many memberships and resolves an active officer association. Farm ownership uses user_id. Association, farm and additional resource policies remain authoritative. AppServiceProvider wires AuditableEvent to AuditLogService. |
| lang and layouts | en, fil and ceb dictionaries include auth and validation. SetLocale prefers user locale then session then English. LanguageController validates the Locale enum, updates session and authenticated preference, and returns back. |
| migrations and seeders | Initial users, identity, membership and farming migrations define working identities. Association location migration adds geographic fields. DatabaseSeeder handles roles. Demo and Tandag seeders are unrelated to authentication deployment. |
| Tests | PlatformTest checks forged role input still creates farmer, immediate registration login, language persistence, broker notifications, sign-in audit count, role isolation and association scope. phpunit.xml selects SQLite in memory. Existing tests use RefreshDatabase. |

## 4. Existing Authentication Analysis

- **Guard and persistence.** config/auth.php maps web to session, provider users to Eloquent and the users broker to database reset records. config/database.php supports MySQL and the active connection uses it. Password hashing currently uses bcrypt. User extends Authenticatable with Notifiable, hides password and remember_token, casts password as hashed and email_verified_at as datetime. Its fillable list is name, phone, locale, email and password.
- **Login.** Shared/AuthController::login calls the guard with LoginRequest validated email and password. signedIn regenerates the session, emits UserSignedIn and redirects by role. There is no Remember Me control or intended path selection. EnsureRole compares the relationship name and returns 403 for a mismatch.
- **Register.** Shared/RegisterRequest requires one name, unique email, confirmed password of 10–72 characters and optional phone. The controller supplies current locale, associates the farmer role, saves and signs in immediately. No profile insert, membership, approval or Registered dispatch. No account status check exists.
- **Recovery.** The forgot action uses Password::sendResetLink and neutral feedback. Reset passes validated data to Password::reset, assigns password through the cast, rotates remember_token, saves and emits PasswordReset. Existing success redirects to login. No explicit database session purge. All four guest POST routes share throttle:5,1. Existing GET reset passes a route token to the form.
- **Verification.** User does not implement the verification contract. No verification routes or verified gate found. A nullable timestamp alone does not require verification. The current local mail transport writes messages to logs. Do not send real recovery or verification messages through that transport.
- **Session.** Resolved local policy uses database sessions, 120 minutes, HttpOnly, SameSite Lax, persistent cookie across browser close, no explicit Secure setting and no session payload encryption. Logout already calls guard logout, invalidates the session and regenerates CSRF before redirecting home. Preserve this sequence.
- **Authorities.** routes/console.php provides an authorized administrator command for a new unique identity. Admin AssociationController::officer creates an officer, assigns association and activates an officer membership in a transaction. Farmer ProfileController edits name/phone, requests membership and supports leaving. Role changes and sign-ins use the established audit mechanism.

## 5. Database Schema Analysis

Read-only inspection used server version, table inventory, table definitions, indexes, constraints and the role catalog within a read-only transaction ending in rollback. No user rows, reset contents, session payloads or credentials were retrieved. Server reported **MySQL 8.4.10**. Target portable MySQL 8 syntax. The inspected identity tables use InnoDB and utf8mb4_unicode_ci. Confirm metadata again in each deployment.

| Active structure | Key facts |
|---|---|
| users | Unsigned bigint identity, one non-null indexed role_id FK, unique case-insensitive email, name, optional phone, password, locale, nullable email_verified_at and remember_token, timestamps. No status, soft delete, last-login or provider identifier. |
| roles | Unsigned bigint PK and unique varchar(255) name. Observed 1 farmer, 2 association, 3 admin. IDs are evidence only. Resolve by the RoleName enum and relationship. |
| association_members | Association and user FKs, unique pair, index on user_id/status, position defaults member, status defaults pending, nullable joined_at. Status and position use model enum casts. Pair uniqueness does not enforce a single active association by itself. |
| associations | Unique name, municipality and province tuple plus contact and optional location detail. No signup dependency. |
| farms | Existing farming migration binds farms.user_id to users with restricted deletion. Farmers are users with role farmer. No farmers, farmer_profiles, user_roles or standalone permissions table in the active inventory. |
| password_reset_tokens | Email varchar(255) primary key, token varchar(255), nullable created_at. No user FK. Broker controls token storage and validity. |
| sessions | String PK, indexed nullable user_id without FK, optional IP and agent, longtext payload and indexed integer last_activity. Explicit revocation matters. |
| audit_logs | Nullable actor_id FK to users, action, subject_type, unsigned subject_id, nullable JSON context and timestamps. Subject and actor/time indexes. No credentials belong in context. |

**SQL drift.** palai_db.sql describes an alternative schema including preferred_language, status, last_login_at, deleted_at, phone length 25, farmer_profiles and personal_access_tokens. These are absent or different in the active schema. Its role metadata also differs. Do not import it, derive access checks from it or add fields merely to match the dump. Use active migrations and the verified connection. Stop deployment for incompatible schema drift.

## 6. Authentication Requirements

1. All identity checks and writes use Laravel web guard, provider, MySQL and server validation. Every protected request reevaluates authorization.
2. One email and password entry point. Phone is optional contact information, lacks uniqueness and is not a sign-in factor.
3. Public registration always produces a farmer. Keep the first form short and defer membership and farm setup. Activation applies only to explicitly enrolled registrations.
4. Prevent invalid or wrong-role navigation even when URLs are manually entered. No secrets in markup beyond necessary CSRF and reset form fields, client persistence, analytics or diagnostics.
5. Keep critical functions operable with native POSTs and without JavaScript. Protect existing password, session, audit and translation contracts with regression tests.

## 7. User Roles and Permissions

| RoleName value | Authority and relationship | Normal destination |
|---|---|---|
| farmer | Self-registration. No membership required. Manage own farms, request membership and submit permitted cases. | farmer.dashboard at /farmer |
| association | Existing DA-authorized officer workflow only. Require exactly one active officer membership for the relevant association. Chairperson and president are audience terms, not additional roles. | association.dashboard at /association |
| admin | Existing restricted palai:admin provisioning process. No signup field, request or link for creating an administrator. | admin.dashboard at /admin |

Keep existing policy, subscription, resource ownership and membership checks in addition to role checks. A farmer's membership decision never promotes the account. Never authorize from a translated label, email domain or browser state.

## 8. Creative Direction

Extend the homepage’s field-to-record story. On login show the grower at eye level, with a quiet foreground caption and one small illustrative season note. In registration use the same shell so the user's eye stays on the form. In recovery and verification use a still image and a simple envelope or shield illustration to reduce distraction. Use natural weather, recognizable rice leaves and authentic tools. Avoid decorative credibility seals, unsupported endorsements, fake alerts or fabricated performance numbers.

## 9. Authentication Design System

Scope Tailwind 4 and custom properties to .auth-page. Use the homepage token values unchanged. If a public shared token stylesheet exists by implementation time, import it once instead of copying it.

| Token | Specification |
|---|---|
| Forest, heading, body, muted | #0B3B2A, #173D27, #202B23, #51685E |
| Primary, hover, pressed | #236B3B, #18552E, #103C2C with white text |
| Secondary, soft and lime | #0B5A3C, #E4F0E3, #C9EC6B. Lime only over forest. |
| Canvas, form, dividers, control border | #F6F7F0, #FFFFFF, #DFE8DF, #607765 |
| Success, warning, error | #18552E, #754400, #9B2525 plus text and an outline icon |
| Focus | 3 px #0B5A3C ring, 3 px offset and light separator. Use lime on dark. |
| Type | system-ui, -apple-system, Segoe UI, sans-serif. Weights 400/600/700. Form H1 1.875–2.5rem at 1.14 line height and −.025em tracking. Panel heading 2.25–3.25rem at 1.1. Body and inputs 1rem, labels .9375rem, hints .875rem. Body line height 1.5. |
| Geometry | Spacing 4/8/12/16/20/24/32/40/48/64 px. Input and button radius 10 px, alerts 16 px, preview 24 px. 1 px border, 52 px input height minimum, 48 px button minimum. |
| Depth | Header logo backing white at 96%, one preview shadow 0 12px 36px rgb(11 59 42 / 12%). No form card shadow. |
| Icon | Original 24×24 rounded line SVG, stroke 1.75, 20 px display, 44 px hit area. Hide decorative paths from assistive technology. |

Reserve 44 px inside the leading edge for a field icon and 48 px trailing for password controls. Use explicit labels above fields, never floating placeholders. Errors add text below, without replacing instructions. Disabled and pending states retain readable text. Keep body text contrast ≥4.5:1 and UI boundaries ≥3:1.

## 10. Desktop and Mobile Layout Specifications

**Desktop ≥1024 px.** CSS grid 52fr / 48fr, min-height 100svh, document scroll. Brand panel sticky at top, 100dvh on tall displays. At heights below 700 px unstick it and allow the entire page to scroll. Backdrop covers the panel with a bottom scrim from transparent to forest at 88%. Place logo 40 px from edges, caption 48 px above the navigation row and controls 40 px from bottom. Keep the farmer’s face above text. Cap narrative at 520 px.

Right side uses 32–64 px gutters, top utility row for Home and language, main max-width 448 px centered with auto block margins, bottom policy row. At 1024 px let the form shrink to available space. Title, supporting text, 24 px gap, fields 16–20 px apart, primary full-width button, secondary link. Long content scrolls naturally. No fixed footer or nested form scroll.

**Below 1024 px.** One column. At 768 px center a 448 px form with a 112 px static field crop above it only for login and registration. Under 768 px use a compact wordmark and controls, no photo downloads. Hide all decorative elements while the viewport is short. At 320 px use 16 px gutters, wrap utilities and remember/forgot row independently. Keep submit in normal flow. Allow browser zoom and focus scrolling for soft keyboards.

## 11. Branding and Asset Management

- First check the exact shared path public/images/brand/PalAI_Logo.svg. If missing, move root PalAI_Logo.svg there once during implementation and align the homepage task. Preserve its bytes, original 1581×600 viewBox and colors. Compare checksums and inspect external dependencies. Link to route('home') with alt PalAI. Display 132×50 desktop or 100×38 mobile using contain and a light backing. Render one visible mark.
- Reserve public/images/auth/carousel/ for farmer-field, leaf-phone, plot-view and community. Each basename gets 768w, 1280w and 1600w wide AVIF/WebP plus JPEG fallback using basename-width.extension. Match crops to portrait panel and tablet art direction. Reuse approved homepage photos by path where identical. No duplicate originals. Store attribution, consent, source, focal point and approval in docs/auth-assets.md.
- Require licensed photographs and consent. Strip precise coordinates, personal details, device screens and metadata. Use a fictional inline SVG boundary for the concept. No external tile calls. If assets are missing use a solid forest panel and approved narrative. Hide navigation with fewer than two approved slides.
- No changes inside public/build. Use Laravel asset URLs for images, Vite for code. Show legal links only when approved destinations exist. No invented routes or inert controls.

## 12. Interactive Carousel Specifications

| Scene and headline | Supporting text | Art and evidence |
|---|---|---|
| 1 · Smarter Farming Starts Here. | Keep your rice plots, expenses and harvests together from planting to harvest. | Grower in healthy paddies. Small “Sample season record” label. |
| 2 · Understand Your Crops Better. | Submit a leaf photo for screening when the service is available. Review available guidance with an agricultural specialist. | Phone inspecting leaves. Label integration-dependent screening. No guaranteed diagnosis. |
| 3 · Plan Your Farm’s Future. | Explore how a sample harvest could affect a farm budget. | Fictional boundaries. Persistent “Digital Twin concept · Simulated example”. Historical harvest and expense estimates exist. No verified live Twin or income prediction. |
| 4 · Growing Together. | Request association membership and follow your agricultural assistance applications. | Filipino farming group. No partner logos or guarantee of program access. |

Render the first approved scene server-side. Load other sources on intent or near transition. Position layers absolutely inside a fixed-size panel. Use a 7 s dwell after decode, 720 ms opacity crossfade, max 1.025 image scale and synchronized elapsed-line transform. Do not move form, focus or heading during a change. Skip failed scenes, stop when only one works.

Use a named carousel region, labeled slide groups and localized index, Pause/Resume first, Previous/Next and four named dot buttons with aria-current. Left/Right and Home/End apply only to the control cluster. A horizontal swipe over 48 px that exceeds vertical movement by 1.5× changes slide. Preserve vertical scrolling. Announce manual changes politely. Keep autoplay announcements off and inactive captions inaccessible.

Pause on form focus, editing, pointer activity, submission, panel hover, keyboard navigation, manual slide change and hidden tab. Require explicit Resume after any interruption. Do not override a typing pause. Suppress autoplay for reduced motion, data saving, validation errors and recovery screens. Clear timers on pagehide, detach listeners on teardown and restore paused after browser history navigation. Without JS keep the first still and no dead controls.

## 13. Login Page Implementation

**Welcome back!** “Sign in to open your PalAI workspace.” Use email with mail icon, password with lock and visibility control, unchecked Remember Me with “Use only on a private device”, Forgot password, Sign in and “New to PalAI? Create a farmer account.” Include Home, language and approved legal links.

1. POST login.store with CSRF. Apply endpoint limits and LoginRequest. Accept only email and password as credentials. Pass the validated boolean remember separately to the guard. The current call passing all validated fields must change before adding remember.
2. Normalize email per §29. Use the web guard’s attempt method and provider for bcrypt verification. Same error response for absent account and bad credentials. Do not restrict login to the new-password policy. No role or status query derived from request data.
3. On success regenerate the session, restore user locale and emit UserSignedIn exactly once. Preserve the current audit integration. Apply the common access decision before any protected content. Handle verification or officer access holds with a restricted authenticated session. Clear login failure counters for this identity and client pair only.
4. Follow §24 for intended GETs or role defaults. Fail closed if role data is inconsistent. No dashboard flash containing identifiers or email. Failed submissions may restore email only. Clear password, hide visibility state and focus the accessible error summary.

## 14. Sign-Up Page Implementation

**Create your PalAI account.** “Register as a rice farmer. You can add your farm and request membership after signing in.”

One screen with full name, email, optional mobile, password and confirmation. Five fields fit the existing model and avoid a stepper or duplicated identity fields. Put “Optional” in the phone label. Provide show/hide on both password inputs, requirements, match feedback, a plain-language meter, Create account and Sign in. No community dropdown, role, location, map, ownership document, invitation, checkbox promising undocumented consent or mandatory profile.

Link approved terms and privacy notices adjacent to submit. If explicit consent evidence is legally required, hold launch pending approved wording, versioning and storage specification. Do not pretend a displayed notice records consent.

**Privacy decision.** Replace the current automatic registration login with a uniform redirect to login for valid new and duplicate submissions. Message “If your account is ready, sign in. Check your inbox for any verification steps. If you already have an account, you can reset your password.” Do not auto-fill email in a URL. For verified enrollment, successful sign-in before verification opens the notice. A signed email link can instead take the guest through login and directly back to verification. This deliberate change to PlatformTest removes the registration success side channel of an authenticated session. Keep format and password errors specific. Do not publish an email availability endpoint.

## 15. Database Integration

**Proposed migration.** Add users.email_verification_required boolean non-null default false, no index. Existing rows retain their exact timestamp, password, IDs, roles and membership data. The flag records enrollment, not proof of ownership. It allows empty historical verification timestamps without relying on creation dates, IDs or fabricated verification. No other schema change is required. Keep the flag outside fillable, cast to boolean and assign explicitly in the registration service. Use a server configuration switch defaulting off until mail is proven. The switch affects only future registrations. Always enforce existing marked accounts.

**Write sequence**

1. Apply rate limits, normalize only known inputs, validate shape and confirmation. Reject malformed input before writes. Remove public unique:users feedback from RegisterRequest and use a private check plus unique index.
2. Compute a single new hash with Laravel Hash::make after validation for every structurally valid submission, including duplicates, outside the database lock. Assign via the existing hashed cast which recognizes current hashes. Verify one effective hash in tests. Do not store raw fields elsewhere.
3. Inside DB::transaction resolve the unique farmer role by enum value. Fail closed on missing role. Check the normalized address. For an existing row return the neutral duplicate outcome without changing it. For a new identity explicitly set name, email, phone, locale, password hash, role relationship and enrollment flag. Leave email_verified_at null. Save once.
4. Rely on users_email_unique for races. Catch the specific unique-email conflict outside the transaction. Confirm it concerns this key, then return the same neutral outcome. Rethrow unexpected constraints and failures. No upsert, reassignment, membership, farm or farmer profile. Defer all external effects until commit.
5. After commit for new enrolled accounts dispatch the framework Registered event once. Use the built-in verification listener with an encrypted queued notification. Do not also send manually. If dispatch fails, preserve the account, record a redacted delivery failure and allow authenticated resend. Return §14’s neutral response. No UserSignedIn until successful login.
6. On initial sign-in clear the enrollment gate only through verified email state. Use farmer.dashboard for onboarding and farmer.profile.index for optional profile completion. No invasive dashboard modifications.

Test additive DDL on an isolated equivalent of the deployed server first. Check table size and lock budget. Schedule a maintenance window if the exact server cannot add the field safely online. Protect populated flags on rollback per §40.

## 16. Role-Based Authentication

Introduce a single AccessDestination service with role-to-route mapping and a side-effect-free decision method. Inputs are the authenticated user and optionally a vetted route intent. Outcomes are verification.notice, account.access, an approved named route or denial. Use this service from signedIn, signed-in guest middleware, homepage actions and post-verification. Never call dashboard redirection recursively from a hold page.

Apply auth then auth.session then a new account.ready gate on all three dashboard groups and shared notifications. Retain role middleware and policies. Gate order for an authenticated user is recognized role, marked unverified email, officer eligibility, then target role and resource authorization. Keep home, language, logout and restricted remediation routes outside account.ready. Protect remediation with auth and auth.session. Unknown roles receive a safe denial, including on home navigation, with an available sign-out control.

For association users require exactly one active membership with position officer. Query at most two matching records and fail closed on ambiguity. Keep the existing officerAssociationId helper and policies for scoped queries. Recheck per request so a membership change takes effect with the current session. No global farmer lockout due to a suspended membership.

## 17. Role-Based Authorization Matrix

| Request | Guest | Enrolled, unverified | Ready farmer | Ready officer | Ready admin |
|---|---|---|---|---|---|
| Home / language | Yes | Yes | Yes | Yes | Yes |
| Login, signup, broker pages | Yes | Notice | Farmer destination | Officer destination | Admin destination |
| Verification notice/resend | Login | Own account | Redirect if exempt/verified | Same | Same |
| Signed verification | Login first | Matching ID, hash and valid signature | Own matching link idempotent | Same | Same |
| Farmer group | Login | Notice | Own resources | 403 | 403 |
| Association group | Login | Notice | 403 | Own group and entitlement checks | 403 |
| Admin group | Login | Notice | 403 | 403 | Existing admin policies |
| Notifications | Login | Notice | Own | Own | Own |
| POST logout | Login or CSRF failure | Yes | Yes | Yes | Yes |

An officer without authority gets account.access for dashboard entry and no protected resources. Direct disallowed writes return 403 without mutation. For JSON requests use 401 for missing auth, 403 for authenticated denials and 422 for validation. Use real policy checks on every object even after route selection.

## 18. Forgot Password Implementation

Keep auth.forgot and password.email. **Forgot your password?** “Enter your email address to request a reset link.” Provide one email field, Send reset link, Back to sign in and Home. On valid input return the same redirect, message and status for recognized, unknown and recently requested identities. “If an account matches that address, check your inbox for instructions.” Never return broker status verbatim.

Use the users broker and its existing database repository. For consistent web response timing enqueue an encrypted, short-lived SendPasswordResetLink job for every valid, allowed request. Carry normalized email and requested locale only, no plaintext password or generated token. In the worker call Password::sendResetLink. Deliver via a localized ResetPassword notification using the framework URL generator and synchronous mail transport inside that job. Avoid a second queue hop. Limit job attempts to one for token issuance, alert on failure and allow another request after cooldown. Use a queue health alert and enforce a short dispatch-to-send deadline. Generic service failure if enqueue itself fails for everyone.

Require approved HTTPS application origin, trusted hosts, a real sender, encrypted transport, worker monitoring and delivery checks. Use a local inbox simulator or fake notifications in tests. Never log real mail bodies. Configuration examples in §38. See [Laravel password broker](https://laravel.com/docs/12.x/passwords) and [OWASP recovery guidance](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html).

## 19. Reset Password Implementation

Keep auth.reset and existing URL. Title “Choose a new password”. Explain the user will sign in again. Keep email visible and editable with escaped query prefill if supplied. Use the route token only in the required hidden field. Include new password and confirmation, visibility, requirements, Reset password and Back to sign in. For missing email allow manual entry. Do not issue broker validation or consume tokens on GET.

- Set Cache-Control private, no-store and Referrer-Policy no-referrer. No third-party assets, analytics, external links carrying the URL, saved intended path or raw URL logs. Avoid storing recovery URLs in Laravel previous-URL history by applying a session middleware strategy in §32. Suppress sensitive request input flashing even on validation exceptions.
- Validate via ResetRequest. Use the broker’s configured 60-minute TTL and 60-second issuance throttle. For invalid, expired, superseded and used links return the same branded invalid-link screen with Request another link. Give field errors without disclosing account status.
- To serialize concurrent resets, open a transaction on the broker’s MySQL connection, lock the matching users row by normalized email before Password::reset and keep the broker token check, callback and token deletion inside it. Unknown email returns the same invalid outcome. Use the same user-row lock for reset issuance if operations overlap. Avoid a network send under a lock by issuing through the broker callback and sending only after commit inside the worker.
- Inside the reset callback assign the validated password through the hashed cast, rotate remember_token with the existing Laravel mechanism, save and remove sessions by indexed user_id on the same database. After commit emit PasswordReset once and send a localized change notice without secrets. Broker consumes the valid reset record. Preserve verification and role state. Use auth.session for defense against stale in-flight sessions. Test two browsers and concurrent submissions.
- Success redirects to login with a one-time message. Never automatically log in. Keep recovery usable from another device. Purge expired broker records with scheduled auth:clear-resets.

## 20. Email Verification Implementation

Implement Illuminate Contracts Auth MustVerifyEmail on User using the framework’s existing verification helpers. Laravel can register the Registered listener automatically. Confirm with event:list and prevent a second listener. Use a localized VerifyEmail subclass implementing queued, encrypted delivery after commit, with a bounded retry policy. Preserve Laravel temporary signed link creation and EmailVerificationRequest authorization. Configure 60-minute validity. See [Laravel email verification](https://laravel.com/docs/12.x/verification).

- Use account.ready to apply the equivalent of verified middleware **only** when the enrollment flag is true and hasVerifiedEmail is false. A blanket verified guard would block historical accounts. The enrollment flag remains true after verification. No faked timestamps. DA and officer provisioning remain exempt in this release.
- Notice view — envelope illustration, “Verify your email”, masked destination, delivery guidance, resend with server cooldown, sign-out and “Return to sign in” implemented as a CSRF-protected logout POST followed by login. No email editing exists. Do not render Change email. Give an approved correction contact when available.
- Verification GET requires valid signed URL, authenticated matching user, hash and enrollment. Expired links produce an accessible resend path. Wrong-account links never disclose the intended owner or mutate either identity. Already verified matching links succeed idempotently. Lock and recheck the user before setting the timestamp, emit Verified only on the first transition and redirect via §24.
- For signed-out links check signature first, then direct to login and preserve only a short-lived verification continuation as in §24. Do not persist raw signed URLs in plaintext. Resend POST accepts no user/email parameter. Recheck status and enforce one per minute and five per hour per account. Derive countdown from the server retry time. A page reload cannot bypass it.
- Normal existing users with null timestamps keep existing access. Marked accounts stay restricted during delivery outages. Provide resend and support rather than silently bypassing verification. Broker resets never mark email verified.

## 21. Account Status Management

Apply visible text and an icon together. Success uses role=status, blocking errors use one focusable summary with role=alert and links to invalid controls, each field referencing its own message. Avoid repeated live announcements. Preserve only safe form values.

| State and icon | Message and action | Server outcome |
|---|---|---|
| Successful login · check | “Signed in.” Continue to authorized destination. | Redirect after regeneration |
| Successful or duplicate signup · envelope | Same §14 message and sign-in/reset options. | Identical redirect, flash and guest state |
| Invalid credentials · lock | “We couldn’t sign you in. Check your email and password.” Retry or reset. | Redirect with one generic error |
| Invalid input · alert circle | Identify format, mismatch or missing field. Focus first summary link. | Redirect for HTML, 422 JSON |
| Verification required · envelope | “Check your inbox to finish signing in.” Resend or sign out. | Redirect notice for GET, 403 protected writes |
| Verification expired · clock | “This link is no longer valid.” Sign in and resend. | Branded 403 |
| Pending farmer membership · clock | “Your membership request is under review.” Open profile. | Existing farmer workspace remains accessible |
| Suspended, rejected or left membership · group | “This association membership is unavailable.” Review profile or contact officer. | Deny group-dependent access only |
| Missing, suspended or ambiguous officer authority · shield | “Your association access needs review.” Contact authorized administrator or sign out. | Authenticated hold page with 403, no redirect loop |
| Deactivated or suspended identity · lock | No current global account state. Do not infer one. If an approved status system is later introduced, deny credentials generically, revoke active sessions and offer support after proof. | Future policy only |
| Session expired · clock | “Your session expired. Sign in again.” Provide safe GET. | Anonymous protected GET redirects to login, stale CSRF returns 419 |
| Expired or invalid reset · key | “This reset link cannot be used. Request another.” | Same invalid result for all broker failures, 422 on submitted invalid link |
| Password reset complete · check | “Password updated. Sign in again.” | Redirect login |
| Too many requests · timer | “Please wait before trying again.” Show retry time. | 429 with Retry-After, no account clues |
| Unauthorized resource · shield | “You don’t have access to this page.” Own workspace or Home. | 403 or existing resource concealment policy |
| Network failure · cloud | “Connection interrupted. Check your connection before trying again.” Never replay a POST automatically. | No invented success. Preserve native browser retry controls. |
| Server failure · warning | “We couldn’t complete that request.” Safe link to sign in, no stack trace. | Generic 500/503 and redacted operational event |

Use auth-specific exception rendering for auth requests only. Leave existing dashboard errors untouched. For browser-native navigation failures a browser error page can replace the form. Do not promise custom offline recovery without a service worker.

## 22. Session and Logout Management

- Keep the web session guard and database driver. Retain current 120-minute idle lifetime for compatibility pending owner review. Enforce HTTPS, trusted proxy forwarding, explicit Secure, HttpOnly, SameSite Lax and narrowly scoped host cookies for production. Keep XSRF functionality compatible with Laravel. Do not persist passwords in client or server form state.
- Set supported SessionGuard remember duration to 20,160 minutes (14 days) before authentication. Explicit opt-in only. Use Laravel encrypted recaller cookie and users.remember_token. This is a cookie lifetime, not a server-side absolute session timeout. Warn about shared devices. A restored session faces all account, officer and policy gates. A password reset rotates remember state and invalidates database sessions.
- Regenerate the session ID after successful credential login and again when completing a verification privilege transition. Re-read intended destination after regeneration and consume once. Fail closed when the session store is unavailable. Use auth.session on authenticated routes to detect changed credentials. Do not use permanent role snapshots.
- Logout is POST logout with CSRF. Invoke guard logout, invalidate session, regenerate CSRF, clear continuation and flash state. Default destination home. For the notice’s Return to sign in button accept only a fixed enumerated action, never a URL. Restore only a validated language preference after invalidation. Existing GET logout must remain unavailable.
- Send private, no-store on sensitive pages and protected responses. Scope the history handler to authenticated pages by checking for the existing logout form. On a persisted back/forward restore of a protected document revalidate via a fresh GET before presenting sensitive content. Server checks remain mandatory on every request. Test multiple tabs, remembered login, expiry and stale forms.
- Production session payload encryption is recommended for continuation privacy. Treat changing the existing storage format as a coordinated cutover with a fresh session namespace and reauthentication. Do not silently switch it in a routine deployment. The plan uses application-encrypted continuations independently of that decision. See [Laravel session authentication](https://laravel.com/docs/12.x/authentication).

## 23. Homepage Integration

| Start | Action and result |
|---|---|
| Guest home | Login → login. Get Started and Create account → register. Institutional role actions → login. |
| Signed-in home | Use AccessDestination to show Open dashboard, Verify email or Review access. Include a separate POST logout with CSRF. Display escaped name only if space permits. No email or role payload in JS. |
| Registration | POST → neutral login page → optional signed email and authentication → verification → farmer.dashboard. Optional profile and membership come later. |
| Membership | From farmer.profile.index POST farmer.profile.join. Pending stays local to the membership. The authorized officer decides via association.members.update. No pending farmer signup page. |
| Recovery | login → password.request → password.email → emailed password.reset → password.update → login. |
| Logout | Existing dashboards → POST logout → home. |
| Protected GET | Login → verify if applicable → vetted intended destination or safe own dashboard. |

Modify the current welcome view only at account actions. If the planned homepage exists when work starts, put those decisions in its shared actions component and reuse brand/language there. Do not load one page’s entire asset bundle into another.

## 24. Dashboard Redirection

Implement a **closed list**. Map farmer, association and admin to their named dashboard routes. Continue to permit ordinary landing at those prefixed roots. Use the same mapping for the bootstrap signed-in guest redirect. Unknown role or missing relationship routes to account.access with no workspace controls.

For safe return navigation record only unauthorized original GET route names from a static allowlist: farmer.dashboard, farmer.profile.index, association.dashboard, association.members.index, admin.dashboard, admin.farmers.index and notifications.index. Confirm names with route:list before inclusion. Exclude exports, callbacks, tokens, external URLs, query strings, arbitrary resource identifiers and all POSTs. Capture via a web middleware after session start and before auth. Store name and ten-minute expiry only. Ignore and clear Laravel’s raw url.intended at login and never use a user-provided next parameter. Drop stale intent after registration, password recovery and logout. Recheck role and normal destination middleware on actual navigation.

Verification takes precedence over a normal intent. A valid signed GET from a guest stores an encrypted continuation containing only the matching route ID, email hash and original expiry after checking the signature. Redirect directly to login without Laravel saving the raw URL. After login require account ID and current email hash to match and expiry to remain valid. Generate a framework-signed internal verification GET for the remaining interval only. Clear the continuation once consumed, including on mismatch or expiry. On mismatch show the generic wrong-account message and offer logout. Never restore an arbitrary host. After success resolve any remaining valid same-role intent, otherwise dashboard.

## 25. Reusable Component Architecture

Use anonymous Blade components and existing auth view names. Layout owns head, language, assets, skip link, form area and utility rows. Pass translated strings and explicit allowed props. No database queries in components.

| Component | Props or slots | Responsibility |
|---|---|---|
| layouts.auth | title, mode, content | Unique H1 in page content, desktop panel and form-first DOM, private response conventions |
| auth.brand-panel | mode, scenes | Still or carousel, official linked mark, caption contrast |
| auth.carousel | scenes, label | Scene markup, controls, safe indices, no form state |
| auth.header | mode | Mobile logo, Home and language controls. Reuse shared public parts if available. |
| auth.language | id, locale | Separate CSRF form, explicit Apply button and current language |
| auth.icon | allowlisted name, size | Consistent inline decorative paths. No arbitrary HTML. |
| auth.form-input | name, type, label, autocomplete, value, hint, required, icon | Generate unique label, ID, input and message IDs. Accept only safe non-password values. |
| auth.password-input | name, label, purpose, controlled IDs | Password manager-compatible input, visibility button, Caps Lock hint, no value attribute |
| auth.password-strength | input ID, policy | Localized requirements with text and meter. Never describe length as verified safety. |
| auth.field-error | field and ID | First localized message, referenced with aria-describedby alongside hint |
| auth.checkbox | name and label | Optional remember value 1 and private-device advice |
| auth.submit-button | label, busy label | Retain text width and keyboard activation. Never obscure a server response. |
| auth.feedback | severity, heading, details, actions | Alert summary, success, countdown and hold messages with safe action slots |
| auth.access | authorized state code | Minimal authenticated remediation page including logout. No membership details outside scope. |

Keep labels and validation inside field primitives. A separate stepper, pending-approval screen and design-only status pages add no value to the verified workflow. Use the same feedback component for notices and exceptions. Never embed a second form inside the primary one.

## 26. File and Folder Structure

Paths are project-relative. Braces expand to individual planned files. Reconcile changes with the working tree immediately before implementation. Future migration timestamp below assumes it remains later than the latest migration.

```text
MODIFY existing
  bootstrap/app.php
  routes/{auth,web,console}.php
  app/Http/Controllers/Shared/{Auth,Language}Controller.php
  app/Http/Requests/Shared/{Login,Register,Forgot,Reset}Request.php
  app/Models/User.php
  app/Providers/AppServiceProvider.php
  config/auth.php
  resources/views/welcome.blade.php
  resources/views/auth/{login,register,forgot,reset}.blade.php
  lang/{en,fil,ceb}/{auth,validation}.php
  vite.config.js
  resources/js/{app,admin}.js
  tests/TestCase.php
  tests/Feature/PlatformTest.php
CREATE
  database/migrations/2027_01_03_000000_add_email_verification_required_to_users_table.php
  app/Services/{AccessDestination,FarmerRegistration,PasswordRecovery}.php
  app/Http/Controllers/Shared/{Verification,AccountAccess}Controller.php
  app/Http/Middleware/{EnsureAccountReady,RememberSafeDestination,AuthResponseHeaders,PrivateStartSession}.php
  app/Http/Requests/Shared/Concerns/NormalizesEmail.php
  app/Rules/PasswordByteLimit.php
  app/Jobs/SendPasswordResetLink.php
  app/Notifications/{VerifyAccountEmail,ResetAccountPassword,PasswordChanged}.php
  resources/views/layouts/auth.blade.php
  resources/views/auth/{verify-email,access,error}.blade.php
  resources/views/components/auth/{brand-panel,carousel,header,language,icon}.blade.php
  resources/views/components/auth/{form-input,password-input,password-strength,field-error}.blade.php
  resources/views/components/auth/{checkbox,submit-button,feedback}.blade.php
  resources/css/auth.css
  resources/js/auth.js
  resources/js/protected-history.js
  resources/js/auth/{carousel,forms,password}.js
  public/images/auth/carousel/  (section 11 derivatives)
  docs/auth-assets.md
  tests/Feature/{Authentication,FarmerRegistration,AccessDestination,PasswordRecovery,EmailVerification,AuthSession,AuthInterface}Test.php
  tests/Integration/MySqlIdentityTest.php
  tests/js/auth-password.test.js
  tests/Support/AssertIsolatedDatabase.php
  phpunit.auth-mysql.xml
MOVE once if needed
  PalAI_Logo.svg → public/images/brand/PalAI_Logo.svg
```

No second User model or new credential provider. Do not modify config/database.php, established identity migrations, dashboard controllers or compiled bundles. Use deployment configuration for session flags. Reuse an existing shared primitive if the homepage ships first, eliminating a duplicated file. Keep component naming consistent with x-auth.*.

## 27. Routes and Controller Specifications

All paths use the web stack, CSRF for POST and localized responses. Preserve current names so callers and notifications continue to work.

| Method and path | Name | Handler and middleware |
|---|---|---|
| GET /login | login | Existing view auth.login, guest |
| POST /login | login.store | AuthController@login, guest and named login limits |
| GET /register | register | Existing auth.register, guest |
| POST /register | register.store | AuthController@register → FarmerRegistration, guest and registration limits |
| GET /forgot-password | password.request | Existing auth.forgot, guest |
| POST /forgot-password | password.email | AuthController@forgot → encrypted job, guest and recovery limits |
| GET /reset-password/{token} | password.reset | Existing auth.reset view with escaped fields, guest and private headers |
| POST /reset-password | password.update | AuthController@reset → PasswordRecovery, guest and reset limits |
| POST /logout | logout | AuthController@logout, auth, always reachable |
| POST /language | language | Existing LanguageController, CSRF, safe locale enum |
| GET /email/verify | verification.notice (new) | VerificationController@notice, auth and auth.session |
| GET /email/verify/{id}/{hash} | verification.verify (new) | Signed, limited. VerificationController@verify explicitly branches guest continuation before authenticated EmailVerificationRequest validation. |
| POST /email/verification-notification | verification.send (new) | VerificationController@send, auth, auth.session, resend limits |
| GET /account/access | account.access (new) | AccountAccessController single action, auth and auth.session. Return 403 hold or redirect when authority restored. |

For the signed link use a standard Request in the outer action. Only resolve EmailVerificationRequest from the container in the authenticated branch after signature validation. Prevent Form Request authorization from running on a guest. Check expiry and enrollment before fulfillment. Controllers delegate writes and route selection. Gate notification reads and updates alongside protected groups. Retain all existing role aliases and prefixes. Do not attach readiness to home, login, verification, logout, language or the hold route.

## 28. Database Field Mapping

NN means non-null. All timestamp defaults below are null unless specified. Confirm exact index identity before exception mapping.

| Form or system input | Table.column and type | Required, default, constraints | Validation and security |
|---|---|---|---|
| Identity | users.id bigint unsigned | NN auto-increment PK | Server only |
| Full name | users.name varchar(255) | NN, no default, nonunique | Required, trimmed, max 150 by existing rule. Escape display. |
| Email across flows | users.email varchar(255) | NN, users_email_unique | Valid address, max 255, normalized. No public lookup. |
| Mobile | users.phone varchar(32) | Nullable, null, no unique index | Optional contact only. Duplicates permitted. |
| Password / new password | users.password varchar(255) | NN, no default | Laravel bcrypt hash only. Never show existing hash. |
| Confirmation | No column | Request only | Required to match registration/reset password. Never flash. |
| Remember Me | users.remember_token varchar(100) | Nullable, null | Checkbox is boolean input only. Guard creates and rotates the stored value. |
| Role | users.role_id bigint unsigned | NN, default 1, indexed FK roles.id | Always bind server-resolved farmer on signup. No posted ID. |
| Role lookup | roles.name varchar(255) | NN unique, roles.id unsigned bigint PK | RoleName exact match. No role writes during signup. |
| Locale | users.locale varchar(3) | NN, default en | Derive trusted current en, fil or ceb. |
| Verified date | users.email_verified_at timestamp | Nullable | Successful ownership proof only. |
| Enrollment (new) | users.email_verification_required boolean | NN, default false | Set from server rollout policy, never from request. |
| Audit times | users.created_at and updated_at timestamps | Nullable | Eloquent timestamps. No last login field. |
| Reset email / secret | password_reset_tokens.email and token varchar(255), created_at timestamp | Email PK, token NN, time nullable | Broker hashes token. No token logging. |
| Session | sessions.id varchar(255), user_id bigint unsigned | PK and nullable indexed user ID, no FK | Managed by guard/session driver. No user-supplied session keys. |
| Session metadata | sessions.ip_address varchar(45), user_agent text, payload longtext, last_activity int | First two nullable, payload and indexed activity NN | Driver only. Restrict database and log access. |
| Membership identifiers | association_members.user_id and association_id bigint unsigned | NN FKs users.id and associations.id, pair unique | Only approved workflows after account creation. |
| Membership state | association_members.position and status varchar(255), joined_at timestamp | NN defaults member and pending, date nullable | Model transitions enforce permitted state changes. |
| Authentication event | audit_logs.actor_id and subject_id bigint unsigned, action and subject_type varchar(255), context JSON | Actor nullable FK, subject and action/type NN, context nullable | Existing UserSignedIn mapping. Minimal safe metadata only. |

## 29. Validation Rules

- **All forms.** Use existing Form Requests with a common normalization concern. Trim outer whitespace for email and name. Lowercase email consistently for lookup and new writes. Respect case-insensitive MySQL and do not rewrite historical records. Preserve plus aliases and dots. Skip normalization for nonstrings so validation handles arrays. No permissive raw input mass assignment.
- **Login.** Required email and password string, optional boolean remember. Use current valid credential lengths for existing users. Password bytes are never trimmed, lowercased or transformed. Limit request sizes at the HTTP boundary. Do not enforce signup strength during login.
- **Signup.** Name required string max 150, email required valid max 255. Phone empty → null. Accept Philippine mobile digits in 09 plus nine digits or +639 plus nine digits after removing spaces, hyphens and parentheses. Normalize to +639 followed by nine digits. Reject invalid nonempty formats with example pattern, never modify existing saved phone fields. No uniqueness promise or OTP. Ignore forged role_id, role, status, locale and verification inputs through explicit allowlisting.
- **New passwords.** Require confirmed string of at least 15 characters for new public signup and reset. Cap bcrypt input at 72 UTF-8 bytes and reject null bytes before hashing. Add a byte-count rule alongside Laravel string validation. Support spaces, Unicode, paste and password managers. Existing accounts keep their credentials. Do not retrofit the limit onto login. No mandatory symbol mix. Show length, byte budget and match feedback, using Unicode code points and TextEncoder in JS. Strength labels “Too short”, “Meets length requirement” and “Longer passphrase” (20+ characters) assess length only. No network password checks.
- **Forgot and reset.** Same email validation without exists or unique failure messages. Reset requires bounded nonempty token string (max 255) and confirmed new password. Explicitly whitelist safe old input on every failure, including broker and validation exceptions. Never repopulate password, confirmation or token from old input.
- **Authorization.** Keep validation separate from policy decisions. Membership and profile fields are absent from signup. Validate signed links with Laravel, not a handwritten signature function. Retain existing institutional provisioning rules in this scope. Schedule any broader password-policy alignment separately.

## 30. Animations and Micro-Interactions

Use ease-out cubic-bezier(.2,.75,.25,1) for entrances and standard cubic-bezier(.4,0,.2,1) for state changes. Keep feedback synchronous and animations interruptible.

| Element | Trigger, behavior and duration | Narrow screens and reduced motion |
|---|---|---|
| Page entrance | Ready, fade secondary decoration 340 ms ease-out. Form is immediately usable. | 200 ms tablet, static mobile |
| Login to signup | Normal navigation. Incoming title and support text fade 220 ms. No JS routing, step transitions or submission delays. | Static on small screens |
| Focus and hover | Border 150 ms standard, immediate focus outline, hover background 160 ms | Touch skips hover |
| Password | Toggle eye icon 150 ms, preserve selection and focus. Caps Lock hint on supported key events, clear on blur. | Same interaction without animation |
| Checklist | Input after first edit, meter scaleX 180 ms and textual changes. Validate confirmation on blur and submission. | Instant text at all sizes |
| Validation | Show errors immediately, icon fade 150 ms. No shake or color-only signal. | Same |
| Submit | On valid submit set aria-busy and prevent double submission. After 200 ms reveal spinner with 800 ms linear rotation. Clear on pageshow or failed navigation. | Static busy text for reduced motion |
| Success | Check stroke 240 ms ease-out once. Continue immediately. | Static check |
| Scenes | See §12. Crossfade includes a constant contrast scrim. Progress 7000 ms linear. One preview moves 3 px over 3500 ms once. | No tablet/phone autoplay or depth effects |

Reduced motion disables every transition, auto-advance and animated indicator. Use a text index and instantaneous user-driven changes. Avoid CSS hiding form content before JS. Never disable inputs before native FormData construction. Restore enabled buttons on browser back navigation.

## 31. Localization

Extend existing en, fil and ceb auth.php and validation.php dictionaries, preserving current keys. Organize additions by page, field, state, scene, password, email and access. Translate control names, aria labels, instructions, cooldown pluralization, errors, mail subject/body/action and fallback plain text. Use native English, Filipino and Bisaya names. Keep one HTML language tag based on the active locale. Retain 40% extra copy capacity.

Use existing POST language with CSRF and explicit submit. Guests retain the session choice, registrations capture it and returning users retain their stored preference. After login use stored locale for flashed messages. Reset jobs use the recipient’s locale where available. Verification and password-change notifications localize explicitly. Do not depend on a worker’s previous locale. Use localized MailMessage builders with translated closing, action and fallback text, and test final HTML and plain-text output for untranslated framework boilerplate.

For language change during reset use a fixed return action, not a posted URL. Modify Shared/LanguageController only for the auth form’s validated reset context. Reconstruct the GET from an encrypted, short-lived session continuation created on reset GET with a framework-generated random tab key. The form sends the opaque key only. Bind it to the session, expire within broker TTL, limit to three recent forms and clear on successful reset. If unavailable return to password.request with a neutral explanation. Other auth language forms use allowlisted page names. Never carry passwords across language navigation. Warn before abandoning partially completed fields. Use server-rendered feedback if scripting is off.

Require fluent Filipino and Cebuano review, especially for recovery, shared-device warnings and AI limitations. Run the existing DomainTest translation-key parity check. Keep domain enums free of application/Illuminate dependencies.

## 32. Security Requirements

**Trust boundaries.** The browser supplies untrusted fields. Laravel owns authentication and validation. MySQL owns constraints. Workers and mail providers handle short-lived sensitive links. Only authorized staff can provision privileged identities. Treat private devices and shared terminals differently through explicit remember consent.

| Control | Implementation and verification |
|---|---|
| Credential security | Use guard attempt, Laravel Hash, existing cast and broker. No custom cryptography or plaintext comparison. Apply the new length policy only to new public secrets. Keep password manager and paste support. |
| Request integrity | CSRF on every state-changing form including logout, locale and resend. Signed verification follows Laravel's dedicated link flow. Use named routes, same-origin actions, trusted hosts and HTTPS. No unrestricted return parameters. |
| Input and output | Form Requests, explicit fields, Eloquent bindings and escaped Blade. No raw query interpolation or unescaped error HTML. Hide passwords and tokens from serialization. Use standalone forms. |
| Access control | Web guard, auth.session, account.ready, role, policies and scoped resource checks. Correct credentials never imply unrestricted dashboard access. Recheck after remembered login and membership change. |
| Rate limits | Replace the shared numeric throttle with endpoint-specific named limiters. Use normalized identity digests and distinct prefixed IP keys in shared cache. Never put raw email, password or token in a key. Trust only known proxies. |
| Enumeration | Uniform login failure, duplicate signup redirect and forgot response. No delivery status, role, membership, verified state or account existence before credential proof. Compare known and unknown response timing under realistic load. |
| Logs | Preserve UserSignedIn and existing immutable audit conventions. Add only redacted event class, outcome, route name, correlation ID and internal actor ID after authentication to operational logs. Do not add unmapped audit action names because the current service has a fallback subject type. |
| Sensitive requests | Exclude password, password_confirmation, current_password, token, signature, recovery keys and CSRF fields from exception flash and telemetry. Configure server/proxy access logs to redact recovery and verification paths and queries. Suppress mail body logging and sanitize worker failures. No credentials in analytics, JS, browser persistence or screenshots. |
| Cache and transport | Private no-store, no-referrer on secrets, deny framing via CSP frame-ancestors, same-origin form actions, nosniff and no third-party pixels. Test CSP with production Vite assets separately from development HMR. |

**Proposed limiter defaults.** Login 5 attempts/minute per email and IP pair, 30/minute per IP across accounts. Use a dedicated failed-attempt counter for the pair and clear it on success. Registration 5/minute per IP and 3/hour per normalized email. Forgot 5/minute per IP and 3/hour per supplied email including unknown accounts. Broker throttle remains 60 seconds. Reset 5/minute per IP and email pair, 20/minute per IP. Signed verification 10/minute per IP. Resend per §20. Use a shared atomic cache store, distinct limit keys and a localized 429. Avoid rolling lockouts on the entire account. Measure shared-network impact before tightening. These are proposed operational defaults. See [OWASP authentication guidance](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html).

**Sensitive session routing.** Laravel’s installed StartSession stores full GET URLs. Substitute PrivateStartSession via the web middleware replacement hook, inheriting framework behavior and overriding only storeCurrentUrl to skip password.reset and verification.verify. Preserve constructor bindings, middleware priority and session locking. Delegate all unrelated routes unchanged. Unit-test against the locked framework version. Use the encrypted reset continuation from §31 for language changes and validation redirects or render the same view directly with 422 and explicitly supplied token. Do not use back() where no-referrer or history suppression would invalidate the form. Signed-link guests take the explicit §24 branch before auth redirects. Reject incoming sensitive URL parameters in unrelated requests and never expose them in logs.

**Recovery implementation detail.** The installed broker accepts a callback for sendResetLink. Capture the generated token only in worker memory for post-commit delivery, invoke the localized reset notification after the transaction and preserve the framework PasswordResetLinkSent event on successful delivery. No token in the queued request job. Serialize by users row for both issue and consume. The password change notice contains no link secret. Monitor queue failures without logging payloads.

## 33. Accessibility and Responsiveness

| Width | Required behavior and acceptance |
|---|---|
| 320 | 288 px available, logo and controls may wrap, remember and recovery link stack. No clipped error text. |
| 360, 375, 390, 430 | Form-first view, 16–24 px gutters, no desktop downloads. Password reveal and keyboard do not cover labels or action. |
| 768 | Centered single column, optional still only when enough height and data. No rotation controls. |
| 1024 | Two panels, 52/48. Inputs shrink within right track. Test landscape keyboard and short viewport. |
| 1366, 1440 | Form capped at 448 px, intentional white space, carousel controls below captions. |
| 1920 | Same maximum widths, dedicated crop and bounded caption. No enlarged form or stretched logo. |

Target WCAG 2.2 AA. Place main form before decorative panel in DOM, preserve logical focus order and provide skip to form. Label all inputs and connect hint and errors. Mark invalid fields only after validation. Announce summary once. Use autocomplete username for login email, current-password for login, name, tel, email and new-password for signup and recovery. Use inputmode email/tel, disable email autocorrection and capitalization. Do not block password managers. Toggle visibility with type=button, controlled field ID, clear accessible label and state. Restore obscuring on page restore. Keep feedback text visible beyond color.

Test 200% text enlargement, 400% reflow, forced colors, keyboard-only, TalkBack, NVDA and VoiceOver. Allow vertical scrolling and safe-area padding. No keyboard trap, forced focus on initial mobile load or hidden overflow workaround. Minimum interactive area 44×44 px. Use CSS logical margins, min-width zero and wrapping labels. Core GET, POST, errors, resend, password reset and language flows must work without JS. On unsupported clients the only loss is decorative behavior.

## 34. Performance Optimization

- Add auth.css and auth.js inputs to existing Vite configuration. Retain the other four entries. Do not import admin, mapping, journal, home animation or Axios bundles. No dependency additions. System fonts avoid blocking requests.
- Use desktop media sources and a tiny inline neutral fallback so hiding the panel also prevents desktop network fetches. Load first visible image eagerly with explicit dimensions. Use AVIF/WebP and JPEG fallback. Decode one pending scene only when autoplay is eligible. Respect save-data and breakpoints before importing carousel.js. No third-party scripts.
- Initial compressed targets: CSS ≤30 KB, JS ≤20 KB, mobile art zero below 768, tablet still ≤90 KB and first desktop photograph ≤250 KB. Keep decorative layers outside layout flow and avoid repeated measurement. No HTTP request per keystroke.
- Target LCP ≤2.5 s, CLS ≤0.1, INP ≤200 ms. Record cold mobile and desktop production runs separately. Simulate a budget Android on limited bandwidth. Report field percentiles only when real measurement exists.
- Reuse the authenticated relationship within each request, query officer eligibility only for association users, and review indexes for session revocation. Queue delivery after commit, never hold row locks during network calls. Measure password verification at production costs without lowering security for throughput.

## 35. Architecture and Workflow Diagrams

The following diagrams represent the target flows. The verification gate, enrollment marker, recovery job and access service are additions to the verified application.

### 35.1 Authentication system architecture

```mermaid
flowchart LR
    B[Browser and Blade forms] --> W[Laravel web stack]
    W --> F[Form Requests and limits]
    F --> C[Shared controllers]
    C --> G[Web session guard]
    G --> U[Eloquent User and Role]
    U --> D[(Existing MySQL)]
    G --> S[Database sessions]
    S --> D
    C --> P[Password broker]
    P --> D
    C --> E[Events and encrypted jobs]
    E --> M[Approved mail transport]
    E --> A[Existing audit listener]
    A --> D
    W --> R[Readiness and role policies]
    R --> H[Existing dashboards]
```

### 35.2 Login sequence

```mermaid
sequenceDiagram
    actor Visitor
    participant Web as LoginRequest
    participant Auth as AuthController
    participant Guard as Laravel web guard
    participant DB as MySQL
    participant Access as AccessDestination
    Visitor->>Web: POST login with CSRF
    Web->>Auth: Validated fields after limits
    Auth->>Guard: Attempt credentials and remember choice
    Guard->>DB: Retrieve user by email
    DB-->>Guard: Provider identity or none
    alt Invalid credentials
        Guard-->>Auth: Failure
        Auth-->>Visitor: Generic failure
    else Valid credentials
        Guard-->>Auth: Authenticated
        Auth->>Auth: Regenerate session and audit once
        Auth->>Access: Check role and eligibility
        Access-->>Visitor: Notice, hold or authorized destination
    end
```

### 35.3 Registration sequence

```mermaid
sequenceDiagram
    actor Farmer
    participant Request as RegisterRequest
    participant Service as FarmerRegistration
    participant DB as MySQL
    participant Mail as Verification listener
    Farmer->>Request: Name, email, optional phone and confirmed password
    Request->>Service: Normalized allowed fields
    Service->>Service: Hash and resolve enrollment policy
    Service->>DB: Begin transaction and resolve farmer
    alt New email
        Service->>DB: Insert user with role and locale
        Service->>DB: Commit
        opt Enrollment required
            Service->>Mail: Registered after commit
        end
    else Existing email or unique conflict
        Service->>DB: End without changing existing identity
    end
    Service-->>Farmer: Same login redirect and neutral status
```

### 35.4 Database entity relationships

```mermaid
erDiagram
    ROLES ||--o{ USERS : assigns
    USERS ||--o{ ASSOCIATION_MEMBERS : has
    ASSOCIATIONS ||--o{ ASSOCIATION_MEMBERS : contains
    USERS ||--o{ FARMS : owns
    USERS o|..o{ SESSIONS : "logical user_id"
    USERS o|..o| PASSWORD_RESET_TOKENS : "logical email"
    USERS o|--o{ AUDIT_LOGS : "optional actor"
    USERS {
        bigint id PK
        bigint role_id FK
        string email UK
        string name
        string phone
        string locale
        string password
        timestamp email_verified_at
        boolean email_verification_required "proposed"
        string remember_token
    }
    ROLES {
        bigint id PK
        string name UK
    }
    ASSOCIATION_MEMBERS {
        bigint id PK
        bigint association_id FK
        bigint user_id FK
        string position
        string status
    }
    ASSOCIATIONS {
        bigint id PK
        string name
    }
    FARMS {
        bigint id PK
        bigint user_id FK
    }
    SESSIONS {
        string id PK
        bigint user_id
    }
    PASSWORD_RESET_TOKENS {
        string email PK
        string token
    }
    AUDIT_LOGS {
        bigint id PK
        bigint actor_id FK
    }
```

Dashed session and reset relationships are logical lookups only. The membership pair is jointly unique. Audit subject links depend on subject_type.

### 35.5 Role-based dashboard redirection

```mermaid
flowchart TD
    L[Authenticated] --> R{Known role}
    R -->|No| X[Access hold]
    R -->|Yes| V{Verification required and incomplete}
    V -->|Yes| N[Verification notice]
    V -->|No| O{Association role}
    O -->|Yes| A{One active officer membership}
    A -->|No| X
    A -->|Yes| T{Allowed intended GET}
    O -->|No| T
    T -->|Yes| P[Recheck route and policy]
    T -->|No| D{Role}
    D -->|farmer| F[farmer.dashboard]
    D -->|association| S[association.dashboard]
    D -->|admin| H[admin.dashboard]
```

### 35.6 Password reset workflow

```mermaid
flowchart TD
    A[Forgot form] --> B[Validate and limit]
    B --> C[Encrypted job]
    C --> D[Uniform browser response]
    C --> E[Worker calls broker]
    E -->|Unknown or throttled| F[No disclosure]
    E -->|Issued| G[Send reset URL after commit]
    G --> H[Reset form]
    H --> I[Lock identity and validate through broker]
    I -->|Invalid| J[Request new link]
    I -->|Valid| K[Hash password and revoke sessions]
    K --> L[Consume reset record and commit]
    L --> M[Notify and return to login]
```

### 35.7 Email verification workflow

```mermaid
flowchart TD
    A[New registration] --> B{Enrollment enabled}
    B -->|No| C[Normal sign-in]
    B -->|Yes| D[Queue signed email]
    D --> E{Valid signature and time}
    E -->|No| F[Sign in for resend]
    F --> D
    E -->|Yes| G{Signed in}
    G -->|No| H[Encrypted continuation and login]
    H --> I{Matching account}
    G -->|Yes| I
    I -->|No| J[Deny and offer sign-out]
    I -->|Yes| K[Mark once and renew session]
    K --> L[Resolve authorized destination]
```

### 35.8 Association approval workflow

```mermaid
flowchart TD
    A[Farmer workspace] --> B[Request membership]
    B --> C[Pending membership]
    C --> D{Authorized decision}
    D -->|Approve| E[Active member]
    D -->|Reject| F[Rejected]
    F --> B
    E --> G[Suspended or left]
    G --> B
    H[DA administrator] --> I[Provision new authorized officer]
    I --> J[Assign association role]
    J --> K[Activate officer membership]
    K --> L[Officer workspace]
    L --> D
```

### 35.9 Session lifecycle

```mermaid
stateDiagram-v2
    [*] --> Guest
    Guest --> Renewed: Credentials accepted
    Renewed --> Restricted: Verification or authority missing
    Renewed --> Ready: Access allowed
    Restricted --> Renewed: Recheck after approval or verification
    Ready --> Restricted: Membership revoked
    Ready --> Expired: Idle timeout
    Restricted --> Expired: Idle timeout
    Expired --> Renewed: Valid remembered login
    Expired --> Guest: No valid recaller
    Ready --> Revoked: Logout or reset
    Restricted --> Revoked: Logout or reset
    Revoked --> Guest: Fresh guest session
```

### 35.10 Authentication component hierarchy

```mermaid
flowchart TD
    L[layouts.auth] --> H[Header and language]
    L --> M[Main content]
    L --> B[Brand panel]
    B --> C[Carousel or still]
    M --> A[Feedback and status]
    M --> F[Page form]
    F --> I[Form input and label]
    F --> P[Password input]
    P --> S[Requirement checklist]
    I --> E[Field error]
    P --> E
    F --> R[Remember checkbox]
    F --> T[Submit button]
    M --> U[Secondary account links]
    L --> Z[Approved policy links]
```

## 36. Phased Implementation Roadmap

All commands are for **future implementation**. Use paths relative to §26. Build and run tests only in an isolated development checkout. Complete §37’s database isolation gate before any test using a database. Do not deploy individual intermediate phases. Keep verification enrollment disabled until the entire release passes.

### Phase 1 — Existing Authentication and Database Audit

**Objective and dependencies.** Freeze a verified baseline from the checkout, read-only schema access and installed dependencies. Confirm role values and behavior before edits.

- [ ] Record current route names, guard, broker, mail readiness, locale behavior and middleware order without exporting secrets.
- [ ] Reconcile §5 against server metadata and inspect unique constraints, duplicate normalization risk and officer eligibility via aggregate checks only.
- [ ] Create the isolated test bootstrap and separate MySQL suite. Assert the resolved target before any schema setup. Record a sanitized baseline in the asset and release register.

**Create** docs/auth-assets.md, tests/Support/AssertIsolatedDatabase.php and phpunit.auth-mysql.xml. **Modify** tests/TestCase.php for the pre-trait guard. **Database** read-only metadata in the app, disposable test connections only elsewhere. **Risk** cached configuration or an inherited connection overriding test settings. **Gate** baseline tests reproducible, guard proven to reject any unapproved target before connection writes.

**Verify** `php artisan --version`, `php artisan route:list --except-vendor -v`, `php artisan event:list`, `npm ls --depth=0`, then `php artisan test --filter=PlatformTest` only after isolation.

### Phase 2 — Authentication Design System

**Objective and dependencies.** Build a consistent public shell after Phase 1 and rights review.

- [ ] Transfer or reuse the original logo and inventory approved imagery. Add auth entries without removing other inputs.
- [ ] Create responsive shell, header, icons, notices, outlined fields, checkbox, password and button primitives. Verify labels and no-script content.
- [ ] Add home-derived tokens, initial language keys and tests for response markup and unique IDs.

**Create** layouts/auth, all §26 auth components, auth.css, auth.js, AuthInterfaceTest and approved image derivatives. **Modify** vite.config.js, asset register, locale auth dictionaries. **Database** none. **Risk** generic app styles or duplicate branding. **Gate** correct aspect ratio, visible focus and no form clipping at 320 and 1024 px.

**Verify** `npm run build`, `php artisan test --filter=AuthInterfaceTest` and `php artisan test --filter=DomainTest`.

### Phase 3 — Login Page

**Objective and dependencies.** Deliver genuine database-backed session login with §12 scenes and §13 controls using Phase 2 components.

- [ ] Replace login view, bind the form to login.store, add separate remember boolean and safe errors. Keep credentials out of flashed input.
- [ ] Implement normalized email and credential-only attempt. Set remember duration, named limits and successful session renewal.
- [ ] Bind visibility, Caps Lock, submit state and basic carousel navigation. Retain exactly one audit event.

**Create** NormalizesEmail concern, auth/forms.js, auth/password.js, auth/carousel.js and AuthenticationTest. **Modify** login view, LoginRequest, AuthController, routes/auth.php, AppServiceProvider and auth.js. **Database** existing users, roles, sessions, audit logs and cache. **Risk** accidentally passing remember as a credential or rate-limiting every shared device together. **Gate** existing logins work, uniform failure, remember opt-in and session ID change verified.

**Verify** `php artisan test --filter=AuthenticationTest`, `npm run build` and inspect cookie properties in an isolated HTTPS browser session.

### Phase 4 — Registration System

**Objective and dependencies.** Add the short public form, enrollment marker and duplicate-safe transaction after validated identity rules.

- [ ] Create the additive migration and test it against isolated fixtures including existing unverified users. Keep enrollment off.
- [ ] Implement explicit farmer binding, password rules and neutral new/duplicate result. Add localized validation and front-end parity checks.
- [ ] Update the existing public flow test to log in explicitly after registration and before changing language. Preserve the forged role assertion and meaningful sign-in audit counts.

**Create** §15 migration, FarmerRegistration, PasswordByteLimit, FarmerRegistrationTest and auth-password.test.js. **Modify** User, RegisterRequest, AuthController, register view, config/auth.php, auth/password.js, validation dictionaries and PlatformTest. **Database** add only the flag in the disposable target, preserve keys and roles. **Risk** race errors and automatic login expectations. **Gate** same response for new/duplicate, no privileged creation or duplicate account, no writes on failure.

**Verify** `php artisan test --filter=FarmerRegistrationTest`, `node --test tests/js/auth-password.test.js`, `php artisan test --filter=PlatformTest`.

### Phase 5 — Role-Based Authorization

**Objective and dependencies.** Centralize destination and hold decisions before activating verification. Use established roles and membership rules.

- [ ] Add AccessDestination, role allowlist, officer check and safe intended GET capture. Retain existing EnsureRole.
- [ ] Wire auth.session and account.ready to role groups and notifications. Add hold page, authenticated guest handling and safe exceptions.
- [ ] Cover all nine direct role-to-dashboard requests, scoped policies, unknown roles, inactive officers and suspended farmer membership.

**Create** AccessDestination, EnsureAccountReady, RememberSafeDestination, AccountAccessController, auth/access and AccessDestinationTest. **Modify** bootstrap/app.php, routes/web.php, routes/auth.php and AuthController. **Database** existing membership rows and enrollment marker, no DDL. **Risk** redirect loops, broken profile access or officer access without authority. **Gate** holds never redirect to themselves, cross-role requests deny and unrelated roles retain access.

**Verify** `php artisan route:list --except-vendor -vv`, `php artisan test --filter=AccessDestinationTest`, `php artisan test --filter=PlatformTest`.

### Phase 6 — Password Recovery and Email Verification

**Objective and dependencies.** Make all email flows functional using the installed broker, signed links, isolated inbox and working queue.

- [ ] Implement recovery job, notifications, serialized issue/reset and session revocation. Protect session URL history and reset validation returns before sending any links.
- [ ] Add verification contract, signed routes, authenticated notice, cooldown, verification continuation and post-commit events. Ensure disabled enrollment never sends verification mail.
- [ ] Cover expired, reused and wrong-account links, mail failures, concurrent resets and legacy accounts. Update legacy broker tests to run the encrypted job synchronously under test with fake notifications and capture the notification subclass.

**Create** PasswordRecovery, SendPasswordResetLink, three notifications, VerificationController, PrivateStartSession, AuthResponseHeaders, auth/verify-email, auth/error, PasswordRecoveryTest and EmailVerificationTest. **Modify** User, AuthController, ForgotRequest, ResetRequest, routes/auth.php, routes/console.php, bootstrap/app.php, AppServiceProvider, forgot/reset views, PlatformTest and config/auth.php. **Database** existing broker, users, sessions and queue. **Risk** duplicate notifications, token exposure or account lockout. **Gate** single delivery, expiry, encrypted jobs, one-time use, post-commit handling and legacy exemptions pass.

**Verify** `php artisan event:list`, `php artisan test --filter=PasswordRecoveryTest`, `php artisan test --filter=EmailVerificationTest`, `php artisan test --filter=PlatformTest`.

### Phase 7 — Homepage and Dashboard Integration

**Objective and dependencies.** Connect signed-in and guest navigation to completed access decisions.

- [ ] Update actual welcome actions, fallback to the shared homepage actions if implemented. Use role-safe authenticated targets and logout POST.
- [ ] Exercise intended GET, verification, account hold and logout. Preserve locale on logout and confirm browser Back cannot restore authorized operations.
- [ ] Add private response handling and a minimal protected-page bfcache revalidation hook via existing layout entries when needed. Keep all dashboard presentation intact.

**Create** AuthSessionTest and shared protected-history module in §26. **Modify** welcome, AuthController, AuthResponseHeaders, existing app.js and admin.js only to import the history handler, and AuthInterfaceTest. **Database** test sessions only. **Risk** stale user state or loops after a role change. **Gate** no guest links for authenticated accounts and no open redirects. Confirm login and logout from every dashboard.

**Verify** `php artisan test --filter=AuthSessionTest`, `php artisan test --filter=AuthInterfaceTest`, `npm run build`.

### Phase 8 — Animations and Localization

**Objective and dependencies.** Refine all interactions after stable server behavior and language review.

- [ ] Finish carousel timers, keyboard and swipe controls, progress, visibility pauses and reduced motion. Add requirement and success transitions.
- [ ] Localize every label, state and notification. Implement safe reset-language continuation using a constrained LanguageController branch.
- [ ] Verify keyboard flow, native POST and email rendering in all locales, including expanded mobile copy.

**Create** no new runtime files. **Modify** auth.css, auth.js, auth JS modules, LanguageController, §26 dictionaries, auth components, notification copy and AuthInterfaceTest. **Database** existing locale preference only during authorized use. **Risk** worker locale drift and loss of reset context. **Gate** parity, no lost link on language switch, no motion while typing, readable no-script pages.

**Verify** `php artisan test --filter=DomainTest`, `php artisan test --filter=AuthInterfaceTest`, `node --test tests/js/auth-password.test.js`, `npm run build`.

### Phase 9 — Security and Performance

**Objective and dependencies.** Validate actual session and delivery behavior against the built candidate.

- [ ] Review session storage, trusted proxies, cookie flags, rate-limit boundaries, cache and log redaction. Confirm no sensitive old input. Check that PrivateStartSession preserves normal session ordering.
- [ ] Inspect first-load bytes, third-party requests and DOM states. Compress approved images, lazy-load eligible slides and recheck contrast.
- [ ] Measure credential failure paths, recovery and duplicate handling with isolated fixtures. Record only aggregate outcomes. Confirm no session persistence after reset.

**Create** MySqlIdentityTest. **Modify** AppServiceProvider, bootstrap/app.php, security middleware, relevant tests, docs/auth-assets.md and image derivatives only as needed. **Database** private disposable MySQL and test worker. **Risk** SQLite masking collation, locks and session differences. **Gate** all §32 controls evidenced, §34 budgets met and logging reviewed.

**Verify** `vendor/bin/phpunit -c phpunit.auth-mysql.xml`, `php artisan test --filter=AuthSessionTest`, `npm run build`, `git diff --check`.

### Phase 10 — Testing and Final Verification

**Objective and dependencies.** Prove the complete release, data compatibility and recovery path after all previous checks.

- [ ] Run §37 across all required widths and roles. Include localized email previews, token reuse, two browsers, screen readers and disabled JS.
- [ ] Compare authorization behavior, protected screenshots and isolated identity fixtures. Rehearse migration and §40 rollback with enrolled accounts.
- [ ] Record builds, approvals, baseline deltas, remaining blockers and release decision. Require operator approval before any production action.

**Create** no runtime files. **Modify** tests and release evidence register only unless a defect is confirmed. **Database** isolated targets only. **Risk** untested queue or live connection leakage. **Gate** §§41–42 pass, no unrelated changes or account modifications.

**Verify** `php artisan test`, `vendor/bin/phpunit -c phpunit.auth-mysql.xml`, `node --test tests/js/*.test.js`, `npm run build`, `git diff --check`. Use `vendor/bin/pint --test` on changed PHP paths only.

## 37. Testing and Quality Assurance

### Isolation gate before any test setup

Default phpunit.xml targets SQLite memory and array sessions. Existing RefreshDatabase tests can erase the configured target if misdirected. Use a clean test checkout without cached live configuration. In tests/TestCase.php invoke the isolation assertion immediately after the framework application boots in createApplication and **before** database traits run. Fail unless testing mode and either exact SQLite memory or the isolated MySQL suite are selected. Never rely on a check after parent::setUp. Verify connections for session, broker, cache, jobs and reporting cannot fall through to a real application connection.

Create a disposable MySQL 8 instance with just a dedicated palai_auth_test database and a database-scoped user lacking grants on other schemas. Inject connection settings through test infrastructure. No secrets in XML. In phpunit.auth-mysql.xml include only tests/Integration, explicitly select testing mode, isolated connection, database sessions, array mail, local fake or sync queue and isolated cache. Reject configuration cache, external overrides or a mismatched selected schema. Confirm selected database name using a read-only query after validating the target and before any writes. Never use palai, palai_demo or the legacy database. Simulate a bad target with inert configuration values without connecting.

Apply the existing migration chain only inside the disposable instance. Use synthetic fixtures and dedicated parallel processes for true concurrency and committed callbacks. Avoid wrapping after-commit or concurrency tests in an outer transaction. Dispose of the isolated instance through test infrastructure only. Never export production data into tests.

### Automated matrix

| Suite | Scenarios and required assertions |
|---|---|
| AuthenticationTest | Correct login for each role, incorrect password, unknown email, mixed casing, malformed inputs, previous shorter passwords, remember on/off and throttling. Assert identical failure semantics, guard authentication, one sign-in audit and no password flash. |
| FarmerRegistrationTest | Valid name/email, null and repeated phones, Philippine formatting, missing fields, malformed arrays, mismatch, Unicode byte limit, forged role/status/locale/verification, duplicate address. Assert Hash::check, FK to farmer, no dependent rows, no autologin, one enrollment event only after commit. |
| MySqlIdentityTest | Verify actual collation, unique race, missing-role rollback, membership pair constraint, session purge, simultaneous reset submissions with a single winner, issuance versus consume ordering and unchanged historical identity fields after migration. Compare hashes only within assertions, never print them. |
| AccessDestinationTest | Three-by-three role matrix, guest GET redirects, unauthorized writes, admin/association provisioning, revoked or ambiguous officer authority, pending/rejected/suspended/left farmer membership, shared notifications, paid entitlements and safe intended routes. Missing role never creates admin access. |
| PasswordRecoveryTest | Known/unknown response parity, per-email cooldown, worker failure, expired and superseded links, invalid email/token, successful reset, replay, old password rejection, rotated recaller, PasswordReset once, preserved verification, no sensitive previous URL. |
| EmailVerificationTest | Policy off/on, legacy null exemption including admin and officer, new farmer notice, resend server throttling, expired or modified signature, wrong account, signed-out continuation, verified idempotency and notification count. Test status changes during an active session. |
| AuthSessionTest | Session ID renewal, CSRF token replacement on logout, logout POST only, cookie flags, anonymous restoration, stale session, remembered return, reset across two clients, blocked raw/external intended paths and no private cache. |
| AuthInterfaceTest | Correct actions and CSRF inputs, escaped values, labels, error IDs, no password value, one H1, utility and legal links, missing image fallback, three locales and slider control names. |
| PlatformTest and DomainTest | Preserve current audit semantics. First explicit login replaces old signup auto-login. Post-reset login remains the second UserSignedIn. Use realistic synthetic long passphrases on new-password requests. Maintain identical translated keys and dependency boundaries. |
| Node built-in tests | Pure requirement feedback for empty, 14/15/20 code points, multibyte 72/73-byte boundary and confirmation. JS and server decisions agree. No runtime packages. |

### Browser and operational matrix

- Chromium, Firefox and Safari on desktop, Android Chrome and iOS Safari. Exercise every width in §33 with long translations, autofill, soft keyboard, portrait/landscape, slow network, short viewport and failed image. Verify no console errors, form jumps or stray protected asset requests.
- Perform signup → inbox → signed-out verification → login → farmer dashboard and alternate login-first flow. Verify two independently opened reset forms, invalidation after use and locale changes. Repeat institutional login with active and revoked authority. Verify no officer creation through public forms.
- Use an isolated HTTPS browser with CSRF actually enabled. Framework tests commonly bypass CSRF. Verify missing CSRF produces 419, no GET logout, secure cookies, stale Back behavior, cross-tab logout and throttling. Inspect redacted server events without retaining cookies or links.
- Keyboard traverse, use password manager generation/paste, switch visibility during typing, pause slider, swipe, use screen reader and test no script. Enable reduced motion mid-transition. Check text contrast over each photo. Automated checks supplement manual WCAG review.
- Compare normalized login, signup and recovery outcomes in an isolated fixture set for enumeration differences. Collect no real addresses or secrets. Verify failures remain recoverable if mail, session storage or cache is unavailable. Test queue latency and dead-letter alerts with synthetic mail.

## 38. Deployment and Configuration Requirements

This is a future operator checklist. No deployment or installation is part of writing this document.

1. Inventory production schema and protected account compatibility read-only. Confirm backups, recovery drill, change window, exact MySQL release and an application rollback version that understands the marker. Prepare a stop condition for unexpected DDL locks or altered unrelated tables.
2. Build from existing lockfiles in a clean workspace. Review Composer lifecycle hooks before using them. Use `npm ci` and `npm run build` for deployment assets. For ordinary local development after setup use `composer run dev`. Do not introduce a starter kit or rebuild the database.
3. Configure the service by purpose using managed secrets outside source control. Example placeholders only below. Keep the existing application encryption key. Ensure trusted proxy and host policy matches the canonical origin.
4. Apply only the reviewed additive migration after explicit release authorization. Deploy compatible code and Vite manifest together with enrollment initially off. Restart long-lived workers on the same release. Confirm migration and config cache alignment. Retain access to historical accounts.
5. Use a real staging inbox, synthetic recipients and localized templates to verify delivery, callback origin, signature integrity, retry, clock synchronization, expiry, redaction and reset revocation. A log mailer is unsuitable. Register the expired-token cleanup schedule and ensure the scheduler runs.
6. Enable new-enrollment verification after mail and support sign-off. If policy requires verification before accepting any public signup, temporarily hold new registrations while enabling. Do not enable it for historical accounts by inference. Ensure all running nodes use the same policy before reopening registration.
7. Observe successful and failed sign-in rates, 403/419/429/5xx, verification completion, worker lag, bounced messages and recovery failures. Use aggregated counts only. Pause enrollment or roll back the candidate on widespread lockout, broken signed URLs or private data exposure. Never log raw URLs or generate production demo accounts to monitor health.

| Purpose | Placeholder or requirement |
|---|---|
| Public link origin | https://app.example.invalid replaced by approved HTTPS origin |
| Delivery transport | Authenticated SMTP with TLS at mail.example.invalid or approved managed transport |
| Sender | PalAI at no-reply@example.invalid replaced by verified sender and domain |
| Credentials | Inject through approved secret manager only. No local log transport for real links. |
| Local testing | Mail fake or isolated capture inbox with synthetic addresses only |
| Queue and cache | Dedicated monitored worker, encrypted sensitive jobs and shared atomic rate-limit storage |
| Sessions | Existing database storage, production cookie controls in §22, consistent encryption key |
| Policy and support | Official privacy, terms, sender identity and approved contact channel |

## 39. Risks and Mitigation

| Risk | Detection and mitigation |
|---|---|
| SQL dump mistaken for live schema | Compare metadata before migration. Reject status checks or profile inserts based on the dump. |
| Locking out established users | Default-false enrollment and explicit per-row decisions. Test old null verification timestamps with every role. |
| Duplicate registration leaks identity | Neutral guest redirect, no availability check endpoint, no mass assignment, unique conflict handling and timing review. |
| Password changes break fixtures | Apply policy only to new public passwords, update affected test fixtures and retain older-login coverage. |
| Existing notification tests assume direct send | Fake the worker boundary and assert the new subclass and broker URL. Separate commit-sensitive MySQL tests. |
| Officer identity exists without a valid membership | Read-only aggregate preflight, no reassignment, generic hold and authorized remediation. Never suspend an entire farmer for one group. |
| Middleware changes affect unrelated sessions | Inherit session behavior and limit history exception to two named GETs. Test language, notices, redirects and app/admin session persistence. |
| Mail, signing host or time skew | Verify HTTPS proxy handling, configured origin, queue worker clocks and real staging delivery before enabling enrollment. |
| Image or claim unapproved | Still-color fallback, concept labels, consent ledger and no placeholder partner logos. |
| Poor performance on shared phones | No mobile slideshow downloads, opt-in remembered device, logout visibility and low-memory browser testing. |
| Consent or policy language unresolved | Require owner review. No fabricated terms links or collection of unsupported consent state. |
| Authentication maintenance while seeing production traffic | Separate deployment approval, read-only operational checks, no tests or fixture seeders against the primary database. |

## 40. Rollback Strategy

1. For a visual defect roll back templates and matching Vite manifest together. Keep the authorization layer and schema active.
2. For delivery failure pause new enrollment or close registration per policy. Marked identities must continue to verify. Preserve sign-in for unrelated users and allow authenticated resend after recovery. Do not clear flags or manufacture verified timestamps.
3. For an access-control regression deploy a compatible last-known release that understands the marker. If only pre-marker code exists, keep affected routes under maintenance until a compatibility patch is deployed. A blind downgrade would bypass required verification. Drain or pause incompatible workers, preserve recoverable queued work and refresh configuration coherently.
4. Default database rollback is to leave the additive column in place. Migration down must refuse to remove it if any enrolled rows remain. Only if unused, after explicit approval, backup and compatibility confirmation, reverse this migration alone by dropping the new column. Never revert older migrations or restore stale user tables over newer accounts.
5. Recheck all role landings, verification holds, password resets, membership restrictions and session logout with isolated fixtures and authorized smoke checks. Record incident scope and operator decision without secrets.

## 41. Final Acceptance Criteria

- [ ] **Experience** — polished login and registration, consistent homepage tokens, official brand, accessible agricultural carousel, stable form, smooth reduced-motion alternatives and complete mobile layouts.
- [ ] **Identity** — persistent MySQL farmer creation, correct role FK, hashed credentials, duplicate protection, legacy logins and historical identity records preserved. No unauthorized institutional enrollment.
- [ ] **Access** — correct default and intended destinations, wrong-role denials, immediate membership reevaluation, valid officer scope and unchanged protected business permissions.
- [ ] **Recovery** — functioning mail delivery, generic forgot flow, valid single-use resets, session revocation, signed verification and protected resend without historical lockout.
- [ ] **Sessions** — Remember Me opt-in works, successful login renews session, CSRF logout clears authentication and multiple-device behavior matches §22.
- [ ] **Integration** — guest and authenticated home actions work, all three languages persist as specified, translated notifications pass and existing dashboards remain functional.
- [ ] **Evidence** — isolated PHP, MySQL and JS tests, production build, browser and accessibility matrix pass. No secret-bearing artifacts, unintended database changes or unrelated regressions. Deployment and rollback rehearsed.

## 42. Complete Implementation Checklist

- [ ] Confirm installed stack, real schema, permissions, baseline tests, test isolation guards and current route names.
- [ ] Approve asset rights and copy, reuse the shared logo and deliver first-paint shell, utility row, labels and feedback.
- [ ] Ship verified email/password login, Remember Me, app-specific throttling and successful session regeneration.
- [ ] Add and safely test the enrollment marker, farmer-only transaction, validation parity, duplicate handling and registration confirmation.
- [ ] Wire access decisions, three role groups, officer eligibility, verification holds, safe return destinations and shared notification protection.
- [ ] Deliver forgot/reset pages, encrypted job, broker serialization, single-use checks, password change notification and revocation.
- [ ] Deliver signed verification, masked notice, safe continuation, resend throttling, failure handling and legacy exemption.
- [ ] Align homepage actions, CSRF logout, role-specific redirects, languages and Back navigation.
- [ ] Complete carousel, mobile image gating, native fallback, keyboard behavior, error focus and motion preferences.
- [ ] Review credentials, logs, cookies, CSRF, mail infrastructure, private headers, user privacy and least privilege.
- [ ] Run all isolated suites, browser matrix, performance reviews and production build with the existing dependencies.
- [ ] Record release gates, obtain policy and delivery approval, verify rollback safety and assign monitoring ownership.

**Outstanding inputs before release.** Approved photo rights, fluent copy and mail review, verified sender and support contact, policy URLs, infrastructure approval for the additive migration, and owner acceptance of the new-registration sign-in step and verification rollout. Global account deactivation and phone-based authentication would require separate business rules and are outside this release.
