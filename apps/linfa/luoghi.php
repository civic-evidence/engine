<?php
/**
 * ============================================================
 * LINFA — Indice dei comuni con segnalazioni
 * URL: /taglio-alberi  (rewrite in .htaccess)
 * ============================================================
 * 29/09/2026. Pagina di raccolta: da qui si raggiungono le pagine dei singoli
 * comuni, che altrimenti non avrebbero collegamenti in entrata dal sito.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/seo.php';

$perRegione = [];
$totale = 0;
$nComuni = 0;
try {
    $st = $pdo->query("
        SELECT regione, comune, comune_slug, COUNT(*) AS n,
               SUM(tipo_danno = 'taglio') AS tagli,
               SUM(tipo_danno = 'capitozzatura') AS capitozzature
        FROM reports
        WHERE status = 'approved' AND comune_slug IS NOT NULL AND comune_slug <> ''
        GROUP BY regione, comune, comune_slug
        ORDER BY regione ASC, n DESC, comune ASC
    ");
    foreach ($st->fetchAll() as $r) {
        $perRegione[$r['regione'] ?: 'Altro'][] = $r;
        $totale += (int) $r['n'];
        $nComuni++;
    }
} catch (Exception $e) {
    $perRegione = [];
}

$titolo = 'Taglio di alberi in Italia: le segnalazioni comune per comune';
$descr  = 'Le segnalazioni di tagli abusivi, capitozzature e danni al verde urbano in Italia, '
        . 'raccolte per comune. ' . $totale . ' segnalazioni documentate in ' . $nComuni
        . ' comuni. Come segnalare e a chi inviare la segnalazione.';
$urlPagina = BASE_URL . 'taglio-alberi';

$elenco = [];
$pos = 0;
foreach ($perRegione as $reg => $righe) {
    foreach ($righe as $r) {
        $pos++;
        $elenco[] = [
            '@type' => 'ListItem',
            'position' => $pos,
            'url' => BASE_URL . 'taglio-alberi-' . $r['comune_slug'],
            'name' => 'Taglio di alberi a ' . $r['comune'],
        ];
    }
}
$schema = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'CollectionPage',
            '@id' => $urlPagina,
            'url' => $urlPagina,
            'name' => $titolo,
            'description' => $descr,
            'inLanguage' => 'it',
            'about' => ['@type' => 'Thing', 'name' => 'Taglio abusivo di alberi in Italia'],
            'spatialCoverage' => ['@type' => 'Country', 'name' => 'Italia'],
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => count($elenco),
                'itemListElement' => $elenco,
            ],
        ],
        linfa_schema_breadcrumb([
            ['name' => 'LINFA', 'url' => BASE_URL],
            ['name' => 'Segnalazioni per comune', 'url' => $urlPagina],
        ]),
        linfa_schema_faq([
            [
                'q' => 'Come si segnala il taglio abusivo di un albero?',
                'a' => 'Si fotografa l\'albero prima e dopo l\'intervento quando possibile, si registra la '
                     . 'posizione esatta, si indica il tipo di danno e si invia la segnalazione al Comune, '
                     . 'preferibilmente via PEC. La segnalazione ha piu peso se contiene data certa, '
                     . 'coordinate e riferimenti normativi.',
            ],
            [
                'q' => 'Chi puo segnalare il taglio di un albero?',
                'a' => 'Qualsiasi cittadino. Non serve essere proprietario dell\'area ne avere un interesse '
                     . 'diretto: la tutela del paesaggio e dell\'ambiente e un interesse pubblico riconosciuto '
                     . 'dall\'art. 9 della Costituzione.',
            ],
            [
                'q' => 'Qual e la differenza tra potatura e capitozzatura?',
                'a' => 'La potatura rimuove rami secchi o pericolosi rispettando la struttura dell\'albero. '
                     . 'La capitozzatura taglia la cima e le branche principali: l\'albero perde la chioma, '
                     . 'reagisce con germogli deboli e va incontro a marciumi. Non e una tecnica '
                     . 'di manutenzione ed e vietata da molti regolamenti comunali del verde.',
            ],
            [
                'q' => 'Cosa si rischia per il taglio non autorizzato di un albero?',
                'a' => 'Le conseguenze dipendono dal regime dell\'albero. Si va dalla sanzione amministrativa '
                     . 'prevista dal regolamento comunale del verde, alle sanzioni del D.Lgs. 42/2004 per gli '
                     . 'alberi vincolati, fino al reato di danneggiamento previsto dall\'art. 635 del Codice Penale.',
            ],
        ]),
    ],
];
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titolo) ?> &mdash; LINFA</title>
    <meta name="description" content="<?= htmlspecialchars($descr) ?>">
    <meta name="keywords" content="taglio alberi, segnalazione taglio alberi, taglio abusivo alberi, capitozzatura, alberi tagliati Italia, come segnalare taglio alberi, danni verde urbano">
    <?php linfa_seo_head([
        'title'       => $titolo . ' — LINFA',
        'description' => $descr,
        'url'         => $urlPagina,
        'type'        => 'article',
        'schema'      => $schema,
    ]); ?>
    
    <link rel="icon" href="https://piantando.it/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/theme.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <?php $currentPage = 'luoghi'; include __DIR__ . '/includes/navbar.php'; ?>

    <section class="hero-compact">
        <div class="container text-center">
            <h1 class="display-5 mb-2">Taglio di alberi in Italia, comune per comune</h1>
            <p class="lead mb-0" style="max-width: 700px; margin: 0 auto; opacity: 0.92;">
                <?= $totale ?> segnalazioni documentate dai cittadini in <?= $nComuni ?> comuni.
                Ogni segnalazione contiene fotografie, coordinate e data certa.
            </p>
        </div>
    </section>

    <section class="py-8">
        <div class="container" style="max-width: 900px;">

            <h2 class="h4 mb-3">Cosa trovi in queste pagine</h2>
            <p class="mb-5">
                Per ogni comune sono raccolte le segnalazioni ricevute, l'indirizzo PEC a cui inviare la
                propria segnalazione e le norme che si applicano al taglio non autorizzato di alberi.
                Se il tuo comune non &egrave; in elenco significa che nessuno ha ancora segnalato un danno:
                <a href="segnala">puoi essere il primo</a>.
            </p>

            <?php foreach ($perRegione as $reg => $righe): ?>
            <h2 class="h5 mb-3"><?= htmlspecialchars($reg) ?> <span class="text-muted">(<?= count($righe) ?> comuni)</span></h2>
            <div class="mb-4">
                <?php foreach ($righe as $r): ?>
                <a href="taglio-alberi-<?= htmlspecialchars($r['comune_slug']) ?>" class="btn btn-sm btn-outline-secondary mb-2 me-2"><?= htmlspecialchars($r['comune']) ?> <span class="text-muted">(<?= $r['n'] ?>)</span></a>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>

            <div class="text-center py-5">
                <h2 class="h4 mb-3">Hai visto tagliare o capitozzare un albero?</h2>
                <p class="text-muted mb-4">
                    In pochi minuti puoi produrre un dossier con foto, coordinate, data certa e
                    riferimenti normativi, pronto da inviare al tuo Comune.
                </p>
                <a href="segnala" class="btn btn-primary btn-lg">Segnala un danno al verde urbano</a>
                <div class="mt-3"><a href="mappa">Oppure guarda la mappa delle segnalazioni</a></div>
            </div>

        </div>
    </section>

    <?php include __DIR__ . '/includes/cookie-banner.php'; ?>

    <?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
