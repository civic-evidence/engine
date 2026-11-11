<?php
/**
 * ============================================================
 * PlasticPull — API: Get Markers
 * Returns approved waste reports as JSON for the Leaflet map.
 * ============================================================
 */

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/config.php';          // loads config.php → $pdo, security.php

if (!pp_rate_limit('get_markers', 60, 60)) {
    http_response_code(429);
    echo json_encode(['error' => 'Too many requests']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT id, token, lat, lng, indirizzo, tipo_rifiuto, note,
               photo_paths, public_pdf_path, created_at
        FROM reports
        WHERE status = 'approved'
          AND (expires_at IS NULL OR expires_at > NOW())
        ORDER BY created_at DESC
    ");
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $markers = [];
    foreach ($rows as $r) {
        $markers[] = [
            'id'            => (int)$r['id'],
            'token'         => $r['token'],
            'lat'           => (float)$r['lat'],
            'lng'           => (float)$r['lng'],
            'indirizzo'     => $r['indirizzo'],
            'tipo_rifiuto'  => $r['tipo_rifiuto'],
            'note'          => $r['note'],
            'photo_paths'   => $r['photo_paths'] ? json_decode($r['photo_paths'], true) : [],
            'public_pdf_path' => $r['public_pdf_path'],
            'created_at'    => $r['created_at']
        ];
    }

    echo json_encode([
        'success' => true,
        'count'   => count($markers),
        'markers' => $markers
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Query failed']);
    error_log('get_markers error: ' . $e->getMessage());
}
