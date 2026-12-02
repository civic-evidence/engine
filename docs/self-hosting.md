# Self-hosting

How to run one of the current applications (`apps/linfa` or `apps/segnala-plasticpull`) on your own server. Use your own name and logo: see [TRADEMARKS.md](../TRADEMARKS.md).

## Requirements

- PHP 8.1 or later with `pdo_mysql`, `gd`, `exif`, `mbstring` and `fileinfo`
- MySQL 8 or MariaDB 10.5 or later
- Composer
- Apache with `mod_rewrite` and `.htaccess` enabled, served over HTTPS (session cookies are marked Secure)
- An SMTP account for outgoing email

## Install

```sh
cd apps/linfa                      # or apps/segnala-plasticpull
composer install --no-dev
cp .env.example .env               # then edit it
php database/migrate.php           # schema and migrations, see database-migrations.md
```

Point the web server to the application folder. The `.htaccess` file refuses requests for `.env`, `config.php`, `vendor/`, `includes/`, `database/`, `lib/` and `uploads/pdf_private/`: check it on your server (each must answer 403).

## Configuration (`.env`)

| Variable | Meaning |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Database |
| `BASE_URL` | Public address of the instance, with the final slash |
| `APP_ENV` | `production`, or `local` to show error details |
| `APP_TIMEZONE` | Time zone of PHP and of the database session (default `Europe/Rome`) |
| `REPORT_INITIAL_STATUS` | `approved`: reports are public at once (default). `pending`: after approval in the admin area |
| `OPERATOR_NAME`, `OPERATOR_URL`, `CONTACT_EMAIL`, `PRIVACY_EMAIL` | Operator shown in pages, terms and email |
| `ARCHIVE_BCC_EMAIL` | LINFA only. Mailbox that receives a copy of every message sent to a municipality; empty for none. When set, the terms page says so |
| `ADMIN_PASSWORD` | LINFA only. Optional reserve password for the admin area; empty disables it |
| `ALTCHA_HMAC_KEY` | Secret of the anti-spam check; empty disables the check |
| `MAP_TILE_URL`, `MAP_TILE_ATTRIBUTION` | Map tiles (default OpenStreetMap). Respect the usage policy of the tile server |
| `GEOCODER_URL`, `GEOCODER_FALLBACK_URL` | Geocoders called by the browser (default Nominatim, then Photon) |
| `GEOCODER_SERVER_URL` | Reverse geocoder called by the server to find the municipality of a report (default: `GEOCODER_URL`) |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_SECURE`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM`, `SMTP_FROM_NAME` | Outgoing email |

Never commit `.env`.

## First administrator

Create the password hash and insert the user:

```sh
php -r 'echo password_hash("choose-a-password", PASSWORD_BCRYPT), "\n";'
```

```sql
-- LINFA
INSERT INTO admin_users (email, password, nome, ruolo) VALUES ('you@example.org', '<hash>', 'Name', 'admin');
-- Segnala PlasticPull
INSERT INTO admin_users (email, password_hash, ruolo) VALUES ('you@example.org', '<hash>', 'admin');
```

The admin area is at `admin/`. In LINFA an administrator can reset a forgotten password from the login page; the link is sent by email, so SMTP must be configured.

## List of authorities

The municipality of a report is looked up in the `enti_pec` table. Fill it from the dataset of [authorities-directory](https://github.com/civic-evidence/authorities-directory):

```sh
php database/import_authorities.php path/to/enti_pec.csv --dry-run
php database/import_authorities.php path/to/enti_pec.csv
```

## Updating

Replace the files, run `composer install --no-dev`, then `php database/migrate.php`. Changes are listed in [CHANGELOG.md](../CHANGELOG.md).

The file part can run from GitHub Actions after an approval: see [automated-release.md](automated-release.md).

## Limits

See the list in the [README](../README.md) and [privacy.md](privacy.md).
