<?php
/**
 * ============================================================
 * PlasticPull — Elaborazione segnalazione
 * Genera 2 PDF (pubblico + privato), li salva su disco,
 * invia email opzionale, restituisce JSON con token.
 * ============================================================
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Metodo non consentito.']);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

// Rate limiting: max 5 segnalazioni per IP ogni 10 minuti
if (!pp_rate_limit('report_submit', 5, 600)) {
    http_response_code(429);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Troppi invii. Attendi qualche minuto prima di riprovare.']);
    exit;
}

// ─────────────────────────────────────────────────────────────
// Classe FPDF estesa per header/footer professionali
// ─────────────────────────────────────────────────────────────
class PlasticPullPDF extends FPDF
{
    public $reportToken = '';
    public $reportDate  = '';
    public $isPublic    = true;
    public $hc          = [84, 168, 199]; // aqua PlasticPull

    function Header()
    {
        $this->SetFillColor($this->hc[0], $this->hc[1], $this->hc[2]);
        $this->Rect(0, 0, 210, 7, 'F');
        $this->SetY(10);

        $this->SetFont('Helvetica', 'B', 18);
        $this->SetTextColor($this->hc[0], $this->hc[1], $this->hc[2]);
        $this->Cell(100, 9, 'PLASTICPULL', 0, 0, 'L');

        $this->SetFont('Helvetica', 'B', 8);
        $this->SetTextColor(80, 80, 80);
        $label = $this->isPublic ? 'REPORT PUBBLICO' : 'DOSSIER RISERVATO';
        $this->Cell(0, 4, $label, 0, 1, 'R');
        $this->SetFont('Helvetica', '', 7);
        $this->SetTextColor(120, 120, 120);
        $this->Cell(0, 3.5, 'Token: ' . $this->reportToken, 0, 1, 'R');
        $this->Cell(0, 3.5, 'Data: ' . $this->reportDate, 0, 1, 'R');

        $this->SetY(20);
        $this->SetFont('Helvetica', '', 7);
        $this->Cell(0, 3, iconv('UTF-8', 'ISO-8859-1//TRANSLIT',
            'Piattaforma civica per la segnalazione di rifiuti abbandonati'
        ), 0, 1, 'L');

        $this->SetDrawColor($this->hc[0], $this->hc[1], $this->hc[2]);
        $this->SetLineWidth(0.4);
        $this->Line(10, 25, 200, 25);
        $this->SetY(28);
    }

    function Footer()
    {
        $this->SetY(-22);
        $this->SetDrawColor(200, 200, 200);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(2);
        $this->SetFont('Helvetica', '', 6.5);
        $this->SetTextColor(140, 140, 140);
        $this->Cell(0, 3, iconv('UTF-8', 'ISO-8859-1//TRANSLIT',
            'PlasticPull | Art. 192 D.Lgs. 152/2006 - Art. 255-256 - L. 68/2015'
        ), 0, 1, 'C');
        $this->Cell(0, 3, 'Pag. ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }

    function SectionTitle($t)
    {
        $this->SetFont('Helvetica', 'B', 11);
        $this->SetTextColor($this->hc[0], $this->hc[1], $this->hc[2]);
        $this->Cell(0, 7, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $t), 0, 1);
        $this->SetTextColor(0, 0, 0);
    }

    function InfoRow($l, $v)
    {
        $this->SetFont('Helvetica', 'B', 9);
        $this->Cell(45, 6, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $l), 0, 0);
        $this->SetFont('Helvetica', '', 9);
        $this->Cell(0, 6, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $v), 0, 1);
    }

    function AddPhoto($path, $maxW = 120, $maxH = 75)
    {
        if (!file_exists($path)) return;
        $info = @getimagesize($path);
        if (!$info) return;

        $ratio = min($maxW / $info[0], $maxH / $info[1]);
        $w = $info[0] * $ratio;
        $h = $info[1] * $ratio;

        if ($this->GetY() + $h + 10 > 265) $this->AddPage();

        $x = (210 - $w) / 2;
        $this->Image($path, $x, $this->GetY(), $w, $h);
        $this->SetY($this->GetY() + $h + 3);
    }
}

// ─────────────────────────────────────────────────────────────
// 0. Verifica anti-spam ALTCHA (se configurata)
// ─────────────────────────────────────────────────────────────
require_once __DIR__ . '/../includes/captcha.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/files.php';
if (!captcha_verify($_POST['altcha'] ?? null)) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Verifica anti-spam non riuscita. Riprova.']);
    exit;
}

// ─────────────────────────────────────────────────────────────
// 1. Raccolta input
// ─────────────────────────────────────────────────────────────
$nome           = trim($_POST['nome'] ?? '');
$cognome        = trim($_POST['cognome'] ?? '');
$codice_fiscale = strtoupper(trim($_POST['codice_fiscale'] ?? ''));
$email          = trim($_POST['email'] ?? '');
$accetta_email  = isset($_POST['accetta_email']) && $_POST['accetta_email'] === '1';
$lat            = trim($_POST['lat'] ?? '');
$lng            = trim($_POST['lng'] ?? '');
$indirizzo      = trim($_POST['indirizzo'] ?? '');
$tipo_rifiuto   = trim($_POST['tipo_rifiuto'] ?? '');
$note           = trim($_POST['note'] ?? '');

if (!$accetta_email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $email = '';
}

// ─────────────────────────────────────────────────────────────
// 2. Validazione
// ─────────────────────────────────────────────────────────────
$errori = [];
if ($nome === '') $errori[] = 'Il nome è obbligatorio.';
if ($cognome === '') $errori[] = 'Il cognome è obbligatorio.';
if (!pp_codice_fiscale_valido($codice_fiscale)) {
    $errori[] = 'Codice Fiscale non valido.';
}
if (!pp_coordinate_valide($lat, $lng)) $errori[] = 'Coordinate non valide.';
if (mb_strlen($nome) > 100 || mb_strlen($cognome) > 100) $errori[] = 'Nome o cognome troppo lunghi.';
if (mb_strlen($indirizzo) > 255) $errori[] = "L'indirizzo è troppo lungo.";
if (mb_strlen($note) > 2000) $errori[] = 'Le note superano i 2000 caratteri.';
if ($indirizzo === '') $errori[] = "L'indirizzo è obbligatorio.";

$tipi_validi = ['plastica', 'ingombranti', 'edili', 'organici', 'pericolosi', 'misti', 'altro'];
if (!in_array($tipo_rifiuto, $tipi_validi, true)) $errori[] = 'Tipo di rifiuto non valido.';

if (empty($_FILES['photos']) || !is_array($_FILES['photos']['name']) || $_FILES['photos']['name'][0] === '') {
    $errori[] = 'Carica almeno una foto.';
}

if (!empty($errori)) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => implode(' ', $errori)]);
    exit;
}

// ─────────────────────────────────────────────────────────────
// 2b. Limite segnalazioni settimanali per codice fiscale
// ─────────────────────────────────────────────────────────────
$maxReportsWeekly = (int) pp_get_setting($pdo, 'max_reports_per_cf_weekly', 5);
try {
    $stmtCf = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE codice_fiscale = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $stmtCf->execute([$codice_fiscale]);
    $cfWeeklyCount = (int) $stmtCf->fetchColumn();
    if ($cfWeeklyCount >= $maxReportsWeekly) {
        http_response_code(429);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => "Hai raggiunto il limite di $maxReportsWeekly segnalazioni settimanali. Riprova la prossima settimana."]);
        exit;
    }
} catch (Exception $e) {
    error_log('PP CF weekly limit check error: ' . $e->getMessage());
}

// ─────────────────────────────────────────────────────────────
// 4. Upload foto con auto-orientamento EXIF
// ─────────────────────────────────────────────────────────────
$mime_ok  = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
$max_size = 5 * 1024 * 1024;
$photo_paths = [];

// Files written by this request are removed if it ends before the report is stored.
$writtenFiles = [];
$reportStored = false;
register_shutdown_function(function () use (&$writtenFiles, &$reportStored) {
    if ($reportStored) {
        return;
    }
    foreach ($writtenFiles as $file) {
        if (is_file($file)) {
            @unlink($file);
        }
    }
});

foreach ([UPLOAD_PHOTOS_DIR, UPLOAD_PDF_DIR, UPLOAD_PDF_PRIVATE_DIR] as $d) {
    if (!is_dir($d)) mkdir($d, 0755, true);
}

$num = min(count($_FILES['photos']['name']), 3);

for ($i = 0; $i < $num; $i++) {
    if ($_FILES['photos']['error'][$i] !== UPLOAD_ERR_OK) continue;

    $tmp = $_FILES['photos']['tmp_name'][$i];
    if ($_FILES['photos']['size'][$i] > $max_size) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Il file ' . $_FILES['photos']['name'][$i] . ' supera i 5 MB.']);
        exit;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    if (!isset($mime_ok[$mime])) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Tipo non consentito: ' . $_FILES['photos']['name'][$i]]);
        exit;
    }

    // The photo is decoded and written again: metadata is dropped (includes/files.php)
    if (!pp_reencode_image($tmp, $mime)) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Immagine non leggibile: ' . $_FILES['photos']['name'][$i]]);
        exit;
    }

    $hash = bin2hex(random_bytes(16)) . '.' . $mime_ok[$mime];
    $dest = UPLOAD_PHOTOS_DIR . $hash;
    if (!move_uploaded_file($tmp, $dest)) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Errore nel salvataggio della foto.']);
        exit;
    }
    $writtenFiles[] = $dest;
    $photo_paths[] = 'uploads/photos/' . $hash;
}

if (empty($photo_paths)) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Nessuna foto valida caricata.']);
    exit;
}

// ─────────────────────────────────────────────────────────────
// 4a. Comune della segnalazione
// ─────────────────────────────────────────────────────────────
// Taken from the coordinates (includes/enti.php), never from data sent by the
// browser. Not blocking: if the geocoder does not answer, the place columns
// stay empty and the report is stored anyway. Done before the numbering lock.
require_once __DIR__ . '/../includes/enti.php';
$luogo = pp_reverse_geocode($lat, $lng);
$enteComune = pp_find_comune($pdo, $luogo['comune'], $luogo['provincia_sigla']);

// A solved anti-spam challenge is accepted once
if (!captcha_consume($_POST['altcha'] ?? null)) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Verifica anti-spam già utilizzata. Ripeti la verifica e invia di nuovo.']);
    exit;
}

// ─────────────────────────────────────────────────────────────
// 4b. Numero della segnalazione
// ─────────────────────────────────────────────────────────────
// A named database lock is held from here until the row is stored, so two
// submissions sent at the same time cannot take the same number. The lock
// is released after the INSERT, or by the server when the request ends.
$anno = date('Y');
$numberLock = DB_NAME . '.report_number';
$gotLock = $pdo->query('SELECT GET_LOCK(' . $pdo->quote($numberLock) . ', 15)')->fetchColumn();
if ((int) $gotLock !== 1) {
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Servizio momentaneamente occupato. Riprova tra qualche secondo.']);
    exit;
}
// The number is the highest one already issued plus one, not MAX(id) + 1:
// ids and numbers diverge when rows are deleted or inserted by hand, and a
// number taken from the id can repeat one that is already in use.
$stmtMax = $pdo->query("SELECT MAX(CAST(SUBSTRING(token, 9) AS UNSIGNED)) FROM reports WHERE token LIKE 'PP-%'");
$nextNum = ((int) $stmtMax->fetchColumn()) + 1;
$stmtTok = $pdo->prepare('SELECT 1 FROM reports WHERE token = :t LIMIT 1');
for ($tentativo = 0; $tentativo < 50; $tentativo++) {
    $token = 'PP-' . $anno . '-' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);
    $stmtTok->execute([':t' => $token]);
    if (!$stmtTok->fetchColumn()) { break; }
    $nextNum++;
}

// ─────────────────────────────────────────────────────────────
// 5. Dati comuni
// ─────────────────────────────────────────────────────────────
$tipi_label = [
    'plastica'    => 'Rifiuti in plastica',
    'ingombranti' => 'Rifiuti ingombranti',
    'edili'       => 'Rifiuti edili/inerti',
    'organici'    => 'Rifiuti organici',
    'pericolosi'  => 'Rifiuti pericolosi',
    'misti'       => 'Rifiuti misti',
    'altro'       => 'Altro',
];
$data_segn  = date('d/m/Y H:i');

// ─────────────────────────────────────────────────────────────
// Helper: genera un PDF PlasticPull (pubblico o privato)
// ─────────────────────────────────────────────────────────────
function generaPDF($isPublic, $token, $data_segn, $nome, $cognome, $codice_fiscale, $indirizzo, $lat, $lng, $tipo_rifiuto, $tipi_label, $note, $photo_paths)
{
    $pdf = new PlasticPullPDF();
    $pdf->isPublic    = $isPublic;
    $pdf->reportToken = $token;
    $pdf->reportDate  = $data_segn;
    $pdf->AliasNbPages();
    $pdf->SetAutoPageBreak(true, 28);
    $pdf->AddPage();

    // Titolo
    $pdf->SetFont('Helvetica', 'B', 14);
    $pdf->SetTextColor(30, 30, 30);
    $pdf->Cell(0, 9, iconv('UTF-8', 'ISO-8859-1//TRANSLIT',
        'Segnalazione di rifiuti abbandonati'
    ), 0, 1, 'C');
    $pdf->Ln(3);

    // Banner riservato (solo privato)
    if (!$isPublic) {
        $pdf->SetFillColor(255, 235, 235);
        $pdf->Rect(10, $pdf->GetY(), 190, 8, 'F');
        $pdf->SetFont('Helvetica', 'B', 8);
        $pdf->SetTextColor(180, 0, 0);
        $pdf->Cell(0, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT',
            'DOCUMENTO RISERVATO — Contiene dati personali — Non diffondere'
        ), 0, 1, 'C');
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Ln(3);
    }

    // Segnalante
    $pdf->SectionTitle('Dati del segnalante');
    if ($isPublic) {
        $pdf->InfoRow('Nome e Cognome:', '[DATO OSCURATO PER PRIVACY]');
        $pdf->InfoRow('Codice Fiscale:', '[DATO OSCURATO PER PRIVACY]');
        $pdf->SetFont('Helvetica', 'I', 7);
        $pdf->SetTextColor(140, 140, 140);
        $pdf->Cell(0, 4, iconv('UTF-8', 'ISO-8859-1//TRANSLIT',
            'Dati personali oscurati ai sensi del Reg. UE 2016/679 (GDPR)'
        ), 0, 1);
        $pdf->SetTextColor(0, 0, 0);
    } else {
        $pdf->InfoRow('Nome:', $nome);
        $pdf->InfoRow('Cognome:', $cognome);
        $pdf->InfoRow('Codice Fiscale:', $codice_fiscale);
    }
    $pdf->Ln(3);

    // Dettagli
    $pdf->SectionTitle('Dettagli della segnalazione');
    $pdf->InfoRow('Token:', $token);
    $pdf->InfoRow('Data:', $data_segn);
    $pdf->InfoRow('Indirizzo:', $indirizzo);
    $pdf->InfoRow('Coordinate GPS:', $lat . ', ' . $lng);
    $pdf->InfoRow('Tipo di rifiuto:', $tipi_label[$tipo_rifiuto] ?? $tipo_rifiuto);

    if ($note !== '') {
        $pdf->Ln(1);
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->Cell(45, 6, 'Note:', 0, 0);
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->MultiCell(0, 5, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $note));
    }
    $pdf->Ln(3);

    // Link pagina pubblica
    $pdf->SetFont('Helvetica', '', 8);
    $pdf->SetTextColor(84, 168, 199);
    $url = BASE_URL . urlencode($token);
    $pdf->Cell(0, 5, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Pagina pubblica: ' . $url), 0, 1);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Ln(3);

    // Foto
    $pdf->SectionTitle('Documentazione fotografica');
    $pdf->Ln(1);
    foreach ($photo_paths as $idx => $pp) {
        $abs = dirname(__DIR__) . '/' . $pp;
        $pdf->SetFont('Helvetica', 'I', 7);
        $pdf->SetTextColor(120, 120, 120);
        $pdf->Cell(0, 4, 'Foto ' . ($idx + 1) . ' di ' . count($photo_paths), 0, 1, 'C');
        $pdf->SetTextColor(0, 0, 0);
        $pdf->AddPhoto($abs);
    }

    // Blocco normativo
    $pdf->Ln(3);
    if ($pdf->GetY() > 230) $pdf->AddPage();
    $pdf->SetFillColor(230, 244, 250);
    $yStart = $pdf->GetY();
    $pdf->Rect(10, $yStart, 190, 30, 'F');
    $pdf->SetXY(12, $yStart + 2);
    $pdf->SetFont('Helvetica', 'B', 8);
    $pdf->SetTextColor(84, 168, 199);
    $pdf->Cell(0, 4, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Riferimenti normativi'), 0, 1);
    $pdf->SetX(12);
    $pdf->SetFont('Helvetica', '', 7);
    $pdf->SetTextColor(70, 70, 70);
    $txt = $isPublic
        ? "Segnalazione basata su: Art. 192 D.Lgs. 152/2006 (divieto di abbandono rifiuti), Art. 255 (sanzioni "
          . "amministrative), Art. 256 (attivita' di gestione rifiuti non autorizzata), L. 68/2015 (ecoreati). "
          . "Dati personali oscurati ai sensi del Reg. UE 2016/679 (GDPR). Documento generato da PlasticPull, "
          . "piattaforma civica per la segnalazione di rifiuti abbandonati."
        : "Questo dossier contiene dati personali ai sensi del Reg. UE 2016/679 (GDPR). Il segnalante dichiara "
          . "la veridicita' delle informazioni. Riferimenti: Art. 192 D.Lgs. 152/2006, Art. 255-256, L. 68/2015. "
          . "Si consiglia di allegare questo documento a esposti via PEC al Comune competente. "
          . "L'invio tramite PEC equivale a raccomandata A/R.";
    $pdf->MultiCell(186, 3.5, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $txt));
    $pdf->SetTextColor(0, 0, 0);

    return $pdf;
}

// ─────────────────────────────────────────────────────────────
// 6. Genera e salva ENTRAMBI i PDF
// ─────────────────────────────────────────────────────────────
try {
    // PDF Pubblico
    $pubName = 'pub_' . $token . '_' . bin2hex(random_bytes(4)) . '.pdf';
    $pubFull = UPLOAD_PDF_DIR . $pubName;
    $pubRel  = 'uploads/pdf_public/' . $pubName;

    $pdfPub = generaPDF(true, $token, $data_segn, $nome, $cognome, $codice_fiscale,
                        $indirizzo, $lat, $lng, $tipo_rifiuto, $tipi_label, $note, $photo_paths);
    $writtenFiles[] = $pubFull;
    $pdfPub->Output('F', $pubFull);

    // PDF Privato
    $privName = 'priv_' . $token . '_' . bin2hex(random_bytes(4)) . '.pdf';
    $privFull = UPLOAD_PDF_PRIVATE_DIR . $privName;
    $privRel  = 'uploads/pdf_private/' . $privName;

    $pdfPriv = generaPDF(false, $token, $data_segn, $nome, $cognome, $codice_fiscale,
                         $indirizzo, $lat, $lng, $tipo_rifiuto, $tipi_label, $note, $photo_paths);
    $writtenFiles[] = $privFull;
    $pdfPriv->Output('F', $privFull);

} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Errore nella generazione PDF: ' . (APP_ENV === 'local' ? $e->getMessage() : 'Riprovare.')]);
    exit;
}

// ─────────────────────────────────────────────────────────────
// 7. Salvataggio nel database
// ─────────────────────────────────────────────────────────────
$emailSent = 0;

try {
    $expiryDays = (int) pp_get_setting($pdo, 'report_expiry_days', 30);

    // Secret returned once to the reporter; required to send the dossier to an authority.
    $manageKey = bin2hex(random_bytes(16));
    $stmt = $pdo->prepare('
        INSERT INTO reports (token, manage_key_hash, nome, cognome, codice_fiscale, email, lat, lng, indirizzo, tipo_rifiuto, note, photo_paths, public_pdf_path, private_pdf_path, email_sent, status, created_at, expires_at, view_count, comune, provincia_sigla)
        VALUES (:token, :manage_key_hash, :nome, :cognome, :cf, :email, :lat, :lng, :indirizzo, :tipo_rifiuto, :note, :photos, :pub_pdf, :priv_pdf, :email_sent, :status, NOW(), :expires_at, 0, :comune, :provincia_sigla)
    ');
    $stmt->execute([
        ':token'        => $token,
        ':status' => REPORT_INITIAL_STATUS,
        ':manage_key_hash' => hash('sha256', $manageKey),
        ':nome'         => $nome,
        ':cognome'      => $cognome,
        ':cf'           => $codice_fiscale,
        ':email'        => $email ?: null,
        ':lat'          => $lat,
        ':lng'          => $lng,
        ':indirizzo'    => $indirizzo,
        ':tipo_rifiuto' => $tipo_rifiuto,
        ':note'         => $note,
        ':photos'       => json_encode($photo_paths),
        ':pub_pdf'      => $pubRel,
        ':priv_pdf'     => $privRel,
        ':email_sent'   => 0,
        ':expires_at'   => date('Y-m-d H:i:s', strtotime("+$expiryDays days")),
        ':comune'       => $luogo['comune'],
        ':provincia_sigla' => $luogo['provincia_sigla'],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => APP_ENV === 'local' ? 'DB: ' . $e->getMessage() : 'Errore interno.']);
    exit;
}
$reportStored = true;
$pdo->query('SELECT RELEASE_LOCK(' . $pdo->quote($numberLock) . ')');

// ─────────────────────────────────────────────────────────────
// 7b. Notifica Telegram
// ─────────────────────────────────────────────────────────────
try {
    require_once __DIR__ . '/../includes/telegram.php';
    pp_telegram_notify($pdo, [
        'token'        => $token,
        'indirizzo'    => $indirizzo,
        'tipo_rifiuto' => $tipo_rifiuto,
        'lat'          => $lat,
        'lng'          => $lng,
        'note'         => $note,
    ]);
} catch (Exception $e) {
    error_log('PP Telegram error: ' . $e->getMessage());
}

// ─────────────────────────────────────────────────────────────
// 8. Invio email opzionale
// ─────────────────────────────────────────────────────────────
if ($email) {
    try {
        require_once __DIR__ . '/../lib/phpmailer/PPMailer.php';
        $mailer = new PPMailer();

        $urlPub = BASE_URL . urlencode($token);
        $nomeCompleto = htmlspecialchars($nome . ' ' . $cognome);
        $indirizzoEsc = htmlspecialchars($indirizzo);
        $tipoEsc = htmlspecialchars($tipi_label[$tipo_rifiuto] ?? $tipo_rifiuto);

        $htmlEmail = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="font-family:Arial,sans-serif;max-width:640px;margin:0 auto;color:#333;line-height:1.6;">'
            . '<div style="background:#2f748e;padding:20px 24px;border-radius:8px 8px 0 0;">'
            . '<h1 style="color:#fff;margin:0;font-size:22px;letter-spacing:0.03em;">PlasticPull</h1>'
            . '<p style="color:rgba(255,255,255,0.85);margin:4px 0 0;font-size:13px;">Piattaforma civica per la segnalazione di rifiuti abbandonati</p>'
            . '</div>'
            . '<div style="padding:24px;border:1px solid #e0e0e0;border-top:0;border-radius:0 0 8px 8px;">'
            . '<h2 style="color:#343F52;font-size:18px;margin:0 0 16px;">Segnalazione registrata</h2>'
            . '<p>Ciao <strong>' . $nomeCompleto . '</strong>,</p>'
            . '<p>La tua segnalazione di rifiuti abbandonati è stata registrata con successo.</p>'
            . '<table style="width:100%;border-collapse:collapse;margin:16px 0;font-size:14px;">'
            . '<tr style="background:#f0f8fb;"><td style="padding:8px 12px;font-weight:bold;border:1px solid #dee2e6;">Token</td><td style="padding:8px 12px;border:1px solid #dee2e6;font-family:monospace;">' . htmlspecialchars($token) . '</td></tr>'
            . '<tr><td style="padding:8px 12px;font-weight:bold;border:1px solid #dee2e6;">Tipo</td><td style="padding:8px 12px;border:1px solid #dee2e6;">' . $tipoEsc . '</td></tr>'
            . '<tr style="background:#f0f8fb;"><td style="padding:8px 12px;font-weight:bold;border:1px solid #dee2e6;">Indirizzo</td><td style="padding:8px 12px;border:1px solid #dee2e6;">' . $indirizzoEsc . '</td></tr>'
            . '<tr><td style="padding:8px 12px;font-weight:bold;border:1px solid #dee2e6;">Data</td><td style="padding:8px 12px;border:1px solid #dee2e6;">' . $data_segn . '</td></tr>'
            . '</table>'
            . '<p><a href="' . htmlspecialchars($urlPub) . '" style="display:inline-block;background:#2f748e;color:#fff;padding:10px 24px;border-radius:6px;text-decoration:none;font-weight:bold;">Vedi segnalazione</a></p>'
            . '<p style="font-size:13px;color:#888;">In allegato trovi il dossier PDF privato con tutti i dettagli.</p>'
            . '<hr style="border:none;border-top:1px solid #e0e0e0;margin:24px 0;">'
            . '<p style="font-size:11px;color:#999;">Questa email è stata inviata da <a href="' . htmlspecialchars(BASE_URL) . '" style="color:#2f748e;">PlasticPull</a>, piattaforma civica promossa da Piantando Società Benefit.</p>'
            . '</div></body></html>';

        $sent = $mailer->send(
            $email,
            'Segnalazione rifiuti registrata — ' . $token,
            $htmlEmail,
            $privFull,
            'PP_dossier_' . $token . '.pdf'
        );

        if ($sent) {
            $emailSent = 1;
            $pdo->prepare("UPDATE reports SET email_sent = 1 WHERE token = ?")->execute([$token]);
        }
    } catch (Exception $e) {
        error_log('PP email error: ' . $e->getMessage());
    }
}

// ─────────────────────────────────────────────────────────────
// 9. Risposta JSON
// ─────────────────────────────────────────────────────────────
header('Content-Type: application/json; charset=utf-8');

$response = [
    'success'      => true,
    'token'        => $token,
    'manage_key'   => $manageKey,
    'public_url'   => BASE_URL . urlencode($token),
    'email_sent'   => (bool) $emailSent,
    'status'       => REPORT_INITIAL_STATUS,
    // Municipality resolved from the coordinates; null when it is not in the list
    'luogo_trovato' => $luogo['comune'] !== null,
    'ente'         => $enteComune ?: null,
    'pdf_filename' => 'PP_dossier_' . $token . '.pdf',
];

// Includi PDF privato come base64 per download diretto
if (file_exists($privFull)) {
    $response['pdf'] = base64_encode(file_get_contents($privFull));
}

echo json_encode($response);
