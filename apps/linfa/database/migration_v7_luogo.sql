-- SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
-- SPDX-License-Identifier: EUPL-1.2
-- Migration v7: place columns filled by reverse geocoding (api/process_report.php)
-- and used by the per-municipality pages (luoghi.php, luogo.php, sitemap.xml.php).
-- Reconstructed from the application code: verify types against the production
-- database (SHOW CREATE TABLE reports) before applying there.
ALTER TABLE reports
    ADD COLUMN IF NOT EXISTS comune          VARCHAR(150) NULL,
    ADD COLUMN IF NOT EXISTS comune_slug     VARCHAR(160) NULL,
    ADD COLUMN IF NOT EXISTS provincia       VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS provincia_sigla CHAR(2)      NULL,
    ADD COLUMN IF NOT EXISTS regione         VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS cap             VARCHAR(10)  NULL,
    ADD INDEX IF NOT EXISTS idx_comune_slug (comune_slug);
