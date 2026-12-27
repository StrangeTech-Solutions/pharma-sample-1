# PharmaComply 1.1.0-rc.1 QA revision 1 readiness

28 December 2026 · Local staging candidate based on v1.0.1. No tag, push, GitHub release or historical artifact replacement. Production sign-off is pending.

## Package

Use `dist/PharmaComply-v1.1.0-rc.1-qa.1.zip` with the accompanying SHA-256 file. The hash identifies this build of the working tree, including changes outside the base commit.

```
8c62f3255008b3befd1cb06eea0756e8148a6a8ef8071cfef9965e2506c46c7d
```

Production dependencies and compiled assets are bundled. ZIP integrity and checksum passed. Extracted application, views, migrations, configuration, public assets and routes matched the workspace. A filename check found no installed environment file, installer approval, demo password file, SQL dump, session data or private uploads. The historical product download path is unchanged. Use the named candidate archive for this evaluation. Screenshots and this report are repository evidence outside the installer.

Read the [installation and upgrade steps](../../INSTALLATION.md), [changelog](../../CHANGELOG.md), [operator guide](COMPLIANCE-USER-GUIDE.md), [publication guide](PUBLIC-DISCLOSURE-GUIDE.md) and [privacy guidance](SECURITY-AND-PRIVACY.md). Back up the entire database and private file storage before upgrading. Use this QA build for version 2 snapshots. The unchanged original rc.1 ZIP still has pharmacy-only snapshots. For rollback use a tested full backup and matching application files.

## Verification performed

| Check | Result |
|---|---|
| PHP 8.2.29, Laravel 12, MySQL 8 | PHPUnit passed 50 tests with 1,048 assertions in 15.068 seconds, including installer regression, 9 compliance tests and 5 snapshot tests |
| Focused SQLite tests | 5 snapshot tests passed with 128 assertions, also covered in the full MySQL run |
| Existing v1.0.1 database | Recreated the original migrations from f8d2c52 on MySQL and compared 14 business tables. All 15 seeded and fixture records retained their original fields. No implicit holder or PTR/PTC conversion |
| Clean ZIP installation | Chrome completed seven steps using a new local MySQL schema and filesystem approval. Owner login, backup creation and password-confirmed restore succeeded in Chrome. Compliance dashboard returned 200. Installer, price list and weekly stock returned 404 after setup with lists disabled |
| Disclosure boundaries | Automated checks covered private drafts, replacement versions, hidden medicines, retail price isolation, restore, CSRF, authorization, upload restrictions and controlled downloads |
| Build | Production frontend build, 58 PHP syntax checks, Blade cache, strict Composer validation, production platform requirements and Git whitespace check passed |
| Original rc.1 Chrome checks | 13 admin and public screens checked at 1440, 390 and 320 CSS pixels with no horizontal page overflow. Six guide routes loaded. Sample price PDF downloaded and first page rendered |
| Original rc.1 fictional retail demo | 24 medicines. Weekly stock, price list, drug licences and price PDF returned 200. Demo data is separate from the installation ZIP |

## Backup acceptance evidence

The [automated snapshot tests](../../tests/Feature/SnapshotTest.php) exercised recovery against disposable databases and isolated file storage. No restore ran against the active demo or the original pharmacy database.

- The hospital fixture included six stock and price editions (two published and one draft of each kind), settings, pharmacist photo, licence PDF, inspection PDF, follow-up metadata, prices, inventory and events. After removing the records, settings row and three files, the restore matched the original table rows, edition relationships, audit entries and all three file hashes. The administrator download matched the original PDF bytes.
- Explicit opt-in restored saved list visibility. A second restore left both lists offline by default. A private draft, inspection notes and purchase cost stayed out of public output. Guest and non-manager download checks passed.
- Tests rejected missing uploads, symlinks, invalid file bytes, wrong hashes, path traversal, unknown versions, missing tables, bad counts, actor and edition references, and conflicting audit events. A duplicate category caused a database failure after staging. Prior data and previous-edition links survived, new staged files were removed and unrelated file contents were preserved.
- Legacy pharmacy-only data required the original uploads. Missing price and holder columns received safe defaults. Existing inspection records and editions survived. Legacy restoration suspended publication and changed generation.
- The local Willow demo created one encrypted snapshot. The expanded backup form had no horizontal overflow at 320, 390 and 1440 CSS pixels. The isolated QA ZIP installation also completed a real browser restore.
- The ZIP contained 6,848 files. Archive integrity, SHA-256, installation and recovery links, and packaged source comparisons passed. Path and content checks detected no deployed credentials, private keys, SQL dumps, backups, live uploads, QA fixtures or demo data. All ten prior distribution files matched pre-build SHA-256 values. Pattern checks cannot prove absence of arbitrary secrets.

