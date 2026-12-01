<?php
/**
 * ============================================================
 * PlasticPull — Importazione contatti Comuni italiani
 * ============================================================
 * Scarica il CSV ufficiale dal DAIT (Ministero dell'Interno)
 * e aggiorna il database degli enti PEC.
 * ============================================================
 */

// The session is started by config.php (includes/security.php) with its cookie settings
require_once __DIR__ . '/../config.php';

// Verifica login admin
if (!isset($_SESSION['pp_admin_user_id'])) {
    header('Location: index.php');
    exit;
}

// URL ufficiale CSV DAIT
define('DAIT_CSV_URL', 'https://dait.interno.gov.it/territorio-e-autonomie-locali/sut/open_data/elenco_contatti_comuni_italiani.csv');

$feedback = '';
$feedback_type = '';
$stats = ['nuovi' => 0, 'aggiornati' => 0, 'invariati' => 0, 'errori' => 0, 'totale_csv' => 0];

// Conta i record attuali
$current_count = 0;
$count_comuni = 0;
$count_altri = 0;
try {
    $current_count = (int) $pdo->query("SELECT COUNT(*) FROM enti_pec")->fetchColumn();
    $count_comuni = (int) $pdo->query("SELECT COUNT(*) FROM enti_pec WHERE tipo_ente = 'comune'")->fetchColumn();
    $count_altri = $current_count - $count_comuni;
} catch (PDOException $e) {
    $current_count = -1;
}

// --- Azione: upload CSV manuale ---
$_csv_override = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_csv') {
    if (!pp_csrf_verify_admin()) {
        $feedback = 'CSRF token non valido.';
        $feedback_type = 'err';
    } elseif (empty($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $feedback = 'Nessun file selezionato o errore nel caricamento.';
        $feedback_type = 'err';
    } else {
        $_csv_override = file_get_contents($_FILES['csv_file']['tmp_name']);
        $_POST['action'] = 'aggiorna_dait';
    }
}

