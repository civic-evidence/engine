-- SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
-- SPDX-License-Identifier: EUPL-1.2
-- Migration v10: password reset links for the admin area (admin/index.php).
-- Only the SHA-256 hash of the token is stored. Rows older than seven days
-- are removed by the application.
CREATE TABLE IF NOT EXISTS admin_password_reset (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id    INT UNSIGNED NOT NULL,
    token_hash  CHAR(64) NOT NULL,
    scade_il    DATETIME NOT NULL,
    usato_il    DATETIME NULL DEFAULT NULL,
    creato_il   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ip          VARCHAR(45) NULL DEFAULT NULL,
    UNIQUE KEY uq_token_hash (token_hash),
    INDEX idx_admin_creato (admin_id, creato_il),
    CONSTRAINT fk_password_reset_admin FOREIGN KEY (admin_id) REFERENCES admin_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
