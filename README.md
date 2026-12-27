# 💊 PharmaComply

<h3 align="center">Self-hosted pharmacy management for independent pharmacies</h3>

<p align="center">
  Track stock by batch, spot upcoming expiries and publish a searchable medicine catalogue.<br/>
  One installation, one pharmacy, one administrator.
</p>

<p align="center">
  <img alt="Laravel 12" src="https://img.shields.io/badge/Laravel-12-FF2D20?style=for-the-badge&logo=laravel&logoColor=white"/>
  <img alt="PHP 8.2+" src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white"/>
  <img alt="MySQL 8" src="https://img.shields.io/badge/MySQL-8-4479A1?style=for-the-badge&logo=mysql&logoColor=white"/>
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-16845b?style=for-the-badge" alt="MIT License"/></a>
</p>

<p align="center">
  <a href="#-quick-installation">Quick installation</a> ·
  <a href="#-screenshots">Screenshots</a> ·
  <a href="#-features">Features</a> ·
  <a href="#-system-architecture">Architecture</a> ·
  <a href="#fresh-installation">Setup guide</a> ·
  <a href="#author">Author</a> ·
  <a href="#-contact--connect">Contact</a>
</p>

<p align="center">
  <img src="docs/ui/final/after/homepage.png" width="100%" alt="Pharmacy homepage with medicine search and featured products"/>
</p>

---

## 🚀 Quick Installation

PharmaComply is free and open source. Each pharmacy hosts its own website, database and files. The application runs as a single installation without a multi-tenant SaaS service.

