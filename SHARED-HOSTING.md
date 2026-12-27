# Browser installation on cPanel

1. Enable directory privacy or restrict access to your IP before uploading. Enable HTTPS and select PHP 8.2 or later with PDO MySQL, ctype, curl, DOM, fileinfo, filter, GD with PNG, hash, mbstring, OpenSSL, PCRE, session, tokenizer and XML. Use MySQL 8 with InnoDB. Check [requirements](INSTALLATION.md). In MySQL Databases create an empty database and a dedicated user with privileges on that database only. Save the full names including cPanel prefixes.
2. Use File Manager to upload and extract the distribution ZIP outside public_html. Enable hidden files. Place the application in /home/ACCOUNT/pharmacomply. Confirm that vendor/autoload.php, public/.htaccess and storage/app/private exist. Remove the uploaded archive from the host.
3. Set the domain document root to /home/ACCOUNT/pharmacomply/public. Enable Apache rewrite and .htaccess. Publish at the domain root, not a subfolder.
4. Keep files owned by your hosting account. Typical starting modes are 755 for directories and 644 for files. PHP must be able to write storage and bootstrap/cache. Use 700 for private directories and 600 for secrets when PHP runs as your account. Never grant world write.
5. Open your HTTPS domain. In Welcome, copy the exact `approve-` filename displayed in your own browser. Use File Manager to create that empty file under `storage/app/private` without a filename extension. Confirm it is the only file starting with `approve-` and select Start installation. Check requirements, use the host and port supplied by your provider (127.0.0.1 for local TCP or localhost for a local socket), test credentials, enter the pharmacy, licence and admin details, confirm Classic Medical and install. Leave the tab open until sign-in appears.
6. Confirm /install returns 404 and that /.env, /storage/app/private/key and /vendor/autoload.php are inaccessible. No storage symlink is needed. Files are served through checked routes. Never link private storage. Remove the temporary access restriction after these checks.

## Browser approval

The filename is different for each browser session. Never approve a name from someone else or share session cookies. Keep the file empty and in place until the wizard removes it on success. Approval expires one hour from first opening Welcome. Removing it revokes further steps. If you close the session or it expires before migration, first confirm nobody is installing and there are no installed, installing or pending markers. Remove stale `approve-` files only, open Welcome in a new browser session and approve that session. Two approval files block both sessions. If installation started, use the recovery procedure below. Approval cannot unlock an installed or interrupted site. Use local storage supporting exclusive locks and atomic rename. Never serve private files or include approvals in release archives.

## Fixed public_html

If your domain cannot change roots, keep the complete project in /home/ACCOUNT/pharmacomply. Copy only the contents of public, including .htaccess, into an empty public_html. In public_html/index.php replace every occurrence of `__DIR__.'/../` with `__DIR__.'/../pharmacomply/` including the preflight checks. Repeat for each upgrade. If your host allows no private sibling directory, use another hosting layout. Do not expose the application directory.

## Recovery

A 419 response usually means the session expired. If no write stage began, restart in a private window. Database credentials stay in the encrypted setup session. Do not post them in support requests.

| Observation | Next step |
|---|---|
| Empty database | Continue. The installer checks again under an exclusive file lock before writing. |
| Unrelated tables or possible partial schema | No tables are removed. Preserve the database and select a different empty database for a new installation. |
| Existing pharmacy detected | Stop. Restore the matching database, application key, uploads and installed file as one set. |
| 409 during installation | Wait for other requests to finish. Check the stage and instructions below before retrying. |
| /install returns 404 after success | Expected. Use /login. Never remove the installed file to perform an upgrade. |

The private markers are in storage/app/private. An installing marker records schema creation or initial records. A pending file can contain encrypted database settings awaiting final publication. The mutex file itself can remain after successful setup. Never remove it while the server is active.

1. Restrict public access and confirm no installation request is running. Preserve a full database export and a copy of the project and private storage before changing anything.
2. If installed exists, restore missing matching files and the original encryption key. Do not rename pending to installed or delete the lock. If a populated database has lost its matching settings, seek private administrator assistance before proceeding.
3. For a failed new installation with no prior pharmacy, keep the old directory and database for diagnosis. Fix the reported write permissions, database grants or PHP execution limits. Extract a clean copy to a separate private directory and point it at a different empty database in a fresh browser session. Do not reuse interrupted markers or run destructive migration commands.
4. Confirm the new installation, then change the document root. Keep backups until data has been reconciled. See [full backup and migration](SECURITY.md) and the [production checklist](INSTALLATION.md#production-checklist).

Live cPanel deployment has not been verified for this release.
