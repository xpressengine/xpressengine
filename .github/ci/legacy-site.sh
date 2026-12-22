#!/usr/bin/env bash
# Usage: PHP 7.4 + Composer 2, bash .github/ci/legacy-site.sh 3.1.2 /new/site
# Production fixtures for upgrade tests only, not a replacement for legacy PHPUnit.
set -euo pipefail
umask 077
case ${1:-} in
    3.1.2) revision=00337485679154276986fb21ec36fa5bca76b49e ;;
    3.1.3) revision=a4838615935906cf451bbc3730f019aed6a9abeb ;;
    *) echo 'Expected XE 3.1.2 or 3.1.3.' >&2; exit 2 ;;
esac
site=${2:?Provide a new directory for the isolated site}
php -r 'if (PHP_MAJOR_VERSION !== 7 || PHP_MINOR_VERSION !== 4) {fwrite(STDERR, "Use PHP 7.4 for the legacy fixture.\n"); exit(1);}'
git cat-file -e "$revision^{commit}"
mkdir -- "$site"
git archive "$revision" | tar -xf - -C "$site"
cd -- "$site"
# Without a lock Composer resolves require-dev even with --no-dev. Keep the
# historical manifest intact and resolve only the runtime graph in this copy.
jq 'del(.["require-dev"])' composer.json > production.json
export COMPOSER=production.json
composer install --no-dev --no-interaction --prefer-dist --no-progress
composer check-platform-reqs --no-dev
