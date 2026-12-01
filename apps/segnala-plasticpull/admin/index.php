<?php
/**
 * ============================================================
 * PlasticPull — Admin Panel
 * ============================================================
 */

// The session is started by config.php (includes/security.php) with its cookie settings
require_once __DIR__ . '/../config.php';

$is_logged_in = isset($_SESSION['pp_admin_user_id']);

// ============================================================================
// POST HANDLER
// ============================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        handle_login();
    } elseif ($is_logged_in) {
        if (!pp_csrf_verify_admin()) {
            $_SESSION['pp_error'] = 'CSRF token non valido.';
            redirect_to_admin();
        }

        switch ($action) {
            case 'logout':   handle_logout(); break;
            case 'approve':  handle_approve(); break;
            case 'reject':   handle_reject(); break;
            case 'delete':   handle_delete(); break;
            case 'save_settings': handle_save_settings(); break;
            case 'add_user':    handle_add_user(); break;
            case 'delete_user': handle_delete_user(); break;
            case 'save_pec':    handle_save_pec(); break;
            case 'delete_pec':  handle_delete_pec(); break;
        }
    } else {
        $_SESSION['pp_error'] = 'Non autorizzato.';
        redirect_to_admin();
    }
}

// ============================================================================
// HANDLERS
// ============================================================================

function handle_login() {
    global $pdo;

    // Three failed attempts per hour for each address; successful logins are not counted
    if (!pp_rate_limit('admin_login', 3, 3600, false)) {
        $_SESSION['pp_error'] = 'Accesso bloccato. Riprova più tardi.';
        redirect_to_admin();
    }

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $_SESSION['pp_error'] = 'Email e password sono obbligatori.';
        redirect_to_admin();
    }

    try {
        $stmt = $pdo->prepare('SELECT id, email, password_hash, ruolo FROM admin_users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Passwords are stored as hashes only (password_hash)
        $ok = $user && password_verify($password, (string) $user['password_hash']);
        if ($ok) {
            session_regenerate_id(true);
            $_SESSION['pp_admin_user_id'] = $user['id'];
            $_SESSION['pp_admin_email']   = $user['email'];
            $_SESSION['pp_admin_ruolo']   = $user['ruolo'];
            $_SESSION['pp_success']       = 'Accesso effettuato.';
            redirect_to_admin();
        }
    } catch (PDOException $e) {
        error_log('Admin login query error: ' . $e->getMessage());
    }

    pp_rate_limit('admin_login', 3, 3600);
    $_SESSION['pp_error'] = 'Email o password non validi.';
    redirect_to_admin();
}

function handle_logout() {
    session_destroy();
    redirect_to_admin();
}

function handle_approve() {
    global $pdo;
    $id = intval($_POST['report_id'] ?? 0);
    if ($id <= 0) { $_SESSION['pp_error'] = 'ID non valido.'; redirect_to_admin(); }
    try {
        $pdo->prepare('UPDATE reports SET status = ? WHERE id = ?')->execute(['approved', $id]);
        $_SESSION['pp_success'] = 'Segnalazione approvata.';
    } catch (PDOException $e) {
        error_log('Approve error: ' . $e->getMessage());
        $_SESSION['pp_error'] = 'Errore durante l\'approvazione.';
    }
    redirect_to_admin('?tab=segnalazioni');
}

function handle_reject() {
    global $pdo;
    $id = intval($_POST['report_id'] ?? 0);
    if ($id <= 0) { $_SESSION['pp_error'] = 'ID non valido.'; redirect_to_admin(); }
    try {
        $pdo->prepare('UPDATE reports SET status = ? WHERE id = ?')->execute(['rejected', $id]);
        $_SESSION['pp_success'] = 'Segnalazione rifiutata.';
    } catch (PDOException $e) {
        error_log('Reject error: ' . $e->getMessage());
        $_SESSION['pp_error'] = 'Errore durante il rifiuto.';
    }
    redirect_to_admin('?tab=segnalazioni');
}

