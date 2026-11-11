<?php
/**
 * ============================================================
 * LINFA — SEO Helper (meta tags, Open Graph, Schema.org)
 * ============================================================
 * Uso: includi nel <head> di ogni pagina:
 *   <?php linfa_seo_head($seo); ?>
 *
 * $seo = [
 *   'title'       => 'Titolo pagina',
 *   'description'  => 'Descrizione 150-160 char',
 *   'url'          => 'URL canonico completo',
 *   'type'         => 'website' | 'article',
 *   'image'        => 'URL immagine OG (opzionale)',
 *   'schema'       => [] // Schema.org JSON-LD (opzionale)
 * ];
 */

function linfa_seo_head($seo = [])
{
    $title       = $seo['title']       ?? 'LINFA — Piattaforma civica per la tutela del verde urbano';
    $description = $seo['description'] ?? 'LINFA: piattaforma civica per segnalare danni al verde urbano con valore legale. Capitozzature, tagli abusivi, abbattimenti illegali.';
    $url         = $seo['url']         ?? BASE_URL;
    $type        = $seo['type']        ?? 'website';
    $image       = $seo['image']       ?? (BASE_URL . 'img/linfa-og.jpg');
    $schema      = $seo['schema']      ?? null;

    // Canonical
    echo '<link rel="canonical" href="' . htmlspecialchars($url) . '">' . "\n";

    // Open Graph
    echo '    <meta property="og:type" content="' . htmlspecialchars($type) . '">' . "\n";
    echo '    <meta property="og:title" content="' . htmlspecialchars($title) . '">' . "\n";
    echo '    <meta property="og:description" content="' . htmlspecialchars($description) . '">' . "\n";
    echo '    <meta property="og:url" content="' . htmlspecialchars($url) . '">' . "\n";
    echo '    <meta property="og:image" content="' . htmlspecialchars($image) . '">' . "\n";
    echo '    <meta property="og:site_name" content="LINFA">' . "\n";
    echo '    <meta property="og:locale" content="it_IT">' . "\n";

    // Twitter Card
    echo '    <meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '    <meta name="twitter:title" content="' . htmlspecialchars($title) . '">' . "\n";
    echo '    <meta name="twitter:description" content="' . htmlspecialchars($description) . '">' . "\n";
    echo '    <meta name="twitter:image" content="' . htmlspecialchars($image) . '">' . "\n";

    // Schema.org JSON-LD
    if ($schema) {
        echo '    <script type="application/ld+json">' . "\n";
        echo json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        echo "\n    </script>\n";
    }
}

/**
 * Schema.org predefinito per la homepage
 */
function linfa_schema_homepage()
{
    return [
        '@context' => 'https://schema.org',
        '@type' => 'WebApplication',
        'name' => 'LINFA',
        'url' => BASE_URL,
        'description' => 'Piattaforma civica per segnalare danni al verde urbano in Italia. Genera dossier con valore legale per capitozzature, tagli abusivi e abbattimenti illegali di alberi.',
        'applicationCategory' => 'EnvironmentApplication',
        'operatingSystem' => 'Web',
        'offers' => [
            '@type' => 'Offer',
            'price' => '0',
            'priceCurrency' => 'EUR',
        ],
        'creator' => [
            '@type' => 'Organization',
            'name' => 'Piantando Società Benefit',
            'url' => 'https://piantando.it',
        ],
        'inLanguage' => 'it',
        'keywords' => 'segnalazione taglio alberi, capitozzatura, danni verde urbano, tutela alberi, patrimonio arboreo, segnalazione ambientale',
    ];
}

/**
 * Schema.org BreadcrumbList
 */
function linfa_schema_breadcrumb($items)
{
    $list = [];
    foreach ($items as $i => $item) {
        $list[] = [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'name' => $item['name'],
            'item' => $item['url'],
        ];
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $list,
    ];
}

/**
 * Schema.org FAQPage
 */
function linfa_schema_faq($questions)
{
    $entities = [];
    foreach ($questions as $q) {
        $entities[] = [
            '@type' => 'Question',
            'name' => $q['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $q['a'],
            ],
        ];
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $entities,
    ];
}

/**
 * Schema.org per la pagina pubblica di una segnalazione.
 * 29/09/2026: aggiunto per rendere leggibili a Google e ai motori
 * generativi il tipo di danno, il luogo e la data di ogni segnalazione.
 */
function linfa_schema_segnalazione($report, $tipoLabel)
{
    $url = BASE_URL . $report['token'];
    $titolo = $tipoLabel . ' a ' . $report['indirizzo'];

    $immagini = [];
    if (!empty($report['photo_paths'])) {
        $decoded = json_decode($report['photo_paths'], true);
        if (is_array($decoded)) {
            foreach ($decoded as $p) {
                $immagini[] = BASE_URL . ltrim($p, '/');
            }
        }
    }

    $segnalazione = [
        '@type'        => 'Report',
        '@id'          => $url . '#segnalazione',
        'name'         => $titolo,
        'headline'     => $titolo,
        'url'          => $url,
        'identifier'   => $report['token'],
        'reportNumber' => $report['token'],
        'datePublished' => date('c', strtotime($report['created_at'])),
        'inLanguage'   => 'it',
        'isAccessibleForFree' => true,
        'description'  => 'Segnalazione documentata di ' . mb_strtolower($tipoLabel)
                          . ' su alberi in ' . $report['indirizzo']
                          . ', registrata il ' . date('d/m/Y', strtotime($report['created_at']))
                          . ' sulla piattaforma civica LINFA.',
        'about' => [
            '@type' => 'Thing',
            'name'  => $tipoLabel . ' di alberi',
        ],
        'contentLocation' => [
            '@type'   => 'Place',
            'name'    => $report['indirizzo'],
            'address' => [
                '@type'          => 'PostalAddress',
                'streetAddress'  => $report['indirizzo'],
                'addressCountry' => 'IT',
            ],
            'geo' => [
                '@type'     => 'GeoCoordinates',
                'latitude'  => (float) $report['lat'],
                'longitude' => (float) $report['lng'],
            ],
        ],
        'publisher' => [
            '@type' => 'Organization',
            'name'  => 'Piantando Societa Benefit',
            'url'   => 'https://piantando.it',
        ],
        'isPartOf' => [
            '@type' => 'WebSite',
            'name'  => 'LINFA',
            'url'   => BASE_URL,
        ],
    ];

    if ($immagini) {
        $segnalazione['image'] = $immagini;
    }

    $briciole = [
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'LINFA', 'item' => BASE_URL],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Mappa delle segnalazioni', 'item' => BASE_URL . 'mappa'],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $titolo, 'item' => $url],
        ],
    ];

    return [
        '@context' => 'https://schema.org',
        '@graph'   => [$segnalazione, $briciole],
    ];
}
