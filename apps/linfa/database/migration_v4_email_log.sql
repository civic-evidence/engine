-- ============================================================
-- LINFA — Migrazione v4: Email Log + Impostazioni
-- Eseguire in phpMyAdmin sul database 'linfa'
-- ============================================================

-- Log di tutte le email inviate dalla piattaforma
CREATE TABLE IF NOT EXISTS email_log (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_token    VARCHAR(20)     NOT NULL COMMENT 'Token della segnalazione',
    sender_name     VARCHAR(200)    NULL     COMMENT 'Nome e cognome del mittente',
    sender_cf       CHAR(16)        NULL     COMMENT 'CF del mittente',
    recipient_email VARCHAR(255)    NOT NULL COMMENT 'Email destinatario (comune)',
    recipient_name  VARCHAR(200)    NULL     COMMENT 'Nome ente destinatario',
    source          ENUM('visitor_form', 'report_submit', 'manual') NOT NULL DEFAULT 'visitor_form' COMMENT 'Origine dell invio',
    sent_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_token (report_token),
    INDEX idx_sent (sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Impostazioni configurabili della piattaforma
CREATE TABLE IF NOT EXISTS linfa_settings (
    setting_key     VARCHAR(50)     NOT NULL PRIMARY KEY,
    setting_value   VARCHAR(255)    NOT NULL,
    description     VARCHAR(255)    NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Valori predefiniti (INSERT IGNORE = non sovrascrive se già esistono)
INSERT IGNORE INTO linfa_settings (setting_key, setting_value, description) VALUES
('max_emails_per_report', '10', 'Numero massimo di email inviabili per singola segnalazione'),
('max_reports_per_cf_weekly', '5', 'Numero massimo di segnalazioni settimanali per codice fiscale');
