#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
root=$PWD
name=PharmaComply-v1.1.0-rc.1-qa.1.zip
for file in "dist/$name" "dist/$name.sha256"; do
  if [[ -e "$file" || -L "$file" ]]; then
    echo "Preserve or move the existing $file before building again." >&2
    exit 1
  fi
done
work=$(mktemp -d)
mkdir -p "$work/pharmacomply" dist
# Deliberately omit machine state, test fixtures and frontend build tooling.
git ls-files -co --exclude-standard -- app bootstrap config database/migrations database/seeders resources/views routes public storage docs |
  grep -E '^(app/.*\.php|bootstrap/(app\.php|providers\.php|cache/\.gitignore)|config/.*\.php|database/(migrations|seeders)/.*\.php|resources/views/.*\.blade\.php|routes/.*\.php|storage/(.*/)?\.gitignore|public/(\.htaccess|index\.php|alpine\.js|icons\.js|app\.css|favicon\.ico)|docs/compliance/(COMPLIANCE-USER-GUIDE|PUBLIC-DISCLOSURE-GUIDE|SECURITY-AND-PRIVACY|UP-FSDA-REGULATORY-MAPPING)\.md|docs/((admin|welcome|classic)|ui/(admin|classic|dark|mobile|welcome))\.png)$' |
  rsync -a --files-from=- ./ "$work/pharmacomply/"
cp artisan composer.json composer.lock .env.example LICENSE THIRD-PARTY.txt README.md SECURITY.md INSTALLATION.md SHARED-HOSTING.md THEME-DEVELOPMENT.md DATABASE.md CHANGELOG.md RELEASE-VERIFICATION.md UI-VERIFICATION.md "$work/pharmacomply/"
cd "$work/pharmacomply"
for path in docs/compliance/UP-FSDA-REGULATORY-MAPPING.md resources/views/compliance/index.blade.php app/Services/Compliance.php docs/ui/{admin,classic,dark,mobile,welcome}.png public/app.css public/.htaccess app/Http/Middleware/SessionSecurity.php app/Services/InstallationBlocked.php config/trustedproxy.php storage/app/private bootstrap/cache; do test -e "$path"; done
test ! -e .env
if find storage bootstrap/cache -type f ! -name .gitignore | grep .; then exit 1; fi
composer validate --strict
composer install --no-dev --no-scripts --prefer-dist --no-interaction --no-progress --optimize-autoloader
composer check-platform-reqs --no-dev
cd ..
zip -qr "$name" pharmacomply -x '*/.git/*' '*/.github/*' '*/.gitlab/*' '*/.env' '*/phpunit.xml*' '*/.DS_Store' '*/.idea/*' '*/.vscode/*' '*/.editorconfig' '*/.php-cs-fixer*'
unzip -tq "$name"
shasum -a 256 "$name" > "$name.sha256"
# Preserve existing files even if another build finished during staging.
set -C
cat "$name" > "$root/dist/$name"
cat "$name.sha256" > "$root/dist/$name.sha256"
echo "Archive created in dist. Staging directory: $work"
