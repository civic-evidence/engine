<?php
/**
 * ============================================================
 * LINFA — Elaborazione segnalazione (v3)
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
if (!linfa_rate_limit('report_submit', 5, 600)) {
    http_response_code(429);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Troppi invii. Attendi qualche minuto prima di riprovare.']);
    exit;
}

// ─────────────────────────────────────────────────────────────
// Classe FPDF estesa per header/footer professionali
// ─────────────────────────────────────────────────────────────
class LinfaPDF extends FPDF
{
    public $reportToken = '';
    public $reportDate  = '';
    public $isPublic    = true;
    public $hc          = [46, 125, 50]; // verde LINFA

    function Header()
    {
        $this->SetFillColor($this->hc[0], $this->hc[1], $this->hc[2]);
        $this->Rect(0, 0, 210, 7, 'F');
        $this->SetY(10);

        $this->SetFont('Helvetica', 'B', 20);
        $this->SetTextColor($this->hc[0], $this->hc[1], $this->hc[2]);
        $this->Cell(100, 9, 'LINFA', 0, 0, 'L');

        // Info a destra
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
            'Piattaforma civica per la tutela del verde urbano'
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
            'LINFA | Art. 9 Cost. - D.Lgs. 42/2004 - L. 10/2013 - D.Lgs. 152/2006'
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
$tipo_danno     = trim($_POST['tipo_danno'] ?? '');
$note           = trim($_POST['note'] ?? '');

// Se l'utente non accetta o non ha inserito email, ignoriamo
if (!$accetta_email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $email = '';
}

// ─────────────────────────────────────────────────────────────
// 2. Validazione
// ─────────────────────────────────────────────────────────────
$errori = [];
if ($nome === '') $errori[] = 'Il nome è obbligatorio.';
if ($cognome === '') $errori[] = 'Il cognome è obbligatorio.';
if (!preg_match('/^[A-Z]{6}[0-9]{2}[A-Z][0-9]{2}[A-Z][0-9]{3}[A-Z]$/', $codice_fiscale)) {
    $errori[] = 'Codice Fiscale non valido.';
}
if (!is_numeric($lat) || !is_numeric($lng)) $errori[] = 'Coordinate non valide.';
if ($indirizzo === '') $errori[] = "L'indirizzo è obbligatorio.";

$tipi_validi = ['taglio', 'capitozzatura', 'altro'];
if (!in_array($tipo_danno, $tipi_validi, true)) $errori[] = 'Tipo di danno non valido.';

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
$maxReportsWeekly = (int) linfa_get_setting($pdo, 'max_reports_per_cf_weekly', 5);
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
    error_log('LINFA CF weekly limit check error: ' . $e->getMessage());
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

    // Auto-orienta JPEG
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($tmp);
        if ($exif && isset($exif['Orientation'])) {
            $img = @imagecreatefromjpeg($tmp);
            if ($img) {
                switch ($exif['Orientation']) {
                    case 3: $img = imagerotate($img, 180, 0); break;
                    case 6: $img = imagerotate($img, -90, 0); break;
                    case 8: $img = imagerotate($img, 90, 0); break;
                }
                imagejpeg($img, $tmp, 92);
                imagedestroy($img);
            }
        }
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
// 29/09/2026: il numero del token si ricava dal numero piu alto gia usato nei
// token, non da MAX(id). Il 28/01/2026 erano state inserite righe con id bassi
// e token alti: la riga id 16 porta il token LINFA-2026-00101. Quando l'id
// massimo e arrivato a 100, ogni nuovo invio generava di nuovo
// LINFA-2026-00101, la colonna token ha un vincolo UNIQUE, l'INSERT falliva e
// l'id massimo restava 100. Dal 15/04 al 29/09 sono andati persi 134 invii.
$stmtMax = $pdo->query("SELECT MAX(CAST(SUBSTRING(token, 12) AS UNSIGNED)) FROM reports WHERE token LIKE 'LINFA-%'");
$nextNum = ((int) $stmtMax->fetchColumn()) + 1;
$stmtTok = $pdo->prepare('SELECT 1 FROM reports WHERE token = :t LIMIT 1');
for ($tentativo = 0; $tentativo < 50; $tentativo++) {
    $token = 'LINFA-' . $anno . '-' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);
    $stmtTok->execute([':t' => $token]);
    if (!$stmtTok->fetchColumn()) { break; }
    $nextNum++;
}

// ─────────────────────────────────────────────────────────────
// 5. Dati comuni
// ─────────────────────────────────────────────────────────────
$tipi_label = ['taglio' => 'Taglio abusivo', 'capitozzatura' => 'Capitozzatura', 'altro' => 'Altro danno'];
$data_segn  = date('d/m/Y H:i');

// ─────────────────────────────────────────────────────────────
// Helper: genera un PDF LINFA (pubblico o privato)
// ─────────────────────────────────────────────────────────────
function generaPDF($isPublic, $token, $data_segn, $nome, $cognome, $codice_fiscale, $indirizzo, $lat, $lng, $tipo_danno, $tipi_label, $note, $photo_paths)
{
    $pdf = new LinfaPDF();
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
        'Segnalazione di danno al patrimonio arboreo'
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
    $pdf->InfoRow('Tipo di danno:', $tipi_label[$tipo_danno] ?? $tipo_danno);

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
    $pdf->SetTextColor(46, 125, 50);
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
    $pdf->SetFillColor(244, 248, 244);
    $yStart = $pdf->GetY();
    $pdf->Rect(10, $yStart, 190, 30, 'F');
    $pdf->SetXY(12, $yStart + 2);
    $pdf->SetFont('Helvetica', 'B', 8);
    $pdf->SetTextColor(46, 125, 50);
    $pdf->Cell(0, 4, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Riferimenti normativi'), 0, 1);
    $pdf->SetX(12);
    $pdf->SetFont('Helvetica', '', 7);
    $pdf->SetTextColor(70, 70, 70);
    $txt = $isPublic
        ? "Segnalazione basata su: Art. 9 Costituzione (tutela ambiente e biodiversita'), D.Lgs. 42/2004 "
          . "(Codice Beni Culturali e Paesaggio), L. 10/2013 (Spazi verdi urbani), D.Lgs. 152/2006 (Testo Unico "
          . "Ambiente). Dati personali oscurati ai sensi del Reg. UE 2016/679 (GDPR). Documento generato da LINFA, "
          . "piattaforma civica per la tutela del verde urbano."
        : "Questo dossier contiene dati personali ai sensi del Reg. UE 2016/679 (GDPR). Il segnalante dichiara "
          . "la veridicita' delle informazioni. Riferimenti: Art. 9 Cost., D.Lgs. 42/2004, L. 10/2013, D.Lgs. "
          . "152/2006. Si consiglia di allegare questo documento a esposti via PEC alle autorita' competenti "
          . "(Polizia Locale, Carabinieri Forestali, Sovrintendenza). L'invio tramite PEC equivale a raccomandata A/R.";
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
                        $indirizzo, $lat, $lng, $tipo_danno, $tipi_label, $note, $photo_paths);
    $writtenFiles[] = $pubFull;
    $pdfPub->Output('F', $pubFull);

    // PDF Privato
    $privName = 'priv_' . $token . '_' . bin2hex(random_bytes(4)) . '.pdf';
    $privFull = UPLOAD_PDF_PRIVATE_DIR . $privName;
    $privRel  = 'uploads/pdf_private/' . $privName;

    $pdfPriv = generaPDF(false, $token, $data_segn, $nome, $cognome, $codice_fiscale,
                         $indirizzo, $lat, $lng, $tipo_danno, $tipi_label, $note, $photo_paths);
    $writtenFiles[] = $privFull;
    $pdfPriv->Output('F', $privFull);

} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Errore nella generazione PDF: ' . (APP_ENV === 'local' ? $e->getMessage() : 'Riprovare.')]);
    exit;
}

// ─────────────────────────────────────────────────────────────
// 7. Salvataggio nel database (status = approved di default)
// ─────────────────────────────────────────────────────────────
$emailSent = 0;

// 29/09/2026: il comune si ricava dalle coordinate con una geocodifica inversa.
// L'indirizzo digitato dal cittadino e' testo libero e non permette di
// raggruppare le segnalazioni per comune. Non e' bloccante: se il servizio non
// risponde entro 6 secondi le colonne restano vuote e la segnalazione va a buon
// fine comunque. Non si prende il comune dai dati inviati dal browser perche'
// arriverebbe dal client e sarebbe falsificabile.
$luogo = ['comune' => null, 'comune_slug' => null, 'provincia' => null,
          'provincia_sigla' => null, 'regione' => null, 'cap' => null];
try {
    $ctx = stream_context_create(['http' => [
        'timeout' => 6,
        'header'  => "User-Agent: LINFA/1.0 (" . CONTACT_EMAIL . ")\r\n",
    ]]);
    $rev = @file_get_contents(
        // zoom=10 restituisce il comune, zoom=14 la frazione: con 14 una
        // segnalazione a Rovate finiva su "Rovate" invece che su Carnago.
        GEOCODER_URL . '/reverse?format=jsonv2&zoom=10'
        . '&addressdetails=1&accept-language=it&lat=' . urlencode($lat) . '&lon=' . urlencode($lng),
        false, $ctx
    );
    if ($rev) {
        $rj = json_decode($rev, true);
        $ad = $rj['address'] ?? [];
        // municipality va per ultimo: in alcune zone contiene l'unione dei
        // comuni, per esempio "Unione Montana dei Comuni del Mugello" al posto
        // di Firenzuola. Per sicurezza quei valori vengono comunque scartati.
        $comune = $ad['city'] ?? $ad['town'] ?? $ad['village'] ?? $ad['municipality'] ?? null;
        if ($comune && preg_match('/^(Unione|Comunit|Consorzio|Provincia|Citt. metropolitana)/ui', $comune)) {
            $comune = $ad['city'] ?? $ad['town'] ?? $ad['village'] ?? null;
        }
        if ($comune) {
            $sl = iconv('UTF-8', 'ASCII//TRANSLIT', $comune);
            $sl = strtolower($sl);
            $sl = preg_replace('/[^a-z0-9]+/', '-', $sl);
            $luogo = [
                'comune'          => $comune,
                'comune_slug'     => trim(preg_replace('/-+/', '-', $sl), '-'),
                'provincia'       => $ad['county'] ?? null,
                'provincia_sigla' => str_replace('IT-', '', $ad['ISO3166-2-lvl6'] ?? ''),
                'regione'         => $ad['state'] ?? null,
                // a zoom 10 il postcode puo' essere un elenco separato da ;
                'cap'             => $ad['postcode'] ? substr(trim(explode(';', $ad['postcode'])[0]), 0, 10) : null,
            ];
        }
    }
} catch (Throwable $e) {
    // geocodifica inversa non disponibile: si prosegue senza il comune
}

try {
    $expiryDays = (int) linfa_get_setting($pdo, 'report_expiry_days', 30);

    // Secret returned once to the reporter; required to send the dossier to an authority.
    $manageKey = bin2hex(random_bytes(16));
    $stmt = $pdo->prepare('
        INSERT INTO reports (token, manage_key_hash, nome, cognome, codice_fiscale, email, lat, lng, indirizzo, tipo_danno, note, photo_paths, public_pdf_path, private_pdf_path, email_sent, status, created_at, expires_at, view_count, comune, comune_slug, provincia, provincia_sigla, regione, cap)
        VALUES (:token, :manage_key_hash, :nome, :cognome, :cf, :email, :lat, :lng, :indirizzo, :tipo_danno, :note, :photos, :pub_pdf, :priv_pdf, :email_sent, \'approved\', NOW(), :expires_at, 0, :comune, :comune_slug, :provincia, :provincia_sigla, :regione, :cap)
    ');
    $stmt->execute([
        ':token'      => $token,
        ':manage_key_hash' => hash('sha256', $manageKey),
        ':nome'       => $nome,
        ':cognome'    => $cognome,
        ':cf'         => $codice_fiscale,
        ':email'      => $email ?: null,
        ':lat'        => $lat,
        ':lng'        => $lng,
        ':indirizzo'  => $indirizzo,
        ':tipo_danno' => $tipo_danno,
        ':note'       => $note,
        ':photos'     => json_encode($photo_paths),
        ':pub_pdf'    => $pubRel,
        ':priv_pdf'   => $privRel,
        ':email_sent' => 0,
        ':expires_at' => date('Y-m-d H:i:s', strtotime("+$expiryDays days")),
        ':comune'          => $luogo['comune'],
        ':comune_slug'     => $luogo['comune_slug'],
        ':provincia'       => $luogo['provincia'],
        ':provincia_sigla' => $luogo['provincia_sigla'] ?: null,
        ':regione'         => $luogo['regione'],
        ':cap'             => $luogo['cap'],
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
    linfa_telegram_notify($pdo, [
        'token'     => $token,
        'indirizzo' => $indirizzo,
        'tipo_danno' => $tipo_danno,
        'lat'       => $lat,
        'lng'       => $lng,
        'note'      => $note,
    ]);
} catch (Exception $e) {
    error_log('LINFA Telegram error: ' . $e->getMessage());
}

// ─────────────────────────────────────────────────────────────
// 8. Invio email opzionale
// ─────────────────────────────────────────────────────────────

if ($email) {
    try {
        require_once __DIR__ . '/../lib/phpmailer/LinfaMailer.php';
        $mailer = new LinfaMailer();

        $urlPub = BASE_URL . urlencode($token);

        $nomeCompleto = htmlspecialchars($nome . ' ' . $cognome);
        $cfEsc = htmlspecialchars($codice_fiscale);
        $indirizzoEsc = htmlspecialchars($indirizzo);
        $tipoEsc = htmlspecialchars($tipi_label[$tipo_danno] ?? $tipo_danno);

        // Testo suggerito per PEC/email
        $testoOggetto = 'Segnalazione danno al patrimonio arboreo — ' . $token . ' — ' . $indirizzo;
        $testoCorpo = "Spett.le Comune,\n\n"
            . "Il/La sottoscritto/a " . $nome . " " . $cognome . ", C.F. " . $codice_fiscale . ", "
            . "con la presente segnala un danno al patrimonio arboreo urbano presso " . $indirizzo . ".\n\n"
            . "Tipo di danno: " . ($tipi_label[$tipo_danno] ?? $tipo_danno) . "\n"
            . "Coordinate GPS: " . $lat . ", " . $lng . "\n"
            . "Data segnalazione: " . $data_segn . "\n\n"
            . ($note ? "Descrizione: " . $note . "\n\n" : "")
            . "Tale danno potrebbe configurare una violazione di:\n"
            . "- Art. 9 della Costituzione (tutela dell'ambiente)\n"
            . "- Art. 635 del Codice Penale (danneggiamento)\n"
            . "- D.Lgs. 42/2004, artt. 134, 146 e 181 (Codice dei Beni Culturali)\n"
            . "- Legge 10/2013, art. 7 (spazi verdi urbani)\n"
            . "- D.M. 10 marzo 2020 — Criteri Ambientali Minimi (CAM)\n\n"
            . "Si chiede di disporre gli opportuni accertamenti ai sensi della Legge 241/1990.\n\n"
            . "Il dossier completo è consultabile su: " . $urlPub . "\n\n"
            . "Distinti saluti,\n" . $nome . " " . $cognome;

        $htmlEmail = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="font-family:Arial,sans-serif;max-width:640px;margin:0 auto;color:#333;line-height:1.6;">'
            // Header
            . '<div style="background:#1a3a2a;padding:20px 24px;border-radius:8px 8px 0 0;">'
            . '<h1 style="color:#fff;margin:0;font-size:22px;letter-spacing:0.05em;">LINFA</h1>'
            . '<p style="color:rgba(255,255,255,0.8);margin:4px 0 0;font-size:12px;">Piattaforma civica per la tutela del verde urbano</p>'
            . '</div>'
            // Corpo
            . '<div style="padding:24px;border:1px solid #e0e0e0;border-top:none;">'
            . '<h2 style="color:#1a3a2a;font-size:18px;margin-bottom:8px;">Segnalazione registrata con successo</h2>'
            . '<p style="font-size:14px;">Il tuo dossier privato con token <strong style="font-family:monospace;color:#057777;">' . htmlspecialchars($token) . '</strong> &egrave; allegato a questa email in formato PDF.</p>'
            // Riepilogo
            . '<table style="width:100%;border-collapse:collapse;margin:16px 0;font-size:14px;">'
            . '<tr style="background:#f0fdf4;"><td style="padding:8px 12px;font-weight:bold;border:1px solid #d1e7dd;width:150px;">Token</td>'
            . '<td style="padding:8px 12px;border:1px solid #d1e7dd;font-family:monospace;">' . htmlspecialchars($token) . '</td></tr>'
            . '<tr><td style="padding:8px 12px;font-weight:bold;border:1px solid #d1e7dd;">Indirizzo</td><td style="padding:8px 12px;border:1px solid #d1e7dd;">' . $indirizzoEsc . '</td></tr>'
            . '<tr style="background:#f0fdf4;"><td style="padding:8px 12px;font-weight:bold;border:1px solid #d1e7dd;">Tipo di danno</td><td style="padding:8px 12px;border:1px solid #d1e7dd;">' . $tipoEsc . '</td></tr>'
            . '<tr><td style="padding:8px 12px;font-weight:bold;border:1px solid #d1e7dd;">Data</td><td style="padding:8px 12px;border:1px solid #d1e7dd;">' . $data_segn . '</td></tr>'
            . '<tr style="background:#f0fdf4;"><td style="padding:8px 12px;font-weight:bold;border:1px solid #d1e7dd;">Coordinate</td><td style="padding:8px 12px;border:1px solid #d1e7dd;">' . $lat . ', ' . $lng . '</td></tr>'
            . '</table>'
            . '<p style="margin:16px 0;"><a href="' . htmlspecialchars($urlPub) . '" style="display:inline-block;background:#057777;color:#fff;padding:10px 24px;text-decoration:none;border-radius:6px;font-weight:bold;font-size:14px;">Vedi segnalazione pubblica &rarr;</a></p>'
            // Sezione: COME PROCEDERE
            . '<hr style="border:none;border-top:2px solid #1a3a2a;margin:28px 0 20px;">'
            . '<h3 style="color:#1a3a2a;font-size:16px;margin-bottom:12px;">Come segnalare il danno alle autorit&agrave;</h3>'
            . '<p style="font-size:13px;color:#555;">Ora che il tuo dossier &egrave; pronto, puoi inviarlo agli enti competenti. Hai diverse opzioni:</p>'
            // Opzione 1: PEC
            . '<div style="background:#f8f9fa;border-left:4px solid #1a3a2a;padding:12px 16px;margin:12px 0;border-radius:0 4px 4px 0;">'
            . '<h4 style="margin:0 0 6px;font-size:14px;color:#1a3a2a;">1. Invio tramite PEC (raccomandata digitale)</h4>'
            . '<p style="margin:0;font-size:13px;color:#555;">La PEC ha valore di raccomandata con ricevuta di ritorno. Invia il dossier PDF allegato alla PEC del tuo Comune. '
            . 'Trovi gli indirizzi PEC sulla pagina della tua segnalazione.</p>'
            . '</div>'
            // Opzione 2: Email ordinaria
            . '<div style="background:#f8f9fa;border-left:4px solid #057777;padding:12px 16px;margin:12px 0;border-radius:0 4px 4px 0;">'
            . '<h4 style="margin:0 0 6px;font-size:14px;color:#057777;">2. Invio tramite email ordinaria</h4>'
            . '<p style="margin:0;font-size:13px;color:#555;">Puoi inviare la segnalazione anche via email ordinaria. Non ha valore legale di raccomandata, ma il Comune &egrave; comunque tenuto a rispondere ai sensi della Legge 241/1990.</p>'
            . '</div>'
            // Opzione 3: Dalla pagina
            . '<div style="background:#f8f9fa;border-left:4px solid #6fbe95;padding:12px 16px;margin:12px 0;border-radius:0 4px 4px 0;">'
            . '<h4 style="margin:0 0 6px;font-size:14px;color:#1a3a2a;">3. Invio diretto dalla pagina LINFA</h4>'
            . '<p style="margin:0;font-size:13px;color:#555;">Dalla <a href="' . htmlspecialchars($urlPub) . '" style="color:#057777;">pagina della tua segnalazione</a> puoi inviare l\'email direttamente al Comune con un click.</p>'
            . '</div>'
            // Testo suggerito per l'oggetto
            . '<hr style="border:none;border-top:1px solid #e0e0e0;margin:24px 0 16px;">'
            . '<h3 style="color:#1a3a2a;font-size:15px;margin-bottom:10px;">Testo suggerito per PEC / email</h3>'
            . '<p style="font-size:12px;color:#888;margin-bottom:8px;"><strong>Oggetto:</strong></p>'
            . '<div style="background:#f0fdf4;border:1px solid #bbf7d0;padding:10px 14px;border-radius:6px;font-size:13px;font-family:monospace;margin-bottom:12px;">'
            . htmlspecialchars($testoOggetto)
            . '</div>'
            . '<p style="font-size:12px;color:#888;margin-bottom:8px;"><strong>Corpo del messaggio:</strong></p>'
            . '<div style="background:#f0fdf4;border:1px solid #bbf7d0;padding:10px 14px;border-radius:6px;font-size:13px;line-height:1.6;margin-bottom:12px;white-space:pre-wrap;">'
            . htmlspecialchars($testoCorpo)
            . '</div>'
            . '<p style="font-size:12px;color:#888;">Ricordati di allegare il file PDF del dossier che trovi in allegato a questa email.</p>'
            // Riferimenti normativi
            . '<hr style="border:none;border-top:1px solid #e0e0e0;margin:24px 0 16px;">'
            . '<h3 style="color:#1a3a2a;font-size:15px;margin-bottom:10px;">Riferimenti normativi</h3>'
            . '<ul style="font-size:13px;color:#444;padding-left:20px;line-height:1.8;">'
            . '<li><strong>Art. 9 della Costituzione</strong> — Tutela dell\'ambiente, della biodiversit&agrave; e degli ecosistemi</li>'
            . '<li><strong>Art. 635 del Codice Penale</strong> — Danneggiamento di cose mobili e immobili</li>'
            . '<li><strong>D.Lgs. 42/2004</strong>, artt. 134, 146, 181 — Codice dei Beni Culturali e del Paesaggio</li>'
            . '<li><strong>Legge 10/2013</strong>, art. 7 — Norme per lo sviluppo degli spazi verdi urbani</li>'
            . '<li><strong>D.M. 10 marzo 2020</strong> — Criteri Ambientali Minimi (CAM) per il verde pubblico</li>'
            . '<li><strong>D.Lgs. 152/2006</strong>, artt. 300 e 311 — Norme in materia ambientale</li>'
            . '<li><strong>Legge 241/1990</strong> — Procedimento amministrativo (obbligo di risposta)</li>'
            . '</ul>'
            . '</div>'
            // Footer
            . '<div style="background:#f8f9fa;padding:16px 24px;border:1px solid #e0e0e0;border-top:none;border-radius:0 0 8px 8px;">'
            . '<p style="font-size:11px;color:#888;margin:0;">Questo messaggio &egrave; stato inviato perch&eacute; hai acconsentito a ricevere il PDF della tua segnalazione. '
            . 'Non utilizziamo la tua email per altri scopi.<br>'
            . '<a href="' . htmlspecialchars(BASE_URL) . '" style="color:#057777;">LINFA</a> &mdash; Piattaforma civica promossa da <a href="' . htmlspecialchars(OPERATOR_URL) . '" style="color:#057777;">' . htmlspecialchars(OPERATOR_NAME) . '</a>.</p>'
            . '</div></body></html>';

        $sent = $mailer->send(
            $email,
            'LINFA — Dossier segnalazione ' . $token,
            $htmlEmail,
            $privFull,
            'LINFA_dossier_' . $token . '.pdf'
        );

        if ($sent) {
            $emailSent = 1;
            $pdo->prepare('UPDATE reports SET email_sent = 1 WHERE token = :t')->execute([':t' => $token]);
        }
    } catch (Exception $e) {
        error_log('LINFA email error: ' . $e->getMessage());
    }
}

// ─────────────────────────────────────────────────────────────
// 9. Risposta JSON con token + PDF in base64 per download
// ─────────────────────────────────────────────────────────────
$pdfContent = file_get_contents($privFull);
$publicUrl  = BASE_URL . urlencode($token);

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'success'      => true,
    'token'        => $token,
    'manage_key'   => $manageKey,
    'public_url'   => $publicUrl,
    'email_sent'   => (bool) $emailSent,
    'pdf'          => base64_encode($pdfContent),
    'pdf_filename' => 'LINFA_dossier_' . $token . '.pdf',
], JSON_UNESCAPED_UNICODE);
exit;
