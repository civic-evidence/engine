<?php
/**
 * ============================================================
 * LINFA — Aggiornamento automatico contatti Comuni italiani
 * ============================================================
 * Scarica il CSV ufficiale dal DAIT (Ministero dell'Interno)
 * e aggiorna il database degli enti PEC senza sovrascrivere
 * i dati già presenti.
 * ============================================================
 */

session_start();
require_once __DIR__ . '/../config.php';

// URL ufficiale CSV DAIT
define('DAIT_CSV_URL', 'https://dait.interno.gov.it/territorio-e-autonomie-locali/sut/open_data/elenco_contatti_comuni_italiani.csv');

// --- Gestione logout ---
if (isset($_GET['logout'])) {
    unset($_SESSION['admin_logged']);
    header('Location: index.php');
    exit;
}

// --- Gestione login ---
$login_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    // 07/10/2026: come admin/index.php, una ADMIN_PASSWORD vuota non apre piu' l'accesso
    if (defined('ADMIN_PASSWORD') && ADMIN_PASSWORD !== '' && hash_equals(ADMIN_PASSWORD, (string)($_POST['password'] ?? ''))) {
        $_SESSION['admin_logged'] = true;
    } else {
        $login_error = 'Password errata.';
    }
}

if (empty($_SESSION['admin_logged'])) {
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LINFA — Import Comuni</title>
    <link rel="icon" href="https://piantando.it/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/theme.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-md linfa-navbar linfa-navbar--admin">
        <div class="container">
            <a class="navbar-brand text-white linfa-logo" href="index.php">LINFA <small style="font-size:0.55em;font-weight:400;opacity:0.7;">Admin</small></a>
            <ul class="navbar-nav ms-auto gap-2">
                <li class="nav-item"><a class="nav-link text-white" href="../" target="_blank" rel="noopener">Sito &nearr;</a></li>
            </ul>
        </div>
    </nav>
    <div class="container" style="max-width: 420px; margin-top: 100px;">
        <div class="card shadow-sm"><div class="card-body p-6">
            <h2 class="mb-4 text-center">Accesso Admin</h2>
            <?php if ($login_error): ?><div class="alert alert-danger"><?= htmlspecialchars($login_error) ?></div><?php endif; ?>
            <form method="POST">
                <input type="hidden" name="action" value="login">
                <div class="mb-4">
                    <label for="password" class="form-label fw-medium">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Inserisci la password" required autofocus>
                </div>
                <button type="submit" class="btn btn-primary w-100">Accedi</button>
            </form>
        </div></div>
    </div>
</body></html>
<?php exit; }

// ===========================================================
// AREA AUTENTICATA
// ===========================================================

$feedback = '';
$feedback_type = '';
$stats = ['nuovi' => 0, 'aggiornati' => 0, 'invariati' => 0, 'errori' => 0, 'totale_csv' => 0];

// Conta i record attuali
$current_count = 0;
$count_comuni = 0;
$count_sovr = 0;
try {
    $current_count = (int) $pdo->query("SELECT COUNT(*) FROM enti_pec")->fetchColumn();
    $count_comuni = (int) $pdo->query("SELECT COUNT(*) FROM enti_pec WHERE tipo_ente = 'comune'")->fetchColumn();
    $count_sovr = (int) $pdo->query("SELECT COUNT(*) FROM enti_pec WHERE tipo_ente = 'sovrintendenza'")->fetchColumn();
} catch (PDOException $e) {
    $current_count = -1;
}

