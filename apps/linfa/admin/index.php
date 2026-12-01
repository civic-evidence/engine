<?php
/**
 * ============================================================
 * LINFA — Pannello Admin (v3)
 * Gestione segnalazioni + Gestione PEC enti
 * ============================================================
 */
// The session is started by config.php (includes/security.php) with its cookie settings
require_once __DIR__ . '/../config.php';

// --- Logout ---
if (isset($_GET['logout'])) {
    unset($_SESSION['admin_logged']);
    unset($_SESSION['admin_user_id']);
    unset($_SESSION['admin_user_email']);
    unset($_SESSION['admin_user_nome']);
    unset($_SESSION['admin_user_ruolo']);
    header('Location: index.php');
    exit;
}

// --- Login con rate limiting ---
$login_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    // Three failed attempts per hour for each address; successful logins are not counted
    if (!linfa_rate_limit('admin_login', 3, 3600, false)) {
        $login_error = 'Accesso bloccato. Riprova più tardi.';
    } else {
        $login_email = trim($_POST['email'] ?? '');
        $login_pass  = $_POST['password'] ?? '';
        $login_ok    = false;

        // Prova login da tabella admin_users (nuovo sistema)
        try {
            $stmtLogin = $pdo->prepare("SELECT id, email, password, nome, ruolo FROM admin_users WHERE email = ? AND attivo = 1 LIMIT 1");
            $stmtLogin->execute([$login_email]);
            $adminUser = $stmtLogin->fetch();

            if ($adminUser && password_verify($login_pass, $adminUser['password'])) {
                $_SESSION['admin_logged']      = true;
                $_SESSION['admin_user_id']     = $adminUser['id'];
                $_SESSION['admin_user_email']  = $adminUser['email'];
                $_SESSION['admin_user_nome']   = $adminUser['nome'];
                $_SESSION['admin_user_ruolo']  = $adminUser['ruolo'];
                $_SESSION['admin_last_activity'] = time();
                $pdo->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?")->execute([$adminUser['id']]);
                linfa_session_login();
                $login_ok = true;
            }
        } catch (Exception $e) {
            // Tabella non esiste ancora: fallback su password statica
        }

        // Fallback: password statica da config.php (retrocompatibilità)
        if (!$login_ok && defined('ADMIN_PASSWORD') && ADMIN_PASSWORD !== '' && hash_equals(ADMIN_PASSWORD, $login_pass)) {
            $_SESSION['admin_logged'] = true;
            $_SESSION['admin_user_id']    = 0;
            $_SESSION['admin_user_email'] = 'admin';
            $_SESSION['admin_user_nome']  = 'Admin';
            $_SESSION['admin_user_ruolo'] = 'admin';
            $_SESSION['admin_last_activity'] = time();
            linfa_session_login();
            $login_ok = true;
        }

        if ($login_ok) {
            // Redirect POST→GET per evitare conflitto CSRF con area autenticata
            header('Location: index.php');
            exit;
        }

        linfa_rate_limit('admin_login', 3, 3600);
        $login_error = 'Email o password errati.';
    }
}

// Password reset: request of the link and choice of the new password.
// Table admin_password_reset (database/migration_v10_admin_password_reset.sql).
// The database keeps only the SHA-256 hash of the token; the link is valid
// for one hour and can be used once.
$login_ok_msg = '';
$reset_view   = '';   // '' = login, 'forgot' = request of the link, 'reset' = new password, 'reset_ko' = link not valid
$reset_token  = '';
$reset_msg    = '';
$reset_msg_type = 'info';

if (isset($_GET['reset_ok'])) {
    $login_ok_msg = 'Password aggiornata. Ora puoi accedere con la nuova password.';
}
if (isset($_GET['forgot'])) {
    $reset_view = 'forgot';
}

