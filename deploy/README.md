# Local test environment

Runs LINFA and Segnala PlasticPull with MariaDB and a mail sink. For development and testing only.

## Requirements

Docker with Compose, PHP CLI and Composer on the host (for `composer install` and password hashing), Python 3 with Pillow for the smoke test, Node.js with Playwright for the browser tests.

## Start

```sh
(cd apps/linfa && composer install --no-dev)
(cd apps/segnala-plasticpull && composer install --no-dev)
deploy/setup.sh                       # random credentials in deploy/env (git-ignored)
docker compose -f deploy/compose.yml up -d --build
```

| Service | URL |
|---|---|
| LINFA | http://localhost:8080 |
| Segnala PlasticPull | http://localhost:8081 |
| Mailpit (all outgoing email) | http://localhost:8025 |

Admin login: credentials in `deploy/env/test-admin.txt`.

The database is initialised from `apps/*/database` on first start. To reset: `docker compose -f deploy/compose.yml down -v`.

## Tests

```sh
tests/e2e/smoke.sh                    # HTTP checks, access rules, report submission
cd tests/e2e && npm install && npm run pages && npm run submit   # browser, axe (WCAG 2.1 AA), admin login
```

Results are written to `deploy/test-results/` (git-ignored). Test data is synthetic. The `enti_pec` table is empty: add test rows or run `admin/import_pec.php`.

## Limits of the test environment

Reverse geocoding (Nominatim, Photon), map tiles and reCAPTCHA call external services; without network access the place columns stay empty and the map shows no tiles.
