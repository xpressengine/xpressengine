# XE 3.2.6 installation, upgrade and recovery

## Requirements and new installations

Use PHP 8.3–8.6 with Laravel 13, Composer 2 and Git. The reference database is MariaDB 10.11 with InnoDB. Check both CLI and web PHP for PDO, pdo_mysql, bcmath, curl, fileinfo, gd, iconv, intl, json, libxml, mbstring, openssl, simplexml, xmlwriter and zip. Grant the application access to `storage` and `bootstrap/cache`, and allow writing the environment-specific configuration directory during installation. Deny direct web access to private storage, configuration and backups. Disable script execution in upload directories.

For a new site, use an empty database and a clean release directory. Run `composer install --no-dev --prefer-dist`, then use either `/install` or `php artisan xe:install`. Register the canonical HTTPS host, port and base path. Run `php artisan xe:doctor` and `php artisan plugin:list`. Leave CAPTCHA disabled until you have verified the provider keys and domain.

## Languages and optional packs

Super administrators can open **Language settings** from the translation editor. Choose enabled languages, the default and a fallback for missing translations. New sites use paths such as `/en/board` and browser detection. Existing installations retain their configuration until saved. Without an explicit language, the saved cookie takes priority over optional browser detection and the default. Query mode supports shareable links such as `/board?_l=en`.

For domain mode, point each host to the same installation and base path. Configure DNS and HTTPS certificates before enabling the hosts. Login handoff requires HTTPS, the same application key and shared server-side sessions. The `cookie` and `array` drivers do not support handoff. Use `/sitemap.xml` for public URLs rather than copying temporary switching tokens.

Korean, English, Japanese, Simplified Chinese and Traditional Chinese are bundled. Download an individual JSON file from `language-packs/` in the source repository, upload it and enable the language. The format is `{"locale":"fr","name":"Français","translations":{"xe::save":"Enregistrer","laravel::validation.required":":attribute est obligatoire."}}`. Use plain text only, up to 2 MiB. Reinstalling updates pack defaults without replacing custom translations. Disable a language before removing its pack.

Keep `storage/app/language-settings.json` and `storage/app/language-packs/` private, shared across servers and backed up with the database. Reset restores the installation settings without deleting packs or translations. Restart long-running workers after changes.

## Upgrading 3.1.2 or 3.1.3

Rehearse on an isolated copy. Pause writes, schedules and workers. Back up the database, files, code, PHP environment, production configuration, application key, site lock, `composer.user.json`, `privates` and `storage/app` together. Verify that you can restore them.

Extract 3.2.6 into a **new directory**. Carry over site configuration and keys, uploaded files, `storage/app/installed`, `storage/app/composer.plugins.json` and custom package settings. Do not copy stale proxies, caches or the old `vendor` tree. Never run `xe:install` against an existing database.

Review both previews before applying. The first tool raises older exact official plugin pins to match the release lock and creates a `.before-3.2.6` backup alongside the original manifest. Move the backup outside the web root. Review custom pins and path repositories separately. Do not overwrite a site-specific lock: resolve and review a compatible lock in staging first.

```sh
php tools/align-release-plugins.php
php tools/align-release-plugins.php --apply
composer install --no-dev --prefer-dist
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