function handle_delete() {
    global $pdo;
    $id = intval($_POST['report_id'] ?? 0);
    if ($id <= 0) { $_SESSION['pp_error'] = 'ID non valido.'; redirect_to_admin(); }
    try {
        // The files and the email log of the report are removed with the row
        $stmt = $pdo->prepare('SELECT token, photo_paths, public_pdf_path, private_pdf_path FROM reports WHERE id = ?');
        $stmt->execute([$id]);
        if ($row = $stmt->fetch()) {
            require_once __DIR__ . '/../includes/files.php';
            pp_delete_report_files($row);
            $pdo->prepare('DELETE FROM email_log WHERE report_token = ?')->execute([$row['token']]);
        }
        $pdo->prepare('DELETE FROM reports WHERE id = ?')->execute([$id]);
        $_SESSION['pp_success'] = 'Segnalazione eliminata.';
    } catch (PDOException $e) {
        error_log('Delete error: ' . $e->getMessage());
        $_SESSION['pp_error'] = 'Errore durante l\'eliminazione.';
    }
    redirect_to_admin('?tab=segnalazioni');
}

function handle_save_settings() {
    global $pdo;
    $settings = [
        'report_expiry_days'        => intval($_POST['report_expiry_days'] ?? 30),
        'max_reports_per_cf_weekly'  => intval($_POST['max_reports_per_cf_weekly'] ?? 5),
        'max_emails_per_report'      => intval($_POST['max_emails_per_report'] ?? 10),
        'telegram_bot_token'         => trim($_POST['telegram_bot_token'] ?? ''),
        'telegram_chat_id'           => trim($_POST['telegram_chat_id'] ?? ''),
    ];
    try {
        foreach ($settings as $k => $v) {
            $pdo->prepare('INSERT INTO pp_settings (setting_key, setting_value) VALUES (?, ?)
                           ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)')
                 ->execute([$k, $v]);
        }
        $_SESSION['pp_success'] = 'Impostazioni salvate.';
    } catch (PDOException $e) {
        error_log('Settings save error: ' . $e->getMessage());
        $_SESSION['pp_error'] = 'Errore nel salvataggio.';
    }
    redirect_to_admin('?tab=impostazioni');
}

function handle_add_user() {
    global $pdo;
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $ruolo    = $_POST['ruolo'] ?? 'editor';

    if (!$email || !$password) {
        $_SESSION['pp_error'] = 'Email e password sono obbligatori.';
        redirect_to_admin('?tab=utenti');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['pp_error'] = 'Email non valida.';
        redirect_to_admin('?tab=utenti');
    }
    if (!in_array($ruolo, ['admin', 'editor'])) $ruolo = 'editor';

    try {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $pdo->prepare('INSERT INTO admin_users (email, password_hash, ruolo) VALUES (?, ?, ?)')
             ->execute([$email, $hash, $ruolo]);
        $_SESSION['pp_success'] = 'Utente aggiunto.';
    } catch (PDOException $e) {
        $_SESSION['pp_error'] = strpos($e->getMessage(), 'Duplicate') !== false
            ? 'Email già registrata.' : 'Errore durante l\'aggiunta.';
        error_log('Add user error: ' . $e->getMessage());
    }
    redirect_to_admin('?tab=utenti');
}

function handle_delete_user() {
    global $pdo;
    $uid = intval($_POST['user_id'] ?? 0);
    if ($uid <= 0) { $_SESSION['pp_error'] = 'ID non valido.'; redirect_to_admin('?tab=utenti'); }
    if ($uid === ($_SESSION['pp_admin_user_id'] ?? -1)) {
        $_SESSION['pp_error'] = 'Non puoi eliminare il tuo account.';
        redirect_to_admin('?tab=utenti');
    }
    try {
        $pdo->prepare('DELETE FROM admin_users WHERE id = ?')->execute([$uid]);
        $_SESSION['pp_success'] = 'Utente eliminato.';
    } catch (PDOException $e) {
        error_log('Delete user error: ' . $e->getMessage());
        $_SESSION['pp_error'] = 'Errore durante l\'eliminazione.';
    }
    redirect_to_admin('?tab=utenti');
}

