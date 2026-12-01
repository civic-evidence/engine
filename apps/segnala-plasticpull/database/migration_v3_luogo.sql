-- SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
-- SPDX-License-Identifier: EUPL-1.2
-- Migration v3: municipality and province of the report, read from the
-- coordinates when the report is stored (includes/enti.php).
ALTER TABLE reports ADD COLUMN comune VARCHAR(150) NULL;
ALTER TABLE reports ADD COLUMN provincia_sigla CHAR(2) NULL;
