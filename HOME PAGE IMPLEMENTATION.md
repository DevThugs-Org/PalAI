# PalAI public homepage implementation plan

Prepared 2 January 2027 · Laravel working tree · Design and delivery specification only

## 1. Executive Summary

Make the public home page answer three questions within the first screen. What can I do for my rice farm? What does the product look like? Where do I start? Lead with a Filipino farmer in a real field, a legible season record and a clear route to farmer registration. Give officers and DA reviewers a way to inspect their workflows without exposing private dashboards.

Ship a server-rendered, bilingual page at the existing root. Keep one stable headline while visitors explore product views. Demonstrate the proposed Digital Twin through a clearly marked, offline-capable calculation within the loaded page. Keep public content independent of operational records. This document authorizes no changes to live data, roles, billing, dashboards or services.

## 2. Project Context and Objectives

- Primary success path — a new farmer can explain PalAI, switch to Bisaya and reach registration without opening a menu. Returning users reach the correct dashboard in one action.
- Secondary path — an officer, DA reviewer or evaluator can find role boundaries, distinguish available tools from concepts and inspect the workflow without signing in.
- Test comprehension with farmers and officers using their own phones. Ask them to find loss reporting and explain whether a simulated figure is a promise. Any confusion about eligibility, cost or forecast certainty requires a copy revision.
- Deliver a homepage only. Exclude new prediction models, map integrations, account types, checkout, lead collection, analytics trackers and changes to authenticated screens.

## 3. Existing Codebase Analysis

| Evidence inspected | Consequence |
|---|---|
| `routes/web.php`, `resources/views/welcome.blade.php` | Named view route home renders a banner and guest links or role dashboard link through layouts.base. Replace the view body and give it a dedicated layout. |
| `composer.json`, `package.json`, `vite.config.js` | Laravel ^12, Vite ^7, Tailwind ^4 via its Vite plugin. Four entries cover app and admin CSS/JS. Composer dev already runs Vite, server, queue and logs. |
| `resources/css/app.css`, `resources/js/app.js` | Global header, main, nav, form, article and typography rules plus farming journal bootstrap. Omit both entries on home. |
| `resources/css/admin.css`, admin Blade components | Established forest headings, light sage surfaces, green actions and stroke icons. Reuse values and visual conventions. Keep home independent of admin scripts and markup contracts. |
| `routes/auth.php`, role route files, `routes/modules/farmer-health.php`, `README.md` | Farmer registration, role-specific workspaces, assessment, weather and estimate screens exist. Production integration readiness requires separate confirmation. |
| `app/Services/ForecastService.php`, `SubscriptionBillingService.php` | Historical harvest quantities and expenses by season, association subscription periods and activation. No approved public per-hectare tariff or Twin entitlement identified. |
| Shared LanguageController and Locale enum | Existing POST persists session and signed-in preference. Preserve en, ceb and fil. |
| Root SVG and public asset inventory | Original wordmark available. No reusable campaign photography, public interface captures or local webfont identified in tracked image inventory. |
| `tests/Feature/ExampleTest.php`, `PlatformTest.php` | Root status and language behavior have baseline coverage. Add home-specific assertions. |

Read the [structure plan](PalAI_Project_Structre_Plan.md), [domain plan](PALAI_DDD_Plan.md), [DA dashboard plan](DA%20ADMIN%20DASHBOARD%20IMPLEMENTATION%20PLAN.md), [DA UX plan](ENHANCING%20DA%20ADMIN%20UI%20%26%20UX%20PLAN.md), [map proposal](MAP%20INTEGRATION%20PLAN.md) and [historical modules plan](docs/superpowers/plans/2026-12-22-palai-modules.md) as context. Follow the current routes and services where plans differ. Keep map work separate. The README describes the former React journal as retired. Ignore historical data-reset instructions.

## 4. Reference Website Analysis

