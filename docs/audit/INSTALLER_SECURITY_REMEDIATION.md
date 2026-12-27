# Installer security remediation · 27 December 2026

**Installer security — FIXED AND VERIFIED** for the tested source on local storage.

**Overall — READY FOR PRIVATE STAGING.** Public release remains on hold. No existing ZIP contains this fix. No ZIP was rebuilt, renamed or changed.

## Finding S1 and root cause

The earlier GET/POST route used Laravel web sessions, CSRF, throttling, step order and a completion mutex. Every fresh browser could obtain its own valid session and CSRF token. No check distinguished the hosting operator from another first visitor. The mutex serialized final writes while allowing the first browser to establish ownership. A missing link or a post-install 404 could not solve this first-use problem.

## Behavior and operator workflow

| Phase | Previously | Remediated source |
|---|---|---|
| Welcome | Anyone could advance | The public welcome view shows only instructions and a server-generated name for that browser. An operator must create a matching empty regular file in private storage. |
| In progress | Step number in session | The session and its private approval must match. Expired, revoked, nonempty, symlinked or ambiguous approvals are denied. Confirmation rotates the session ID and discards earlier setup data. |
| Connection error | Some connection inputs were flashed | Fixed local redirect and validation errors without flashing database inputs. Query strings are refused. |
| Interrupted | Recovery phase visible to visitors | An unapproved visitor receives a generic pause or denial. An approved session can see the recovery stage. Neither can resume over partial markers. |
| Finalization | Mutex, DB check and encrypted rename | Retains those checks, revalidates approval under the mutex and creates new private files with restrictive permissions. Marker precedes migration. Only the complete encrypted pending file is published by same-directory rename. |
| Installed | Installed marker checked | Server-side config or marker closes setup. A conflicting path also fails closed. The approved session is invalidated. Deleting browser storage never clears a server lock. |

Open Welcome in your own browser and create exactly the displayed empty `approve-` file inside `storage/app/private` through your hosting file manager. Use the exact name without an extension. There is no shared setup password or setup code field. The name comes from 16 random bytes and is kept in an encrypted server-side session. File creation proves access to private storage. Never approve a name sent by someone else. The one-hour lifetime begins at Welcome. Removing the file blocks subsequent steps. The wizard removes it after publication. A stale approval may need manual removal before a fresh attempt.

