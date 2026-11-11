<?php
// SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
// SPDX-License-Identifier: EUPL-1.2

/**
 * Imports the authorities list (enti_pec.csv from civic-evidence/authorities-directory)
 * into the enti_pec table. Command line only:
 *   php database/import_authorities.php path/to/enti_pec.csv [--dry-run]
 *
 * Rows are matched on (nome_ente, tipo_ente, provincia): existing rows are updated,
 * new ones inserted. Rows whose tipo_ente this instance does not support are skipped.
 * Rows added by hand in the admin panel and absent from the file are kept.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config.php';

$file = $argv[1] ?? '';
$dryRun = in_array('--dry-run', $argv, true);
if ($file === '' || !is_readable($file)) {
    fwrite(STDERR, "Usage: php database/import_authorities.php enti_pec.csv [--dry-run]\n");
    exit(1);
}

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

// Supported values of tipo_ente for this instance
$type = $pdo->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'enti_pec' AND COLUMN_NAME = 'tipo_ente'")->fetchColumn();
preg_match_all("/'([^']+)'/", (string) $type, $m);
$allowed = $m[1];

$fh = fopen($file, 'r');
$head = fgetcsv($fh, 0, ',', '"', '');
$need = ['nome_ente', 'tipo_ente', 'provincia', 'pec', 'email_ordinaria'];
if (array_diff($need, $head)) {
    fwrite(STDERR, 'Missing columns: ' . implode(', ', array_diff($need, $head)) . "\n");
    exit(1);
}

$find = $pdo->prepare('SELECT id, pec, email_ordinaria FROM enti_pec WHERE nome_ente = ? AND tipo_ente = ? AND provincia = ? LIMIT 1');
$update = $pdo->prepare('UPDATE enti_pec SET pec = ?, email_ordinaria = ? WHERE id = ?');
$insert = $pdo->prepare('INSERT INTO enti_pec (nome_ente, tipo_ente, provincia, pec, email_ordinaria) VALUES (?, ?, ?, ?, ?)');

$stats = ['inserted' => 0, 'updated' => 0, 'unchanged' => 0, 'skipped' => 0];
$pdo->beginTransaction();
while (($row = fgetcsv($fh, 0, ',', '"', '')) !== false) {
    $r = array_combine($head, $row);
    if (!in_array($r['tipo_ente'], $allowed, true) || $r['pec'] === '') {
        $stats['skipped']++;
        continue;
    }
    $email = $r['email_ordinaria'] !== '' ? $r['email_ordinaria'] : null;
    $find->execute([$r['nome_ente'], $r['tipo_ente'], $r['provincia']]);
    $current = $find->fetch();
    if (!$current) {
        $dryRun || $insert->execute([$r['nome_ente'], $r['tipo_ente'], $r['provincia'], $r['pec'], $email]);
        $stats['inserted']++;
    } elseif ($current['pec'] !== $r['pec'] || $current['email_ordinaria'] !== $email) {
        $dryRun || $update->execute([$r['pec'], $email, $current['id']]);
        $stats['updated']++;
    } else {
        $stats['unchanged']++;
    }
}
$dryRun ? $pdo->rollBack() : $pdo->commit();

foreach ($stats as $k => $v) {
    echo str_pad($k, 10) . $v . "\n";
}
echo $dryRun ? "dry run: no changes written\n" : '';
