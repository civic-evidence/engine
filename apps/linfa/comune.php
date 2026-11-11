<?php
/**
 * ============================================================
 * LINFA — Pagina informativa per i Comuni
 * ============================================================
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/seo.php';
$currentPage = 'comune';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informazioni per i Comuni &mdash; LINFA</title>
    <meta name="description" content="Informazioni per i Comuni che ricevono segnalazioni di danni al verde urbano tramite LINFA. Come funziona e cosa fare.">
    <?php linfa_seo_head([
        'title'       => 'Informazioni per i Comuni — LINFA',
        'description' => 'Informazioni per i Comuni che ricevono segnalazioni di danni al verde urbano tramite LINFA.',
        'url'         => BASE_URL . 'comune',
    ]); ?>
    <link rel="icon" href="favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/theme.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <section class="hero-compact">
        <div class="container text-center">
            <h1 class="h3 mb-1" style="color: #fff;">Sei un Comune?</h1>
            <p class="mb-0" style="opacity: 0.85; color: #fff;">Informazioni per gli enti che ricevono segnalazioni LINFA</p>
        </div>
    </section>

    <section class="py-8">
        <div class="container" style="max-width: 780px;">
            
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 style="font-size: 1.15rem; color: #1a3a2a; font-weight: 700; margin-bottom: 0.75rem;">Cos&rsquo;&egrave; LINFA?</h2>
                    <p style="font-size: 0.88rem; line-height: 1.8; color: #333;">
                        LINFA &egrave; una <strong>piattaforma civica gratuita</strong> che permette ai cittadini di segnalare danni al patrimonio arboreo urbano.
                        Non siamo un ente di controllo n&eacute; un&rsquo;autorit&agrave;: forniamo uno strumento tecnologico che facilita l&rsquo;esercizio dei diritti
                        di partecipazione civica previsti dalla legge italiana.
                    </p>
                    <p style="font-size: 0.88rem; line-height: 1.8; color: #333;">
                        Le segnalazioni inviate tramite LINFA provengono da <strong>singoli cittadini</strong> che hanno compilato un modulo,
                        allegato documentazione fotografica e fornito i propri dati identificativi (nome, cognome, codice fiscale).
                        Ogni segnalazione &egrave; personale e individuale.
                    </p>
                </div>
            </div>
            
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 style="font-size: 1.15rem; color: #1a3a2a; font-weight: 700; margin-bottom: 0.75rem;">Perch&eacute; il nostro Comune riceve queste email?</h2>
                    <p style="font-size: 0.88rem; line-height: 1.8; color: #333;">
                        Il vostro Comune riceve email perch&eacute; <strong>uno o pi&ugrave; cittadini</strong> hanno segnalato un possibile danno
                        al verde urbano nel vostro territorio e hanno scelto di inviarvi la segnalazione tramite la piattaforma.
                    </p>
                    <p style="font-size: 0.88rem; line-height: 1.8; color: #333;">
                        La piattaforma non genera segnalazioni automatiche: ogni email corrisponde a una <strong>richiesta esplicita
                        di un cittadino identificato</strong> che ha compilato il modulo con i propri dati e completato la verifica di sicurezza (captcha).
                    </p>
                    <div style="background: #f0fdf4; border-left: 4px solid #1a3a2a; padding: 12px 16px; border-radius: 0 4px 4px 0; margin-top: 1rem;">
                        <p style="font-size: 0.85rem; color: #1a3a2a; margin: 0; font-weight: 600;">
                            Per ogni singola segnalazione, il sistema consente l&rsquo;invio di un massimo di <?php echo htmlspecialchars(linfa_get_setting($pdo, 'max_emails_per_report', '10')); ?> email.
                            Non &egrave; possibile generare invii massivi o automatizzati.
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 style="font-size: 1.15rem; color: #1a3a2a; font-weight: 700; margin-bottom: 0.75rem;">Come rispondere alle segnalazioni</h2>
                    <p style="font-size: 0.88rem; line-height: 1.8; color: #333;">
                        <strong>Vi invitiamo a rispondere direttamente ai cittadini</strong> che vi hanno scritto, prima di contattare noi.
                        Ogni segnalazione contiene i dati del cittadino mittente e un link alla documentazione pubblica.
                    </p>
                    <p style="font-size: 0.88rem; line-height: 1.8; color: #333;">
                        Ai sensi della <strong>Legge 241/1990</strong> sul procedimento amministrativo, la Pubblica Amministrazione &egrave; tenuta
                        a fornire riscontro alle istanze dei cittadini entro 30 giorni dalla ricezione. Se gli interventi sul verde
                        sono stati eseguiti a norma di legge, &egrave; sufficiente comunicarlo al cittadino allegando la documentazione
                        pertinente (ordinanza, perizia agronomica, autorizzazione paesaggistica, ecc.).
                    </p>
                    <div style="background: #f8f9fa; border-radius: 6px; padding: 16px; margin-top: 1rem;">
                        <h3 style="font-size: 0.95rem; color: #057777; font-weight: 600; margin-bottom: 0.5rem;">Cosa consigliamo:</h3>
                        <ol style="font-size: 0.85rem; color: #333; line-height: 1.8; padding-left: 1.5rem; margin: 0;">
                            <li><strong>Rispondete al cittadino</strong> spiegando se l&rsquo;intervento &egrave; stato autorizzato e da quale atto (ordinanza, delibera, ecc.)</li>
                            <li>Se l&rsquo;intervento era a norma, <strong>allegate la documentazione</strong> (copia dell&rsquo;ordinanza, perizia agronomica, ecc.)</li>
                            <li>Se l&rsquo;intervento non era autorizzato, avviate le verifiche interne e comunicate l&rsquo;esito al cittadino</li>
                            <li>In caso di dubbi sulla piattaforma, contattateci a <a href="mailto:<?= htmlspecialchars(CONTACT_EMAIL) ?>" style="color:#057777;"><?= htmlspecialchars(CONTACT_EMAIL) ?></a></li>
                        </ol>
                    </div>
                </div>
            </div>
            
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 style="font-size: 1.15rem; color: #1a3a2a; font-weight: 700; margin-bottom: 0.75rem;">Tutele e limiti anti-abuso</h2>
                    <p style="font-size: 0.88rem; line-height: 1.8; color: #333;">
                        Siamo consapevoli che segnalazioni ripetute possano creare disagio. Per questo abbiamo implementato
                        rigidi limiti anti-abuso:
                    </p>
                    <ul style="font-size: 0.85rem; color: #333; line-height: 1.8; padding-left: 1.5rem;">
                        <li><strong>Massimo <?php echo htmlspecialchars(linfa_get_setting($pdo, 'max_emails_per_report', '10')); ?> email per segnalazione</strong> &mdash; raggiunto il limite, non &egrave; pi&ugrave; possibile inviare email per quella specifica segnalazione</li>
                        <li><strong>Massimo <?php echo htmlspecialchars(linfa_get_setting($pdo, 'max_reports_per_cf_weekly', '5')); ?> segnalazioni a settimana per codice fiscale</strong> &mdash; ogni persona pu&ograve; creare un numero limitato di segnalazioni</li>
                        <li><strong>Verifica captcha</strong> obbligatoria per ogni invio email</li>
                        <li><strong>Rate limiting per IP</strong> per prevenire invii automatizzati</li>
                        <li><strong>Identificazione obbligatoria</strong> &mdash; ogni segnalante deve fornire nome, cognome e codice fiscale</li>
                    </ul>
                </div>
            </div>
            
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 style="font-size: 1.15rem; color: #1a3a2a; font-weight: 700; margin-bottom: 0.75rem;">Base giuridica del servizio</h2>
                    <p style="font-size: 0.88rem; line-height: 1.8; color: #333;">
                        LINFA opera come strumento di partecipazione civica ai sensi dell&rsquo;<strong>Art. 9 della Costituzione</strong>
                        (tutela dell&rsquo;ambiente e della biodiversit&agrave;) e del diritto di petizione e segnalazione riconosciuto
                        dall&rsquo;ordinamento italiano.
                    </p>
                    <p style="font-size: 0.88rem; line-height: 1.8; color: #333;">
                        Le segnalazioni dei cittadini si fondano sulle seguenti normative:
                    </p>
                    <ul style="font-size: 0.85rem; color: #333; line-height: 1.8; padding-left: 1.5rem;">
                        <li><strong>Art. 9 della Costituzione</strong> &mdash; Tutela dell&rsquo;ambiente, della biodiversit&agrave; e degli ecosistemi</li>
                        <li><strong>D.Lgs. 42/2004</strong> (Codice dei Beni Culturali) &mdash; Tutela del paesaggio e autorizzazioni</li>
                        <li><strong>Legge 10/2013</strong> &mdash; Norme per lo sviluppo degli spazi verdi urbani</li>
                        <li><strong>D.M. 10 marzo 2020 (CAM)</strong> &mdash; Criteri Ambientali Minimi per il verde pubblico</li>
                        <li><strong>Legge 241/1990</strong> &mdash; Procedimento amministrativo e obbligo di riscontro</li>
                    </ul>
                </div>
            </div>
            
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 style="font-size: 1.15rem; color: #1a3a2a; font-weight: 700; margin-bottom: 0.75rem;">Il nostro ruolo e i nostri limiti</h2>
                    <p style="font-size: 0.88rem; line-height: 1.8; color: #333;">
                        LINFA &egrave; promossa da <strong>Piantando Societ&agrave; Benefit</strong> ed &egrave; un servizio pubblico
                        e gratuito su base cittadina. Non abbiamo autorit&agrave; di vigilanza, controllo o sanzione.
                    </p>
                    <p style="font-size: 0.88rem; line-height: 1.8; color: #333;">
                        <strong>Non possiamo intervenire sulle segnalazioni dei singoli cittadini</strong> n&eacute; ritirare le email gi&agrave; inviate,
                        in quanto si tratta di comunicazioni individuali tra il cittadino e la Pubblica Amministrazione.
                        Non possiamo impedire ai cittadini di esercitare il proprio diritto di segnalazione.
                    </p>
                    <p style="font-size: 0.88rem; line-height: 1.8; color: #333;">
                        Se ritenete che una segnalazione sia palesemente falsa o diffamatoria, vi invitiamo a contattarci
                        all&rsquo;indirizzo <a href="mailto:<?= htmlspecialchars(CONTACT_EMAIL) ?>" style="color:#057777;"><?= htmlspecialchars(CONTACT_EMAIL) ?></a>
                        e valuteremo il caso specifico.
                    </p>
                </div>
            </div>
            
            <div class="card border-0 shadow-sm mb-5" style="background: #f0fdf4; border: 1px solid #bbf7d0 !important;">
                <div class="card-body p-4 text-center">
                    <h2 style="font-size: 1.1rem; color: #1a3a2a; font-weight: 700; margin-bottom: 0.5rem;">Hai bisogno di parlare con noi?</h2>
                    <p style="font-size: 0.88rem; color: var(--bs-gray-700); margin-bottom: 1rem;">
                        Per qualsiasi chiarimento, siamo a disposizione. Vi chiediamo per&ograve; di <strong>rispondere prima ai cittadini</strong>
                        che vi hanno scritto.
                    </p>
                    <a href="mailto:<?= htmlspecialchars(CONTACT_EMAIL) ?>" class="home-hero__btn" style="font-size: 0.88rem;">Scrivici: <?= htmlspecialchars(CONTACT_EMAIL) ?></a>
                </div>
            </div>

        </div>
    </section>

    <?php include __DIR__ . '/includes/cookie-banner.php'; ?>

    <?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