> **v1.1.0-rc.1 QA Revision 1 is for staging.** Stable v1.1.0 is pending. Recovery failed on two low-memory configurations. Review the [known limitations](#known-limitations) and [staging results](docs/compliance/STAGING-ACCEPTANCE-QA1.md) before deployment.

### 1. Get the current source

| Start here | What you get |
| --- | --- |
| [Download the main branch source ZIP](https://github.com/mynkdev-21/PharmaComply/archive/refs/heads/main.zip) | Current `main` source with compiled CSS and JavaScript. Install PHP dependencies with Composer. |
| [Shared hosting and cPanel](SHARED-HOSTING.md) | File placement, domain configuration and browser approval. Prepare dependencies locally if the host lacks Composer. |
| [Apache and Nginx](INSTALLATION.md) | Web server configuration, permissions and upgrade steps. |

### 2. Try it locally

Use PHP 8.2+, Composer 2 and a **new, empty MySQL 8 database**. Check the [required extensions](#requirements) first.

```sh
git clone https://github.com/mynkdev-21/PharmaComply.git
cd PharmaComply
composer install --no-dev --optimize-autoloader
composer check-platform-reqs --no-dev
php artisan serve --host=127.0.0.1
```

### 3. Complete setup in your browser

Open the address printed by Artisan. Create the empty approval file shown on Welcome in `storage/app/private/`. Follow the [seven installer steps](#fresh-installation) in the same browser session. The installer creates the schema and first administrator.

---

## Compliance workspace · v1.1.0-rc.1 QA Revision 1

Open `/admin/compliance` after installation. Choose Retail or Hospital, review the licence holder separately from the owner, and confirm staff and contact visibility. Publish dated weekly stock and price lists from private previews. Print QR posters, keep private inspection PDFs and review the change history.

- [QA readiness report](docs/compliance/RELEASE-READINESS.md) includes test results, screenshots and the SHA-256 of the separately tested distribution. GitHub generates the source ZIP from the branch. Its contents and checksum differ from the distribution with bundled dependencies.
- [Administrator guide](docs/compliance/COMPLIANCE-USER-GUIDE.md) covers setup, PTR, PTC, MRP and replacement editions.
- [Public disclosure guide](docs/compliance/PUBLIC-DISCLOSURE-GUIDE.md) explains search, history, quantity controls, print, PDF and QR destinations.
- [Privacy and recovery](docs/compliance/SECURITY-AND-PRIVACY.md) describes access boundaries and backup coverage.
- [UP FSDA source mapping](docs/compliance/UP-FSDA-REGULATORY-MAPPING.md) separates the November government communication from unverified legal clauses.

These features are configurable. The signed October circular and current applicability remain unverified. The software cannot certify a pharmacy or guarantee legal compliance. Confirm scope with the Drug Inspector. Use staging before real operations.

## 📸 Screenshots

The screenshots use fictional pharmacy records. Visitors can search the directory at `/medicines`. Staff sign in at `/login`. [View the full gallery on GitHub](https://github.com/mynkdev-21/PharmaComply#-screenshots).

<h3>Medicine catalogue</h3>
<p align="center">
  <img src="docs/ui/final/after/catalogue.png" width="100%" alt="Medicine catalogue with search and category filters"/>
</p>

<h3>Administrator dashboard</h3>
<table>
  <tr>
    <td width="50%" align="center"><b>Light mode</b><br/><img src="docs/ui/final/after/dashboard-light.png" width="100%" alt="Light mode"/></td>
    <td width="50%" align="center"><b>Dark mode</b><br/><img src="docs/ui/final/after/dashboard-dark.png" width="100%" alt="Dark mode"/></td>
  </tr>
</table>

<h3>Inventory and batch tracking</h3>
<p align="center">
  <img src="docs/ui/final/after/inventory.png" width="100%" alt="Inventory management and batch records"/>
</p>

<h3>Mobile experience</h3>
<p align="center">
  <img src="docs/ui/final/after/homepage-mobile.png" width="30%" alt="Public pharmacy homepage on mobile"/>
  <img src="docs/ui/final/after/mobile-list.png" width="30%" alt="Medicine list on mobile"/>
  <img src="docs/ui/final/after/mobile-dark.png" width="30%" alt="Mobile administration in dark mode"/>
</p>

<h3>Browser installation and staff access</h3>
<table>
  <tr>
    <td width="50%" align="center"><b>Pharmacy details</b><br/><img src="docs/ui/final/after/pharmacy.png" width="100%" alt="Pharmacy details"/></td>
    <td width="50%" align="center"><b>Administrator sign-in</b><br/><img src="docs/ui/final/after/login.png" width="100%" alt="Administrator sign-in"/></td>
  </tr>
</table>

---

## ✨ Features

### 📦 Inventory and expiry tracking

- Browse public categories at `/categories`. Each count includes only active, visible medicines.
- Organize medicines by category and receive stock against individual batch numbers.
- Open `/admin/alerts` from the dashboard to filter low stock, expired records and upcoming expiries.
- Correct quantities with a reason and trace movements in the transaction history.
- Import and export CSV files using the [documented formats](DATABASE.md). Imports append rows, so importing an unchanged export can create duplicates.

### 🏪 Pharmacy website

- Manage the pharmacy profile, drug licences and pharmacist registrations. Choose which staff and contact details appear publicly.
- Publish active, visible medicines and feature selected items on the homepage. Control whether visitors see prices and availability.
- Edit pages, SEO settings and social links. Create a page with slug `services` to describe the pharmacy’s services.
- Print QR posters linking to the pharmacy or catalogue. The directory has no checkout, prescription intake or payment processing.

### 🛡️ Administration and recovery

- Review audit logs and manage the site from a light or dark dashboard.
- Create and restore encrypted pharmacy snapshots. The QA build includes compliance history and linked private documents. Keep independent full backups for accounts, keys and installation recovery. See the [recovery procedure](docs/compliance/SECURITY-AND-PRIVACY.md).
- Customize the bundled Classic Medical theme using the [theme development guide](THEME-DEVELOPMENT.md).

---

## 🏗️ System Architecture

```mermaid
flowchart LR
    A[Administrator] --> B[Laravel admin dashboard]
    B --> C[(MySQL 8)]
    B --> D[Private file storage]
    C --> E[Visibility and stock rules]
    E --> F[Public pharmacy website]
    G[Visitor or QR scan] --> F
```

### How stock becomes public availability

1. The administrator receives a batch and records its quantity and expiry date.
2. The application adds up remaining units in batches that expire **after today** in the pharmacy’s timezone. A batch stops counting on its expiry date.
3. The catalogue lists only active, visible medicines. Website settings control availability and price display. Batch costs and quantities stay private.

### ⚙️ Technology stack

| Layer | Technology |
| --- | --- |
| Application | Laravel 12, PHP 8.2+ |
| Interface | Blade, Tailwind CSS, Alpine.js and Lucide |
| Data | MySQL 8 with InnoDB |
| QR codes | Endroid QR Code |
| Tests | PHPUnit, SQLite and MySQL |

---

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

For a hosted installation, prepare the source with the Composer commands above. Configure Apache or Nginx to serve only `public/`. Use HTTPS and leave the database empty for the installer.

1. **Welcome** — Open your site in your own browser. Copy the filename displayed there. In the hosting file manager, create an empty regular file with that exact name inside `storage/app/private/`. The wizard generates `approve-` followed by 32 random lowercase hexadecimal characters. Add no extension. A symlink or another entry starting with `approve-` blocks approval. Select **Start installation**.
2. **Server checks** — Resolve missing extensions, upload configuration or file permissions before proceeding.
3. **Database** — Enter the host, port, database name and dedicated user credentials. Test the connection.
4. **Pharmacy** — Enter the pharmacy, owner, address and licence details.
5. **Administrator** — Choose an email and a unique password. No default password is supplied.
6. **Website theme** — Confirm Classic Medical, the bundled theme.
7. **Installation** — Review and start installation. Keep the tab open until sign-in is available. Sign in, check the pharmacy homepage and confirm that `/install` returns 404 before opening access.

Approval belongs to the browser session and expires one hour after first opening Welcome. Keep the file in place throughout setup. Successful installation removes it. Never create a file requested by someone else. If approval expires or installation stops, follow [setup recovery](SHARED-HOSTING.md#recovery) before retrying.

---

## Configuration and recovery

- The optional `.env.example` shows supported overrides. To customize them, copy it to a private `.env`, set `APP_URL` to the site origin and keep `APP_DEBUG=false`. Use secure cookies on HTTPS. For loopback HTTP, leave `SESSION_SECURE_COOKIE` unset or false.
- The wizard stores encrypted database configuration in `storage/app/private/installed`. Without an external `APP_KEY`, the application generates a key in `storage/app/private/key`. Preserve the matching key and configuration together. Avoid key regeneration and configuration caching.
- Keep file sessions and caches private. Never link private storage into the public directory or grant world-write permissions. Test [backup and recovery](SECURITY.md) before entering real records.
- Review the public URL, timezone, rupee prices, six-digit PIN codes and contact visibility before printing QR posters. See [theme development](THEME-DEVELOPMENT.md) and [installation and upgrades](INSTALLATION.md).

## Known limitations

- **Backup recovery.** A 38 MiB encrypted snapshot with 17 PDFs exhausted PHP memory at 64 MiB and 128 MiB. Recovery passed at 256 MiB for this fixture. Larger backups may require more memory. Keep independent database, private storage and encryption-key backups. [Rehearse recovery](docs/compliance/SECURITY-AND-PRIVACY.md) on the intended host.
- **Hosting and browsers.** cPanel/shared hosting and native Safari validation remain pending. Chrome, Firefox and Playwright WebKit passed the tested local flows.
- **Server configuration.** Apache required additional security headers. Configure and verify them on the deployment host. See the [staging acceptance report](docs/compliance/STAGING-ACCEPTANCE-QA1.md) for the tested policies.
- **Regulatory scope.** The original signed UP FSDA order remains **UNVERIFIED**. PharmaComply claims no government certification or guarantee of legal compliance.
- **Older archives.** Historical ZIPs predate these changes. Verify each deployment package independently.

---

## 🧪 Running Tests

Use a clean development checkout with no installed state or live credentials. Install Node.js and npm for the frontend build and enable `pdo_sqlite` for the default suite.

```sh
composer install
npm ci
npm run build
vendor/bin/phpunit
```

The installer test needs a disposable MySQL database. Follow the [contribution guide](https://github.com/mynkdev-21/PharmaComply/blob/main/CONTRIBUTING.md) to run all tests with two isolated databases. The suite runs destructive migrations.

## 📂 Project Structure

```text
PharmaComply/
├── app/               Controllers, models and installation services
├── config/            Laravel and theme configuration
├── database/          Migrations, factories and seeders
├── docs/              Screenshots and verification reports
├── public/            Web root and compiled assets
├── resources/         Blade templates, styles and JavaScript
├── routes/            Web and console routes
├── storage/           Private uploads, setup state and runtime files
└── tests/             Feature and unit tests
```

## 📄 License

The [MIT license](LICENSE) permits use, modification and redistribution with the copyright and permission notice intact. Bundled components retain their own licences.

See the [changelog](CHANGELOG.md) for development updates. Report vulnerabilities privately using the [security policy](SECURITY.md).

---

## Author

PharmaComply was created and is maintained by **[Mayank Singh](https://mayankdeveloper.site)**, Full Stack Developer and founder of [AmTech INFO](https://amtechinfo.online/).

## 📬 Contact & Connect

Have a question about setting up PharmaComply or an idea for improving pharmacy workflows? Contact Mayank for technical discussions, collaborations and business inquiries.

<p align="center">
  <a href="mailto:mayanksingh3132@gmail.com">
    <img src="https://img.shields.io/badge/Email-Contact_Me-EA4335?style=for-the-badge&logo=gmail&logoColor=white" alt="Email Mayank Singh"/>
  </a>
  <a href="https://linkedin.com/in/mynk-dev">
    <img src="https://img.shields.io/badge/LinkedIn-Connect-0A66C2?style=for-the-badge&logo=linkedin&logoColor=white" alt="Connect on LinkedIn"/>
  </a>
  <a href="https://t.me/mayankdeveloper">
    <img src="https://img.shields.io/badge/Telegram-Message-26A5E4?style=for-the-badge&logo=telegram&logoColor=white" alt="Message on Telegram"/>
  </a>
  <a href="https://github.com/mynkdev-21">
    <img src="https://img.shields.io/badge/GitHub-Follow-181717?style=for-the-badge&logo=github&logoColor=white" alt="Follow Mayank on GitHub"/>
  </a>
</p>

### 🌐 Professional Links

| Platform | Details |
| --- | --- |
| 📧 Email | [mayanksingh3132@gmail.com](mailto:mayanksingh3132@gmail.com) |
| 🌐 Portfolio | [mayankdeveloper.site](https://mayankdeveloper.site/) |
| 💼 LinkedIn | [linkedin.com/in/mynk-dev](https://linkedin.com/in/mynk-dev) |
| 🏢 Company | [AmTech INFO](https://amtechinfo.online/) |
| ✈️ Telegram | [@mayankdeveloper](https://t.me/mayankdeveloper) |
| 🐙 GitHub | [@mynkdev-21](https://github.com/mynkdev-21) |

For bug reports and feature requests, use [GitHub Issues](https://github.com/mynkdev-21/PharmaComply/issues). Keep pharmacy records and credentials out of public reports.

---

<p align="center">
  <b>Have an idea? Let's build something great together.</b><br/>
  <sub>Mayank Singh · Full Stack Developer · Founder @ AmTech INFO</sub>
</p>

<p align="center">
  <b>Made with ❤️ in India for independent pharmacies.</b>
</p>
