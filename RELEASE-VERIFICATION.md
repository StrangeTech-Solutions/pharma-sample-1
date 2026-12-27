# PharmaComply 1.0.0-rc.2 verification

**Decision** — Candidate for staging evaluation. Production hosting and an independent security audit remain unverified.

## Local checks

Tested on macOS arm64 with PHP 8.2.29, Laravel 12.78.0, PHPUnit 11.5.58, Composer 2.9.2 and MySQL 8.0.46. The disposable server accepted private socket connections only. The existing installation was used for read-only checks.

| Check | Observed result |
|---|---|
| Composer | Strict validation passed. All 15 non-dev platform checks passed. Audit of locked production dependencies reported no known advisories. |
| PHP lint | 46 application, configuration, migration, bootstrap, route, entry point and test files passed. Compiled views and dependencies excluded. |
| PHPUnit with MySQL | 19 tests, 319 assertions, no failures or skips. Each feature test used a fresh schema. The wizard ran against a separate database. |
| Default SQLite run | 19 tests discovered, 275 assertions, one MySQL-only installer test skipped. That test ran in the MySQL suite. |
| Installation | Tested all seven steps, bad credentials, nonempty and partial databases, retained sentinel row, held file mutex, interrupted stages, lock decryption, password hashing and blocked GET/POST after completion. Contention was simulated with an already-held lock. |
| Accounts and HTTP | Tested denied admin changes, login throttling, logout, private documents, uploaded file size and type, unsafe paths, cookie flags, proxy scheme handling and database log redaction. TLS and forwarding were simulated through Laravel request tests. |
| Inventory and publication | Tested medicine and batch CSV paths, rollback of invalid imports, exact upper price limit, rejected precision overflow, stock changes, history, expiry, negative stock prevention and public visibility. Categories only appear when attached to a published active medicine. Supplier privacy uses the internal batch manufacturer field. There is no separate supplier table. |
| Application restore | Checked encrypted round trip, password rejection, corrupt data, malformed table and row shapes, unrelated account preservation and restoration of changed records. |
| Existing installation | Existing lock loaded, one account, no pending migrations. Three price columns confirmed as DECIMAL(8,2). Homepage, catalogue, staff, contact, login redirect and installer 404 checked. The local PHP preview initially missed dotted URLs. With the Laravel router, robots.txt and sitemap.xml both returned expected content. |

## Distribution verification

The versioned ZIP passed decompression and SHA-256 checks. The archive contained all 80 production packages at locked versions. Project tests, npm tooling, development dependencies, .env, installation state, private uploads, logs and generated key material were excluded. Dependency-provided runtime classes were retained. The SHA-256 file is adjacent to the ZIP.

Chromium completed all seven steps from an extracted build on another disposable MySQL database. The new admin reached the dashboard, the installer returned 404, the browser created an encrypted snapshot and the homepage showed the chosen name without the private licence. Catalogue, robots.txt, sitemap.xml and QR PNG requests succeeded. Requests for .env, the installed file and vendor/autoload.php returned 404 with only public served. The browser used the local Laravel router over loopback HTTP.

## Changes by file

- Session and diagnostic handling in bootstrap/app.php, app/Providers/AppServiceProvider.php, app/Http/Middleware/SessionSecurity.php, config/session.php, config/trustedproxy.php and .env.example.
- Setup safeguards in app/Http/Controllers/Install.php, app/Services/Setup.php and app/Services/InstallationBlocked.php.
- Validation and storage in app/Models/Entry.php, app/Http/Controllers/Site.php and app/Http/Controllers/Backup.php. The original database/migrations/2026_01_01_000000_pharmacy.php now explicitly names the original precision. SchemaV1 and existing data are unchanged. No schema upgrade needed.
- Test coverage in tests/PharmacyCase.php and tests/Feature/{PharmacyTest,MySqlInstallTest,ReleaseTest}.php. Test files remain in the source project.
- Release and operational guidance in config/app.php, scripts/package.sh, README.md, DATABASE.md, CONTRIBUTING.md, INSTALLATION.md, SHARED-HOSTING.md, SECURITY.md, CHANGELOG.md and this report.

## Deployment limits

No live cPanel, Apache, Nginx, production TLS proxy or cross-host disaster recovery environment was available. Docker and MariaDB were excluded by scope. Only PHP 8.2.29 and MySQL 8.0.46 were exercised. Higher PHP and other MySQL versions need deployment-specific validation.

Restrict the initial wizard at the host until installation completes. The lock requires persistent private storage with working file locks and atomic renames. Moving a live installation requires matching encryption material and database settings. Dashboard snapshots are memory-bound and exclude accounts and files. Test a full recovery before launch. A passing suite is not a production certification.