function handle_save_pec() {
    global $pdo;
    $pecId      = (int) ($_POST['pec_id'] ?? 0);
    $nomeEnte   = trim($_POST['nome_ente'] ?? '');
    $pec        = trim($_POST['pec'] ?? '');
    $emailOrd   = trim($_POST['email_ordinaria'] ?? '');
    $tipo       = $_POST['tipo_ente'] ?? 'comune';
    $provincia  = strtoupper(trim($_POST['provincia'] ?? ''));

    if (!$nomeEnte || !$pec) {
        $_SESSION['pp_error'] = 'Nome ente e PEC sono obbligatori.';
        redirect_to_admin('?tab=pec');
    }
    if (!in_array($tipo, ['comune', 'provincia', 'regione', 'altro'])) $tipo = 'comune';

    try {
        if ($pecId > 0) {
            $pdo->prepare('UPDATE enti_pec SET nome_ente=?, pec=?, email_ordinaria=?, tipo_ente=?, provincia=? WHERE id=?')
                ->execute([$nomeEnte, $pec, $emailOrd ?: null, $tipo, $provincia, $pecId]);
            $_SESSION['pp_success'] = 'Ente PEC aggiornato.';
        } else {
            $pdo->prepare('INSERT INTO enti_pec (nome_ente, pec, email_ordinaria, tipo_ente, provincia) VALUES (?,?,?,?,?)')
                ->execute([$nomeEnte, $pec, $emailOrd ?: null, $tipo, $provincia]);
            $_SESSION['pp_success'] = 'Nuovo ente PEC aggiunto.';
        }
    } catch (PDOException $e) {
        $_SESSION['pp_error'] = 'Errore nel salvataggio PEC.';
        error_log('Save PEC error: ' . $e->getMessage());
    }
    redirect_to_admin('?tab=pec');
}

function handle_delete_pec() {
    global $pdo;
    $pecId = (int) ($_POST['pec_id'] ?? 0);
    if ($pecId <= 0) {
        $_SESSION['pp_error'] = 'ID non valido.';
        redirect_to_admin('?tab=pec');
    }
    try {
        $pdo->prepare('DELETE FROM enti_pec WHERE id = ?')->execute([$pecId]);
        $_SESSION['pp_success'] = 'Ente PEC eliminato.';
    } catch (PDOException $e) {
        $_SESSION['pp_error'] = 'Errore durante l\'eliminazione.';
        error_log('Delete PEC error: ' . $e->getMessage());
    }
    redirect_to_admin('?tab=pec');
}

// ============================================================================
// HELPERS
// ============================================================================

function redirect_to_admin($path = '') {
    header('Location: ' . rtrim(BASE_URL, '/') . '/admin/' . ltrim($path, '/'));
    exit;
}

function pp_get_all_settings() {
    global $pdo;
    $defaults = [
        'report_expiry_days' => '30', 'max_reports_per_cf_weekly' => '5',
        'max_emails_per_report' => '10', 'telegram_bot_token' => '', 'telegram_chat_id' => ''
    ];
    try {
        $stmt = $pdo->query('SELECT setting_key, setting_value FROM pp_settings');
        while ($r = $stmt->fetch()) $defaults[$r['setting_key']] = $r['setting_value'];
    } catch (PDOException $e) {
        error_log('Get settings error: ' . $e->getMessage());
    }
    return $defaults;
}

function waste_label($t) {
    $l = ['plastica'=>'Plastica','ingombranti'=>'Ingombranti','edili'=>'Edili',
          'organici'=>'Organici','pericolosi'=>'Pericolosi','misti'=>'Misti','altro'=>'Altro'];
    return $l[$t] ?? ucfirst($t);
}

function status_badge($s) {
    $c = ['pending'=>'background:#ffc107;color:#000;','approved'=>'background:#28a745;color:#fff;','rejected'=>'background:#dc3545;color:#fff;'];
    return '<span style="display:inline-block;padding:4px 8px;border-radius:4px;font-size:12px;' . ($c[$s] ?? 'background:#6c757d;color:#fff;') . '">' . ucfirst($s) . '</span>';
}

