# PharmaComply

<p>
  <a href="LICENSE"><img alt="MIT license" src="https://img.shields.io/badge/license-MIT-16845b"></a>
  <img alt="Laravel 12" src="https://img.shields.io/badge/Laravel-12-ef4435">
  <img alt="PHP 8.2+" src="https://img.shields.io/badge/PHP-8.2%2B-545d99">
  <img alt="MySQL 8" src="https://img.shields.io/badge/MySQL-8-00618a">
</p>

PharmaComply is a free, open-source, self-hosted pharmacy management system. Track medicine batches, review expiry alerts and publish a searchable catalogue from one Laravel application.

**One installation serves one pharmacy with one administrator.** Each pharmacy controls its own hosting, database and files. There is no SaaS service or multi-tenant mode. The public site is a directory without checkout, prescription intake or payment processing.

> **Development and staging candidate.** Production hosting and Firefox and Safari testing are pending. Review the [known limitations](#known-limitations) before deploying.

## Screenshots

These screens use fictional pharmacy records. Visitors see the pharmacy at `/` and can browse the catalogue at `/medicines`. Staff sign in at `/login`.

<p><img src="docs/ui/final/after/homepage.png" alt="Public pharmacy homepage with search and featured medicines" width="950"></p>
<p><img src="docs/ui/final/after/catalogue.png" alt="Medicine catalogue and filters" width="950"></p>
<p>
  <img src="docs/ui/final/after/dashboard-light.png" alt="Administrator dashboard in light mode" width="48%">
  <img src="docs/ui/final/after/dashboard-dark.png" alt="Administrator dashboard in dark mode" width="48%">
</p>
<p>
  <img src="docs/ui/final/after/homepage-mobile.png" alt="Mobile pharmacy website" width="21%">
  <img src="docs/ui/final/after/pharmacy.png" alt="Pharmacy details in step four of the installer" width="74%">
</p>

## Features

- **Daily review** — The dashboard highlights low stock, expired records and upcoming expiries. Set the low-stock threshold in System.
- **Pharmacy records** — Maintain the pharmacy profile, drug licences and pharmacist registrations. Choose which contact details appear publicly.
- **Inventory** — Create categories and medicines, receive batches, record stock adjustments with reasons and review the movement history. See [CSV import and export](DATABASE.md).
- **Public website** — Publish active, visible medicines, feature selected items on the homepage and control price and availability display. Batch costs and quantities stay private.
- **Content** — Edit pages, SEO settings and social links. Create a page with slug `services` to display your own service description. Generate QR posters for the pharmacy or catalogue.
- **Administration** — Review audit logs and create or restore encrypted pharmacy snapshots. Snapshots exclude administrator credentials and physical uploads. Keep independent database and file backups.
- **Setup** — A seven-step browser installer checks the host, connects to MySQL and creates the first administrator.

## Requirements

| Component | Requirements |
| --- | --- |
| Application | PHP 8.2+ on the supported 8.x line, Laravel 12 and Composer 2 for source installs |
| PHP modules | ctype, curl, DOM, fileinfo, filter, GD with PNG, hash, iconv, JSON, libxml, mbstring, OpenSSL, PCRE, PDO with pdo_mysql, session, tokenizer and XML |
| Database | A dedicated empty MySQL 8 database with InnoDB and utf8mb4. Grant its user schema migration and read/write privileges on that database only. |
| Web server | Apache with rewrite support or Nginx with PHP-FPM. Serve only `public/` at the domain root over HTTPS. Enable uploads and allow 5 MB per file and 10 MB per POST. |
| Files | PHP needs write access to `storage/` and `bootstrap/cache/` on local storage supporting exclusive locks and atomic rename. Keep private storage outside the web root. |

## Fresh installation

Restrict access to your IP or use hosting directory protection **before** deploying. Keep the installer private until you finish verification.

```sh
git clone https://github.com/mynkdev-21/PharmaComply.git
cd PharmaComply
composer install --no-dev --optimize-autoloader
composer check-platform-reqs --no-dev
```

Compiled assets are included. Leave the empty database for the wizard to migrate and seed. For a local trial, run `php artisan serve --host=127.0.0.1` and open the displayed URL. For a hosted installation, follow the [web server guide](INSTALLATION.md) or [cPanel instructions](SHARED-HOSTING.md) using the prepared source tree with dependencies.

1. **Welcome** — Open your site in your own browser. Copy the filename displayed there. In the hosting file manager, create an empty regular file with that exact name inside `storage/app/private/`. The wizard generates `approve-` followed by 32 random lowercase hexadecimal characters. Add no extension. A symlink or another entry starting with `approve-` blocks approval. Select **Start installation**.
2. **Server checks** — Resolve missing extensions, upload configuration or file permissions before proceeding.
3. **Database** — Enter the host, port, database name and dedicated user credentials. Test the connection.
4. **Pharmacy** — Enter the pharmacy, owner, address and licence details.
5. **Administrator** — Choose an email and a unique password. No default password is supplied.
6. **Website theme** — Confirm Classic Medical, the bundled theme.
7. **Installation** — Review and start installation. Keep the tab open until sign-in is available. Sign in, check the pharmacy homepage and confirm that `/install` returns 404 before opening access.

Approval belongs to the browser session and expires one hour after first opening Welcome. Keep the file in place throughout setup. Successful installation removes it. Never create a file requested by someone else. If approval expires or installation stops, follow [setup recovery](SHARED-HOSTING.md#recovery) before retrying.

## Configuration and recovery

- The optional `.env.example` shows supported overrides. To customize them, copy it to a private `.env`, set `APP_URL` to the site origin and keep `APP_DEBUG=false`. Use secure cookies on HTTPS. For loopback HTTP, leave `SESSION_SECURE_COOKIE` unset or false.
- The wizard stores encrypted database configuration in `storage/app/private/installed`. Without an external `APP_KEY`, the application generates a key in `storage/app/private/key`. Preserve the matching key and configuration together. Avoid key regeneration and configuration caching.
- Keep file sessions and caches private. Never link private storage into the public directory or grant world-write permissions. Test [backup and recovery](SECURITY.md) before entering real records.
- Review the public URL, timezone, rupee prices, six-digit PIN codes and contact visibility before printing QR posters. See [theme development](THEME-DEVELOPMENT.md) and [installation and upgrades](INSTALLATION.md).

## Known limitations

This source is a public development candidate without production certification. Hosting on cPanel or a VPS, HTTPS response policies, Firefox and Safari still require verification. Two earlier acceptance checks remain unresolved.

- **Legacy archive parity** — Older ZIPs predate the current homepage and installer changes. Use the source tree. A newly built archive needs separate staging and checksum verification.
- **Standalone HTTP hardening** — The local PHP server exposed its runtime header and lacked several security headers. Configure and retest the production server and TLS edge before launch.

## Author

**Mayank Singh**

Created and maintained by [Mayank Singh](https://mayankdeveloper.site).

- Portfolio: [https://mayankdeveloper.site](https://mayankdeveloper.site)
- GitHub: [https://github.com/mynkdev-21](https://github.com/mynkdev-21)

Made with ❤️ in India.

## Contributing and licensing

Read the [contribution guide](https://github.com/mynkdev-21/PharmaComply/blob/main/CONTRIBUTING.md), [change history](CHANGELOG.md) and [security policy](SECURITY.md). Report suspected vulnerabilities privately.

The [MIT license](LICENSE) permits use, modification and redistribution with the copyright and permission notice intact. Bundled components retain their own licences.
