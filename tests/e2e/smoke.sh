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
# Test photo with metadata (camera, orientation, GPS position): the applications must drop them
python3 -c "
from PIL import Image
ex = Image.Exif(); ex[0x010F] = 'TestCam'; ex[0x0112] = 6
ex[0x8825] = {1: 'N', 2: (45.0, 27.0, 50.0), 3: 'E', 4: (9.0, 11.0, 24.0)}
Image.new('RGB', (800, 600), (40, 120, 60)).save('test-results/test.jpg', exif=ex)"
fail=0
check() { got=$(curl -s -o /dev/null -w '%{http_code}' "$2"); [ "$got" = "$1" ] && echo "ok   $1 $2" || { echo "FAIL $got (expected $1) $2"; fail=1; }; }
for p in "" segnala mappa guida cosa-scrivere riferimenti termini comune taglio-alberi admin/; do check 200 "http://localhost:8080/$p"; done
for p in "" segnala mappa guida riferimenti termini admin/; do check 200 "http://localhost:8081/$p"; done
for port in 8080 8081; do check 200 "http://localhost:$port/api/get_markers.php"; check 200 "http://localhost:$port/robots.txt"; done
for port in 8080 8081; do
  for p in config.php .env .env.example database/schema.sql lib/ includes/env.php vendor/autoload.php composer.json uploads/pdf_private/x.pdf; do check 403 "http://localhost:$port/$p"; done
