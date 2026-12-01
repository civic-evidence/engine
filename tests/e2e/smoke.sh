#!/bin/sh
# SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
# SPDX-License-Identifier: EUPL-1.2
# HTTP smoke test against the local test environment. Synthetic data only.
set -u
cd "$(dirname "$0")/../../deploy"
mkdir -p test-results
# Fresh application containers: clears per-IP rate-limit counters kept in /tmp
docker compose -f compose.yml up -d --force-recreate linfa segnala >/dev/null 2>&1
for i in $(seq 1 30); do curl -s -o /dev/null http://localhost:8080/ && curl -s -o /dev/null http://localhost:8081/ && break; sleep 1; done
python3 -c "from PIL import Image; Image.new('RGB',(800,600),(40,120,60)).save('test-results/test.jpg')"
fail=0
check() { got=$(curl -s -o /dev/null -w '%{http_code}' "$2"); [ "$got" = "$1" ] && echo "ok   $1 $2" || { echo "FAIL $got (expected $1) $2"; fail=1; }; }
for p in "" segnala mappa guida cosa-scrivere riferimenti termini comune taglio-alberi admin/; do check 200 "http://localhost:8080/$p"; done
for p in "" segnala mappa guida riferimenti termini admin/; do check 200 "http://localhost:8081/$p"; done
for port in 8080 8081; do check 200 "http://localhost:$port/api/get_markers.php"; check 200 "http://localhost:$port/robots.txt"; done
for port in 8080 8081; do
  for p in config.php .env database/schema.sql lib/ includes/env.php vendor/autoload.php composer.json uploads/pdf_private/x.pdf; do check 403 "http://localhost:$port/$p"; done
done
prepare() {
  # Synthetic tax code in a valid format; random so the weekly limit per code is not hit on reruns
  cf=$(python3 -c "import random,string;L=string.ascii_uppercase;r=random.choice;print(''.join(r(L) for _ in range(6))+'80A01H'+str(random.randint(100,999))+r(L))")
  alt=$(python3 ../tests/e2e/altcha_solve.py "http://localhost:$1/")
}
send() {
  # port, type field, tax code, captcha solution, result file ("<number> <key>" or "FAIL <response>")
  curl -s -X POST "http://localhost:$1/api/process_report.php" -F nome=Test -F cognome=Prova \
    -F "codice_fiscale=$3" -F email=cittadino@example.test -F accetta_email=1 \
    -F lat=45.4642 -F lng=9.19 -F "indirizzo=Piazza del Duomo, Milano" -F "$2" -F "note=Smoke test" --form-string "altcha=$4" \
    -F "photos[]=@test-results/test.jpg;type=image/jpeg" | python3 -c "
import sys, json
raw = sys.stdin.read()
try:
    d = json.loads(raw)
    out = d['token'] + ' ' + d['manage_key'] if d.get('success') else 'FAIL ' + raw
except Exception:
    out = 'FAIL ' + raw[:300]
open(sys.argv[1], 'w').write(out + '\n')" "$5"
}
# Two submissions sent at the same time to each application: both are stored, with different numbers
rm -f test-results/sub_* test-results/last_*
for spec in "8080 tipo_danno=taglio LINFA" "8081 tipo_rifiuto=plastica PP"; do
  set -- $spec
  prepare "$1"; cf_a=$cf; alt_a=$alt
  prepare "$1"; cf_b=$cf; alt_b=$alt
  send "$1" "$2" "$cf_a" "$alt_a" "test-results/sub_$3_a" &
  send "$1" "$2" "$cf_b" "$alt_b" "test-results/sub_$3_b" &
  wait
  for n in a b; do
    read tok key < "test-results/sub_$3_$n" || tok=
    case "$tok" in
      "$3"-*) echo "ok   submit $tok"; eval "tok_$n=\$tok" ;;
      *) echo "FAIL $3 submit $n: $(cat "test-results/sub_$3_$n" 2>/dev/null)"; fail=1; eval "tok_$n=" ;;
    esac
  done
  if [ -n "$tok_a" ] && [ "$tok_a" = "$tok_b" ]; then echo "FAIL $3 same number for two submissions: $tok_a"; fail=1; else echo "ok   $3 concurrent submissions have different numbers"; fi
  cp "test-results/sub_$3_a" "test-results/last_$3"
done
# Anti-spam: submission without a solved challenge is refused when ALTCHA is enabled
for port in 8080 8081; do
  if curl -s -o /dev/null -w '%{http_code}' "http://localhost:$port/api/altcha_challenge.php" | grep -q 200; then
    r=$(curl -s -X POST "http://localhost:$port/api/process_report.php" -F nome=Test -F cognome=Prova -F codice_fiscale=RSSMRA80A01H501U)
    echo "$r" | grep -q 'anti-spam' && echo "ok   $port submission without captcha refused" || { echo "FAIL $port submission without captcha: $r"; fail=1; }
  fi
done

# Dossier email to the municipality of the report: key required; only its ordinary
# address is accepted, not a free address and not its certified mailbox (PEC)
send_dossier() { curl -s -X POST "http://localhost:$1/api/send_email_comune.php" -H 'Content-Type: application/json' -d "$2"; }
for spec in "8080 LINFA" "8081 PP"; do
  set -- $spec
  read tok key < "test-results/last_$2"
  r=$(send_dossier "$1" "{\"token\":\"$tok\",\"email_comune\":\"protocollo.ordinaria@example.test\"}")
  echo "$r" | grep -q '"success":true' && { echo "FAIL $2 email without key accepted"; fail=1; } || echo "ok   $2 email without key refused"
  r=$(send_dossier "$1" "{\"token\":\"$tok\",\"manage_key\":\"$key\",\"email_comune\":\"protocollo@example.test\"}")
  echo "$r" | grep -q '"success":true' && { echo "FAIL $2 certified address accepted"; fail=1; } || echo "ok   $2 certified address refused"
  r=$(send_dossier "$1" "{\"token\":\"$tok\",\"manage_key\":\"$key\",\"email_comune\":\"protocollo.ordinaria@example.test\"}")
  echo "$r" | grep -q '"success":true' && echo "ok   $2 email to the ordinary address of the municipality sent" || { echo "FAIL $2 email to the municipality: $r"; fail=1; }
done
exit $fail
