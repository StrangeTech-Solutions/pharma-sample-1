# PharmaComply

![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20) ![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4) ![MySQL 8](https://img.shields.io/badge/MySQL-8-4479A1) [![MIT license](https://img.shields.io/badge/License-MIT-18745B)](LICENSE) [![PHP CI](https://github.com/mynkdev-21/PharmaComply/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/mynkdev-21/PharmaComply/actions/workflows/ci.yml)

PharmaComply is a self-hosted Laravel application for one pharmacy to manage medicine batches and publish a searchable catalogue, stock updates and price lists.

| Public homepage |
| --- |
| ![Willow Pharmacy homepage with medicine search, category filters and featured medicines](docs/ui/classic.png) |

## Release status

**[v1.0.2](https://github.com/mynkdev-21/PharmaComply/releases/tag/v1.0.2) is the current stable release.** For this version, use the [v1.0.2 README](https://github.com/mynkdev-21/PharmaComply/blob/v1.0.2/README.md) and [v1.0.2 installation guide](https://github.com/mynkdev-21/PharmaComply/blob/v1.0.2/INSTALLATION.md).

**This README covers 1.1.** The `main` branch currently carries [v1.1.0-rc.2](https://github.com/mynkdev-21/PharmaComply/releases/tag/v1.1.0-rc.2), a pre-release for staging only. The compliance workspace, price lists and inspection records are available only in 1.1.

Install dependencies from the lockfile when using the GitHub source archive. Review the [changelog](CHANGELOG.md) and [known limitations](#known-limitations) before deployment.

The QA and staging reports, checksum, browser results and recovery measurements below apply only to the v1.1.0-rc.1 QA Revision 1 package. They do not establish readiness for rc.2.

## Contents

- [Release status](#release-status) · [Features](#features) · [Screenshots](#screenshots)
- [Requirements](#requirements) · [Quick start](#quick-start) · [Fresh installation](#fresh-installation)
- [Configuration and recovery](#configuration-and-recovery) · [Architecture](#architecture)
- [Regulatory scope](#regulatory-scope) · [Known limitations](#known-limitations)
- [Documentation](#documentation) · [Development](#development) · [Support and security](#support-and-security)
- [License](#license) · [Maintainer](#maintainer)

## Features

- **Inventory.** Group medicines by category, receive batches, record adjustments with reasons and review stock movements. Filter low stock, expired batches and upcoming expiries at `/admin/alerts`. CSV imports append rows, so reimporting an export can create duplicates.
- **Public website.** Manage the pharmacy profile, drug licences, pharmacist registrations, contact visibility, pages and SEO. Visitors can search active, visible medicines at `/medicines` or browse `/categories`. The site does not take orders, prescriptions or payments.
- **Stock and prices.** Preview and publish dated editions from `/admin/compliance`. Correct a publication by issuing a replacement. The administrator can publish weekly quantities and older stock editions. Both options default to off. Review earlier editions before enabling them.
- **Pricing controls.** Record MRP, price to retailer (PTR), price to consumer (PTC) and actual batch cost separately. Hospital mode allows explicit publication of PTR and PTC. Purchase costs remain private. Visitors can filter, print or download a published price list as a PDF.
- **Records and access.** Review audit history, keep inspection documents private, track follow-up and generate QR posters for the homepage, catalogue, weekly stock or price list.

## Screenshots

These examples use fictional pharmacy records. Navigation and available controls may differ by version.

| Dashboard | Dark mode |
| --- | --- |
| ![Administrator dashboard showing stock levels, expiry alerts and recent movements](docs/ui/admin.png) | ![Dark dashboard with stock distribution, items needing attention and pharmacy profile](docs/ui/dark.png) |

| Mobile website |
| --- |
| ![Mobile homepage with a collapsed menu, medicine search and featured products](docs/ui/mobile.png) |

## Requirements

| Component | Requirements |
| --- | --- |
| Runtime | PHP 8.2 or later on the supported 8.x line, Laravel 12 and Composer 2 for source installations |
| PHP modules | ctype, curl, DOM, fileinfo, filter, GD with PNG, hash, iconv, JSON, libxml, mbstring, OpenSSL, PCRE, PDO with pdo_mysql, session, tokenizer and XML |
| Database | A new, empty MySQL 8 database with InnoDB and utf8mb4. Grant a dedicated user migration and read/write privileges on that database only. |
| Web server | Apache with rewriting or Nginx with PHP-FPM. Serve only `public/` at the domain root over HTTPS. Enable uploads and allow at least 5 MB per file and 10 MB per POST. |
| Storage | Writable `storage/` and `bootstrap/cache/` on local storage supporting exclusive locks and atomic rename. Keep private files outside the web root. |

## Quick start

**Stable (v1.0.2)**

```sh
git clone --branch v1.0.2 --single-branch https://github.com/mynkdev-21/PharmaComply.git
```

Continue with the [v1.0.2 installation guide](https://github.com/mynkdev-21/PharmaComply/blob/v1.0.2/INSTALLATION.md).

**Staging only (v1.1.0-rc.2)**

```sh
git clone --branch v1.1.0-rc.2 --single-branch https://github.com/mynkdev-21/PharmaComply.git
```

Clone `main` only for development. To test the 1.1 candidate locally, prepare an empty database and use fictional records. The repository includes compiled frontend assets.

```sh
cd PharmaComply
composer install --no-dev --optimize-autoloader
composer check-platform-reqs --no-dev
php artisan serve --host=127.0.0.1
```

Open the address printed by Artisan and follow [Fresh installation](#fresh-installation). For an existing installation, follow the [upgrade guide](INSTALLATION.md) and preserve the database, private files and key.

## Fresh installation

**Restrict access before deployment.** Limit setup to your IP or use hosting directory protection. Keep this restriction in place through verification. On a hosted server, install dependencies first, enable HTTPS and point the web root at `public/`.

1. **Welcome.** In your own browser, open `/install`. Use the hosting file manager to create one empty regular file in `storage/app/private/` with the exact name displayed. The name starts with `approve-` followed by 32 random lowercase hexadecimal characters. Add no extension. A symlink or a second approval file blocks setup. Select **Start installation**.
2. **Server checks.** Resolve any missing PHP extensions, upload configuration or write permissions.
3. **Database.** Enter the host, port, empty database name and dedicated credentials. Test the connection.
4. **Pharmacy.** Enter the pharmacy name, owner, address, contact and drug licence details.
5. **Administrator.** Enter a name, email and unique password. There is no default password.
6. **Website theme.** Confirm the bundled Classic Medical theme.
7. **Installation.** Review the entries and start installation. Keep the tab open until sign-in is available. Sign in at `/login`, review the homepage and confirm that `/install` returns 404 before opening public access.

Approval belongs to the original browser session and expires one hour after opening Welcome. Never create a file requested by someone else or share its name or your session cookies. Keep the file empty and in place until the installer removes it on success. If setup expires or stops, preserve the database and private storage. Follow [shared hosting recovery](SHARED-HOSTING.md#recovery) before removing stale approvals or retrying. Never delete installation markers to restart the wizard.

## Configuration and recovery

- The optional `.env.example` lists environment settings. Keep `.env` private. Set `APP_URL` to the site origin and `APP_DEBUG=false`. Enforce secure cookies on HTTPS. On local HTTP leave `SESSION_SECURE_COOKIE` unset or false. Trust only explicitly configured reverse proxies.
- The installer stores encrypted connection settings in `storage/app/private/installed`. An external `APP_KEY` takes precedence. Otherwise the application generates `storage/app/private/key`. Preserve the matching key securely and separately from backup downloads. **Losing or regenerating it can make the installation and encrypted backups unreadable.** Avoid configuration caching.
- Keep private storage, sessions and caches outside public access. Never publish a symlink to private files or grant world-write permissions. Check the public URL, timezone, six-digit PIN, rupee prices, licence holder, pharmacist details and contact visibility before printing QR posters.
- Encrypted snapshots include pharmacy data, compliance history and linked uploads. Accounts, keys, installation state and unlinked files require separate protection. Keep encrypted off-host copies of the full database, private storage, code and configuration.
- Pause writes and save a current copy before restoring. Rehearse recovery on an isolated host with the matching key and user IDs. Verify stock, attachments and signed-out visibility before reopening. See [snapshot recovery](docs/compliance/SECURITY-AND-PRIVACY.md) and [full recovery](SECURITY.md).

## Architecture

Each installation serves one pharmacy with one administrator. Laravel controllers render the public site and administration screens. MySQL stores records and publication history. The application serves protected documents from private storage after authorization.

| Layer | Components |
| --- | --- |
| Application | PHP, Laravel, Blade and the Classic Medical theme |
| Interface | Tailwind CSS, Alpine.js and Lucide |
| Storage | MySQL 8 with InnoDB and private local files |
| Documents | Dompdf for price lists and Endroid QR Code for QR images |
| Tests | PHPUnit with SQLite and MySQL |

Live availability sums remaining units in batches that expire after today in the pharmacy timezone. A batch stops counting on its expiry date. The catalogue's availability and price settings are independent of published snapshots. A weekly edition can show quantities only if they were captured and public quantity display is enabled.

## Regulatory scope

The original signed Uttar Pradesh Food Safety and Drug Administration (UP FSDA) order remains **UNVERIFIED**. The [regulatory mapping](docs/compliance/UP-FSDA-REGULATORY-MAPPING.md) distinguishes the government communication from requirements that still need confirmation. Confirm applicability, disclosure fields and physical display obligations with the Drug Inspector or legal counsel. PharmaComply does not verify registrations, confer government certification or guarantee legal compliance.

## Known limitations

- In rc.1 QA Revision 1, a 38 MiB encrypted backup containing 17 PDFs exhausted PHP memory at 64 MiB and 128 MiB. Recovery passed at 256 MiB for that fixture. Larger backups can require more memory. Test representative data on the intended host.
- Live Cloudflare and Nginx deployments, cPanel/shared hosting and native Safari validation remain pending. In rc.1 QA Revision 1, the tested local Chrome, Firefox and Playwright WebKit flows passed. Apache required additional server configuration for security headers. Verify HTTPS and response headers on the target domain.
- Upload only trusted inspection PDFs. Basic file checks do not scan for active content or malware. Scan files separately before opening.
- Historical ZIPs predate current changes. Verify each package independently. See the [QA staging report](https://github.com/mynkdev-21/PharmaComply/blob/main/docs/compliance/STAGING-ACCEPTANCE-QA1.md) for the tested configuration.

## Documentation

| Guide | Use |
| --- | --- |
| [Installation and upgrades](INSTALLATION.md) | Server configuration, proxy trust and migrations |
| [Shared hosting](SHARED-HOSTING.md) | File placement, browser approval and interrupted setup |
| [Administrator guide](docs/compliance/COMPLIANCE-USER-GUIDE.md) | Pharmacy settings, inspections and publication review |
| [Public disclosures](docs/compliance/PUBLIC-DISCLOSURE-GUIDE.md) | Visibility, history, prices and QR destinations |
| [Data and CSV formats](DATABASE.md) | Inventory fields and imports |
| [Theme development](THEME-DEVELOPMENT.md) | Customizing the public interface |
| [Security and recovery](SECURITY.md) | Private reporting, backups and host migration |
| [QA readiness](https://github.com/mynkdev-21/PharmaComply/blob/main/docs/compliance/RELEASE-READINESS.md) | rc.1 QA Revision 1 checksum and verification evidence |

## Development

Use a clean checkout without installed state or live credentials. Install Node.js 22.12+, npm and `pdo_sqlite` for development.

```sh
composer install
npm ci
npm run build
vendor/bin/phpunit
vendor/bin/pint --test --dirty
composer audit
```

The SQLite run skips the MySQL installer test. Follow [CONTRIBUTING.md](https://github.com/mynkdev-21/PharmaComply/blob/main/CONTRIBUTING.md) to run the full suite with two disposable MySQL databases. **Tests run destructive migrations. Never point them at a live database.**

## Support and security

Use [GitHub Issues](https://github.com/mynkdev-21/PharmaComply/issues) for reproducible bugs and feature requests. Report vulnerabilities privately using the [security policy](SECURITY.md). Keep credentials, session cookies, approval filenames, private logs and pharmacy records out of public reports.

## License

PharmaComply is distributed under the [MIT License](LICENSE). Retain the copyright and permission notice when redistributing the software. Bundled components retain their own licenses.

## Maintainer

Created and maintained by [Mayank Singh](https://mayankdeveloper.site), full-stack developer and founder of [AmTech INFO](https://amtechinfo.online/).

[Email](mailto:mayanksingh3132@gmail.com) · [LinkedIn](https://linkedin.com/in/mynk-dev) · [Telegram](https://t.me/mayankdeveloper) · [GitHub](https://github.com/mynkdev-21)
