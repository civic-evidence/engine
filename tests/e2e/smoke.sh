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
submit() {
  # Synthetic tax code in a valid format; random so the weekly limit per code is not hit on reruns
  cf=$(python3 -c "import random,string;L=string.ascii_uppercase;r=random.choice;print(''.join(r(L) for _ in range(6))+'80A01H'+str(random.randint(100,999))+r(L))")
  alt=$(python3 ../tests/e2e/altcha_solve.py "http://localhost:$1/")
  curl -s -X POST "http://localhost:$1/api/process_report.php" -F nome=Test -F cognome=Prova \
    -F codice_fiscale=$cf -F email=cittadino@example.test -F accetta_email=1 \
    -F lat=45.4642 -F lng=9.19 -F "indirizzo=Piazza del Duomo, Milano" -F "$2" -F "note=Smoke test" -F "altcha=$alt" \
    -F "photos[]=@test-results/test.jpg;type=image/jpeg" | python3 -c "import sys,json; d=json.load(sys.stdin); (print('ok   submit', d['token'], 'email_sent', d['email_sent']), open('test-results/last_'+d['token'].split('-')[0], 'w').write(d['token']+' '+d['manage_key'])) if d.get('success') else (print('FAIL submit', d), sys.exit(1))" || fail=1
}
submit 8080 tipo_danno=taglio
submit 8081 tipo_rifiuto=plastica
# Anti-spam: submission without a solved challenge is refused when ALTCHA is enabled
for port in 8080 8081; do
  if curl -s -o /dev/null -w '%{http_code}' "http://localhost:$port/api/altcha_challenge.php" | grep -q 200; then
    r=$(curl -s -X POST "http://localhost:$port/api/process_report.php" -F nome=Test -F cognome=Prova -F codice_fiscale=RSSMRA80A01H501U)
    echo "$r" | grep -q 'anti-spam' && echo "ok   $port submission without captcha refused" || { echo "FAIL $port submission without captcha: $r"; fail=1; }
  fi
done

# Dossier email to an authority: key required, recipient must be in enti_pec
for spec in "8080 LINFA" "8081 PP"; do
  set -- $spec
  read tok key < "test-results/last_$2"
  r=$(curl -s -X POST "http://localhost:$1/api/send_email_comune.php" -H 'Content-Type: application/json' \
      -d "{\"token\":\"$tok\",\"email_comune\":\"someone@example.test\"}")
  echo "$r" | grep -q '"success":true' && { echo "FAIL $2 email without key accepted"; fail=1; } || echo "ok   $2 email without key refused"
  r=$(curl -s -X POST "http://localhost:$1/api/send_email_comune.php" -H 'Content-Type: application/json' \
      -d "{\"token\":\"$tok\",\"manage_key\":\"$key\",\"email_comune\":\"someone@example.test\"}")
  echo "$r" | grep -q '"success":true' && { echo "FAIL $2 recipient outside enti_pec accepted"; fail=1; } || echo "ok   $2 recipient outside enti_pec refused"
done
exit $fail
