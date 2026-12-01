<?php
// SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
// SPDX-License-Identifier: EUPL-1.2
// Configuration is read from environment variables or from a .env file
// next to this file. Never commit .env. See .env.example.
require_once __DIR__ . '/includes/env.php';
/**
 * ============================================================
 * LINFA — Configurazione Centrale
 * ============================================================
 * ISTRUZIONI PER IL DEPLOY:
 *
 * 1. Copia .env.example in .env e imposta le variabili
 * 2. Carica la cartella Linfa sul tuo server web
 * 3. Importa database/schema.sql nel tuo database MySQL
 * 4. Configura il tuo dominio nel campo BASE_URL
 * ============================================================
 */

// Database
define('DB_HOST', env('DB_HOST', ''));
define('DB_PORT', (int) env('DB_PORT', 3306));
define('DB_NAME', env('DB_NAME', ''));
define('DB_USER', env('DB_USER', ''));
define('DB_PASS', env('DB_PASS', ''));

// ═══════════════════════════════════════════════════════════════
// URL BASE DEL SITO — COMPILARE CON IL TUO DOMINIO
// ═══════════════════════════════════════════════════════════════
define('BASE_URL', env('BASE_URL', 'http://localhost:8080/'));

// ═══════════════════════════════════════════════════════════════
// INSTANCE IDENTITY (operator, contacts). Defaults: Piantando instance.
// ═══════════════════════════════════════════════════════════════
define('OPERATOR_NAME', env('OPERATOR_NAME', 'Gestore non configurato'));
define('OPERATOR_URL', env('OPERATOR_URL', 'https://example.org'));
define('CONTACT_EMAIL', env('CONTACT_EMAIL', 'contact@example.org'));
define('PRIVACY_EMAIL', env('PRIVACY_EMAIL', 'privacy@example.org'));
// Optional internal copy of every dossier sent to an authority (empty = none).
define('ARCHIVE_BCC_EMAIL', env('ARCHIVE_BCC_EMAIL', ''));

// ═══════════════════════════════════════════════════════════════
// AMBIENTE
// ═══════════════════════════════════════════════════════════════
define('APP_ENV', env('APP_ENV', 'production'));

// Status of a new report: 'approved' publishes it at once, 'pending' keeps it
// hidden until it is approved in the admin area.
define('REPORT_INITIAL_STATUS', env('REPORT_INITIAL_STATUS', 'approved') === 'pending' ? 'pending' : 'approved');

// Time zone used by PHP and, below, by the database session, so that dates
// written by the application and by NOW() agree whatever the server default is.
define('APP_TIMEZONE', env('APP_TIMEZONE', 'Europe/Rome'));
if (!@date_default_timezone_set(APP_TIMEZONE)) {
    date_default_timezone_set('UTC');
}

// ═══════════════════════════════════════════════════════════════
// PASSWORD ADMIN — CAMBIARE IN PRODUZIONE!
// ═══════════════════════════════════════════════════════════════
define('ADMIN_PASSWORD', env('ADMIN_PASSWORD', ''));
// Accesso di riserva facoltativo all'area di amministrazione. Vuoto = disattivato:
// l'accesso passa solo dalla tabella admin_users, con password cifrata.

// ═══════════════════════════════════════════════════════════════
// PERCORSI UPLOAD
// ═══════════════════════════════════════════════════════════════
define('UPLOAD_PHOTOS_DIR',       __DIR__ . '/uploads/photos/');
define('UPLOAD_PDF_DIR',          __DIR__ . '/uploads/pdf_public/');
define('UPLOAD_PDF_PRIVATE_DIR',  __DIR__ . '/uploads/pdf_private/');

// ═══════════════════════════════════════════════════════════════
// ANTI-SPAM (ALTCHA, self-hosted). Empty key disables the check.
// Generate with: php -r "echo bin2hex(random_bytes(32));"
// ═══════════════════════════════════════════════════════════════
define('ALTCHA_HMAC_KEY', env('ALTCHA_HMAC_KEY', ''));

// ═══════════════════════════════════════════════════════════════
// MAP AND GEOCODING SERVICES (respect the usage policy of each service)
// ═══════════════════════════════════════════════════════════════
define('MAP_TILE_URL', env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'));
define('MAP_TILE_ATTRIBUTION', env('MAP_TILE_ATTRIBUTION', '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'));
define('GEOCODER_URL', rtrim(env('GEOCODER_URL', 'https://nominatim.openstreetmap.org'), '/'));
define('GEOCODER_FALLBACK_URL', rtrim(env('GEOCODER_FALLBACK_URL', 'https://photon.komoot.io'), '/'));
// Geocoder used by the server (municipality of a report). Same service as the browser unless set.
define('GEOCODER_SERVER_URL', rtrim(env('GEOCODER_SERVER_URL', GEOCODER_URL), '/'));

// ═══════════════════════════════════════════════════════════════
// EMAIL (SMTP) — Compilare per abilitare l'invio email
// ═══════════════════════════════════════════════════════════════
// 21/09/2026: invio solo via SMTP autenticato Brevo (OVH blocca mail() non autenticata)
// Per PHPMailer: scarica i file in lib/phpmailer/ (vedi README)
define('SMTP_HOST', env('SMTP_HOST', ''));
define('SMTP_PORT', (int) env('SMTP_PORT', 587));
// SMTP_SECURE: starttls (default), smtps, or none (local test relay only).
define('SMTP_SECURE', env('SMTP_SECURE', ''));
define('SMTP_USER', env('SMTP_USER', ''));
define('SMTP_PASS', env('SMTP_PASS', ''));
define('SMTP_FROM', env('SMTP_FROM', ''));
define('SMTP_FROM_NAME', env('SMTP_FROM_NAME', 'LINFA'));

// ═══════════════════════════════════════════════════════════════
// SICUREZZA — CSRF, Rate Limiting, Headers
// ═══════════════════════════════════════════════════════════════
require_once __DIR__ . '/includes/security.php';
linfa_security_headers();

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
    $pdo->exec('SET time_zone = ' . $pdo->quote(date('P')));
} catch (PDOException $e) {
    if (APP_ENV === 'local') {
        die('Errore di connessione al database: ' . $e->getMessage());
    } else {
        die('Errore interno del server. Riprovare pi&ugrave; tardi.');
    }
}