done
prepare() {
  # Synthetic tax code with a valid check character; random so the weekly limit per code is not hit on reruns
  cf=$(python3 -c "
import random, string
L = string.ascii_uppercase
c = ''.join(random.choice(L) for _ in range(6)) + '80A01H' + str(random.randint(100, 999))
odd = dict(zip('0123456789' + L, [1, 0, 5, 7, 9, 13, 15, 17, 19, 21] + [1, 0, 5, 7, 9, 13, 15, 17, 19, 21, 2, 4, 18, 20, 11, 3, 6, 8, 12, 14, 16, 10, 22, 25, 24, 23]))
even = lambda ch: int(ch) if ch.isdigit() else ord(ch) - 65
print(c + chr(65 + sum(odd[ch] if i % 2 == 0 else even(ch) for i, ch in enumerate(c)) % 26))")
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
rm -f test-results/sub_* test-results/last_* test-results/replay_* test-results/published.jpg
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
  # A solved anti-spam challenge is accepted once
  prepare "$1"
  send "$1" "$2" "$cf" "$alt_a" "test-results/replay_$3"
  grep -q 'utilizzata' "test-results/replay_$3" && echo "ok   $3 anti-spam solution refused the second time" || { echo "FAIL $3 anti-spam solution accepted twice: $(cat "test-results/replay_$3")"; fail=1; }
  # The published photo carries no metadata
  photo=$(curl -s "http://localhost:$1/$tok_a" | grep -o 'uploads/photos/[0-9a-f]*\.jpg' | head -1)
  curl -s -o test-results/published.jpg "http://localhost:$1/$photo"
  python3 -c "
import sys
from PIL import Image
im = Image.open('test-results/published.jpg'); ex = im.getexif()
sys.exit(0 if len(ex) == 0 and not ex.get_ifd(0x8825) and im.size == (600, 800) else 1)" \
    && echo "ok   $3 published photo without metadata, turned upright" || { echo "FAIL $3 published photo keeps metadata or orientation ($photo)"; fail=1; }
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
# Password reset of the LINFA admin area: same answer for an unknown and a known address,
# link built from the configured address and not from the request, valid once, other open
# links cancelled by the change, a fourth request in the hour refused, new password accepted
A=http://localhost:8080/admin
admin_email=$(sed -n 1p env/test-admin.txt); old_pw=$(sed -n 3p env/test-admin.txt)
[ -n "$old_pw" ] || old_pw=$(sed -n 2p env/test-admin.txt)
new_pw=$(python3 -c "import secrets;print(secrets.token_urlsafe(12))")
# One session for all the steps. The cookie is sent by hand: it is marked Secure and the
# requests below also use a Host header that is not localhost
sid=$(curl -s -o /dev/null -D - "$A/?forgot=1" | tr -d '\r' | sed -n 's/^[Ss]et-[Cc]ookie: PHPSESSID=\([^;]*\).*/\1/p' | head -1)
# csrf URL [Host header]: token of the form
csrf() { curl -s -H "Cookie: PHPSESSID=$sid" -H "Host: ${2:-localhost:8080}" "$1" | grep -o 'name="csrf_admin_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//'; }
# ask EMAIL [Host header]: request of the link; prints the page without the values that change at every answer
ask() { curl -s -H "Cookie: PHPSESSID=$sid" -H "Host: ${2:-localhost:8080}" "$A/index.php?forgot=1" -d action=forgot_request \
    --data-urlencode "csrf_admin_token=$(csrf "$A/?forgot=1" "${2:-}")" --data-urlencode "email=$1" \
  | sed -e 's/nonce="[^"]*"//g' -e 's/name="csrf_admin_token" value="[^"]*"//'; }
reset_mails() { curl -s http://localhost:8025/api/v1/messages | python3 -c "
import sys, json
print(' '.join(m['ID'] for m in json.load(sys.stdin)['messages'] if 'ripristino' in m['Subject']))"; }
link_of() { curl -s "http://localhost:8025/api/v1/message/$1" | python3 -c "
import sys, json, re
m = re.search(r'http://localhost:8080/admin/\?reset=[a-f0-9]{64}', json.load(sys.stdin)['HTML'])
print(m.group(0) if m else '')"; }
n0=$(reset_mails | wc -w)
r_unknown=$(ask nobody@example.test attacker.example.test)
[ "$(reset_mails | wc -w)" = "$n0" ] && echo "ok   reset: no email for an unknown address" || { echo "FAIL reset: email sent for an unknown address"; fail=1; }
r_known=$(ask "$admin_email" attacker.example.test)
[ "$r_unknown" = "$r_known" ] && echo "$r_known" | grep -q 'riceverai a breve' && echo "ok   reset: same answer for an unknown and a known address" || { echo "FAIL reset: the answer tells whether the address exists"; fail=1; }
sleep 1
link1=$(link_of "$(reset_mails | cut -d' ' -f1)")
[ -n "$link1" ] && echo "ok   reset: link sent, built from the configured address" || { echo "FAIL reset: no link with the configured address in the email"; fail=1; }
ask "$admin_email" >/dev/null; sleep 1
link2=$(link_of "$(reset_mails | cut -d' ' -f1)")
[ -n "$link2" ] && [ "$link2" != "$link1" ] && echo "ok   reset: second link sent" || { echo "FAIL reset: second link missing"; fail=1; }
n3=$(reset_mails | wc -w)
ask "$admin_email" | grep -q 'Troppe richieste' && [ "$(reset_mails | wc -w)" = "$n3" ] && echo "ok   reset: fourth request in the hour refused" || { echo "FAIL reset: fourth request in the hour accepted"; fail=1; }
t=$(csrf "$link1")
code=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -H "Cookie: PHPSESSID=$sid" "$A/index.php" -d action=reset_password --data-urlencode "csrf_admin_token=$t" \
  -d "token=${link1##*=}" --data-urlencode "new_password=$new_pw" --data-urlencode "confirm_password=$new_pw")
case "$code" in "302 "*"reset_ok=1") echo "ok   reset: new password saved" ;; *) echo "FAIL reset: new password not saved ($code)"; fail=1 ;; esac
curl -s "$link1" | grep -q 'Link non valido' && echo "ok   reset: link refused the second time" || { echo "FAIL reset: link accepted twice"; fail=1; }
curl -s "$link2" | grep -q 'Link non valido' && echo "ok   reset: other open link cancelled by the change" || { echo "FAIL reset: other open link still valid"; fail=1; }
login() { curl -s -o /dev/null -w '%{http_code}' -c test-results/login.jar "$A/index.php" -d action=login --data-urlencode "email=$admin_email" --data-urlencode "password=$1"; }
[ "$(login "$old_pw")" = 200 ] && echo "ok   reset: old password refused" || { echo "FAIL reset: old password still accepted"; fail=1; }
if [ "$(login "$new_pw")" = 302 ]; then
  echo "ok   reset: new password accepted"
  # The browser tests read the new password of the LINFA administrator from the third line
  printf '%s\n%s\n%s\n' "$admin_email" "$(sed -n 2p env/test-admin.txt)" "$new_pw" > env/test-admin.txt
else echo "FAIL reset: new password refused"; fail=1; fi
exit $fail
