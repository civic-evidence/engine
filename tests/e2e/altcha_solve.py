# SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
# SPDX-License-Identifier: EUPL-1.2
"""Prints a solved ALTCHA payload for the given base URL, or nothing if disabled."""
import base64, hashlib, json, sys, urllib.request, urllib.error

base = sys.argv[1]
try:
    c = json.load(urllib.request.urlopen(base + "api/altcha_challenge.php"))
except urllib.error.HTTPError:
    sys.exit(0)
for n in range(c["maxnumber"] + 1):
    if hashlib.sha256((c["salt"] + str(n)).encode()).hexdigest() == c["challenge"]:
        payload = {k: c[k] for k in ("algorithm", "challenge", "salt", "signature")}
        payload["number"] = n
        print(base64.b64encode(json.dumps(payload).encode()).decode())
        break