[Reference landing page](https://palaii.vercel.app/landing) returned Vercel 404 NOT_FOUND in Chromium at 1440×820 and 375×820. The web reader also failed. The supplied desktop Image #1 is the visual evidence. Live interactions, font family, animation timings, mobile breakpoints and content below the captured area remain unverified. All mobile behavior below is proposed.

| Desktop observation from the 1920 px capture, approximate displayed pixels | Design decision |
|---|---|
| Pale green canvas, thin header rule, compact leaf mark, three central links and outlined sign-in. Content spans roughly x513–1397. | Retain quiet framing and a single strong green action. Widen the content cap and give the supplied wordmark room. |
| Hero begins about 46 px below header. Left column roughly 405 px, right image 439×472, gap 40 px. Bold tight sans heading over two lines, readable left-aligned paragraph and adjacent actions. | Retain rhythm and editorial imbalance. Use fluid heading sizes and wrap actions before translations collide. |
| Aerial paddies, mountain haze, drone, plotted boundaries, overlapping phone and small evidence labels. | Keep field texture and foreground product detail. Replace drone and unsupported disease imagery with a farmer, a real record and an explicit illustrative label. Enlarge captions. |
| Next heading and two rounded photo panels align to the same edges. | Preserve the transition from human to field scale. Alternate image spreads with interactive lists, a dark simulation and a plain FAQ. Avoid duplicating tiny phone screens. |

## 5. Target Audience and User Experience

| Visitor | First question | Path and outcome |
|---|---|---|
| Rice farmer using limited data | Can I keep a season record in Bisaya? | Header language → farm feature → registration. Text works before images arrive. |
| Chairperson or president | What can authorized officers manage? | Roles → association preview → login. Explain officer provisioning. |
| DA administrator | How do I review submitted cases? | Roles → assistance preview → login. No self-service admin creation. |
| Institutional evaluator | What is available and what is being explored? | Feature status → Twin assumptions → access terms → evidence, when approved. |

## 6. Creative and Visual Direction

Use the lines of irrigated paddies as a recurring visual motif. Start at eye level with a grower, move closer to a rice leaf, then pull back to an illustrated plot. End at harvest. Keep natural light, local tools and believable planting stages. Reserve glass for the sticky header and one opaque-backed overlay. Use a single dark forest section for the Twin. Keep the brand’s orange inside the logo. Use generous margins and typographic scale to create emphasis.

## 7. Homepage Information Architecture

```mermaid
flowchart TD
  H[Header] --> A[Home hero]
  A --> B[Recognition if verified]
  B --> C[About]
  C --> D[Features]
  D --> E[Digital Twin simulation]
  E --> F[How it works]
  F --> G[Roles]
  G --> I[Product previews]
  I --> J[Impact or record example]
  J --> K[Access and pricing]
  K --> L[FAQs]
  L --> M[Final action]
  M --> N[Footer]
  A --> R[Register or dashboard]
  G --> S[Login or dashboard]
```

Header order and targets — Home #home, About #about, Features #features, How It Works #how-it-works, Digital Twin #digital-twin, FAQs #faqs. Keep the requested menu order even though the Twin follows Features in the story. Track active links by document position. Other IDs are #recognition, #roles, #previews, #impact, #access, #start and #footer. Never link to an omitted block.

## 8. Desktop and Mobile Layout Specifications

Use the following grid spans at ≥1024 px. Below 768 px maintain reading order in one column. Tablet rules override mobile first. Keep imagery inside its grid track.

| Block | Desktop, 12 columns | Tablet, 8 columns | Phone, 4 columns |
|---|---|---|---|
| Header | 80 px high, mark left, centered links when space permits, controls right | 72 px with menu | 64 px, logo, language, menu |
| Hero | 5 copy + 7 art, centered vertically, 64 px top and bottom | Stacked copy then wide crop | Text and actions first, art 5:4, controls below |
| Recognition | Centered horizontal marks | Wrap pairs | Static list, text first |
| About | 5 photo, 1 gutter, 6 narrative | 4 + 4 | Narrative before leaf detail |
| Features | 5 list + 7 preview | 3 + 5 | Inline disclosures |
| Twin | 7 map + 5 figures | Map above paired figures | Controls above map and vertical results |
| Journey | 4 steps column + 8 illustration | 4 + 4 | Vertical numbered timeline with inline details |
| Roles | Tabs across top, 5 copy + 7 image | 4 + 4 | Wrapped controls and one panel |
| Previews | 10 centered, adjacent controls | Full width | Single cropped detail, controls below |
| Impact | Four aligned figures or one ledger | Two columns | Single list with units |
| Access | 4 heading + 8 comparison | Full width | Stacked definition lists |
| FAQ | 4 heading + 8 questions | Full width | Full-row summaries |
| Closing | 7 copy over shaded image | 6 copy | Separate solid copy block and crop |
| Footer | 4 brand + 3 links + 3 support + 2 language | Two columns | Stacked link groups |

## 9. Section-by-Section Implementation

### 9.1 Navigation

Use a sticky header over the light canvas. Add a 1 px sentinel above it. When it leaves view apply a translucent white fill, border and blur with an opaque fallback. Provide a skip link to #main. Underline the current anchor and set aria-current="location". Observe section starts against the header offset, keep the previous indicator through unlisted sections and handle hash reloads. Use scroll-padding-top equal to header height plus 16 px.

At widths below 1280 px or when translated controls exceed available width, show a disclosure below the header with links and account actions. Keep language available outside. Button exposes expanded state and controls ID. Escape returns focus, selecting a link closes and focuses its heading, outside click closes, desktop resize resets. Use normal document navigation semantics, cap open height at remaining dynamic viewport height and permit vertical scrolling. Without JS display a wrapping link list in flow.

### 9.2 Hero

**Smarter Rice Farming Starts with PalAI.**

“Keep your rice plots, crop photos, expenses and harvests in one place. Use AI-assisted leaf screening to decide what needs a closer look.”

Keep H1 and Get Started plus Explore Features (#features) fixed across slides. Omit Watch Demo until an approved, captioned demonstration exists. Add a downward arrow link labeled About PalAI. Avoid forcing viewport height.

Place a farmer on the right third, leaving a quiet lower left for one foreground panel. The three manual scenes reuse a single field photograph. Switch the panel between a season record, leaf assessment request and harvest ledger. Use legible HTML excerpts with “Sample record” and a View screen link that selects the matching preview. Keep one small status chip in the top corner. On phones move text overlays below the image and drop the chip. No upload affordance or fake buttons.

### 9.3 Recognition

Omit by default. Verify the proposed Young Farmers Challenge Season 6 regional title, year, national qualification and university affiliation independently against an official result or approved letter naming the recipient. Record evidence URL, date, wording, logo rights and approver. Distinguish an individual award from a platform award. One item gets a linked text line, two to four a static strip, five or more a manual scroll-snap list with labeled previous/next. No implied endorsement.

### 9.4 About

**From a field observation to a season record.** Explain how photos, handwritten expenses and harvest notes can be difficult to compare across a season. Pair a close-up of a grower inspecting rice with three short paragraphs on organizing records, reviewing observations and using Bisaya. Link to the workflow. Never claim measured savings.

### 9.5 Core features

Build one grouped selector with four headings — Crop health, Planning, Farm records, Community and access. Use a native disclosure per feature with a stroke icon and visible status. Enhance at tablet width into a vertical tab list with an adjacent preview. Use one selected item at a time, default to farm records. Reuse the relevant preview assets. Mobile opens the details beside their own trigger. Make each destination a real link.

| Group / feature and icon | Benefit and release status | Visual → CTA |
|---|---|---|
| Crop health · AI-assisted disease screening · scan leaf | Submit a rice leaf photo for review. Integration-dependent. Current labels cover healthy and leaf blast, with uncertain results possible. | Request screen → See assessment preview |
| Crop health · Recommended actions · clipboard | Read reviewed guidance when enabled for the language. Availability conditional on agronomist review. | Guidance availability illustration → Read screening FAQ |
| Crop health · Weather · cloud | Check timestamped temperature when a provider is available. Automated weather advisories remain unverified. | Observation time illustration → Read connection FAQ |
| Planning · Digital Twin · layers | Explore a proposed field model. Simulation only. | Plot outline → Try scenario |
| Planning · Yield and income · chart | Compare historical harvest and expense averages after three qualifying harvested seasons per measure. Income prediction is proposed. | Two historical measures → Explore sample calculation |
| Farm records · Digital farm management · field | Organize boundaries, plots, crop seasons, activities and costs. Implemented. | Season view → See workflow |
| Farm records · Income and loss reporting · receipt | Record harvests and expenses and submit loss evidence. Avoid implying automatic income accounting. Implemented loss workflow. | Synthetic ledger → See reporting step |
| Community · Associations · people | Request membership and let authorized officers review active member records. Implemented. | Officer view → Explore association role |
| Community · DA assistance · helping hand | Browse programs and submit an application for review. Implemented. | Application stages → Read assistance FAQ |
| Community · Agricultural materials · book | Read published resources. Implemented. | Resource list illustration → Get Started |
| Community · Bisaya · languages | Use the Cebuano interface. Implemented, guidance availability varies. | Translated excerpt → Focus footer language selector |

Use explicit text tags “Available”, “Requires connected service”, “Requires approved guidance” and “Concept”. Show status at the individual claim level for mixed features. On hover or focus tint the icon and underline the action. Only activation changes selection.

### 9.6 Digital Twin

**Explore a season on a sample plot.** Persistent heading label “Digital Twin concept · Simulated data”. Use an original SVG plan view with two fictional adjacent plots, north arrow, field paths and a stage legend. No GPS, private boundaries, live tiles or implied satellite feed. Provide equivalent native radio controls for Plot A and Plot B, also selectable by clicking the corresponding shape. Selected plot has a solid outline and pattern. Stage is a fixture, never inferred.

| Illustrative input | Plot A | Plot B |
|---|---:|---:|
| Area | 1 ha | 0.5 ha |
| Stage | Tillering | Heading |
| Assumed harvest | 4,000 kg | 1,800 kg |
| Assumed cost | PHP 45,000 | PHP 23,000 |

Use a second radio group for base and 10% lower harvest. Hold illustrative price at PHP 20/kg and cost constant. Show all assumptions and units adjacent to results. Calculate projected kg = base kg × scenario factor, gross = kg × assumed price, balance = gross − assumed costs. Calculate in integer centavos. Plot A base balance is PHP 35,000 and Plot B lower balance is PHP 9,400. Draw labeled horizontal bars for gross and costs on a shared zero-based scale. Keep figures and table visible without animation. Use a single polite result summary on deliberate changes. Default to A/base. Render a static base comparison if scripts fail.

Give a scenario-specific prompt such as “Compare your recorded costs with the lower harvest case.” Never recommend treatment or claim forecast accuracy. State that the assumptions are fictional, exclude unlisted costs and do not guarantee returns. No data is stored or sent.

### 9.7 How it works

Use an ordered list with a thin connecting SVG stroke. Each step expands a short explanation and selects an illustration. Keep all step names in DOM.

1. Register as a farmer or log in. Institutional accounts follow their existing provisioning process.
2. Add your farm and record its boundary. Association membership can be requested separately.
3. Create plots and a crop season. Show a boundary diagram without promising interactive satellite mapping.
4. Log work and expenses. Submit a leaf photo if screening is configured.
5. Check assessment status, available guidance and observations. Flag uncertainty and missing services.
6. Record harvests, compare costs and submit eligible loss reports with evidence. Distinguish calculated sample income from saved records.

### 9.8 Roles

Provide Farmer, Association officer and DA administrator tabs. Default to Farmer for every visitor. Farmer panel shows plots, seasons and assistance with Get Started. Officer panel explains member management, farm verification, authorized records and provisioned chairperson/president access. DA panel shows program and application review, materials and reporting. Both institutional panels use Login. Use an approved crop of each workspace. No selector changes permissions. Signed-in actions always use the visitor’s own dashboard.

### 9.9 Product previews

Order the gallery as farmer overview, season record, assessment request, harvest record, association membership, DA assistance queue and agricultural report. Use actual, reviewed interfaces captured with fictional fixtures. Each caption identifies the task and role. Show mapping and weather only if a working screen is captured and approved. Keep the conceptual Twin outside this gallery. Use a browser frame for wide screens and a real mobile capture on phones. No screenshot is an interactive form.

### 9.10 Impact

Default to **What a season record brings together** with a short visual sequence of planting date, field notes, expenses and harvest weight. Never query user tables, counts, seeded records or dashboards for marketing. Replace only after an approved aggregate snapshot exists. For each metric require label, definition, unit, scope, reporting date, source link, approver and review expiry. Verify unique farmers, active associations, non-overlapping mapped area, farms and open programs separately. Suppress stale or incomplete entries. Use counters only for approved values.

### 9.11 Access and pricing

Ship **How access works** as a comparison of farmer registration, officer access and authorized DA access. Explain that active paid association periods enable announcements and association reports, subject to current terms. Link farmers to registration and officers to login. No evidence establishes a public farmer price, free tier, Twin subscription or per-hectare amount. Omit prices, checkout and premium promises. Before adding amounts require dated owner approval of currency, area basis, minimums, billing interval, included features, renewal, cancellation and taxes. Reconcile with billing rules and publish conditions next to the amount.

### 9.12 FAQs

Use native details/summary with stable IDs. Allow multiple open questions. On anchor navigation open the target and focus its summary. Provide localized versions of these answers.

| ID and question | Answer direction |
|---|---|
| faq-purpose · What is PalAI? | A rice farm record and decision-support platform for Philippine growers and agricultural teams. |
| faq-users · Who can use it? | Farmers can register. Officers and DA administrators need authorized accounts. |
| faq-screening · How are leaf photos assessed? | A connected service reviews submitted photos for supported labels. Results can be uncertain. Consult an agricultural specialist before acting. |
| faq-twin · What is a Digital Twin? | A proposed digital representation of a field. The example uses invented plot data to compare scenarios. |
| faq-assistance · How do I seek assistance? | Sign in, check open programs and eligibility, submit the requested details and follow review status. Approval is not guaranteed. |
| faq-language · Is Bisaya available? | Choose Bisaya in the language menu. Some guidance depends on local review. |
| faq-privacy · Who can see my information? | Access depends on role and association membership. Authorized officers may see active member records. Uploaded evidence uses private storage. Link only to approved privacy text. |
| faq-access · Can I subscribe to the Twin? | The example demonstrates a concept. No Twin offer is advertised here. |
| faq-connection · Do I need internet? | Plan to connect for login, saving records, submitting images and refreshing weather. No offline synchronization promise. |

### 9.13 Closing action

**Grow Smarter. Farm Better. Start with PalAI.** Pair “Start your next season with a farm record you can return to.” with Get Started and Login. Use a harvest photograph with a forest scrim behind copy. On signed-in views show one dashboard action and change supporting text to “Return to your workspace.”

### 9.14 Footer

Show the original wordmark on white, one-sentence purpose, grouped anchors, role links, language form, current copyright year and Back to top. Render contact, official social accounts, privacy and terms only from approved destinations. Use a descriptive visible label for every external destination. Require policy review before public launch. No dead links, guessed addresses or empty link groups.

## 10. Complete Design System

Define CSS custom properties under .home in the dedicated stylesheet. Import Tailwind 4 there. Prefix component classes with home- and avoid global selectors shared across pages.

| Token | Value | Usage |
|---|---|---|
| forest / heading | #0B3B2A / #173D27 | Twin background and titles |
| primary / hover / pressed | #236B3B / #18552E / #103C2C | Solid action with white text |
| secondary / accent | #0B5A3C / #C9EC6B | Text links and lime on forest |
| canvas / surface / tint | #F6F7F0 / #FFFFFF / #E4F0E3 | Page, panels, selected item |
| body / muted | #202B23 / #51685E | Light surfaces only |
| divider / control | #DFE8DF / #607765 | Decorative rules and required outlines |
| focus / inverse focus | #0B5A3C / #C9EC6B | 3 px ring with 3 px offset and solid contrasting gap |
| success / caution / error | #18552E / #754400 / #9B2525 | On white with text and icon |
| glass / shadow | rgb(255 255 255 / 92%) / 0 12px 36px rgb(11 59 42 / 12%) | Header blur 12 px, floating preview only |

Use system-ui, -apple-system, "Segoe UI", sans-serif with real 400, 600 and 700 weights. No remote font requests. Set numeric displays to tabular figures. Avoid uppercase paragraphs.

| Style | 320–767 | 768–1023 | ≥1024 | Line height / tracking |
|---|---:|---:|---:|---|
| H1 | 36–48 | 52 | 56–72 | 1.06 / −0.035em |
| H2 | 28–34 | 38 | 44–52 | 1.14 / −0.025em |
| H3 | 21 | 24 | 28 | 1.25 / −0.015em |
| Lead | 18 | 19 | 20 | 1.5 / normal |
| Body | 16 | 16 | 17 | 1.6 / normal |
| Controls / caption | 16 / 14 | 16 / 14 | 16 / 14 | 1.45 / normal |

Values in px at a 16 px browser default. Convert to rem. Interpolate ranges with clamp between breakpoint endpoints, cap at 1440. Limit prose to 62ch and hero text to 38ch. Balance titles without fixed line breaks.

- Spacing scale in px — 4, 8, 12, 16, 20, 24, 32, 40, 48, 64, 80, 96, 120. Section gaps 56/80/112 at phone/tablet/desktop. Group labels sit 12 px above headings.
- Center max 1248 px. Outer gutters 16/24/40/64 at 320/768/1024/1440. Grid gaps 16/20/24/32. Use minmax(0,1fr) tracks.
- Radius 10 px controls, 16 px mockups, 24 px photos, 32 px wide stage, 999 px badges. Resting panels use a 1 px rule. Hover elevation 0 4px 12px rgb(11 59 42 / 10%).
- Buttons min-height 48 px, 12×20 px padding, 8 px icon gap. Primary solid, secondary white outlined, tertiary underlined text, inverse lime with forest text. Hover darkens, pressed moves 1 px, selected adds check or underline, unavailable actions are omitted. Disabled controls explain why and keep readable labels.
- Original line icons on 24×24 viewBox, 1.75 px rounded strokes, rendered 20 or 24 px. Hide decorative SVG from assistive technology. Give icon-only buttons accessible names and visible focus. No emoji icons.
- Preserve image ratios in section 15. If media fails retain caption, reserved geometry, alt text and a solid surface. If only one item remains hide carousel controls. Never expose an indefinite loading state.

## 11. Component Architecture

```text
layouts.home
  welcome
    home.navigation → brand, language, actions, icon
    main
      hero → actions, carousel, picture
      recognition → verified evidence only
      about → picture
      features → tabs, icon, picture
      twin → sample field, inputs, table, chart
      workflow → ordered disclosures
      roles → tabs, picture, actions
      previews → carousel, picture
      impact → metrics or record sequence
      access → comparison, actions
      faq → native disclosures
      closing → picture, actions
    home.footer → brand, language, icon
```

Use anonymous Blade components and escaped translations. Layout owns head, locale, skip link, assets and main slot. Welcome owns order, approved content and section visibility. Section components own headings and semantics. Shared contracts below use unique section prefixes for IDs.

| Primitive | Input and responsibility |
|---|---|
| brand / icon | Brand renders one linked SVG image with alt PalAI. Icon accepts an allowlisted name and size. No raw external markup. |
| actions / language | Actions accepts context and intended guest action. Language takes a unique prefix and uses the existing POST. |
| picture | Approved basename, dimensions, sizes, alt and priority. Render typed sources and fallback. Only first hero is high priority. |
| tabs | Prefix, item keys, trigger labels and corresponding panel slots. JS links controls to panels after successful setup. |
| carousel | Prefix, label, slide slots and timed-play permission. Render a list with captions before enhancement. |
| twin | One shared fixture passed from Blade using safe JSON encoding. Render the base values and their assumptions server-side. |

## 12. Animation and Interaction Specifications

Motion tokens — out = cubic-bezier(.2,.75,.25,1), standard = cubic-bezier(.4,0,.2,1), linear = linear, drift = ease-in-out. Durations below are milliseconds. Reduced motion also turns off smooth scrolling, automatic progression and animated counters. Keep focus changes immediate.

| Target and purpose | Trigger | Desktop motion, duration and easing | Mobile | Reduced motion | Performance guard |
|---|---|---|---|---|---|
| Header readability | Sentinel exits | Fill and border 180 standard | Solid fill 120 | Instant solid | Toggle class once, no blur animation |
| Active link orientation | Section crosses header | Underline scaleX 160 out | Active text in menu | Static underline | Observer, no layout reads per scroll |
| Menu discovery | Toggle | Narrow desktop fade and translate 8 px 180 out | Same 150 | Instant | Hidden links inert when closed |
| Anchor continuity | Link activation | Native smooth scrolling, browser timing/easing | Native | Instant | Preserve hashes and history |
| Reading progress | Document scroll | Top 2 px line scaleX 0–1 linear with scroll | Same | Hide | CSS scroll timeline when available, otherwise omit |
| Hero hierarchy | First paint | Secondary copy and controls rise 10 px 320 out, 50 stagger | Fade 180 | Visible | H1 and LCP photo always visible |
| Section and image reveal | First 15% visible | Rise 14 px and fade 360 out, image scale 1.02→1, 60 stagger up to 3 | 6 px 220 | Visible | Observe small children once, never hide tall sections |
| Field depth | Hero in viewport | Background shifts up to 8 px over scroll, linear | Off | Off | CSS view timeline only, clip art locally |
| Floating status and ambient light | First hero view | Chip ±3 px and gradient layer opacity .08→.14, one 4000 drift cycle | Off | Static | Transform and opacity only, no looping repaint |
| Button, icon and arrow feedback | Hover, focus, press | 2 px arrow travel, 160 out, press 90 standard | Press only | Color only | Hover-capable pointers only, permanent focus ring |
| Preview elevation and image detail | Hover or focus within | Translate −2 px and scale image 1.025, 200 out | Static | Border change | Clip only image, never outline |
| Tabs and role switch | Selection | Incoming panel fade 180 out | 120 fade | Instant | Reserve media box, no outgoing focus |
| Step line and SVG | Step activation | Stroke dash reveal 320 out | Static line | Completed line | One short path per step |
| Chart comparison | Plot or scenario change | Bars scaleX from left 300 out | 180 | Final values | Text updates immediately, no canvas |
| Hero / gallery | Manual change or gallery playback | Crossfade 280 standard / slide 320 out | Snap 200 out for buttons, native swipe timing | Instant | Adjacent slides only, no cloned IDs |
| Verified counters | First visibility | 650 out integer interpolation | Final figures | Final figures | Single animation frame loop, static accessible value |
| FAQ | Summary activation | Content fade 180 out and chevron rotate | 140 | Native toggle | Avoid measuring height, closing immediate |
| Closing light | First visibility | Scrim highlight fades once 500 out | Static | Static | Keep contrast layer fixed |

Use prefers-reduced-motion change listeners to stop active JS timers. Skip decorative effects on data saver. With scripting disabled every section stays readable. No scroll locking, scroll capture or artificial loading screen.

## 13. Carousel Implementation Strategy

- One initializer per root. Track current index, user play preference, visibility, timer and reduced-motion preference independently. Hero stays manual. Gallery begins paused and offers Play, Pause and Resume with an eight-second interval and visible elapsed line. A numbered “2 of 7” indicator always works.
- Label the region and slides in the active language. Put playback first in tab order, then Previous, Next and named pagination buttons with current state. Use 44 px hit boxes. Wrap indicators on narrow screens. Left/Right, Home/End operate only within carousel navigation. Never intercept page arrows globally.
- Use horizontal scroll snap inside the track for touch and trackpad. Preserve vertical pan and pinch zoom. Settle index from the most visible slide. For manual buttons navigate by track offset without moving the document. Wrap at ends on buttons only. Keep focus on the invoking control. Announce manual changes politely and disable announcements while playing.
- Pause on hover, focus, manual input, background tab or viewport exit. Require explicit resume after interruption. Deliberate Play can start while the play button retains focus. Never start automatically after returning to the tab. Clean intervals and observers on pagehide and restore on persisted pageshow.
- Links into the gallery use #preview-season and analogous IDs matching section 15. Resolve initial hash and hashchange before scrolling. Activate the target, then focus its caption. Without JS show a vertical list with working anchors. Exclude offscreen interactive descendants from tab order when enhanced.
- Load the first preview near viewport entry. Decode adjacent images on intent and avoid speculative downloads on constrained networks. Keep text and a stable aspect ratio while loading. On failure skip empty media, retain useful captions and allow navigation.

## 14. Content and Copywriting Guidelines

Use direct verbs — record, check, compare, apply. Say “harvest weight” for recorded kg and “yield per hectare” only for normalized measures. Describe AI as assistance with limits. Do not reuse the screenshot’s sheath blight, drone, free screening or institutional monitoring claims. Never promise approval, diagnosis, profitability, security certification or government endorsement.

Maintain an evidence ledger in the asset register. Require a named content owner, supporting reference, approval date and review date for each public claim. Remove expired claims at release review. No unverified quotes, logos, rankings or testimonials. Use localized dates and units with consistent kg, ha and PHP. Keep example labels visible even in cropped mobile layouts.

## 15. Image and Asset Requirements

**Logo transfer during implementation.** Move root `PalAI_Logo.svg` to `public/images/brand/PalAI_Logo.svg` unchanged after checking references, active content and external dependencies. Use Laravel asset() with the exact case. Preserve 1581×600 viewBox and original greens, lime and warm accents. Display at 132×50 CSS px desktop and 100×38 mobile, with 8 px clear space. Verify no clipping at 320 px. Use a light backing in the footer. Do not replace dashboard icons.

| Basename under public/images/home | Composition and variants |
|---|---|
| farmer-field | Consented Filipino grower in a Philippine rice field, soft morning light. Desktop 6:5 and mobile 5:4. Widths 480, 768, 1120, 1440. |
| leaf-inspection | Hands examining rice leaves, 4:5. Widths 480, 800, 1120. |
| harvest | Natural harvest scene with quiet left edge. 16:7 wide and 5:3 mobile. Widths 640, 1120, 1600. |
| previews/farmer, season, assessment, harvest-record, association, assistance, report | Capture authorized synthetic screens at 1440×900 and 390×844. Export readable 16:10 desktop and 4:5 mobile detail crops at 640 and 1280 widths. |
| social.jpg | 1200×630 field, logo on light panel, short safe-area title and no personal data. |

Name responsive files {basename}-{wide or mobile}-{width}.{avif,webp,jpg}. For single crops use wide. Use lossless WebP and PNG fallback for UI with fine text. No JPEG UI artifacts. Create the sample field, stage symbols and step diagrams as original inline SVG in the relevant Blade components. No live tiles or embedded mapping SDK.

Record license, permission, attribution, source, approved uses, subject consent, capture locale and alt text in the register. Remove EXIF and geolocation. Use fabricated identities in a controlled capture environment. Inspect names, photos, precise locations, browser chrome, contacts, identifiers, payments and notifications at 200%. Never publish raw private uploads. Until an approved capture exists use a labeled HTML illustration outside the real gallery. Hide missing gallery slides and retarget links to the associated workflow step. If no captures exist, publish the workflow alone and flag the gallery as pending.

## 16. Technical Architecture

Use Blade rendered by the existing view route, Tailwind base and utilities plus scoped CSS for layout and effects. Load one homepage ES module via Vite. Use native details, radio groups, buttons, CSS scroll snap, IntersectionObserver and matchMedia. Feature-detect observers and fall back to immediate rendering. Dynamically import the simulator and gallery when near view or immediately on relevant deep links. Leave native markup intact if imports fail.

React and Alpine would duplicate simple local state. GSAP and Motion add no necessary timeline behavior. Swiper adds overhead for two finite tracks. Lucide is visually compatible but unnecessary with a small original stroke set. Add none of these packages. Do not load admin CSS, journal JS, Axios, live weather, model calls, private APIs, database aggregates or third-party embeds.

Use a static PHP config array for approved optional evidence, public links and fictional scenario inputs. Empty collections by default for recognition and metrics. Supply localized labels by key. No homepage controller, public JSON endpoint, new migrations, cron, storage access or model changes. Keep session-specific HTML out of shared caches.

## 17. Proposed File and Folder Structure

Paths below are relative to project root. Brace lists expand to individual files. All are proposed except the explicitly marked existing paths.

```text
MODIFY
  resources/views/welcome.blade.php
  vite.config.js
CREATE
  resources/views/layouts/home.blade.php
  resources/views/components/home/{brand,icon,actions,language,picture,tabs,carousel}.blade.php
  resources/views/components/home/{navigation,hero,recognition,about,features,twin,workflow}.blade.php
  resources/views/components/home/{roles,previews,impact,access,faq,closing,footer}.blade.php
  resources/css/home.css
  resources/js/home.js
  resources/js/home/{navigation,tabs,carousel,twin,scenario,motion}.js
  lang/{en,ceb,fil}/home.php
  config/home.php
  docs/home-assets.md
  tests/Feature/HomePageTest.php
  tests/js/home-scenario.test.js
  public/images/home/  (exact derivative names and sizes in section 15)
MOVE
  PalAI_Logo.svg → public/images/brand/PalAI_Logo.svg
```

Add resources/css/home.css and resources/js/home.js to the existing Vite input array. Retain all four other entries and watch exclusions. Use home.js for bootstrap, scenario.js for pure math, twin.js for DOM binding, tabs.js for progressive selectors, navigation.js for menu/hash state, carousel.js for both tracks and motion.js for optional reveals. Avoid runtime-built Tailwind class names. No edits to routes, base layout, existing dashboards, dependency manifests or auth logic.

## 18. Dependencies and Installation Commands

Future implementation commands only. Use the repository lockfiles. Skip installation on a prepared checkout. No new package install is required.

```bash
composer install
npm ci
php artisan route:list --except-vendor
composer run dev
```

Run the long-lived dev command from the project root. Do not start a second Vite process. For a production asset build stop dev mode first, then run the following in a clean build workspace.

```bash
npm ci
npm run build
```

Verify the built manifest includes the home entries and no development hot-file override is deployed. No seeding or migration is needed.

## 19. Routing and Authentication Integration

| Interaction | Exact contract |
|---|---|
| Brand and Home | Existing GET / named home with #home |
| Guest Login / Get Started | Existing GET /login named login and GET /register named register. Preserve their existing forms and middleware. |
| Authenticated action | Reuse the welcome view’s role name plus .dashboard resolution. Expected names farmer.dashboard, association.dashboard and admin.dashboard. Replace duplicate guest buttons with one localized dashboard link. |
| Language | Existing POST /language named language with CSRF and locale. Preserve controller redirect back. |
| Features and previews | Same-page anchors only. Do not make authenticated screenshots or private routes public. |
| Privacy, terms, social and contact | No new routes in this release. Render only reviewed valid destinations configured in home.php. |

Keep section IDs unique and stable across translations. Do not add /landing, /demo, /pricing or dashboard impersonation. Approval of legal URLs is a release task.

## 20. English and Bisaya Localization

Use home.php groups meta, nav, actions, hero, recognition, about, features, twin, workflow, roles, previews, impact, access, faq, closing, footer and controls. Use stable keys for labels, alt text, captions, status messages and plurals. Pass translated fragments to JS using safe Blade serialization. Set html lang from the active locale.

Offer English (en) and Bisaya (ceb) prominently and retain Filipino (fil) to honor current account preferences. Render a native labeled select and submit button with separate IDs in header and footer. Do not silently overwrite locale. Store the current valid section hash in sessionStorage only on language submission when available, restore once on return, and tolerate blocked storage. Without JS rely on the existing redirect. No public locale URL variants.

Draft for fluent-speaker review — “Sugdi ang mas maayong pagdumala sa imong humayan uban sa PalAI.” Get Started → “Pagsugod”. Explore Features → “Tan-awa ang mga gamit”. Login → “Sulod”. Verify local terminology for crop cycles, disease uncertainty and loss evidence with a Cebuano-speaking farmer. Require Filipino editorial review too. Maintain 40% text expansion capacity. Use Intl formatting for display only. All scenario arithmetic remains independent of locale.

## 21. Responsive Design Strategy

| Width | Explicit check |
|---|---|
| 320 | 288 px content, compact language label with full accessible name, full-width hero actions, stacked controls, no clipped words. Move language form into disclosure if necessary while retaining a visible language trigger. |
| 375, 390, 430 | Actions wrap naturally. Use mobile crops, readable badges and full-width slide controls. Test long Bisaya summaries. |
| 768 | Activate eight tracks and vertical feature selection. Keep menu collapsed. Avoid assumptions about hovering. |
| 1024, 1180 | Twelve tracks, two-column hero and compact menu. Keep touch controls for tablets in landscape. |
| 1280, 1366 | Enable full header only when measured content fits. Recheck on font zoom, resize and language change. |
| 1440 | Cap content at 1248 px. Keep line lengths bounded and align outer edges. |
| 1920 and above | Extend backgrounds only. Keep hero photo inside cap and avoid oversized stretched captures. |

Use intrinsic sizes, max-inline-size 100%, min-inline-size 0, wrapping flex groups and logical spacing. Never hide body overflow to mask defects. Limit horizontal scrolling to explicit tracks. Support safe-area insets and landscape. On low-data connections skip prefetch and ambient motion, retain every text path and defer imagery until needed.

## 22. Performance Optimization

- Initial compressed budgets — HTML 45 KB, CSS 30 KB, initial JS 25 KB, mobile hero 150 KB, desktop hero 280 KB. Keep the mobile initial transfer below 300 KB before optional imagery. No autoplay media, tracking SDK, map library or external fonts.
- Make the LCP photo discoverable in initial HTML with eager loading, fetchpriority high, explicit dimensions, aspect ratio and matching source sizes. Use approximately 56vw for desktop capped at 714 px and viewport minus gutters on smaller screens. Avoid duplicate preload variants. Defer secondary imagery and decode asynchronously.
- Reserve media, captions and badges before loading. Limit continuous drawing to visible content. Animate transform and opacity wherever possible. Release observer subscriptions after one-time reveals. Measure long tasks and keep input handlers below 50 ms.
- Use versioned asset paths when replacing published media. Vite hashes CSS and JS. Cache immutable hashed assets separately from personalized HTML. Test production bundles without HMR on cold cache and a throttled low-end phone profile.

| Target | Evidence required |
|---|---|
| Lighthouse Performance ≥90, Accessibility ≥95, Best Practices ≥95, SEO ≥95 | Median of three mobile and three desktop production-build runs, store reports and regression deltas |
| LCP ≤2.5 s, CLS ≤0.1 | Lab traces plus 75th percentile field data when available, separate mobile and desktop |
| INP ≤200 ms | Exercise menu, tabs, scenario, accordion and carousel in performance tooling. Confirm 75th percentile with eligible field data. Lighthouse alone cannot certify INP. |

## 23. Accessibility and SEO

Target WCAG 2.2 AA. Use header, labeled navigation, main, sections with heading IDs and footer. One H1, H2 per section and H3 per subgroup. Include skip link, keyboard-visible focus, focus unobscured by sticky elements and alternative controls for swiping. Minimum 44×44 CSS px targets. Validate 4.5:1 body, 3:1 large text and control contrast over actual crops. Test 200% text enlargement and 400% zoom reflow. Use no color-only claims. Provide a text equivalent for charts. Respect forced colors and motion preferences.

For enhanced tabs use tablist, tab, tabpanel, aria-controls, aria-labelledby and one tabbable selected trigger. Use arrow keys by orientation, Home/End and Enter/Space manual activation. Do not steal keys from form controls. Without JS retain meaningful headings and native disclosures. Verify native summary behavior with screen readers. Show meaningful photo alt where content matters and empty alt for redundant backgrounds.

Title — “PalAI | Rice Farm Management for Filipino Farmers”. Description — “Organize rice plots, crop observations, expenses and harvests with PalAI. Explore AI-assisted leaf screening and agricultural assistance in the Philippines.” Localize both. Use absolute canonical from route('home'), og:type website, og:title, og:description, og:url, og:image, og:image:alt and large-image social card. Validate configured public host. Use WebSite JSON-LD with name, canonical URL and supported languages only. No review stars, prices or fabricated Organization claims. Avoid duplicate hreflang for session-only translations. Confirm crawlable guest HTML, valid robots policy and public image responses.

## 24. Phased Implementation Roadmap

All commands below are future checks in an isolated development or test workspace. Each phase depends on the previous accepted output. Component names map to exact Blade paths in section 17. Run browser checks against the dev server unless a production build is specified.

### Phase 1 — Project Audit and Design Foundation

**Objective and inputs.** Establish the route, asset and claim baseline using the current checkout, official SVG and supplied screenshot.

- [ ] Inventory role routes and locale behavior. Compare the current registration and assistance paths against sections 3 and 19.
- [ ] Create docs/home-assets.md with source, permission, claim status, dates and missing media. Inspect the logo, record its checksum and move it to the brand folder after checking references.
- [ ] Create config/home.php with empty optional evidence collections, approved-link allowlist and the section 9.6 sample inputs.

**Output and gate.** Brand and evidence inventory ready. Unapproved material remains absent. If the SVG has external dependencies, resolve with the brand owner before publishing. Verify with `php artisan route:list --except-vendor`, `rg -n 'PalAI_Logo' .` and `sha256sum public/images/brand/PalAI_Logo.svg`.

### Phase 2 — Design System and Reusable Components

**Objective and inputs.** Isolate the public shell using the verified brand and existing Vite pipeline.

- [ ] Add the two entries in vite.config.js and create home.css, home.js, layouts/home and the three home translation files. Establish grid, tokens and focus styles.
- [ ] Build brand, icon, picture, language and actions. Add reusable tabs and carousel markup with native fallbacks. Compose welcome using the existing auth conditions.
- [ ] Create HomePageTest for guest links, localized labels and each dashboard destination. Keep existing route responses and tests intact.

**Output and gate.** A working shell at / with no inherited journal, admin or generic form styles. Watch for missing Vite manifest entries. Verify `npm run build`, `php artisan test --filter=ExampleTest` and `php artisan test --filter=HomePageTest`.

### Phase 3 — Navigation and Hero Section

**Objective and inputs.** Provide fast account access and a stable first impression using approved farmer-field imagery.

- [ ] Build navigation and hero, wire navigation.js and the manual branch of carousel.js. Add skip, hash, menu and focus behavior.
- [ ] Implement the three panel states and fixed actions. Activate section links only when targets exist. Add the high-priority picture with intrinsic dimensions.
- [ ] Check all roles, language POST and narrow layouts with JS on and off.

**Output and gate.** No shifting H1, hidden actions or desktop menu collisions. Failed hero media leaves registration usable. Verify `npm run build` and `php artisan test --filter=HomePageTest`, then inspect network priority and keyboard order at 320 and 1440 px.

### Phase 4 — About, Recognition, and Core Features

**Objective and inputs.** Explain all eleven capabilities using the evidence ledger and leaf image.

- [ ] Build about, recognition and features. Add localized claim statuses and the four feature groups.
- [ ] Implement tabs.js and responsive disclosure enhancement. Preserve selection on breakpoint changes. Wire each action to an available target.
- [ ] Test empty evidence, missing previews and long translations in HomePageTest and the browser.

**Output and gate.** All eleven entries remain discoverable and no empty logo strip appears. Reject unsupported claims or a preview that implies unavailable functionality. Verify `php artisan test --filter=HomePageTest` and `npm run build`. Traverse every feature with the keyboard.

### Phase 5 — Digital Twin and Interactive Product Showcase

**Objective and inputs.** Deliver an explicitly fictional comparison and a separate gallery of approved product captures.

- [ ] Create twin, scenario.js and twin.js. Add SVG, equivalent radio controls, static summary, assumption table and live results.
- [ ] Add home-scenario.test.js for both plots and both scenarios, exact units and invalid selection recovery to defaults.
- [ ] Build previews, complete carousel.js, wire deep links, play/pause and lazy media. Inspect each capture against docs/home-assets.md.

**Output and gate.** Four correct balances, no data calls, no private evidence, clear separation of concepts and real screens. Avoid competing timers and hidden focus. Verify `node --test tests/js/home-scenario.test.js` and `npm run build`. Reload a direct slide link and test background-tab pause.

### Phase 6 — User Roles, Workflow, and Pricing

**Objective and inputs.** Connect the documented farmer journey with verified permissions and access terms.

- [ ] Create workflow, roles, impact and access. Connect shared tabs, role previews and auth-aware actions.
- [ ] Confirm six steps against current farmer screens. Check officer and DA descriptions against the authenticated route groups without changing them.
- [ ] Test the record-sequence fallback and empty, stale and approved evidence fixtures in HomePageTest. Exclude production model queries and unverified tariff strings.

**Output and gate.** Three role paths, correct account links and an access comparison without unsupported pricing. Ensure role switching never alters authorization. Verify `php artisan test --filter=HomePageTest` and `php artisan test --filter=PlatformTest`.

### Phase 7 — FAQs, Final CTA, and Footer

**Objective and inputs.** Resolve common concerns and close with a usable account path.

- [ ] Create faq, closing and footer. Add nine summary targets and localized answers. Register disclosure hash handling in navigation.js.
- [ ] Add the harvest crop, contrast layer, second language form and reviewed contact and policy links.
- [ ] Validate all anchors and footer links in HomePageTest. Test missing optional links, duplicate form IDs and authenticated action deduplication.

**Output and gate.** Each FAQ deep link opens the right answer. All visible destinations resolve. Escalate missing policy approvals before launch. Verify `php artisan test --filter=HomePageTest` and `npm run build`. Navigate back to top without a pointer.

### Phase 8 — Animations and Micro-Interactions

**Objective and inputs.** Apply section 12 to the complete page after interaction behavior is stable.

- [ ] Add motion.js, motion tokens in home.css and initialization in home.js. Implement one-shot reveals before decorative effects.
- [ ] Coordinate carousel.js and twin.js motion preferences, visibility, pause and teardown. Keep native fallback content visible.
- [ ] Profile scrolling and rapid selections. Remove visual effects that produce long tasks, contrast loss or motion after pause.

**Output and gate.** Reduced-motion mode has no decorative movement. No stuck invisible content on import failure. Verify `npm run build` and `node --test tests/js/home-scenario.test.js`, then record a browser Performance trace.

### Phase 9 — Responsive Design and Localization

**Objective and inputs.** Finish language and phone support with fluent reviewers and production-size media.

- [ ] Review lang/en, lang/ceb and lang/fil home files for identical key sets, grammar, units, labels and accessible names.
- [ ] Refine home.css, picture, language, navigation.js and tabs.js for every width in section 21. Check zoom, rotation, menu overflow and hash restoration.
- [ ] Add language persistence and fallback tests in HomePageTest. Record editorial and agricultural sign-off in docs/home-assets.md.

**Output and gate.** No clipped translations, horizontal page scrolling or broken POSTs. Existing Filipino preferences survive. Verify `php artisan test --filter=HomePageTest`, `php artisan test --filter=PlatformTest` and `npm run build`. Test a budget Android device with data saver.

### Phase 10 — Performance, Accessibility, SEO, and Testing

**Objective and inputs.** Validate the complete guest and signed-in page using production assets.

- [ ] Finalize layouts/home metadata, social image, responsive derivatives, home.css and JS chunk loading. Validate every public claim and link against the register.
- [ ] Complete HomePageTest and scenario test coverage. Run section 25, inspect screenshots and audit production bundles. Compare with baseline protected screens.
- [ ] Record mobile and desktop scores, unresolved field measurements, approval evidence and rollback version in docs/home-assets.md. Release only after blockers close.

**Output and gate.** Documented production candidate meeting section 27. Do not treat absent field data as a pass. Verify `npm run build`, `php artisan test`, `node --test tests/js/*.test.js` and `git diff --check`. Run Lighthouse through browser DevTools against the production build.

## 25. Testing and Quality Assurance

| Test surface | Procedure and expected result |
|---|---|
| Laravel feature suite | Use withoutVite for response assertions and an isolated test database for role fixtures. Assert guest registration/login, correct dashboard per role, a single H1, unique IDs, existing hash targets, locale POST, absent unverified claims and no raw private URLs. Verify root rendering without marketing tables. |
| Scenario unit tests | A base/lower balances PHP 35,000/27,000. B base/lower PHP 13,000/9,400. Assert gross, cost and kg independently, repeated selections deterministic and no floating currency drift. |
| Browser flow | Guest → Bisaya → feature → registration. Officer → role preview → own dashboard. DA user → FAQ → dashboard. Back/forward restores navigation correctly. Verify no console errors and no unexpected API requests. |
| Input and focus | Tab and reverse through header, disclosures, tabs, gallery, simulation and footer. Escape the menu, switch slides by keys and touch, pause with focus and check hidden items are skipped. |
| Failure modes | Disable JS, block storage, delay media, reject a dynamic import, remove optional evidence, simulate one or zero captures and toggle reduced motion mid-play. No broken navigation, phantom numbers or blank content. |
| Visual matrix | Sections 8 and 21 in Chromium, Firefox and Safari. Android Chrome and iOS Safari portrait/landscape. Compare en/ceb/fil, narrow desktop, 200% text and 400% zoom. Check scrollWidth against clientWidth. |
| Assistive technology | NVDA with Firefox or Chrome, VoiceOver with Safari and TalkBack on Android. Verify landmarks, summary announcements, accessible names, chart alternatives and no duplicate live updates. Use an available automated contrast/accessibility audit alongside manual checks. |
| Production checks | Validate canonical, translated titles, social crop and JSON-LD in rendered source. Inspect 404s, bytes, image requests and layout shifts. Capture section 22 evidence and rerun after any media change. |

Use test fixtures exclusively in automated tests. Never reset, seed or migrate the main database for homepage QA. Run a separate smoke test of login, registration, role dashboards and notifications with authorized test accounts. Keep screenshots and audit evidence free of personal information.

## 26. Risks and Mitigation

| Risk | Prevention and fallback |
|---|---|
| Reference unavailable or logo differs from screenshot | Treat the supplied SVG as authoritative. Review side-by-side desktop screenshots and approve mobile mockups independently. |
| Existing global CSS and Vite entry collisions | Dedicated shell and entries. Compare authenticated and login pages before and after build. |
| Fixture data mistaken for impact or prediction | Static approved content only. Persistent simulation labels, visible assumptions and zero marketing database queries. |
| Crop guidance or live services unavailable | Conditional wording, uncertainty text, reviewed translations and no live requests from home. |
| Layout density, low bandwidth and translation expansion | Cap desktop widths, simplify mobile overlays, defer gallery assets and prioritize text. |
| Unapproved imagery or institutional claims | Owner and consent register, omission rules and non-photographic workflow fallback. |
| Personalized HTML cached publicly | Keep session-aware responses private. Cache only public static assets at the edge. |
| Rollout failure | Deploy views and matching manifest together. Smoke-test guest and role entry paths. Monitor home errors, asset 404s and available performance reports. Restore previous views, assets and manifest together on regression. No data rollback. |

## 27. Final Acceptance Criteria

- [ ] Root remains home. All guest, signed-in and locale flows work. Only the public experience changes.
- [ ] Official logo appears at the specified ratio. Desktop and mobile compositions pass review with real authorized agricultural media.
- [ ] All fourteen section slots follow visibility rules. Eleven features, six steps, three roles and nine FAQs are complete. Unsupported recognition and statistics stay hidden.
- [ ] The Twin is explicitly simulated, usable without a map provider and accurate to the four arithmetic fixtures. The product gallery contains only approved interface captures.
- [ ] Every visible link works. All public claims, copy, privacy and pricing language have the necessary reviews. No seed counts, secrets, sensitive captures or fabricated affiliations appear.
- [ ] Keyboard, touch, no-script, reduced-motion, assistive technology and language checks pass. No page overflow from 320 through 1920+ px.
- [ ] Build, PHP and JS tests pass. Lighthouse category medians and lab budgets meet section 22. Track field metrics separately until enough samples exist.
- [ ] No added runtime package, migrations, dashboard changes, billing edits or new public data endpoints.

## 28. Implementation Checklist

- [ ] **Before development** — confirm baseline, asset ownership, approved copy and notification of unavailable services. Record all missing approvals.
- [ ] **Foundation** — transfer logo, add dedicated entries and shell, establish tokens and translation parity.
- [ ] **Story** — complete navigation, hero, recognition gate, about and all feature states.
- [ ] **Interaction** — complete scenario, gallery, role and workflow experiences including native fallbacks.
- [ ] **Trust** — verify access language, evidence expiry, privacy review, contact links, FAQ and closing actions.
- [ ] **Polish** — apply motion table, validate responsive crops, review all locales and produce social metadata.
- [ ] **Release** — attach QA results, verify protected pages, record remaining field measurements and test rollback.

**Outstanding inputs.** Obtain licensed local photographs, sanitized captures, fluent language review, verified institutional evidence, approved public contact and policy destinations, and any formal price schedule. Confirm inference, weather and agronomic review readiness before upgrading conditional claims. No proof is currently assumed for the suggested awards or a commercial Digital Twin. The homepage can be built with the explicit fallback states above while those reviews proceed.
