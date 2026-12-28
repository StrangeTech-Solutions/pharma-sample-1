# Security and privacy

## Access and storage

- The installed-site middleware and existing authenticated manage gate restrict administration to the installation’s administrator. All mutations use the web CSRF middleware. Compliance writes and public PDF generation have separate rate limits.
- Compliance settings, events, editions and inspection records sit outside the generic Entry table allowlist. Public readers check the publication pointer, timestamp, type, generation, current medicine visibility and approved fields. They cannot request a draft through the history parameter.
- The public price list is a separate snapshot. Batch purchase cost, supplier-specific details, transactions, private inspection notes and administrator IDs are excluded from its output. Avoid entering private details in free text intended for publication.
- Audit history is append-only through the application. A database administrator could still modify it. Use restricted credentials, protected log exports, server time synchronization and retention policies appropriate to your jurisdiction. Do not use shared credentials.
- **Upload only trusted PDFs.** PharmaComply does not scan for active content or malware. Files may contain scripts, links or embedded attachments. Check the source and scan files independently before upload or opening. Use a patched viewer.
- Upload checks cover the PDF extension, detected MIME type, 4 MiB limit, PDF 1.x or 2.x header, final EOF marker and cross-reference offset. These basic checks cannot establish document safety or full PDF validity. Backup and restore validate private paths, sizes, MIME types and file hashes without repeating the upload policy.
- Private inspection files have generated names in `storage/app/private/inspections`. Downloads require the manage gate and a matching database ID. They are served as attachments with no-store and nosniff. Never expose storage via a public symlink. Use encrypted disks and off-host backups. Limit access to database, server, files and audit logs.

## Backups and incident recovery

### What each copy covers

The QA build writes version 2 encrypted snapshots. These include all pharmacy tables (profile, licence holders, pharmacists, pricing including PTR, PTC and MRP, stock movements, content, site settings and activity), pharmacy type and compliance flags, all price and stock editions including drafts and superseded versions, compliance events, inspection metadata and follow-up, and all currently linked uploads. Photos, licence documents and private inspection PDFs are embedded in the authenticated encrypted file. No public storage link is needed.

The snapshot excludes users, passwords, framework tables, application and host configuration, keys, installation state, unreferenced files and earlier backups. Keep full database, private storage, key and deployment backups separately. Protect the original APP_KEY independently. Recovery requires the same installation, compatible schema and original user IDs. Use the full recovery procedure in SECURITY.md for a server loss or user recovery.

### Recovery rehearsal

1. Restrict the site to maintenance access and pause other writes. Save the current database, storage and key securely. In **Backups** choose **Create backup**, check for the success message, download the encrypted copy and record its SHA-256 separately. Keep an encrypted off-host copy. Missing or invalid linked files block creation. Investigate failures before relying on a snapshot.
2. On an isolated matching installation, verify the download against that checksum. Place the unchanged file under its original filename in `storage/app/private/backups` with owner-only access. Do not use the web root. Never unpack documents into public storage.
3. In **Backups**, select the matching filename. Enter **RESTORE** and the current administrator password. Both price and weekly stock pages remain disabled unless you explicitly select the option to restore their saved visibility. Other website and disclosure flags, including photos and licence holders, return to their saved values. Review them while access remains restricted.
4. A version 2 restore replaces pharmacy records, editions, settings and inspection records. Save newer records first. Existing compliance audit events remain, missing events are reinserted, and a restore event is added. An ID collision with different audit data stops recovery. The original snapshot does not include actions performed after capture.
5. Compare inventory balances, costs, approved prices, edition dates, previous versions, drafts, audit entries and follow-up notes. Download restored PDFs as the administrator and compare hashes. Check signed-out views, confirm private downloads are denied, then re-enable reviewed lists in **Type & settings** if appropriate. Only then reopen the site.
6. If checks fail, keep access restricted and recover from the pre-restore database and matching file backup. Never edit an encrypted snapshot. Retain older private uploads until retention and recovery needs have been reviewed.

### Compatibility and limits

Unversioned v1.0 and original rc.1 snapshots contain pharmacy rows only. Restore their linked uploads separately at the original paths first. Missing nullable prices and holder fields default to null with holder display off. Existing inspection records and compliance events stay in place. Previous editions are archived under the old generation and both lists are suspended. Review and republish. Older files cannot reconstruct compliance data they never captured.

The application checks authenticated encryption, table and column structure, counts, parent records, publication links and actors. It checks file paths, file types and embedded SHA-256 values before staging. Matching files are reused. Conflicting content gets a new private name. Database changes use a transaction and a handled failure removes newly staged files. A hard process termination may leave unreferenced private files. This is an in-memory, single-request operation. Rehearse realistic volumes under the host's memory, timeout, packet and disk limits. Use consistent native database and filesystem backups for large datasets.

Report security problems privately as described in SECURITY.md. Do not include real documents, session cookies, credentials or pharmacy data in issue reports.
