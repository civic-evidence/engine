-- ============================================================
-- LINFA — Migration v6: Sistema utenti admin
-- ============================================================
-- Eseguire su phpMyAdmin DOPO le migration precedenti.
-- ============================================================

CREATE TABLE IF NOT EXISTS admin_users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(255) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    nome        VARCHAR(100) NOT NULL DEFAULT '',
    ruolo       ENUM('admin', 'editor') NOT NULL DEFAULT 'admin',
    attivo      TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login  DATETIME NULL DEFAULT NULL,
    INDEX idx_email (email),
    INDEX idx_attivo (attivo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- No default administrator is created. Create the first one with:
--   php -r "echo password_hash('CHOOSE_A_PASSWORD', PASSWORD_BCRYPT), PHP_EOL;"
--   INSERT INTO admin_users (email, password, nome, ruolo, attivo)
--   VALUES ('admin@example.org', '<bcrypt hash>', 'Admin', 'admin', 1);
