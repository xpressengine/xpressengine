#!/usr/bin/env bash
# Local-only, disposable protocol checks. Never starts a remote CI run.
set -euo pipefail
umask 077
repo=$(git rev-parse --show-toplevel)
phpbin=$(command -v "${PHP_BIN:-php}")
export PATH="$(dirname "$phpbin"):$PATH"
export APP_ENV=production
# Never route the loopback fixtures through an inherited outbound proxy.
export NO_PROXY=127.0.0.1,localhost no_proxy=127.0.0.1,localhost
work=$(mktemp -d "${TMPDIR:-/tmp}/xe-local-services.XXXXXXXX")
evidence=$(mktemp -d "${TMPDIR:-/tmp}/xe-local-evidence.XXXXXXXX")
printf 'Local integration evidence: %s\n' "$evidence"
db=
mailpit=
s3_pid=
captcha_pid=
cleanup() {
    status=$?
    trap - EXIT INT TERM
    cleanup_status=0
    for pid in "$s3_pid" "$captcha_pid"; do
        if [[ -n $pid ]]; then kill "$pid" 2>/dev/null || true; wait "$pid" 2>/dev/null || true; fi
    done
    for container in "$db" "$mailpit"; do
        if [[ -n $container ]]; then
            docker rm -f "$container" >> "$work/cleanup.log" 2>&1 || cleanup_status=1
        fi
    done
    "$phpbin" -r '
        [$script, $work, $evidence] = $argv;
        $secrets = is_file($work."/secrets.json")
            ? json_decode(file_get_contents($work."/secrets.json"), true, 512, JSON_THROW_ON_ERROR) : [];
        if (is_file($work."/smtp-password")) {
            $secrets[] = file_get_contents($work."/smtp-password");
        }
        foreach (glob($work."/*.log") as $log) {
            file_put_contents($evidence."/".basename($log),
                str_replace($secrets, "[REDACTED]", file_get_contents($log)));
        }
    ' "$work" "$evidence" || cleanup_status=1
    rm -rf "$work" || cleanup_status=1
    printf 'exit=%s cleanup=%s\n' "$status" "$cleanup_status" > "$evidence/result.txt"
    printf 'Local integration exit=%s cleanup=%s; evidence: %s\n' "$status" "$cleanup_status" "$evidence"
    if [[ $status -eq 0 ]]; then status=$cleanup_status; fi
    exit "$status"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
mkdir "$work/site"
# Include dirty tracked files and nonignored additions, never HEAD or ignored secrets.
git -C "$repo" ls-files --cached --others --exclude-standard --deduplicate -z > "$work/source-candidates"
if git -C "$repo" check-ignore --no-index --stdin -z < "$work/source-candidates" > "$work/source-ignored"; then
    :
else
    status=$?
    if [[ $status -ne 1 ]]; then exit "$status"; fi
fi
"$phpbin" -r '
    [$script, $repo, $work] = $argv;
    $ignored = array_fill_keys(explode("\0", file_get_contents($work."/source-ignored")), true);
    $files = [];
    foreach (explode("\0", file_get_contents($work."/source-candidates")) as $path) {
        if ($path !== "" && !isset($ignored[$path])
            && (is_file($repo."/".$path) || is_link($repo."/".$path))) {
            $files[] = $path;
        }
    }
    sort($files, SORT_STRING);
    file_put_contents($work."/source-files", implode("\0", $files)."\0");
' "$repo" "$work"
COPYFILE_DISABLE=1 tar -C "$repo" --null --no-recursion -T "$work/source-files" -cf - | tar -xf - -C "$work/site"
"$phpbin" -r '
    [$script, $repo, $work, $evidence] = $argv;
    $manifest = [];
    foreach (explode("\0", file_get_contents($work."/source-files")) as $path) {
        if ($path === "") {
            continue;
        }
        $source = $repo."/".$path;
        $copy = $work."/site/".$path;
        $hash = is_link($source) ? "link:".hash("sha256", readlink($source)) : hash_file("sha256", $source);
        $copiedHash = is_link($copy) ? "link:".hash("sha256", readlink($copy)) : hash_file("sha256", $copy);
        if ($hash !== $copiedHash) {
            throw new RuntimeException("Source changed while snapshotting: ".$path);
        }
        $manifest[$path] = $hash;
    }
    file_put_contents($evidence."/source-manifest.json",
        json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
    file_put_contents($evidence."/runtime.json",
        json_encode(["php" => PHP_VERSION, "binary" => PHP_BINARY], JSON_THROW_ON_ERROR)."\n");
' "$repo" "$work" "$evidence"
shasum -a 256 "$evidence/source-manifest.json" > "$evidence/source-manifest.sha256"
cd "$work/site"
# Bootstrap Composer plugins without their first-install dependency update.
composer install --no-plugins --no-scripts --prefer-dist --no-interaction --no-progress > "$work/composer-bootstrap.log" 2>&1
composer install --prefer-dist --no-interaction --no-progress > "$work/composer.log" 2>&1
bash .github/ci/use-local-comment.sh "$repo" >>"$work/composer.log" 2>&1
password=$(openssl rand -hex 24)
root_password=$(openssl rand -hex 32)
LOCAL_DB_PASSWORD=$password LOCAL_ROOT_PASSWORD=$root_password "$phpbin" -r '
    file_put_contents($argv[1], json_encode([
        getenv("LOCAL_DB_PASSWORD"), getenv("LOCAL_ROOT_PASSWORD"), "Xe!Local-Only-Validation-2026"
    ], JSON_THROW_ON_ERROR));
' "$work/secrets.json"
db=$(MARIADB_ROOT_PASSWORD=$root_password MARIADB_PASSWORD=$password \
    docker run -d --rm --cpus=1 --memory=768m --tmpfs /var/lib/mysql:rw,size=512m \
    -p 127.0.0.1::3306 -e MARIADB_ROOT_PASSWORD -e MARIADB_ROOT_HOST=localhost \
    -e MARIADB_DATABASE=xe_local -e MARIADB_USER=xe_local -e MARIADB_PASSWORD mariadb:10.11.16)
endpoint=$(docker port "$db" 3306/tcp)
MYSQL_PWD=$password docker exec -e MYSQL_PWD "$db" \
    mariadb-admin --protocol=tcp -h127.0.0.1 -uxe_local --wait=45 ping --silent > "$work/database.log" 2>&1
cat > install.yml <<YAML
site:
  url: 'http://127.0.0.1'
  timezone: Asia/Seoul
  locale: ko
admin:
  email: local-admin@example.test
  login_id: localadmin
  display_name: Local Validation
  password: 'Xe!Local-Only-Validation-2026'
database:
  driver: mysql
  host: '127.0.0.1'
  port: '${endpoint##*:}'
  dbname: xe_local
  charset: utf8mb4
  username: xe_local
  password: '$password'
  prefix: xe
YAML
unset password root_password
if ! "$phpbin" artisan xe:install -n --config="$work/site/install.yml" > "$work/install.log" 2>&1 || [[ ! -s storage/app/installed ]]; then
    echo 'Disposable XE installation failed; credentials withheld.' >&2
    exit 1
fi
rm install.yml
printf 'owned-local-protocol-fixture\n' > .xe-local-validation
# A credential-checked SMTP server, not a production relay or accept-any-auth mode.
SMTP_PASSWORD=$(openssl rand -hex 24) "$phpbin" -r '
    $password=getenv("SMTP_PASSWORD");
    file_put_contents($argv[1], "local-mail-user:".password_hash($password,PASSWORD_BCRYPT)."\n");
    file_put_contents($argv[2], $password);
' "$work/smtp-auth" "$work/smtp-password"
mailpit=$(docker run -d --rm --cpus=1 --memory=192m --pids-limit=128 \
    -p 127.0.0.1::1025 -p 127.0.0.1::8025 -v "$work/smtp-auth:/smtp-auth:ro" \
    -e MP_SMTP_AUTH_FILE=/smtp-auth -e MP_SMTP_AUTH_ALLOW_INSECURE=true axllent/mailpit:v1.27.8)
smtp=$(docker port "$mailpit" 1025/tcp)
mailpit_http=$(docker port "$mailpit" 8025/tcp)
npm install --prefix "$work/tools" --no-save --no-package-lock --ignore-scripts s3rver@3.7.1 > "$work/s3-install.log" 2>&1
exec 3< <(exec node "$work/site/tests/Local/s3-server.cjs" "$work/tools/node_modules/s3rver" "$work/s3-data" 2>"$work/s3.log")
s3_pid=$!
IFS= read -r -t 30 s3_endpoint <&3
exec 3<&-
captcha_port=$("$phpbin" -r '$s=stream_socket_server("tcp://127.0.0.1:0");echo parse_url("tcp://".stream_socket_get_name($s,false),PHP_URL_PORT);')
"$phpbin" -S "127.0.0.1:$captcha_port" "$work/site/tests/Local/captcha-router.php" > "$work/captcha.log" 2>&1 &
captcha_pid=$!
curl --silent --fail --retry 10 --retry-connrefused --retry-delay 1 --max-time 2 "http://127.0.0.1:$captcha_port/health" > /dev/null
curl --silent --fail --retry 10 --retry-connrefused --retry-delay 1 --max-time 2 "http://$mailpit_http/api/v1/messages" > /dev/null
"$phpbin" -r '
    [$script,$work,$smtp,$mailpit,$s3,$captcha]=$argv;
    $port=(int)substr(strrchr($smtp,":"),1);
    $mail=["driver"=>"smtp","host"=>"127.0.0.1","port"=>$port,"encryption"=>null,
        "username"=>"local-mail-user","password"=>file_get_contents($work."/smtp-password"),
        "from"=>["address"=>"local-sender@example.test","name"=>"XE local validation"]];
    file_put_contents($work."/site/config/production/mail.php","<?php\nreturn ".var_export($mail,true).";\n");
    file_put_contents($work."/integration.json",json_encode(["site"=>$work."/site","smtp_port"=>$port,
        "mailpit_url"=>"http://".$mailpit,"s3_endpoint"=>$s3,"captcha_url"=>"http://127.0.0.1:".$captcha],JSON_THROW_ON_ERROR));
' "$work" "$smtp" "$mailpit_http" "$s3_endpoint" "$captcha_port"
printf '%s\n' 'vendor/bin/phpunit -c tests/Local/phpunit.xml --do-not-cache-result --colors=never --fail-on-all-issues --display-all-issues' > "$evidence/command.txt"
XE_LOCAL_INTEGRATION_CONFIG="$work/integration.json" "$phpbin" vendor/bin/phpunit \
    -c tests/Local/phpunit.xml --do-not-cache-result --colors=never --fail-on-all-issues --display-all-issues \
    2>&1 | tee "$work/phpunit.log"
