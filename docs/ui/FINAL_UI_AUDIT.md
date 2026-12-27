# PharmaComply UI and UX audit

27 December 2026 · Laravel 12 · Classic Medical · Chromium 159 on macOS

**51 pages and states inspected · 30 components improved · 34 PHPUnit tests passed · 0 failed · 676 assertions · 47 screenshots**

The updated source keeps the existing pharmacy at the root. Public visitors see the configured identity and only published information. Existing installer authorization, Laravel controllers, routes, models, database structure, permissions and inventory logic are unchanged. No new dependency or external font was introduced. This report covers frontend acceptance only.

## Inventory and coverage

Each distinct screen or functional state counts once. Viewport sizes, appearance modes, repetitions and additional empty states do not add to the count.

| Area | Count | Scope |
|---|---:|---|
| Public | 13 | Homepage, catalogue, medicine detail, category filter, page two, no results, pharmacists, about, contact, terms, disclaimer, privacy and configured services |
| Admin | 26 | Dashboard, medicine list/new/edit, categories/list and new, batches/list and detail and new, transactions, pharmacists/list and edit, licences/list and new, website, pages/list and edit, pharmacy profile, media, SEO, system, theme, activity, QR, account and backups |
| Access and setup | 8 | Login and seven installer steps. Also checked login failure, successful installation and empty pharmacy |
| Other | 4 | Approval denied, page not found, documentation overview and installation guide |
| **Total** | **51** | Light and dark runs of the 26 admin screens counted once |

## Design system and component inventory

Shared Tailwind theme tokens define forest, leaf, mint, neutral and status colors, type sizes, weights, spacing, radius, shadows and the public container. System fonts keep form controls compact. Classic uses a serif display face for the pharmacy name in the hero. Lucide provides the interface icons.

| Group | Count | Components improved |
|---|---:|---|
| Public | 10 | Sticky navigation, mobile menu, hero and storefront illustration, search field, visit strip, category navigation, medicine card, medicine detail, pagination, footer |
| Admin | 11 | Sidebar and drawer, breadcrumb bar, quick search, account dropdown, KPI tiles, stock distribution, alert list, recent movements, profile and shortcuts, record table, row actions |
| Forms and feedback | 5 | Buttons, field groups, status badges, alerts and notices, confirmation dialog |
| Access | 4 | Sign-in panel, password visibility toggle, installer step rail, approval and progress feedback |
| **Total** | **30** | Related desktop and mobile variants are grouped |

### Public pharmacy

- Sticky navigation preserves the dynamic logo and name. Categories point to the public category section. Categories and pharmacist links appear when records are available. Search access focuses the catalogue input. The menu closes after selection or Escape.
- The hero, contact strip, services, pharmacist information, licences and contact links follow existing profile and visibility rules. A generic introduction and working navigation remain available when optional data is absent.
- The listing supports search, category filters, paginated results, availability settings and empty results. Detail pages link back to the visible category and show up to three other medicines from the same category in the current public result set. This is a limited selection and can be empty if matching records fall outside the loaded page. No new query or recommendation system was added.
- The footer groups identity, quick links, information and contact details, with a separate current-year copyright and staff sign-in link. No external claims or fabricated public data were added.

### Administration and setup

- The forest sidebar displays the configured pharmacy and provides direct access to the existing expiry and stock alert section. Desktop collapse, mobile dismissal, theme persistence, breadcrumb navigation, desktop medicine search and account actions were checked. The quick search is hidden on compact screens where the medicine list retains search.
- KPIs, chart, low-stock warnings and activity use existing data. Tables retain native headers and scrollable desktop regions. Below 721px records become labelled rows with the same fields. Read-only logs have no edit menu. Sorting remains newest-first where defined by the existing controller.
- The login and installer share the brand, validation treatment and loading feedback. Welcome still requires the private approval file. A visible seven-step rail on desktop becomes a compact progress indicator on mobile. Submit handlers guard against repeated submission, and the confirmation dialog initially focuses Cancel.

## Verification results

