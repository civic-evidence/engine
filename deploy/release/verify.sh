#!/bin/sh
# SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
# SPDX-License-Identifier: EUPL-1.2
# Checks an instance from the outside after a release.
# Usage: deploy/release/verify.sh APP SITE_URL COMMIT
# version.txt must hold COMMIT, the public pages must answer 200 and the
# internal files 403. Read-only: no form is submitted.
set -u
[ $# -eq 3 ] || { echo "Usage: $0 APP SITE_URL COMMIT" >&2; exit 2; }
app=$1; url=${2%/}; sha=$3
case "$app" in
  linfa) pages="segnala mappa guida cosa-scrivere riferimenti termini comune taglio-alberi admin/" ;;
  segnala-plasticpull) pages="segnala mappa guida riferimenti termini admin/" ;;
  *) echo "Unknown application: $app" >&2; exit 2 ;;
esac
fail=0
check() {
  got=$(curl -s -o /dev/null --max-time 30 -w '%{http_code}' "$url/$2")
  if [ "$got" = "$1" ]; then echo "ok   $1 /$2"; else echo "FAIL $got (expected $1) /$2"; fail=1; fi
}
got=""
for _ in 1 2 3 4 5; do
  got=$(curl -s -f --max-time 30 "$url/version.txt" | tr -d '[:space:]')
  [ "$got" = "$sha" ] && break
  sleep 3
done
if [ "$got" = "$sha" ]; then echo "ok   version.txt $sha"; else echo "FAIL version.txt: expected $sha, got '$got'"; fail=1; fi
check 200 ""
for p in $pages api/get_markers.php robots.txt; do check 200 "$p"; done
for p in config.php .env .env.example database/schema.sql lib/ includes/env.php vendor/autoload.php composer.json uploads/pdf_private/x.pdf; do check 403 "$p"; done
exit $fail
