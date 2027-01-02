# Map integration for the Farmers and Associations pages

## Context

Associations are shown in a plain table with no sense of place, and the app still holds demo data from Cebu. The administrator needs the 21 real Tandag City rice associations, shown on maps, in a more modern interface.

**Decided by the user:** remove all demo data, keep administrator account #1, then save this plan as `MAP INTEGRATION PLAN.md` and build it.

**Checked already:** the Mapbox token works, and every barangay named in the list can be found on the map.

## 1. Associations page

```text
Associations                                        [+ New association]
( floating bar: search | province | Apply | 21 associations | Cards / Map )

[ map with pin   ]  [ map with pin   ]  [ map with pin   ]
  Awasian Rainfed     Bioto Tandag ...    Mabua Farmers ...
  Brgy. Awasian
  Saturnina L. Mendez
  0 members
  [View] [Open map]
```

- **Floating cards**, three per row on desktop, two on tablets, one on phones. Each has a map on top, then name, address, chairperson, active members and action buttons. The card lifts slightly on hover.
- **Open map** opens a modal with a large interactive map (zoom, drag, street or satellite), the same details, **View association** and **Get directions**.
- **Map view** shows all matching associations on one map. Nearby pins are grouped. Selecting a pin opens the same modal.
- **Payment** stays on the card as a small link when one exists, because that information is on the page today.
- 24 per page, so all 21 fit on one page.

## 2. Farmers page

- **Floating bar** with search, association, status, Apply and the farmer count. It stays visible while scrolling.
- **Map panel** above the table, which can be hidden. It shows associations with their number of active farmers. Selecting one filters the table.
- **More icons:** phone, association, location, farms and status.
- **Farm locations are not shown.** Existing tests keep exact farm coordinates off administrator pages, and this plan keeps that rule.
- A helpful empty state, since there will be no farmers at first.

## 3. Map behaviour

| Topic | Choice |
|---|---|
| Card maps | Mapbox still images, loaded only as they scroll into view |
| Modal and overview maps | `mapbox-gl`, a **new package**, downloaded only when a map is opened |
| Token | `MAPBOX_ACCESS_TOKEN` in `.env`, read through `config/services.php`. Only an empty entry goes in `.env.example`; the token is not written in code or the plan file |
| No token, no internet or no JavaScript | A location icon and the address appear instead. Everything else still works |
| Privacy | Mapbox receives map positions and the viewer's IP address, never farmer names or contacts |
| Accessibility | Keyboard use, Escape to close, focus returns to the button, reduced motion respected. Everything on a map is also in the cards or table |

The token is a public one, so browsers can see it. **Restrict it to your website address** in your Mapbox account before going live.

## 4. Data

**New migration:** optional `address`, `latitude` and `longitude` on `associations`. The chairperson goes in the existing `contact` field. The association form gains the new fields, with a pin that can be dragged to the right spot. Edits are validated, audited and protected from overwriting as now.

**Coordinates** come from OpenStreetMap, because Mapbox does not allow standard search results to be saved. I compare each with Mapbox's position and check any that differ by more than 1 km.

**Pins mark the barangay, not the office.** The list has no exact addresses, so each map says "Approximate location" until someone moves the pin.

| Entry | How it is handled |
|---|---|
| Mantaya, Bagsak Kinabutan, Saint Isidore | No barangay given: pin on Tandag City centre, marked "Barangay not given" |
| Buenavista Salvacion | "Buenavista or Salvacion": pin on Buenavista, full text kept |
| Tabon-Tabon; Maligaya; Tanabog Maligaya III | Pin on the named barangay (Quezon or Rosario) |
| "FELOMINE", "MAITOM", "ASSOCIATION INV" | Names kept as you wrote them; please confirm the spelling |

Names use normal capitals for reading, such as "Awasian Rainfed Farmer Association". Municipality is "Tandag City" and province "Surigao del Sur".

### Removing demo data from `palai`

1. **Back up** the whole database with `mysqldump` to a private folder outside the project, and confirm the file is complete.
2. **Check again** that the records match what I saw: 20 demo users, 3 associations, 16 farms and the linked records. Stop if anything else has appeared.
3. **In one transaction,** delete only the demo users' and demo associations' records, plus the 3 demo programs and 3 demo materials. Any error undoes everything.
4. **Delete only the demo images and PDFs** that those records used. Other demo files stay.
5. **Add the 21 associations** with a new `TandagAssociationSeeder`, which can be run again without creating duplicates.
6. **Confirm:** administrator #1 remains and can sign in, and there are 21 associations and 0 farmers.

`AdminDemoSeeder` will be limited to `palai_demo`, so demo data cannot return to `palai`.

**Afterwards:** every association shows 0 members, and Overview, Monitoring and Reports are empty until real records are added.

## 5. Files

- **New:** `MAP INTEGRATION PLAN.md`, migration, `database/seeders/TandagAssociationSeeder.php`, `resources/js/admin/map.js`, components `association-card`, `map-dialog` and `toolbar`, `tests/Feature/AdminMapTest.php`
- **Changed:** `AssociationController`, `FarmerController`, `StoreAssociationRequest`, `EditVersion`, `Association`, `AdminDemoSeeder`, `config/services.php`, `.env`, `.env.example`, `package.json`, `README.md`
- **Views and styles:** `admin/associations/{index,form,show}`, `admin/farmers/index`, `components/admin/icon`, `admin.css`, `admin.js`, `lang/{en,fil,ceb}/admin.php`
- **Reused:** `x-admin.filters`, `table`, `empty`, `button`, `ListReturn` and the current dialog styles

## 6. Limits

- Keep all uncommitted work. No commits, and no `git checkout`, `restore`, `reset`, `stash` or `clean`.
- Never run `migrate:fresh`, `migrate:refresh`, `db:wipe` or `palai_db.sql`. `palai_db` is not touched.
- In `palai`, only the one new migration and the steps in section 4 run.
- Existing tests are not weakened.

## 7. Order and verification

1. Save the plan file. Build and test on `palai_testing` and `palai_demo` first.
2. **New tests:** coordinate limits; both or neither coordinate; seeder adds 21 and no duplicates; pages work without a token; farm coordinates never appear; map counts match the table; three languages complete.
3. **Automated:** PHPUnit on SQLite and MySQL, JavaScript tests, build, Pint.
4. **Browser:** 320 to 1920px in three languages; modal by keyboard; blocked Mapbox; JavaScript off; the floating bar must not cover focused items. View screenshots at full size.
5. Only after all of that passes, back up and change `palai`, then check the real pages.

New Filipino and Cebuano wording needs a fluent reviewer.
