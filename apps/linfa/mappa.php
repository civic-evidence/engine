<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/seo.php';

try {
    $stmtStats = $pdo->query("SELECT COUNT(*) as totale FROM reports WHERE status = 'approved' AND (expires_at IS NULL OR expires_at > NOW())");
    $stats = $stmtStats->fetch();

    $stmtAll = $pdo->query("
        SELECT token, indirizzo, tipo_danno, lat, lng, created_at, expires_at
        FROM reports WHERE status = 'approved' AND (expires_at IS NULL OR expires_at > NOW())
        ORDER BY created_at DESC
    ");
    $segnalazioni = $stmtAll->fetchAll();
} catch (PDOException $e) {
    $stats = ['totale' => 0];
    $segnalazioni = [];
}
$tipi = ['taglio' => 'Taglio', 'capitozzatura' => 'Capitozzatura', 'altro' => 'Altro'];
$totale = (int) $stats['totale'];
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mappa segnalazioni danni alberi in Italia &mdash; LINFA</title>
    <meta name="description" content="Mappa interattiva delle segnalazioni di tagli abusivi, capitozzature e danni al verde urbano in tutta Italia. Consulta le segnalazioni nella tua città.">
    <meta name="keywords" content="mappa taglio alberi Italia, segnalazioni capitozzatura, mappa danni verde urbano, alberi tagliati mappa">
    <?php linfa_seo_head([
        'title'       => 'Mappa segnalazioni danni alberi in Italia — LINFA',
        'description' => 'Mappa interattiva delle segnalazioni di tagli abusivi, capitozzature e danni al verde urbano in tutta Italia.',
        'url'         => BASE_URL . 'mappa',
        'schema'      => [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CollectionPage',
                    '@id' => BASE_URL . 'mappa',
                    'name' => 'Mappa delle segnalazioni di danni agli alberi in Italia',
                    'description' => 'Mappa interattiva delle segnalazioni di tagli abusivi, capitozzature e danni al verde urbano in Italia.',
                    'url' => BASE_URL . 'mappa',
                    'inLanguage' => 'it',
                    'about' => ['@type' => 'Thing', 'name' => 'Danni al patrimonio arboreo urbano'],
                    'spatialCoverage' => ['@type' => 'Country', 'name' => 'Italia'],
                ],
                linfa_schema_breadcrumb([
                    ['name' => 'LINFA', 'url' => BASE_URL],
                    ['name' => 'Mappa delle segnalazioni', 'url' => BASE_URL . 'mappa'],
                ]),
            ],
        ],
    ]); ?>
    
    <link rel="icon" href="https://piantando.it/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/theme.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
