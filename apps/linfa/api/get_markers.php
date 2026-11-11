<?php
/**
 * ============================================================
 * LINFA — API Marker per la mappa
 * Restituisce un JSON con le segnalazioni approvate
 * ============================================================
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: https://linfa.piantando.it');

require_once __DIR__ . '/config.php';

// Rate limiting: 30 requests per minute per IP
if (!linfa_rate_limit('get_markers', 30, 60)) {
    http_response_code(429);
    echo json_encode(['error' => 'Troppi richieste. Riprova tra un minuto.']);
    exit;
}

try {
    $stmt = $pdo->prepare('
        SELECT id, token, lat, lng, indirizzo, tipo_danno, note, photo_paths, public_pdf_path, created_at
        FROM reports
        WHERE status = :status AND (expires_at IS NULL OR expires_at > NOW())
        ORDER BY created_at DESC
    ');
    $stmt->execute([':status' => 'approved']);
    $reports = $stmt->fetchAll();

    $output = [];
    foreach ($reports as $row) {
        $photos = json_decode($row['photo_paths'], true);
        if (!is_array($photos)) $photos = [];

        $output[] = [
            'id'              => (int) $row['id'],
            'token'           => $row['token'] ?? '',
            'lat'             => $row['lat'],
            'lng'             => $row['lng'],
            'indirizzo'       => $row['indirizzo'],
            'tipo_danno'      => $row['tipo_danno'],
            'note'            => $row['note'],
            'photos'          => $photos,
            'public_pdf_path' => $row['public_pdf_path'],
            'created_at'      => date('d/m/Y H:i', strtotime($row['created_at'])),
        ];
    }

    echo json_encode($output, JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    if (APP_ENV === 'local') {
        echo json_encode(['error' => 'Errore database: ' . $e->getMessage()]);
    } else {
        echo json_encode(['error' => 'Errore interno.']);
    }
}
