-- SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
-- SPDX-License-Identifier: EUPL-1.2
-- Migration v8: ordinary email address of public bodies, used by api/get_pec.php
-- and the admin panel. Reconstructed from the application code: verify the type
-- against the production database before applying there.
ALTER TABLE enti_pec
    ADD COLUMN IF NOT EXISTS email_ordinaria VARCHAR(255) NULL AFTER pec;
