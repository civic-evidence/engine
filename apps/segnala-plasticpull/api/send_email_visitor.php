<?php
// SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
// SPDX-License-Identifier: EUPL-1.2

/**
 * PlasticPull: invio della segnalazione al Comune da parte di un visitatore.
 * POST form-encoded o JSON:
 *   token           token della segnalazione (PP-YYYY-NNNNN)
 *   nome, cognome   dati del visitatore che firma la segnalazione
 *   codice_fiscale  codice fiscale del visitatore
 *   altcha          payload anti-spam ALTCHA (se attivo)
 * Il destinatario e' il Comune ricavato dalla posizione della segnalazione
 * ed e' sempre preso dall'elenco enti, mai dal client.
 */

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Metodo non consentito.']);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../lib/phpmailer/PPMailer.php';
require_once __DIR__ . '/../includes/captcha.php';
require_once __DIR__ . '/../includes/enti.php';

if (!pp_rate_limit('send_email_visitor', 3, 900)) {
    http_response_code(429);
    echo json_encode(['error' => 'Troppi invii. Attendi qualche minuto prima di riprovare.']);
    exit;
}

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$input = strpos($contentType, 'application/json') !== false
    ? (json_decode(file_get_contents('php://input'), true) ?: [])
    : $_POST;

$token   = trim($input['token'] ?? '');
$nome    = trim($input['nome'] ?? '');
$cognome = trim($input['cognome'] ?? '');
$cf      = strtoupper(trim($input['codice_fiscale'] ?? ''));

$errori = [];
if (!preg_match('/^PP-\d{4}-\d{5}$/', $token)) $errori[] = 'Token non valido.';
if (mb_strlen($nome) < 2)    $errori[] = 'Nome troppo corto.';
if (mb_strlen($cognome) < 2) $errori[] = 'Cognome troppo corto.';
require_once __DIR__ . '/../includes/validation.php';
if (mb_strlen($nome) > 100 || mb_strlen($cognome) > 100) $errori[] = 'Nome o cognome troppo lunghi.';
if (!pp_codice_fiscale_valido($cf)) $errori[] = 'Codice fiscale non valido.';
if ($errori) {
    http_response_code(400);
    echo json_encode(['error' => implode(' ', $errori)]);
    exit;
}

if (!captcha_verify($input['altcha'] ?? null)) {
    http_response_code(400);
    echo json_encode(['error' => 'Verifica anti-spam non riuscita. Riprova.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT token, lat, lng, indirizzo, tipo_rifiuto, note, created_at, comune, provincia_sigla FROM reports WHERE token = ? AND status = 'approved' LIMIT 1");
    $stmt->execute([$token]);
    $report = $stmt->fetch();
} catch (PDOException $e) {
    error_log('PP visitor email DB error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Errore interno.']);
    exit;
}
if (!$report) {
    http_response_code(404);
    echo json_encode(['error' => 'Segnalazione non trovata.']);
    exit;
}

$maxEmails = (int) pp_get_setting($pdo, 'max_emails_per_report', 10);
$stmtCount = $pdo->prepare('SELECT COUNT(*) FROM email_log WHERE report_token = ?');
$stmtCount->execute([$token]);
if ((int) $stmtCount->fetchColumn() >= $maxEmails) {
    http_response_code(429);
    echo json_encode(['error' => 'Limite di email raggiunto per questa segnalazione.']);
    exit;
}

$ente = pp_find_report_comune($pdo, $report);
$recipient = $ente ? (string) $ente['email_ordinaria'] : '';
if (!$recipient) {
    http_response_code(400);
    echo json_encode(['error' => 'Contatto del Comune non disponibile per questa segnalazione.']);
    exit;
}

$tipi = [
    'plastica' => 'Rifiuti in plastica', 'ingombranti' => 'Rifiuti ingombranti', 'edili' => 'Rifiuti edili/inerti',
    'organici' => 'Rifiuti organici', 'pericolosi' => 'Rifiuti pericolosi', 'misti' => 'Rifiuti misti', 'altro' => 'Altro',
];
$tipoLabel = $tipi[$report['tipo_rifiuto']] ?? $report['tipo_rifiuto'];
$nomeCompleto = $nome . ' ' . $cognome;
$publicUrl = BASE_URL . urlencode($token);
$h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$html = '<!DOCTYPE html><html lang="it"><head><meta charset="UTF-8"></head>'
    . '<body style="font-family:Arial,sans-serif;line-height:1.6;color:#333;"><div style="max-width:700px;margin:0 auto;padding:20px;">'
    . '<p style="text-align:right;color:#666;font-size:13px;">' . date('d/m/Y') . '</p>'
    . '<p><strong>Spett.le ' . $h($ente['nome_ente']) . '</strong></p>'
    . '<p><strong>Oggetto:</strong> Segnalazione di abbandono di rifiuti: ' . $h($tipoLabel) . ' (' . $h($token) . ')</p>'
    . '<p>Il/La sottoscritto/a <strong>' . $h($nomeCompleto) . '</strong>, C.F. <strong>' . $h($cf) . '</strong>, '
    . 'segnala di aver constatato l\'abbandono di rifiuti descritto di seguito.</p>'
    . '<p><strong>Ubicazione:</strong> ' . $h($report['indirizzo']) . ' (' . $h($report['lat']) . ', ' . $h($report['lng']) . ')<br>'
    . '<strong>Data della segnalazione originaria:</strong> ' . date('d/m/Y', strtotime($report['created_at'])) . '</p>'
    . ($report['note'] ? '<p><strong>Descrizione:</strong> ' . nl2br($h($report['note'])) . '</p>' : '')
    . '<p>Riferimenti normativi: D.Lgs. 152/2006, artt. 192, 255 e 256; L. 68/2015.</p>'
    . '<p>Si chiede a codesto Ente di disporre gli accertamenti e la rimozione dei rifiuti ai sensi dell\'art. 192 del D.Lgs. 152/2006.</p>'
    . '<p>Dossier pubblico con foto e posizione: <a href="' . $h($publicUrl) . '">' . $h($publicUrl) . '</a></p>'
    . '<p>Distinti saluti.<br><strong>' . $h($nomeCompleto) . '</strong><br>C.F. ' . $h($cf) . '</p>'
    . '<hr style="border:none;border-top:1px solid #ddd;margin:24px 0;">'
    . '<p style="font-size:11px;color:#767676;">Segnalazione inviata tramite <a href="' . $h(BASE_URL) . '">PlasticPull</a>.</p>'
    . '</div></body></html>';

if (!captcha_consume($input['altcha'] ?? null)) {
    http_response_code(400);
    echo json_encode(['error' => 'Verifica anti-spam già utilizzata. Ripeti la verifica e invia di nuovo.']);
    exit;
}
$mailer = new PPMailer();
if ($mailer->send($recipient, '[PlasticPull] Segnalazione rifiuti abbandonati ' . $token, $html)) {
    try {
        $pdo->prepare("INSERT INTO email_log (report_token, sender_name, sender_cf, recipient_email, recipient_name, source) VALUES (?, ?, ?, ?, ?, 'visitor_form')")
            ->execute([$token, $nomeCompleto, $cf, $recipient, $ente['nome_ente']]);
    } catch (Exception $e) {
        error_log('PP email_log insert error: ' . $e->getMessage());
    }
    echo json_encode(['success' => true, 'message' => 'Segnalazione inviata a ' . $ente['nome_ente'] . '.']);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Invio email fallito. Riprova più tardi.']);
}
