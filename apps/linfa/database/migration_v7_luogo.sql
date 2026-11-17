-- SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
-- SPDX-License-Identifier: EUPL-1.2
-- Migration v7: place columns filled by reverse geocoding (api/process_report.php)
-- and used by the per-municipality pages (luoghi.php, luogo.php, sitemap.xml.php).
-- Reconstructed from the application code: verify types against the production
-- database (SHOW CREATE TABLE reports) before applying there.
-- One change per statement: database/migrate.php skips changes already present.
ALTER TABLE reports ADD COLUMN comune VARCHAR(150) NULL;
ALTER TABLE reports ADD COLUMN comune_slug VARCHAR(160) NULL;
ALTER TABLE reports ADD COLUMN provincia VARCHAR(100) NULL;
ALTER TABLE reports ADD COLUMN provincia_sigla CHAR(2) NULL;
ALTER TABLE reports ADD COLUMN regione VARCHAR(100) NULL;
ALTER TABLE reports ADD COLUMN cap VARCHAR(10) NULL;
ALTER TABLE reports ADD INDEX idx_comune_slug (comune_slug);
