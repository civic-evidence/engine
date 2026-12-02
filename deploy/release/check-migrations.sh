#!/bin/sh
# SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
# SPDX-License-Identifier: EUPL-1.2
# Stops a release that needs database migrations not yet applied.
# Usage: deploy/release/check-migrations.sh APP SITE_URL COMMIT CONFIRMED
# Reads the commit in production from SITE_URL/version.txt and lists the
# migration files added between that commit and COMMIT. With new files, or
# with an unknown version in production, the release goes on only when
# CONFIRMED is "true": the operator states that the migrations are applied.
set -eu
[ $# -eq 4 ] || { echo "Usage: $0 APP SITE_URL COMMIT CONFIRMED" >&2; exit 2; }
app=$1; url=${2%/}; commit=$3; confirmed=$4
root=$(git -C "$(dirname "$0")" rev-parse --show-toplevel)
sha=$(git -C "$root" rev-parse --verify --quiet "$commit^{commit}") || { echo "Unknown commit: $commit" >&2; exit 2; }
deployed=$(curl -s -f --max-time 30 "$url/version.txt" 2>/dev/null | tr -d '[:space:]' || true)
known=0
if printf '%s' "$deployed" | grep -Eq '^[0-9a-f]{40}$' && git -C "$root" cat-file -e "$deployed^{commit}" 2>/dev/null; then known=1; fi
if [ "$known" = 1 ]; then
  echo "Version in production: $deployed"
  new=$(git -C "$root" diff --name-only --diff-filter=A "$deployed" "$sha" -- "apps/$app/database" | grep '\.sql$' || true)
else
  echo "Version in production: unknown (no valid version.txt)"
  new=$(git -C "$root" ls-tree -r --name-only "$sha" -- "apps/$app/database" | grep '\.sql$' || true)
fi
echo "Version to release:    $sha"
if [ -z "$new" ]; then echo "No new migration file."; exit 0; fi
if [ "$known" = 1 ]; then echo "Migration files added since the version in production:"; else echo "Migration files of the version to release:"; fi
printf '%s\n' "$new" | sed 's/^/  /'
if [ "$confirmed" = "true" ]; then echo "The operator states that these migrations are applied: the release goes on."; exit 0; fi
echo "Release stopped before the upload: apply the migrations (docs/database-migrations.md), then start the release again with the option that confirms it." >&2
exit 1
