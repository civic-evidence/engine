<?php
/**
 * ============================================================
 * PlasticPull — Pagina pubblica della segnalazione
 * URL: /PP-2026-00001
 * ============================================================
 */
require_once __DIR__ . '/config.php';

$token = isset($_GET['token']) ? trim($_GET['token']) : '';
$is_expired = false;

if (!$token || !preg_match('/^PP-\d{4}-\d{5}$/', $token)) {
    http_response_code(404);
    $errore = 'Token non valido.';
    $report = null;
} else {
    try {
        $stmt = $pdo->prepare("
            SELECT id, token, lat, lng, indirizzo, tipo_rifiuto, note,
                   photo_paths, public_pdf_path, status, created_at, expires_at, view_count
            FROM reports
            WHERE token = ? AND status = 'approved'
            LIMIT 1
        ");
        $stmt->execute([$token]);
        $report = $stmt->fetch();
        $errore = $report ? null : 'Segnalazione non trovata o non ancora approvata.';
        if (!$report) http_response_code(404);

        if ($report && $report['expires_at'] && strtotime($report['expires_at']) < time()) {
            $is_expired = true;
        }

        if ($report) {
            $pdo->prepare("UPDATE reports SET view_count = view_count + 1 WHERE token = ?")->execute([$token]);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        $errore = 'Errore interno del server.';
        $report = null;
    }
}

$tipi = [
    'plastica'    => 'Rifiuti in plastica',
    'ingombranti' => 'Rifiuti ingombranti',
    'edili'       => 'Rifiuti edili/inerti',
    'organici'    => 'Rifiuti organici',
    'pericolosi'  => 'Rifiuti pericolosi',
    'misti'       => 'Rifiuti misti',
    'altro'       => 'Altro',
];

// PEC lookup tramite reverse geocoding
$pecComune = null;
$comuneNome = '';
if ($report && $report['lat'] && $report['lng']) {
    try {
        $nominatimUrl = 'https://nominatim.openstreetmap.org/reverse?format=json'
            . '&lat=' . urlencode($report['lat'])
            . '&lon=' . urlencode($report['lng'])
            . '&zoom=10&addressdetails=1&accept-language=it';

        $ctx = stream_context_create([
            'http' => [
                'header' => "User-Agent: PlasticPull/1.0\r\n",
                'timeout' => 5,
            ]
        ]);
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
            if (count($parti) >= 2) {
                $comuneNome = $parti[1];
            }
        }

        if ($comuneNome) {
            $stmtPec = $pdo->prepare("
                SELECT nome_ente, pec, email_ordinaria, tipo_ente, provincia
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
        error_log('PP PEC lookup error: ' . $e->getMessage());
    }
}

// Conta email inviate
$emailsSent = 0;
$maxEmailsPerReport = 10;
if ($report) {
    $maxEmailsPerReport = (int) pp_get_setting($pdo, 'max_emails_per_report', 10);
    try {
        $stmtEL = $pdo->prepare("SELECT COUNT(*) FROM email_log WHERE report_token = ?");
        $stmtEL->execute([$report['token']]);
        $emailsSent = (int) $stmtEL->fetchColumn();
    } catch (Exception $e) {}
}
$emailLimitReached = ($emailsSent >= $maxEmailsPerReport);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if (!$report || $is_expired): ?><meta name="robots" content="noindex"><?php endif; ?>
    <title><?= $report ? 'Segnalazione ' . htmlspecialchars($report['token']) . ' — ' . htmlspecialchars($tipi[$report['tipo_rifiuto']] ?? $report['tipo_rifiuto']) . ' a ' . htmlspecialchars($report['indirizzo']) : 'Segnalazione non trovata' ?> &mdash; PlasticPull</title>
    <meta name="description" content="<?= $report ? 'Segnalazione rifiuti abbandonati ' . htmlspecialchars($report['token']) . ' — ' . htmlspecialchars($report['indirizzo']) : 'Segnalazione non trovata' ?>">
    <?php if ($report): ?>
    <link rel="canonical" href="<?= htmlspecialchars(BASE_URL . $report['token']) ?>">
    <meta property="og:type" content="article">
    <meta property="og:title" content="Ho segnalato rifiuti abbandonati &mdash; <?= htmlspecialchars($report['token']) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($tipi[$report['tipo_rifiuto']] ?? $report['tipo_rifiuto']) ?> a <?= htmlspecialchars($report['indirizzo']) ?>. Segnala anche tu i rifiuti abbandonati nella tua zona con PlasticPull.">
    <meta property="og:url" content="<?= htmlspecialchars(BASE_URL . $report['token']) ?>">
    <meta property="og:site_name" content="PlasticPull">
    <meta property="og:locale" content="it_IT">
    <?php endif; ?>
    <link rel="shortcut icon" href="https://plasticpull.it/assets/img/favicon.png" type="image/png">
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/theme.css">
    <link rel="stylesheet" href="style.css">
    <?php if ($report): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <?php endif; ?>
</head>
<body>

    <?php $currentPage = ''; include __DIR__ . '/includes/navbar.php'; ?>

<?php if (!$report): ?>
    <section class="py-10">
        <div class="container" style="max-width: 600px; text-align: center;">
            <div style="font-size: 4rem; margin-bottom: 1rem;">&#128465;</div>
            <h1 class="display-5 mb-3">Segnalazione non trovata</h1>
            <p class="text-muted mb-5"><?= htmlspecialchars($errore) ?></p>
            <a href="mappa" class="btn btn-primary btn-lg">Vai alla mappa</a>
        </div>
    </section>
<?php else: ?>
    <?php if ($is_expired): ?>
    <div class="alert alert-warning mb-0 rounded-0" style="background:#fff3cd;border-color:#ffc107;border-width:2px;padding:1rem;text-align:center;font-weight:600;">
        <span style="color:#664d03;">&#9888; Questa segnalazione &egrave; scaduta</span>
    </div>
    <?php endif; ?>

    <section class="hero-compact">
        <div class="container text-center">
            <div class="token-badge token-badge--light mb-3"><?= htmlspecialchars($report['token']) ?></div>
            <h1 class="h3 mb-1" style="color: #fff;"><?= htmlspecialchars($tipi[$report['tipo_rifiuto']] ?? $report['tipo_rifiuto']) ?></h1>
            <p class="mb-0" style="opacity: 0.85; color: #fff;"><?= htmlspecialchars($report['indirizzo']) ?></p>
        </div>
    </section>

    <section class="py-8">
        <div class="container" style="max-width: 820px;">
            <div class="card shadow-sm mb-5">
                <div class="card-body p-0">
                    <div id="map" style="height: 350px; border-radius: 0.5rem;"></div>
                </div>
            </div>

            <div class="row g-4 mb-5">
                <div class="col-md-6">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <h3 class="h6 fw-bold mb-3" style="color: #54A8C7;">Dettagli</h3>
                            <table class="table table-sm table-borderless mb-0" style="font-size: 0.85rem;">
                                <tr><td class="fw-medium text-muted" style="width:40%">Token</td><td><code><?= htmlspecialchars($report['token']) ?></code></td></tr>
                                <tr><td class="fw-medium text-muted">Tipo</td><td><?= htmlspecialchars($tipi[$report['tipo_rifiuto']] ?? $report['tipo_rifiuto']) ?></td></tr>
                                <tr><td class="fw-medium text-muted">Indirizzo</td><td><?= htmlspecialchars($report['indirizzo']) ?></td></tr>
                                <tr><td class="fw-medium text-muted">Coordinate</td><td><?= htmlspecialchars($report['lat']) ?>, <?= htmlspecialchars($report['lng']) ?></td></tr>
                                <tr><td class="fw-medium text-muted">Data</td><td><?= date('d/m/Y \a\l\l\e H:i', strtotime($report['created_at'])) ?></td></tr>
                                <?php if ($report['expires_at']): ?>
                                <tr><td class="fw-medium text-muted">Scade il</td><td><?= date('d/m/Y', strtotime($report['expires_at'])) ?></td></tr>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <h3 class="h6 fw-bold mb-3" style="color: #54A8C7;">Note</h3>
                            <p class="mb-0" style="font-size: 0.85rem; color: #60697B;">
                                <?= $report['note'] ? nl2br(htmlspecialchars($report['note'])) : '<em>Nessuna nota aggiuntiva.</em>' ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <?php
            $photos = [];
            if ($report['photo_paths']) {
                $decoded = json_decode($report['photo_paths'], true);
                if (is_array($decoded)) $photos = $decoded;
            }
            if (!empty($photos)): ?>
            <h3 class="h5 fw-bold mb-3" style="color: #54A8C7;">Documentazione fotografica</h3>
            <div class="segnalazione-photos mb-5">
                <?php foreach ($photos as $photo): ?>
                <div class="segnalazione-photos__item">
                    <img src="<?= htmlspecialchars($photo) ?>" alt="Foto rifiuti" loading="lazy">
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- PEC enti competenti -->
            <?php if ($pecComune): ?>
            <div class="card border-0 shadow-sm mb-4" style="background: #fff;">
                <div class="card-body p-4">
                    <h3 class="h6 fw-bold mb-1" style="color: #343F52;">Comune competente per questa zona</h3>
                    <p style="font-size: 0.8rem; color: #60697B; margin-bottom: 1rem;">
                        Indirizzo PEC a cui inviare la segnalazione tramite la tua casella PEC.
                    </p>
                    <div class="pec-enti-list">
                        <div class="pec-ente-card">
                            <div class="pec-ente-card__name"><?= htmlspecialchars($pecComune['nome_ente']) ?></div>
                            <div class="pec-ente-card__pec">
                                <span class="pec-ente-card__label">PEC:</span>
                                <code><?= htmlspecialchars($pecComune['pec']) ?></code>
                                <button class="pec-ente-card__copy" onclick="copiaTestoBtn(this, '<?= htmlspecialchars($pecComune['pec'], ENT_QUOTES) ?>')" title="Copia PEC">&#128203;</button>
                            </div>
                            <?php if (!empty($pecComune['email_ordinaria'])): ?>
                            <div class="pec-ente-card__email"><span class="pec-ente-card__label">Email:</span> <?= htmlspecialchars($pecComune['email_ordinaria']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Form invio email al comune da parte di visitatori -->
            <?php if ($pecComune && !empty($pecComune['email_ordinaria'])): ?>
            <div class="card border-0 shadow-sm mb-4" id="inviaEmailCard">
                <div class="card-body p-4">
                    <h3 class="h6 fw-bold mb-1" style="color: #54A8C7;">Invia anche tu una segnalazione al Comune</h3>
                    <p style="font-size: 0.8rem; color: #60697B; margin-bottom: 0.5rem;">
                        Compila i campi e invia una email a <strong><?= htmlspecialchars($pecComune['nome_ente']) ?></strong>
                        per segnalare lo stesso problema. Pi&ugrave; cittadini segnalano, maggiore &egrave; l'impatto.
                    </p>
                    <p style="font-size: 0.75rem; color: #999; margin-bottom: 1rem;">
                        Email inviate per questa segnalazione: <strong><?= $emailsSent ?>/<?= $maxEmailsPerReport ?></strong>
                    </p>
                    <?php if ($emailLimitReached): ?>
                    <div class="alert alert-warning mb-0" style="font-size: 0.85rem;">
                        &Egrave; stato raggiunto il limite massimo di <?= $maxEmailsPerReport ?> email per questa segnalazione.
                    </div>
                    <?php else: ?>
                    <form id="formEmailVisitatore" onsubmit="return inviaEmailVisitatore(event)">
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label for="vis_nome" class="form-label" style="font-size:0.82rem;font-weight:600;">Nome</label>
                                <input type="text" class="form-control form-control-sm" id="vis_nome" name="nome" required minlength="2" placeholder="Mario">
                            </div>
                            <div class="col-sm-6">
                                <label for="vis_cognome" class="form-label" style="font-size:0.82rem;font-weight:600;">Cognome</label>
                                <input type="text" class="form-control form-control-sm" id="vis_cognome" name="cognome" required minlength="2" placeholder="Rossi">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="vis_cf" class="form-label" style="font-size:0.82rem;font-weight:600;">Codice Fiscale</label>
                            <input type="text" class="form-control form-control-sm" id="vis_cf" name="codice_fiscale" required
                                   pattern="[A-Za-z]{6}[0-9]{2}[A-Za-z][0-9]{2}[A-Za-z][0-9]{3}[A-Za-z]"
                                   maxlength="16" placeholder="RSSMRA85M01H501Z" style="text-transform:uppercase;">
                        </div>
                        <div class="mb-3">
                            <div class="g-recaptcha" data-sitekey="<?= RECAPTCHA_SITE_KEY ?>"></div>
                        </div>
                        <div id="visitorEmailFeedback" style="display:none; font-size:0.82rem; margin-bottom:0.75rem;"></div>
                        <button type="submit" id="visitorEmailBtn" class="btn btn-sm fw-bold"
                                style="background:#54A8C7;color:#fff;padding:0.5rem 1.5rem;border-radius:2rem;">
                            Invia email a <?= htmlspecialchars($pecComune['nome_ente']) ?>
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- CTA -->
            <div class="card border-0 shadow-sm mb-5" style="background: #f0f8fb; border: 1px solid #bde0ee !important;">
                <div class="card-body p-4 text-center">
                    <h3 class="h6 fw-bold mb-2" style="color: #343F52;">Hai visto gli stessi rifiuti?</h3>
                    <p style="font-size: 0.85rem; color: #60697B; margin-bottom: 1rem;">
                        Pi&ugrave; persone segnalano lo stesso problema, maggiore &egrave; l'impatto.
                        Crea la tua segnalazione personale in pochi minuti.
                    </p>
                    <a href="segnala" class="home-hero__btn" style="font-size: 0.88rem;">Crea la tua segnalazione &rarr;</a>
                </div>
            </div>

            <div class="alert alert-light mb-5" style="font-size: 0.8rem; border: 1px solid #dee2e6;">
                <strong>Riferimenti normativi:</strong>
                Art. 192 D.Lgs. 152/2006 &middot; Art. 255-256 &middot; L. 68/2015 (ecoreati)
                <a href="guida" class="fw-medium" style="color:#54A8C7;">Approfondisci &rarr;</a>
            </div>

            <div class="text-center mb-5">
                <p class="text-muted mb-2" style="font-size: 0.8rem;">Condividi questa segnalazione</p>
                <button class="btn btn-sm btn-outline-secondary" onclick="copiaLink()">&#128279; Copia link</button>
                <p class="text-muted mt-2" id="copiaFeedback" style="font-size: 0.75rem; display: none;">Link copiato!</p>
            </div>
        </div>
    </section>
<?php endif; ?>

    <?php include __DIR__ . '/includes/cookie-banner.php'; ?>
    <?php include __DIR__ . '/includes/footer.php'; ?>

<?php if ($report): ?>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
    (function () {
        var lat = <?= (float) $report['lat'] ?>;
        var lng = <?= (float) $report['lng'] ?>;
        var map = L.map('map', {
            zoomControl: false, scrollWheelZoom: false, dragging: false,
            touchZoom: false, doubleClickZoom: false, boxZoom: false, keyboard: false
        }).setView([lat, lng], 16);
        L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OSM</a> &copy; <a href="https://carto.com/">CARTO</a>',
            subdomains: 'abcd', maxZoom: 20
        }).addTo(map);
        L.marker([lat, lng]).addTo(map)
            .bindPopup('<strong>' + <?= json_encode($tipi[$report['tipo_rifiuto']] ?? $report['tipo_rifiuto']) ?> + '</strong><br>' + <?= json_encode($report['indirizzo']) ?>)
            .openPopup();
    })();

    function copiaLink() {
        navigator.clipboard.writeText(window.location.href).then(function () {
            var fb = document.getElementById('copiaFeedback');
            fb.style.display = 'block';
            setTimeout(function () { fb.style.display = 'none'; }, 2000);
        });
    }
    function copiaTestoBtn(btn, testo) {
        navigator.clipboard.writeText(testo).then(function () {
            var orig = btn.innerHTML;
            btn.innerHTML = '&#9989;';
            setTimeout(function () { btn.innerHTML = orig; }, 1500);
        });
    }

    function inviaEmailVisitatore(e) {
        e.preventDefault();
        var btn = document.getElementById('visitorEmailBtn');
        var fb = document.getElementById('visitorEmailFeedback');
        var nome = document.getElementById('vis_nome').value.trim();
        var cognome = document.getElementById('vis_cognome').value.trim();
        var cf = document.getElementById('vis_cf').value.trim().toUpperCase();
        var captchaResponse = '';
        try { captchaResponse = grecaptcha.getResponse(); } catch(ex) {}

        if (!nome || !cognome || !cf) {
            fb.style.display = 'block'; fb.style.color = '#dc3545';
            fb.textContent = 'Compila tutti i campi.'; return false;
        }
        if (!captchaResponse) {
            fb.style.display = 'block'; fb.style.color = '#dc3545';
            fb.textContent = 'Completa il captcha prima di inviare.'; return false;
        }

        if (!confirm('Stai per inviare una segnalazione formale a ' + <?= json_encode($pecComune ? ($pecComune["nome_ente"] ?? "") : "") ?> + '. I tuoi dati saranno inclusi nella email. Vuoi procedere?')) {
            return false;
        }

        btn.disabled = true; btn.textContent = 'Invio in corso...'; fb.style.display = 'none';

        var data = new FormData();
        data.append('token', '<?= htmlspecialchars($report["token"]) ?>');
        data.append('nome', nome);
        data.append('cognome', cognome);
        data.append('codice_fiscale', cf);
        data.append('g-recaptcha-response', captchaResponse);

        fetch('api/send_email_visitor.php', { method: 'POST', body: data })
        .then(function(r) { return r.json(); })
        .then(function(json) {
            if (json.success) {
                fb.style.display = 'block'; fb.style.color = '#16a34a';
                fb.innerHTML = '<strong>Email inviata!</strong> ' + json.message;
                btn.textContent = 'Email inviata'; btn.style.background = '#16a34a';
            } else {
                fb.style.display = 'block'; fb.style.color = '#dc3545';
                fb.textContent = json.error || 'Errore.';
                btn.disabled = false; btn.textContent = 'Riprova';
                try { grecaptcha.reset(); } catch(ex) {}
            }
        })
        .catch(function() {
            fb.style.display = 'block'; fb.style.color = '#dc3545';
            fb.textContent = 'Errore di rete.';
            btn.disabled = false; btn.textContent = 'Riprova';
            try { grecaptcha.reset(); } catch(ex) {}
        });
        return false;
    }
    </script>
<?php endif; ?>
</body>
</html>
