<?php
/**
 * ============================================================
 * PlasticPull — API: Email al Comune
 * Invia la segnalazione approvata al Comune competente via PEC/email.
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

if (!pp_rate_limit('send_email_comune', 20, 300)) {
    http_response_code(429);
    echo json_encode(['error' => 'Too many requests']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$token      = trim($input['token'] ?? '');
$manageKey  = (string) ($input['manage_key'] ?? '');
$nome_ente  = trim($input['nome_comune'] ?? $input['nome_ente'] ?? '');
$email_dest = trim($input['email_comune'] ?? '');

if (!preg_match('/^PP-\d{4}-\d{5}$/', $token)) {
    http_response_code(400);
    echo json_encode(['error' => 'Token non valido']);
    exit;
}

try {
    // Fetch report
    $stmt = $pdo->prepare('SELECT * FROM reports WHERE token = ? AND status = ? LIMIT 1');
    $stmt->execute([$token, 'approved']);
    $report = $stmt->fetch();

    if (!$report) {
        http_response_code(404);
        echo json_encode(['error' => 'Segnalazione non trovata o non approvata']);
        exit;
    }

    // Solo chi ha creato la segnalazione possiede la chiave di gestione.
    if (empty($report['manage_key_hash']) || !hash_equals($report['manage_key_hash'], hash('sha256', $manageKey))) {
        http_response_code(403);
        echo json_encode(['error' => 'Non autorizzato']);
        exit;
    }

    // Resolve recipient: use provided email_comune, or look up by nome_ente, or by address geocode
    $recipient = null;
    $ente_name = '';

    // Il destinatario deve essere un ente presente nell'elenco: nessun indirizzo libero.
    if ($email_dest && filter_var($email_dest, FILTER_VALIDATE_EMAIL)) {
        $stmtE = $pdo->prepare('SELECT nome_ente FROM enti_pec WHERE email_ordinaria = ? OR pec = ? LIMIT 1');
        $stmtE->execute([$email_dest, $email_dest]);
        $found = $stmtE->fetchColumn();
        if ($found) {
            $recipient = $email_dest;
            $ente_name = $found;
        }
    }

    if (!$recipient && $nome_ente) {
        $stmt2 = $pdo->prepare("SELECT nome_ente, pec, email_ordinaria FROM enti_pec WHERE tipo_ente = 'comune' AND LOWER(nome_ente) = LOWER(?) LIMIT 1");
        $stmt2->execute([$nome_ente]);
        $ente = $stmt2->fetch();
        if ($ente) {
            $recipient = $ente['pec'] ?: $ente['email_ordinaria'];
            $ente_name = $ente['nome_ente'];
        }
    }

    if (!$recipient) {
        http_response_code(400);
        echo json_encode(['error' => 'Nessun contatto trovato per il Comune']);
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
    $html .= '<div style="max-width:700px;margin:0 auto;padding:20px;">';

    $html .= '<div style="background:#2f748e;color:#fff;padding:20px;text-align:center;border-radius:5px;">';
    $html .= '<h1 style="margin:0;font-size:22px;">PlasticPull</h1>';
    $html .= '<p style="margin:4px 0 0;">Segnalazione rifiuti abbandonati</p></div>';

    $html .= '<div style="background:#fff3cd;border:1px solid #ffc107;padding:15px;margin:20px 0;border-radius:5px;color:#856404;">';
    $html .= '<strong>Segnalazione ufficiale:</strong> Questo comunicato contiene una segnalazione civica di rifiuti abbandonati conforme al D.Lgs. 152/2006.</div>';

    $html .= '<div style="background:#f9f9f9;padding:20px;margin:20px 0;border-left:4px solid #2f748e;">';
    $html .= '<h2 style="color:#2f748e;font-size:16px;margin-top:0;">Informazioni Segnalazione</h2>';
    $html .= '<p><strong style="color:#2f748e;">N. pratica:</strong> ' . htmlspecialchars($token) . '</p>';
    $html .= '<p><strong style="color:#2f748e;">Data:</strong> ' . date('d/m/Y H:i:s', strtotime($report['created_at'])) . '</p>';
    $html .= '<p><strong style="color:#2f748e;">Tipo rifiuti:</strong> ' . htmlspecialchars($tipo_label) . '</p>';
    $html .= '<p><strong style="color:#2f748e;">Ubicazione:</strong> ' . htmlspecialchars($report['indirizzo'] ?: 'Lat ' . $report['lat'] . ', Lng ' . $report['lng']) . '</p>';
    if (!empty($report['note'])) {
        $html .= '<p><strong style="color:#2f748e;">Descrizione:</strong> ' . nl2br(htmlspecialchars($report['note'])) . '</p>';
    }
    $photos = $report['photo_paths'] ? json_decode($report['photo_paths'], true) : [];
    if ($photos) {
        $html .= '<p><strong style="color:#2f748e;">Documentazione fotografica:</strong> ' . count($photos) . ' foto allegate</p>';
    }
    $html .= '</div>';

    $html .= '<div style="background:#f0f0f0;padding:15px;border-radius:5px;font-size:12px;margin:15px 0;">';
    $html .= '<strong>Base normativa:</strong><br>';
    $html .= 'D.Lgs. 152/2006: Art. 192 (obblighi gestione rifiuti), Art. 255-256 (rifiuti abbandonati, bonifica).<br>';
    $html .= 'L. 68/2015: Disposizioni in materia di delitti contro l\'ambiente (ecoreati).<br>';
    $html .= '<em>Il Comune è tenuto ad adottare le misure necessarie per la rimozione e lo smaltimento.</em></div>';

    $html .= '<div style="text-align:center;margin:20px 0;">';
    $html .= '<a href="' . BASE_URL . '" style="display:inline-block;background:#2f748e;color:#fff;padding:12px 30px;text-decoration:none;border-radius:5px;">Portale PlasticPull</a></div>';

    $html .= '<div style="text-align:center;font-size:11px;color:#999;border-top:1px solid #ddd;padding-top:16px;margin-top:20px;">';
    $html .= '<a href="' . BASE_URL . '" style="color:#2f748e;">PlasticPull</a><br>';
    $html .= 'Comunicato automatico. &copy; ' . date('Y') . ' PlasticPull.</div>';

    $html .= '</div></body></html>';

    // Send
    $mailer  = new PPMailer();
    $subject = '[PlasticPull] Segnalazione Rifiuti Abbandonati – ' . $token;

    if ($mailer->send($recipient, $subject, $html)) {
        // Log
        try {
            $pdo->prepare('INSERT INTO email_log (report_token, sender_name, sender_cf, recipient_email, recipient_name, source) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$token, $report['nome'] . ' ' . $report['cognome'], $report['codice_fiscale'], $recipient, $ente_name, 'visitor_form']);
        } catch (\Exception $e) {
            error_log('email_log insert error: ' . $e->getMessage());
        }

        echo json_encode(['success' => true, 'message' => 'Email inviata al Comune', 'recipient' => $recipient]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Invio email fallito']);
        error_log('send_email_comune failed: token=' . $token . ' to=' . $recipient);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Errore database']);
    error_log('send_email_comune DB error: ' . $e->getMessage());
}