Keep the site private during setup. Follow [recovery instructions](../../SHARED-HOSTING.md#recovery) for any installation markers. Do not delete an installed marker, promote a pending file, or retry migrations against a partially populated database. Loss of both the lock and storage requires recovery from an independent backup. No browser operation resets these files.

## Implementation and files

- `routes/web.php` retains the same route and throttle, adding session request serialization. The independent nonblocking filesystem mutex still protects the final write across processes. Web CSRF remains enabled.
- `app/Http/Controllers/Install.php` checks the installed state first, constrains the request method, rejects query input, enforces approval and strict step ordering, limits pharmacy fields, suppresses input replay and limits installer response caching, framing and referrers. Server-side validation and fixed migration arguments remain. No request value selects a file path or command.
- `app/Services/Setup.php` checks single approval, expiry, markers and lock state, uses exclusive creation for initial markers and pending configuration, verifies writes and protects new files with a restrictive creation mask. `app/Providers/AppServiceProvider.php` avoids loading installer-managed runtime secrets while building standard CLI config caches. `public/index.php` no longer names the missing storage directory on preflight failure.
- `resources/views/install.blade.php` provides the step 1 approval instructions and database retry guidance. `INSTALLATION.md`, `SHARED-HOSTING.md` and `SECURITY.md` describe the operational change.
- `tests/TestCase.php`, `tests/Feature/InstallerSecurityTest.php`, `MySqlInstallTest.php`, `PharmacyTest.php` and `ReleaseTest.php` cover the browser approval lifecycle, migration failure, lock and existing functionality. Updated audit files are SECURITY_AUDIT.md, TEST_RESULTS.md, RELEASE_ACCEPTANCE.md and this report, with two TestDox outputs and two new captures.
- No database schema, admin permissions, theme, inventory logic, business data or dependencies changed. The existing installation received read-only HTTP checks. Four original archive checksum checks passed.

## Scenario results

Environment was PHP 8.2.29, Laravel 12.78.0, MySQL 8.0.46 with networking disabled, Chromium 159 and two PHP loopback processes serving the same isolated copy. PHPUnit used separate fresh schemas for the installer and application tests. The browser used another disposable database. Tests used fake account and pharmacy information. No production credentials are included.

| Scenario | Observed result | Status |
|---|---|---|
| Fresh uninstalled application | Root opened Welcome. Approved browser completed all seven steps. Pre-approval screenshots are retained locally. | PASS |
| Invalid installation input | Invalid host, weak password, out-of-order and malformed steps rejected. | PASS |
| Incorrect database credentials | Invalid username in MySQL test and wrong password in browser produced safe errors. Connection values absent from returned HTML, URL and flashed inputs. | PASS |
| Unauthorized state modification | Missing CSRF returned 419. Valid token without approval and a separate unapproved browser returned 403. Submitted approval fields did not grant access. | PASS |
| Approval lifecycle | Session rotated. Expired, removed, conflicting and nonempty files denied. Previous wizard data discarded on expiry. | PASS |
| Concurrent installation | Two workers received simultaneous final POSTs for one authorized session. One redirected to login, the stale request returned 419. Exactly one user, profile, system, website and theme row. Independent held-mutex test returned 409. | PASS |
| Interrupted installation | Existing partial DB marker survived. Pending and installing states blocked further writes. Detailed phase restricted to authorized session. | PASS |
| Failed installation | Simulated migration command failure left installing but neither pending nor installed. Repeated attempts returned 409. Clean separate storage subsequently installed successfully. | PASS |
| Invalid recovery | Unapproved recovery POST rejected. Approved request could not skip the interrupted state or replace pending contents. | PASS |
| Completion and lock | Encrypted installed data decrypted to expected test database. No pending, installing or approval remained. Key, mutex and installed file modes were 0600. | PASS |
| Installed GET and POST | GET and valid-CSRF POST after login returned 404. PHPUnit checked both methods independently. | PASS |
| Alternative methods | HEAD, PUT, PATCH and DELETE yielded 404 or 405 without wizard execution. | PASS |
| New browser session | Cleared cookies, reloaded homepage and logged in. Setup remained locked. | PASS |
| Cookie and query input | Invalid session cookie and step query did not override installed state. Uninstalled query rejected. | PASS |
| Admin login and dashboard | Fresh owner authenticated to /admin. Admin identity alone did not grant wizard authorization. | PASS |
| Existing public homepage | Existing 8012 root returned 200 and PharmaComply Demo Pharmacy. Existing /install returned 404. Isolated homepage showed Willow Pharmacy. | PASS |
| Inventory | Full suite verified ledger, low stock, expiry, decimal and CSV behavior. | PASS |
| Backup and restore | Full suite exercised encrypted snapshot restore, rejected damaged data and transaction rollback. | PASS |
| Private paths | Local public-only document root denied test .env, application and config PHP files, private backup fixture, key, installed, pending path and config cache. Repeated after caching. | PASS locally |
| Diagnostics and logs | Private marker, database credentials and internal test path absent from sampled errors. Credential canaries absent from both PHP server logs. No Laravel error log was created in the isolated browser copy. | PASS locally |
| Cache handling | Standard config:cache after install omitted the generated key, database name and password. Cached routes and views still served the installed application. | PASS locally |

## Reproducible verification

Use only separate disposable schemas and private storage as described in [test results](TEST_RESULTS.md). Run `vendor/bin/phpunit --no-progress --testdox --filter '[Ii]nstall'` and then the full suite without the filter, provisioning new empty schemas for each run.

- [Installer tests](installer-specific.txt) passed 11 tests with 170 assertions. [Full regression](installer-full.txt) passed 34 tests with 676 assertions. No skips. Counts overlap.
- PHP lint passed for 49 files. Composer strict validation, npm production build, git diff check, route listing, route caching, view compilation and config caching succeeded. There is one GET/HEAD/POST install route. HEAD does not expose the wizard.
- No unexpected browser console errors, failed asset requests or page errors in the tested Chromium flow. The two local workers and test database daemon were stopped after verification.

## Previous failures and remaining limits

**53 Legacy archive parity — FAIL unchanged.** Historical ZIPs predate the corrected homepage. This was a packaging/version mismatch. All existing ZIPs, including the prior candidate, now also predate this security remediation. Build a separately versioned artifact from this source and retest before promotion.

**54 Standalone HTTP hardening — FAIL unchanged.** The earlier local origin lacked the expected global response policy. Installer-specific response controls do not establish a site-wide production policy. No host configuration was changed.

**BLOCKED** for production cPanel/VPS, TLS, proxy and hosting controls, Firefox, Safari/WebKit and previously unavailable static analysis. Production headers were outside this phase. Previously untested full accessibility, physical printing, capacity, exhaustive interaction, hard process termination and independent security assessment remain unverified. A mocked command failure does not reproduce a host crash or power loss.

The application depends on a dedicated public/ document root, private siblings inaccessible to the web server, restricted file ownership, trusted host configuration, HTTPS, protected cookies, local filesystem locking and atomic rename. Middleware cannot protect directly served files. The local checks do not attest to any hosting provider. Approval protects the initial operator boundary. Stolen active browser sessions, compromised host accounts, arbitrary external config caching and external environment secrets remain operational risks. Keep a matching private storage backup and clear stale caches before staging.
