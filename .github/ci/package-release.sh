#!/usr/bin/env bash
# Usage: bash .github/ci/package-release.sh /path/to/new-release.zip
set -euo pipefail
archive=${1:?Supply a new ZIP path}
[[ $archive == *.zip && ! -e $archive && ! -L $archive ]] || exit 2
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
repo=$(git rev-parse --show-toplevel)
revision=$(git -C "$repo" rev-parse HEAD)
git -C "$repo" archive --format=zip -o "$work/release.zip" "$revision" -- \
    .htaccess LICENSE README.md README-KR.md app artisan assets bootstrap \
    composer.json composer.lock composer.user.json.example config core/src database docs \
    example.xe3-nginx-rewrite.conf favicon.ico index.php migrations privates \
    resources/lang resources/translations resources/views robots.txt.example routes server.php storage tools web.config
unzip -tq "$work/release.zip"
unzip -Z1 "$work/release.zip" > "$work/paths"
awk '
    /(^|\/)(\.env($|\.)|auth\.json$|composer\.user\.json$|node_modules\/|\.git\/)/ ||
    /\.(pem|key|p12|sqlite|log|sql)$/ ||
    /^(storage|privates|bootstrap\/cache|config\/(production|testing))\// && !/(\/|\/\.gitignore)$/ {
        print "Unexpected package path: " $0; bad=1
    }
    END { exit bad }
' "$work/paths"
for required in artisan index.php composer.lock bootstrap/app.php tools/align-release-plugins.php tools/update-release-plugins.php docs/operations.ko.md; do
    grep -Fxq "$required" "$work/paths" || { echo "Missing $required" >&2; exit 1; }
done
mv "$work/release.zip" "$archive"
printf 'Source: %s\n' "$revision"
shasum -a 256 "$archive"