// --- Azione: scarica e aggiorna ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'aggiorna_dait') {

    if (!isset($_csv_override) && !pp_csrf_verify_admin()) {
        $feedback = 'CSRF token non valido.';
        $feedback_type = 'err';
    } elseif ($current_count === -1) {
        $feedback = 'La tabella enti_pec non esiste. Importa prima database/schema.sql da phpMyAdmin.';
        $feedback_type = 'err';
    } else {

        // 1. Scarica il CSV dal DAIT (o usa upload manuale)
        if ($_csv_override !== null) {
            $csvContent = $_csv_override;
        } else {
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'header' => "User-Agent: PlasticPull/1.0\r\nAccept: text/csv\r\n",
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
            $feedback = 'Impossibile scaricare il CSV dal sito DAIT. Prova l\'upload manuale.';
            $feedback_type = 'err';
        } else {
            // Gestisci BOM UTF-8
            if (substr($csvContent, 0, 3) === "\xEF\xBB\xBF") {
                $csvContent = substr($csvContent, 3);
            }

            $lines = preg_split('/\r\n|\r|\n/', $csvContent);
            $lines = array_filter($lines, function ($l) { return trim($l) !== ''; });

            if (count($lines) < 2) {
                $feedback = 'Il CSV scaricato sembra vuoto.';
                $feedback_type = 'err';
            } else {
                // Rileva separatore
                $firstLine = reset($lines);
                $sep = (substr_count($firstLine, ';') >= 3) ? ';' : ',';

                // Parsa header
                $headerCols = str_getcsv($firstLine, $sep);
                $headerCols = array_map(function($h) { return strtolower(trim($h)); }, $headerCols);

                $idxNome = null; $idxProv = null; $idxMail = null; $idxPec = null;
                foreach ($headerCols as $i => $h) {
                    if (strpos($h, 'descrizione') !== false || $h === 'comune' || $h === 'nome') $idxNome = $i;
                    if ($h === 'prov.' || $h === 'prov' || $h === 'provincia') $idxProv = $i;
                    if ($h === 'mail' || $h === 'email') $idxMail = $i;
                    if ($h === 'pec') $idxPec = $i;
                }

                if ($idxNome === null || $idxProv === null || $idxPec === null) {
                    $feedback = 'Struttura CSV non riconosciuta. Header: ' . implode(', ', $headerCols);
                    $feedback_type = 'err';
                } else {
                    array_shift($lines);
                    $stats['totale_csv'] = count($lines);

                    $stmtFind = $pdo->prepare("
                        SELECT id, pec, email_ordinaria FROM enti_pec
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
                        $pec_val    = strtolower(trim($cols[$idxPec] ?? ''));

                        if ($nomeComune === '' || strlen($provincia) !== 2) { $stats['errori']++; continue; }

                        $nomeFormattato = 'Comune di ' . ucwords(strtolower($nomeComune));
                        $nomeOriginale  = ucwords(strtolower($nomeComune));

                        if ($mail && strpos($mail, '@') === false) $mail = '';
                        if ($pec_val && strpos($pec_val, '@') === false) $pec_val = '';
                        if (!$pec_val && !$mail) { $stats['errori']++; continue; }

                        $stmtFind->execute([':prov' => $provincia, ':nome1' => $nomeFormattato, ':nome2' => $nomeOriginale]);
                        $existing = $stmtFind->fetch();

                        if ($existing) {
                            $needsUpdate = false;
                            $newPec   = $existing['pec'];
                            $newEmail = $existing['email_ordinaria'];

                            if ($pec_val && $existing['pec'] !== $pec_val) { $newPec = $pec_val; $needsUpdate = true; }
                            if ($mail && $existing['email_ordinaria'] !== $mail) { $newEmail = $mail; $needsUpdate = true; }

                            if ($needsUpdate) {
                                $stmtUpdate->execute([':pec' => $newPec ?: null, ':email' => $newEmail ?: null, ':id' => $existing['id']]);
                                $stats['aggiornati']++;
                            } else {
                                $stats['invariati']++;
                            }
                        } else {
                            $pecToInsert = $pec_val ?: $mail;
                            $stmtInsert->execute([':nome' => $nomeFormattato, ':prov' => $provincia, ':pec' => $pecToInsert, ':email' => $mail ?: null]);
                            $stats['nuovi']++;
                        }
                    }

                    $pdo->commit();

                    $current_count = (int) $pdo->query("SELECT COUNT(*) FROM enti_pec")->fetchColumn();
                    $count_comuni = (int) $pdo->query("SELECT COUNT(*) FROM enti_pec WHERE tipo_ente = 'comune'")->fetchColumn();
                    $count_altri = $current_count - $count_comuni;

                    $feedback = "Aggiornamento completato! "
                        . $stats['totale_csv'] . " comuni nel CSV, "
                        . $stats['nuovi'] . " nuovi, "
                        . $stats['aggiornati'] . " aggiornati, "
                        . $stats['invariati'] . " invariati"
                        . ($stats['errori'] ? ", " . $stats['errori'] . " scartati" : "") . ".";
                    $feedback_type = 'ok';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Importa PEC — PlasticPull Admin</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Manrope', sans-serif; color: #343F52; background: #f5f7fa; }
        .pp-nav { background: #21262C; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        .pp-nav-brand { font-size: 18px; font-weight: 700; color: #2f748e; text-decoration: none; }
        .pp-nav-links { display: flex; gap: 18px; align-items: center; list-style: none; }
        .pp-nav-links a { color: #CACACA; text-decoration: none; font-size: 14px; }
        .pp-nav-links a:hover { color: #2f748e; }
        .wrap { max-width: 860px; margin: 0 auto; padding: 30px 20px; }
        .card { background: #fff; border-radius: 8px; padding: 24px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,.05); }
        .card h2 { font-size: 16px; font-weight: 700; margin-bottom: 4px; color: #21262C; }
        .card p.desc { font-size: 13px; color: #60697B; margin-bottom: 16px; }
        .card p.desc a { color: #2f748e; }
        .btn { display: inline-block; padding: 8px 18px; border: none; border-radius: 5px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; text-decoration: none; }
        .btn-primary { background: #2f748e; color: #fff; }
        .btn-secondary { background: #6c757d; color: #fff; }
        .alert { padding: 12px 16px; border-radius: 5px; margin-bottom: 16px; font-size: 14px; }
        .alert-ok { background: #d4edda; color: #155724; }
        .alert-err { background: #f8d7da; color: #842029; }
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 16px; }
        .stat-box { background: #f5f7fa; border-radius: 8px; padding: 16px; text-align: center; }
        .stat-box .num { font-size: 1.5rem; font-weight: 800; color: #21262C; }
        .stat-box .label { font-size: 0.75rem; color: #60697B; }
        .info-box { background: #e8f4f8; padding: 12px 16px; border-radius: 5px; margin-bottom: 16px; font-size: 13px; color: #0c4a6e; }
        .info-box strong { display: block; margin-bottom: 4px; }
        input[type="file"], input[type="email"] { padding: 7px 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 13px; font-family: inherit; }
        footer { text-align: center; padding: 18px; font-size: 12px; color: #60697B; border-top: 1px solid #e0e0e0; margin-top: 40px; }
        @media(max-width:768px) { .stats-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<nav class="pp-nav">
    <a class="pp-nav-brand" href="index.php">PlasticPull Admin</a>
    <ul class="pp-nav-links">
        <li><a href="index.php?tab=pec">&larr; Torna a Enti PEC</a></li>
        <li><a href="<?php echo rtrim(BASE_URL, '/'); ?>/" target="_blank">Sito &nearr;</a></li>
    </ul>
</nav>

<div class="wrap">
    <h1 style="font-size:22px;font-weight:700;margin-bottom:8px;">Importa PEC Comuni italiani</h1>
    <p style="font-size:13px;color:#60697B;margin-bottom:24px;">Scarica il CSV ufficiale dal DAIT (Ministero dell'Interno) e aggiorna il database.</p>

    <?php if ($feedback): ?>
        <div class="alert alert-<?php echo $feedback_type; ?>"><?php echo htmlspecialchars($feedback); ?></div>
    <?php endif; ?>

    <!-- Stato attuale -->
    <div class="card">
        <h2>Stato attuale del database</h2>
        <p class="desc">Enti PEC attualmente presenti nel sistema.</p>
        <div class="stats-grid">
            <div class="stat-box">
                <div class="num"><?php echo $current_count; ?></div>
                <div class="label">Enti totali</div>
            </div>
            <div class="stat-box">
                <div class="num" style="color:#2f748e;"><?php echo $count_comuni; ?></div>
                <div class="label">Comuni</div>
            </div>
            <div class="stat-box">
                <div class="num" style="color:#6c757d;"><?php echo $count_altri; ?></div>
                <div class="label">Altri enti</div>
            </div>
        </div>
    </div>

    <!-- Download automatico -->
    <div class="card">
        <h2>Scarica dal DAIT e aggiorna</h2>
        <p class="desc">
            Scarica automaticamente il CSV ufficiale dal
            <a href="https://dait.interno.gov.it/territorio-e-autonomie-locali/sut/open_data/elenco_contatti_comuni_italiani_csv.php" target="_blank" rel="noopener">DAIT — Ministero dell'Interno</a>
            e aggiorna il database. I record esistenti vengono aggiornati solo se i dati sono cambiati.
        </p>
        <div class="info-box">
            <strong>Come funziona:</strong>
            Il sistema scarica il CSV, confronta ogni comune con il database: se la PEC o la mail mancano le aggiunge, se sono cambiate le aggiorna, se il comune non esiste lo inserisce.
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="aggiorna_dait">
            <?php echo pp_csrf_field_admin(); ?>
            <button type="submit" class="btn btn-primary" data-call="submitOnce" data-args="[&quot;Scaricamento in corso...&quot;]">
                Scarica CSV dal DAIT e aggiorna database
            </button>
        </form>
    </div>

    <!-- Upload manuale -->
    <div class="card">
        <h2>Upload CSV manuale</h2>
        <p class="desc">
            Se il download automatico non funziona, scarica il CSV dal
            <a href="https://dait.interno.gov.it/territorio-e-autonomie-locali/sut/open_data/elenco_contatti_comuni_italiani_csv.php" target="_blank" rel="noopener">sito DAIT</a>
            e caricalo qui.
        </p>
        <form method="POST" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:center;">
            <input type="hidden" name="action" value="upload_csv">
            <?php echo pp_csrf_field_admin(); ?>
            <input type="file" name="csv_file" accept=".csv,.txt" required style="max-width:350px;">
            <button type="submit" class="btn btn-secondary">Carica e aggiorna</button>
        </form>
    </div>
</div>

<footer>&copy; <?php echo date('Y'); ?> PlasticPull — Admin Panel</footer>

<script src="../assets/actions.js"></script>
</body>
</html>
