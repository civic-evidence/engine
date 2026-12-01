<?php
/**
 * ============================================================
 * LINFA — Invio email al Comune
 * ============================================================
 * POST con JSON body:
 *   token             — token della segnalazione (LINFA-YYYY-NNNNN)
 *   manage_key        — chiave restituita al segnalante da process_report.php
 *   email_utente      — email del segnalante (sarà in CC)
 *   email_comune      — email ordinaria del comune (destinatario)
 *   nome_comune       — nome del comune (es. "Comune di Roma")
 * ============================================================
 */

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Metodo non consentito.']);
    exit;
}

require_once __DIR__ . '/config.php';

// Rate limiting: max 3 email per IP ogni 15 minuti
if (!linfa_rate_limit('send_email_comune', 3, 900)) {
    http_response_code(429);
    echo json_encode(['error' => 'Troppi invii. Attendi qualche minuto prima di riprovare.']);
    exit;
}

// Leggi input (accetta sia JSON che form-encoded)
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (strpos($contentType, 'application/json') !== false) {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
} else {
    $input = $_POST;
}

$token        = trim($input['token'] ?? '');
$manageKey    = (string) ($input['manage_key'] ?? '');
$emailUtente  = trim($input['email_utente'] ?? '');
$emailComune  = trim($input['email_comune'] ?? '');
$nomeComune   = trim($input['nome_comune'] ?? '');

// Validazione
$errori = [];
if (!preg_match('/^LINFA-\d{4}-\d{5}$/', $token)) $errori[] = 'Token non valido.';
if (!preg_match('/^[0-9a-f]{32}$/', $manageKey)) $errori[] = 'Chiave di gestione mancante.';
if (!filter_var($emailComune, FILTER_VALIDATE_EMAIL)) $errori[] = 'Email comune non valida.';

if (!empty($errori)) {
    http_response_code(400);
    echo json_encode(['error' => implode(' ', $errori)]);
    exit;
}

// Cerca la segnalazione nel DB
try {
    $stmt = $pdo->prepare("
        SELECT token, manage_key_hash, email, nome, cognome, codice_fiscale, lat, lng, indirizzo, tipo_danno, note, comune, provincia_sigla,
               photo_paths, private_pdf_path, created_at
        FROM reports
        WHERE token = ? AND status = 'approved'
        LIMIT 1
    ");
    $stmt->execute([$token]);
    $report = $stmt->fetch();
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Errore interno.']);
    exit;
}

if (!$report) {
    http_response_code(404);
    echo json_encode(['error' => 'Segnalazione non trovata.']);
    exit;
}

// Solo chi ha creato la segnalazione possiede la chiave di gestione.
if (empty($report['manage_key_hash']) || !hash_equals($report['manage_key_hash'], hash('sha256', $manageKey))) {
    http_response_code(403);
    echo json_encode(['error' => 'Non autorizzato.']);
    exit;
}

// Recipient: the municipality of the report, at its ordinary email address.
// No free address, and no certified mailbox (PEC): a PEC can refuse ordinary
// email without any notice to the sender.
require_once __DIR__ . '/../includes/enti.php';
$ente = linfa_find_report_comune($pdo, $report);
if (!$ente || empty($ente['email_ordinaria']) || strcasecmp($ente['email_ordinaria'], $emailComune) !== 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Il destinatario non corrisponde all\'indirizzo email ordinario del Comune della segnalazione.']);
    exit;
}
$emailComune = $ente['email_ordinaria'];
$nomeComune = $ente['nome_ente'];

// Copia e mittente: l'email registrata con la segnalazione.
$emailUtente = (string) ($report['email'] ?? '');
if (!filter_var($emailUtente, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'La segnalazione non ha un indirizzo email del segnalante.']);
    exit;
}

// Controlla limite email per questa segnalazione
$maxEmails = (int) linfa_get_setting($pdo, 'max_emails_per_report', 10);
try {
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM email_log WHERE report_token = ?");
    $stmtCount->execute([$token]);
    $emailCount = (int) $stmtCount->fetchColumn();
    if ($emailCount >= $maxEmails) {
        http_response_code(429);
        echo json_encode(['error' => "Limite raggiunto: sono già state inviate $emailCount email per questa segnalazione."]);
        exit;
    }
} catch (Exception $e) {
    error_log('LINFA email_log check error: ' . $e->getMessage());
}

$tipi_label = ['taglio' => 'Taglio abusivo', 'capitozzatura' => 'Capitozzatura', 'altro' => 'Altro danno'];
$tipoLabel = $tipi_label[$report['tipo_danno']] ?? $report['tipo_danno'];
$dataFormatted = date('d/m/Y', strtotime($report['created_at']));
$publicUrl = BASE_URL . urlencode($report['token']);
$nomeCompleto = $report['nome'] . ' ' . $report['cognome'];

// Componi email formale
$oggetto = 'Segnalazione danno al patrimonio arboreo — ' . $report['token'] . ' — ' . $report['indirizzo'];

