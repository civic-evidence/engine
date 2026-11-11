<?php
/**
 * ============================================================
 * LINFA — Pagina di un comune
 * URL: /taglio-alberi-<comune-slug>  (rewrite in .htaccess)
 * ============================================================
 * 29/09/2026. Creata per dare un indirizzo web alle ricerche per citta',
 * del tipo "taglio alberi Milano". Le singole segnalazioni non rispondono a
 * queste ricerche perche' parlano di un solo albero: serve una pagina che
 * raccolga tutte le segnalazioni di un comune, dica a chi va inviata la
 * segnalazione in quel comune e quale norma si applica.
 *
 * L'URL e' a un solo segmento e non una sottocartella: navbar, footer e fogli
 * di stile sono richiamati con percorsi relativi e una sottocartella li
 * romperebbe.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/seo.php';

$slug = isset($_GET['slug']) ? preg_replace('/[^a-z0-9\-]/', '', strtolower($_GET['slug'])) : '';

$tipi = ['taglio' => 'Taglio abusivo', 'capitozzatura' => 'Capitozzatura', 'altro' => 'Altro danno'];

$comune = null;
$segnalazioni = [];
$conteggi = ['taglio' => 0, 'capitozzatura' => 0, 'altro' => 0];
$vicini = [];
$enti = [];
$entiComune = null;

if ($slug !== '') {
    try {
        $st = $pdo->prepare("
            SELECT token, tipo_danno, indirizzo, lat, lng, created_at, expires_at,
                   photo_paths, comune, provincia, provincia_sigla, regione
            FROM reports
            WHERE comune_slug = :s AND status = 'approved'
            ORDER BY created_at DESC
        ");
        $st->execute([':s' => $slug]);
        $segnalazioni = $st->fetchAll();
    } catch (Exception $e) {
        $segnalazioni = [];
    }
}

if (!$segnalazioni) {
    http_response_code(404);
} else {
    $primo = $segnalazioni[0];
    $comune = [
        'nome'      => $primo['comune'],
        'provincia' => $primo['provincia'],
        'sigla'     => $primo['provincia_sigla'],
        'regione'   => $primo['regione'],
    ];
    foreach ($segnalazioni as $s) {
        if (isset($conteggi[$s['tipo_danno']])) { $conteggi[$s['tipo_danno']]++; }
    }
    $dataPrima  = end($segnalazioni)['created_at'];
    $dataUltima = $segnalazioni[0]['created_at'];
    reset($segnalazioni);

    // Comuni vicini: stessa regione, per i collegamenti interni
    try {
        $sv = $pdo->prepare("
            SELECT comune, comune_slug, COUNT(*) AS n
            FROM reports
            WHERE regione = :r AND comune_slug <> :s AND status = 'approved'
                  AND comune_slug IS NOT NULL AND comune_slug <> ''
            GROUP BY comune, comune_slug
            ORDER BY n DESC, comune ASC
            LIMIT 12
        ");
        $sv->execute([':r' => $comune['regione'], ':s' => $slug]);
        $vicini = $sv->fetchAll();
    } catch (Exception $e) { $vicini = []; }

    // Contatti dell'ente. La corrispondenza e' sul nome esatto "Comune di X"
    // ristretta alla provincia: con un LIKE aperto, per Bari usciva anche
    // "Comune di Barile" e per Roma "Comune di Romana". Si aggiunge la
    // soprintendenza della provincia, competente sugli alberi vincolati.
    try {
        $se = $pdo->prepare("
            SELECT nome_ente, tipo_ente, pec, email_ordinaria
            FROM enti_pec
            WHERE (tipo_ente = 'comune' AND provincia = :sg
                   AND (nome_ente = :ex OR nome_ente LIKE :li))
               OR (tipo_ente = 'sovrintendenza' AND provincia = :sg2)
            ORDER BY FIELD(tipo_ente, 'comune', 'sovrintendenza'),
                     (nome_ente = :ex2) DESC, CHAR_LENGTH(nome_ente) ASC
            LIMIT 3
        ");
        $se->execute([
            ':sg'  => $comune['sigla'],
            ':sg2' => $comune['sigla'],
            ':ex'  => 'Comune di ' . $comune['nome'],
            ':ex2' => 'Comune di ' . $comune['nome'],
            ':li'  => 'Comune di ' . $comune['nome'] . '%',
        ]);
        $enti = $se->fetchAll();
    } catch (Exception $e) { $enti = []; }

    foreach ($enti as $e) {
        if ($e['tipo_ente'] === 'comune') { $entiComune = $e; break; }
    }
}

$nomeC = $comune ? $comune['nome'] : '';
$nSegn = count($segnalazioni);
// plurale: "1 segnalazioni" nel titolo si vede in SERP
$segnLabel = $nSegn . ' segnalazion' . ($nSegn === 1 ? 'e' : 'i');
$documLabel = 'documentat' . ($nSegn === 1 ? 'a' : 'e');
$titolo = $comune
    ? 'Taglio di alberi a ' . $nomeC . ': ' . $segnLabel . ' dei cittadini'
    : 'Comune non trovato';
$descr = $comune
    ? 'Le segnalazioni di tagli abusivi, capitozzature e danni al verde urbano a '
      . $nomeC . ' (' . $comune['sigla'] . '). ' . $segnLabel . ' ' . $documLabel
      . ' con foto e coordinate. A chi inviare la segnalazione e quali norme si applicano.'
    : 'Nessuna segnalazione registrata per questo comune.';
$urlPagina = BASE_URL . 'taglio-alberi-' . $slug;

// Dati strutturati: elenco delle segnalazioni, briciole e domande frequenti
// con risposte riferite a questo comune, che sono la parte che i motori
// generativi possono citare.
$schema = null;
if ($comune) {
    $elenco = [];
    foreach ($segnalazioni as $i => $s) {
        $elenco[] = [
            '@type'    => 'ListItem',
            'position' => $i + 1,
            'url'      => BASE_URL . $s['token'],
            'name'     => ($tipi[$s['tipo_danno']] ?? $s['tipo_danno']) . ' in ' . $s['indirizzo'],
        ];
    }
    $pec = $entiComune && $entiComune['pec'] ? $entiComune['pec'] : null;
    $faq = [
        [
            'q' => 'Come si segnala il taglio abusivo di un albero a ' . $nomeC . '?',
            'a' => 'Si documenta il danno con fotografie e posizione esatta, si indica il tipo di intervento '
                 . 'subito dall\'albero e si invia la segnalazione al Comune di ' . $nomeC
                 . '. Con LINFA la segnalazione produce un dossier in PDF con foto, coordinate, data certa '
                 . 'e riferimenti normativi, pronto da inviare via PEC.',
        ],
        [
            'q' => 'A chi va inviata la segnalazione di un taglio di alberi a ' . $nomeC . '?',
            'a' => $pec
                 ? 'Al Comune di ' . $nomeC . ', all\'indirizzo PEC ' . $pec
                   . '. In presenza di alberi vincolati la segnalazione va inviata anche alla Soprintendenza competente.'
                 : 'Al protocollo del Comune di ' . $nomeC . ', preferibilmente via PEC. In presenza di alberi '
                   . 'vincolati la segnalazione va inviata anche alla Soprintendenza competente.',
        ],
        [
            'q' => 'Quante segnalazioni di danni agli alberi ci sono a ' . $nomeC . '?',
            'a' => 'Su LINFA ' . ($nSegn === 1 ? 'risulta ' : 'risultano ') . $segnLabel . ' per ' . $nomeC . ': '
                 . $conteggi['taglio'] . ' tagli abusivi, ' . $conteggi['capitozzatura'] . ' capitozzature e '
                 . $conteggi['altro'] . ' altri danni. La prima risale al ' . date('d/m/Y', strtotime($dataPrima))
                 . ', la piu recente al ' . date('d/m/Y', strtotime($dataUltima)) . '.',
        ],
        [
            'q' => 'La capitozzatura di un albero e legale?',
            'a' => 'La capitozzatura, cioe il taglio della cima e delle branche principali, non e una potatura: '
                 . 'compromette la struttura dell\'albero e ne accorcia la vita. Viene considerata un danneggiamento '
                 . 'e molti regolamenti comunali del verde la vietano espressamente. Puo rilevare ai sensi '
                 . 'dell\'art. 635 del Codice Penale e, per gli alberi vincolati, del D.Lgs. 42/2004.',
        ],
    ];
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
                'about' => ['@type' => 'Thing', 'name' => 'Danni al patrimonio arboreo a ' . $nomeC],
                'spatialCoverage' => [
                    '@type' => 'City',
                    'name' => $nomeC,
                    'containedInPlace' => ['@type' => 'AdministrativeArea', 'name' => $comune['regione']],
                ],
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'numberOfItems' => count($segnalazioni),
                    'itemListElement' => $elenco,
                ],
            ],
            linfa_schema_breadcrumb([
                ['name' => 'LINFA', 'url' => BASE_URL],
                ['name' => 'Segnalazioni per comune', 'url' => BASE_URL . 'taglio-alberi'],
                ['name' => $nomeC, 'url' => $urlPagina],
            ]),
            linfa_schema_faq($faq),
        ],
    ];
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
    // 23/10/2026: sotto le 3 segnalazioni la pagina resta consultabile ma fuori
    // dall'indice e dalla sitemap (stessa soglia in sitemap.xml.php).
    if (!$comune): ?><meta name="robots" content="noindex"><?php elseif ($nSegn < 3): ?><meta name="robots" content="noindex, follow"><?php endif; ?>
    <title><?= htmlspecialchars($titolo) ?> &mdash; LINFA</title>
    <meta name="description" content="<?= htmlspecialchars($descr) ?>">
    <?php if ($comune): ?>
    <meta name="keywords" content="taglio alberi <?= htmlspecialchars($nomeC) ?>, segnalazione taglio alberi <?= htmlspecialchars($nomeC) ?>, capitozzatura <?= htmlspecialchars($nomeC) ?>, alberi tagliati <?= htmlspecialchars($nomeC) ?>, danni verde urbano <?= htmlspecialchars($nomeC) ?>">
    <?php endif; ?>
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

<?php if (!$comune): ?>

    <section class="py-10">
        <div class="container" style="max-width: 620px; text-align: center;">
            <h1 class="display-5 mb-3">Comune non trovato</h1>
            <p class="text-muted mb-5">Non risultano segnalazioni registrate per questo comune.</p>
            <a href="taglio-alberi" class="btn btn-primary btn-lg">Vedi tutti i comuni</a>
        </div>
    </section>

<?php else: ?>

    <section class="hero-compact">
        <div class="container text-center">
            <h1 class="display-5 mb-2">Taglio di alberi a <?= htmlspecialchars($nomeC) ?></h1>
            <p class="lead mb-0" style="max-width: 680px; margin: 0 auto; opacity: 0.92;">
                <?= $segnLabel ?> <?= $documLabel ?> dai cittadini
                <?php if ($comune['provincia']): ?>
                in provincia di <?= htmlspecialchars($comune['provincia']) ?>,
                <?php endif; ?>
                <?= htmlspecialchars($comune['regione']) ?>.
            </p>
        </div>
    </section>

    <section class="py-8">
        <div class="container" style="max-width: 900px;">

            <div class="row g-3 mb-5">
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100 text-center"><div class="card-body">
                        <div class="h2 mb-0"><?= count($segnalazioni) ?></div>
                        <div class="small text-muted">segnalazioni</div>
                    </div></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100 text-center"><div class="card-body">
                        <div class="h2 mb-0"><?= $conteggi['taglio'] ?></div>
                        <div class="small text-muted">tagli abusivi</div>
                    </div></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100 text-center"><div class="card-body">
                        <div class="h2 mb-0"><?= $conteggi['capitozzatura'] ?></div>
                        <div class="small text-muted">capitozzature</div>
                    </div></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100 text-center"><div class="card-body">
                        <div class="h2 mb-0"><?= $conteggi['altro'] ?></div>
                        <div class="small text-muted">altri danni</div>
                    </div></div>
                </div>
            </div>

            <h2 class="h4 mb-3">Le segnalazioni a <?= htmlspecialchars($nomeC) ?></h2>
            <p class="text-muted mb-4" style="font-size:0.95rem;">
                Dal <?= date('d/m/Y', strtotime($dataPrima)) ?>
                al <?= date('d/m/Y', strtotime($dataUltima)) ?>.
                Ogni segnalazione contiene fotografie, coordinate e data certa.
            </p>

            <div class="list-group mb-5 shadow-sm">
                <?php foreach ($segnalazioni as $s):
                    $scaduta = $s['expires_at'] && strtotime($s['expires_at']) < time(); ?>
                <a href="<?= htmlspecialchars($s['token']) ?>" class="list-group-item list-group-item-action">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <div class="fw-bold"><?= htmlspecialchars($tipi[$s['tipo_danno']] ?? $s['tipo_danno']) ?></div>
                            <div class="text-muted" style="font-size:0.9rem;"><?= htmlspecialchars($s['indirizzo']) ?></div>
                        </div>
                        <div class="text-end" style="font-size:0.85rem;">
                            <div class="text-muted"><?= date('d/m/Y', strtotime($s['created_at'])) ?></div>
                            <?php if ($scaduta): ?>
                            <span class="badge bg-secondary">archiviata</span>
                            <?php else: ?>
                            <span class="badge bg-success">attiva</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>

            <h2 class="h4 mb-3">A chi inviare una segnalazione a <?= htmlspecialchars($nomeC) ?></h2>
            <?php if ($enti): ?>
            <div class="card border-0 shadow-sm mb-5"><div class="card-body">
                <table class="table table-sm mb-0" style="font-size:0.9rem;">
                    <?php foreach ($enti as $e): ?>
                    <tr>
                        <td class="fw-medium">
                            <?= htmlspecialchars($e['nome_ente']) ?>
                            <?php if ($e['tipo_ente'] === 'sovrintendenza'): ?>
                            <div class="text-muted fw-normal" style="font-size:0.78rem;">competente sugli alberi vincolati</div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($e['pec']): ?>PEC: <code><?= htmlspecialchars($e['pec']) ?></code><?php endif; ?>
                            <?php if ($e['email_ordinaria']): ?><br>Email: <code><?= htmlspecialchars($e['email_ordinaria']) ?></code><?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <?php if (!$entiComune): ?>
                <p class="text-muted mb-0 mt-3" style="font-size:0.85rem;">
                    L'indirizzo PEC del Comune di <?= htmlspecialchars($nomeC) ?> non risulta
                    nell'elenco: pu&ograve; trattarsi di una frazione o di un nome ufficiale diverso.
                    L'indirizzo &egrave; pubblicato sul sito istituzionale del Comune e sull'Indice
                    Nazionale dei Domicili Digitali.
                </p>
                <?php else: ?>
                <p class="text-muted mb-0 mt-3" style="font-size:0.85rem;">
                    La segnalazione va inviata dalla propria casella PEC. Se l'albero &egrave; vincolato,
                    va inviata anche alla Soprintendenza competente per territorio.
                </p>
                <?php endif; ?>
            </div></div>
            <?php else: ?>
            <p class="text-muted mb-5">
                La segnalazione va inviata al protocollo del Comune di <?= htmlspecialchars($nomeC) ?>,
                preferibilmente via PEC. L'indirizzo &egrave; pubblicato sul sito istituzionale del Comune
                e sull'Indice Nazionale dei Domicili Digitali.
            </p>
            <?php endif; ?>

            <h2 class="h4 mb-3">Quali norme si applicano</h2>
            <p class="mb-4">
                Il taglio e la capitozzatura di alberi senza autorizzazione possono rilevare ai sensi
                dell'<strong>art. 635 del Codice Penale</strong> come danneggiamento, del
                <strong>D.Lgs. 42/2004</strong> per gli alberi sottoposti a vincolo paesaggistico, della
                <strong>Legge 10/2013</strong> sugli alberi monumentali e sul verde urbano, e del
                <strong>D.Lgs. 152/2006</strong> in materia ambientale. Molti Comuni hanno inoltre un
                regolamento del verde che vieta espressamente la capitozzatura.
                <a href="riferimenti">Leggi i riferimenti normativi completi</a>.
            </p>

            <h2 class="h4 mb-3">Domande frequenti</h2>
            <div class="mb-5">
                <?php foreach ($faq as $f): ?>
                <div class="card border-0 shadow-sm mb-3"><div class="card-body">
                    <div class="fw-bold mb-2"><?= htmlspecialchars($f['q']) ?></div>
                    <div class="text-muted" style="font-size:0.93rem;"><?= htmlspecialchars($f['a']) ?></div>
                </div></div>
                <?php endforeach; ?>
            </div>

            <?php if ($vicini): ?>
            <h2 class="h4 mb-3">Altri comuni in <?= htmlspecialchars($comune['regione']) ?></h2>
            <p class="mb-5">
                <?php foreach ($vicini as $v): ?>
                <a href="taglio-alberi-<?= htmlspecialchars($v['comune_slug']) ?>" class="btn btn-sm btn-outline-secondary mb-2 me-2"><?= htmlspecialchars($v['comune']) ?> <span class="text-muted">(<?= $v['n'] ?>)</span></a>
                <?php endforeach; ?>
            </p>
            <?php endif; ?>

            <div class="text-center py-5">
                <h2 class="h4 mb-3">Hai visto tagliare un albero a <?= htmlspecialchars($nomeC) ?>?</h2>
                <p class="text-muted mb-4">
                    In pochi minuti puoi produrre un dossier con foto, coordinate, data certa e
                    riferimenti normativi, pronto da inviare al Comune.
                </p>
                <a href="segnala" class="btn btn-primary btn-lg">Segnala un danno al verde urbano</a>
            </div>

        </div>
    </section>

<?php endif; ?>

    <?php include __DIR__ . '/includes/cookie-banner.php'; ?>

    <?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
