# Security and recovery

## Responsible disclosure

Security fixes currently target the development branch `main`. Historical candidates and ZIP archives have no maintained security branch. Review the [changelog](CHANGELOG.md) and retest updates in staging.

Use **Security → Report a vulnerability** on GitHub if private reporting is available. Otherwise contact the maintainer privately through a published contact method on [the owner profile](https://github.com/mynkdev-21). If none is listed, ask for a private channel in a public issue without describing the vulnerability.

Include the affected commit, environment, impact and minimal reproduction with synthetic data in your private report. Never post exploit details, credentials, approval filenames, session cookies, logs or real pharmacy records in public issues or pull requests. Coordinate disclosure with the maintainer so users can apply a fix first.

## Deployment safeguards

Keep PHP and Composer dependencies patched.

Restrict access to your IP or use hosting directory protection until installation finishes. Creating the first administrator requires browser-specific file approval. Never create an approval file requested by another person or share your browser session. Remove stale approvals after abandoning a fresh setup. Serve only public over HTTPS. Require a dedicated database account. Protect application storage, file sessions, host logs and keys. Disable public error display, enforce allowed hosts at the web server and avoid caching staff pages. Never enable debug in production. Use a unique administrator password. Only one account is supported.

The in-app backup contains encrypted pharmacy tables, settings, inventory, content and activity. It excludes administrator credentials, framework tables and physical uploads. Keep independent full database dumps and matching storage/app/private copies in protected off-host storage. Protect any external APP_KEY. Losing the key makes encrypted backups and the installation configuration unreadable.

For same-version recovery, place an unchanged downloaded file with its original name in storage/app/private/backups on the same installation. Stop other writes, create a fresh backup, open Backups, enter RESTORE and your current password and confirm. Authentication and table checks precede replacement, which runs in a transaction. Restore uploads separately. Deleted records may leave private files needed for previous snapshots. Set a retention policy and prune only after verifying backup dependencies. In-app backups run in memory inside one request. For large databases or strict hosting limits use your hosting backup service or native database tools.

Review the pharmacy's actual disclosure policies, licence wording, public contact preferences and legal pages before launch. The application does not verify registrations with a regulator.

## Full installation backup and host migration

A dashboard snapshot cannot rebuild an installation by itself. Keep a second, complete recovery set.

1. Stop writes at the web server. Record PHP and MySQL versions, the release, domain, document root and extensions. Take a consistent full MySQL export using hosting tools or mysqldump with --single-transaction and an interactive password prompt. Include users, migrations and all application tables. Store the dump outside the web root.
2. Archive the exact application source, dependency locks, compiled public assets, custom themes, private uploads, encrypted backups and storage/app/private/installed. Include any custom files and server configuration. Do not transfer live sessions or stale caches.
3. Securely preserve .env if present, any host-supplied environment settings and storage/app/private/key. An external APP_KEY takes precedence. Keep protected copies of the effective key separately from the encrypted archives. **Losing the effective APP_KEY or generated key can make the installation settings and encrypted snapshots unrecoverable.** Do not run key:generate during recovery. Do not paste keys in tickets, logs, shell arguments or documentation.
4. Encrypt the recovery set, restrict access, keep an off-host copy and verify checksums. Rehearse restoring to an isolated server regularly. Keep the last known good backup until checks pass.

### Restoring the full set

Provision a private HTTPS host with the same runtime, a separate empty database and matching release. Restore the code, uploads, private installed file, matching key and environment before allowing web traffic. Import the full export into the empty database. The installed file contains encrypted connection settings. Preserve the same database host alias, name, port, user and password where possible. If these must change, have a trusted administrator privately re-encrypt the connection settings with the original application key using Laravel on an isolated copy. Editing .env database variables alone does not replace the encrypted settings. Do not start the wizard against a restored database.

Check directory ownership, TLS, proxy settings and document root. Clear stale compiled views and config caches. Confirm the installer is locked and compare record counts, batch totals, document access and admin login with the old installation. Update APP_URL and the public URL under System after a domain change. Regenerate QR posters, check canonical URLs, then switch DNS. Keep the old server read-only until the migration is verified. Restore the prior backup and routing together if checks fail.
