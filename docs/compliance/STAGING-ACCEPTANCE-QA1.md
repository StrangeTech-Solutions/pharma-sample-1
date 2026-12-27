# PharmaComply v1.1.0-rc.1 QA Revision 1 · Staging acceptance

28 December 2026 · **HOLD stable release**. Controlled local staging completed with two failed memory profiles and unavailable hosting and native Safari environments. No publication, push, tag, application edits or package changes were made during this validation.

## Deployment evidence

- Exact input `PharmaComply-v1.1.0-rc.1-qa.1.zip`. SHA-256 matched the accompanying checksum before deployment.
```
8c62f3255008b3befd1cb06eea0756e8148a6a8ef8071cfef9965e2506c46c7d
```
- All 12 existing distribution files matched their pre-run SHA-256 values. Four independent extractions matched every packaged file byte for byte after testing. Generated installation state was outside the distributed file set.
- Backed up the fictional Willow preview before deployment with a full single-transaction MySQL dump (27 tables, routines, triggers and events requested) and private storage archive. Also saved the populated legacy database and private directory immediately before migration. Verified checksums on both sets. Restricted local copies reside outside the repository. They contain sensitive installation material and must never be uploaded as release assets.
- Separate MySQL schemas and users for fresh, recovery, upgrade and memory testing. No real pharmacy, customer or patient records. Local Apache 2.4.66 with PHP 8.2.29 FPM, public-only document roots and TLS on loopback. The memory test used PHP CLI against the packaged recovery service. These results do not establish cPanel compatibility.
- This report records staging observations. Earlier PHPUnit results are documented separately in the [QA report](RELEASE-READINESS.md).

## Mandatory checks

| Check | Result | Evidence |
|---|---|---|
| 1. Fresh ZIP | PASS | Seven wizard steps completed on fresh and recovery instances over HTTPS. Both lists initially returned 404. |
| 2. Upgrade | PASS for schema and data | Applied v1.0.1 migrations from f8d2c52 to a separate schema, populated it, then migrated with the packaged code. Compared 16 records in 14 business tables. Original fields matched, PTR and holder stayed null. Login, licence, compliance and installer lock checked. This was a recreated legacy schema, not a production host upgrade. |
| 3. Access | PASS | Administrator signed in. Guests were redirected to login and a second authenticated account received 403 on inspection, backup and history reads. |
| 4. Public disclosures | PASS | Signed-out checks found the configured licence number, reviewed holder and pharmacist registration. |
| 5. Stock history | PASS | Stock edition 1 showed In Stock, replacement 2 showed Not Listed. Edition 1 remained available with history enabled. Unpublished draft 5 returned 404. |
| 6. Pricing | PASS for configured case | Hospital list contained PTR 23.45, PTC 34.56 and MRP 45.67. Private batch cost 12.34 and inspection note were absent from checked public HTML. |
| 7. Price list | PASS | Two price editions published. Current list rendered and the PDF endpoint returned a PDF signature. |
| 8. Inspection | PASS | Synthetic private PDF uploaded. Authorized bytes matched the fixture. Response included no-store and nosniff. |
| 9. Audit | PASS | Admin history contained publication and upload events. Original events were compared after recovery and a restore event was added. |
| 10. QR and print | PASS for digital output | Four destinations, both PNG and SVG responses, loaded QR image under print media and a 134,430-byte A4 poster PDF. Physical printing and optical scanning were outside this check. |
| 11. Encrypted backup | PASS | Authorized download matched the stored ciphertext. Version 2 included 18 tables and one linked attachment. Checked decrypted payload and ciphertext for actual key material and staging credentials. No matches, no users table. |
| 12. Separate recovery | PASS | Independent fresh install and database, matching administrator ID and original key supplied separately. Compared every original snapshot row in all 18 tables and attachment SHA-256. Additional audit/activity rows allowed. Rechecked public lists and authenticated PDF download. Saved list visibility was explicitly selected. |
| 13. Integrity and rollback | PASS for handled faults | Truncated ciphertext failed authentication. An encrypted fixture with a wrong attachment hash was rejected. A duplicate unique category forced database rollback after staging. No new inspection files, categories or editions remained. |
| 14. Private resources | PASS | Direct storage, installation key, environment and inspection asset probes returned 404. Protected routes denied guest and non-manager access. |
| 15. Installer | PASS | Missing CSRF returned 419, valid token without filesystem approval returned 403, post-install GET returned 404 including after upgrade. |

