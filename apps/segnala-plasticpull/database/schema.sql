-- Segnala PlasticPull: database schema
-- Create the first administrator as described in README.md.

-- ─────────────────────────────────────────────────────────────
-- 1. Tabella reports (segnalazioni rifiuti)
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `reports` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `token` VARCHAR(20) NOT NULL COMMENT 'PP-YYYY-NNNNN',
    `nome` VARCHAR(100) NOT NULL,
    `cognome` VARCHAR(100) NOT NULL,
    `codice_fiscale` CHAR(16) NOT NULL,
    `email` VARCHAR(255) DEFAULT NULL,
    `lat` DECIMAL(10,7) NOT NULL,
    `lng` DECIMAL(10,7) NOT NULL,
    `indirizzo` VARCHAR(500) NOT NULL,
    `tipo_rifiuto` ENUM('plastica','ingombranti','edili','organici','pericolosi','misti','altro') NOT NULL DEFAULT 'altro',
    `note` TEXT DEFAULT NULL,
    `photo_paths` JSON DEFAULT NULL COMMENT 'Array JSON di percorsi foto',
    `public_pdf_path` VARCHAR(500) DEFAULT NULL,
    `private_pdf_path` VARCHAR(500) DEFAULT NULL,
    `email_sent` TINYINT(1) NOT NULL DEFAULT 0,
    `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `expires_at` DATETIME DEFAULT NULL,
    `view_count` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_token` (`token`),
    KEY `idx_status` (`status`),
    KEY `idx_codice_fiscale` (`codice_fiscale`),
    KEY `idx_created_at` (`created_at`),
    KEY `idx_tipo_rifiuto` (`tipo_rifiuto`),
    KEY `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────────────────────────────────────────────────────────
-- 2. Tabella enti_pec (PEC comuni italiani)
-- ───────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `enti_pec` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nome_ente` VARCHAR(300) NOT NULL,
    `tipo_ente` ENUM('comune','provincia','regione','altro') NOT NULL DEFAULT 'comune',
    `provincia` VARCHAR(5) DEFAULT NULL,
    `regione` VARCHAR(100) DEFAULT NULL,
    `pec` VARCHAR(255) DEFAULT NULL,
    `email_ordinaria` VARCHAR(255) DEFAULT NULL,
    `telefono` VARCHAR(50) DEFAULT NULL,
    `indirizzo` VARCHAR(500) DEFAULT NULL,
    `cap` VARCHAR(10) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_tipo_ente` (`tipo_ente`),
    KEY `idx_provincia` (`provincia`),
    KEY `idx_nome_ente` (`nome_ente`(191))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────────────────────────────────────────────────────────
-- 3. Tabella email_log (registro email inviate)
-- ───────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `email_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `report_token` VARCHAR(20) NOT NULL,
    `sender_name` VARCHAR(200) DEFAULT NULL,
    `sender_cf` CHAR(16) DEFAULT NULL,
    `recipient_email` VARCHAR(255) NOT NULL,
    `recipient_name` VARCHAR(300) DEFAULT NULL,
    `source` ENUM('report_submit','visitor_form','admin') NOT NULL DEFAULT 'report_submit',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_report_token` (`report_token`),
    KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────────────────────────────────────────────────────────
-- 4. Tabella pp_settings (impostazioni piattaforma)
-- ───────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `pp_settings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `setting_key` VARCHAR(100) NOT NULL,
    `setting_value` TEXT DEFAULT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────────────────────────────────────────────────────────
-- 5. Tabella admin_users (utenti admin)
-- ───────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `admin_users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email` VARCHAR(255) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `ruolo` ENUM('admin','editor') NOT NULL DEFAULT 'admin',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────────────────────────────────────────────────────────
-- 6. Impostazioni predefinite
-- ──────────────────────────────────────────────────────────
INSERT INTO `pp_settings` (`setting_key`, `setting_value`) VALUES
    ('report_expiry_days', '30'),
    ('max_reports_per_cf_weekly', '5'),
    ('max_emails_per_report', '10'),
    ('telegram_bot_token', ''),
    ('telegram_chat_id', '')
ON DUPLICATE KEY UPDATE `setting_key` = `setting_key`;
