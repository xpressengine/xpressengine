# XE 3.2.8 installation, upgrade and recovery

## Requirements and new installations

Use PHP 8.3–8.6 with Laravel 13, Composer 2 and Git. The reference database is MariaDB 10.11 with InnoDB. Check both CLI and web PHP for PDO, pdo_mysql, bcmath, curl, fileinfo, gd, iconv, intl, json, libxml, mbstring, openssl, simplexml, xmlwriter and zip. Grant the application access to `storage` and `bootstrap/cache`, and allow writing the environment-specific configuration directory during installation. Deny direct web access to private storage, configuration and backups. Disable script execution in upload directories.

For a new site, use an empty database and a clean release directory. Run `composer install --no-dev --prefer-dist`, then use either `/install` or `php artisan xe:install`. Register the canonical HTTPS host, port and base path. Run `php artisan xe:doctor` and `php artisan plugin:list`. Leave CAPTCHA disabled until you have verified the provider keys and domain.

For web installation, run `openssl rand -hex 32` on the server and set `XE_INSTALL_TOKEN` in `.env` to the result. Enter the same value in the installer and remove the setting after installation. Command-line installation does not require this token.

## Reading System Info on the dashboard

**Cache Driver** is the default store Laravel uses for temporary data. On a single server, the default `file` store uses `storage/framework/cache/data`. Both the web server and CLI account need read and write access. To share a cache across servers, consider `redis` or `memcached`. Set up the service and PHP client first, then check the connection under `stores` in `config/cache.php`.

Changing `CACHE_DRIVER` in the environment does not copy existing cache entries. If configuration is cached, rebuild it with `php artisan config:cache` and restart long-running processes. Check System Info and test cache reads and writes on each server. Do not flush a store shared with other sites.

**Maintenance** reports whether maintenance mode is active. Before a change that requires pausing normal requests, such as a database schema migration, run `php artisan down` on the server. The status becomes `On` and visitors see an HTTP 503 page. If translations have not loaded, the page may show `xe::msgMaintenanceMode` instead of the translated notice. Keep shell access available: the dashboard may also be unavailable. Static files and CDN-cached pages may still be served.

If servers keep local maintenance state, run the command on each server. Check that scheduled tasks and separate workers have stopped as needed. After the change, run `php artisan up`, visit the site while signed out and verify that System Info shows `Off`.

## Applying the security fixes

Pause writes and back up the database before running the user and dynamic field migrations. Resend registration emails for invalidated duplicate token IDs. Identical duplicate current field values are merged. If the same `group`, `field_id` and `target_id` have conflicting values, the migration stops. Reconcile those rows in the reported table before retrying.

Recovery mode requires HTTPS. Configure trusted proxies and forwarded HTTPS headers first if applicable. New uploads require local or S3 storage with exclusive file creation.

### Administrator confirmation password

New installations store only `auth.admin.password_hash`. To use a separate confirmation password, set `AUTH_ADMIN_PASSWORD_HASH` to a PHP `password_hash()` digest before installation. Otherwise the installer hashes the initial account password separately. Later account password changes do not change the confirmation password.

Existing sites are not converted automatically. Keep server access and a private backup of `config/<environment>/auth.php` outside the web root. Generate the digest on a trusted machine using hidden input, never command arguments or logs. Replace `admin.password` with `admin.password_hash` in that file, keeping the session and expiry settings. A configured hash disables plaintext fallback even if verification fails.

Rebuild cached configuration with `php artisan config:cache` if used, restart long-running processes and verify confirmation in a fresh session. If confirmation fails, restore the backup and previous `AUTH_ADMIN_PASSWORD_HASH` setting (unset it if previously absent), then repeat the cache and restart steps.
## Upgrading 3.1.2, 3.1.3, or 3.2.4 through 3.2.7

For sites using the 3.2.7 defaults, we recommend upgrading Board to 1.0.30, Comment to 1.0.15, Banner to 1.0.11 and Together to 1.0.9 together. A core-only upgrade does not include fixes for comment counts and retries, board administration searches, banner image saves and translations, or mobile menu accessibility. Check Banner translations after running the plugin update. Versions of the other six official plugins are unchanged.

Rehearse on an isolated copy. Pause writes, schedules and workers. Back up the database, files, code, PHP environment, production configuration, application key, site lock, `composer.user.json`, `privates` and `storage/app` together. Verify that you can restore them.

Extract 3.2.8 into a **new directory**. Carry over site configuration and keys, uploaded files, `storage/app/installed`, `storage/app/composer.plugins.json` and custom package settings. Do not copy stale proxies, caches or the old `vendor` tree. Never run `xe:install` against an existing database.

Review both previews before applying. On 3.2.4 through 3.2.7, only official pins matching the installed release's defaults are eligible for an increase. On 3.1.2 and 3.1.3, the tool considers older exact pins. Stop for `Manual review` or custom repositories and constraints. An intentional pin identical to the default cannot be distinguished automatically. Move the `.before-3.2.7` backup created alongside the changed manifest outside the web root.

Run one step at a time. Composer may succeed while reinstalling older plugins. If `cmp` reports a change, stop before upgrading core and reconcile the manifest and installed versions. Never overwrite a site-specific lock with the distribution lock.

```sh
php tools/align-release-plugins.php
php tools/align-release-plugins.php --apply
lock_copy=$(mktemp)
cp composer.lock "$lock_copy"
composer install --no-dev --prefer-dist
cmp "$lock_copy" composer.lock
rm "$lock_copy"
composer check-platform-reqs --no-dev
php artisan xe:update --skip-download --skip-composer -n
php tools/update-release-plugins.php
php tools/update-release-plugins.php --apply
php artisan xe:doctor
php artisan plugin:list
```

Updating core alone does not apply Board and other plugin schema changes. The second tool updates active official plugins with a newer installed package. Check disabled and custom plugins separately before activation. Verify sign-in, mail links, menus, themes, dynamic fields, post and comment edits, and attachments for every site.

## Existing board attachments

Run `php artisan board:protect-attachments` to preview the current site's files. Back up the database, originals and thumbnails together before `php artisan board:protect-attachments --apply`. Inspect static links without attachment records, shared files and destination collisions manually. Recheck after resolving them. Verify bytes, previews, authorization, old public links and CDN caches. Keep the private disk outside the public web tree.

## Recovery

Inspect `php artisan xe:operation:status` and `php artisan xe:operation:log`. Never clear an active worker's lock. After correcting the cause, use `php artisan xe:update --migrations-only` only with compatible code and database state. It neither changes the recorded version nor updates plugins. For a failed cutover, restore the database, storage, code, configuration, keys and PHP environment from the same backup. Rebuild caches, restart workers and verify the old site before retrying in a clean directory.
