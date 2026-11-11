<?php
/**
 * ============================================================
 * PlasticPull — API: Email conferma al segnalante
 * Invia email di conferma con dettagli della segnalazione.
 * ============================================================
 */

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../lib/phpmailer/PPMailer.php';

if (!pp_rate_limit('send_email_visitor', 20, 300)) {
    http_response_code(429);
    echo json_encode(['error' => 'Too many requests']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$email = trim($input['email'] ?? '');
$token = trim($input['token'] ?? '');

if (!preg_match('/^PP-\d{4}-\d{5}$/', $token)) {
    http_response_code(400);
    echo json_encode(['error' => 'Token non valido']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Email non valida']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT * FROM reports WHERE token = ? LIMIT 1');
    $stmt->execute([$token]);
    $report = $stmt->fetch();

    if (!$report) {
        http_response_code(404);
        echo json_encode(['error' => 'Segnalazione non trovata']);
        exit;
    }

    $tipo_labels = [
        'plastica'    => 'Rifiuti in plastica',
        'ingombranti' => 'Rifiuti ingombranti',
        'edili'       => 'Rifiuti edili/inerti',
        'organici'    => 'Rifiuti organici',
        'pericolosi'  => 'Rifiuti pericolosi',
        'misti'       => 'Rifiuti misti',
        'altro'       => 'Altro'
    ];
    $tipo_label = $tipo_labels[$report['tipo_rifiuto']] ?? $report['tipo_rifiuto'];

    // ── Build HTML email ──
    $html = '<!DOCTYPE html><html lang="it"><head><meta charset="UTF-8"></head><body style="font-family:Arial,sans-serif;line-height:1.6;color:#333;">';
    $html .= '<div style="max-width:600px;margin:0 auto;padding:20px;">';
    $html .= '<div style="background:#54A8C7;color:#fff;padding:20px;text-align:center;border-radius:5px;">';
    $html .= '<h1 style="margin:0;font-size:22px;">PlasticPull</h1>';
    $html .= '<p style="margin:4px 0 0;">Conferma della tua segnalazione</p></div>';

    $html .= '<div style="background:#f9f9f9;padding:20px;margin:20px 0;border-left:4px solid #54A8C7;">';
    $html .= '<p>Grazie per aver segnalato una problematica di rifiuti abbandonati. La tua segnalazione è stata registrata.</p>';
    $html .= '<p><strong style="color:#54A8C7;">Numero pratica:</strong> ' . htmlspecialchars($token) . '</p>';
    $html .= '<p><strong style="color:#54A8C7;">Tipo rifiuti:</strong> ' . htmlspecialchars($tipo_label) . '</p>';
    $html .= '<p><strong style="color:#54A8C7;">Ubicazione:</strong> ' . htmlspecialchars($report['indirizzo'] ?? 'N/D') . '</p>';
    if (!empty($report['note'])) {
        $html .= '<p><strong style="color:#54A8C7;">Note:</strong> ' . nl2br(htmlspecialchars($report['note'])) . '</p>';
    }
    $html .= '<p><strong style="color:#54A8C7;">Data:</strong> ' . date('d/m/Y H:i', strtotime($report['created_at'])) . '</p>';
    $html .= '</div>';

    $html .= '<div style="background:#f0f0f0;padding:15px;border-radius:5px;font-size:12px;margin:15px 0;">';
    $html .= '<strong>Base normativa:</strong> D.Lgs. 152/2006 (Art. 192, 255, 256) — L. 68/2015 (ecoreati).</div>';

    $html .= '<div style="text-align:center;margin:20px 0;font-size:12px;color:#999;border-top:1px solid #ddd;padding-top:16px;">';
    $html .= '<a href="' . BASE_URL . '" style="color:#54A8C7;">PlasticPull</a><br>';
    $html .= 'Questa è un\'email automatica. Non rispondere.</div>';
    $html .= '</div></body></html>';

    $mailer  = new PPMailer();
    $subject = 'Conferma segnalazione PlasticPull – ' . $token;

    if ($mailer->send($email, $subject, $html)) {
        // Log
        try {
            $pdo->prepare('INSERT INTO email_log (report_token, sender_name, sender_cf, recipient_email, recipient_name, source) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$token, $report['nome'] . ' ' . $report['cognome'], $report['codice_fiscale'], $email, $report['nome'], 'report_submit']);
        } catch (\Exception $e) {
            error_log('email_log insert error: ' . $e->getMessage());
        }

        echo json_encode(['success' => true, 'message' => 'Email inviata']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Invio email fallito']);
        error_log('send_email_visitor failed for token: ' . $token);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Errore database']);
    error_log('send_email_visitor DB error: ' . $e->getMessage());
}
