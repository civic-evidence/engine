<?php
// SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
// SPDX-License-Identifier: EUPL-1.2
// Configuration is read from environment variables or from a .env file
// next to this file. Never commit .env. See .env.example.
require_once __DIR__ . '/includes/env.php';
/**
 * ============================================================
 * SEGNALA PlasticPull — Configurazione Centrale
 * ============================================================
 * Piattaforma civica per segnalare rifiuti abbandonati
 * sul territorio ai Comuni competenti.
 * ============================================================
 */

// Database
define('DB_HOST', env('DB_HOST', ''));
define('DB_PORT', (int) env('DB_PORT', 3306));
define('DB_NAME', env('DB_NAME', ''));
define('DB_USER', env('DB_USER', ''));
define('DB_PASS', env('DB_PASS', ''));

// ═══════════════════════════════════════════════════════════════
// URL BASE DEL SITO
// ═══════════════════════════════════════════════════════════════
define('BASE_URL', env('BASE_URL', 'https://segnala.plasticpull.it/'));

// ═══════════════════════════════════════════════════════════════
// AMBIENTE
// ═══════════════════════════════════════════════════════════════
define('APP_ENV', env('APP_ENV', 'production'));

// ═══════════════════════════════════════════════════════════════
// PASSWORD ADMIN — CAMBIARE IN PRODUZIONE!
// ═══════════════════════════════════════════════════════════════
// 21/09/2026: ADMIN_PASSWORD rimossa (accesso di riserva eliminato da admin/index.php)

// ═══════════════════════════════════════════════════════════════
// PERCORSI UPLOAD
// ═══════════════════════════════════════════════════════════════
define('UPLOAD_PHOTOS_DIR',       __DIR__ . '/uploads/photos/');
define('UPLOAD_PDF_DIR',          __DIR__ . '/uploads/pdf_public/');
define('UPLOAD_PDF_PRIVATE_DIR',  __DIR__ . '/uploads/pdf_private/');

// ═══════════════════════════════════════════════════════════════
// GOOGLE reCAPTCHA v2 — Usa le stesse chiavi di LINFA o creane di nuove
// ═══════════════════════════════════════════════════════════════
define('RECAPTCHA_SITE_KEY', env('RECAPTCHA_SITE_KEY', ''));
define('RECAPTCHA_SECRET_KEY', env('RECAPTCHA_SECRET_KEY', ''));

// ═══════════════════════════════════════════════════════════════
// EMAIL (SMTP)
// ═══════════════════════════════════════════════════════════════
define('SMTP_HOST', env('SMTP_HOST', ''));
define('SMTP_PORT', (int) env('SMTP_PORT', 587));
// SMTP_SECURE: starttls (default), smtps, or none (local test relay only).
define('SMTP_SECURE', env('SMTP_SECURE', ''));
define('SMTP_USER', env('SMTP_USER', ''));
define('SMTP_PASS', env('SMTP_PASS', ''));
define('SMTP_FROM', env('SMTP_FROM', 'noreply@plasticpull.it'));
define('SMTP_FROM_NAME', env('SMTP_FROM_NAME', 'PlasticPull'));

// ═══════════════════════════════════════════════════════════════
// SICUREZZA — CSRF, Rate Limiting, Headers
// ═══════════════════════════════════════════════════════════════
require_once __DIR__ . '/includes/security.php';
pp_security_headers();

// ═══════════════════════════════════════════════════════════════
// CONNESSIONE PDO — NON MODIFICARE
// ═══════════════════════════════════════════════════════════════
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    if (APP_ENV === 'local') {
        die('Errore di connessione al database: ' . $e->getMessage());
    } else {
        die('Errore interno del server. Riprovare pi&ugrave; tardi.');
    }
}