/** Returns the row of the token when it is valid (not used, not expired, active user), null otherwise. */
function linfa_reset_find($pdo, $token)
{
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    $st = $pdo->prepare("SELECT r.id, r.admin_id FROM admin_password_reset r
                           JOIN admin_users u ON u.id = r.admin_id AND u.attivo = 1
                          WHERE r.token_hash = ? AND r.usato_il IS NULL AND r.scade_il > NOW()
                          LIMIT 1");
    $st->execute([hash('sha256', $token)]);
    return $st->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'forgot_request') {
    $reset_view = 'forgot';
    $reset_msg  = 'Se l\'email è registrata riceverai a breve un link per scegliere una nuova password. Il link è valido per un\'ora.';
    $reset_msg_type = 'info';
    if (!linfa_csrf_verify_admin()) {
        $reset_msg = 'Sessione scaduta, riprova.';
        $reset_msg_type = 'warning';
    } elseif (!linfa_rate_limit('admin_reset_request', 3, 3600)) {
        $reset_msg = 'Troppe richieste. Riprova più tardi.';
        $reset_msg_type = 'warning';
    } else {
        $req_email = trim($_POST['email'] ?? '');
        try {
            // Rows older than seven days are removed: the table holds the address of the request
            $pdo->exec("DELETE FROM admin_password_reset WHERE creato_il < NOW() - INTERVAL 7 DAY");
            $st = $pdo->prepare("SELECT id, email, nome FROM admin_users WHERE email = ? AND attivo = 1 LIMIT 1");
            $st->execute([$req_email]);
            $u = $st->fetch();
            if ($u) {
                // At most three links per user per hour, also from different addresses
                $st = $pdo->prepare("SELECT COUNT(*) FROM admin_password_reset WHERE admin_id = ? AND creato_il > NOW() - INTERVAL 1 HOUR");
                $st->execute([$u['id']]);
                if ((int) $st->fetchColumn() < 3) {
                    $token = bin2hex(random_bytes(32));
                    $pdo->prepare("INSERT INTO admin_password_reset (admin_id, token_hash, scade_il, ip)
                                   VALUES (?, ?, NOW() + INTERVAL 1 HOUR, ?)")
                        ->execute([$u['id'], hash('sha256', $token), substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45)]);

                    // The link is built from the configured address, never from the request
                    $link = rtrim(BASE_URL, '/') . '/admin/?reset=' . $token;
                    $nome = htmlspecialchars($u['nome'] !== '' ? $u['nome'] : $u['email']);
                    $linkHtml = htmlspecialchars($link);
                    $body = '<p>Ciao ' . $nome . ',</p>'
                          . '<p>è stata chiesta una nuova password per l\'accesso all\'area admin di LINFA.</p>'
                          . '<p><a href="' . $linkHtml . '">Scegli una nuova password</a></p>'
                          . '<p>Se il link non si apre, copia questo indirizzo nel browser:<br>' . $linkHtml . '</p>'
                          . '<p>Il link è valido per un\'ora e si può usare una sola volta. '
                          . 'Se non sei stato tu a chiederlo, ignora questa email: la password attuale resta valida.</p>'
                          . '<p>LINFA, ' . htmlspecialchars(OPERATOR_NAME) . '</p>';
                    require_once __DIR__ . '/../lib/phpmailer/LinfaMailer.php';
                    $mailer = new LinfaMailer();
                    $mailer->send($u['email'], 'LINFA: ripristino della password', $body);
                }
            }
        } catch (Throwable $e) {
            error_log('LINFA reset password: ' . $e->getMessage());
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_password') {
    $reset_token = (string) ($_POST['token'] ?? '');
    $newPass     = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';
    $reset_view  = 'reset';
    try {
        if (!linfa_rate_limit('admin_reset_set', 10, 3600)) {
            $reset_view = 'reset_ko';
            $reset_msg  = 'Troppi tentativi. Riprova più tardi.';
        } elseif (!linfa_csrf_verify_admin()) {
            $reset_msg = 'Sessione scaduta, riprova.';
            $reset_msg_type = 'warning';
        } elseif (!($row = linfa_reset_find($pdo, $reset_token))) {
            $reset_view = 'reset_ko';
        } elseif (mb_strlen($newPass) < 8) {
            $reset_msg = 'La nuova password deve avere almeno 8 caratteri.';
            $reset_msg_type = 'warning';
        } elseif ($newPass !== $confirmPass) {
            $reset_msg = 'Le due password non coincidono.';
            $reset_msg_type = 'warning';
        } else {
            $pdo->beginTransaction();
            // The token is consumed atomically: of two submissions at the same time only the first passes
            $st = $pdo->prepare("UPDATE admin_password_reset SET usato_il = NOW() WHERE id = ? AND usato_il IS NULL");
            $st->execute([$row['id']]);
            if ($st->rowCount() !== 1) {
                $pdo->rollBack();
                $reset_view = 'reset_ko';
            } else {
                $pdo->prepare("UPDATE admin_users SET password = ? WHERE id = ?")
                    ->execute([password_hash($newPass, PASSWORD_BCRYPT), $row['admin_id']]);
                // The other open links of the same user stop being valid
                $pdo->prepare("UPDATE admin_password_reset SET usato_il = NOW() WHERE admin_id = ? AND usato_il IS NULL")
                    ->execute([$row['admin_id']]);
                $pdo->commit();
                header('Location: index.php?reset_ok=1');
                exit;
            }
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('LINFA reset password: ' . $e->getMessage());
        $reset_view = 'reset_ko';
    }
} elseif (isset($_GET['reset'])) {
    $reset_token = (string) $_GET['reset'];
    try {
        $reset_view = linfa_reset_find($pdo, $reset_token) ? 'reset' : 'reset_ko';
    } catch (Throwable $e) {
        error_log('LINFA reset password: ' . $e->getMessage());
        $reset_view = 'reset_ko';
    }
}

// Not logged in, or a reset link is in use: login pages
if (empty($_SESSION['admin_logged']) || $reset_view !== '') {
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LINFA — Admin Login</title>
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="../favicon.png" type="image/png">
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
        <div class="card shadow-sm">
            <div class="card-body p-4">
            <?php if ($reset_view === 'forgot'): ?>
                <h2 class="mb-3 text-center" style="font-size:1.3rem;">Password dimenticata</h2>
                <?php if ($reset_msg): ?>
                    <div class="alert alert-<?= htmlspecialchars($reset_msg_type) ?> py-2" style="font-size:0.88rem;"><?= htmlspecialchars($reset_msg) ?></div>
                <?php else: ?>
                    <p class="text-muted" style="font-size:0.88rem;">Inserisci l'email del tuo account: ti manderemo un link per scegliere una nuova password.</p>
                <?php endif; ?>
                <form method="POST" action="index.php?forgot=1">
                    <input type="hidden" name="action" value="forgot_request">
                    <?= linfa_csrf_field_admin() ?>
                    <div class="mb-3">
                        <label for="email" class="form-label fw-medium">Email</label>
                        <input type="email" id="email" name="email" class="form-control"
                               placeholder="admin@esempio.it" required autofocus>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Invia il link</button>
                </form>
                <p class="text-center mt-3 mb-0" style="font-size:0.88rem;"><a href="index.php">Torna all'accesso</a></p>
            <?php elseif ($reset_view === 'reset'): ?>
                <h2 class="mb-3 text-center" style="font-size:1.3rem;">Nuova password</h2>
                <?php if ($reset_msg): ?>
                    <div class="alert alert-<?= htmlspecialchars($reset_msg_type) ?> py-2" style="font-size:0.88rem;"><?= htmlspecialchars($reset_msg) ?></div>
                <?php endif; ?>
                <form method="POST" action="index.php">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($reset_token) ?>">
                    <?= linfa_csrf_field_admin() ?>
                    <div class="mb-3">
                        <label for="new_password" class="form-label fw-medium">Nuova password</label>
                        <input type="password" id="new_password" name="new_password" class="form-control"
                               minlength="8" autocomplete="new-password" required autofocus>
                        <small class="text-muted">Minimo 8 caratteri</small>
                    </div>
                    <div class="mb-4">
                        <label for="confirm_password" class="form-label fw-medium">Conferma nuova password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                               minlength="8" autocomplete="new-password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Salva la password</button>
                </form>
            <?php elseif ($reset_view === 'reset_ko'): ?>
                <h2 class="mb-3 text-center" style="font-size:1.3rem;">Link non valido</h2>
                <div class="alert alert-warning py-2" style="font-size:0.88rem;"><?= htmlspecialchars($reset_msg ?: 'Il link è scaduto o è già stato usato.') ?></div>
                <p class="text-center mb-0" style="font-size:0.88rem;"><a href="index.php?forgot=1">Chiedi un nuovo link</a> &middot; <a href="index.php">Torna all'accesso</a></p>
            <?php else: ?>
                <h2 class="mb-4 text-center" style="font-size:1.3rem;">Accesso Admin</h2>
                <?php if ($login_ok_msg): ?>
                    <div class="alert alert-success py-2" style="font-size:0.88rem;"><?= htmlspecialchars($login_ok_msg) ?></div>
                <?php endif; ?>
                <?php if ($login_error): ?>
                    <div class="alert alert-danger py-2" style="font-size:0.88rem;"><?= htmlspecialchars($login_error) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="action" value="login">
                    <div class="mb-3">
                        <label for="email" class="form-label fw-medium">Email</label>
                        <input type="email" id="email" name="email" class="form-control"
                               placeholder="admin@esempio.it" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label fw-medium">Password</label>
                        <input type="password" id="password" name="password" class="form-control"
                               placeholder="Password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Accedi</button>
                </form>
                <p class="text-center mt-3 mb-0" style="font-size:0.88rem;"><a href="index.php?forgot=1">Password dimenticata?</a></p>
            <?php endif; ?>
            </div>
        </div>
    </div>
    <footer class="site-footer site-footer--admin"><div class="container"><p class="mb-0">LINFA &mdash; Admin</p></div></footer>
<script src="../assets/actions.js"></script>
</body>
</html>
<?php exit; }

// ===========================================================
// AREA AUTENTICATA
// ===========================================================

// Session timeout: 30 minutes of inactivity
$session_timeout = 1800; // 30 minuti
if (!empty($_SESSION['admin_last_activity'])) {
    if ((time() - $_SESSION['admin_last_activity']) > $session_timeout) {
        unset($_SESSION['admin_logged']);
        unset($_SESSION['admin_last_activity']);
        header('Location: index.php?timeout=1');
        exit;
    }
}
$_SESSION['admin_last_activity'] = time();

$tab = $_GET['tab'] ?? 'segnalazioni';
$feedback = '';
$feedback_type = '';

// --- Azioni POST (tutte protette da CSRF unico, escluso login) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] !== 'login') {
    // Verify CSRF token (una sola volta per tutti gli action)
    if (!linfa_csrf_verify_admin()) {
        $feedback = 'Errore di sicurezza: token CSRF non valido.';
        $feedback_type = 'danger';
    } else {
        $action = $_POST['action'];

        // --- Azioni segnalazioni ---
        $report_id = (int) ($_POST['report_id'] ?? 0);
        if ($report_id > 0 && in_array($action, ['approve', 'reject', 'delete'])) {
            if ($action === 'approve') {
                $pdo->prepare('UPDATE reports SET status = ? WHERE id = ?')->execute(['approved', $report_id]);
                $feedback = "Segnalazione #$report_id approvata.";
                $feedback_type = 'success';
            } elseif ($action === 'reject') {
                $pdo->prepare('UPDATE reports SET status = ? WHERE id = ?')->execute(['rejected', $report_id]);
                $feedback = "Segnalazione #$report_id rifiutata.";
                $feedback_type = 'warning';
            } elseif ($action === 'delete') {
                // The files and the email log of the report are removed with the row
                $stmtDel = $pdo->prepare('SELECT token, photo_paths, public_pdf_path, private_pdf_path FROM reports WHERE id = ?');
                $stmtDel->execute([$report_id]);
                if ($rowDel = $stmtDel->fetch()) {
                    require_once __DIR__ . '/../includes/files.php';
                    linfa_delete_report_files($rowDel);
                    try {
                        $pdo->prepare('DELETE FROM email_log WHERE report_token = ?')->execute([$rowDel['token']]);
                    } catch (Exception $e) {
                        error_log('LINFA email_log delete error: ' . $e->getMessage());
                    }
                }
                $pdo->prepare('DELETE FROM reports WHERE id = ?')->execute([$report_id]);
                $feedback = "Segnalazione #$report_id eliminata.";
                $feedback_type = 'danger';
            }
        }

        // --- Azioni PEC ---
        if ($action === 'save_pec') {
            $pecId = (int) ($_POST['pec_id'] ?? 0);
            $nomeEnte = trim($_POST['nome_ente'] ?? '');
            $pec = trim($_POST['pec'] ?? '');
            $emailOrd = trim($_POST['email_ordinaria'] ?? '');
            $tipo = $_POST['tipo_ente'] ?? 'comune';
            $provincia = trim($_POST['provincia'] ?? '');

            if ($nomeEnte && $pec) {
                if ($pecId > 0) {
                    $pdo->prepare('UPDATE enti_pec SET nome_ente=?, pec=?, email_ordinaria=?, tipo_ente=?, provincia=? WHERE id=?')
                        ->execute([$nomeEnte, $pec, $emailOrd ?: null, $tipo, $provincia, $pecId]);
                    $feedback = "Ente PEC aggiornato.";
                } else {
                    $pdo->prepare('INSERT INTO enti_pec (nome_ente, pec, email_ordinaria, tipo_ente, provincia) VALUES (?,?,?,?,?)')
                        ->execute([$nomeEnte, $pec, $emailOrd ?: null, $tipo, $provincia]);
                    $feedback = "Nuovo ente PEC aggiunto.";
                }
                $feedback_type = 'success';
                $tab = 'pec';
            }
        }

        if ($action === 'delete_pec') {
            $pecId = (int) ($_POST['pec_id'] ?? 0);
            if ($pecId > 0) {
                $pdo->prepare('DELETE FROM enti_pec WHERE id = ?')->execute([$pecId]);
                $feedback = "Ente PEC eliminato.";
                $feedback_type = 'danger';
                $tab = 'pec';
            }
        }

        // --- Azione invio messaggio Telegram ---
        if ($action === 'send_telegram') {
            require_once __DIR__ . '/../includes/telegram.php';
            $tgBotToken = linfa_get_setting($pdo, 'telegram_bot_token', '');
            $tgChatId   = linfa_get_setting($pdo, 'telegram_chat_id', '');
            $tgMessage  = trim($_POST['tg_message'] ?? '');

            if (!$tgBotToken || !$tgChatId) {
                $feedback = 'Telegram non configurato. Vai su Impostazioni per inserire Bot Token e Chat ID.';
                $feedback_type = 'warning';
            } elseif (!$tgMessage) {
                $feedback = 'Il messaggio non può essere vuoto.';
                $feedback_type = 'warning';
            } else {
                $url = "https://api.telegram.org/bot{$tgBotToken}/sendMessage";
                $payload = [
                    'chat_id'    => $tgChatId,
                    'text'       => $tgMessage,
                    'parse_mode' => 'Markdown',
                ];
                $ctx = stream_context_create([
                    'http' => [
                        'method'  => 'POST',
                        'header'  => "Content-Type: application/json\r\n",
                        'content' => json_encode($payload),
                        'timeout' => 10,
                        'ignore_errors' => true,
                    ],
                ]);
                $result = @file_get_contents($url, false, $ctx);
                $response = $result ? json_decode($result, true) : null;

                if ($response && !empty($response['ok'])) {
                    $feedback = 'Messaggio inviato al canale Telegram.';
                    $feedback_type = 'success';
                } else {
                    $errDesc = $response['description'] ?? 'Errore sconosciuto';
                    $feedback = 'Errore Telegram: ' . htmlspecialchars($errDesc);
                    $feedback_type = 'danger';
                }
            }
            $tab = 'telegram';
        }

        // --- Azione impostazioni ---
        if ($action === 'save_settings') {
            $settings_to_save = [
                'max_emails_per_report'    => (int) ($_POST['max_emails_per_report'] ?? 10),
                'max_reports_per_cf_weekly' => (int) ($_POST['max_reports_per_cf_weekly'] ?? 5),
                'report_expiry_days'       => (int) ($_POST['report_expiry_days'] ?? 30),
            ];
            foreach ($settings_to_save as $k => $v) {
                if ($v < 1) $v = 1;
                linfa_set_setting($pdo, $k, (string) $v);
            }
            // Telegram settings (stringhe, non numeri)
            $tg_token = trim($_POST['telegram_bot_token'] ?? '');
            $tg_chat  = trim($_POST['telegram_chat_id'] ?? '');
            linfa_set_setting($pdo, 'telegram_bot_token', $tg_token);
            linfa_set_setting($pdo, 'telegram_chat_id', $tg_chat);
            $feedback = 'Impostazioni salvate con successo.';
            $feedback_type = 'success';
            $tab = 'impostazioni';
        }

        // --- Cambio password ---
        if ($action === 'change_password') {
            $currentPass = $_POST['current_password'] ?? '';
            $newPass     = $_POST['new_password'] ?? '';
            $confirmPass = $_POST['confirm_password'] ?? '';
            $myId        = (int) ($_SESSION['admin_user_id'] ?? 0);

            if ($myId < 1) {
                $feedback = 'Per cambiare la password devi avere un account nel database (non il login statico).';
                $feedback_type = 'warning';
            } elseif (mb_strlen($newPass) < 8) {
                $feedback = 'La nuova password deve avere almeno 8 caratteri.';
                $feedback_type = 'warning';
            } elseif ($newPass !== $confirmPass) {
                $feedback = 'Le due password non coincidono.';
                $feedback_type = 'warning';
            } else {
                $stmtCp = $pdo->prepare("SELECT password FROM admin_users WHERE id = ?");
                $stmtCp->execute([$myId]);
                $currentHash = $stmtCp->fetchColumn();
                if (!password_verify($currentPass, $currentHash)) {
                    $feedback = 'La password attuale non è corretta.';
                    $feedback_type = 'danger';
                } else {
                    $newHash = password_hash($newPass, PASSWORD_BCRYPT);
                    $pdo->prepare("UPDATE admin_users SET password = ? WHERE id = ?")->execute([$newHash, $myId]);
                    $feedback = 'Password aggiornata con successo.';
                    $feedback_type = 'success';
                }
            }
            $tab = 'impostazioni';
        }

        // --- Aggiungi utente admin ---
        if ($action === 'add_admin_user') {
            $nuovaEmail = strtolower(trim($_POST['new_user_email'] ?? ''));
            $nuovoNome  = trim($_POST['new_user_nome'] ?? '');
            $nuovaPass  = $_POST['new_user_password'] ?? '';
            $nuovoRuolo = in_array($_POST['new_user_ruolo'] ?? '', ['admin', 'editor']) ? $_POST['new_user_ruolo'] : 'editor';

            if (!filter_var($nuovaEmail, FILTER_VALIDATE_EMAIL)) {
                $feedback = 'Email non valida.';
                $feedback_type = 'warning';
            } elseif (mb_strlen($nuovaPass) < 8) {
                $feedback = 'La password deve avere almeno 8 caratteri.';
                $feedback_type = 'warning';
            } else {
                // Controlla se esiste già
                $stmtCheck = $pdo->prepare("SELECT id FROM admin_users WHERE email = ?");
                $stmtCheck->execute([$nuovaEmail]);
                if ($stmtCheck->fetch()) {
                    $feedback = 'Esiste già un utente con questa email.';
                    $feedback_type = 'warning';
                } else {
                    $hash = password_hash($nuovaPass, PASSWORD_BCRYPT);
                    $pdo->prepare("INSERT INTO admin_users (email, password, nome, ruolo, attivo) VALUES (?, ?, ?, ?, 1)")
                        ->execute([$nuovaEmail, $hash, $nuovoNome, $nuovoRuolo]);
                    $feedback = 'Utente ' . htmlspecialchars($nuovaEmail) . ' aggiunto.';
                    $feedback_type = 'success';
                }
            }
            $tab = 'impostazioni';
        }

        // --- Disabilita/Abilita utente ---
        if ($action === 'toggle_admin_user') {
            $toggleId = (int) ($_POST['user_id'] ?? 0);
            $myId = (int) ($_SESSION['admin_user_id'] ?? 0);
            if ($toggleId > 0 && $toggleId !== $myId) {
                $pdo->prepare("UPDATE admin_users SET attivo = NOT attivo WHERE id = ?")->execute([$toggleId]);
                $feedback = 'Stato utente aggiornato.';
                $feedback_type = 'success';
            } else {
                $feedback = 'Non puoi disabilitare te stesso.';
                $feedback_type = 'warning';
            }
            $tab = 'impostazioni';
        }

        // --- Elimina utente ---
        if ($action === 'delete_admin_user') {
            $delId = (int) ($_POST['user_id'] ?? 0);
            $myId = (int) ($_SESSION['admin_user_id'] ?? 0);
            if ($delId > 0 && $delId !== $myId) {
                $pdo->prepare("DELETE FROM admin_users WHERE id = ?")->execute([$delId]);
                $feedback = 'Utente eliminato.';
                $feedback_type = 'danger';
            } else {
                $feedback = 'Non puoi eliminare te stesso.';
                $feedback_type = 'warning';
            }
            $tab = 'impostazioni';
        }

    } // Close CSRF if block
}

// --- Conteggi ---
$counts = $pdo->query("SELECT status, COUNT(*) as cnt FROM reports GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$count_all = array_sum($counts);
$count_pec = $pdo->query("SELECT COUNT(*) FROM enti_pec")->fetchColumn();

// Conteggio email log (con try/catch nel caso la tabella non esista ancora)
$count_emails_total = 0;
try {
    $count_emails_total = (int) $pdo->query("SELECT COUNT(*) FROM email_log")->fetchColumn();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LINFA — Pannello Admin</title>
    <link rel="icon" href="../favicon.png" type="image/png">
    <link rel="stylesheet" href="../assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/theme.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-md linfa-navbar linfa-navbar--admin">
        <div class="container">
            <a class="navbar-brand text-white linfa-logo" href="index.php">LINFA <small style="font-size:0.55em;font-weight:400;opacity:0.7;">Admin</small></a>
            <ul class="navbar-nav ms-auto gap-2 align-items-center">
                <li class="nav-item"><a class="nav-link text-white" href="../" target="_blank" rel="noopener" style="font-size:0.82rem;">Sito &nearr;</a></li>
                <li class="nav-item"><span class="nav-link text-white" style="opacity:0.7;font-size:0.82rem;"><?= htmlspecialchars($_SESSION['admin_user_nome'] ?? 'Admin') ?></span></li>
                <li class="nav-item"><a class="nav-link text-white" href="index.php?logout=1">Esci</a></li>
            </ul>
        </div>
    </nav>

    <div class="container-xl py-6">

        <?php if ($feedback): ?>
            <div class="alert alert-<?= $feedback_type ?> mb-4"><?= htmlspecialchars($feedback) ?></div>
        <?php endif; ?>
        
        <div class="admin-tabs">
            <a href="index.php?tab=segnalazioni" class="<?= $tab === 'segnalazioni' ? 'active' : '' ?>">
                Segnalazioni (<?= $count_all ?>)
            </a>
            <a href="index.php?tab=pec" class="<?= $tab === 'pec' ? 'active' : '' ?>">
                Gestione PEC (<?= $count_pec ?>)
            </a>
            <a href="index.php?tab=stats" class="<?= $tab === 'stats' ? 'active' : '' ?>">
                Statistiche
            </a>
            <a href="index.php?tab=email_log" class="<?= $tab === 'email_log' ? 'active' : '' ?>">
                Email Log (<?= $count_emails_total ?>)
            </a>
            <a href="index.php?tab=impostazioni" class="<?= $tab === 'impostazioni' ? 'active' : '' ?>">
                Impostazioni
            </a>
            <a href="index.php?tab=telegram" class="<?= $tab === 'telegram' ? 'active' : '' ?>">
                Telegram
            </a>
            <a href="import_pec.php" class="">
                Strumenti
            </a>
        </div>

<?php if ($tab === 'segnalazioni'): ?>
        
        <?php
        $filter_status = $_GET['filter'] ?? '';
        $where = '';
        $params = [];
        if ($filter_status === 'expired') {
            $where = 'WHERE expires_at IS NOT NULL AND expires_at <= NOW()';
        } elseif (in_array($filter_status, ['pending','approved','rejected'], true)) {
            $where = 'WHERE status = ?';
            $params[] = $filter_status;
        }

        // Paginazione
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $countSql = "SELECT COUNT(*) FROM reports $where";
        $stmtC = $pdo->prepare($countSql);
        $stmtC->execute($params);
        $totalRows = $stmtC->fetchColumn();
        $totalPages = max(1, ceil($totalRows / $perPage));

        $sql = "SELECT * FROM reports $where ORDER BY created_at DESC LIMIT $perPage OFFSET $offset";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $reports = $stmt->fetchAll();

        $tipi = ['taglio' => 'Taglio', 'capitozzatura' => 'Capitozzatura', 'altro' => 'Altro'];
        $badge_map = [
            'pending'  => ['class' => 'badge-pending',  'label' => 'In attesa'],
            'approved' => ['class' => 'badge-approved', 'label' => 'Approvata'],
            'rejected' => ['class' => 'badge-rejected', 'label' => 'Rifiutata'],
        ];
        ?>

        <?php
        $count_expired = 0;
        try {
            $count_expired = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE expires_at IS NOT NULL AND expires_at <= NOW()")->fetchColumn();
        } catch (Exception $e) {}
        ?>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="index.php?tab=segnalazioni" class="btn btn-sm <?= $filter_status === '' ? 'btn-primary' : 'btn-outline-primary' ?>">
                Tutte (<?= $count_all ?>)
            </a>
            <a href="index.php?tab=segnalazioni&filter=approved" class="btn btn-sm <?= $filter_status === 'approved' ? 'btn-primary' : 'btn-outline-primary' ?>">
                Approvate (<?= $counts['approved'] ?? 0 ?>)
            </a>
            <a href="index.php?tab=segnalazioni&filter=pending" class="btn btn-sm <?= $filter_status === 'pending' ? 'btn-primary' : 'btn-outline-primary' ?>">
                In attesa (<?= $counts['pending'] ?? 0 ?>)
            </a>
            <a href="index.php?tab=segnalazioni&filter=rejected" class="btn btn-sm <?= $filter_status === 'rejected' ? 'btn-primary' : 'btn-outline-primary' ?>">
                Rifiutate (<?= $counts['rejected'] ?? 0 ?>)
            </a>
            <a href="index.php?tab=segnalazioni&filter=expired" class="btn btn-sm <?= $filter_status === 'expired' ? 'btn-primary' : 'btn-outline-primary' ?>">
                Scadute (<?= $count_expired ?>)
            </a>
        </div>

        <?php if (empty($reports)): ?>
            <div class="alert alert-info">Nessuna segnalazione trovata.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle admin-table">
                    <thead>
                        <tr>
                            <th style="min-width:110px;">Token</th>
                            <th style="min-width:120px;">Data</th>
                            <th style="min-width:120px;">Nome</th>
                            <th style="min-width:80px;">Indirizzo</th>
                            <th style="min-width:70px;">Tipo</th>
                            <th style="min-width:50px;">Foto</th>
                            <th style="min-width:50px;">Stato</th>
                            <th style="min-width:45px;">View</th>
                            <th style="min-width:90px;">Scade il</th>
                            <th style="min-width:110px;">Azioni</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($reports as $r):
                        $photos = json_decode($r['photo_paths'], true) ?: [];
                        $badge = $badge_map[$r['status']] ?? ['class' => '', 'label' => $r['status']];
                    ?>
                        <tr>
                            <td>
                                <a href="../<?= htmlspecialchars($r['token']) ?>" target="_blank">
                                    <code style="font-size:0.72rem;"><?= htmlspecialchars($r['token']) ?></code>
                                </a>
                            </td>
                            <td class="text-nowrap"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
                            <td>
                                <?= htmlspecialchars($r['nome'] . ' ' . $r['cognome']) ?>
                                <?php if (!empty($r['email'])): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($r['email']) ?></small>
                                <?php endif; ?>
                                <br><code style="font-size:0.68rem;color:var(--bs-gray-700);"><?= htmlspecialchars($r['codice_fiscale']) ?></code>
                            </td>
                            <td class="admin-cell-truncate" title="<?= htmlspecialchars($r['indirizzo']) ?>"><?= htmlspecialchars($r['indirizzo']) ?></td>
                            <td><?= htmlspecialchars($tipi[$r['tipo_danno']] ?? $r['tipo_danno']) ?></td>
                            <td>
                                <?php foreach ($photos as $p): ?>
                                    <a href="../<?= htmlspecialchars($p) ?>" target="_blank">
                                        <img src="../<?= htmlspecialchars($p) ?>" alt="Foto" class="admin-photo-thumb">
                                    </a>
                                <?php endforeach; ?>
                            </td>
                            <td><span class="badge rounded-pill <?= $badge['class'] ?>"><?= $badge['label'] ?></span></td>
                            <td class="text-center" style="font-size:0.85rem;"><?= (int)$r['view_count'] ?></td>
                            <td class="text-nowrap" style="font-size:0.85rem;">
                                <?php if ($r['expires_at']): ?>
                                    <?= date('d/m/Y', strtotime($r['expires_at'])) ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <?php if ($r['status'] !== 'approved'): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
                                    <?= linfa_csrf_field_admin() ?>
                                    <button type="submit" class="btn btn-sm btn-success" title="Approva">&#10003;</button>
                                </form>
                                <?php endif; ?>
                                <?php if ($r['status'] !== 'rejected'): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
                                    <?= linfa_csrf_field_admin() ?>
                                    <button type="submit" class="btn btn-sm btn-warning" title="Rifiuta">&#10007;</button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" style="display:inline;" data-confirm="Eliminare definitivamente la segnalazione #<?= $r['id'] ?>?">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
                                    <?= linfa_csrf_field_admin() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Elimina">&#128465;</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($totalPages > 1): ?>
            <div class="pagination-bar">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php $qs = http_build_query(array_merge($_GET, ['page' => $i])); ?>
                    <a href="index.php?<?= $qs ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>

<?php elseif ($tab === 'pec'): ?>
        
        <?php
        $search_pec = trim($_GET['q'] ?? '');
        $filter_tipo = $_GET['tipo_filter'] ?? '';
        $page_pec = max(1, (int)($_GET['page'] ?? 1));
        $perPagePec = 25;
        $offsetPec = ($page_pec - 1) * $perPagePec;

        $where_pec = [];
        $params_pec = [];
        if ($search_pec) {
            $where_pec[] = "(nome_ente LIKE ? OR pec LIKE ? OR provincia LIKE ?)";
            $params_pec[] = "%$search_pec%";
            $params_pec[] = "%$search_pec%";
            $params_pec[] = "%$search_pec%";
        }
        if ($filter_tipo && in_array($filter_tipo, ['comune', 'sovrintendenza'])) {
            $where_pec[] = "tipo_ente = ?";
            $params_pec[] = $filter_tipo;
        }
        $whereSql = $where_pec ? 'WHERE ' . implode(' AND ', $where_pec) : '';

        $stmtC2 = $pdo->prepare("SELECT COUNT(*) FROM enti_pec $whereSql");
        $stmtC2->execute($params_pec);
        $totalPec = $stmtC2->fetchColumn();
        $totalPagesPec = max(1, ceil($totalPec / $perPagePec));

        $stmtPec = $pdo->prepare("SELECT * FROM enti_pec $whereSql ORDER BY tipo_ente ASC, nome_ente ASC LIMIT $perPagePec OFFSET $offsetPec");
        $stmtPec->execute($params_pec);
        $pecList = $stmtPec->fetchAll();

        // Edit mode?
        $editPec = null;
        if (isset($_GET['edit'])) {
            $stmtE = $pdo->prepare("SELECT * FROM enti_pec WHERE id = ?");
            $stmtE->execute([(int)$_GET['edit']]);
            $editPec = $stmtE->fetch();
        }
        ?>

        <div class="row g-4">
            
            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h3 class="h6 fw-bold mb-3"><?= $editPec ? 'Modifica ente' : 'Aggiungi ente PEC' ?></h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="save_pec">
                            <input type="hidden" name="pec_id" value="<?= $editPec['id'] ?? 0 ?>">
                            <?= linfa_csrf_field_admin() ?>

                            <div class="mb-3">
                                <label class="form-label fw-medium" style="font-size:0.85rem;">Nome ente *</label>
                                <input type="text" name="nome_ente" class="form-control form-control-sm" required
                                       value="<?= htmlspecialchars($editPec['nome_ente'] ?? '') ?>"
                                       placeholder="Es. Comune di Roma">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-medium" style="font-size:0.85rem;">PEC *</label>
                                <input type="email" name="pec" class="form-control form-control-sm" required
                                       value="<?= htmlspecialchars($editPec['pec'] ?? '') ?>"
                                       placeholder="protocollo@pec.comune.roma.it">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-medium" style="font-size:0.85rem;">Email ordinaria</label>
                                <input type="email" name="email_ordinaria" class="form-control form-control-sm"
                                       value="<?= htmlspecialchars($editPec['email_ordinaria'] ?? '') ?>"
                                       placeholder="info@comune.roma.it">
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label fw-medium" style="font-size:0.85rem;">Tipo</label>
                                    <select name="tipo_ente" class="form-select form-select-sm">
                                        <option value="comune" <?= ($editPec['tipo_ente'] ?? '') === 'comune' ? 'selected' : '' ?>>Comune</option>
                                        <option value="sovrintendenza" <?= ($editPec['tipo_ente'] ?? '') === 'sovrintendenza' ? 'selected' : '' ?>>Sovrintendenza</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-medium" style="font-size:0.85rem;">Provincia</label>
                                    <input type="text" name="provincia" class="form-control form-control-sm" maxlength="2"
                                           value="<?= htmlspecialchars($editPec['provincia'] ?? '') ?>"
                                           placeholder="RM" style="text-transform:uppercase;">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm w-100">
                                <?= $editPec ? 'Salva modifiche' : 'Aggiungi' ?>
                            </button>
                            <?php if ($editPec): ?>
                                <a href="index.php?tab=pec" class="btn btn-outline-secondary btn-sm w-100 mt-2">Annulla</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-8">
                <form method="GET" class="d-flex gap-2 mb-3">
                    <input type="hidden" name="tab" value="pec">
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Cerca per nome, PEC o provincia..."
                           value="<?= htmlspecialchars($search_pec) ?>">
                    <select name="tipo_filter" class="form-select form-select-sm" style="max-width: 160px;">
                        <option value="">Tutti i tipi</option>
                        <option value="comune" <?= $filter_tipo === 'comune' ? 'selected' : '' ?>>Comuni</option>
                        <option value="sovrintendenza" <?= $filter_tipo === 'sovrintendenza' ? 'selected' : '' ?>>Sovrintendenze</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary">Cerca</button>
                </form>

                <p class="text-muted mb-3" style="font-size:0.8rem;"><?= $totalPec ?> risultati trovati</p>

                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle admin-table">
                        <thead>
                            <tr>
                                <th style="min-width:140px;">Nome ente</th>
                                <th style="min-width:160px;">PEC</th>
                                <th style="min-width:140px;">Email</th>
                                <th style="min-width:70px;">Tipo</th>
                                <th style="min-width:45px;">Prov.</th>
                                <th style="min-width:80px;">Azioni</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($pecList as $p): ?>
                            <tr>
                                <td style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($p['nome_ente']) ?>"><?= htmlspecialchars($p['nome_ente']) ?></td>
                                <td style="word-break:break-all;"><a href="mailto:<?= htmlspecialchars($p['pec']) ?>"><?= htmlspecialchars($p['pec']) ?></a></td>
                                <td style="word-break:break-all;"><?= htmlspecialchars($p['email_ordinaria'] ?? '-') ?></td>
                                <td>
                                    <span class="badge rounded-pill <?= $p['tipo_ente'] === 'comune' ? 'badge-approved' : 'badge-pending' ?>">
                                        <?= htmlspecialchars(ucfirst($p['tipo_ente'])) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($p['provincia']) ?></td>
                                <td class="text-nowrap">
                                    <a href="index.php?tab=pec&edit=<?= $p['id'] ?>&<?= http_build_query(['q' => $search_pec, 'tipo_filter' => $filter_tipo]) ?>"
                                       class="btn btn-sm btn-outline-primary" title="Modifica">&#9998;</a>
                                    <form method="POST" style="display:inline;" data-confirm="Eliminare questo ente PEC?">
                                        <input type="hidden" name="action" value="delete_pec">
                                        <input type="hidden" name="pec_id" value="<?= $p['id'] ?>">
                                        <?= linfa_csrf_field_admin() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Elimina">&#128465;</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPagesPec > 1): ?>
                <div class="pagination-bar">
                    <?php for ($i = 1; $i <= min($totalPagesPec, 20); $i++):
                        $qs = http_build_query(array_merge($_GET, ['page' => $i]));
                    ?>
                        <a href="index.php?<?= $qs ?>" class="<?= $i === $page_pec ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <?php if ($totalPagesPec > 20): ?>
                        <span>...</span>
                        <a href="index.php?<?= http_build_query(array_merge($_GET, ['page' => $totalPagesPec])) ?>"><?= $totalPagesPec ?></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

<?php elseif ($tab === 'stats'): ?>
        
        <?php
        $byTipo = $pdo->query("SELECT tipo_danno, COUNT(*) as cnt FROM reports GROUP BY tipo_danno ORDER BY cnt DESC")->fetchAll();
        $byMonth = $pdo->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as mese, COUNT(*) as cnt FROM reports GROUP BY mese ORDER BY mese DESC LIMIT 12")->fetchAll();
        $totalReports = $count_all;
        $totalWithEmail = $pdo->query("SELECT COUNT(*) FROM reports WHERE email IS NOT NULL AND email != ''")->fetchColumn();
        $totalEmailSent = $pdo->query("SELECT COUNT(*) FROM reports WHERE email_sent = 1")->fetchColumn();
        $totalExpired = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE expires_at IS NOT NULL AND expires_at <= NOW()")->fetchColumn();
        $totalViews = (int) $pdo->query("SELECT SUM(view_count) FROM reports")->fetchColumn() ?: 0;
        ?>

        <div class="row g-4 mb-5">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm text-center p-4">
                    <div style="font-size: 2rem; font-weight: 800; color: #1a3a2a;"><?= $totalReports ?></div>
                    <div class="text-muted" style="font-size: 0.8rem;">Segnalazioni totali</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm text-center p-4">
                    <div style="font-size: 2rem; font-weight: 800; color: #057777;"><?= $count_pec ?></div>
                    <div class="text-muted" style="font-size: 0.8rem;">Enti PEC nel DB</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm text-center p-4">
                    <div style="font-size: 2rem; font-weight: 800; color: #6fbe95;"><?= $totalWithEmail ?></div>
                    <div class="text-muted" style="font-size: 0.8rem;">Con email fornita</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm text-center p-4">
                    <div style="font-size: 2rem; font-weight: 800; color: #b8860b;"><?= $count_emails_total ?></div>
                    <div class="text-muted" style="font-size: 0.8rem;">Email inviate (log)</div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm text-center p-4">
                    <div style="font-size: 2rem; font-weight: 800; color: #ff9800;"><?= $totalExpired ?></div>
                    <div class="text-muted" style="font-size: 0.8rem;">Segnalazioni scadute</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm text-center p-4">
                    <div style="font-size: 2rem; font-weight: 800; color: #9c27b0;"><?= $totalViews ?></div>
                    <div class="text-muted" style="font-size: 0.8rem;">Visualizzazioni totali</div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h3 class="h6 fw-bold mb-3">Per tipo di danno</h3>
                        <table class="table table-sm admin-table">
                            <?php foreach ($byTipo as $t): ?>
                            <tr>
                                <td><?= htmlspecialchars(ucfirst($t['tipo_danno'])) ?></td>
                                <td class="fw-bold text-end"><?= $t['cnt'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h3 class="h6 fw-bold mb-3">Per mese</h3>
                        <table class="table table-sm admin-table">
                            <?php foreach ($byMonth as $m): ?>
                            <tr>
                                <td><?= htmlspecialchars($m['mese']) ?></td>
                                <td class="fw-bold text-end"><?= $m['cnt'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>

<?php elseif ($tab === 'email_log'): ?>
        
        <?php
        // Riepilogo email per segnalazione
        $page_el = max(1, (int)($_GET['page'] ?? 1));
        $perPageEl = 20;
        $offsetEl = ($page_el - 1) * $perPageEl;
        $maxEmailsSetting = (int) linfa_get_setting($pdo, 'max_emails_per_report', 10);

        $totalEmailLogs = 0;
        $emailByReport = [];
        $emailDetails = [];
        try {
            $totalEmailLogs = (int) $pdo->query("SELECT COUNT(DISTINCT report_token) FROM email_log")->fetchColumn();
            $totalPagesEl = max(1, ceil($totalEmailLogs / $perPageEl));

            $emailByReport = $pdo->query("
                SELECT report_token,
                       COUNT(*) as email_count,
                       MAX(sent_at) as last_sent,
                       GROUP_CONCAT(DISTINCT recipient_name ORDER BY recipient_name SEPARATOR ', ') as destinatari
                FROM email_log
                GROUP BY report_token
                ORDER BY last_sent DESC
                LIMIT $perPageEl OFFSET $offsetEl
            ")->fetchAll();

            // Dettaglio se richiesto
            $detailToken = $_GET['detail'] ?? '';
            if ($detailToken && preg_match('/^LINFA-\d{4}-\d{5}$/', $detailToken)) {
                $stmtD = $pdo->prepare("SELECT * FROM email_log WHERE report_token = ? ORDER BY sent_at DESC");
                $stmtD->execute([$detailToken]);
                $emailDetails = $stmtD->fetchAll();
            }
        } catch (Exception $e) {
            $emailByReport = [];
            $totalPagesEl = 1;
        }
        ?>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm text-center p-4">
                    <div style="font-size: 2rem; font-weight: 800; color: #057777;"><?= $count_emails_total ?></div>
                    <div class="text-muted" style="font-size: 0.8rem;">Email totali inviate</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm text-center p-4">
                    <div style="font-size: 2rem; font-weight: 800; color: #1a3a2a;"><?= $totalEmailLogs ?></div>
                    <div class="text-muted" style="font-size: 0.8rem;">Segnalazioni con email</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm text-center p-4">
                    <div style="font-size: 2rem; font-weight: 800; color: #6fbe95;"><?= $maxEmailsSetting ?></div>
                    <div class="text-muted" style="font-size: 0.8rem;">Limite per segnalazione</div>
                </div>
            </div>
        </div>

        <?php if ($detailToken && !empty($emailDetails)): ?>
        
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="h6 fw-bold mb-0">Dettaglio email per <code><?= htmlspecialchars($detailToken) ?></code></h3>
                    <a href="index.php?tab=email_log" class="btn btn-sm btn-outline-secondary">&larr; Torna alla lista</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-striped admin-table">
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Mittente</th>
                                <th>CF</th>
                                <th>Destinatario</th>
                                <th>Ente</th>
                                <th>Origine</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($emailDetails as $ed): ?>
                            <tr>
                                <td class="text-nowrap"><?= date('d/m/Y H:i', strtotime($ed['sent_at'])) ?></td>
                                <td><?= htmlspecialchars($ed['sender_name'] ?? '-') ?></td>
                                <td><code style="font-size:0.72rem;"><?= htmlspecialchars($ed['sender_cf'] ?? '-') ?></code></td>
                                <td style="word-break:break-all;"><?= htmlspecialchars($ed['recipient_email']) ?></td>
                                <td><?= htmlspecialchars($ed['recipient_name'] ?? '-') ?></td>
                                <td>
                                    <span class="badge rounded-pill <?= $ed['source'] === 'visitor_form' ? 'badge-pending' : 'badge-approved' ?>">
                                        <?= $ed['source'] === 'visitor_form' ? 'Visitatore' : ($ed['source'] === 'report_submit' ? 'Segnalante' : $ed['source']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h3 class="h6 fw-bold mb-3">Email inviate per segnalazione</h3>
                <?php if (empty($emailByReport)): ?>
                    <p class="text-muted" style="font-size: 0.85rem;">Nessuna email ancora inviata dalla piattaforma.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-striped table-hover admin-table">
                        <thead>
                            <tr>
                                <th>Segnalazione</th>
                                <th style="min-width:120px;">Email inviate</th>
                                <th>Limite</th>
                                <th>Ultimo invio</th>
                                <th>Destinatari</th>
                                <th>Azioni</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($emailByReport as $er):
                            $pct = min(100, round(($er['email_count'] / $maxEmailsSetting) * 100));
                            $barColor = $pct >= 100 ? '#dc3545' : ($pct >= 70 ? '#ffc107' : '#057777');
                        ?>
                            <tr>
                                <td>
                                    <a href="../<?= htmlspecialchars($er['report_token']) ?>" target="_blank">
                                        <code style="font-size:0.75rem;"><?= htmlspecialchars($er['report_token']) ?></code>
                                    </a>
                                </td>
                                <td>
                                    <div style="display:flex;align-items:center;gap:8px;">
                                        <div style="flex:1;background:#e9ecef;border-radius:4px;height:8px;min-width:60px;">
                                            <div style="width:<?= $pct ?>%;background:<?= $barColor ?>;height:100%;border-radius:4px;"></div>
                                        </div>
                                        <strong><?= $er['email_count'] ?></strong>
                                    </div>
                                </td>
                                <td><?= $maxEmailsSetting ?></td>
                                <td class="text-nowrap"><?= date('d/m/Y H:i', strtotime($er['last_sent'])) ?></td>
                                <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($er['destinatari']) ?>">
                                    <?= htmlspecialchars($er['destinatari'] ?? '-') ?>
                                </td>
                                <td>
                                    <a href="index.php?tab=email_log&detail=<?= urlencode($er['report_token']) ?>" class="btn btn-sm btn-outline-primary" title="Dettaglio">&#128269;</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPagesEl > 1): ?>
                <div class="pagination-bar">
                    <?php for ($i = 1; $i <= min($totalPagesEl, 20); $i++):
                        $qs = http_build_query(array_merge($_GET, ['page' => $i]));
                    ?>
                        <a href="index.php?<?= $qs ?>" class="<?= $i === $page_el ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

<?php elseif ($tab === 'impostazioni'): ?>
        
        <?php
        $s_max_emails = linfa_get_setting($pdo, 'max_emails_per_report', '10');
        $s_max_reports = linfa_get_setting($pdo, 'max_reports_per_cf_weekly', '5');
        $s_report_expiry_days = linfa_get_setting($pdo, 'report_expiry_days', '30');
        $s_tg_token = linfa_get_setting($pdo, 'telegram_bot_token', '');
        $s_tg_chat  = linfa_get_setting($pdo, 'telegram_chat_id', '');
        ?>

        <div class="row justify-content-center">
            <div class="col-lg-6">
                <form method="POST">
                    <input type="hidden" name="action" value="save_settings">
                    <?= linfa_csrf_field_admin() ?>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h3 class="h6 fw-bold mb-4" style="color: #1a3a2a;">Limiti della piattaforma</h3>

                            <div class="mb-4">
                                <label class="form-label fw-medium" style="font-size:0.88rem;">
                                    Email massime per segnalazione
                                </label>
                                <input type="number" name="max_emails_per_report" class="form-control"
                                       value="<?= htmlspecialchars($s_max_emails) ?>" min="1" max="100" required>
                                <div class="form-text" style="font-size:0.78rem;">
                                    Numero massimo di email che possono essere inviate dalla pagina pubblica di una singola segnalazione.
                                    Attualmente impostato a <strong><?= htmlspecialchars($s_max_emails) ?></strong>.
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-medium" style="font-size:0.88rem;">
                                    Segnalazioni settimanali per codice fiscale
                                </label>
                                <input type="number" name="max_reports_per_cf_weekly" class="form-control"
                                       value="<?= htmlspecialchars($s_max_reports) ?>" min="1" max="100" required>
                                <div class="form-text" style="font-size:0.78rem;">
                                    Numero massimo di nuove segnalazioni che uno stesso codice fiscale pu&ograve; creare in 7 giorni.
                                    Attualmente impostato a <strong><?= htmlspecialchars($s_max_reports) ?></strong>.
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-medium" style="font-size:0.88rem;">
                                    Giorni di validit&agrave; segnalazione
                                </label>
                                <input type="number" name="report_expiry_days" class="form-control"
                                       value="<?= htmlspecialchars($s_report_expiry_days) ?>" min="1" max="365" required>
                                <div class="form-text" style="font-size:0.78rem;">
                                    Numero di giorni dopo i quali una segnalazione scade e viene rimossa dalla mappa pubblica.
                                    Attualmente impostato a <strong><?= htmlspecialchars($s_report_expiry_days) ?></strong> giorni.
                                </div>
                            </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-body p-4">
                        <h3 class="h6 fw-bold mb-4" style="color: #1a3a2a;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1a3a2a" stroke-width="2" style="vertical-align:-3px;margin-right:4px;"><path d="M21.2 15.2c.5-.5.8-1.1.8-1.8V5c0-1.1-.9-2-2-2H4c-1.1 0-2 .9-2 2v8.4c0 .7.3 1.3.8 1.8L12 22l9.2-6.8z"/></svg>
                            Telegram Bot
                        </h3>

                            <div class="mb-3">
                                <label class="form-label fw-medium" style="font-size:0.88rem;">Bot Token</label>
                                <input type="text" name="telegram_bot_token" class="form-control font-monospace"
                                       value="<?= htmlspecialchars($s_tg_token) ?>"
                                       placeholder="123456789:AAHdqTcvCH1...">
                                <div class="form-text" style="font-size:0.78rem;">
                                    Token ottenuto da <strong>@BotFather</strong> su Telegram.
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-medium" style="font-size:0.88rem;">Chat ID o @username canale</label>
                                <input type="text" name="telegram_chat_id" class="form-control font-monospace"
                                       value="<?= htmlspecialchars($s_tg_chat) ?>"
                                       placeholder="@LinfaSegnalazioni o -1001234567890">
                                <div class="form-text" style="font-size:0.78rem;">
                                    Username del canale (es. <code>@NomeCanale</code>) oppure il Chat ID numerico. Il bot deve essere amministratore del canale.
                                </div>
                            </div>

                            <?php if ($s_tg_token && $s_tg_chat): ?>
                            <div class="alert alert-success py-2 mb-3" style="font-size:0.82rem;">
                                Telegram configurato. Ogni nuova segnalazione invier&agrave; una notifica al canale.
                            </div>
                            <?php endif; ?>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 mt-4 mb-3" style="font-size:1rem;padding:12px;">Salva tutte le impostazioni</button>
                </form>
                
                <?php if (($_SESSION['admin_user_id'] ?? 0) > 0): ?>
                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-body p-4">
                        <h3 class="h6 fw-bold mb-4" style="color: #1a3a2a;">Cambia la tua password</h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="change_password">
                            <?= linfa_csrf_field_admin() ?>
                            <div class="mb-3">
                                <label class="form-label fw-medium" style="font-size:0.88rem;">Password attuale</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-medium" style="font-size:0.88rem;">Nuova password</label>
                                <input type="password" name="new_password" class="form-control" minlength="8" required>
                                <div class="form-text" style="font-size:0.78rem;">Minimo 8 caratteri.</div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-medium" style="font-size:0.88rem;">Conferma nuova password</label>
                                <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                            </div>
                            <button type="submit" class="btn btn-outline-primary w-100">Aggiorna password</button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (($_SESSION['admin_user_ruolo'] ?? '') === 'admin'): ?>
                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-body p-4">
                        <h3 class="h6 fw-bold mb-4" style="color: #1a3a2a;">Utenti admin</h3>

                        <?php
                        $adminUsers = [];
                        try {
                            $adminUsers = $pdo->query("SELECT id, email, nome, ruolo, attivo, last_login, created_at FROM admin_users ORDER BY created_at ASC")->fetchAll();
                        } catch (Exception $e) {}
                        ?>

                        <?php if ($adminUsers): ?>
                        <div class="table-responsive mb-4">
                            <table class="table table-sm" style="font-size:0.82rem;">
                                <thead>
                                    <tr>
                                        <th>Nome</th>
                                        <th>Email</th>
                                        <th>Ruolo</th>
                                        <th>Stato</th>
                                        <th>Ultimo accesso</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($adminUsers as $au): ?>
                                    <tr<?= !$au['attivo'] ? ' class="text-muted"' : '' ?>>
                                        <td class="fw-medium"><?= htmlspecialchars($au['nome']) ?></td>
                                        <td><code style="font-size:0.78rem;"><?= htmlspecialchars($au['email']) ?></code></td>
                                        <td><span class="badge <?= $au['ruolo'] === 'admin' ? 'bg-primary' : 'bg-secondary' ?>"><?= $au['ruolo'] ?></span></td>
                                        <td><?= $au['attivo'] ? '<span class="text-success">Attivo</span>' : '<span class="text-danger">Disabilitato</span>' ?></td>
                                        <td><?= $au['last_login'] ? date('d/m/Y H:i', strtotime($au['last_login'])) : '<span class="text-muted">Mai</span>' ?></td>
                                        <td>
                                            <?php if ($au['id'] != ($_SESSION['admin_user_id'] ?? 0)): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="toggle_admin_user">
                                                <input type="hidden" name="user_id" value="<?= $au['id'] ?>">
                                                <?= linfa_csrf_field_admin() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-<?= $au['attivo'] ? 'warning' : 'success' ?>" title="<?= $au['attivo'] ? 'Disabilita' : 'Abilita' ?>">
                                                    <?= $au['attivo'] ? 'Disabilita' : 'Abilita' ?>
                                                </button>
                                            </form>
                                            <form method="POST" style="display:inline;" data-confirm="Eliminare questo utente?">
                                                <input type="hidden" name="action" value="delete_admin_user">
                                                <input type="hidden" name="user_id" value="<?= $au['id'] ?>">
                                                <?= linfa_csrf_field_admin() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Elimina">Elimina</button>
                                            </form>
                                            <?php else: ?>
                                            <span class="text-muted" style="font-size:0.75rem;">(tu)</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>

                        <h4 class="h6 fw-bold mb-3" style="font-size:0.88rem;color:#057777;">Aggiungi nuovo utente</h4>
                        <form method="POST" class="admin-user-form">
                            <input type="hidden" name="action" value="add_admin_user">
                            <?= linfa_csrf_field_admin() ?>
                            <div class="row g-2 mb-2">
                                <div class="col-sm-6">
                                    <input type="text" name="new_user_nome" class="form-control form-control-sm" placeholder="Nome" required>
                                </div>
                                <div class="col-sm-6">
                                    <input type="email" name="new_user_email" class="form-control form-control-sm" placeholder="Email" required>
                                </div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-sm-6">
                                    <input type="password" name="new_user_password" class="form-control form-control-sm" placeholder="Password (min 8 car.)" minlength="8" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-medium" style="font-size:0.78rem;margin-bottom:0.2rem;">Ruolo</label>
                                    <select name="new_user_ruolo" class="form-select form-select-sm">
                                        <option value="admin">Admin</option>
                                        <option value="editor">Editor</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-sm btn-outline-primary">Aggiungi utente</button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>

<?php elseif ($tab === 'telegram'): ?>
        
        <?php
        $tg_configured = linfa_get_setting($pdo, 'telegram_bot_token', '') && linfa_get_setting($pdo, 'telegram_chat_id', '');
        ?>

        <div class="row justify-content-center">
            <div class="col-lg-7">

                <?php if (!$tg_configured): ?>
                <div class="alert alert-warning">
                    Telegram non &egrave; ancora configurato. Vai nella tab <a href="index.php?tab=impostazioni">Impostazioni</a> per inserire il Bot Token e il Chat ID del canale.
                </div>
                <?php else: ?>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h3 class="h6 fw-bold mb-3" style="color: #1a3a2a;">Invia messaggio al canale</h3>
                        <p style="font-size:0.82rem;color:#666;margin-bottom:1rem;">
                            Scrivi un messaggio e verr&agrave; inviato al canale Telegram collegato. Supporta la formattazione Markdown:
                            <code>*grassetto*</code>, <code>_corsivo_</code>, <code>`codice`</code>.
                        </p>
                        <form method="POST">
                            <input type="hidden" name="action" value="send_telegram">
                            <?= linfa_csrf_field_admin() ?>

                            <div class="mb-3">
                                <textarea name="tg_message" class="form-control" rows="5"
                                          placeholder="Scrivi il messaggio da inviare al canale..."
                                          style="font-size:0.92rem;" required><?= htmlspecialchars($_POST['tg_message'] ?? '') ?></textarea>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary flex-grow-1">
                                    Invia al canale
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-body p-4">
                        <h3 class="h6 fw-bold mb-3" style="color: #1a3a2a;">Messaggi rapidi</h3>
                        <p style="font-size:0.82rem;color:#666;margin-bottom:1rem;">Template pronti per messaggi frequenti. Clicca per compilare il campo sopra.</p>
                        <div class="d-flex flex-column gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm text-start" data-call="fillField" data-args="[&quot;textarea[name=tg_message]&quot;, &quot;$data-msg&quot;]"
                                data-msg="&#x1f6a8; *Aggiornamento LINFA*&#10;&#10;Nuove funzionalità disponibili sulla piattaforma! Visita il sito per scoprirle.&#10;&#10;&#x1f449; <?= htmlspecialchars(rtrim(BASE_URL, '/')) ?>">
                                Annuncio aggiornamento
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm text-start" data-call="fillField" data-args="[&quot;textarea[name=tg_message]&quot;, &quot;$data-msg&quot;]"
                                data-msg="&#x1f333; *Aiutaci a proteggere il verde urbano!*&#10;&#10;Se vedi un albero danneggiato, capitozzato o tagliato illegalmente, segnalalo su LINFA in 2 minuti.&#10;&#10;&#x1f449; <?= htmlspecialchars(rtrim(BASE_URL, '/')) ?>/segnala">
                                Invito a segnalare
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm text-start" data-call="fillField" data-args="[&quot;textarea[name=tg_message]&quot;, &quot;$data-msg&quot;]"
                                data-msg="&#x1f5fa; *Mappa aggiornata!*&#10;&#10;Consulta le ultime segnalazioni nella tua citt&agrave;:&#10;&#10;&#x1f449; <?= htmlspecialchars(rtrim(BASE_URL, '/')) ?>/mappa">
                                Mappa aggiornata
                            </button>
                        </div>
                    </div>
                </div>

                <?php endif; ?>
            </div>
        </div>

<?php endif; ?>

    </div>

    <footer class="site-footer site-footer--admin"><div class="container"><p class="mb-0">LINFA &mdash; Pannello di Amministrazione</p></div></footer>
<script src="../assets/actions.js"></script>
</body>
</html>
