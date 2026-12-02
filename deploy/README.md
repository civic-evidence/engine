# Local test environment

Runs LINFA and Segnala PlasticPull with MariaDB, a mail sink and a stand-in for the reverse geocoder (every point is in Milan). For development and testing only.

## Requirements

Docker with Compose, PHP CLI and Composer on the host (for `composer install` and password hashing), Python 3 with Pillow for the smoke test, Node.js with Playwright for the browser tests.

## Start

```sh
(cd apps/linfa && composer install --no-dev)
(cd apps/segnala-plasticpull && composer install --no-dev)
deploy/setup.sh                       # random credentials in deploy/env (git-ignored)
deploy/init.sh                        # start, apply migrations, load test admin and test authority
```

| Service | URL |
|---|---|
| LINFA | http://localhost:8080 |
| Segnala PlasticPull | http://localhost:8081 |
| Mailpit (all outgoing email) | http://localhost:8025 |

Admin login: credentials in `deploy/env/test-admin.txt`.

The database schema is applied by `apps/*/database/migrate.php` (see `docs/database-migrations.md`). To reset: `docker compose -f deploy/compose.yml down -v`, then `deploy/init.sh`.

## Tests

```sh
tests/e2e/smoke.sh                    # HTTP checks, access rules, report submission
cd tests/e2e && npm install && npm run pages && npm run submit   # browser, axe (WCAG 2.1 AA), admin login
```

Results are written to `deploy/test-results/` (git-ignored). Test data is synthetic; `deploy/fixtures/enti_test.sql` adds one fictitious authority.

## Limits of the test environment

Map tiles and, in the browser, address search (Nominatim, Photon) call external services; without network access the map shows no tiles. The server reads the municipality of a report from the local stand-in, not from a public geocoder.

## Release to a server

`deploy/release/` holds the scripts that package an application, upload it over SFTP and check the instance from the outside. They are run by `.github/workflows/release.yml`: see `docs/automated-release.md`.
