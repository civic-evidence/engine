-- ============================================================
-- LINFA — Migrazione a v3
-- Esegui queste query su phpMyAdmin per aggiornare il DB
-- ============================================================

-- 1. Nuovi campi nella tabella reports
ALTER TABLE reports ADD COLUMN email VARCHAR(255) NULL AFTER codice_fiscale;
ALTER TABLE reports ADD COLUMN private_pdf_path VARCHAR(255) NULL AFTER public_pdf_path;
ALTER TABLE reports ADD COLUMN email_sent TINYINT(1) NOT NULL DEFAULT 0 AFTER private_pdf_path;

-- 2. Default status = approved
ALTER TABLE reports
MODIFY COLUMN status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved';

-- 3. Nuovo campo email_ordinaria nella tabella enti_pec
ALTER TABLE enti_pec
ADD COLUMN email_ordinaria VARCHAR(255) NULL COMMENT 'Email ordinaria (non PEC) dell ente' AFTER pec;
