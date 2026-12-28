#!/usr/bin/env bash
#
# Puts an uploaded release live. The deploy workflow runs this on the VPS as the
# HestiaCP user, after unpacking the release into private/incoming.
#
#   ~/web/<domain>/private/shared     .env and storage/, kept between releases
#   ~/web/<domain>/private/incoming   the release being deployed
#   ~/web/<domain>/private/previous   the release before this one
#   ~/web/<domain>/public_html/current   the live release
#
# Releases are swapped by renaming real directories, not by a "current" symlink:
# OPcache would keep serving the old target of a symlink until PHP-FPM reloads,
# and reloading it needs root.
#
# Usage: activate.sh <domain>

set -euo pipefail

domain=$1
private=$HOME/web/$domain/private
shared=$private/shared
incoming=$private/incoming
previous=$private/previous
current=$HOME/web/$domain/public_html/current

fail() {
    echo "Deploy stopped: $*" >&2
    exit 1
}

[ -f "$shared/.env" ] || fail "$shared/.env does not exist. See docs/deployment.md."
grep -Eq '^APP_KEY=.+' "$shared/.env" || fail "APP_KEY is empty in $shared/.env. See docs/deployment.md."

# A relative or default SQLite path would sit inside the release and be replaced with it.
if grep -Eq '^DB_CONNECTION="?sqlite' "$shared/.env" && ! grep -Eq "^DB_DATABASE=\"?$shared/" "$shared/.env"; then
    fail "with SQLite, DB_DATABASE in $shared/.env must be a file under $shared, or each deploy would lose the data."
fi

mkdir -p "$shared"/storage/{app/{public,private},logs,framework/{cache/data,sessions,views}}

ln -s "$shared/.env" "$incoming/.env"
ln -s "$shared/storage" "$incoming/storage"
ln -s ../storage/app/public "$incoming/public/storage"

# The old release is still live here, so a failed migration leaves it running.
php "$incoming/artisan" migrate --force

# These sign the access that Claude gets (docs/claude-connector.md). New keys would disconnect it, so they are made once.
[ -f "$shared/storage/oauth-private.key" ] || php "$incoming/artisan" passport:keys

rm -rf "$previous"
if [ -e "$current" ]; then
    mv "$current" "$previous"
fi
mv "$incoming" "$current"

# These caches contain absolute paths, so they are built at the final location.
if ! php "$current/artisan" optimize; then
    mv "$current" "$incoming"
    if [ -e "$previous" ]; then
        mv "$previous" "$current"
    fi
    fail "could not build the caches. The previous release is live again."
fi

# Workers finish their current job, then exit. Supervisor starts new ones from this release.
php "$current/artisan" queue:restart

# The scheduler updates this list every day. Without it links still work, so a failure is only reported.
php "$current/artisan" links:update-threat-list || echo "::warning::The list of dangerous websites could not be updated."

echo "Live: $current"
