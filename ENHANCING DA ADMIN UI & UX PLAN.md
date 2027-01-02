# Enhancing DA Admin UI & UX Plan

| | |
|---|---|
| Project | PalAI: Laravel 12, Blade, Tailwind CSS 4, Vite 7 |
| Audience | The coding agent executing the work (Codex or Claude Code) |
| Written | 2027-01-02, from the current uncommitted working tree |
| Historical baseline (rerun in phase 0) | `php artisan test`: 58 passed, 1,393 assertions |
| Builds on | `DA ADMIN DASHBOARD IMPLEMENTATION PLAN.md`, already implemented |

## 1. Goal

Redesign every DA Admin page so it looks like the PalAI landing page (https://palaii.vercel.app/landing) and is easier to use. Replace the purple theme with the landing greens. Give buttons a frosted glass look with a soft green glow, like the supplied sample.

This is a **presentation and usability project**. Business rules, calculations, permissions and the database stay as they are.

**This plan replaces section 6.3 of the earlier plan.** That section required a purple accent and banned gradients and glass effects. All other rules there still apply.

### Out of scope

- Farmer, association, login and landing pages
- Dark mode, maps, forecasts and new report types
- New packages, migrations, or changes to metric definitions

## 2. Rules for the executor

1. The working tree contains a lot of uncommitted work. **Never run** `git checkout`, `git restore`, `git reset`, `git stash` or `git clean`. Save `git status --short` and `git diff` before starting.
2. Do not commit, push, install packages or add migrations unless the user asks.
3. Keep every route, field name, button `name`/`value`, CSRF token, `version` field, policy and validation rule.
4. Do not weaken or delete tests. Update one only when this plan intentionally changes what it checks.
5. Use real data only. No decorative numbers, fake trends or dead controls.
6. Put every new text in `lang/en`, `lang/fil` and `lang/ceb`.
7. Each page keeps exactly one `<h1>`, a skip link, the authorization notice and `aria-current="page"`. Tests check these.
8. Load only `admin.css` and `admin.js` in the admin layout. Do not edit `app.css`, `app.js` or `layouts/base.blade.php`.
9. Work in phase order and run the tests after each phase.

## 3. What is wrong today

Found by reading the code and rendering the admin pages with test data.

| # | Problem | Where | Effect |
|---|---|---|---|
| 1 | Purple accent does not match the landing page | `--da-accent` in `admin.css` | Feels like a different product |
| 2 | A selector silently makes the first button in a card primary: `article form:not(.inline) button:not(.danger):first-of-type` | `admin.css` | Button importance depends on HTML position |
| 3 | Number headers are left-aligned while their values are right-aligned | `x-admin.table` on Farmers, Farmer profile, Associations, Monitoring | Columns look broken and are hard to scan |
| 4 | Audit log prints raw JSON, class names and a user ID | `audit/index.blade.php` | Unreadable for DA staff |
| 5 | The header shows a language "Save" button on every page | `layouts/admin.blade.php` | Looks like it saves the page |
| 6 | Notifications open in the old layout without the admin sidebar | `notifications.blade.php` | User loses their place |
| 7 | Filter controls stretch unevenly; on Monitoring, "To" fills a whole row alone | `.filters` | Messy, slow to scan |
| 8 | The "amount is above the claim" checkbox always shows | `assistance/case.blade.php` | Confusing when it does not apply |
| 9 | Every association member gets a large separate card | `associations/show.blade.php` | Long pages with little information |
| 10 | Application counts wrap as five links per row | `assistance/index.blade.php` | Crowded table |
| 11 | Headers are built three different ways, and some pages lack a breadcrumb or purpose | Programs, queues, Reports, Audit | Inconsistent |
| 12 | Cards with and without notes place their numbers at different heights | `x-admin.metric` | Uneven rows |
| 13 | Zero queues look as urgent as full ones | `dashboard.blade.php` | "Needs attention" shows when nothing does |
| 14 | Empty areas show only "No records yet" | Most pages | No next step |
| 15 | Forms have no protection against double submission | `admin.js` | Duplicate requests |
| 16 | The monthly harvest chart uses horizontal bars | `bar-chart.blade.php` | A time trend is hard to read |

## 4. Visual system

### 4.1 Color tokens

These values come from the landing page's published CSS. Keep the `--da-*` names and replace the values in `resources/css/admin.css`.

| Token | Value | Source | Use |
|---|---|---|---|
| `--da-bg` | `#f2f7f0` | Landing `canvas` | Page background |
| `--da-surface` | `#ffffff` | Landing `card` | Cards, tables, sidebar |
| `--da-border` | `#dfe8df` | Landing `line` | Card and row borders |
| `--da-control` | `#7b8a7f` | New | Input borders, 3.6:1 on white |
| `--da-text` | `#202b23` | Landing `ink` | Body text |
| `--da-muted` | `#56635a` | Darkened landing `ink-muted` | Secondary text, 5.4:1 on soft green |
| `--da-heading` | `#173d27` | Landing `primary-dark` | Headings, button labels |
| `--da-accent` | `#236b3b` | Landing `primary` | Links, focus, chart bars |
| `--da-accent-soft` | `#e4f0e3` | Landing `primary-soft` | Active navigation, total rows |
| `--da-gold` | `#e7b844` | Landing `accent` | Small highlights only, never text |
| `--da-glow` | `#41b87d` | Button sample | Glass glow |
| `--da-lime` | `#b5e48c` | Button sample | Glass glow |

Remove `--da-brand` after moving the brand to `--da-accent`. The original landing muted color `#647168` is only 4.35:1 on soft green, so use the darker value.

Status badges keep text plus color:

| Tone | Text | Background | Contrast |
|---|---|---|---|
| Success | `#236b3b` | `#e4f0e3` | 5.5:1 |
| Warning | `#8a5300` | `#fff2d6` | 5.7:1 |
| Danger | `#b42318` | `#fdecea` | 5.8:1 |
| Info | `#1f5673` | `#e6f1f6` | 6.9:1 |
| Neutral | `#4a564e` | `#edf1ec` | 6.7:1 |

Success shares the brand green, so a status must always use the badge shape and its text.

### 4.2 Type, spacing and surfaces

- Font stack: `Inter, system-ui, -apple-system, "Segoe UI", sans-serif`. The landing page names Inter but does not load a font file, so do the same. No font download.
- H1: 30px, weight 800, letter spacing `-0.02em`. H2: 19px, weight 700. Body: 15px. Labels: 14px, weight 600. Metric values: 30px, weight 700, tabular numbers.
- Cards: 20px radius, 24px padding (16px on phones), 1px border, and the landing shadow `0 1px 2px rgba(23,61,39,.05), 0 2px 10px rgba(23,61,39,.05)`.
- Inputs: 12px radius, 44px minimum height. Buttons and badges: pill shape.
- Spacing uses 4, 8, 12, 16, 24, 32 and 48px. Section gap is 32px.
- Use glass on **buttons and the top bar only**. Cards, tables and forms stay solid so data is easy to read.

Use a spacing scale of 4, 8, 12, 16, 24 and 32px. Use 8px between icons and labels, 16px between related controls and 24px between sections. Use 16px inline icons, 20px navigation icons and 24px empty-state icons. Keep cards at the base elevation, the sticky header above scrolling content, and the drawer above the header. Use the native dialog top layer for confirmations. Reserve the strongest glow for primary actions.

| Viewport | Layout |
|---|---|
| Below 640px | 16px gutters, single column, stacked actions where labels wrap |
| 640–1023px | 24px gutters, drawer, two metric columns, paired dates |
| 1024px and wider | Persistent sidebar, 24px gutters, split workspaces only if both columns fit |
| 1280px and wider | Up to four queue cards and three summary metrics per row, 32px section gaps |

Let cards grow for translations. Use shared grid tracks within each row instead of fixed text heights. Use solid surfaces when blur is unavailable and system colors for focus borders in forced colors.

### 4.3 Glass buttons

The sample has a pale frosted pill, a soft inner highlight, a green-to-lime glow on the right and a soft shadow. This CSS was rendered and measured: label contrast was at least 4.9:1 on primary and 5.2:1 on danger.

The sample's white text on the glow is only 2.5:1, which is hard to read. **Use dark green labels across the whole button.**

```css
@layer components {
    .glass {
        position: relative; isolation: isolate; overflow: hidden;
        display: inline-flex; align-items: center; justify-content: center; gap: 10px;
        min-height: 44px; padding: 10px 22px;
        border: 1px solid #b9cdbb; border-radius: 999px;
        color: var(--da-heading); font-weight: 600; text-decoration: none; cursor: pointer;
        background: linear-gradient(180deg, #e9efe8 0%, #f8fbf7 55%, #fff 100%);
        box-shadow: inset 0 1px 1px #fff, inset 0 -1px 2px #ffffffcc,
                    0 1px 2px #173d2714, 0 8px 18px -6px #173d2738;
        transition: box-shadow .18s, border-color .18s;
    }
    .glass::before {
        content: ""; position: absolute; inset: 0; z-index: -1;
        border-radius: inherit; pointer-events: none;
    }
    .glass--primary { border-color: #7fb48d; }
    .glass--primary::before {
        background:
            radial-gradient(60% 130% at 78% 20%, #41b87d 0%, #41b87dcc 30%, #41b87d00 72%),
            radial-gradient(50% 130% at 100% 75%, #b5e48c 0%, #b5e48c00 75%),
            radial-gradient(45% 90% at 68% 110%, #a8e59a 0%, #a8e59a00 80%);
    }
    .glass--danger { color: #9b1c13; border-color: #e3b4af; }
    .glass--danger::before {
        background: radial-gradient(55% 130% at 90% 40%, #f6b9b2 0%, #f6b9b200 78%);
    }
    .glass--sm { min-height: 36px; padding: 6px 16px; font-size: 14px; }
    .glass:hover {
        border-color: var(--da-accent);
        box-shadow: inset 0 1px 1px #fff, 0 2px 4px #173d271f, 0 12px 24px -6px #173d2752;
    }
    .glass--danger:hover { border-color: #9b1c13; }
    .glass:active { box-shadow: inset 0 2px 5px #173d2733; }
    .glass:focus-visible { outline: 3px solid var(--da-accent); outline-offset: 3px; }
    .glass:disabled, .glass[aria-busy=true] {
        color: #647168; background: #eef2ed; border-color: var(--da-border);
        box-shadow: none; cursor: not-allowed;
    }
    .glass:disabled::before, .glass[aria-busy=true]::before { opacity: 0; }

    @media (pointer: coarse) { .glass--sm { min-height: 44px; } }
    @media (prefers-reduced-motion: reduce) { .glass { transition: none; } }
    @media (forced-colors: active) { .glass { border-color: ButtonText; } .glass::before { display: none; } }
}
```

**Remove the old rules first.** `button:hover` has higher priority than `.glass`, so it would erase the glass on hover. Delete the element-level `button`, `button:hover`, `.primary` and `a.primary` rules and the automatic-primary selector. Also exclude `.glass` from the `a:hover` underline. Keep `.danger` for error text.

| Variant | Use | Examples |
|---|---|---|
| Primary | The main action. At most one in a page header and one in a form | New program, Save, Approve, Verify, Confirm payment, Apply, Download CSV |
| Clear (default) | Other actions | Print, Return, Edit, View, Go back |
| Danger | Removes access or rejects | Reject, Suspend, Archive, Cancel subscription |
| Text link | Navigation inside content | Farmer name, case number, breadcrumb, Clear filters |

Use small clear buttons for table row actions. Never put glowing primary buttons in every row.

### 4.4 `x-admin.button` component

Create `resources/views/components/admin/button.blade.php`:

- Props: `variant` (`clear`, `primary`, `danger`), `size` (`md`, `sm`), `href`, `icon`.
- Render `<a>` when `href` is set and `<button>` otherwise. Default to submit for existing forms. Set type="button" explicitly for menu, print and dialog accept controls.
- Merge all other attributes so `name`, `value`, `data-confirm`, `aria-label`, `form` and `type` still work.
- Put an optional icon before the text with `aria-hidden="true"`.

Replace all admin `<button>` elements and `class="primary"` links with it. The mobile menu and dialog buttons use the same classes.

### 4.5 Motion

Only hover, focus and press transitions up to 180ms. No page-load animations, floating effects or count-up numbers.

## 5. Shared layout and components

### 5.1 Admin shell

```text
+--------------------+------------------------------------------------------+
| [leaf] PalAI       | Assistance                   [bell] 2   [DA] Name  v |  sticky glass bar
| DA Administrator   +------------------------------------------------------+
|                    | Assistance / Applications                            |
| (Overview)         | Applications                         [glass action]  |
|  Farmers           | One-line purpose                                     |
|  Associations      |                                                      |
|  Assistance     13 | [Search............] [Status v] [Program v] [Apply]  |
|  Info materials    | Showing: Under review  x      Clear filters          |
|  Monitoring        | +--------------------------------------------------+ |
|  Reports           | | Table or cards                                   | |
|                    | +--------------------------------------------------+ |
|  ADMINISTRATION    |                                                      |
|  Payments          |                                                      |
|  Audit log         | DA access subject to authorization                   |
+--------------------+------------------------------------------------------+
```

- **Brand:** recreate the landing mark as inline SVG: a white leaf with a small gold dot on a 32px rounded green square, beside "PalAI".
- **Active link:** soft green pill, dark green text. Inactive links use muted text.
- **Assistance count:** show the number of open cases when it is above zero. Share one set of counts between sidebar and tabs, reusing dashboard data as described in section 6.14.
- **Top bar:** sticky, `rgba(242,247,240,.92)` with `backdrop-filter: blur(12px)`. The background must stay readable where blur is unsupported. Add `scroll-padding-top` so focused items do not hide behind it.
- **Account menu:** a `<details>` element with the user's name, email, language choice and Sign out. It works without JavaScript. Label the language button "Change language", not "Save". Close the menu with Escape or a click outside.
- **Notifications:** bell icon with text for screen readers and a count. Hide the count at zero.
- **Width:** 1280px maximum for lists and dashboards, 760px for simple forms.
- **Phone:** the top bar has a Menu button, page name and account menu. The navigation opens as a panel over the page with a backdrop. Move focus into it, close with Escape, backdrop or link, and return focus to Menu. Keep the page behind inert while it is open. Without JavaScript, navigation stays visible in normal flow.

The sketch shows route order. Group those links under Overview (dashboard), People (Farmers, Associations), Assistance (programs and review tabs), Agricultural Information (Materials), Analytics (Monitoring, Reports) and Administration (Payments, Audit). Use headings for groups with multiple entries and avoid repeating a single link as its own heading. Highlight the parent on detail and edit pages. On notifications mark the bell current and leave sidebar links inactive.

Contain Tab and Shift+Tab in the open drawer. On crossing 1024px, remove the backdrop, inert state and scroll lock. Move focus to a visible navigation control if the previously focused control disappears.

### 5.2 Component changes

| Component | Change |
|---|---|
| `page-header` | One header for all pages: breadcrumb list with `aria-label`, H1, purpose, badge slot, action slot. Supports more than one parent link |
| `metric` | Label, value and note in fixed rows so numbers align. Optional icon. The whole card is clickable when linked |
| `filters` | Grid with equal columns. Search is widest. From and To stay together. Actions align to the end. Shows active filters as removable chips |
| `table` | Columns accept `['label' => ..., 'numeric' => true]` as well as plain text. Numeric headers and cells align right. Sticky header only inside a height-limited container |
| `empty` | Icon, short title, explanation and one useful action |
| `field` | Required fields show "(required)". Keep text, value, hint and error connections. Fix the red error text, currently overridden by the muted hint style |
| `bar-chart` | Green bars, 10px radius. Add `columns` variant for months. Keep the data table |
| `badge` | New colors. Keep existing status mapping |
| `pagination` | Small glass buttons and "Page 2 of 5", with an `aria-label` |
| `confirm-dialog` | 20px radius. Confirm button copies the source button's variant, so Reject appears red |
| `icon` | Add `bell`, `menu`, `close`, `search`, `plus`, `download`, `print`, `arrow`, `check`, `leaf` in the existing outline style |
| `card` (new) | Title, optional description, action slot and content |
| `definition` (new) | Accessible `<dl>` grid for record details |
| `timeline` (new) | Ordered list for review history |

Filter chips are links to the same URL without that filter. Build them from validated filters and readable labels, and drop `page` from the URL. Do not show a chip for default dates.

#### Blade contracts

Keep existing call sites working during migration. Use the default slot for content and escaped text for user data.

| Component | Inputs and rendering contract |
|---|---|
| Page header | Required title, optional purpose and ordered breadcrumb links, named badge and actions slots. Render the only H1 |
| Table | Keep caption and columns. Normalize strings to label descriptors. Pass the same descriptor to a new `x-admin.cell` for each body cell because the table receives already-rendered rows. Emit the existing `number` class on both header and cell, plus localized `data-label` on the cell |
| Filters | GET action, validated filters, removable chip descriptors and control slot. Keep required context such as report type on reset |
| Field | Preserve name, label, value, hint and options. Allow an explicit unique ID for repeated forms. Connect hint and error IDs through `aria-describedby` |
| Card / definition / timeline | Card accepts title, description and actions. Definition renders label/value pairs as dt/dd. Timeline renders ordered events with machine-readable times |
| Empty / notice | Empty accepts title, explanation and optional action. Notice accepts tone and content, with a focusable summary for errors. Reuse the same notice for version conflicts |
| Metric / dialog | Keep zero distinct from unavailable. Use a single link for a linked metric. Keep one shared dialog with explicit cancel and accept controls |

Example of preserving the actual review payload:

```blade
<x-admin.button type="submit" variant="danger" name="decision" value="rejected"
    :data-confirm="__('admin.deny')">{{ __('common.rejected') }}</x-admin.button>
```

Carry list state through detail links as a nested `return` query containing only the originating list's validated filters and positive page number. Reuse the list validation rules, discard invalid context and rebuild the named index URL. Never redirect to a supplied URL. Keep this context separate from detail pagination and write payloads. Changing filters starts on page one. Removing province also removes municipality. Reset paired period dates together.

### 5.3 `admin.js`

Keep it small and dependency-free:

- Mobile navigation, account menu closing and confirmation dialog.
- **Double-submit guard** for POST forms: after the browser accepts the submission, mark the form as sending, set the clicked button to `aria-busy="true"` and block another submission.
- Do not disable the clicked button before submission, because its `name` and `value` (`decision`, `status`) would be lost. Ignore events already stopped by the confirmation dialog. Reset the state on `pageshow` so Back works.
- **Unsaved changes:** on create and edit pages, warn before leaving after an edit. Do not warn on submit.
- **Claim check:** see section 6.6.

**Submission order**

1. Let native validation run. Ignore canceled events, GET filters and the dialog's own form. Block repeats on a sending form before opening any dialog.
2. For a confirmation, prevent the initial submission and retain the original submitter. Cancel or Escape clears pending state and restores focus. Accept calls `requestSubmit(originalButton)` with a one-use confirmation flag cleared in `finally`.
3. Only the accepted, valid submission sets busy state and suppresses its own unsaved-change warning. Keep other forms independent. On `pageshow`, clear pending and busy state and recompute dirty state.
4. Compare editable values against the saved values, including file changes. Undoing edits clears the warning. Preserve dirty state after failed validation. Publishing a saved draft with outstanding edits must explicitly explain that those edits will be discarded. Avoid a second unload prompt after confirmation.

### 5.4 Accessibility and responsive rules

- Text contrast at least 4.5:1. Input borders and focus rings at least 3:1.
- Touch targets at least 44px on touch screens.
- Full keyboard use with visible focus. Color never carries meaning alone.
- At 360px wide, the page does not scroll sideways. Wide tables scroll inside a labeled container.
- Below 640px, the Farmers, Applications and Loss reports tables become stacked rows with a label beside each value. Use the same HTML with a `data-label` on each cell; do not render the records twice. Set explicit table roles if CSS changes `display`, because it can remove table meaning for screen readers.
- Test at 200% zoom and with Filipino and Cebuano text.

Target WCAG 2.2 AA. Keep table header associations when stacking rows. Verify keyboard order at zoom, announce busy state with localized text, and keep focus visible below sticky elements.

### 5.5 Responsive wireframes

Read left to right on desktop and top to bottom on phones. The order below also defines keyboard order. Brackets indicate actions.

```text
Overview · desktop                         Phone
Overview / date           [Open reports]   Overview / date / [Open reports]
[Queue] [Queue] [Queue] [Queue]            Queue summaries
Oldest submitted application    [Review]   Oldest submitted / [Review]
Metrics in two rows                        Metrics
Harvest trend         | Loss causes        Harvest trend / Loss causes
Recent decisions      | Quick actions      Recent decisions / Quick actions

Profile · desktop                          Phone
[Back] Name / status             [Edit]    [Back] Name / status / [Edit]
Summary       Summary       Summary        Summary values
Records and related lists | Contact        Records and related lists
                          | Membership     Contact / Membership

Case · desktop                             Phone
[Back] Case / status / progress            [Back] Case / status / progress
Facts and evidence    | Decision form      Facts / [Download evidence]
Review history        | or result          Decision or result / Review history

Reports · desktop                          Phone
[Type] [Type] [Type] [Type]                Report type links
Relevant filters                 [Apply]   Filters / [Apply]
Applied period          [CSV] [Print]      Applied period / [CSV] [Print]
Preview and withholding explanation        Scrollable preview / explanation
```

## 6. Page-by-page improvements

### 6.1 Overview: `dashboard.blade.php`

1. Header: "Overview", date and **Open reports**.
2. **Needs attention:** four queue cards. A queue above zero gets a gold left edge and a strong number. A zero queue is plain and says "All caught up". If all four are zero, show one calm message with links to the queues instead of four cards.
3. Show the oldest submitted application as a single row with days waiting and a **Review** button.
4. **At a glance:** six metric cards with aligned values and small icons.
5. **Harvest this year:** column chart, two-thirds width. **Loss reports by cause:** horizontal bars, one-third width.
6. **Recent decisions** as a compact list. **Quick actions** as clear glass buttons for new program, new material and reports.

Keep the existing queries and links.

### 6.2 Farmers: `farmers/index`, `farmers/show`

**List**
- First column: farmer name as a link, email beneath. Then phone, association, status, farms and a small **View** button.
- Filters: search, association, status.
- Empty results offer **Clear filters**. An empty system explains that farmers appear after registering.

**Profile**
- Header: name, membership badge, association and municipality.
- Summary row: farms, active seasons and open cases, **only** from data already loaded or one grouped query each. Do not count a limited list and present it as the total.
- Main column: farms, recent seasons, applications and loss reports. Side column: contact form and membership.
- Contact details appear as text with an **Edit** disclosure. Open it automatically after a validation or version error.
- Put Suspend in the membership card, away from Save, with its consequence explained in the existing dialog.

### 6.3 Associations: `index`, `show`, `form`

**List**
- Columns: name with municipality and province beneath, active members, payment, **View**.
- Show a pending payment as a labeled link.

**Profile**
- Header: name, location, subscription status and **Edit**.
- Three equal summary cards: contact, active members, member farm area.
- Replace member cards with one compact table per group. Hide empty "Other members". Keep pending requests first when there are any.
- Move officer creation into its own "Add officer" card under Officers. Keep the temporary password advice.

**Form**
- 760px wide. Group into "Association" and "Location". Put the reporting warning beside municipality.

### 6.4 Assistance programs: `assistance/index`, `form`

- Use the shared tabs: Programs, Applications, Loss reports. On phones, tabs scroll horizontally.
- Table: program, status, open dates in one column, **Needs action** (submitted + under review), **Decided** (approved + rejected), **Edit**. Each count links to an existing single-status filter, so link Needs action to `status=needs_action`. Show approved and rejected as two small links.
- Withdrawn counts move to the program edit page.
- Form sections: Program details, Who can apply, Application period. Show the applicant warning as an amber notice above the fields, not as an error.

### 6.5 Review queues: `assistance/queue`

- Header states the purpose: "Review the oldest cases first."
- Quick status links above the filters: Needs action, Submitted, Under review, then one link per remaining supported status. They use the existing `status` parameter and keep the other filters.
- Columns: case number, farmer, program or cause, waiting time or last update, status and **Review** or **View**. Use "Review" only for cases that need action.
- For submitted applications show waiting time in words, such as "3 days". Do not invent deadlines or an "overdue" color; the system has no deadline rule.
- The loss queue keeps its date-of-loss filter label.

### 6.6 Case review: `assistance/case`

```text
+---------------------------------------+  +---------------------------+
| Farmer, association, farm             |  | Decision        (sticky)  |
+---------------------------------------+  | Claimed      PHP 12,500.00|
| Statement or loss details             |  | Verified amount [       ] |
| Evidence                   [Download] |  | Note to farmer  [       ] |
+---------------------------------------+  | [Approve] [Return][Reject]|
| Review history                        |  +---------------------------+
+---------------------------------------+
```

- Show progress: Submitted → Under review → Decision, as an ordered list with the current step marked.
- The decision card is sticky on wide screens only, and only when it fits the window height.
- Name the evidence button "Download evidence".
- Put the amount, hint and error together. Display claimed and verified amounts clearly.
- **Above-claim confirmation:** hide the checkbox until the entered amount exceeds the claim. Put the claim in a `data-claim-centavos` attribute and compare whole centavos, not decimals. Keep it visible after a server error and when JavaScript is off. Clear it when hidden. The server check stays unchanged.
- Say that the farmer will see the note. Separate Reject from the positive action with space.
- Finished cases replace the form with a clear result card: decision, date, reviewer, note and **Back to queue**. Take date and reviewer from the existing history. Print the note only once; a test checks this.

### 6.7 Information materials: `materials/index`, `edit`

- List: title with category and language beneath, status, PDF, updated date, **Edit** for drafts or **View** for others.
- Editor: main column for title and text; side column for language, category, PDF and status.
- Show "Draft → Published → Archived" with the current state.
- Keep **Save draft** and **Publish saved draft** visually separate. When the form has unsaved changes, show "Save your changes before publishing" and ask for confirmation before publishing the older saved version.
- Show the current PDF as a file row with Download and Remove.
- Published and archived items use a readable preview, up to 75 characters per line.
- Archive uses the danger style and the existing dialog.

### 6.8 Agricultural monitoring: `monitoring/index`

- Filters in two groups: **Location and farm status** (applies to everything) and **Period** (applies to selected-period figures). This replaces a long explanation with structure. Keep both basis notes in a short "How these figures work" disclosure.
- Add quick periods: This year, Last 12 months, Last year. They are normal links that set `from` and `to` and keep other filters.
- Section navigation: Current status, Selected period, By municipality, Farms.
- Harvest trend uses columns with readable labels such as "Jan 2027". Farm status and causes keep horizontal bars.
- "Not enough data" uses normal-size muted text, not metric size.
- Put the AI disclaimer beside the disease warning metric. It must always be visible.
- Give the municipality table its own heading stating that harvest is for this year. It does not follow the selected period.
- Keep the page read-only, without export or print actions. A test checks this.

### 6.9 Reports: `reports/index`

- Step 1: four selectable report types as links, each with a one-line description. They must work without JavaScript and keep only filters that apply to the new type.
- Step 2: filters for that type.
- Step 3: preview, with **Download CSV** (primary) and **Print** (clear).
- State that downloads use the applied filters. If a filter was changed but not applied, show "Apply filters to update the download".
- "Withheld" appears as a neutral badge with a visible explanation below the table.
- Keep the report sheet structure and A4 print rules. Extend the print CSS so glass, shadows and colors do not print.

### 6.10 Subscription payments: `subscriptions/index`

- Table or compact rows: association, reference, plan and period, amount, status, actions.
- **Confirm payment** is primary and opens the dialog with the association, amount and reference. **Cancel subscription** is danger.
- When filtered by one association, show its name as a chip with Clear.
- Expired pending periods explain why they cannot be confirmed.

### 6.11 Audit log: `audit/index`, `AuditLogController`

- Table: date and time, administrator, action, record, details.
- Add an `actor()` relation to `AuditLog` and eager load only `id` and `name`. Show "System" when there is no actor.
- Translate action and record names with a new `lang/*/audit.php`. Cover every action in `AuditLogService` plus actions recorded elsewhere, such as `UserSignedIn`, `SubscriptionRequested` and `AnnouncementSent`.
- Show known details as text: changed field names, new status, report type and period. For unknown details show "Additional details recorded". Never print raw JSON or fall back to a raw translation key.
- Link the record only when an admin page exists for it and the record is accessible. Missing records stay as plain text. Load them in batches, not one query per row.
- Filters: action list and date range. Create `FilterAuditRequest`. Keep accepting `action` as text so old links work. Use inclusive dates, as in the other filter requests.
- The log stays read-only.

### 6.12 Notifications

- Keep `/notifications` and its POST route for all roles.
- In `NotificationController::index`, return `admin.notifications.index` for admins and the current view for others.
- The admin layout derives its section from an `admin.*` route name. Handle `notifications.index` explicitly, or the page will fail on an undefined label.
- Show message, time and read state, with **Mark as read**. Unread items have a visible text label. The empty state says there is nothing new.

### 6.13 Messages and errors

- Success: green notice with a check icon and `role="status"`.
- Errors: a summary at the top with links to fields that exist on the page, plus the message beside each field. Move focus to the summary after a failed submission.
- Version conflict: amber panel showing "Your entry" and "Saved now" side by side. Keep the current version fields and behavior.

### 6.14 Implementation constraints and acceptance checks

Use these checks alongside the page descriptions. Preserve the existing route names, write payloads and database schema.

| Area | Current behavior and required check |
|---|---|
| Overview | `summary()` already fetches both grouped queues. Derive sidebar totals from those groups on Overview. Elsewhere call `reviewCounts()` once in the layout and share with tabs. Verify one grouped count per queue per request, including after a decision |
| Farmers | The controller limits several related lists to ten. Test a farmer with eleven records. Use the farm paginator total and independent counts for active seasons and submitted or under-review cases across both queues |
| Associations | Verify pending requests appear first, each membership action posts the intended status for the correct member, and version conflicts preserve typed values |
| Programs | `edit()` currently supplies only the program and an existence flag. Count withdrawn applications for the saved program separately, preserve the warning flag and link to the filtered queue. Hide the count on create |
| Queues | `FilterReviewsRequest` accepts `needs_action` and individual statuses only. Applications support approved, rejected and withdrawn. Losses support verified, returned and rejected. Never send `decided`. Keep oldest-first pending and newest-first completed ordering |
| Timing | Applications use submitted_at. Losses filter by occurred_on and sort by updated_at. Label the latter as an update, never as time since submission. Show a dash when a timestamp is missing |
| Decisions | Replace the approval label sourced from `common.active` with localized `admin.approve`, preserving `decision=approved`. Show returned reports as awaiting farmer revision. Withdrawals may skip review. Use the latest matching history state or a dash for missing reviewer/date |
| Loss amount | Match `ReviewLossRequest` using 1–13 whole digits and optional 1–2 fractional digits, right-padded to centavos. Test exactly the claim, one centavo above, invalid input and lowering the amount. Map verified_centavos errors to verified_pesos. Return and Reject must work without an amount |
| Materials | Verify save, publish saved draft, PDF removal and archive separately. A canceled confirmation preserves edits and file selection |
| Monitoring | This year runs through today. Last 12 months starts on the first day of the month eleven months ago. Last year covers the previous calendar year. Respect the five-year limit, exclude future dates and never combine unassigned with province or municipality |
| Reports | Production and losses accept dates and location, assistance only dates, membership only location. Preserve compatible values and use server defaults for missing dates. Compare preview, CSV and print against the same applied filters. When JS is off, provide browser print instructions |
| Payments | Test an expired pending period and one ending today. Keep cancellation available wherever currently authorized. Verify dialog reference, association and amount match the submitted record |
| Audit | Preserve the existing action substring search and 30-row pagination. Use a next-day exclusive upper bound. Distinguish a missing referenced user from a system event. Escape all displayed values and allowlist context fields. Never link an inaccessible subject |
| Notifications | Branch only the index view by admin role. Keep user-scoped lookup for reads. Test empty, unread, already read and another user's notification |
| Errors | Test stale saves from two tabs. Show only editable public fields in comparisons. Never redisplay passwords, file paths or version tokens as comparison values |

## 7. Files

```text
resources/css/admin.css                         edit: tokens, glass, layout, print
resources/js/admin.js                           edit
resources/views/layouts/admin.blade.php         edit
resources/views/components/admin/*.blade.php    edit
  button, card, definition, timeline            NEW
resources/views/admin/**                        edit all pages
resources/views/admin/notifications/index.blade.php   NEW
app/Services/AdminOverviewService.php                edit: share queue aggregates
app/Http/Controllers/Admin/AssistanceProgramController.php edit: withdrawn count
resources/views/components/admin/{cell,notice}.blade.php NEW
app/Http/Controllers/Admin/AuditLogController.php     edit
app/Http/Controllers/Admin/FarmerController.php       edit only if summary counts need it
app/Http/Controllers/Shared/NotificationController.php edit: choose view
app/Http/Requests/Admin/FilterAuditRequest.php        NEW
app/Models/AuditLog.php                         edit: actor relation
lang/{en,fil,ceb}/admin.php                     edit
lang/{en,fil,ceb}/audit.php                     NEW
tests/Feature/AdminInterfaceTest.php            NEW
README.md                                       edit: short UI note
```

Merge the seven separate `@layer components` blocks in `admin.css` into one ordered file: tokens, base, layout, components, pages, responsive, print. Prefer component classes over element selectors such as `article` and `main > form`.

## 8. Phases

| Phase | Work | Done when |
|---|---|---|
| 0. Baseline | Save Git state, run tests, capture current pages at 360 and 1440px | Record actual totals, existing failures and query counts. Save screenshots outside the repository |
| 1. Foundation | Tokens, CSS cleanup, glass button, core components | No purple or automatic-primary rule remains; all button states work |
| 2. Shell | Sidebar, top bar, account menu, mobile navigation, notifications | Keyboard, phone and no-JavaScript navigation work |
| 3. Overview and lists | Overview, Farmers, Associations, Programs, Materials, filters, tables | Headers align; filters and links return the same records as before |
| 4. Work pages | Profiles, forms, queues, case review, material editor | All create, edit and decision flows work, including errors |
| 5. Insight pages | Monitoring, Reports, Payments, Audit | Figures are unchanged; audit text is readable; CSV and print work |
| 6. Quality | Languages, accessibility, responsive, browser and regression checks | Section 10 is complete |

After each implementation phase run the related `Admin*Test` files and `npm run build`.

Phases depend on the preceding phase. Prioritize payload integrity, authorization, accessible navigation and accurate figures before visual polish. In phase 1 keep legacy controls usable until migrated. In phase 2 move queue counts into the shared shell. In phases 3–5 update the relevant views, translations and feature tests together. Record any blocked check before moving on.

| Phase | Focused verification under tests/Feature |
|---|---|
| 0 | Full suite, demo inventory and baseline evidence |
| 1–2 | AdminInterfaceTest, AdminShellTest and role access checks |
| 3 | AdminDashboardTest, AdminPeopleTest, AdminAssistanceTest, AdminMaterialsTest |
| 4 | AdminPeopleTest, AdminAssistanceTest, AdminMaterialsTest and AssistanceTest |
| 5 | AdminMonitoringTest, AdminReportTest, AdminAuditTest and AdminShellTest |
| 6 | Full section 9 commands and section 10 browser matrix |

For each phase record the affected files, command exit results and outstanding defects. Compare query counts for the same demo fixtures before and after. For the audit list compare one row with a full page of the same subject types. Allow one batched lookup per distinct supported type. Record counts only, without query bindings or personal data.

## 9. Tests

Keep all existing tests. Add `tests/Feature/AdminInterfaceTest.php`:

- `x-admin.button` renders the correct element and keeps `name`, `value`, `data-confirm` and `aria-label`.
- A numeric column gives both its header and cells the numeric class.
- Every admin page loads in three languages with one H1 and no raw `admin.` or `audit.` translation key in its visible text.
- Admins see notifications in the admin layout; farmers and officers keep theirs. Nobody can mark another user's notification as read.
- The audit page shows the administrator name and readable action, hides raw JSON, and handles missing actors, deleted records and unknown actions.
- Audit filters include both boundary dates and reject invalid dates.
- The audit page query count does not grow with the number of rows.
- Decision buttons still submit `decision`; membership buttons still submit `status`.
- An above-claim amount is still rejected by the server without confirmation.
- Monitoring and report figures are unchanged. The existing tests cover this; do not edit their expected values.

Commands:

```sh
php artisan test
node --test tests/js/*.test.js
npm run build
vendor/bin/pint --test
git diff --check
```

Also run PHPUnit on MySQL with the disposable `palai_testing` database, following `README.md`. Never use `palai`, `palai_db` or `palai_demo` for tests; the suite erases its database.

## 10. Browser review

Use the isolated demo in `README.md` (`palai_demo`, port 8199). Check every page at 360, 390, 768, 1024, 1280 and 1440px. If demo records are missing, say so; do not seed the main database.

- [ ] The admin and landing page look like one product side by side.
- [ ] Glass buttons are readable in normal, hover, focus, pressed, busy and disabled states.
- [ ] No page has competing primary actions or glowing buttons in every row.
- [ ] Overview works with full queues, one queue, and no data.
- [ ] Create and edit an association, program and material. Trigger errors and a version conflict.
- [ ] Complete one application and one loss report, including an amount above the claim.
- [ ] Double-clicking a decision sends one request. Back does not leave a button stuck.
- [ ] Filter, page, remove a chip and use Back.
- [ ] Download all four CSVs and check print preview.
- [ ] Complete all main tasks by keyboard. Check 200% zoom, reduced motion and high contrast.
- [ ] Turn off JavaScript: navigation, filters, forms and reports still work.
- [ ] Filipino and Cebuano text fits buttons and navigation.
- [ ] Farmer, association and public pages are unchanged.
- [ ] No console errors.

Record browser, viewport, locale, fixture state, expected result, observed result and evidence path for each scenario. Match before/after captures at 360 and 1440px using the same demo state. Exercise the drawer at 1023 and 1024px. Compare CSV headings, row order, totals and withheld cells with baseline exports using fixed dates. Check print pagination on a multi-page report. Keep all evidence outside the repository and exclude real user data.

If a check cannot be done, report it as not done.

## 11. Definition of done

- [ ] All admin pages use the landing colors and shared components.
- [ ] All admin actions use the glass button component with the correct variant.
- [ ] All 16 problems in section 3 are fixed.
- [ ] Every existing feature, permission and figure works as before.
- [ ] Tests pass on SQLite and MySQL; build and Pint pass.
- [ ] No package or migration was added, and existing uncommitted work is intact.

The final report must list completed phases, changed files, command results, before and after screenshots, skipped checks and Filipino or Cebuano text that needs a fluent reviewer.
