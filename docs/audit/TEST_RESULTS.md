# Test results · 27 December 2026

## Installer remediation retest

On 27 December 2026, the remediated source passed [11 installer tests and 170 assertions](installer-specific.txt) and [34 full MySQL tests and 676 assertions](installer-full.txt). The first set is included in the second. No skips. The [scenario matrix](INSTALLER_SECURITY_REMEDIATION.md#scenario-results) records the new Chromium run on ports 18591 and 18592 and the two-worker completion check. The original screenshots of Welcome and all pre-fix ZIPs predate browser approval. Browser-specific approval screenshots are retained locally.

The two existing failures remain FAIL. Row 53, Legacy archive parity, compares obsolete ZIP contents to current source. Row 54, Standalone HTTP hardening, checks the global origin header policy. Neither is an installer authorization test. Firefox, Safari/WebKit, static analysis tooling and hosting remain BLOCKED. All six NOT TESTED items below remain unverified at their stated scope.

## Prior acceptance baseline

**52 PASS · 2 FAIL · 4 BLOCKED · 6 NOT TESTED · 4 NOT APPLICABLE** across 68 acceptance checks. Each row counts once. The 27 PHPUnit methods and 578 assertions overlap these groups and are counted separately. The final MySQL run had no skips. Earlier iterations are excluded from totals.

Environment was macOS 15.6.1, PHP 8.2.29, Laravel 12.78.0, socket-only MySQL 8.0.46 and Chromium 159.0.8154.6. Local HTTP ports 18582, 18583 and 18584 served the disposable source, candidate and restored copy. Port 8012 was read-only. Browser widths were 1440, 1024, 820, 390 and 360 CSS pixels. Viewport height during resizing was 900. Screenshots are full-page captures unless noted by their content.

PASS means the stated check ran and met its expectation. FAIL means an observed mismatch. BLOCKED means a missing prerequisite prevented execution. NOT TESTED means no verification of that specific scenario. NOT APPLICABLE denotes an absent feature. Evidence describes exactly the scope that ran. A width check measures document overflow and cannot certify every component.

| ID | Check | Expected | Actual and evidence | Status |
|---|---|---|---|---|
| 1 | Source baseline | All existing MySQL cases pass | 23 tests, 414 assertions, no skips. Disposable MySQL socket | PASS |
| 2 | Expanded suite | All new and original cases pass | 27 tests, 578 assertions, zero skips. [TestDox](phpunit.txt) | PASS |
| 3 | PHP syntax | No parse errors | 48 files passed php -l across app, config, bootstrap, migrations, routes, public and tests | PASS |
| 4 | Composer | Valid project and compatible production extensions | Strict validation and platform check succeeded in package build | PASS |
| 5 | Locked advisories | Registry checks return no known issues | [Composer production](composer-audit.json) and [npm all](npm-audit.json) returned zero on audit date | PASS |
| 6 | Assets | Compile the production bundle | npm run build generated app.css, Alpine and Lucide. Chromium loaded all three | PASS |
| 7 | Laravel | Routes, caches and Blade compile | 28 [routes](routes.txt). config:cache, route:cache, view:cache and optimize:clear succeeded on copy. See S2 | PASS |
| 8 | RC2 comparison | Preserve schema, permissions and stock logic | Original RC2 ZIP matches migration, SchemaV1, policy, Inventory, Backup and model bytes. See report for controller deltas | PASS |
| 9 | Original archives | Match existing checksum files | Three original SHA-256 checks passed before and after. No source archive changed | PASS |
| 10 | Candidate assembly | No clobber, production-only dependencies and UI docs | Isolated script run, unzip integrity and checksum passed. A repeat build refused existing target. Candidate served interface guide | PASS |
| 11 | Live root | Return configured pharmacy, no marketing | Read-only GET on 8012 returned 200 and PharmaComply Demo Pharmacy. No docs or download links | PASS |
| 12 | Empty pharmacy | Render with mandatory fields only | Fresh Classic site omitted hours, featured list, services and private details. [Empty](screenshots/empty-360.png) | PASS |
| 13 | Published homepage | Show only configured records | 2 featured items, one public pharmacist, visible licence, map, hours, address, email and phone. [Home](screenshots/home-1440.png) | PASS |
| 14 | Branding | Render configured image and name | Uploaded PNG on candidate loaded at 43 by 43 CSS pixels. Public asset response checked in AcceptanceTest | PASS |
| 15 | Conditional content | Hide unconfigured data and respect flags | ProductTest switched address/contact off and on and added services. [Services](screenshots/services-390.png) | PASS |
| 16 | Legacy URLs | Converge on one homepage | /home and /pharmacy reached /. Redirects and one root canonical covered by ProductTest | PASS |
| 17 | Navigation and legal | Pages return 200 | About, contact, privacy, terms, disclaimer, custom services and pharmacists loaded. See screenshots by page | PASS |
| 18 | Catalogue and paging | 12 then 5 visible results | 17 published, 2 excluded, 5 cards on page two. [Page two](screenshots/page2-1440.png) | PASS |
| 19 | Search | Resolve name, brand, generic and empty results | Browser form opened Paracetamol. HTTP searches matched Sample 17. [No results](screenshots/empty-search-390.png) | PASS |
| 20 | Detail and slugs | Resolve current and stale slugs and reject missing data | Stale slug reached /medicines/1/paracetamol. Missing slug, missing ID, inactive and invisible records returned 404. Deleted item rechecked in AcceptanceTest | PASS |
| 21 | Categories | Only categories containing public medicines appear | Visible filter rendered. Private-only category label absent even when filtered by ID. [Category](screenshots/category-390.png) | PASS |
| 22 | Private data | Keep fixture markers out of public HTML | 13 public responses excluded supplier, cost, batch, movement, owner, admin email, hidden staff, licence and medicine markers. ReleaseTest verified availability off on root and catalogue | PASS |
| 23 | Resources | Serve approved guides and media in source | 10 guides, 5 previews, allowlisted RC2 UI ZIP and checksum, /up and robots returned 200. Missing release assets are optional in distribution | PASS |
| 24 | SEO retest | Distinct titles and descriptions in sampled set | 13 of 13 distinct for each after fix, previously 11 and 7. Each had one canonical, description and OG title, description and URL | PASS |
| 25 | Crawl controls | Sitemap URLs resolve and search stays noindex | 26 distinct local URLs returned 200. No hidden drugs. Robots referenced sandbox sitemap and disallowed /admin. Search canonical omitted q | PASS |
| 26 | Login and sessions | Require credentials, rotate sessions and limit retries | PharmacyTest, ReleaseTest, Chromium invalid login then successful login and logout. [Error](screenshots/login-error-390.png) | PASS |
| 27 | CSRF | Reject form submission without token | Isolated web login middleware returned 419. Normal token-bearing installer and admin submissions succeeded | PASS |
| 28 | Account | Require current password and preserve new login | AcceptanceTest verified wrong current password rejection, hash and login after change | PASS |
| 29 | Authorization | Restrict administrative operations to owner | Guest redirect plus non-owner GET, POST and DELETE denied across SchemaV1 lists. Backup download denied after logout | PASS |
| 30 | CRUD | Create, view, edit, search and delete supported entities | Categories, medicines, pharmacists, licences, media and pages exercised in AcceptanceTest. Missing required inputs and protected deletion rejected | PASS |
| 31 | Uniqueness | Enforce existing unique keys | Duplicate category, registration, slug and batch rejected. [Feedback](screenshots/duplicate-390.png) | PASS |
| 32 | Settings | Persist profile, site, SEO, theme and system | AcceptanceTest reloaded logo, social title, website name and public origin | PASS |
| 33 | Lists and activity | Filter and page the results | Manufacturer and category filter tested together. Activity reached page 2. Admin medicines page 2 showed four rows for 19 records | PASS |
| 34 | Statistics | Reconcile counts and alerts | Chromium showed 19 total, 1 in stock, 18 out, 1 low and two expiry warnings. [Dashboard](screenshots/light-dashboard-1440.png) | PASS |
| 35 | Stock operations | Respect available quantity, expiry and history | PharmacyTest and AcceptanceTest exercised initial purchase, increase, decrease, zero, insufficient, duplicate and expired exclusion | PASS |
| 36 | Concurrent stock | Prevent overdraft and duplicate committed entries | Eight independent Laravel CLI processes requested one unit each from five. Five accepted, three declined. Ledger balances 5,4,3,2,1,0 | PASS |
| 37 | Money | Accept 999999.99 and reject unsafe precision | DECIMAL(8,2) checked on MySQL. Minimum cent and maximum restored. Negative, overflow, scientific and excessive decimals rejected | PASS |
| 38 | CSV | Export, import and roll back failed rows | ReleaseTest and PharmacyTest checked medicine and batch CSV, max amount, bad second row and unchanged quantities | PASS |
| 39 | QR | Generate both formats and point to valid routes | PNG and SVG MIME checked. Rendered image width 560. /pharmacy redirects to root, catalogue points to /medicines | PASS |
| 40 | Fresh installer | Complete all seven steps twice | Chromium source and extracted production ZIP on separate empty DBs. [Step 7](screenshots/install-7-390.png) and [candidate login](screenshots/candidate-login-1440.png) | PASS |
| 41 | Installer checks | Recognize failed prerequisites | Missing writable directory stopped front controller, simulated absent GD flagged Enable gd, debug-mode check blocked step 2. No real host settings changed | PASS |
| 42 | DB configuration | Reject incorrect login and nonempty DB | MySqlInstallTest used invalid username and preserved a partial schema marker. Fresh credentials worked | PASS |
| 43 | Installer locking | Block simultaneous finish, partial state and repeat setup | Held mutex and interrupted markers returned 409, subsequent installed GET and POST returned 404. Seed, encrypted config and hash checked | PASS |
| 44 | Uploads | Enforce image and private file boundaries | ReleaseTest and PharmacyTest cover invalid uploads, private PDF, image and path handling. Candidate logo displayed | PASS |
| 45 | Snapshot validation | Require authenticated owner and intact snapshot | Password, truncated ciphertext, wrong shape and invalid foreign key failed. Transaction rollback retained pre-restore records | PASS |
| 46 | Snapshot recovery | Restore business records and preserve account | Profile, system threshold, medicine, batch, money and three ledger rows restored. One backup file remained. ReleaseTest checked unchanged password hash | PASS |
| 47 | Full recovery | Recover separately with files and SQL | New candidate extraction, MySQL dump into different database and private storage copy. 23 tables, one account, logo, one snapshot, login and lock verified. [Recovered](screenshots/recovered-1440.png) | PASS |
| 48 | Responsive public | Avoid page overflow at five widths | 13 populated routes and empty home passed width checks. [Tablet](screenshots/home-820.png) and [mobile](screenshots/catalogue-360.png) | PASS |
| 49 | Responsive admin | Check navigation, dark and light layouts | 20 admin screens per mode at five widths. No page overflow. Medicine table scrolls internally. [Dark](screenshots/dark-dashboard-360.png) | PASS |
| 50 | Installer and login UI | Check widths, status and validation | Seven steps resized to all five widths, login success and validation errors captured. [Login](screenshots/success-1024.png) | PASS |
| 51 | Keyboard and semantics | Focusable controls, named navigation and headings | Tab reached outlined skip link. Escape closed menus and admin focus returned to toggle. Five sampled pages each had one main and h1. [Menu](screenshots/navigation-360.png) | PASS |
| 52 | Chromium runtime | No unexpected browser errors | Page error, console error, failed requests and bad response listeners empty on normal flows. Isolated Laravel log folders empty. No PHP fatal or warning in server logs | PASS |
| 53 | Legacy archive parity | An archive promoted as current must match this homepage | All three original ZIPs lack current home partial. Preserved deliberately. Only the separate candidate matches | FAIL |
| 54 | Standalone HTTP hardening | Production header baseline present at origin | Local PHP response included X-Powered-By and lacked CSP, HSTS, frame and global nosniff headers. TLS edge untested. See S3 | FAIL |
| 55 | Firefox | Run isolated matrix | No installed Firefox engine or Playwright Firefox | BLOCKED |
| 56 | Safari and WebKit | Run isolated matrix | Safari WebDriver refused session because remote automation was disabled. Playwright WebKit absent | BLOCKED |
| 57 | Static type analysis | Run existing analyzer | Neither PHPStan nor Psalm installed. No new tooling added | BLOCKED |
| 58 | Hosting acceptance | Verify intended TLS, private files and rewrite rules | No production-like cPanel, Apache or VPS HTTPS target supplied | BLOCKED |
| 59 | Manual accessibility | Verify contrast and assistive technology | No exhaustive contrast measurements or screen reader run | NOT TESTED |
| 60 | Physical QR workflow | Verify printer and scan | Browser graphics only | NOT TESTED |
| 61 | Capacity | Verify production-sized backups, concurrent restore and sustained load | Small fixtures only. Restore requires paused writes | NOT TESTED |
| 62 | Extended interactions | Verify every filter, every control and transition | No full Cartesian matrix per CRUD screen, slow-network loading state or every image aspect ratio | NOT TESTED |
| 63 | Installer fault recovery | Verify hard interruption during write and real missing PHP module | Marker, lock and simulated requirement tests only. No process kill during migration | NOT TESTED |
| 64 | Independent application security assessment | Evaluate deployed service | Defensive code and control review only. No offensive probing or production penetration test | NOT TESTED |
| 65 | Contact form | Validate inquiry inputs | Contact page provides links only | NOT APPLICABLE |
| 66 | Archive extraction in snapshot restore | Reject unsafe ZIP entries | Application snapshots are encrypted JSON data and have no archive extraction step | NOT APPLICABLE |
| 67 | Structured data | Check schema markup | No JSON-LD feature in Classic | NOT APPLICABLE |
| 68 | Public and installer theme switching | Toggle both modes | Only admin provides dark mode | NOT APPLICABLE |

## Evidence and reproduction

- [MySQL result](phpunit.txt), [route inventory](routes.txt), [96 PNG captures](screenshots/), [Composer](composer-audit.json) and [npm](npm-audit.json). Browser observations and CLI outcomes without separate raw logs are recorded in the table. Sensitive logs and credentials are excluded.
- Test code lives in `tests/Feature/{AcceptanceTest,MySqlInstallTest,PharmacyTest,ProductTest,ReleaseTest}.php` and `tests/Unit`. Use the test harness only with empty, separately provisioned databases. Set TEST_MYSQL_SOCKET, TEST_MYSQL_USER, TEST_MYSQL_PASSWORD and TEST_MYSQL_DATABASE for installation, with DB_SOCKET matching the test socket and DB_DATABASE a different empty pharmacy_test_ database. Use the same restricted test account for DB_USERNAME and DB_PASSWORD and set DB_CONNECTION to mysql. Run `vendor/bin/phpunit --no-progress --testdox`. Without the installer variables, the secondary SQLite run skipped fresh installation.
- Build checks used `composer validate --strict`, `composer check-platform-reqs --no-dev`, `composer audit --locked --no-dev`, `npm audit`, `npm run build`, PHP lint, `git diff --check` and Artisan route/config/view/cache commands in a separate copy. Registry DNS initially failed in the sandbox. Approved retries completed. No package was added.
- For browser reproduction, install on a private temporary host, check the empty homepage, then create two published categories plus a private-only category, 17 visible active medicines including two featured, one inactive and one hidden. Use one visible and one private pharmacist and licence, configured hours, address, contact and a services page. Compare dashboard before concurrent deductions. The clock-dependent dates are fixture dates. Screenshots predate the metadata-only retest except the candidate, duplicate and recovered samples.
- Browser listeners covered console, page, request and response errors on normal flows. HTTP checks for negative statuses ran outside the normal navigation matrix. Historical testing errors were present in older local logs. No new PHP warning or fatal was seen in the three isolated server logs.
