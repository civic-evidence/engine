-- SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
-- SPDX-License-Identifier: EUPL-1.2
-- Migration v9: hash of the key returned to the reporter; required by
-- api/send_email_comune.php to send the private dossier to an authority.
ALTER TABLE reports ADD COLUMN IF NOT EXISTS manage_key_hash CHAR(64) NULL AFTER token;
