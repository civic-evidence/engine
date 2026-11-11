<?php
require_once __DIR__ . '/config.php';

try {
    $stmtStats = $pdo->query("SELECT COUNT(*) as totale FROM reports WHERE status = 'approved'");
    $stats = $stmtStats->fetch();

    $stmtAll = $pdo->query("
        SELECT token, indirizzo, tipo_rifiuto, lat, lng, created_at
        FROM reports WHERE status = 'approved'
        ORDER BY created_at DESC
    ");
    $segnalazioni = $stmtAll->fetchAll();
} catch (PDOException $e) {
    $stats = ['totale' => 0];
    $segnalazioni = [];
}
$tipi = [
    'plastica'    => 'Plastica',
    'ingombranti' => 'Ingombranti',
    'edili'       => 'Edili/Inerti',
    'organici'    => 'Organici',
    'pericolosi'  => 'Pericolosi',
    'misti'       => 'Misti',
    'altro'       => 'Altro'
];
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PlasticPull</title>
    <meta name="description" content="Mappa interattiva delle segnalazioni di rifiuti abbandonati in tutta Italia. Consulta le segnalazioni nella tua zona.">
    <link rel="shortcut icon" href="https://plasticpull.it/assets/img/favicon.png" type="image/png">
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/theme.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
</head>
<body>

    <?php $currentPage = 'mappa'; include __DIR__ . '/includes/navbar.php'; ?>

    <!-- Counter + titolo -->
    <section class="map-hero">
        <div class="container text-center">
            <h1 class="map-hero__title">Mappa delle segnalazioni</h1>
            <p class="map-hero__sub">
                <?php if ((int)$stats['totale'] > 0): ?>
                <span class="map-hero__count"><?= (int) $stats['totale'] ?></span> segnalazion<?= ((int)$stats['totale'] === 1) ? 'e' : 'i' ?> registrat<?= ((int)$stats['totale'] === 1) ? 'a' : 'e' ?>.
                <?php endif; ?>
                Tocca un marker per i dettagli.
            </p>
        </div>
    </section>

    <!-- Layout mappa + sidebar -->
    <section class="map-layout-section">
        <div class="container container-xl">
            <div class="map-layout">
                <!-- Mappa -->
                <div class="map-layout__map">
                    <div id="map"></div>
                </div>

                <!-- Sidebar lista segnalazioni -->
                <div class="map-layout__sidebar">
                    <h2 class="map-sidebar__title">Segnalazioni <span class="map-sidebar__count"><?= (int)$stats['totale'] ?></span></h2>

                    <?php if (!empty($segnalazioni)): ?>
                    <div class="map-sidebar__search">
                        <input type="text" id="mapSearch" class="form-control form-control-sm"
                               placeholder="Cerca per citt&agrave;, via, tipo..." autocomplete="off">
                    </div>
                    <?php endif; ?>

                    <?php if (empty($segnalazioni)): ?>
                    <p class="map-sidebar__empty">Nessuna segnalazione ancora. <a href="segnala">Sii il primo!</a></p>
                    <?php else: ?>
                    <div class="map-sidebar__list" id="sidebarList">
                        <?php foreach ($segnalazioni as $i => $s): ?>
                        <div class="map-sidebar__item"
                             data-lat="<?= htmlspecialchars($s['lat']) ?>"
                             data-lng="<?= htmlspecialchars($s['lng']) ?>"
                             data-token="<?= htmlspecialchars($s['token']) ?>"
                             data-index="<?= $i ?>">
                            <div class="map-sidebar__item-top">
                                <span class="map-sidebar__tipo map-sidebar__tipo--<?= htmlspecialchars($s['tipo_rifiuto']) ?>">
                                    <?= htmlspecialchars($tipi[$s['tipo_rifiuto']] ?? $s['tipo_rifiuto']) ?>
                                </span>
                                <span class="map-sidebar__date">
                                    <?= date('d/m/Y', strtotime($s['created_at'])) ?>
                                </span>
                            </div>
                            <div class="map-sidebar__address"><?= htmlspecialchars($s['indirizzo']) ?></div>
                            <div class="map-sidebar__token"><code><?= htmlspecialchars($s['token']) ?></code></div>
                            <a href="<?= htmlspecialchars($s['token']) ?>" class="map-sidebar__open-btn">Apri segnalazione &rarr;</a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <div class="map-sidebar__cta">
                        <a href="segnala" class="btn btn-primary btn-sm w-100">Invia una segnalazione</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include __DIR__ . '/includes/cookie-banner.php'; ?>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="map.js"></script>
</body>
</html>
