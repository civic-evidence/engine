-- ============================================================
-- LINFA Database Migration v5: Report Expiry & Stats
-- ============================================================

-- Add expiry column to reports
ALTER TABLE reports ADD COLUMN expires_at DATETIME NULL DEFAULT NULL AFTER created_at;

-- Update existing reports: set expires_at = created_at + 30 days
UPDATE reports SET expires_at = DATE_ADD(created_at, INTERVAL 30 DAY) WHERE expires_at IS NULL;

-- Add index for expiry queries
ALTER TABLE reports ADD INDEX idx_expires (expires_at);

-- Add index on codice_fiscale for faster lookups
ALTER TABLE reports ADD INDEX idx_cf (codice_fiscale);

-- Add expiry setting
INSERT IGNORE INTO linfa_settings (setting_key, setting_value, description) VALUES
('report_expiry_days', '30', 'Giorni dopo i quali una segnalazione scade e viene rimossa dalla mappa');

-- Add view count to reports
ALTER TABLE reports ADD COLUMN view_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER status;
