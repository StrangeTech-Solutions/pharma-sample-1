# Contributing to PharmaComply

Keep each installation scoped to one pharmacy. Submit contributions under the MIT license. For vulnerabilities, follow [private reporting](SECURITY.md).

## Development setup

Fork the repository and branch from current main. Use a descriptive branch such as `fix/expiry-filter`, `feat/catalogue-search` or `docs/setup`. Install the [PHP and database requirements](README.md#requirements), Node.js 22.12+ and npm.

```sh
composer install
npm ci
npm run build
php artisan serve --host=127.0.0.1
```

Use the [browser installer](README.md#fresh-installation) with fictional records for interactive testing. Run automated tests in a separate clean checkout with no installed state or live credentials.

## Checks

```sh
composer validate --strict
vendor/bin/pint --test --dirty
npm run build
vendor/bin/phpunit
```

The default SQLite suite requires pdo_sqlite and skips the MySQL installer test. For installer or database changes, run the full suite on an isolated MySQL 8 server.

1. Create two disposable empty databases and a test user restricted to those databases. The suite runs destructive migrations.
2. Set `TEST_MYSQL_SOCKET`, `TEST_MYSQL_USER`, `TEST_MYSQL_PASSWORD` and `TEST_MYSQL_DATABASE` for the first database. The installer populates it. Use a fresh database for every run.
3. Set `DB_CONNECTION=mysql`, `DB_SOCKET`, `DB_USERNAME` and `DB_PASSWORD` for the same test server and account. Set `DB_DATABASE` to the second database with a name beginning with `pharmacy_test_`. Run `vendor/bin/phpunit` again.

## Pull requests

- Follow existing Laravel conventions and Pint formatting. Validate input, enforce authorization on the server and escape user content in Blade.
- Add regression coverage for changed behavior, including private data visibility and access rules. Check desktop and mobile layouts in both admin themes when relevant.
- Rebuild tracked assets for CSS, script or template changes. Exclude local configuration, credentials, uploads, archives and runtime state.
- Use focused, imperative commits such as `fix: hide inactive medicines from search`. Open a pull request against main with the reason, behavior change, test results, skipped checks and any migration or recovery notes. Include screenshots with fictional records for UI changes.
- For packaging checks, run `bash scripts/package.sh` only in a clean build workspace. Test the resulting candidate separately before distribution.
