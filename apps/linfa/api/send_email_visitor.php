<?php
/**
 * ============================================================
 * LINFA — Invio email al Comune da parte di un visitatore
 * ============================================================
 * POST con form-encoded o JSON body:
 *   token             — token della segnalazione (LINFA-YYYY-NNNNN)
 *   nome              — nome del visitatore
 *   cognome           — cognome del visitatore
 *   codice_fiscale    — CF del visitatore
 *   g-recaptcha-response — reCAPTCHA token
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
if (!linfa_rate_limit('send_email_visitor', 3, 900)) {
    http_response_code(429);
    echo json_encode(['error' => 'Troppi invii. Attendi qualche minuto prima di riprovare.']);
    exit;
}

// Leggi input
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (strpos($contentType, 'application/json') !== false) {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
} else {
    $input = $_POST;
}

$token     = trim($input['token'] ?? '');
$nome      = trim($input['nome'] ?? '');
$cognome   = trim($input['cognome'] ?? '');
$email     = trim($input['email'] ?? '');
$cf        = strtoupper(trim($input['codice_fiscale'] ?? ''));
$captcha   = $input['g-recaptcha-response'] ?? '';

// Validazione
$errori = [];
if (!preg_match('/^LINFA-\d{4}-\d{5}$/', $token)) $errori[] = 'Token non valido.';
if (mb_strlen($nome) < 2)    $errori[] = 'Nome troppo corto.';
if (mb_strlen($cognome) < 2) $errori[] = 'Cognome troppo corto.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errori[] = 'Email non valida.';
if (!preg_match('/^[A-Z]{6}\d{2}[A-Z]\d{2}[A-Z]\d{3}[A-Z]$/i', $cf)) $errori[] = 'Codice fiscale non valido.';
if (!$captcha) $errori[] = 'Completa il captcha.';

if (!empty($errori)) {
    http_response_code(400);
    echo json_encode(['error' => implode(' ', $errori)]);
    exit;
}

// Verifica reCAPTCHA
$recaptchaUrl = 'https://www.google.com/recaptcha/api/siteverify';
$recaptchaData = [
    'secret'   => RECAPTCHA_SECRET_KEY,
    'response' => $captcha,
    'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
];
$recaptchaCtx = stream_context_create([
    'http' => [
        'method'  => 'POST',
        'header'  => 'Content-Type: application/x-www-form-urlencoded',
        'content' => http_build_query($recaptchaData),
        'timeout' => 10,
    ]
]);
$recaptchaResult = @file_get_contents($recaptchaUrl, false, $recaptchaCtx);
$recaptchaJson = $recaptchaResult ? json_decode($recaptchaResult, true) : [];
if (empty($recaptchaJson['success'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Verifica captcha fallita. Riprova.']);
    exit;
}

// Cerca la segnalazione nel DB
try {
    $stmt = $pdo->prepare("
        SELECT token, lat, lng, indirizzo, tipo_danno, note,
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

// Controlla limite email per questa segnalazione
$maxEmails = (int) linfa_get_setting($pdo, 'max_emails_per_report', 10);
try {
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM email_log WHERE report_token = ?");
    $stmtCount->execute([$token]);
    $emailCount = (int) $stmtCount->fetchColumn();
    if ($emailCount >= $maxEmails) {
        http_response_code(429);
        echo json_encode(['error' => "Limite raggiunto: sono già state inviate $emailCount email per questa segnalazione (massimo $maxEmails)."]);
        exit;
    }
} catch (Exception $e) {
    // Se la tabella non esiste ancora, ignora il controllo
    error_log('LINFA email_log check error: ' . $e->getMessage());
}

// Trova il comune tramite reverse geocoding (stessa logica di segnalazione.php)
$comuneNome = '';
$pecComune = null;
try {
    $nominatimUrl = 'https://nominatim.openstreetmap.org/reverse?format=json'
        . '&lat=' . urlencode($report['lat'])
        . '&lon=' . urlencode($report['lng'])
        . '&zoom=10&addressdetails=1&accept-language=it';
    $ctx = stream_context_create(['http' => ['header' => "User-Agent: LINFA-CivicTech/1.0\r\n", 'timeout' => 5]]);
    $geoJson = @file_get_contents($nominatimUrl, false, $ctx);
    if ($geoJson) {
        $geoData = json_decode($geoJson, true);
        if (isset($geoData['address'])) {
            $addr = $geoData['address'];
            $comuneNome = $addr['city'] ?? $addr['town'] ?? $addr['village'] ?? $addr['municipality'] ?? '';
        }
    }
    if (!$comuneNome) {
        $parti = array_map('trim', explode(',', $report['indirizzo']));
        if (count($parti) >= 2) $comuneNome = $parti[1];
    }
    if ($comuneNome) {
        $stmtPec = $pdo->prepare("
            SELECT nome_ente, pec, email_ordinaria, provincia
            FROM enti_pec
            WHERE tipo_ente = 'comune'
              AND (nome_ente LIKE ? OR nome_ente LIKE ?)
            ORDER BY CASE WHEN nome_ente LIKE ? THEN 0 ELSE 1 END, nome_ente ASC
            LIMIT 1
        ");
        $likeExact = 'Comune di ' . $comuneNome;
        $likePartial = '%' . $comuneNome . '%';
        $stmtPec->execute([$likeExact, $likePartial, $likeExact]);
        $pecComune = $stmtPec->fetch();
    }
} catch (Exception $e) {
    error_log('LINFA visitor email PEC lookup error: ' . $e->getMessage());
}

if (!$pecComune || empty($pecComune['email_ordinaria'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Email del comune non disponibile per questa segnalazione.']);
    exit;
}

$emailComune = $pecComune['email_ordinaria'];
$nomeComune  = $pecComune['nome_ente'];

$tipi_label = ['taglio' => 'Taglio abusivo', 'capitozzatura' => 'Capitozzatura', 'altro' => 'Altro danno'];
$tipoLabel = $tipi_label[$report['tipo_danno']] ?? $report['tipo_danno'];
$dataFormatted = date('d/m/Y', strtotime($report['created_at']));
$publicUrl = BASE_URL . urlencode($report['token']);
$nomeCompleto = $nome . ' ' . $cognome;

// Componi email formale
$oggetto = 'Segnalazione danno al patrimonio arboreo — ' . $report['token'] . ' — ' . $report['indirizzo'];

$htmlEmail = '<!DOCTYPE html><html><head><meta charset="utf-8"></head>'
    . '<body style="font-family:Georgia,serif;max-width:700px;margin:0 auto;color:#222;line-height:1.7;font-size:15px;">'
    . '<div style="padding:24px;">'
    . '<p style="text-align:right;color:#666;font-size:13px;">' . $dataFormatted . '</p>'
    . '<p><strong>Spett.le ' . htmlspecialchars($nomeComune) . '</strong></p>'
    . '<p><strong>Oggetto:</strong> Segnalazione di danno al patrimonio arboreo urbano — ' . htmlspecialchars($tipoLabel) . '</p>'
    . '<p>Il/La sottoscritto/a <strong>' . htmlspecialchars($nomeCompleto) . '</strong>, '
    . 'C.F. <strong>' . htmlspecialchars($cf) . '</strong>, '
    . 'con la presente segnala di aver constatato un danno al patrimonio arboreo urbano come di seguito descritto.</p>'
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
    . '<li><strong>Art. 9 della Costituzione</strong> — Tutela dell\'ambiente, della biodiversit&agrave; e degli ecosistemi</li>'
    . '<li><strong>Art. 635 del Codice Penale</strong> — Danneggiamento di beni</li>'
    . '<li><strong>D.Lgs. 42/2004</strong>, artt. 134, 146 e 181 — Codice dei Beni Culturali e del Paesaggio</li>'
    . '<li><strong>Legge 10/2013</strong>, art. 7 — Norme per lo sviluppo degli spazi verdi urbani</li>'
    . '<li><strong>D.M. 10 marzo 2020</strong> — Criteri Ambientali Minimi (CAM) per il verde pubblico</li>'
    . '<li><strong>D.Lgs. 152/2006</strong>, artt. 300 e 311 — Norme in materia ambientale (danno ambientale)</li>'
    . '</ul>'
    . '<p>Si chiede pertanto a codesto Ente di voler disporre gli opportuni accertamenti e di adottare i provvedimenti '
    . 'necessari a tutela del patrimonio arboreo, ai sensi della normativa vigente e della Legge 241/1990 sul procedimento amministrativo.</p>'
    . '<p>Il dossier completo con documentazione fotografica e geolocalizzazione &egrave; consultabile al seguente link:<br>'
    . '<a href="' . htmlspecialchars($publicUrl) . '" style="color:#069999;">' . htmlspecialchars($publicUrl) . '</a></p>'
    . '<p>In attesa di cortese riscontro, si porgono distinti saluti.</p>'
    . '<p style="margin-top:24px;"><strong>' . htmlspecialchars($nomeCompleto) . '</strong><br>'
    . '<span style="font-size:13px;color:#666;">Email: ' . htmlspecialchars($email) . '</span><br>'
    . '<span style="font-size:13px;color:#666;">C.F. ' . htmlspecialchars($cf) . '</span></p>'
    . '<hr style="border:none;border-top:1px solid #e0e0e0;margin:24px 0;">'
    . '<p style="font-size:11px;color:#999;">Questa segnalazione &egrave; stata inviata tramite '
    . '<a href="' . htmlspecialchars(BASE_URL) . '" style="color:#069999;">LINFA</a>, '
    . 'piattaforma civica per la tutela del verde urbano promossa da Piantando Societ&agrave; Benefit.</p>'
    . '</div></body></html>';

// Invio email: al Comune, CC al visitatore, BCC a linfa@piantando.it
// From/Reply-To: email del visitatore (così il Comune risponde a lui)
try {
    require_once __DIR__ . '/../lib/phpmailer/LinfaMailer.php';
    $mailer = new LinfaMailer();

    $sent = $mailer->sendWithCc(
        $emailComune,         // To: email del comune
        $email,               // CC: email del visitatore (riceve copia)
        $oggetto,
        $htmlEmail,
        null,                 // Nessun allegato per i visitatori
        null,
        $email,               // From: email del visitatore
        $nomeCompleto,        // From name: nome e cognome del visitatore
        'linfa@piantando.it'  // BCC: copia interna a LINFA
    );

    if ($sent) {
        // Logga l'invio nella tabella email_log
        try {
            $pdo->prepare("INSERT INTO email_log (report_token, sender_name, sender_cf, recipient_email, recipient_name, source) VALUES (?, ?, ?, ?, ?, 'visitor_form')")
                ->execute([$token, $nomeCompleto, $cf, $emailComune, $nomeComune]);
        } catch (Exception $e) {
            error_log('LINFA email_log insert error: ' . $e->getMessage());
        }

        // Conta email rimaste
        $remaining = '';
        try {
            $stmtR = $pdo->prepare("SELECT COUNT(*) FROM email_log WHERE report_token = ?");
            $stmtR->execute([$token]);
            $sent_count = (int) $stmtR->fetchColumn();
            $remaining = " ($sent_count/$maxEmails email inviate per questa segnalazione)";
        } catch (Exception $e) {}

        echo json_encode([
            'success' => true,
            'message' => 'Email inviata con successo a ' . $nomeComune . '. Una copia è stata inviata a ' . $email . '.' . $remaining
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Invio email fallito. Riprova più tardi.']);
    }
} catch (Exception $e) {
    error_log('LINFA send_email_visitor error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Errore nell\'invio email.']);
}