</head>
<body>

    <?php $currentPage = 'mappa'; include __DIR__ . '/includes/navbar.php'; ?>
    
    <div class="map-mobile-toggle" id="mapMobileToggle">
        <button class="map-mobile-toggle__btn map-mobile-toggle__btn--active" data-view="map">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 6v16l7-4 8 4 7-4V2l-7 4-8-4-7 4z"/><line x1="8" y1="2" x2="8" y2="18"/><line x1="16" y1="6" x2="16" y2="22"/></svg>
            Mappa
        </button>
        <button class="map-mobile-toggle__btn" data-view="list">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
            Lista <span class="map-mobile-toggle__count"><?= $totale ?></span>
        </button>
    </div>
    
    <div class="map-page" id="mapPage">

        <?php // 29/09/2026: la pagina era senza H1. La mappa occupa tutto lo
              // schermo, quindi l'H1 e' riservato a lettori di schermo e motori. ?>
        <h1 style="position:absolute;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;">Mappa delle segnalazioni di tagli abusivi, capitozzature e danni agli alberi in Italia</h1>
        
        <div class="map-page__map-panel map-page__panel--active" id="mapPanel">
            <div id="map"></div>
            
            <div class="map-overlay-info" id="mapOverlayInfo">
                <span class="map-overlay-info__count"><?= $totale ?></span>
                segnalazion<?= ($totale === 1) ? 'e' : 'i' ?>
            </div>
        </div>
        
        <div class="map-page__list-panel" id="listPanel">
            
            <div class="map-list__header">
                <h2 class="map-list__title">
                    Segnalazioni
                    <span class="map-list__badge"><?= $totale ?></span>
                </h2>
                <?php if (!empty($segnalazioni)): ?>
                <div class="map-list__search">
                    <svg class="map-list__search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="mapSearch" placeholder="Cerca citt&agrave;, via, tipo..."
                           autocomplete="off">
                </div>
                <?php endif; ?>
            </div>
            
            <?php if (empty($segnalazioni)): ?>
            <div class="map-list__empty">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#057777" stroke-width="1.5"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                <p>Nessuna segnalazione ancora.</p>
                <a href="segnala" class="map-list__empty-btn">Sii il primo a segnalare &rarr;</a>
            </div>
            <?php else: ?>
            <div class="map-list__items" id="sidebarList">
                <?php foreach ($segnalazioni as $i => $s): ?>
                <article class="map-card"
                         data-lat="<?= htmlspecialchars($s['lat']) ?>"
                         data-lng="<?= htmlspecialchars($s['lng']) ?>"
                         data-token="<?= htmlspecialchars($s['token']) ?>"
                         data-index="<?= $i ?>">
                    <div class="map-card__top">
                        <span class="map-card__tipo map-card__tipo--<?= htmlspecialchars($s['tipo_danno']) ?>">
                            <?= htmlspecialchars($tipi[$s['tipo_danno']] ?? $s['tipo_danno']) ?>
                        </span>
                        <time class="map-card__date"><?= date('d/m/Y', strtotime($s['created_at'])) ?></time>
                        <?php
                        if ($s['expires_at']) {
                            $expiresTime = strtotime($s['expires_at']);
                            $daysLeft = ceil(($expiresTime - time()) / 86400);
                            if ($daysLeft > 0 && $daysLeft <= 7) {
                                echo '<span class="map-card__expiry">Scade tra ' . $daysLeft . 'g</span>';
                            }
                        }
                        ?>
                    </div>
                    <div class="map-card__address">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;opacity:.5"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span><?= htmlspecialchars($s['indirizzo']) ?></span>
                    </div>
                    <div class="map-card__bottom">
                        <code class="map-card__token"><?= htmlspecialchars($s['token']) ?></code>
                        <a href="<?= htmlspecialchars($s['token']) ?>" class="map-card__link">
                            Apri &rarr;
                        </a>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <div class="map-list__cta">
                <a href="segnala" class="map-list__cta-btn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Nuova segnalazione
                </a>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/includes/cookie-banner.php'; ?>
    
    <div id="mapFooterWrap">
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="map.js"></script>
    
    <script>
    (function(){
        var btns = document.querySelectorAll('.map-mobile-toggle__btn');
        var mapPanel  = document.getElementById('mapPanel');
        var listPanel = document.getElementById('listPanel');
        var footerWrap = document.getElementById('mapFooterWrap');

        btns.forEach(function(btn){
            btn.addEventListener('click', function(){
                var view = this.getAttribute('data-view');
                btns.forEach(function(b){ b.classList.remove('map-mobile-toggle__btn--active'); });
                this.classList.add('map-mobile-toggle__btn--active');

                if (view === 'map') {
                    mapPanel.classList.add('map-page__panel--active');
                    listPanel.classList.remove('map-page__panel--active');
                    if (footerWrap) footerWrap.style.display = 'none';
                    // Forza refresh mappa Leaflet
                    setTimeout(function(){
                        if (window.__linfaMap) window.__linfaMap.invalidateSize();
                    }, 100);
                } else {
                    listPanel.classList.add('map-page__panel--active');
                    mapPanel.classList.remove('map-page__panel--active');
                    if (footerWrap) footerWrap.style.display = '';
                }
            });
        });

        // Iniziale: su mobile nascondi footer quando mappa attiva
        function checkMobile() {
            if (window.innerWidth < 768) {
                if (mapPanel.classList.contains('map-page__panel--active')) {
                    if (footerWrap) footerWrap.style.display = 'none';
                }
            } else {
                if (footerWrap) footerWrap.style.display = '';
                mapPanel.classList.add('map-page__panel--active');
                listPanel.classList.add('map-page__panel--active');
            }
        }
        checkMobile();
        window.addEventListener('resize', checkMobile);
    })();
    </script>
</body>
</html>
