-- ============================================================
-- LINFA — Schema tabella PEC Enti
-- ============================================================
-- ISTRUZIONI:
-- 1. Apri phpMyAdmin dal pannello OVH
-- 2. Seleziona il database 'linfa'
-- 3. Vai su "SQL" e incolla questa query, oppure importa questo file
-- ============================================================

CREATE TABLE IF NOT EXISTS enti_pec (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome_ente   VARCHAR(255)    NOT NULL COMMENT 'Es. Comune di Milano, Sovrintendenza Archeologia Belle Arti e Paesaggio...',
    tipo_ente   ENUM('comune', 'sovrintendenza') NOT NULL,
    provincia   CHAR(2)         NOT NULL COMMENT 'Sigla provincia (es. MI, RM, NA)',
    pec         VARCHAR(255)    NOT NULL COMMENT 'Indirizzo PEC dell ente',

    INDEX idx_nome_ente (nome_ente),
    INDEX idx_provincia (provincia),
    INDEX idx_tipo_provincia (tipo_ente, provincia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
