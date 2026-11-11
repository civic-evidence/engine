<?php
/**
 * ============================================================
 * LINFA — Sitemap XML dinamica
 * URL: /linfa/sitemap.xml (richiede rewrite in .htaccess)
 * ============================================================
 */
header('Content-Type: application/xml; charset=utf-8');

require_once __DIR__ . '/config.php';

$baseUrl = rtrim(BASE_URL, '/');

// Pagine statiche con priorità e frequenza
$staticPages = [
    ['loc' => '',                'priority' => '1.0', 'changefreq' => 'daily'],
    ['loc' => '/segnala',        'priority' => '0.9', 'changefreq' => 'monthly'],
    ['loc' => '/mappa',          'priority' => '0.9', 'changefreq' => 'daily'],
    ['loc' => '/taglio-alberi',  'priority' => '0.9', 'changefreq' => 'weekly'],
    ['loc' => '/guida',          'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => '/cosa-scrivere',  'priority' => '0.7', 'changefreq' => 'monthly'],
    ['loc' => '/riferimenti',    'priority' => '0.7', 'changefreq' => 'monthly'],
    ['loc' => '/comune',         'priority' => '0.6', 'changefreq' => 'monthly'],
    ['loc' => '/termini',        'priority' => '0.3', 'changefreq' => 'yearly'],
];

// 23/10/2026: le schede singole (/LINFA-AAAA-NNNNN) non entrano piu' nella
// sitemap e sono in noindex (segnalazione.php). Restano consultabili dalla mappa
// e dalle pagine comune.

// 29/09/2026: pagine per comune, una per ogni comune con almeno una
// segnalazione. Sono le pagine che rispondono alle ricerche per citta'.
// 23/10/2026: solo i comuni con almeno 3 segnalazioni, la stessa soglia del
// noindex in luogo.php. Sotto soglia la pagina esiste ma resta fuori dall'indice.
$comuni = [];
try {
    $stc = $pdo->query("
        SELECT comune_slug, COUNT(*) AS n, MAX(created_at) AS ultima
        FROM reports
        WHERE status = 'approved' AND comune_slug IS NOT NULL AND comune_slug <> ''
        GROUP BY comune_slug
        HAVING COUNT(*) >= 3
        ORDER BY n DESC
    ");
    $comuni = $stc->fetchAll();
} catch (Exception $e) {
    // si prosegue senza le pagine per comune
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($staticPages as $page): ?>
    <url>
        <loc><?= htmlspecialchars($baseUrl . $page['loc']) ?></loc>
        <changefreq><?= $page['changefreq'] ?></changefreq>
        <priority><?= $page['priority'] ?></priority>
    </url>
<?php endforeach; ?>
<?php foreach ($comuni as $c): ?>
    <url>
        <loc><?= htmlspecialchars($baseUrl . '/taglio-alberi-' . $c['comune_slug']) ?></loc>
        <lastmod><?= date('Y-m-d', strtotime($c['ultima'])) ?></lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.8</priority>
    </url>
<?php endforeach; ?>
</urlset>
