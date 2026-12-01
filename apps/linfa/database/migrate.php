<?php
// SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
// SPDX-License-Identifier: EUPL-1.2

/**
 * Applies the database files in order and records them in schema_migrations.
 * Usage (command line only):  php database/migrate.php [--dry-run]
 *
 * Safe on a new database and on an existing one: files already recorded are
 * skipped; inside a file, changes already present (table, column or index
 * that exists) are skipped, so a database updated by hand is brought in line
 * without errors. Works on MySQL 8 and MariaDB 10.5+.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config.php';

$files = [
    'schema.sql',
    'schema_pec.sql',
    'migrate_v3.sql',
    'migration_v4_email_log.sql',
    'migration_v5_expiry_stats.sql',
    'migration_v6_admin_users.sql',
    'migration_v7_luogo.sql',
    'migration_v9_manage_key.sql',
    'migration_v10_admin_password_reset.sql',
];

// Errors meaning "already applied": table exists, duplicate column, duplicate key name, duplicate foreign key
const ALREADY_APPLIED = [1050, 1060, 1061, 1826];

$dryRun = in_array('--dry-run', $argv, true);
$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
    file VARCHAR(190) NOT NULL PRIMARY KEY,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
$done = $pdo->query('SELECT file FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);

$status = 0;
foreach ($files as $file) {
    if (in_array($file, $done, true)) {
        echo "skip     $file (already recorded)\n";
        continue;
    }
    $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents(__DIR__ . '/' . $file));
    $statements = array_filter(array_map('trim', preg_split('/;\s*$/m', $sql)));
    $skipped = 0;
    foreach ($statements as $statement) {
        if ($dryRun) {
            continue;
        }
        try {
            $pdo->exec($statement);
        } catch (PDOException $e) {
            $code = (int) ($e->errorInfo[1] ?? 0);
            if (in_array($code, ALREADY_APPLIED, true)) {
                $skipped++;
                continue;
            }
            fwrite(STDERR, "error    $file: " . $e->getMessage() . "\n");
            $status = 1;
            break 2;
        }
    }
    if (!$dryRun) {
        $pdo->prepare('INSERT INTO schema_migrations (file) VALUES (?)')->execute([$file]);
    }
    printf("%s  %s (%d statements, %d already present)\n", $dryRun ? 'pending ' : 'applied ', $file, count($statements), $skipped);
}
exit($status);
