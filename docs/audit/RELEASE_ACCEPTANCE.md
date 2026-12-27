# Release acceptance · 27 December 2026

## READY FOR PRIVATE STAGING

**Installer security — FIXED AND VERIFIED** on the remediated source. [See the installer report](INSTALLER_SECURITY_REMEDIATION.md). Stage the updated source with locked dependencies in a restricted environment. Every ZIP currently in dist, including the previous candidate, predates the installer fix. Do not deploy those archives as remediated builds.

**Public release remains on hold.** No production hosting, HTTPS, response policy or additional browser acceptance was undertaken. The prior general-release hold and historical failures still apply.

| Gate | Result | Required evidence before promotion |
|---|---|---|
| Functional core | PASS | Retain the new 34-test run and verify a separately rebuilt artifact before distribution. |
| Application installer approval | PASS locally | Retest private file approval and lock with the final release artifact. |
| Hosting privacy | BLOCKED | On a private HTTPS staging domain verify access restriction before installation, post-install 404, root-only public directory, private key and storage isolation, redirects, trusted proxy handling and secure session cookies. |
| HTTP response policy | FAIL · Medium | Apply host-level headers and retest rendered pages, scripts, admin forms and assets over TLS. Loopback results alone cannot verify production. |
| Artifact identity | FAIL for historical archives · Medium | Original archives do not include current homepage code. The previous candidate also lacks browser approval. Assign a distinct release label and verify the final published checksum and download target. Retest any rebuilt file. |
| Browser coverage | BLOCKED | Repeat the public, installer, sign-in and admin matrix in Firefox and Safari/WebKit before claiming compatibility. |
| Recovery | PASS locally | Rehearse a host-sized full backup and restore on the target, including independent key, uploads and account recovery. |

### Deployment prerequisites

Use PHP 8.2+ with the extensions in INSTALLATION.md, MySQL 8 with a dedicated empty database and restricted account, an HTTPS domain, suitable upload and memory limits and a PHP worker able to write private storage and bootstrap/cache. Serve only public/. Keep logs, sessions, secrets and caches outside the web root. Avoid config caching. Restrict installation access before uploading the project. Only remove that restriction after verifying the owner login and lock. A cPanel account or VPS must satisfy these requirements independently. Docker is optional.

### Remaining limitations and manual checks

- No production cPanel, Apache rewrite, Nginx or TLS proxy environment was exercised. The PHP development server was used only on loopback. MariaDB and subfolder deployments are outside this acceptance scope.
- Verify file ownership and permissions for the actual PHP worker, off-host key recovery, realistic inventory volume, backup resource limits and business data reconciliation under paused writes.
- Check keyboard and assistive technology behavior, measured contrast, phone table scrolling, image scaling, physical printing and QR scanning on target devices. Confirm configured pharmacy identity, licence visibility, privacy content, public URL and legal copy.
- Retained private uploads need a retention policy. Optional static type analysis was unavailable. No physical printer, search engine ranking or independent penetration-testing claim is made.

**Evidence** · [Audit](FINAL_AUDIT_REPORT.md) · [Tests](TEST_RESULTS.md) · [Security](SECURITY_AUDIT.md) · [Screenshots](screenshots/)

Remediated source passed 34 PHPUnit tests with 676 assertions. The prior local result was 27 tests with 578 assertions. The separate acceptance matrix recorded 52 PASS, 2 FAIL, 4 BLOCKED, 6 NOT TESTED and 4 NOT APPLICABLE. No release was published.
