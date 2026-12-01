<?php
/**
 * ============================================================
 * LINFA — Pagina pubblica della segnalazione
 * URL: /linfa/LINFA-2026-00001
 * ============================================================
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/seo.php';

$token = isset($_GET['token']) ? trim($_GET['token']) : '';
$is_expired = false;

if (!$token || !preg_match('/^LINFA-\d{4}-\d{5}$/', $token)) {
    http_response_code(404);
    $errore = 'Token non valido.';
    $report = null;
} else {
    try {
        $stmt = $pdo->prepare("
            SELECT id, token, lat, lng, indirizzo, tipo_danno, note,
                   photo_paths, public_pdf_path, status, created_at, expires_at, view_count,
                   comune, comune_slug, provincia_sigla, regione
            FROM reports
            WHERE token = ? AND status = 'approved'
            LIMIT 1
        ");
        $stmt->execute([$token]);
        $report = $stmt->fetch();
        $errore = $report ? null : 'Segnalazione non trovata o non ancora approvata.';
        if (!$report) http_response_code(404);

        // Check if expired
        if ($report && $report['expires_at'] && strtotime($report['expires_at']) < time()) {
            $is_expired = true;
        }

        // Increment view count
        if ($report) {
            $pdo->prepare("UPDATE reports SET view_count = view_count + 1 WHERE token = ?")->execute([$token]);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        $errore = 'Errore interno del server.';
        $report = null;
    }
}

$tipi = ['taglio' => 'Taglio abusivo', 'capitozzatura' => 'Capitozzatura', 'altro' => 'Altro danno'];

// PEC lookup tramite reverse geocoding (usa lat/lng per trovare il comune corretto)
$pecComune = null;
$pecSovrintendenza = null;
$comuneNome = '';
if ($report && $report['lat'] && $report['lng']) {
    try {
        // Reverse geocoding con Nominatim per ottenere il nome esatto del comune
        $nominatimUrl = GEOCODER_URL . '/reverse?format=json'
            . '&lat=' . urlencode($report['lat'])
            . '&lon=' . urlencode($report['lng'])
            . '&zoom=10&addressdetails=1&accept-language=it';

        $ctx = stream_context_create([
            'http' => [
                'header' => "User-Agent: LINFA-CivicTech/1.0\r\n",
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

        // Fallback: prova a estrarre il comune dall'indirizzo (seconda parte)
        if (!$comuneNome) {
            $parti = array_map('trim', explode(',', $report['indirizzo']));
            if (count($parti) >= 2) {
                $comuneNome = $parti[1]; // tipicamente "Via X, Comune, Provincia"
            }
        }

        if ($comuneNome) {
            // Cerca prima il match esatto "Comune di X", poi LIKE
            $stmtPec = $pdo->prepare("
                SELECT nome_ente, pec, email_ordinaria, tipo_ente, provincia
                FROM enti_pec
                WHERE tipo_ente = 'comune'
                  AND (nome_ente LIKE ? OR nome_ente LIKE ?)
                ORDER BY
                    CASE WHEN nome_ente LIKE ? THEN 0 ELSE 1 END,
                    nome_ente ASC
                LIMIT 1
            ");
            $likeExact = 'Comune di ' . $comuneNome;
            $likePartial = '%' . $comuneNome . '%';
            $stmtPec->execute([$likeExact, $likePartial, $likeExact]);
            $pecComune = $stmtPec->fetch();

            // Se trovato il comune, cerca la sovrintendenza della stessa provincia
            if ($pecComune) {
                $stmtSov = $pdo->prepare("
                    SELECT nome_ente, pec, email_ordinaria, tipo_ente
                    FROM enti_pec
                    WHERE tipo_ente = 'sovrintendenza' AND provincia = ?
                    ORDER BY nome_ente ASC
                    LIMIT 1
                ");
                $stmtSov->execute([$pecComune['provincia']]);
                $pecSovrintendenza = $stmtSov->fetch();
            }
        }
    } catch (Exception $e) {
        error_log('LINFA PEC lookup error: ' . $e->getMessage());
    }
}

// Conta email inviate per questa segnalazione
$emailsSent = 0;
$maxEmailsPerReport = 10;
if ($report) {
    $maxEmailsPerReport = (int) linfa_get_setting($pdo, 'max_emails_per_report', 10);
    try {
        $stmtEL = $pdo->prepare("SELECT COUNT(*) FROM email_log WHERE report_token = ?");
        $stmtEL->execute([$report['token']]);
        $emailsSent = (int) $stmtEL->fetchColumn();
    } catch (Exception $e) {
        // tabella non ancora creata
    }
}
$emailLimitReached = ($emailsSent >= $maxEmailsPerReport);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
    // 23/10/2026: le schede singole sono fuori dall'indice e dalla sitemap.
    // Restano consultabili dalla mappa e dalle pagine comune, che sono le
    // pagine pensate per le ricerche "taglio alberi <citta>".
    ?><meta name="robots" content="noindex, follow">
    <?php
    // 29/09/2026: title e description partono dal danno e dal luogo, non dal
    // token: nessuno cerca "LINFA-2026-00124", si cerca "taglio alberi <citta>".
    if ($report):
        $seoTipo = $tipi[$report['tipo_danno']] ?? $report['tipo_danno'];
        $seoLuogo = $report['indirizzo'];
        $seoData = date('d/m/Y', strtotime($report['created_at']));
        $seoTitle = $seoTipo . ' di alberi a ' . $seoLuogo . ' — segnalazione ' . $report['token'];
        $seoDesc = 'Segnalazione documentata di ' . mb_strtolower($seoTipo) . ' su alberi a '
                 . $seoLuogo . ', registrata il ' . $seoData
                 . '. Foto, coordinate e riferimenti normativi. Segnala anche tu con LINFA.';
    else:
        $seoTitle = 'Segnalazione non trovata';
        $seoDesc  = 'La segnalazione richiesta non esiste.';
    endif;
    ?>
    <title><?= htmlspecialchars($seoTitle) ?> &mdash; LINFA</title>
    <meta name="description" content="<?= htmlspecialchars($seoDesc) ?>">
    <?php if ($report): ?>
    <link rel="canonical" href="<?= htmlspecialchars(BASE_URL . $report['token']) ?>">
    <?php endif; ?>
    <?php if ($report):
        $ogTipo = $tipi[$report['tipo_danno']] ?? $report['tipo_danno'];
        $ogIndirizzo = htmlspecialchars($report['indirizzo']);
        $ogToken = htmlspecialchars($report['token']);
    ?>
    <meta property="og:type" content="article">
    <meta property="og:title" content="Ho segnalato un danno al verde urbano &mdash; <?= $ogToken ?>">
    <meta property="og:description" content="<?= htmlspecialchars($ogTipo) ?> a <?= $ogIndirizzo ?>. Anche tu puoi segnalare danni agli alberi della tua citt&agrave; con LINFA: bastano 3 minuti per creare un dossier con valore legale.">
    <meta property="og:url" content="<?= htmlspecialchars(BASE_URL . $report['token']) ?>">
    <meta property="og:site_name" content="LINFA">
    <meta property="og:locale" content="it_IT">
    <?php
        // Se c'è una foto, usala come og:image
        $ogPhotos = $report['photo_paths'] ? json_decode($report['photo_paths'], true) : [];
        if (!empty($ogPhotos)):
    ?>
    <meta property="og:image" content="<?= htmlspecialchars(BASE_URL . $ogPhotos[0]) ?>">
    <meta property="og:image:alt" content="<?= htmlspecialchars($ogTipo) ?> — <?= $ogIndirizzo ?>">
    <?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Ho segnalato un danno al verde urbano &mdash; <?= $ogToken ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($ogTipo) ?> a <?= $ogIndirizzo ?>. Segnala anche tu con LINFA.">
    <?php
    // 29/09/2026: dati strutturati Report + BreadcrumbList.
    require_once __DIR__ . '/includes/seo.php';
    $schemaSegn = linfa_schema_segnalazione($report, $ogTipo);
    ?>
    <script type="application/ld+json">
<?= json_encode($schemaSegn, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_PRETTY_PRINT) ?>
    </script>
    <?php endif; ?>
    
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/theme.css">
    <link rel="stylesheet" href="style.css">
    <?php if ($report): ?>
    <link rel="stylesheet" href="assets/leaflet/leaflet.css">
    <?php endif; ?>
</head>
<body>

    <?php $currentPage = ''; include __DIR__ . '/includes/navbar.php'; ?>

<?php if (!$report): ?>
    <section class="py-10">
        <div class="container" style="max-width: 600px; text-align: center;">
            <div style="font-size: 4rem; margin-bottom: 1rem;">&#128466;</div>
            <h1 class="display-5 mb-3">Segnalazione non trovata</h1>
            <p class="text-muted mb-5"><?= htmlspecialchars($errore) ?></p>
            <a href="mappa" class="btn btn-primary btn-lg">Vai alla mappa</a>
        </div>
    </section>
<?php else: ?>
    <?php if ($is_expired): ?>
    
    <div class="alert alert-warning mb-0 rounded-0" style="background:#fff3cd;border-color:#ffc107;border-width:2px;padding:1rem;text-align:center;font-weight:600;">
        <span style="color:#664d03;">&#9888; Segnalazione archiviata &mdash; il periodo di pubblicazione attiva di 30 giorni &egrave; terminato. I dati restano consultabili a fini di documentazione.</span>
    </div>
    <?php endif; ?>
    
    <section class="hero-compact">
        <div class="container text-center">
            <div class="token-badge token-badge--light mb-3"><?= htmlspecialchars($report['token']) ?></div>
            <h1 class="h3 mb-1" style="color: #fff;"><?= htmlspecialchars($tipi[$report['tipo_danno']] ?? $report['tipo_danno']) ?></h1>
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
                            <h3 class="h6 fw-bold mb-3" style="color: var(--bs-secondary);">Dettagli</h3>
                            <table class="table table-sm table-borderless mb-0" style="font-size: 0.85rem;">
                                <tr><td class="fw-medium text-muted" style="width:40%">Token</td><td><code><?= htmlspecialchars($report['token']) ?></code></td></tr>
                                <tr><td class="fw-medium text-muted">Tipo</td><td><?= htmlspecialchars($tipi[$report['tipo_danno']] ?? $report['tipo_danno']) ?></td></tr>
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
                            <h3 class="h6 fw-bold mb-3" style="color: var(--bs-secondary);">Note</h3>
                            <p class="mb-0" style="font-size: 0.85rem; color: var(--bs-gray-700);">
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
            <h3 class="h5 fw-bold mb-3" style="color: var(--bs-secondary);">Documentazione fotografica</h3>
            <div class="segnalazione-photos mb-5">
                <?php foreach ($photos as $photo): ?>
                <div class="segnalazione-photos__item">
                    <img src="<?= htmlspecialchars($photo) ?>" alt="Foto del danno" loading="lazy">
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <?php if ($pecComune || $pecSovrintendenza): ?>
            <div class="card border-0 shadow-sm mb-4" style="background: #fff;">
                <div class="card-body p-4">
                    <h3 class="h6 fw-bold mb-1" style="color: #1a3a2a;">Enti competenti per questa zona</h3>
                    <p style="font-size: 0.8rem; color: var(--bs-gray-700); margin-bottom: 1rem;">
                        Indirizzi PEC a cui inviare il dossier tramite la tua casella PEC.
                    </p>
                    <div class="pec-enti-list">
                        <?php if ($pecComune): ?>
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
                        <?php endif; ?>
                        <?php if ($pecSovrintendenza): ?>
                        <div class="pec-ente-card">
                            <div class="pec-ente-card__name"><?= htmlspecialchars($pecSovrintendenza['nome_ente']) ?></div>
                            <div class="pec-ente-card__pec">
                                <span class="pec-ente-card__label">PEC:</span>
                                <code><?= htmlspecialchars($pecSovrintendenza['pec']) ?></code>
                                <button class="pec-ente-card__copy" onclick="copiaTestoBtn(this, '<?= htmlspecialchars($pecSovrintendenza['pec'], ENT_QUOTES) ?>')" title="Copia PEC">&#128203;</button>
                            </div>
                            <?php if (!empty($pecSovrintendenza['email_ordinaria'])): ?>
                            <div class="pec-ente-card__email"><span class="pec-ente-card__label">Email:</span> <?= htmlspecialchars($pecSovrintendenza['email_ordinaria']) ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php // 29/09/2026: sulle segnalazioni archiviate il modulo si chiude.
                  // Inviare al Comune una email su un danno di mesi prima non
                  // produce un intervento e indebolisce le segnalazioni in corso. ?>
            <?php if ($is_expired && $pecComune && !empty($pecComune['email_ordinaria'])): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h3 class="h6 fw-bold mb-2" style="color: #057777;">Invio al Comune non piu disponibile</h3>
                    <p style="font-size: 0.85rem; color: var(--bs-gray-700); margin-bottom: 1rem;">
                        Questa segnalazione &egrave; archiviata, quindi non &egrave; pi&ugrave; possibile
                        inviare email al Comune da questa pagina. Se il danno &egrave; ancora in corso
                        o si &egrave; ripetuto, conviene aprire una segnalazione nuova con fotografie aggiornate.
                    </p>
                    <a href="segnala" class="btn btn-primary btn-sm">Crea una segnalazione nuova</a>
                </div>
            </div>
            <?php endif; ?>
            <?php if (!$is_expired && $pecComune && !empty($pecComune['email_ordinaria'])): ?>
            <div class="card border-0 shadow-sm mb-4" id="inviaEmailCard">
                <div class="card-body p-4">
                    <h3 class="h6 fw-bold mb-1" style="color: #057777;">Invia anche tu una segnalazione al Comune</h3>
                    <p style="font-size: 0.8rem; color: var(--bs-gray-700); margin-bottom: 0.5rem;">
                        Compila i campi sottostanti e invia una email a <strong><?= htmlspecialchars($pecComune['nome_ente']) ?></strong>
                        per segnalare lo stesso danno. Pi&ugrave; cittadini segnalano, maggiore &egrave; l'impatto.
                    </p>
                    <p style="font-size: 0.75rem; color: var(--bs-gray-700); margin-bottom: 1rem;">
                        Email inviate per questa segnalazione: <strong><?= $emailsSent ?>/<?= $maxEmailsPerReport ?></strong>
                    </p>
                    <?php if ($emailLimitReached): ?>
                    <div class="alert alert-warning mb-0" style="font-size: 0.85rem;">
                        &Egrave; stato raggiunto il limite massimo di <?= $maxEmailsPerReport ?> email per questa segnalazione.
                        Non &egrave; pi&ugrave; possibile inviare ulteriori email.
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
                            <label for="vis_email" class="form-label" style="font-size:0.82rem;font-weight:600;">La tua email</label>
                            <input type="email" class="form-control form-control-sm" id="vis_email" name="email" required
                                   placeholder="mario.rossi@email.it">
                            <div class="form-text" style="font-size:0.72rem;">L'email del Comune risulter&agrave; inviata da questo indirizzo. Riceverai una copia della segnalazione.</div>
                        </div>
                        <div class="mb-3">
                            <label for="vis_cf" class="form-label" style="font-size:0.82rem;font-weight:600;">Codice Fiscale</label>
                            <input type="text" class="form-control form-control-sm" id="vis_cf" name="codice_fiscale" required
                                   pattern="[A-Za-z]{6}[0-9]{2}[A-Za-z][0-9]{2}[A-Za-z][0-9]{3}[A-Za-z]"
                                   maxlength="16" placeholder="RSSMRA85M01H501Z" style="text-transform:uppercase;">
                        </div>
                        <div class="mb-3">
                            <?php require_once __DIR__ . '/includes/captcha.php'; echo captcha_widget(); ?>
                        </div>
                        <div id="visitorEmailFeedback" style="display:none; font-size:0.82rem; margin-bottom:0.75rem;"></div>
                        <button type="submit" id="visitorEmailBtn" class="btn btn-sm fw-bold"
                                style="background:#057777;color:#fff;padding:0.5rem 1.5rem;border-radius:2rem;">
                            Invia email a <?= htmlspecialchars($pecComune['nome_ente']) ?>
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php // 29/09/2026: collegamento alla pagina del comune. Serve al lettore
                  // per vedere gli altri casi nella stessa citta' e serve ai motori,
                  // perche' senza questo le pagine per comune non avrebbero
                  // collegamenti in entrata dalle singole segnalazioni. ?>
            <?php if (!empty($report['comune_slug'])): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h3 class="h6 fw-bold mb-2" style="color: #057777;">Altre segnalazioni a <?= htmlspecialchars($report['comune']) ?></h3>
                    <p style="font-size: 0.85rem; color: var(--bs-gray-700); margin-bottom: 1rem;">
                        Vedi tutte le segnalazioni di tagli e capitozzature a
                        <?= htmlspecialchars($report['comune']) ?>, a chi inviare la segnalazione in questo
                        comune e quali norme si applicano.
                    </p>
                    <a href="taglio-alberi-<?= htmlspecialchars($report['comune_slug']) ?>" class="btn btn-outline-secondary btn-sm">Taglio di alberi a <?= htmlspecialchars($report['comune']) ?> &rarr;</a>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="card border-0 shadow-sm mb-5" style="background: #f0fdf4; border: 1px solid #bbf7d0 !important;">
                <div class="card-body p-4 text-center">
                    <h3 class="h6 fw-bold mb-2" style="color: #1a3a2a;">Hai visto lo stesso danno?</h3>
                    <p style="font-size: 0.85rem; color: var(--bs-gray-700); margin-bottom: 1rem;">
                        Pi&ugrave; persone segnalano lo stesso danno, maggiore &egrave; l'impatto.
                        Crea la tua segnalazione personale in pochi minuti.
                    </p>
                    <a href="segnala" class="home-hero__btn" style="font-size: 0.88rem;">Crea la tua segnalazione &rarr;</a>
                </div>
            </div>

            <div class="alert alert-light mb-5" style="font-size: 0.8rem; border: 1px solid var(--bs-gray-300);">
                <strong>Riferimenti normativi:</strong>
                Art. 9 Cost. &middot; D.Lgs. 42/2004 &middot; L. 10/2013 &middot; D.Lgs. 152/2006 &middot; Art. 635 C.P.
                <a href="guida" class="fw-medium">Approfondisci &rarr;</a>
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
    <?php require __DIR__ . '/includes/client-config.php'; ?>
    <script src="assets/leaflet/leaflet.js"></script>
    <script>
    (function () {
        var lat = <?= (float) $report['lat'] ?>;
        var lng = <?= (float) $report['lng'] ?>;
        var map = L.map('map', {
            zoomControl: false,
            scrollWheelZoom: false,
            dragging: false,
            touchZoom: false,
            doubleClickZoom: false,
            boxZoom: false,
            keyboard: false
        }).setView([lat, lng], 16);
        // 29/09/2026: le mappe CARTO ora richiedono una chiave e le tessere
        // arrivano con la scritta "API KEY REQUIRED". Si usano le tessere OSM.
        L.tileLayer(window.APP_CONFIG.tileUrl, {
            attribution: window.APP_CONFIG.tileAttribution,
            maxZoom: 19
        }).addTo(map);
        // The popup is built from text nodes: the address is free text typed by the reporter.
        var popup = document.createElement('div');
        var popupTitle = document.createElement('strong');
        popupTitle.textContent = <?= json_encode($tipi[$report['tipo_danno']] ?? $report['tipo_danno'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        popup.appendChild(popupTitle);
        popup.appendChild(document.createElement('br'));
        popup.appendChild(document.createTextNode(<?= json_encode($report['indirizzo'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>));
        L.marker([lat, lng]).addTo(map)
            .bindPopup(popup)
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
        var form = document.getElementById('formEmailVisitatore');
        var btn = document.getElementById('visitorEmailBtn');
        var fb = document.getElementById('visitorEmailFeedback');
        var nome = document.getElementById('vis_nome').value.trim();
        var cognome = document.getElementById('vis_cognome').value.trim();
        var email = document.getElementById('vis_email').value.trim();
        var cf = document.getElementById('vis_cf').value.trim().toUpperCase();
        var captchaResponse = '';
        var altchaField = document.querySelector('input[name="altcha"]');
        captchaResponse = altchaField ? altchaField.value : '';

        if (!nome || !cognome || !email || !cf) {
            fb.style.display = 'block';
            fb.style.color = '#dc3545';
            fb.textContent = 'Compila tutti i campi.';
            return false;
        }
        if (document.querySelector('altcha-widget') && !captchaResponse) {
            fb.style.display = 'block';
            fb.style.color = '#dc3545';
            fb.textContent = 'Completa il captcha prima di inviare.';
            return false;
        }

        if (!confirm('Stai per inviare una segnalazione formale a ' + <?= json_encode($pecComune ? ($pecComune["nome_ente"] ?? "") : "", JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> + '. I tuoi dati (nome, cognome, email e codice fiscale) saranno inclusi nella email. Riceverai una copia. Vuoi procedere?')) {
            return false;
        }

        btn.disabled = true;
        btn.textContent = 'Invio in corso...';
        fb.style.display = 'none';

        var data = new FormData();
        data.append('token', '<?= htmlspecialchars($report["token"]) ?>');
        data.append('nome', nome);
        data.append('cognome', cognome);
        data.append('email', email);
        data.append('codice_fiscale', cf);
        data.append('altcha', captchaResponse);

        fetch('api/send_email_visitor.php', {
            method: 'POST',
            body: data
        })
        .then(function(r) { return r.json(); })
        .then(function(json) {
            if (json.success) {
                fb.style.display = 'block';
                fb.style.color = '#11813b';
                fb.innerHTML = '<strong>Email inviata con successo!</strong> ' + json.message;
                btn.textContent = 'Email inviata';
                btn.style.background = '#11813b';
                form.querySelectorAll('input').forEach(function(inp) { inp.disabled = true; });
            } else {
                fb.style.display = 'block';
                fb.style.color = '#dc3545';
                fb.textContent = json.error || 'Errore nell\'invio.';
                btn.disabled = false;
                btn.textContent = 'Riprova invio';
                try { document.querySelector('altcha-widget').reset(); } catch(ex) {}
            }
        })
        .catch(function(err) {
            fb.style.display = 'block';
            fb.style.color = '#dc3545';
            fb.textContent = 'Errore di rete. Riprova.';
            btn.disabled = false;
            btn.textContent = 'Riprova invio';
            try { document.querySelector('altcha-widget').reset(); } catch(ex) {}
        });

        return false;
    }
    </script>
<?php endif; ?>
</body>
</html>
