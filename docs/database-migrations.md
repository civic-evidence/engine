# Database migrations

Each application keeps its schema in `apps/<app>/database/` and applies it with `database/migrate.php`.

## How it works

| Element | Behaviour |
|---|---|
| Order | Fixed list of files in `migrate.php`: base schema first, then numbered migrations |
| Registry | Table `schema_migrations` (file name, date); recorded files are skipped |
| Existing databases | Statements whose change is already present (table, column, index) are skipped: error codes 1050, 1060, 1061, 1826 |
| Other errors | The run stops; the failing file is not recorded |
| Compatibility | MySQL 8 and MariaDB 10.5+ (no `IF NOT EXISTS` on columns) |

Rules for new migrations: one change per statement; new file with the next number; file added at the end of the list in `migrate.php`; never edit a file already applied in production.

## Commands

```sh
php database/migrate.php --dry-run   # list files not yet recorded
php database/migrate.php             # apply
```

The script runs from the command line only and reads the database settings from `.env`.

## First run on a production database

1. Full backup of the database.
2. `SHOW CREATE TABLE reports;` and `SHOW CREATE TABLE enti_pec;`: compare the place columns (`comune`, `comune_slug`, `provincia`, `provincia_sigla`, `regione`, `cap`) with `migration_v7_luogo.sql` (LINFA). Adjust the migration if the types differ.
3. `php database/migrate.php --dry-run`, then `php database/migrate.php`.

Tested on a copy with changes made by hand and no registry: all files recorded, changes already present skipped, missing ones applied.

## Authorities list (enti_pec)

The list of municipalities and Soprintendenze comes from `civic-evidence/authorities-directory` (`data/it/enti_pec.csv`, IndicePA and Istat, CC BY 4.0).

```sh
php database/import_authorities.php enti_pec.csv --dry-run
php database/import_authorities.php enti_pec.csv
```

Rows are matched on name, type and province: existing rows are updated, new ones inserted, rows added by hand are kept. Types the instance does not support are skipped (Segnala imports municipalities only). Rows without PEC are skipped because the column is mandatory.