$htmlEmail = '<!DOCTYPE html><html><head><meta charset="utf-8"></head>'
    . '<body style="font-family:Georgia,serif;max-width:700px;margin:0 auto;color:#222;line-height:1.7;font-size:15px;">'
    . '<div style="padding:24px;">'
    . '<p style="text-align:right;color:#666;font-size:13px;">' . $dataFormatted . '</p>'
    . '<p><strong>Spett.le ' . htmlspecialchars($nomeComune) . '</strong></p>'
    . '<p><strong>Oggetto:</strong> Segnalazione di danno al patrimonio arboreo urbano — ' . htmlspecialchars($tipoLabel) . '</p>'
    . '<p>Il/La sottoscritto/a <strong>' . htmlspecialchars($nomeCompleto) . '</strong>, '
    . 'C.F. <strong>' . htmlspecialchars($report['codice_fiscale']) . '</strong>, '
    . 'con la presente segnala un danno al patrimonio arboreo urbano come di seguito descritto.</p>'
    . '<table style="width:100%;border-collapse:collapse;margin:16px 0;font-size:14px;">'
    . '<tr style="background:#f8f9fa;"><td style="padding:8px 12px;font-weight:bold;border:1px solid #dee2e6;width:160px;">Token segnalazione</td>'
    . '<td style="padding:8px 12px;border:1px solid #dee2e6;font-family:monospace;">' . htmlspecialchars($report['token']) . '</td></tr>'
    . '<tr><td style="padding:8px 12px;font-weight:bold;border:1px solid #dee2e6;">Tipo di danno</td>'
    . '<td style="padding:8px 12px;border:1px solid #dee2e6;">' . htmlspecialchars($tipoLabel) . '</td></tr>'
    . '<tr style="background:#f8f9fa;"><td style="padding:8px 12px;font-weight:bold;border:1px solid #dee2e6;">Indirizzo</td>'
    . '<td style="padding:8px 12px;border:1px solid #dee2e6;">' . htmlspecialchars($report['indirizzo']) . '</td></tr>'
    . '<tr><td style="padding:8px 12px;font-weight:bold;border:1px solid #dee2e6;">Coordinate GPS</td>'
    . '<td style="padding:8px 12px;border:1px solid #dee2e6;">' . htmlspecialchars($report['lat']) . ', ' . htmlspecialchars($report['lng']) . '</td></tr>'
    . '<tr style="background:#f8f9fa;"><td style="padding:8px 12px;font-weight:bold;border:1px solid #dee2e6;">Data segnalazione</td>'
    . '<td style="padding:8px 12px;border:1px solid #dee2e6;">' . $dataFormatted . '</td></tr>'
    . '</table>';

if ($report['note']) {
    $htmlEmail .= '<p><strong>Descrizione:</strong> ' . nl2br(htmlspecialchars($report['note'])) . '</p>';
}

$htmlEmail .= '<p>Si fa presente che tale danno potrebbe configurare una violazione delle seguenti norme:</p>'
    . '<ul style="font-size:14px;color:#444;">'
    . '<li>Art. 635 del Codice Penale (danneggiamento)</li>'
    . '<li>D.Lgs. 42/2004, artt. 134 e 146 (Codice dei Beni Culturali e del Paesaggio)</li>'
    . '<li>Legge 10/2013 (Norme per lo sviluppo degli spazi verdi urbani)</li>'
    . '<li>D.M. 10 marzo 2020 — Criteri Ambientali Minimi (CAM)</li>'
    . '</ul>'
    . '<p>Si chiede pertanto a codesto Ente di voler disporre gli opportuni accertamenti e di adottare i provvedimenti '
    . 'necessari a tutela del patrimonio arboreo, ai sensi della normativa vigente e della Legge 241/1990 sul procedimento amministrativo.</p>'
    . '<p>Il dossier completo con documentazione fotografica e geolocalizzazione è consultabile al seguente link:<br>'
    . '<a href="' . htmlspecialchars($publicUrl) . '" style="color:#057777;">' . htmlspecialchars($publicUrl) . '</a></p>'
    . '<p>In attesa di cortese riscontro, si porgono distinti saluti.</p>'
    . '<p style="margin-top:24px;"><strong>' . htmlspecialchars($nomeCompleto) . '</strong><br>'
    . '<span style="font-size:13px;color:#666;">Email: ' . htmlspecialchars($emailUtente) . '</span></p>'
    . '<hr style="border:none;border-top:1px solid #e0e0e0;margin:24px 0;">'
    . '<p style="font-size:11px;color:#999;">Questa segnalazione è stata generata tramite '
    . '<a href="' . htmlspecialchars(BASE_URL) . '" style="color:#057777;">LINFA</a>, '
    . 'piattaforma civica per la tutela del verde urbano promossa da Piantando Società Benefit.</p>'
    . '</div></body></html>';

// Invio email
try {
    require_once __DIR__ . '/../lib/phpmailer/LinfaMailer.php';
    $mailer = new LinfaMailer();

    // Il PDF privato come allegato
    $pdfPath = __DIR__ . '/../' . $report['private_pdf_path'];
    $pdfName = 'LINFA_dossier_' . $report['token'] . '.pdf';

    $sent = $mailer->sendWithCc(
        $emailComune,
        $emailUtente,
        $oggetto,
        $htmlEmail,
        file_exists($pdfPath) ? $pdfPath : null,
        file_exists($pdfPath) ? $pdfName : null,
        $emailUtente,         // From: l'email dell'utente
        $nomeCompleto,        // From name: nome e cognome dell'utente
        ARCHIVE_BCC_EMAIL ?: null  // BCC: copia interna facoltativa
    );

    if ($sent) {
        // Logga l'invio
        try {
            $pdo->prepare("INSERT INTO email_log (report_token, sender_name, sender_cf, recipient_email, recipient_name, source) VALUES (?, ?, ?, ?, ?, 'report_submit')")
                ->execute([$token, $nomeCompleto, $report['codice_fiscale'], $emailComune, $nomeComune]);
        } catch (Exception $e) {
            error_log('LINFA email_log insert error: ' . $e->getMessage());
        }
        echo json_encode(['success' => true, 'message' => 'Email inviata con successo a ' . $emailComune . ' (CC: ' . $emailUtente . ').']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Invio email fallito. Controlla i log del server.']);
    }
} catch (Exception $e) {
    error_log('LINFA send_email_comune error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Errore nell\'invio email.']);
}
