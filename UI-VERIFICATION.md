# PharmaComply UI redesign

This UI build uses the RC2 schema, routes and permissions. The original RC2 archive remains separate. No schema migration, new runtime dependency, production seed or theme switch is required. Keep live storage, configuration and database intact when deploying. Clear compiled Blade views and refresh cached CSS. Follow INSTALLATION.md for upgrades.

## Phase 1 · Administration

- Updated resources/views/admin/{shell,context,inputs,csv}.blade.php, dashboard, entries, account, backup, qr and layout views. Styles are in resources/css/admin.css and app.css, compiled to public/app.css. Admin.php passes existing stock totals, low-stock records and recent transactions into the dashboard.
- Dashboard, profile, licences, pharmacists, categories, medicines, inventory and batches, adjustments, stock history, website, theme, content, media, QR, SEO, backups, account, system and activity received a shared navigation and header. The dashboard uses live stock distribution, last movement, profile completeness and expiry alerts. Edit pages expose full record details. Lists have search, filters, pagination and scrollable tables.
- Chromium rendered 30 admin page states at 1420, 820 and 390 CSS pixels in light and dark modes, with document-width checks. Tested category create, read, edit, cancel, delete, search, medicine manufacturer and category filters, pagination, mobile navigation and insufficient stock errors. PHPUnit on MySQL passed 19 tests with 319 assertions.
- These browser checks cover representative writes, not every field combination or every host upload setting.

## Phase 2 · Classic Medical

- Updated resources/views/themes/classic/{site,catalogue,shop}.blade.php, errors/404.blade.php, resources/css/classic.css and the compiled stylesheet. Classic Medical remains the default. Category browsing uses the existing catalogue query. The storefront is a locally rendered SVG.
- Chromium checked 14 URL states at the three widths. These included home, catalogue, two categories, matched and empty search, detail, pharmacist, about, contact, privacy, disclaimer, terms and a custom page. Also checked hidden medicine 404, canonical slug redirect, menu, sitemap and robots. Inspected HTML for hidden staff, licence, medicine, category, owner, contact and internal batch values. Verified canonical URLs and Open Graph metadata. PHPUnit on MySQL passed 19 tests with 319 assertions.
- External search indexing and third-party social card rendering were not tested.

## Phase 3 · Setup, utilities and consistency

- Updated resources/views/{install,login,credentials,fields,layout,backup,qr}.blade.php, auth/{status,recovery}, admin/{csv,shell,inputs}, themes/classic/hero, resources/css/utilities.css and shared CSS. Admin.php adds import counts and row-specific error feedback. Install.php renders recovery feedback with the original HTTP 409 status.
- All seven steps ran in a clean isolated MySQL 8 installation. Checked fields and responsive widths, connection failure, successful sign-in and the final installer lock. Verified keyboard opening and dismissal, inline error association, sign-out, mobile layouts, QR PNG and SVG downloads, print CSS and PDF generation, CSV header and quoted field previews, failed monetary validation, both export/import paths, encrypted backup download, failed password and successful restore. Progress states indicate work in progress without estimating server percentages.
- Final integration run repeated the Phase 1 and 2 browser matrix and utility workflows. MySQL 8.0.46 with PHP 8.2.29 passed 19 tests and 319 assertions, no skips. Tailwind build and Laravel Blade cache compilation passed. Local read-only checks on port 8012 confirmed homepage, catalogue, contact, login and installer lock.
- Chromium only. No physical printer, screen reader audit, Safari, Firefox, live cPanel or hosted TLS test. The screenshots show isolated test records. Browser writes and restore tests used disposable databases.

## Screenshots

[Admin dashboard](docs/ui/admin.png) · [Dark dashboard](docs/ui/dark.png) · [Classic Medical](docs/ui/classic.png) · [Mobile homepage](docs/ui/mobile.png) · [Installer](docs/ui/welcome.png)
