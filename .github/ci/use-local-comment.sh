#!/usr/bin/env bash
# Run only in a disposable copy, after checking the unmodified release lock.
set -euo pipefail
repo=$1
if [[ . -ef "$repo" || -e privates/comment ]]; then
    echo 'Expected a disposable site with an empty privates/comment path.' >&2
    exit 1
fi
if [[ ! -f "$repo/privates/comment/composer.json" ]]; then
    exit 0
fi

# The Store archive and the local build can have the same version, so install
# alone cannot select the path repository once the Store package is locked.
ln -s "$repo/privates/comment" privates/comment
php vendor/bin/composer update xpressengine-plugin/comment --no-scripts --no-interaction --no-progress --no-audit
[[ plugins/comment -ef privates/comment ]] || {
    echo 'Composer did not select the local Comment plugin.' >&2
    exit 1
}
jq -es 'map(.packages |= map(select(.name != "xpressengine-plugin/comment"))) | .[0] == .[1]' \
    "$repo/composer.lock" composer.lock >/dev/null || {
    echo 'The local Comment install changed unrelated locked dependencies.' >&2
    exit 1
}
