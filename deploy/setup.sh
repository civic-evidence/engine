#!/bin/sh
# SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
# SPDX-License-Identifier: EUPL-1.2
# Generates local test configuration with random credentials (never committed).
set -e
cd "$(dirname "$0")"
mkdir -p env initdb
rnd() { python3 -c "import secrets;print(secrets.token_urlsafe(12))"; }
DBPW=$(rnd); ADMINPW=$(rnd); ALTCHAKEY=$(python3 -c "import secrets;print(secrets.token_hex(32))")
cat > initdb/00-databases.sql <<SQL
CREATE DATABASE IF NOT EXISTS linfa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS segnala CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'app'@'%' IDENTIFIED BY '$DBPW';
GRANT ALL ON linfa.* TO 'app'@'%';
GRANT ALL ON segnala.* TO 'app'@'%';
SQL
# "--" ends the options of php: a random password can start with a dash
HASH=$(php -r 'echo password_hash($argv[1], PASSWORD_BCRYPT);' -- "$ADMINPW")
cat > env/test-admin.sql <<SQL
INSERT IGNORE INTO linfa.admin_users (email, password, nome, ruolo) VALUES ('admin@example.test', '$HASH', 'Test', 'admin');
INSERT IGNORE INTO segnala.admin_users (email, password_hash, ruolo) VALUES ('admin@example.test', '$HASH', 'admin');
SQL
for a in linfa segnala; do
  port=8080; [ "$a" = segnala ] && port=8081
  cat > env/$a.env <<ENV
DB_HOST=db
DB_PORT=3306
DB_NAME=$a
DB_USER=app
DB_PASS=$DBPW
BASE_URL=http://localhost:$port/
APP_ENV=local
SMTP_HOST=mail
SMTP_PORT=1025
SMTP_SECURE=none
SMTP_USER=test
SMTP_PASS=test
SMTP_FROM=noreply@example.test
ALTCHA_HMAC_KEY=$ALTCHAKEY
GEOCODER_SERVER_URL=http://geocoder:8090
ENV
done
printf 'admin@example.test\n%s\n' "$ADMINPW" > env/test-admin.txt
chmod -R a+rX ../apps .
chmod -R a+rwX ../apps/*/uploads
echo "Test configuration written to deploy/env (git-ignored)."
