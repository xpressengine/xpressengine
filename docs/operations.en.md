# XE 3.2.7 installation, upgrade and recovery

## Requirements and new installations

Use PHP 8.3–8.6 with Laravel 13, Composer 2 and Git. The reference database is MariaDB 10.11 with InnoDB. Check both CLI and web PHP for PDO, pdo_mysql, bcmath, curl, fileinfo, gd, iconv, intl, json, libxml, mbstring, openssl, simplexml, xmlwriter and zip. Grant the application access to `storage` and `bootstrap/cache`, and allow writing the environment-specific configuration directory during installation. Deny direct web access to private storage, configuration and backups. Disable script execution in upload directories.

For a new site, use an empty database and a clean release directory. Run `composer install --no-dev --prefer-dist`, then use either `/install` or `php artisan xe:install`. Register the canonical HTTPS host, port and base path. Run `php artisan xe:doctor` and `php artisan plugin:list`. Leave CAPTCHA disabled until you have verified the provider keys and domain.

For web installation, run `openssl rand -hex 32` on the server and set `XE_INSTALL_TOKEN` in `.env` to the result. Enter the same value in the installer and remove the setting after installation. Command-line installation does not require this token.

## Applying the security fixes

Pause writes and back up the database before running the user and dynamic field migrations. Resend registration emails for invalidated duplicate token IDs. Identical duplicate current field values are merged. If the same `group`, `field_id` and `target_id` have conflicting values, the migration stops. Reconcile those rows in the reported table before retrying.

Recovery mode requires HTTPS. Configure trusted proxies and forwarded HTTPS headers first if applicable. New uploads require local or S3 storage with exclusive file creation.

## Upgrading from 3.1.2, 3.1.3, 3.2.4, 3.2.5 or 3.2.6

You can upgrade directly from 3.2.4 or 3.2.5 to 3.2.7 without installing 3.2.6 first. Both releases shipped the same official plugin pins, which differ from those in 3.2.6. Do not edit the original version in `storage/app/installed`.

Rehearse on an isolated copy. Pause writes, schedules and workers. Back up the database, files, code, PHP environment, production configuration, application key, site lock, `composer.user.json`, `privates` and `storage/app` together. Verify that you can restore them.

Extract 3.2.7 into a **new directory**. Carry over site configuration and keys, uploaded files, `storage/app/installed`, `storage/app/composer.plugins.json` and custom package settings. Do not copy stale proxies, caches or the old `vendor` tree. Never run `xe:install` against an existing database.

Review both previews before applying. On 3.2.4 through 3.2.6, only official pins matching the original release defaults are eligible for an increase. On 3.1.2 and 3.1.3, the tool considers older exact pins. Stop for `Manual review` or custom repositories and constraints. An intentional pin identical to the default cannot be distinguished automatically. Move the `.before-3.2.7` backup created alongside the changed manifest outside the web root.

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