// Conteggi per le tab (coerenti con index.php)
$counts_rep = $pdo->query("SELECT status, COUNT(*) as cnt FROM reports GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$count_all_rep = array_sum($counts_rep);
$count_pec_tab = $current_count >= 0 ? $current_count : 0;
$count_emails_total = 0;
try {
    $count_emails_total = (int) $pdo->query("SELECT COUNT(*) FROM email_log")->fetchColumn();
} catch (Exception $e) {}

// --- Azione: upload CSV manuale → prepara contenuto per il blocco aggiorna_dait ---
$_csv_override = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_csv') {
    if (empty($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $feedback = 'Nessun file selezionato o errore nel caricamento.';
        $feedback_type = 'danger';
    } else {
        $_csv_override = file_get_contents($_FILES['csv_file']['tmp_name']);
        // Forza l'azione aggiorna_dait per riutilizzare la stessa logica
        $_POST['action'] = 'aggiorna_dait';
    }
}

// --- Azione: scarica e aggiorna ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'aggiorna_dait') {

    if ($current_count === -1) {
        $feedback = 'La tabella enti_pec non esiste. Importa prima database/schema_pec.sql da phpMyAdmin.';
        $feedback_type = 'danger';
    } else {

        // 1. Scarica il CSV dal DAIT (o usa upload manuale)
        if ($_csv_override !== null) {
            $csvContent = $_csv_override;
        } else {
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'header' => "User-Agent: LINFA-CivicTech/1.0\r\nAccept: text/csv\r\n",
                    'timeout' => 30,
                    'follow_location' => true,
                ],
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ]
            ]);
            $csvContent = @file_get_contents(DAIT_CSV_URL, false, $ctx);
        }

        if ($csvContent === false) {
            $feedback = 'Impossibile scaricare il CSV dal sito DAIT. Verifica la connessione o riprova più tardi. Puoi provare l\'upload manuale.';
            $feedback_type = 'danger';
        } else {
            // Gestisci BOM UTF-8
            if (substr($csvContent, 0, 3) === "\xEF\xBB\xBF") {
                $csvContent = substr($csvContent, 3);
            }

            $lines = preg_split('/\r\n|\r|\n/', $csvContent);
            $lines = array_filter($lines, function ($l) { return trim($l) !== ''; });

            if (count($lines) < 2) {
                $feedback = 'Il CSV scaricato sembra vuoto.';
                $feedback_type = 'danger';
            } else {
                // Rileva separatore (il DAIT usa ;)
                $firstLine = reset($lines);
                $sep = (substr_count($firstLine, ';') >= 3) ? ';' : ',';

                // Parsa header per trovare le colonne
                $headerCols = str_getcsv($firstLine, $sep);
                $headerCols = array_map(function($h) { return strtolower(trim($h)); }, $headerCols);

                // Cerca indici colonne (formato: NR.;DESCRIZIONE COMUNE;PROV.;MAIL;PEC;TELEFONO;FAX)
                $idxNome  = null;
                $idxProv  = null;
                $idxMail  = null;
                $idxPec   = null;

                foreach ($headerCols as $i => $h) {
                    if (strpos($h, 'descrizione') !== false || $h === 'comune' || $h === 'nome') $idxNome = $i;
                    if ($h === 'prov.' || $h === 'prov' || $h === 'provincia') $idxProv = $i;
                    if ($h === 'mail' || $h === 'email') $idxMail = $i;
                    if ($h === 'pec') $idxPec = $i;
                }

                if ($idxNome === null || $idxProv === null || $idxPec === null) {
                    $feedback = 'Struttura CSV non riconosciuta. Header trovati: ' . implode(', ', $headerCols);
                    $feedback_type = 'danger';
                } else {

                    // Rimuovi header
                    array_shift($lines);
                    $stats['totale_csv'] = count($lines);

                    // Prepara statements
                    $stmtFind = $pdo->prepare("
                        SELECT id, pec, email_ordinaria
                        FROM enti_pec
                        WHERE tipo_ente = 'comune' AND provincia = :prov
                          AND (nome_ente = :nome1 OR nome_ente = :nome2)
                        LIMIT 1
                    ");

                    $stmtInsert = $pdo->prepare("
                        INSERT INTO enti_pec (nome_ente, tipo_ente, provincia, pec, email_ordinaria)
                        VALUES (:nome, 'comune', :prov, :pec, :email)
                    ");

                    $stmtUpdate = $pdo->prepare("
                        UPDATE enti_pec SET pec = :pec, email_ordinaria = :email WHERE id = :id
                    ");

                    $pdo->beginTransaction();

                    foreach ($lines as $line) {
                        $cols = str_getcsv($line, $sep);

                        $nomeComune = trim($cols[$idxNome] ?? '');
                        $provincia  = strtoupper(trim($cols[$idxProv] ?? ''));
                        $mail       = strtolower(trim($cols[$idxMail] ?? ''));
                        $pec        = strtolower(trim($cols[$idxPec] ?? ''));

                        if ($nomeComune === '' || strlen($provincia) !== 2) {
                            $stats['errori']++;
                            continue;
                        }

                        // Normalizza nome: "ABANO TERME" -> "Comune di Abano Terme"
                        $nomeFormattato = 'Comune di ' . ucwords(strtolower($nomeComune));
                        $nomeOriginale = ucwords(strtolower($nomeComune));

                        // Pulisci mail e pec
                        if ($mail && strpos($mail, '@') === false) $mail = '';
                        if ($pec && strpos($pec, '@') === false) $pec = '';

                        // Se non c'è né PEC né mail, salta
                        if (!$pec && !$mail) {
                            $stats['errori']++;
                            continue;
                        }

                        // Cerca se il comune esiste già
                        $stmtFind->execute([
                            ':prov'  => $provincia,
                            ':nome1' => $nomeFormattato,
                            ':nome2' => $nomeOriginale,
                        ]);
                        $existing = $stmtFind->fetch();

                        if ($existing) {
                            // Aggiorna solo se mancano dati
                            $needsUpdate = false;
                            $newPec   = $existing['pec'];
                            $newEmail = $existing['email_ordinaria'];

                            if ((!$existing['pec'] || $existing['pec'] === '') && $pec) {
                                $newPec = $pec;
                                $needsUpdate = true;
                            }
                            if ((!$existing['email_ordinaria'] || $existing['email_ordinaria'] === '') && $mail) {
                                $newEmail = $mail;
                                $needsUpdate = true;
                            }
                            // Se il CSV ha una PEC e il DB ha una PEC diversa, aggiorna comunque
                            // (il CSV ufficiale è più attendibile)
                            if ($pec && $existing['pec'] !== $pec) {
                                $newPec = $pec;
                                $needsUpdate = true;
                            }
                            if ($mail && $existing['email_ordinaria'] !== $mail) {
                                $newEmail = $mail;
                                $needsUpdate = true;
                            }

                            if ($needsUpdate) {
                                $stmtUpdate->execute([
                                    ':pec'   => $newPec ?: null,
                                    ':email' => $newEmail ?: null,
                                    ':id'    => $existing['id'],
                                ]);
                                $stats['aggiornati']++;
                            } else {
                                $stats['invariati']++;
                            }
                        } else {
                            // Inserisci nuovo
                            // Se non c'è PEC, usa la mail come placeholder
                            $pecToInsert = $pec ?: $mail;
                            $stmtInsert->execute([
                                ':nome'  => $nomeFormattato,
                                ':prov'  => $provincia,
                                ':pec'   => $pecToInsert,
                                ':email' => $mail ?: null,
                            ]);
                            $stats['nuovi']++;
                        }
                    }

                    $pdo->commit();

                    // Ricarica conteggi
                    $current_count = (int) $pdo->query("SELECT COUNT(*) FROM enti_pec")->fetchColumn();
                    $count_comuni = (int) $pdo->query("SELECT COUNT(*) FROM enti_pec WHERE tipo_ente = 'comune'")->fetchColumn();
                    $count_sovr = (int) $pdo->query("SELECT COUNT(*) FROM enti_pec WHERE tipo_ente = 'sovrintendenza'")->fetchColumn();

                    $feedback = "Aggiornamento completato! "
                        . $stats['totale_csv'] . " comuni nel CSV, "
                        . $stats['nuovi'] . " nuovi inseriti, "
                        . $stats['aggiornati'] . " aggiornati, "
                        . $stats['invariati'] . " invariati"
                        . ($stats['errori'] ? ", " . $stats['errori'] . " righe scartate" : "") . ".";
                    $feedback_type = 'success';
                }
            }
        }
    }
}

// --- Azione: test email ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'test_email') {
    $testTo = trim($_POST['test_email'] ?? '');
    if ($testTo && filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
        require_once __DIR__ . '/../lib/phpmailer/LinfaMailer.php';
        $mailer = new LinfaMailer();
        $htmlTest = '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;padding:20px;">'
            . '<h2 style="color:#2e7d32;">LINFA — Test Email</h2>'
            . '<p>Se ricevi questa email, il sistema di invio funziona correttamente.</p>'
            . '<p>Data test: ' . date('d/m/Y H:i:s') . '</p>'
            . '<p style="color:#888;font-size:12px;">Inviata da: ' . SMTP_FROM . ' via ' . (SMTP_HOST ?: 'PHP mail()') . '</p>'
            . '</body></html>';
        $ok = $mailer->send($testTo, 'LINFA — Test invio email', $htmlTest);
        $feedback = $ok
            ? "Email di test inviata a $testTo. Controlla la casella (anche lo spam)."
            : "Invio fallito. Controlla i log del server (error_log) per i dettagli.";
        $feedback_type = $ok ? 'success' : 'danger';
    } else {
        $feedback = 'Indirizzo email non valido.';
        $feedback_type = 'danger';
    }
}

