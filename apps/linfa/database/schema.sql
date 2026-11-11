-- ============================================================
-- LINFA — Schema Database (v3)
-- ============================================================

CREATE TABLE IF NOT EXISTS reports (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    token             VARCHAR(20)     NOT NULL COMMENT 'Token univoco es. LINFA-2026-00001',
    nome              VARCHAR(100)    NOT NULL,
    cognome           VARCHAR(100)    NOT NULL,
    codice_fiscale    CHAR(16)        NOT NULL,
    email             VARCHAR(255)    NULL      COMMENT 'Email opzionale per invio PDF',
    lat               DECIMAL(10, 7)  NOT NULL,
    lng               DECIMAL(10, 7)  NOT NULL,
    indirizzo         VARCHAR(255)    NOT NULL,
    tipo_danno        ENUM('taglio', 'capitozzatura', 'altro') NOT NULL DEFAULT 'altro',
    note              TEXT            NULL,
    photo_paths       JSON            NULL      COMMENT 'Array JSON dei percorsi relativi alle foto',
    public_pdf_path   VARCHAR(255)    NULL      COMMENT 'Percorso del PDF pubblico anonimizzato',
    private_pdf_path  VARCHAR(255)    NULL      COMMENT 'Percorso del PDF privato completo',
    email_sent        TINYINT(1)      NOT NULL DEFAULT 0 COMMENT '1 se email inviata con successo',
    status            ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved',
    created_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uk_token (token),
    INDEX idx_status (status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Log email inviate dalla piattaforma (per segnalazione)
-- ============================================================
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

-- ============================================================
-- Impostazioni configurabili della piattaforma
-- ============================================================
CREATE TABLE IF NOT EXISTS linfa_settings (
    setting_key     VARCHAR(50)     NOT NULL PRIMARY KEY,
    setting_value   VARCHAR(255)    NOT NULL,
    description     VARCHAR(255)    NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Valori predefiniti
INSERT IGNORE INTO linfa_settings (setting_key, setting_value, description) VALUES
('max_emails_per_report', '10', 'Numero massimo di email inviabili per singola segnalazione'),
('max_reports_per_cf_weekly', '5', 'Numero massimo di segnalazioni settimanali per codice fiscale');