// ============================================================================
// PAGE
// ============================================================================
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin — PlasticPull</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Manrope', sans-serif; color: #343F52; background: #f5f7fa; }
        .pp-nav { background: #21262C; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        .pp-nav-brand { font-size: 18px; font-weight: 700; color: #7cc0d9; }
        .pp-nav-links { display: flex; gap: 18px; align-items: center; list-style: none; }
        .pp-nav-links a, .pp-nav-links button { color: #CACACA; text-decoration: none; font-size: 14px; background: none; border: none; cursor: pointer; font-family: inherit; }
        .pp-nav-links a:hover, .pp-nav-links button:hover { color: #2f748e; }
        .wrap { max-width: 1200px; margin: 0 auto; padding: 30px 20px; }
        .tabs { display: flex; gap: 0; border-bottom: 2px solid #e0e0e0; margin-bottom: 24px; }
        .tab-btn { padding: 10px 20px; cursor: pointer; border: none; background: none; font-size: 14px; font-weight: 600; color: #60697B; border-bottom: 2px solid transparent; margin-bottom: -2px; font-family: inherit; }
        .tab-btn.active { color: #2f748e; border-bottom-color: #2f748e; }
        .tab { display: none; }
        .tab.active { display: block; }
        .card { background: #fff; border-radius: 8px; padding: 24px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,.05); }
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; margin-bottom: 4px; font-weight: 600; font-size: 13px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 9px 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; font-family: inherit; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #2f748e; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .btn { display: inline-block; padding: 8px 18px; border: none; border-radius: 5px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .btn-primary { background: #2f748e; color: #fff; }
        .btn-danger { background: #dc3545; color: #fff; }
        .btn-secondary { background: #6c757d; color: #fff; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,.05); }
        th { background: #f9f9f9; padding: 11px 14px; text-align: left; font-size: 13px; font-weight: 700; border-bottom: 2px solid #e0e0e0; }
        td { padding: 11px 14px; border-bottom: 1px solid #eee; font-size: 13px; }
        tr:hover { background: #fafafa; }
        .td-actions { display: flex; gap: 4px; }
        .td-actions form { display: inline; }
        .alert { padding: 12px 16px; border-radius: 5px; margin-bottom: 16px; font-size: 14px; }
        .alert-ok { background: #d4edda; color: #155724; }
        .alert-err { background: #f8d7da; color: #842029; }
        .login-box { max-width: 400px; margin: 60px auto; }
        .login-brand { text-align: center; font-size: 22px; font-weight: 700; color: #2f748e; margin-bottom: 24px; }
        footer { text-align: center; padding: 18px; font-size: 12px; color: #60697B; border-top: 1px solid #e0e0e0; margin-top: 40px; }
        @media(max-width:768px) { .form-row { grid-template-columns: 1fr; } .pp-nav { flex-direction: column; gap: 10px; } }
    </style>
</head>
<body>

<nav class="pp-nav">
    <div class="pp-nav-brand">PlasticPull Admin</div>
    <ul class="pp-nav-links">
        <?php if ($is_logged_in): ?>
            <li><a href="#" data-call="switchTab" data-args="[&quot;segnalazioni&quot;]" data-prevent>Segnalazioni</a></li>
            <li><a href="#" data-call="switchTab" data-args="[&quot;pec&quot;]" data-prevent>Enti PEC</a></li>
            <li><a href="#" data-call="switchTab" data-args="[&quot;impostazioni&quot;]" data-prevent>Impostazioni</a></li>
            <li><a href="#" data-call="switchTab" data-args="[&quot;utenti&quot;]" data-prevent>Utenti</a></li>
            <li>
                <form method="POST" style="display:inline">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit">Logout</button>
                </form>
            </li>
            <li><a href="<?php echo rtrim(BASE_URL, '/'); ?>/" target="_blank">Sito ↗</a></li>
        <?php else: ?>
            <li><a href="<?php echo rtrim(BASE_URL, '/'); ?>/" target="_blank">Sito ↗</a></li>
        <?php endif; ?>
    </ul>
</nav>

<div class="wrap">
    <?php if (!empty($_SESSION['pp_success'])): ?>
        <div class="alert alert-ok"><?php echo htmlspecialchars($_SESSION['pp_success']); ?></div>
        <?php unset($_SESSION['pp_success']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['pp_error'])): ?>
        <div class="alert alert-err"><?php echo htmlspecialchars($_SESSION['pp_error']); ?></div>
        <?php unset($_SESSION['pp_error']); ?>
    <?php endif; ?>

    <?php if (!$is_logged_in): ?>
    <!-- ── LOGIN ── -->
    <div class="login-box">
        <div class="login-brand">PlasticPull</div>
        <div class="card">
            <form method="POST">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%">Accedi</button>
            </form>
        </div>
    </div>

    <?php else: ?>
    <!-- ── TABS ── -->
    <div class="tabs">
        <button class="tab-btn active" data-call="switchTab" data-args="[&quot;segnalazioni&quot;]">Segnalazioni</button>
        <button class="tab-btn" data-call="switchTab" data-args="[&quot;pec&quot;]">Enti PEC</button>
        <button class="tab-btn" data-call="switchTab" data-args="[&quot;impostazioni&quot;]">Impostazioni</button>
        <button class="tab-btn" data-call="switchTab" data-args="[&quot;utenti&quot;]">Utenti</button>
    </div>

    <!-- TAB: Segnalazioni -->
    <div id="tab-segnalazioni" class="tab active">
        <h2 style="margin-bottom:16px">Segnalazioni</h2>
        <table>
            <thead><tr><th>Token</th><th>Indirizzo</th><th>Tipo</th><th>Status</th><th>Data</th><th>Azioni</th></tr></thead>
            <tbody>
            <?php
            try {
                $stmt = $pdo->query('SELECT id, token, indirizzo, tipo_rifiuto, status, created_at FROM reports ORDER BY created_at DESC LIMIT 100');
                $rows = $stmt->fetchAll();
                if (!$rows): ?>
                    <tr><td colspan="6" style="text-align:center;padding:40px;color:#999;">Nessuna segnalazione.</td></tr>
                <?php else:
                    foreach ($rows as $r):
                        $csrf = htmlspecialchars(pp_csrf_token_admin());
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($r['token']); ?></strong></td>
                    <td><?php echo htmlspecialchars($r['indirizzo']); ?></td>
                    <td><?php echo waste_label($r['tipo_rifiuto']); ?></td>
                    <td><?php echo status_badge($r['status']); ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($r['created_at'])); ?></td>
                    <td>
                        <div class="td-actions">
                            <?php if ($r['status'] !== 'approved'): ?>
                            <form method="POST"><input type="hidden" name="action" value="approve"><input type="hidden" name="report_id" value="<?php echo $r['id']; ?>"><input type="hidden" name="csrf_admin_token" value="<?php echo $csrf; ?>"><button class="btn btn-primary btn-sm">Approva</button></form>
                            <?php endif; ?>
                            <?php if ($r['status'] !== 'rejected'): ?>
                            <form method="POST"><input type="hidden" name="action" value="reject"><input type="hidden" name="report_id" value="<?php echo $r['id']; ?>"><input type="hidden" name="csrf_admin_token" value="<?php echo $csrf; ?>"><button class="btn btn-secondary btn-sm">Rifiuta</button></form>
                            <?php endif; ?>
                            <form method="POST" data-confirm="Sei sicuro?"><input type="hidden" name="action" value="delete"><input type="hidden" name="report_id" value="<?php echo $r['id']; ?>"><input type="hidden" name="csrf_admin_token" value="<?php echo $csrf; ?>"><button class="btn btn-danger btn-sm">Elimina</button></form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif;
            } catch (PDOException $e) {
                echo '<tr><td colspan="6" style="color:#dc3545">Errore nel caricamento.</td></tr>';
                error_log('Reports query: ' . $e->getMessage());
            }
            ?>
            </tbody>
        </table>
    </div>

    <!-- TAB: Enti PEC -->
    <div id="tab-pec" class="tab">
        <h2 style="margin-bottom:16px">Gestione Enti PEC</h2>
        <?php
        // --- Query & Pagination ---
        $search_pec  = trim($_GET['q'] ?? '');
        $filter_tipo = $_GET['tipo_filter'] ?? '';
        $page_pec    = max(1, (int)($_GET['page'] ?? 1));
        $perPagePec  = 25;
        $offsetPec   = ($page_pec - 1) * $perPagePec;

        $where_pec  = [];
        $params_pec = [];
        if ($search_pec) {
            $where_pec[]  = "(nome_ente LIKE ? OR pec LIKE ? OR provincia LIKE ?)";
            $params_pec[] = "%$search_pec%";
            $params_pec[] = "%$search_pec%";
            $params_pec[] = "%$search_pec%";
        }
        if ($filter_tipo && in_array($filter_tipo, ['comune','provincia','regione','altro'])) {
            $where_pec[]  = "tipo_ente = ?";
            $params_pec[] = $filter_tipo;
        }
        $whereSql = $where_pec ? 'WHERE ' . implode(' AND ', $where_pec) : '';

        try {
            $stmtC = $pdo->prepare("SELECT COUNT(*) FROM enti_pec $whereSql");
            $stmtC->execute($params_pec);
            $totalPec     = $stmtC->fetchColumn();
            $totalPagesPec = max(1, ceil($totalPec / $perPagePec));

            $stmtPec = $pdo->prepare("SELECT * FROM enti_pec $whereSql ORDER BY tipo_ente ASC, nome_ente ASC LIMIT $perPagePec OFFSET $offsetPec");
            $stmtPec->execute($params_pec);
            $pecList = $stmtPec->fetchAll();
        } catch (PDOException $e) {
            $totalPec = 0; $totalPagesPec = 1; $pecList = [];
            error_log('PEC list error: ' . $e->getMessage());
        }

        // Edit mode?
        $editPec = null;
        if (isset($_GET['edit'])) {
            try {
                $stmtE = $pdo->prepare("SELECT * FROM enti_pec WHERE id = ?");
                $stmtE->execute([(int)$_GET['edit']]);
                $editPec = $stmtE->fetch();
            } catch (PDOException $e) { /* ignore */ }
        }
        ?>

        <div style="display:grid;grid-template-columns:320px 1fr;gap:24px;align-items:start;">
            <!-- Form aggiungi/modifica -->
            <div class="card">
                <h3 style="font-size:15px;margin-bottom:12px;font-weight:700;"><?php echo $editPec ? 'Modifica ente' : 'Aggiungi ente PEC'; ?></h3>
                <form method="POST">
                    <input type="hidden" name="action" value="save_pec">
                    <input type="hidden" name="pec_id" value="<?php echo $editPec['id'] ?? 0; ?>">
                    <?php echo pp_csrf_field_admin(); ?>

                    <div class="form-group">
                        <label>Nome ente *</label>
                        <input type="text" name="nome_ente" required value="<?php echo htmlspecialchars($editPec['nome_ente'] ?? ''); ?>" placeholder="Es. Comune di Roma">
                    </div>
                    <div class="form-group">
                        <label>PEC *</label>
                        <input type="email" name="pec" required value="<?php echo htmlspecialchars($editPec['pec'] ?? ''); ?>" placeholder="protocollo@pec.comune.roma.it">
                    </div>
                    <div class="form-group">
                        <label>Email ordinaria</label>
                        <input type="email" name="email_ordinaria" value="<?php echo htmlspecialchars($editPec['email_ordinaria'] ?? ''); ?>" placeholder="info@comune.roma.it">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Tipo</label>
                            <select name="tipo_ente">
                                <option value="comune" <?php echo ($editPec['tipo_ente'] ?? '') === 'comune' ? 'selected' : ''; ?>>Comune</option>
                                <option value="provincia" <?php echo ($editPec['tipo_ente'] ?? '') === 'provincia' ? 'selected' : ''; ?>>Provincia</option>
                                <option value="regione" <?php echo ($editPec['tipo_ente'] ?? '') === 'regione' ? 'selected' : ''; ?>>Regione</option>
                                <option value="altro" <?php echo ($editPec['tipo_ente'] ?? '') === 'altro' ? 'selected' : ''; ?>>Altro</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Provincia</label>
                            <input type="text" name="provincia" maxlength="5" value="<?php echo htmlspecialchars($editPec['provincia'] ?? ''); ?>" placeholder="RM" style="text-transform:uppercase;">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%"><?php echo $editPec ? 'Salva modifiche' : 'Aggiungi'; ?></button>
                    <?php if ($editPec): ?>
                        <a href="?tab=pec" class="btn btn-secondary" style="width:100%;margin-top:8px;text-align:center;text-decoration:none;">Annulla</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Tabella PEC -->
            <div>
                <form method="GET" style="display:flex;gap:8px;margin-bottom:12px;">
                    <input type="hidden" name="tab" value="pec">
                    <input type="text" name="q" placeholder="Cerca per nome, PEC o provincia..." value="<?php echo htmlspecialchars($search_pec); ?>" style="flex:1;padding:7px 10px;border:1px solid #ddd;border-radius:5px;font-size:13px;">
                    <select name="tipo_filter" style="padding:7px 10px;border:1px solid #ddd;border-radius:5px;font-size:13px;max-width:140px;">
                        <option value="">Tutti i tipi</option>
                        <option value="comune" <?php echo $filter_tipo === 'comune' ? 'selected' : ''; ?>>Comuni</option>
                        <option value="provincia" <?php echo $filter_tipo === 'provincia' ? 'selected' : ''; ?>>Province</option>
                        <option value="regione" <?php echo $filter_tipo === 'regione' ? 'selected' : ''; ?>>Regioni</option>
                        <option value="altro" <?php echo $filter_tipo === 'altro' ? 'selected' : ''; ?>>Altro</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Cerca</button>
                </form>

                <p style="font-size:12px;color:#999;margin-bottom:12px;"><?php echo $totalPec; ?> risultati trovati</p>

                <table>
                    <thead>
                        <tr>
                            <th>Nome ente</th>
                            <th>PEC</th>
                            <th>Email</th>
                            <th>Tipo</th>
                            <th>Prov.</th>
                            <th>Azioni</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$pecList): ?>
                        <tr><td colspan="6" style="text-align:center;padding:40px;color:#999;">Nessun ente PEC trovato.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pecList as $p): ?>
                        <tr>
                            <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?php echo htmlspecialchars($p['nome_ente']); ?>"><?php echo htmlspecialchars($p['nome_ente']); ?></td>
                            <td style="word-break:break-all;"><a href="mailto:<?php echo htmlspecialchars($p['pec']); ?>" style="color:#2f748e;text-decoration:none;"><?php echo htmlspecialchars($p['pec']); ?></a></td>
                            <td style="word-break:break-all;"><?php echo htmlspecialchars($p['email_ordinaria'] ?: '-'); ?></td>
                            <td><span style="display:inline-block;padding:3px 8px;border-radius:4px;font-size:12px;background:<?php echo $p['tipo_ente'] === 'comune' ? '#d4edda;color:#155724' : '#cce5ff;color:#004085'; ?>;"><?php echo ucfirst(htmlspecialchars($p['tipo_ente'])); ?></span></td>
                            <td><?php echo htmlspecialchars($p['provincia']); ?></td>
                            <td style="white-space:nowrap;">
                                <a href="?tab=pec&edit=<?php echo $p['id']; ?><?php echo $search_pec ? '&q=' . urlencode($search_pec) : ''; ?><?php echo $filter_tipo ? '&tipo_filter=' . urlencode($filter_tipo) : ''; ?>" class="btn btn-primary btn-sm" title="Modifica">&#9998;</a>
                                <form method="POST" style="display:inline;" data-confirm="Eliminare questo ente PEC?">
                                    <input type="hidden" name="action" value="delete_pec">
                                    <input type="hidden" name="pec_id" value="<?php echo $p['id']; ?>">
                                    <?php echo pp_csrf_field_admin(); ?>
                                    <button type="submit" class="btn btn-danger btn-sm" title="Elimina">&#128465;</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>

                <?php if ($totalPagesPec > 1): ?>
                <div style="display:flex;gap:4px;margin-top:12px;flex-wrap:wrap;">
                    <?php for ($i = 1; $i <= min($totalPagesPec, 20); $i++): ?>
                        <a href="?tab=pec&page=<?php echo $i; ?><?php echo $search_pec ? '&q=' . urlencode($search_pec) : ''; ?><?php echo $filter_tipo ? '&tipo_filter=' . urlencode($filter_tipo) : ''; ?>"
                           style="display:inline-block;padding:5px 10px;border-radius:4px;font-size:12px;text-decoration:none;<?php echo $i === $page_pec ? 'background:#2f748e;color:#fff;' : 'background:#f0f0f0;color:#333;'; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                    <?php if ($totalPagesPec > 20): ?>
                        <span style="padding:5px;">...</span>
                        <a href="?tab=pec&page=<?php echo $totalPagesPec; ?><?php echo $search_pec ? '&q=' . urlencode($search_pec) : ''; ?><?php echo $filter_tipo ? '&tipo_filter=' . urlencode($filter_tipo) : ''; ?>"
                           style="display:inline-block;padding:5px 10px;border-radius:4px;font-size:12px;text-decoration:none;background:#f0f0f0;color:#333;"><?php echo $totalPagesPec; ?></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Link importazione -->
        <div class="card" style="margin-top:24px;text-align:center;">
            <p style="font-size:13px;color:#666;margin-bottom:8px;">Per importare massivamente le PEC dei comuni italiani usa lo strumento di importazione:</p>
            <a href="import_pec.php" class="btn btn-secondary">Importa PEC da CSV / DAIT</a>
        </div>
    </div>

    <!-- TAB: Impostazioni -->
    <div id="tab-impostazioni" class="tab">
        <h2 style="margin-bottom:16px">Impostazioni</h2>
        <?php $settings = pp_get_all_settings(); ?>
        <div class="card">
            <form method="POST">
                <input type="hidden" name="action" value="save_settings">
                <?php echo pp_csrf_field_admin(); ?>
                <div class="form-row">
                    <div class="form-group">
                        <label>Giorni scadenza segnalazione</label>
                        <input type="number" name="report_expiry_days" value="<?php echo htmlspecialchars($settings['report_expiry_days']); ?>" min="1">
                    </div>
                    <div class="form-group">
                        <label>Max segnalazioni per CF / settimana</label>
                        <input type="number" name="max_reports_per_cf_weekly" value="<?php echo htmlspecialchars($settings['max_reports_per_cf_weekly']); ?>" min="1">
                    </div>
                </div>
                <div class="form-group">
                    <label>Max email per segnalazione</label>
                    <input type="number" name="max_emails_per_report" value="<?php echo htmlspecialchars($settings['max_emails_per_report']); ?>" min="1">
                </div>
                <div class="form-group">
                    <label>Telegram Bot Token</label>
                    <input type="text" name="telegram_bot_token" value="<?php echo htmlspecialchars($settings['telegram_bot_token']); ?>">
                </div>
                <div class="form-group">
                    <label>Telegram Chat ID</label>
                    <input type="text" name="telegram_chat_id" value="<?php echo htmlspecialchars($settings['telegram_chat_id']); ?>">
                </div>
                <button type="submit" class="btn btn-primary">Salva</button>
            </form>
        </div>
    </div>

    <!-- TAB: Utenti -->
    <div id="tab-utenti" class="tab">
        <h2 style="margin-bottom:16px">Utenti Admin</h2>
        <div class="card">
            <h3 style="margin-bottom:12px;font-size:15px;">Aggiungi utente</h3>
            <form method="POST">
                <input type="hidden" name="action" value="add_user">
                <?php echo pp_csrf_field_admin(); ?>
                <div class="form-row">
                    <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
                    <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
                </div>
                <div class="form-group">
                    <label>Ruolo</label>
                    <select name="ruolo"><option value="editor">Editor</option><option value="admin">Admin</option></select>
                </div>
                <button type="submit" class="btn btn-primary">Aggiungi</button>
            </form>
        </div>

        <h3 style="margin:24px 0 12px;font-size:15px;">Utenti esistenti</h3>
        <table>
            <thead><tr><th>Email</th><th>Ruolo</th><th>Data</th><th>Azioni</th></tr></thead>
            <tbody>
            <?php
            try {
                $stmt = $pdo->query('SELECT id, email, ruolo, created_at FROM admin_users ORDER BY created_at DESC');
                $users = $stmt->fetchAll();
                if (!$users): ?>
                    <tr><td colspan="4" style="text-align:center;padding:40px;color:#999;">Nessun utente.</td></tr>
                <?php else:
                    foreach ($users as $u):
                        $isCurrent = ($u['id'] == ($_SESSION['pp_admin_user_id'] ?? -1));
                        $badge = $u['ruolo'] === 'admin'
                            ? '<span style="background:#dc3545;color:#fff;padding:3px 8px;border-radius:4px;font-size:12px;">Admin</span>'
                            : '<span style="background:#6c757d;color:#fff;padding:3px 8px;border-radius:4px;font-size:12px;">Editor</span>';
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($u['email']); ?><?php if ($isCurrent) echo ' <strong>(Tu)</strong>'; ?></td>
                    <td><?php echo $badge; ?></td>
                    <td><?php echo date('d/m/Y', strtotime($u['created_at'])); ?></td>
                    <td>
                        <?php if (!$isCurrent): ?>
                        <form method="POST" style="display:inline" data-confirm="Sei sicuro?">
                            <input type="hidden" name="action" value="delete_user">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <?php echo pp_csrf_field_admin(); ?>
                            <button class="btn btn-danger btn-sm">Elimina</button>
                        </form>
                        <?php else: ?>
                        <em style="color:#999">-</em>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif;
            } catch (PDOException $e) {
                echo '<tr><td colspan="4" style="color:#dc3545">Errore.</td></tr>';
                error_log('Users query: ' . $e->getMessage());
            }
            ?>
            </tbody>
        </table>
    </div>

    <?php endif; ?>
</div>

<footer>&copy; <?php echo date('Y'); ?> PlasticPull — Admin Panel</footer>

<script nonce="<?= pp_csp_nonce() ?>">
function switchTab(name) {
    document.querySelectorAll('.tab').forEach(function(t) { t.classList.remove('active'); });
    document.querySelectorAll('.tab-btn').forEach(function(b) { b.classList.remove('active'); });
    var el = document.getElementById('tab-' + name);
    if (el) el.classList.add('active');
    // Highlight correct button
    document.querySelectorAll('.tab-btn').forEach(function(b) {
        if (b.textContent.toLowerCase().indexOf(name.substring(0, 4)) !== -1) b.classList.add('active');
    });
    history.pushState(null, null, '?tab=' + name);
}
window.addEventListener('load', function() {
    var tab = new URLSearchParams(location.search).get('tab') || 'segnalazioni';
    switchTab(tab);
});
</script>

<script src="../assets/actions.js"></script>
</body>
</html>