?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LINFA — Strumenti Admin</title>
    <link rel="icon" href="https://piantando.it/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/theme.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-md linfa-navbar linfa-navbar--admin">
        <div class="container">
            <a class="navbar-brand text-white linfa-logo" href="index.php">LINFA <small style="font-size:0.55em;font-weight:400;opacity:0.7;">Admin</small></a>
            <ul class="navbar-nav ms-auto gap-2">
                <li class="nav-item"><a class="nav-link text-white" href="../" target="_blank" rel="noopener" style="font-size:0.82rem;">Sito &nearr;</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="index.php?logout=1">Esci</a></li>
            </ul>
        </div>
    </nav>

    <div class="container-xl py-6">
            
            <div class="admin-tabs mb-4">
                <a href="index.php?tab=segnalazioni">Segnalazioni (<?= $count_all_rep ?>)</a>
                <a href="index.php?tab=pec">Gestione PEC (<?= $count_pec_tab ?>)</a>
                <a href="index.php?tab=stats">Statistiche</a>
                <a href="index.php?tab=email_log">Email Log (<?= $count_emails_total ?>)</a>
                <a href="index.php?tab=impostazioni">Impostazioni</a>
                <a href="import_pec.php" class="active">Strumenti</a>
            </div>

        <div style="max-width: 860px;">
            <h1 class="display-6 mb-2">Strumenti di amministrazione</h1>
            <p class="text-muted mb-4">Aggiornamento database comuni e test email.</p>

            <?php if ($feedback): ?>
                <div class="alert alert-<?= $feedback_type ?>"><?= htmlspecialchars($feedback) ?></div>
            <?php endif; ?>
            
            <div class="card shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-1" style="color: #1a3a2a;">Aggiorna contatti Comuni italiani</h2>
                    <p class="text-muted mb-3" style="font-size: 0.85rem;">
                        Scarica automaticamente il CSV ufficiale dal
                        <a href="https://dait.interno.gov.it/territorio-e-autonomie-locali/sut/open_data/elenco_contatti_comuni_italiani_csv.php" target="_blank" rel="noopener">DAIT — Ministero dell'Interno</a>
                        e aggiorna il database degli enti.
                    </p>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <div style="background: #f0fdf4; border-radius: 0.5rem; padding: 1rem; text-align: center;">
                                <div style="font-size: 1.5rem; font-weight: 800; color: #1a3a2a;"><?= $current_count ?></div>
                                <div style="font-size: 0.75rem; color: var(--bs-gray-700);">Enti totali nel DB</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div style="background: #f0f9ff; border-radius: 0.5rem; padding: 1rem; text-align: center;">
                                <div style="font-size: 1.5rem; font-weight: 800; color: #057777;"><?= $count_comuni ?></div>
                                <div style="font-size: 0.75rem; color: var(--bs-gray-700);">Comuni</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div style="background: #fffbeb; border-radius: 0.5rem; padding: 1rem; text-align: center;">
                                <div style="font-size: 1.5rem; font-weight: 800; color: #b8860b;"><?= $count_sovr ?></div>
                                <div style="font-size: 0.75rem; color: var(--bs-gray-700);">Sovrintendenze</div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info mb-3" style="font-size: 0.82rem;">
                        <strong>Come funziona:</strong> Il sistema scarica il CSV dal sito del Ministero, confronta ogni comune con il database e:
                        se la PEC o la mail mancano le aggiunge, se sono cambiate le aggiorna, se il comune non esiste lo inserisce.
                        Le sovrintendenze gi&agrave; presenti non vengono toccate.
                    </div>

                    <form method="POST">
                        <input type="hidden" name="action" value="aggiorna_dait">
                        <button type="submit" class="btn btn-primary"
                                onclick="this.disabled=true; this.innerHTML='Scaricamento in corso...'; this.form.submit();">
                            Scarica CSV dal DAIT e aggiorna database
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="card shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-1" style="color: #1a3a2a;">Test invio email</h2>
                    <p class="text-muted mb-3" style="font-size: 0.85rem;">
                        Invia un'email di prova per verificare che il sistema di posta funzioni.
                        Metodo attuale: <strong><?= SMTP_HOST ? 'SMTP (' . SMTP_HOST . ')' : 'PHP mail()' ?></strong>
                        | From: <code><?= htmlspecialchars(SMTP_FROM) ?></code>
                    </p>
                    <form method="POST" class="d-flex gap-2">
                        <input type="hidden" name="action" value="test_email">
                        <input type="email" name="test_email" class="form-control" placeholder="tuo@email.com" required style="max-width: 300px;">
                        <button type="submit" class="btn btn-outline-primary">Invia test</button>
                    </form>
                </div>
            </div>
            
            <div class="card shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-1" style="color: #1a3a2a;">Upload CSV manuale</h2>
                    <p class="text-muted mb-3" style="font-size: 0.85rem;">
                        Se il download automatico non funziona, puoi scaricare il CSV manualmente dal
                        <a href="https://dait.interno.gov.it/territorio-e-autonomie-locali/sut/open_data/elenco_contatti_comuni_italiani_csv.php" target="_blank" rel="noopener">sito DAIT</a>
                        e caricarlo qui.
                    </p>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="upload_csv">
                        <div class="d-flex gap-2">
                            <input type="file" name="csv_file" class="form-control" accept=".csv,.txt" required style="max-width: 350px;">
                            <button type="submit" class="btn btn-outline-primary">Carica e aggiorna</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>

    <footer class="site-footer site-footer--admin"><div class="container"><p class="mb-0">LINFA &mdash; Pannello di Amministrazione</p></div></footer>

</body>
</html>
