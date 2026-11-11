<?php
/**
 * ============================================================
 * LINFA — API Ricerca PEC Enti
 * ============================================================
 * Riceve in GET il nome di un Comune e restituisce:
 * - La PEC del Comune
 * - La PEC della Sovrintendenza competente (stessa provincia)
 *
 * Uso: GET /api/get_pec.php?comune=Roma
 *      GET /api/get_pec.php?comune=Milano
 *
 * Risposta JSON:
 * {
 *   "comune": { "nome_ente": "Comune di Roma", "pec": "..." },
 *   "sovrintendenza": { "nome_ente": "Sovrintendenza ...", "pec": "..." }
 * }
 * ============================================================
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: https://linfa.piantando.it');

require_once __DIR__ . '/config.php';

// Rate limiting: 30 requests per minute per IP
if (!linfa_rate_limit('get_pec', 30, 60)) {
    http_response_code(429);
    echo json_encode(['error' => 'Troppi richieste. Riprova tra un minuto.']);
    exit;
}

// --- Validazione input ---
$comune_input = trim($_GET['comune'] ?? '');

if ($comune_input === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Parametro "comune" obbligatorio.']);
    exit;
}

try {
    // --- 1. Cerca il Comune ---
    // Ricerca flessibile: cerca "Comune di X" oppure match parziale sul nome
    // Normalizza: l'utente potrebbe scrivere "Roma" o "Comune di Roma"
    $comune_clean = $comune_input;

    // Se l'utente ha scritto "Comune di ...", estrai solo il nome
    if (preg_match('/^comune\s+di\s+/i', $comune_clean)) {
        $comune_clean = preg_replace('/^comune\s+di\s+/i', '', $comune_clean);
    }

    $comune_clean = trim($comune_clean);

    // Cerca prima un match esatto su "Comune di X"
    $stmt = $pdo->prepare('
        SELECT id, nome_ente, tipo_ente, provincia, pec, email_ordinaria
        FROM enti_pec
        WHERE tipo_ente = :tipo
          AND (
            nome_ente LIKE :pattern_completo
            OR nome_ente LIKE :pattern_nome
          )
        ORDER BY
            CASE
                WHEN nome_ente LIKE :exact_match THEN 0
                ELSE 1
            END,
            nome_ente ASC
        LIMIT 1
    ');

    $stmt->execute([
        ':tipo'              => 'comune',
        ':pattern_completo'  => '%' . $comune_clean . '%',
        ':pattern_nome'      => '%' . $comune_clean . '%',
        ':exact_match'       => 'Comune di ' . $comune_clean,
    ]);

    $comune_row = $stmt->fetch();

    // --- 2. Se trovato, cerca la Sovrintendenza della stessa provincia ---
    $sovrintendenza_row = null;

    if ($comune_row) {
        $stmt2 = $pdo->prepare('
            SELECT id, nome_ente, tipo_ente, provincia, pec, email_ordinaria
            FROM enti_pec
            WHERE tipo_ente = :tipo AND provincia = :prov
            ORDER BY nome_ente ASC
            LIMIT 1
        ');
        $stmt2->execute([
            ':tipo' => 'sovrintendenza',
            ':prov' => $comune_row['provincia'],
        ]);
        $sovrintendenza_row = $stmt2->fetch();
    }

    // --- 3. Costruisci la risposta ---
    $response = [
        'comune'          => null,
        'sovrintendenza'  => null,
    ];

    if ($comune_row) {
        $response['comune'] = [
            'nome_ente'        => $comune_row['nome_ente'],
            'provincia'        => $comune_row['provincia'],
            'pec'              => $comune_row['pec'],
            'email_ordinaria'  => $comune_row['email_ordinaria'] ?? null,
        ];
    }

    if ($sovrintendenza_row) {
        $response['sovrintendenza'] = [
            'nome_ente'        => $sovrintendenza_row['nome_ente'],
            'provincia'        => $sovrintendenza_row['provincia'],
            'pec'              => $sovrintendenza_row['pec'],
            'email_ordinaria'  => $sovrintendenza_row['email_ordinaria'] ?? null,
        ];
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    if (APP_ENV === 'local') {
        echo json_encode(['error' => 'Errore database: ' . $e->getMessage()]);
    } else {
        echo json_encode(['error' => 'Errore interno.']);
    }
}