| Check | Result | Evidence |
|---|---|---|
| Full MySQL suite | PASS | [34 tests, 676 assertions](final/phpunit.txt), no failures or skips. Separate disposable test schemas |
| Production assets | PASS | npm run build compiled Tailwind and copied the existing Alpine and Lucide bundles. Compiled CSS went from 57,373 to 56,941 bytes. Archived software landing styles are excluded from the application bundle. Documentation styles stay available. |
| PHP and Blade | PASS | 49 PHP files linted, artisan view:cache succeeded, 53 compiled PHP view files linted, 28 routes listed and git diff --check passed |
| Responsive checks | PASS for sampled screens | 1440, 1280, 1024, 820, 390 and 360 CSS pixels at 900px viewport height. Browser checks detected no document-level horizontal overflow in the final matrix. Visual review sampled representative screenshots. Mobile filter wrapping and catalogue pagination line breaks were corrected and retested. |
| Light and dark | PASS for admin | 26 screens in both modes, persistent appearance across navigation, legible forms, menus, badges, alerts and dialogs. Public, login and setup remain light-only as designed. |
| Public and SEO | PASS for samples | 13 public states returned 200 with a single main landmark and one canonical, meta description and OG title, description and URL per page. All 13 titles and descriptions were distinct. Search, category navigation, detail, pagination and no-results states worked. |
| Privacy | PASS for samples | Public HTML excluded the test private category, inactive and hidden medicines, hidden staff, licence and owner, supplier, purchase cost, internal batch and transaction markers and admin email. Visibility tests also passed in PHPUnit. |
| Admin interactions | PASS | Browser category create, read, edit and confirmed deletion. Admin quick search and filters, QR image, CSV export, preview and import, snapshot creation and restore verified. A temporary imported item disappeared after restore. PHPUnit also covers permissions, rollback and inventory calculations. |
| Installer and authorization | PASS | Fresh private setup began at Welcome. Unapproved POST returned 403. With the correct empty file all seven steps completed and the owner signed in. Installed /install returned 404. The regression suite exercised session binding, expiry, failed migration and locking. |
| Browser diagnostics | PASS on normal flows | No unexpected console errors, failures or broken images on the final route matrix. The first disposable copy lacked documentation previews. Copying the existing assets resolved the two missing images. Negative checks intentionally returned 403 and 404. The browser download event was checked by reading the exported CSV. |
| Original installation | PASS for read-only smoke | Port 8012 returned the configured pharmacy, catalogue, login and current stylesheet. Guest /admin redirected to login. No original records were changed. All four pre-existing ZIP checksums still match. |

## Accessibility and performance

Tab reached the skip link and Enter focused the content. Escape closed mobile navigation, account disclosure, row actions and modal. Drawer focus returned to its trigger. The dialog opened on Cancel. Sign-in visibility control, error announcements, reduced-motion suppression and image dimensions were checked. Computed contrast for sampled text on solid RGB backgrounds was at least 5.46 to 1 on public, login and light admin screens and 6.17 to 1 in dark admin. The sample excludes some icons, mixed-color backgrounds and interactive states. No claim of WCAG certification is made.

Local SVG artwork and system fonts require no remote fetches. Product and staff thumbnails use explicit dimensions and lazy loading. The main detail image loads eagerly. Tailwind scans the Blade views and Laravel pagination resources. No field performance benchmarks, physical devices, printer, full screen-reader pass, Firefox, WebKit, production HTTPS or hosting environment were evaluated.

## Before and after

The original local [screenshot set](final/) included 20 matched pairs and seven extra captures. The before and after databases used equivalent fictional pharmacy fixtures. Timestamps may vary. The after backup history contains a test snapshot from the restore check. The installer progress capture used a controlled 1.6-second form delay to record the real busy state before the same form was submitted. The approval filenames shown were temporary and are no longer active. Full-page captures show the fixed sidebar only within the initial viewport.

| Screen | Before | After |
|---|---|---|
| Pharmacy homepage on desktop | [Before](final/before/homepage.png) | [After](final/after/homepage.png) |
| Pharmacy homepage on mobile | [Before](final/before/homepage-mobile.png) | [After](final/after/homepage-mobile.png) |
| Medicine catalogue | [Before](final/before/catalogue.png) | [After](final/after/catalogue.png) |
| Medicine detail | [Before](final/before/detail.png) | [After](final/after/detail.png) |
| Four-column footer | [Before](final/before/footer.png) | [After](final/after/footer.png) |
| Dashboard in light mode | [Before](final/before/dashboard-light.png) | [After](final/after/dashboard-light.png) |
| Dashboard in dark mode | [Before](final/before/dashboard-dark.png) | [After](final/after/dashboard-dark.png) |
| Expanded sidebar | [Before](final/before/sidebar.png) | [After](final/after/sidebar.png) |
| Mobile drawer | [Before](final/before/drawer.png) | [After](final/after/drawer.png) |
| Medicine listing | [Before](final/before/medicines.png) | [After](final/after/medicines.png) |
| Inventory listing | [Before](final/before/inventory.png) | [After](final/after/inventory.png) |
| Edit medicine | [Before](final/before/edit.png) | [After](final/after/edit.png) |
| Backup screen | [Before](final/before/backups.png) | [After](final/after/backups.png) |
| Login | [Before](final/before/login.png) | [After](final/after/login.png) |
| Welcome and browser approval | Local only | Local only |
| Database configuration | [Before](final/before/database.png) | [After](final/after/database.png) |
| Pharmacy and licence fields | [Before](final/before/pharmacy.png) | [After](final/after/pharmacy.png) |
| Final confirmation | [Before](final/before/confirmation.png) | [After](final/after/confirmation.png) |
| Installation in progress | [Before](final/before/progress.png) | [After](final/after/progress.png) |
| Installation success | [Before](final/before/success.png) | [After](final/after/success.png) |

Extra evidence includes [empty homepage](final/after/empty.png), [empty dashboard](final/after/dashboard-empty.png), [mobile list](final/after/mobile-list.png), [dark mobile list](final/after/mobile-dark.png), [account menu](final/after/account-dark.png), and [dark confirmation](final/after/modal-dark.png).

The tested changes are in the workspace source and compiled assets. Existing ZIPs predate the changes. No distribution archive was replaced or published.