### Limits of the recovery test

Same-installation recovery requires the original encryption key and matching user IDs. Accounts, host configuration, installation state and unreferenced files require a separate full recovery set. Later compliance audit events are retained. Later business data can be replaced, so save a current copy and stop writes before recovery. Only the two publication switches default to off. Other visibility settings return to their saved values. Review the site under restricted access. Large data volumes, low-memory hosts, interrupted processes and full host disaster recovery remain untested. A hard interruption can leave orphan private files. See the [recovery procedure](SECURITY-AND-PRIVACY.md).

## Regulatory and operational limits

The [regulatory mapping](UP-FSDA-REGULATORY-MAPPING.md) distinguishes the [24 November UP government communication, page 2](https://information.up.gov.in/admin/UploadDocument/OtherPress/compressed_3c9436ef-2fba-4503-9d72-81340ec9eba5.pdf#page=2) from the signed 1 October order (UNVERIFIED). Website, identity, pharmacist, weekly stock and counter access measures appear in that communication. It describes PTR/PTC in a limited-choice hospital or inpatient context. Retail mode excludes the hospital publication controls. No general retail obligation or exemption is inferred.

Obtain the signed order and current clarifications from the Drug Inspector or legal counsel. Check pharmacy classification, stock units and cut-off, history, exact price fields, pack and tax basis, prescribed premises display, pharmacist photo permissions and document retention. Inspect posted materials on site. Dashboard reminders require staff review. No automatic publication, scheduled messages, dispensing, payment, multi-pharmacy workflow or government certification is provided.

## Before production

- Verify shared hosting and cPanel on HTTPS with the document root restricted to public, protected storage, correct URL, limits and backups. Rehearse full recovery on staging.
- Test Firefox, Safari/WebKit, real phones, printed QR scanning, PDF fonts for local scripts and multi-page output for large catalogues.
- Complete independent security review and malware controls. PDF format checks cannot certify file safety. Restrict access to inspection data and audit records.
- Recheck all pharmacy details and public pages anonymously before enabling real disclosures. This run does not clear any earlier unresolved acceptance items by implication.

## Screenshots

Fictional demonstration data. [Dark dashboard](screenshots/dark.png).

| Screen | Desktop | Mobile |
|---|---|---|
| admin compliance | [1440 px](screenshots/1440-admin-compliance.png) | [390 px](screenshots/390-admin-compliance.png) |
| admin compliance settings | [1440 px](screenshots/1440-admin-compliance-settings.png) | [390 px](screenshots/390-admin-compliance-settings.png) |
| admin disclosures | [1440 px](screenshots/1440-admin-disclosures.png) | [390 px](screenshots/390-admin-disclosures.png) |
| admin weekly stock | [1440 px](screenshots/1440-admin-weekly-stock.png) | [390 px](screenshots/390-admin-weekly-stock.png) |
| admin pricing | [1440 px](screenshots/1440-admin-pricing.png) | [390 px](screenshots/390-admin-pricing.png) |
| admin price list | [1440 px](screenshots/1440-admin-price-list.png) | [390 px](screenshots/390-admin-price-list.png) |
| admin compliance history | [1440 px](screenshots/1440-admin-compliance-history.png) | [390 px](screenshots/390-admin-compliance-history.png) |
| admin inspections | [1440 px](screenshots/1440-admin-inspections.png) | [390 px](screenshots/390-admin-inspections.png) |
| admin QR | [1440 px](screenshots/1440-admin-qr.png) | [390 px](screenshots/390-admin-qr.png) |
| weekly stock | [1440 px](screenshots/1440-weekly-stock.png) | [390 px](screenshots/390-weekly-stock.png) |
| price list | [1440 px](screenshots/1440-price-list.png) | [390 px](screenshots/390-price-list.png) |
| drug licences | [1440 px](screenshots/1440-drug-licences.png) | [390 px](screenshots/390-drug-licences.png) |
