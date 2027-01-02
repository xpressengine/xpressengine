#!/usr/bin/env bash
# Local-only browser installation and authentication against an owned disposable site.
set -euo pipefail
umask 077
repo=$(git rev-parse --show-toplevel)
phpbin=$(command -v "${PHP_BIN:-php}")
export PATH="$(dirname "$phpbin"):$PATH"
export APP_ENV=production
export NO_PROXY=127.0.0.1,localhost no_proxy=127.0.0.1,localhost
work=$(mktemp -d "${TMPDIR:-/tmp}/xe-browser.XXXXXXXX")
db=
server_pid=
cleanup() {
    status=$?
    trap - EXIT INT TERM
    cleanup_status=0
    if [[ -n $server_pid ]]; then kill "$server_pid" 2>/dev/null || true; wait "$server_pid" 2>/dev/null || true; fi
    if [[ -n $db ]]; then docker rm -f "$db" >"$work/cleanup.log" 2>&1 || cleanup_status=1; fi
    if ! "$phpbin" /dev/stdin "$work" <<'PHP'
<?php
set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
$work = $argv[1];
$site = $work.'/site';
$secrets = [];
if (is_file($work.'/browser.json')) {
    $settings = json_decode(file_get_contents($work.'/browser.json'), true, 512, JSON_THROW_ON_ERROR);
    $secrets[] = $settings['database_password'];
    $secrets[] = $settings['admin_password'];
}
if (is_file($site.'/.env') && preg_match('/^APP_KEY=(.+)$/m', file_get_contents($site.'/.env'), $key)) {
    $secrets[] = trim($key[1], "\"' \r");
}
foreach (glob($site.'/config/production/*.php') as $config) {
    preg_match_all('/[\'"](?:key|password|secret|token)[\'"]\s*=>\s*[\'"]([^\'"]*)[\'"]/', file_get_contents($config), $matches);
    array_push($secrets, ...$matches[1]);
}
$secrets = array_values(array_filter(array_unique($secrets), static fn ($value): bool => is_string($value) && $value !== ''));
foreach (['screenshots' => '*.png', 'console' => '*.log'] as $directory => $pattern) {
    $files = glob($site.'/tests/Browser/'.$directory.'/'.$pattern);
    if ($files !== []) {
        mkdir($work.'/'.$directory, 0700, true);
    }
    foreach ($files as $file) {
        if (is_file($file) && ! is_link($file)) {
            copy($file, $work.'/'.$directory.'/'.basename($file));
        }
    }
}
foreach (glob($site.'/storage/logs/*.log') as $file) {
    if (is_file($file) && ! is_link($file)) {
        copy($file, $work.'/application-'.basename($file));
    }
}
foreach (array_merge(glob($work.'/*.log'), glob($work.'/console/*.log')) as $log) {
    file_put_contents($log, str_replace($secrets, '[REDACTED]', file_get_contents($log)));
}
PHP
    then
        cleanup_status=1
        rm -f "$work"/*.log
        rm -rf "$work/screenshots" "$work/console"
    fi
    rm -f "$work/browser.json" "$work/installer.html"
    rm -rf "$work/site" || cleanup_status=1
    printf 'exit=%s cleanup=%s\n' "$status" "$cleanup_status" >"$work/result.txt"
    printf 'Browser evidence: %s\nBrowser exit=%s cleanup=%s\n' "$work" "$status" "$cleanup_status"
    if [[ $status -eq 0 ]]; then status=$cleanup_status; fi
    exit "$status"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
mkdir "$work/site"
cd "$repo"
git ls-files --cached --others --exclude-standard -z | perl -0ne 'chomp; print "$_\0" if -f $_ or -l $_' >"$work/source-paths"
"$phpbin" -r '
    [$script,$repo,$work]=$argv;
    $hashes=[];
    foreach (explode("\0",file_get_contents($work."/source-paths")) as $path) {
        if ($path!=="") {$hashes[$path]=hash_file("sha256",$repo."/".$path);}
    }
    file_put_contents($work."/source-final.json",json_encode($hashes,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT));
' "$repo" "$work"
rsync -a --from0 --files-from="$work/source-paths" ./ "$work/site/"
cd "$work/site"
# Bootstrap the locked vendor metadata before enabling normal plugin/script events.
composer install --no-plugins --no-scripts --prefer-dist --no-interaction --no-progress >"$work/composer-bootstrap.log" 2>&1
composer install --prefer-dist --no-interaction --no-progress >"$work/composer.log" 2>&1
cmp "$repo/composer.lock" composer.lock
bash .github/ci/use-local-comment.sh "$repo" >>"$work/composer.log" 2>&1
# The validated Comment overlay may rewrite only the disposable copy's lock.
copy_lock_hash=$("$phpbin" -r 'echo hash_file("sha256", "composer.lock");')
"$phpbin" vendor/bin/composer --no-plugins --no-scripts check-platform-reqs --format=json >"$work/platform.json" 2>"$work/platform.log"
jq -e 'map(select(.status!="success"))|length==0' "$work/platform.json" >"$work/platform-check.log"
password=$("$phpbin" -r 'echo bin2hex(random_bytes(24));')
db=$(MARIADB_ROOT_PASSWORD=$("$phpbin" -r 'echo bin2hex(random_bytes(32));') MARIADB_PASSWORD=$password \
    docker run -d --rm --cpus=1 --memory=768m --tmpfs /var/lib/mysql:rw,size=512m \
    -p 127.0.0.1::3306 -e MARIADB_ROOT_PASSWORD -e MARIADB_ROOT_HOST=localhost \
    -e MARIADB_DATABASE=xe_browser -e MARIADB_USER=xe_browser -e MARIADB_PASSWORD mariadb:10.11.16)
endpoint=$(docker port "$db" 3306/tcp)
docker exec -e MYSQL_PWD="$password" "$db" mariadb-admin --protocol=tcp -h127.0.0.1 -uxe_browser --wait=45 ping --silent >"$work/database.log" 2>&1
read -r http_port driver_port < <("$phpbin" -r '
    $a=stream_socket_server("tcp://127.0.0.1:0");$b=stream_socket_server("tcp://127.0.0.1:0");
    foreach ([$a,$b] as $s) {echo parse_url("tcp://".stream_socket_get_name($s,false),PHP_URL_PORT)." ";}
    echo "\n";
')
export APP_URL="http://127.0.0.1:$http_port"
export DUSK_HUB="http://127.0.0.1:$driver_port"
export XE_BROWSER_TEST_CONFIG="$work/browser.json"
XE_INSTALL_TOKEN=$("$phpbin" -r 'echo bin2hex(random_bytes(32));')
export XE_INSTALL_TOKEN
BROWSER_DB_PASSWORD=$password "$phpbin" -r '
    [$script,$work,$url,$port]=$argv;
    $settings=["site"=>$work."/site","url"=>$url,"database_host"=>"127.0.0.1","database_port"=>(int)$port,
        "database_name"=>"xe_browser","database_user_name"=>"xe_browser","database_password"=>getenv("BROWSER_DB_PASSWORD"),
        "admin_email"=>"browser-admin@example.test","admin_login_id"=>"browseradmin","admin_display_name"=>"Browser Administrator",
        "admin_password"=>"Xe!Browser-".bin2hex(random_bytes(16))];
    file_put_contents($work."/browser.json",json_encode($settings,JSON_THROW_ON_ERROR));
    file_put_contents($work."/site/.env","APP_ENV=production\nAPP_URL=".$url."\nAPP_KEY=base64:".base64_encode(random_bytes(32))."\nSESSION_DRIVER=file\n");
' "$work" "$APP_URL" "${endpoint##*:}"
unset password
mkdir -p config/production storage/logs storage/framework/cache storage/framework/views storage/framework/sessions bootstrap/cache
printf 'owned-local-protocol-fixture\n' >.xe-local-validation
if [[ -z ${DUSK_CHROMEDRIVER:-} ]]; then
    "$phpbin" artisan dusk:chrome-driver --detect >"$work/chromedriver-install.log" 2>&1
fi
"$phpbin" -S "127.0.0.1:$http_port" -t . server.php >"$work/http.log" 2>&1 &
server_pid=$!
curl --silent --fail --retry 10 --retry-connrefused --retry-delay 1 --max-time 3 "$APP_URL/install" >"$work/installer.html"
"$phpbin" vendor/bin/phpunit -c phpunit.dusk.xml --do-not-cache-result --colors=never --fail-on-all-issues --display-all-issues tests/Browser/InstallTest.php >"$work/install-browser.log" 2>&1
"$phpbin" vendor/bin/phpunit -c phpunit.xml --do-not-cache-result --colors=never --fail-on-all-issues --display-all-issues tests/Feature/WebInstallerResponseTest.php >"$work/installer-response.log" 2>&1
"$phpbin" vendor/bin/phpunit -c phpunit.dusk.xml --do-not-cache-result --colors=never --fail-on-all-issues --display-all-issues tests/Browser/LoginTest.php >"$work/login-browser.log" 2>&1
"$phpbin" -r '
    [$script,$repo,$work,$copyLockHash]=$argv;
    $hashes=json_decode(file_get_contents($work."/source-final.json"),true,512,JSON_THROW_ON_ERROR);
    $drift=[];
    foreach ($hashes as $path=>$hash) {
        foreach (["root"=>$repo,"copy"=>$work."/site"] as $label=>$base) {
            $expected=$label==="copy" && $path==="composer.lock" ? $copyLockHash : $hash;
            if (!is_file($base."/".$path)||hash_file("sha256",$base."/".$path)!==$expected) {$drift[$label][]=$path;}
        }
    }
    file_put_contents($work."/source-check.json",json_encode(["files"=>count($hashes),"drift"=>$drift],JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT));
    if ($drift!==[]) {fwrite(STDERR,"Browser input source changed; see source-check.json.\n");exit(1);}
    echo "Browser source fingerprints unchanged: ".count($hashes)." files.\n";
' "$repo" "$work" "$copy_lock_hash"
tail -3 "$work/install-browser.log"
tail -3 "$work/installer-response.log"
tail -3 "$work/login-browser.log"