## Hosting and browser matrix

| Environment | Result | Evidence or blocker |
|---|---|---|
| Local Apache + PHP-FPM | PASS | ZIP public directory and supplied rewrite rules served the installer, dynamic pages, protected downloads and PDFs. |
| TLS and headers | PASS with server configuration | OpenSSL verified TLS 1.2 and 1.3 against a temporary local CA and IP SAN. Browser runs accepted the private certificate for testing. Session cookie had Secure, HttpOnly and SameSite=Lax. No external public trust or domain redirect check. |
| cPanel/shared hosting | **BLOCKED** | No separate cPanel host, domain or authorized account available. Host limits, control-panel setup and externally trusted HTTPS remain open. |
| Chrome 159, Firefox 151, Playwright WebKit 26.5 | PASS | Final runs checked login, downloads, public content and 11 pages per engine at 1440 and 390 CSS pixels. No horizontal overflow. A prior Chrome login wait timed out. Subsequent runs passed. |
| Native Safari | **BLOCKED** | SafariDriver declined the session because Allow Remote Automation was disabled. System preferences were left unchanged. WebKit results are recorded separately. |

The default login response exposed X-Powered-By and lacked global hardening headers. A staging-only Apache configuration removed that header and added nosniff, DENY, no-referrer, HSTS with a 300-second test lifetime and a limited CSP restricting framing, objects and base URLs. Verified these headers on the homepage, login, both lists, PDF and locked installer. These settings are external to the ZIP. Review the host configuration and HTTPS policy on the real staging domain.

## Recovery resource limits

The controlled stress fixture held 17 private PDFs, including 16 synthetic padded attachments of about 1 MiB each. The encrypted snapshot measured 39,845,376 bytes (38.00 MiB). Creation at a 512 MiB PHP limit peaked at 178.38 MiB. Recovery began with zero inspection rows and files and a changed profile sentinel.

| PHP memory limit | Recovery | Observed state |
|---|---|---|
| 64 MiB | **FAIL** | Fatal memory exhaustion during decryption. Sentinel unchanged, zero inspection rows and zero staged files. |
| 128 MiB | **FAIL** | Fatal memory exhaustion during decryption. Same unchanged sentinel and empty inspection state. |
| 256 MiB | PASS for this fixture | Peak 138.38 MiB. All 17 inspection rows, file references and hashes recovered. |

These failures occurred before replacement. They do not demonstrate rollback on hard termination during writes. The successful limit is specific to this fixture. It is not a universal minimum or a guarantee for larger archives. The [recovery guide](SECURITY-AND-PRIVACY.md) requires independent key preservation, full server backups and matching user IDs.

## Decision and next checks

1. Address memory exhaustion with a bounded recovery design or a safe preflight rejection and a tested alternative recovery path for constrained hosts. Retest the failing profiles with the same fixture and confirm that failures are actionable.
2. Validate on an authorized cPanel staging instance with a dedicated test domain, TLS and realistic resource limits. Repeat browser recovery and verify host protections. Complete native Safari testing if available.
3. Keep the signed UP FSDA order **UNVERIFIED** as recorded in the [regulatory mapping](UP-FSDA-REGULATORY-MAPPING.md). No government certification or guaranteed compliance is claimed.
4. Stable v1.1.0 remains pending. Obtain separate explicit publication approval after acceptance. GitHub push and release are on hold.
