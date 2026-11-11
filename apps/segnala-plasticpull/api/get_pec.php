<?php
/**
 * ============================================================
 * PlasticPull — API: Get PEC per Comune
 * Returns PEC / email contact for a specific comune.
 * ============================================================
 */

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/config.php';

if (!pp_rate_limit('get_pec', 60, 60)) {
    http_response_code(429);
    echo json_encode(['error' => 'Too many requests']);
    exit;
}

$nome_ente = trim($_GET['nome_ente'] ?? '');
if (!$nome_ente || strlen($nome_ente) < 2) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing or invalid nome_ente parameter']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT id, nome_ente, provincia, pec, email_ordinaria
        FROM enti_pec
        WHERE tipo_ente = 'comune'
          AND LOWER(nome_ente) = LOWER(?)
        LIMIT 1
    ");
    $stmt->execute([$nome_ente]);
    $row = $stmt->fetch();

    if (!$row) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Comune not found']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'comune'  => [
            'nome_ente'        => $row['nome_ente'],
            'provincia'        => $row['provincia'],
            'pec'              => $row['pec'],
            'email_ordinaria'  => $row['email_ordinaria']
        ]
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Query failed']);
    error_log('get_pec error: ' . $e->getMessage());
}
