#!/bin/sh
# SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
# SPDX-License-Identifier: EUPL-1.2
# Builds the release package of one application from a commit of this repository.
# Usage: deploy/release/build.sh APP COMMIT OUTDIR
# The package holds the files of apps/APP at that commit, the production
# dependencies and version.txt. It never holds .env, uploads/ or img/.
set -eu
[ $# -eq 3 ] || { echo "Usage: $0 APP COMMIT OUTDIR" >&2; exit 2; }
app=$1; commit=$2; out=$3
case "$app" in
  linfa|segnala-plasticpull) ;;
  *) echo "Unknown application: $app" >&2; exit 2 ;;
esac
root=$(git -C "$(dirname "$0")" rev-parse --show-toplevel)
sha=$(git -C "$root" rev-parse --verify --quiet "$commit^{commit}") || { echo "Unknown commit: $commit" >&2; exit 2; }
if [ -e "$out" ] && [ -n "$(ls -A "$out")" ]; then echo "Output folder is not empty: $out" >&2; exit 2; fi
mkdir -p "$out"
git -C "$root" archive "$sha:apps/$app" | tar -x -C "$out"
# Instance configuration, uploaded files and instance images belong to the server
rm -rf "$out/.env" "$out/uploads" "$out/img"
(cd "$out" && composer install --no-dev --optimize-autoloader --no-interaction --no-progress --no-plugins --no-scripts)
find "$out/vendor" -name .git -type d -prune -exec rm -rf {} +
find "$out" -name '*.php' -not -path "$out/vendor/*" -print0 | xargs -0 -n1 php -l >/dev/null
find "$out" -type d -exec chmod 755 {} +
find "$out" -type f -exec chmod 644 {} +
printf '%s\n' "$sha" > "$out/version.txt"
echo "Package of $app at $sha: $(find "$out" -type f | wc -l) files"
