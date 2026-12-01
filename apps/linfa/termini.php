<?php
/**
 * ============================================================
 * LINFA — Termini e Condizioni d'Uso
 * ============================================================
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/seo.php';
$currentPage = 'termini';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Termini e Condizioni d'Uso &mdash; LINFA</title>
    <?php linfa_seo_head([
        'title'       => "Termini e Condizioni d'Uso — LINFA",
        'description' => "Termini e condizioni d'uso della piattaforma LINFA per la tutela del verde urbano.",
        'url'         => BASE_URL . 'termini',
    ]); ?>
    <meta name="description" content="Termini e condizioni d'uso della piattaforma LINFA per la segnalazione di danni al verde urbano.">
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/theme.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <section class="hero-compact">
        <div class="container text-center">
            <h1 class="h3 mb-1" style="color: #fff;">Termini e Condizioni d&rsquo;Uso</h1>
            <p class="mb-0" style="opacity: 0.85; color: #fff;">Ultimo aggiornamento: <?= date('d/m/Y') ?></p>
        </div>
    </section>

    <section class="py-8">
        <div class="container" style="max-width: 780px;">

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4" style="font-size: 0.88rem; line-height: 1.8; color: #333;">

                    <h2 style="font-size: 1.1rem; color: #1a3a2a; font-weight: 700; margin-bottom: 1rem;">1. Titolare del Trattamento e Informazioni Legali</h2>
                    <p>La piattaforma <strong>LINFA</strong> (&ldquo;la Piattaforma&rdquo;) &egrave; un progetto promosso e gestito da:</p>
                    <div style="background: #f0fdf4; border-left: 4px solid #1a3a2a; padding: 12px 16px; border-radius: 0 4px 4px 0; margin-bottom: 1rem;">
                        <strong>Piantando Societ&agrave; Benefit</strong><br>
                        Sede legale: Milano (MI), Italia<br>
                        Email: <a href="mailto:<?= htmlspecialchars(CONTACT_EMAIL) ?>" style="color:#057777;"><?= htmlspecialchars(CONTACT_EMAIL) ?></a><br>
                        Sito web: <a href="<?= htmlspecialchars(OPERATOR_URL) ?>" target="_blank" rel="noopener" style="color:#057777;"><?= htmlspecialchars(preg_replace("#^https?://#", "", OPERATOR_URL)) ?></a>
                    </div>
                    <p>Piantando Societ&agrave; Benefit &egrave; il Titolare del trattamento dei dati personali ai sensi del Regolamento (UE) 2016/679 (GDPR) e del D.Lgs. 196/2003 (Codice Privacy), come modificato dal D.Lgs. 101/2018.</p>

                    <h2 style="font-size: 1.1rem; color: #1a3a2a; font-weight: 700; margin: 1.5rem 0 1rem;">2. Natura e Finalit&agrave; della Piattaforma</h2>
                    <p>LINFA &egrave; una piattaforma civica <strong>gratuita e senza scopo di lucro</strong>, messa a disposizione della collettivit&agrave; per facilitare la segnalazione di danni al patrimonio arboreo urbano alle autorit&agrave; competenti.</p>
                    <p>La Piattaforma fornisce esclusivamente uno <strong>strumento tecnologico</strong> che consente ai cittadini di:</p>
                    <ul style="padding-left: 1.5rem; margin-bottom: 1rem;">
                        <li>documentare danni al verde urbano (con foto e geolocalizzazione);</li>
                        <li>generare un dossier in formato PDF con valore documentale;</li>
                        <li>individuare gli enti competenti (Comune, Sovrintendenza) e i relativi indirizzi PEC/email;</li>
                        <li>visualizzare le segnalazioni approvate su una mappa pubblica.</li>
                    </ul>
                    <p><strong>LINFA non &egrave; un servizio legale</strong>, non fornisce consulenza giuridica e non si sostituisce in alcun modo a professionisti, avvocati o pubbliche autorit&agrave;. I riferimenti normativi presenti sulla Piattaforma sono forniti a solo scopo informativo e divulgativo.</p>

                    <h2 style="font-size: 1.1rem; color: #1a3a2a; font-weight: 700; margin: 1.5rem 0 1rem;">3. Responsabilit&agrave; dell&rsquo;Utente</h2>
                    <p>L&rsquo;utilizzo della Piattaforma avviene <strong>sotto l&rsquo;esclusiva responsabilit&agrave; dell&rsquo;utente</strong>. In particolare, l&rsquo;utente:</p>
                    <ul style="padding-left: 1.5rem; margin-bottom: 1rem;">
                        <li>garantisce la <strong>veridicit&agrave; e l&rsquo;accuratezza</strong> dei dati inseriti (nome, cognome, codice fiscale, descrizione del danno, fotografie, localizzazione);</li>
                        <li>dichiara di agire in buona fede e di non utilizzare la Piattaforma per segnalazioni false, fraudolente, diffamatorie o contrarie alla legge;</li>
                        <li>&egrave; il <strong>solo responsabile</strong> delle segnalazioni inviate agli enti tramite PEC, email ordinaria o qualsiasi altro canale, anche quando tali comunicazioni utilizzano i testi suggeriti dalla Piattaforma;</li>
                        <li>si assume ogni responsabilit&agrave; civile e penale derivante dall&rsquo;invio di segnalazioni false o infondate (art. 76 D.P.R. 445/2000, art. 368 c.p.);</li>
                        <li>riconosce che le fotografie caricate devono essere di propria realizzazione o comunque nella propria disponibilit&agrave; legale, e non devono violare diritti di terzi.</li>
                    </ul>

                    <h2 style="font-size: 1.1rem; color: #1a3a2a; font-weight: 700; margin: 1.5rem 0 1rem;">4. Limitazione di Responsabilit&agrave;</h2>
                    <p>Piantando Societ&agrave; Benefit <strong>non potr&agrave; essere ritenuta responsabile</strong> per:</p>
                    <ul style="padding-left: 1.5rem; margin-bottom: 1rem;">
                        <li>la veridicit&agrave;, accuratezza o completezza delle segnalazioni inserite dagli utenti;</li>
                        <li>l&rsquo;esito delle segnalazioni inviate agli enti pubblici, n&eacute; per eventuali mancate risposte da parte degli stessi;</li>
                        <li>qualsiasi danno diretto, indiretto, incidentale, consequenziale o punitivo derivante dall&rsquo;uso o dall&rsquo;impossibilit&agrave; di usare la Piattaforma;</li>
                        <li>malfunzionamenti, interruzioni del servizio, perdita di dati dovuti a cause tecniche, guasti, attacchi informatici o cause di forza maggiore;</li>
                        <li>eventuali inesattezze nei dati degli enti pubblici (indirizzi PEC, email) forniti da fonti terze (DAIT — Ministero dell&rsquo;Interno);</li>
                        <li>l&rsquo;interpretazione e l&rsquo;applicazione delle norme giuridiche citate sulla Piattaforma;</li>
                        <li>conseguenze legali derivanti dall&rsquo;invio di segnalazioni contenenti informazioni false o inesatte.</li>
                    </ul>
                    <p>La Piattaforma &egrave; fornita <strong>&ldquo;cos&igrave; com&rsquo;&egrave;&rdquo; (as is)</strong> senza garanzie di alcun tipo, esplicite o implicite, incluse, a titolo esemplificativo, garanzie di commerciabilit&agrave;, idoneit&agrave; a uno scopo particolare o non violazione di diritti di terzi.</p>

                    <h2 style="font-size: 1.1rem; color: #1a3a2a; font-weight: 700; margin: 1.5rem 0 1rem;">5. Trattamento dei Dati Personali</h2>
                    <h3 style="font-size: 0.95rem; color: #057777; font-weight: 600; margin: 1rem 0 0.5rem;">5.1 Dati raccolti</h3>
                    <p>La Piattaforma raccoglie <strong>esclusivamente i dati strettamente necessari</strong> al funzionamento del servizio:</p>
                    <ul style="padding-left: 1.5rem; margin-bottom: 1rem;">
                        <li><strong>Dati identificativi del segnalante:</strong> nome, cognome, codice fiscale — necessari per conferire valore legale alla segnalazione;</li>
                        <li><strong>Email</strong> (facoltativa): usata per l&rsquo;invio del dossier PDF al segnalante e, se il segnalante chiede l&rsquo;invio al Comune, come indirizzo in copia e di risposta;</li>
                        <li><strong>Dati di chi scrive al Comune dalla pagina di una segnalazione:</strong> nome, cognome, codice fiscale ed email; nome e codice fiscale sono registrati insieme all&rsquo;invio;</li>
                        <li><strong>Dati della segnalazione:</strong> tipo di danno, indirizzo, coordinate GPS, note descrittive, fotografie;</li>
                        <li><strong>Dati tecnici:</strong> indirizzo IP, usato per limitare la frequenza delle richieste e prevenire abusi; &egrave; registrato come impronta (hash) in file temporanei eliminati periodicamente.</li>
                    </ul>
                    <h3 style="font-size: 0.95rem; color: #057777; font-weight: 600; margin: 1rem 0 0.5rem;">5.2 Finalit&agrave; del trattamento</h3>
                    <p>I dati sono trattati per le seguenti finalit&agrave;:</p>
                    <ul style="padding-left: 1.5rem; margin-bottom: 1rem;">
                        <li>generazione del dossier PDF della segnalazione;</li>
                        <li>pubblicazione della segnalazione sulla mappa pubblica (solo dati anonimizzati: tipo di danno, indirizzo, coordinate, note e foto &mdash; <strong>mai</strong> nome, cognome, codice fiscale o email);</li>
                        <li>invio del dossier via email al segnalante (se richiesto);</li>
                        <li>invio di segnalazioni agli enti competenti (su espressa richiesta dell&rsquo;utente).</li>
                    </ul>
                    <h3 style="font-size: 0.95rem; color: #057777; font-weight: 600; margin: 1rem 0 0.5rem;">5.3 Base giuridica</h3>
                    <p>Il trattamento dei dati &egrave; fondato sul <strong>consenso esplicito dell&rsquo;interessato</strong> (art. 6, par. 1, lett. a) del GDPR) e sul <strong>legittimo interesse</strong> del Titolare (art. 6, par. 1, lett. f) del GDPR) nella misura in cui il servizio persegue finalit&agrave; di interesse collettivo (tutela dell&rsquo;ambiente e del patrimonio arboreo).</p>
                    <h3 style="font-size: 0.95rem; color: #057777; font-weight: 600; margin: 1rem 0 0.5rem;">5.4 Conservazione dei dati</h3>
                    <p>I dati sono conservati senza un termine prestabilito, finch&eacute; il servizio &egrave; attivo. In particolare:</p>
                    <ul style="padding-left: 1.5rem; margin-bottom: 1rem;">
                        <li>nome, cognome, codice fiscale ed email del segnalante restano nel database e nel dossier PDF privato; non sono mai mostrati pubblicamente;</li>
                        <li>nome e codice fiscale di chi scrive al Comune dalla pagina di una segnalazione restano nel registro degli invii;</li>
                        <li>al termine del periodo di pubblicazione (30 giorni, salvo diversa impostazione del gestore) la segnalazione esce dalla mappa; la sua pagina pubblica, senza dati identificativi, resta consultabile;</li>
                        <li>i file temporanei usati per limitare la frequenza delle richieste sono eliminati periodicamente.</li>
                    </ul>
<?php if (ARCHIVE_BCC_EMAIL !== ''): ?>
                    <p>Il gestore conserva una copia di ogni email inviata al Comune tramite la Piattaforma, compreso il dossier allegato quando l&rsquo;invio &egrave; chiesto dal segnalante, nella casella <?= htmlspecialchars(ARCHIVE_BCC_EMAIL) ?>.</p>
<?php endif; ?>
                    <p>L&rsquo;interessato pu&ograve; chiedere in ogni momento la cancellazione dei propri dati scrivendo a <a href="mailto:<?= htmlspecialchars(PRIVACY_EMAIL) ?>" style="color:#057777;"><?= htmlspecialchars(PRIVACY_EMAIL) ?></a>.</p>
                    <h3 style="font-size: 0.95rem; color: #057777; font-weight: 600; margin: 1rem 0 0.5rem;">5.5 Trasferimento a terzi</h3>
                    <p>I dati personali <strong>non vengono venduti, ceduti o condivisi con terze parti</strong> per finalit&agrave; commerciali o di profilazione. I dati vengono comunicati a terzi esclusivamente nei seguenti casi:</p>
                    <ul style="padding-left: 1.5rem; margin-bottom: 1rem;">
                        <li>invio della segnalazione al Comune competente, <strong>su esplicita richiesta dell&rsquo;utente</strong>;</li>
                        <li>notifica al gestore, tramite Telegram, di ogni nuova segnalazione (luogo, tipo di danno, coordinate e note, senza dati identificativi): il messaggio transita sui server di Telegram, che possono trovarsi fuori dall&rsquo;Unione europea;</li>
                        <li>servizi tecnici indicati al punto 9, nei limiti necessari al funzionamento (posta, mappe, geocodifica, hosting);</li>
                        <li>obblighi di legge o richieste dell&rsquo;autorit&agrave; giudiziaria.</li>
                    </ul>
                    <h3 style="font-size: 0.95rem; color: #057777; font-weight: 600; margin: 1rem 0 0.5rem;">5.6 Diritti dell&rsquo;interessato</h3>
                    <p>Ai sensi degli artt. 15-22 del GDPR, l&rsquo;interessato ha diritto di:</p>
                    <ul style="padding-left: 1.5rem; margin-bottom: 1rem;">
                        <li>accedere ai propri dati personali;</li>
                        <li>ottenerne la rettifica o la cancellazione (&ldquo;diritto all&rsquo;oblio&rdquo;);</li>
                        <li>limitare il trattamento;</li>
                        <li>opporsi al trattamento;</li>
                        <li>richiedere la portabilit&agrave; dei dati;</li>
                        <li>revocare il consenso in qualsiasi momento, senza pregiudizio per la liceit&agrave; del trattamento basato sul consenso prestato prima della revoca.</li>
                    </ul>
                    <p>Per esercitare i propri diritti, l&rsquo;interessato pu&ograve; scrivere a <a href="mailto:<?= htmlspecialchars(CONTACT_EMAIL) ?>" style="color:#057777;"><?= htmlspecialchars(CONTACT_EMAIL) ?></a>.</p>
                    <p>L&rsquo;interessato ha inoltre il diritto di proporre reclamo al <strong>Garante per la Protezione dei Dati Personali</strong> (<a href="https://www.garanteprivacy.it" target="_blank" rel="noopener" style="color:#057777;">www.garanteprivacy.it</a>).</p>

                    <h2 style="font-size: 1.1rem; color: #1a3a2a; font-weight: 700; margin: 1.5rem 0 1rem;">6. Cookie e Tecnologie di Tracciamento</h2>
                    <p>La Piattaforma utilizza:</p>
                    <ul style="padding-left: 1.5rem; margin-bottom: 1rem;">
                        <li><strong>Cookie tecnici</strong> (di sessione) — strettamente necessari al funzionamento (CSRF token, sessione PHP). Non richiedono consenso;</li>
                        <li><strong>Controllo anti-spam ALTCHA</strong>: ospitato sulla Piattaforma, senza cookie e senza richieste a servizi di terzi.</li>
                    </ul>
                    <p>Non utilizziamo cookie di profilazione n&eacute; cookie pubblicitari.</p>

                    <h2 style="font-size: 1.1rem; color: #1a3a2a; font-weight: 700; margin: 1.5rem 0 1rem;">7. Sicurezza dei Dati</h2>
                    <p>Adottiamo misure tecniche e organizzative adeguate per proteggere i dati personali, tra cui:</p>
                    <ul style="padding-left: 1.5rem; margin-bottom: 1rem;">
                        <li>connessione HTTPS con crittografia TLS;</li>
                        <li>protezione CSRF su tutti i form;</li>
                        <li>rate limiting per prevenire abusi;</li>
                        <li>security headers (X-Frame-Options, X-Content-Type-Options, Referrer-Policy);</li>
                        <li>database su server dedicato con accesso limitato.</li>
                    </ul>
                    <p>Nonostante tali misure, nessun sistema informatico pu&ograve; garantire una sicurezza assoluta. In caso di violazione dei dati (data breach), il Titolare provveder&agrave; a notificare l&rsquo;autorit&agrave; competente e gli interessati nei tempi previsti dal GDPR.</p>

                    <h2 style="font-size: 1.1rem; color: #1a3a2a; font-weight: 700; margin: 1.5rem 0 1rem;">8. Propriet&agrave; Intellettuale</h2>
                    <p>Il marchio, il logo, il codice sorgente e i contenuti editoriali di LINFA sono di propriet&agrave; di Piantando Societ&agrave; Benefit. Le fotografie caricate dagli utenti restano di propriet&agrave; degli stessi; con il caricamento, l&rsquo;utente concede a LINFA una licenza non esclusiva, gratuita e revocabile per la pubblicazione sulla Piattaforma ai fini della segnalazione.</p>

                    <h2 style="font-size: 1.1rem; color: #1a3a2a; font-weight: 700; margin: 1.5rem 0 1rem;">9. Servizi di Terze Parti</h2>
                    <p>La Piattaforma si avvale dei seguenti servizi esterni:</p>
                    <ul style="padding-left: 1.5rem; margin-bottom: 1rem;">
                        <li><strong>OpenStreetMap / Nominatim</strong>: mappe e geocodifica;</li>
                        <li><strong>Photon (Komoot)</strong>: geocodifica di riserva, usata quando Nominatim non risponde;</li>
                        <li><strong>Brevo</strong>: invio delle email di servizio (dossier al segnalante, segnalazione al Comune);</li>
                        <li><strong>Telegram</strong>: notifica al gestore di ogni nuova segnalazione con luogo, tipo di danno, coordinate e note, senza nome n&eacute; codice fiscale del segnalante;</li>
                        <li><strong>DAIT (Ministero dell&rsquo;Interno)</strong>: banca dati degli indirizzi PEC degli enti pubblici;</li>
                        <li><strong>OVHcloud</strong>: hosting e database.</li>
                    </ul>
                    <p>Ciascun servizio opera secondo le proprie politiche sulla privacy. La Piattaforma non &egrave; responsabile del trattamento dei dati effettuato da tali terze parti.</p>

                    <h2 style="font-size: 1.1rem; color: #1a3a2a; font-weight: 700; margin: 1.5rem 0 1rem;">10. Modifiche ai Termini</h2>
                    <p>Piantando Societ&agrave; Benefit si riserva il diritto di modificare i presenti Termini e Condizioni in qualsiasi momento. Le modifiche saranno effettive dal momento della pubblicazione sulla Piattaforma. L&rsquo;uso continuato della Piattaforma dopo la pubblicazione delle modifiche costituisce accettazione delle stesse.</p>

                    <h2 style="font-size: 1.1rem; color: #1a3a2a; font-weight: 700; margin: 1.5rem 0 1rem;">11. Legge Applicabile e Foro Competente</h2>
                    <p>I presenti Termini sono regolati dalla legge italiana. Per qualsiasi controversia derivante dall&rsquo;uso della Piattaforma sar&agrave; competente in via esclusiva il <strong>Foro di Milano</strong>.</p>

                    <h2 style="font-size: 1.1rem; color: #1a3a2a; font-weight: 700; margin: 1.5rem 0 1rem;">12. Contatti</h2>
                    <p>Per qualsiasi domanda relativa ai presenti Termini, al trattamento dei dati personali o al funzionamento della Piattaforma, &egrave; possibile contattare il Titolare all&rsquo;indirizzo:</p>
                    <p style="text-align:center;"><a href="mailto:<?= htmlspecialchars(CONTACT_EMAIL) ?>" style="color:#057777;font-weight:600;font-size:1rem;"><?= htmlspecialchars(CONTACT_EMAIL) ?></a></p>

                </div>
            </div>

        </div>
    </section>

    <?php include __DIR__ . '/includes/cookie-banner.php'; ?>

    <?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
