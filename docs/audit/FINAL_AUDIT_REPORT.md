# PharmaComply final audit

27 December 2026 · Asia/Kolkata · **NOT READY FOR RELEASE**

The new candidate passed local installation and core business workflows. Public release remains on hold until the host proves private setup, HTTPS and file isolation. The historical ZIPs remain intact and must be distinguished from the audited candidate.

## Scope and identity

The Git repository had no resolvable HEAD. The working tree included existing staged and unstaged work. The exact tested production artifact is `dist/PharmaComply-candidate.zip`, SHA-256 `23807dc7111ccc0350484c49973f5139bd8cfef6349c919a10f9caece0f44f8a`. A separate copy was built using the project package script and locked dependencies. No upload or release was performed.

macOS 15.6.1, PHP 8.2.29, Laravel 12.78.0, MySQL 8.0.46, Composer 2.9.2, Node 24.7.0, npm 11.5.1, Tailwind 4.3.5, Alpine 3.17.6, PHPUnit 11.5.58 and Chromium 159.0.8154.6. The MIT single-pharmacy model, Classic Medical default, Entry, SchemaV1 and seven-step installer remain intact. No dependency, schema, permission, admin route or database migration change was made during this audit.

## Results

| Area | Evidence and interpretation |
|---|---|
| Main installation | Read-only HTTP check on 8012 returned the configured PharmaComply Demo Pharmacy, without software marketing. No real records were edited or migrated. No byte-level database comparison was attempted. |
| Website | Fresh empty state and populated isolated installation passed. The configured logo loaded on the candidate. Public fixtures excluded hidden staff, drug, category, licence, supplier, batch, cost and movement markers. Categories derive from active, visible medicines. Services depend on the services content page. |
| Admin | Authentication, owner-only management, password change, profile, CRUD, protected records, filters, activity, CSV, settings, dashboard, QR and logout were exercised. Uniqueness follows the actual keys. Medicine names and licence numbers are not unique constraints. Batches use adjustments, transactions and activity are read-only, settings are singletons. |
| Inventory | Expiry exclusion, low stock, money, failed imports and negative balance prevention passed. Independent MySQL writers left exactly the expected ledger. This does not establish general idempotency of repeated valid adjustments. |
| Setup and recovery | Two fresh browser installs, invalid credentials, partial-state protection, held mutex and repeat-install checks passed. Snapshot rollback survived an invalid foreign key. A full SQL and private file rehearsal recovered an independent copy on the same host. |
| UX | 96 [screenshots](screenshots/) from isolated records. No document overflow in sampled layouts. At 360 px the medicine table scrolls within a 288 px region for 952 px of columns. Mobile menus and keyboard dismissal worked. Browser listeners saw no unexpected errors in normal flows. No claim of universal accessibility. |
| SEO | Root canonical, stale slug, category and pagination URLs, search noindex, OG and 26 sitemap targets verified. Metadata uniqueness improved in the tested set. No external indexing check. |
| Quality | 48 PHP lint checks, Composer validation, production build, Blade and route/config compilation, dependency checks and isolated ZIP build passed. No TODO, FIXME or debug dump matches in the scoped application scan. Static type tooling was unavailable. |

## Findings and actions

[Security findings S1–S6](SECURITY_AUDIT.md) cover conditional installer exposure, cache permissions, headers, retained uploads, snapshot scope and owner identity. No Critical finding was confirmed. The following functional findings are counted separately.

| ID | Severity | Observation | Action and status |
|---|---|---|---|
| R1 | High | Packaging targeted the original RC2 filename and could replace an existing artifact. | Changed scripts/package.sh to a candidate filename with existing-file refusal and no-clobber output. A repeat run refused overwrite and checksums matched. Fixed. |
| R2 | Medium | The packaging allowlist omitted UI-VERIFICATION.md and docs/ui previews required by the documentation controller. | Included the guide and five approved PNGs with build checks. Candidate guide returned 200. Fixed. |
| R3 | Low | Catalogue, pagination and search reused titles. Descriptions reused generic fallback text. | Updated Classic metadata and added regression coverage. Distinct titles increased from 11 to 13 and descriptions from 7 to 13 across 13 URLs. Fixed in this sample. |
| R4 | Medium | Existing archives predate the corrected homepage. The source-only optional download still targets a historical UI archive. | README now distinguishes candidate testing from historical archives. Original downloads preserved. Release owner must promote the verified artifact under a distinct version. Open. |
| R5 | Low | Narrow tables require internal horizontal scrolling. | Existing scrolling preserved. Consider a more obvious scroll cue during a future UI review. Open. |
| R6 | Informational | Legacy product templates and scoped styles remain alongside used documentation assets. | No marketing root handler is registered. Avoid deleting shared documentation assets. |

## Inspection record and RC2 comparison

- Reviewed routes/web.php, public/index.php and .htaccess, bootstrap/app.php, config for sessions, trusted proxies, themes and local files, AppServiceProvider, Installed, SessionSecurity and EntryPolicy.
- Reviewed controllers Site, Product, Admin, Backup and Install, services Setup and Inventory, Entry, Batch, User, SchemaV1, migration and seeder definitions. The RC2 archive comparison found byte-identical schema and inventory files. Admin now includes additional dashboard data and CSV feedback. QR homepage targets /pharmacy and follows a 301 to /. The optional page route was split into an explicit root and a single-segment page route. Admin routing and the detail convention /medicines/{id}/{slug} remain.
- Reviewed Classic site, catalogue, home, information and footer, administrator shell, dashboard, form inputs, entries and backup, installer and login paths, styles, build scripts, lockfiles, distribution manifests, test source and operational guides.
- Audit changes were limited to the packaging script, README, Classic metadata, tests/Feature/AcceptanceTest.php, generated evidence and the separate candidate. Existing frontend build was run. The original three archive hashes matched before and after. Temporary audit servers and the isolated MySQL daemon were stopped. The original root still returned 200.

[Detailed matrix](TEST_RESULTS.md) · [Release gates](RELEASE_ACCEPTANCE.md) · [Desktop](screenshots/home-1440.png) · [Tablet](screenshots/home-820.png) · [Mobile](screenshots/home-360.png)
