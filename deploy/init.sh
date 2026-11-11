#!/bin/sh
# SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
# SPDX-License-Identifier: EUPL-1.2
# Starts the local test environment, applies the database migrations and loads test data.
set -e
cd "$(dirname "$0")"
[ -f env/linfa.env ] || ./setup.sh
docker compose up -d --build --wait
docker compose exec -T linfa php database/migrate.php
docker compose exec -T segnala php database/migrate.php
sql() { docker compose exec -T db sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD"'; }
sql < env/test-admin.sql
sql < fixtures/enti_test.sql
echo "Ready: LINFA http://localhost:8080  Segnala http://localhost:8081  Mailpit http://localhost:8025"
