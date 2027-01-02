#!/usr/bin/env bash
set -euo pipefail
umask 077

# Only use committed files, never a developer's installation or database.
repo=$(git rev-parse --show-toplevel)
cd "$repo"
work=$(mktemp -d "${RUNNER_TEMP:-${TMPDIR:-/tmp}}/xe-ci.XXXXXXXX")
db=
trap 'cd "$repo"; rm -rf "$work"; if [[ -n $db ]]; then docker rm -f "$db" >/dev/null; fi' EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

mkdir "$work/site"
if [[ ${XE_VALIDATE_RELEASE:-0} == 1 ]]; then
    bash .github/ci/package-release.sh "$work/release.zip"
    unzip -q "$work/release.zip" -d "$work/site"
    git archive HEAD tests core/tests phpunit.xml core/phpunit.xml | tar -xf - -C "$work/site"
else
    git archive HEAD | tar -xf - -C "$work/site"
fi
cd "$work/site"
export APP_ENV=production
php --version
cp composer.lock "$work/locked.json"
composer install --prefer-dist --no-interaction --no-progress 2>&1 | tee "$work/composer.log"
# The merge plugin can rewrite Composer metadata, but must not change packages.
jq -es '.[0].packages == .[1].packages and .[0]["packages-dev"] == .[1]["packages-dev"]' \
    "$work/locked.json" composer.lock >/dev/null || {
    echo 'Composer changed the locked packages.' >&2
    exit 1
}
if [[ ${XE_VALIDATE_RELEASE:-0} != 1 ]]; then
    bash .github/ci/use-local-comment.sh "$repo" 2>&1 | tee -a "$work/composer.log"
fi
composer check-platform-reqs 2>&1 | tee -a "$work/composer.log"
if grep -Eq '^(Deprecation Notice:|PHP Deprecated:|Deprecated:)' "$work/composer.log"; then
    echo '::warning::Composer reported deprecations outside PHPUnit. See the installation log.'
    if [[ -n ${GITHUB_STEP_SUMMARY:-} ]]; then
        echo 'Composer: deprecations reported during dependency setup.' >> "$GITHUB_STEP_SUMMARY"
    fi
fi

# Use a fresh loopback port and disposable credentials for each matrix job.
db_password=$(openssl rand -hex 24)
admin_password="Xe!9$(openssl rand -hex 24)"
if [[ ${GITHUB_ACTIONS:-} == true ]]; then
    printf '::add-mask::%s\n' "$db_password" "$admin_password"
fi
db=$(MARIADB_ROOT_PASSWORD=$(openssl rand -hex 32) MARIADB_PASSWORD=$db_password \
    docker run -d --rm --tmpfs /var/lib/mysql \
        -p 127.0.0.1::3306 -e MARIADB_ROOT_PASSWORD -e MARIADB_ROOT_HOST=localhost \
        -e MARIADB_USER=xe_ci -e MARIADB_PASSWORD -e MARIADB_DATABASE=xe_ci \
        mariadb:10.11.16)
endpoint=$(docker port "$db" 3306/tcp)
MYSQL_PWD=$db_password docker exec -e MYSQL_PWD "$db" \
    mariadb-admin --protocol=tcp -h127.0.0.1 -uxe_ci --wait=45 ping --silent

cat > "$work/install.yml" <<YAML
site:
  url: 'http://127.0.0.1'
  timezone: Asia/Seoul
  locale: ko
admin:
  email: admin@example.test
  login_id: admin
  display_name: Admin
  password: '$admin_password'
database:
  driver: mysql
  host: '127.0.0.1'
  port: '${endpoint##*:}'
  dbname: xe_ci
  charset: utf8mb4
  username: xe_ci
  password: '$db_password'
  prefix: xe
YAML
# Give the migration tests their own prefixed tables in this job's loopback database.
mkdir "$work/migrations"
touch "$work/migrations/.xe-local-validation"
cat > "$work/migrations/.env" <<EOF
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=${endpoint##*:}
DB_DATABASE=xe_ci
DB_USERNAME=xe_ci
DB_PASSWORD=$db_password
EOF
export XE_LOCAL_INTEGRATION_CONFIG="$work/integration.json"
jq -n --arg site "$work/migrations" '{site: $site}' > "$XE_LOCAL_INTEGRATION_CONFIG"
unset admin_password db_password
if ! php artisan xe:install -n --config="$work/install.yml" >"$work/install.log" 2>&1 || [[ ! -s storage/app/installed ]]; then
    echo 'XE installation failed; installer output withheld to protect credentials.' >&2
    exit 1
fi
rm -f "$work/install.yml" "$work/install.log"
if [[ ${GITHUB_ACTIONS:-} == true ]]; then
    php -r 'printf("::add-mask::%s\n", (require "config/production/app.php")["key"]);'
fi
mkdir -p config/testing
cp config/production/*.php config/testing/
export APP_ENV=testing

# Run both suites even when the first fails. Preserve PHPUnit's exit status.
status=0
if [[ ${XE_VALIDATE_RELEASE:-0} == 1 ]]; then
    ./vendor/bin/phpunit -c phpunit.xml --do-not-cache-result --fail-on-all-issues \
        tests/Local/OfficialPluginsTest.php tests/Local/BoardSearchPrivacyTest.php || status=1
fi
for suite in Core Application; do
    config=phpunit.xml
    if [[ $suite == Core ]]; then config=core/phpunit.xml; fi
    echo "::group::$suite"
    result=PASS
    if ! ./vendor/bin/phpunit -c "$config" --do-not-cache-result --colors=never \
        --fail-on-all-issues --display-all-issues | tee "$work/$suite.log"; then
        result=FAIL
        status=1
    fi
    echo '::endgroup::'
    echo "$suite: $result"
    if [[ -n ${GITHUB_STEP_SUMMARY:-} ]]; then
        {
            printf '### %s: %s\n\n' "$suite" "$result"
            awk '/^(OK \([0-9]|Tests: [0-9])/ { print $0 }' "$work/$suite.log"
        } >> "$GITHUB_STEP_SUMMARY"
    fi
done
exit "$status"
