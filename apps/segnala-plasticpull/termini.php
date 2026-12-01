<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Termini e Condizioni d'Uso - PlasticPull</title>
    <meta name="description" content="Termini e condizioni d'uso della piattaforma PlasticPull.">
    <meta name="language" content="it">

    <!-- Favicon -->
    <link rel="icon" href="favicon.png" type="image/png">

    <!-- Fonts -->

    <!-- Styles -->
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/theme.css">

    <style>
        :root {
            --color-primary: #2f748e;
            --color-dark: #1a1a1a;
            --color-light: #f5f5f5;
            --color-text: #333;
            --color-border: #e0e0e0;
        }

        body {
            font-family: 'Manrope', sans-serif;
            color: var(--color-text);
            line-height: 1.6;
        }

        /* Compact Hero */
        .terms-hero {
            background: linear-gradient(135deg, var(--color-primary) 0%, #3a88a8 100%);
            color: white;
            padding: 60px 20px;
            text-align: center;
        }

        .terms-hero h1 {
            font-size: 2.8rem;
            font-weight: 800;
            margin-bottom: 15px;
            line-height: 1.2;
        }

        .terms-hero p {
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
            opacity: 0.95;
        }

        /* Content Sections */
        .terms-content {
            padding: 60px 20px;
            max-width: 900px;
            margin: 0 auto;
        }

        .terms-section {
            margin-bottom: 40px;
        }

        .terms-section h2 {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--color-dark);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--color-primary);
        }

        .terms-section h3 {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--color-dark);
            margin-top: 20px;
            margin-bottom: 10px;
        }

        .terms-section p {
            font-size: 1rem;
            color: #555;
            line-height: 1.7;
            margin-bottom: 15px;
        }

        .terms-section ul {
            list-style: none;
            padding: 0;
            margin: 15px 0;
        }

        .terms-section ul li {
            font-size: 1rem;
            color: #555;
            line-height: 1.7;
            margin-bottom: 10px;
            padding-left: 25px;
            position: relative;
        }

        .terms-section ul li:before {
            content: "•";
            position: absolute;
            left: 0;
            color: var(--color-primary);
            font-weight: 700;
        }

        .terms-section strong {
            color: var(--color-dark);
            font-weight: 600;
        }

        .contact-info {
            background: var(--color-light);
            padding: 20px;
            border-left: 4px solid var(--color-primary);
            border-radius: 6px;
            margin: 20px 0;
        }

        .contact-info p {
            margin-bottom: 10px;
        }

        .contact-info a {
            color: var(--color-primary);
            text-decoration: none;
            font-weight: 600;
        }

        .contact-info a:hover {
            text-decoration: underline;
        }

        .last-updated {
            font-size: 0.9rem;
            color: #999;
            font-style: italic;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid var(--color-border);
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php $currentPage = 'riferimenti'; include __DIR__ . '/includes/navbar.php'; ?>

    <!-- Hero -->
    <section class="terms-hero">
        <h1>Termini e Condizioni d'Uso</h1>
        <p>Leggi attentamente i termini di utilizzo della piattaforma</p>
    </section>

    <!-- Main Content -->
    <section class="terms-content">

        <!-- Section 1: Definizioni -->
        <div class="terms-section">
            <h2>1. Definizioni</h2>
            <p>
                Ai fini dei presenti Termini e Condizioni d'Uso, si intende:
            </p>
            <ul>
                <li><strong>"Piattaforma":</strong> La piattaforma web PlasticPull accessibile all'indirizzo <?= htmlspecialchars(parse_url(BASE_URL, PHP_URL_HOST) ?: '') ?></li>
                <li><strong>"Utente":</strong> Qualsiasi persona fisica che accede e utilizza la Piattaforma</li>
                <li><strong>"Segnalazione":</strong> La comunicazione di un presunto abbandono di rifiuti effettuata attraverso la Piattaforma</li>
                <li><strong>"Gestore":</strong> Piantando Società Benefit s.r.l., responsabile della Piattaforma</li>
                <li><strong>"Abbandono di rifiuti":</strong> La deposizione incontrollata di rifiuti su suolo pubblico o privato, vietata dalla legge</li>
            </ul>
        </div>

        <!-- Section 2: Uso della Piattaforma -->
        <div class="terms-section">
            <h2>2. Uso della Piattaforma</h2>
            <h3>2.1 Accesso e Registrazione</h3>
            <p>
                L'accesso alla Piattaforma è libero e gratuito. Non è richiesta alcuna registrazione e non esistono account utente.
            </p>
            <h3>2.2 Condotta dell'Utente</h3>
            <p>
                L'Utente si impegna a:
            </p>
            <ul>
                <li>Fornire informazioni vere e complete nelle segnalazioni</li>
                <li>Evitare segnalazioni false, diffamatorie o lesive della reputazione altrui</li>
                <li>Non utilizzare la Piattaforma per scopi illegali o contrari all'ordine pubblico</li>
                <li>Rispettare la privacy e i diritti di terzi</li>
                <li>Non cercare di accedere a sezioni non autorizzate della Piattaforma</li>
            </ul>
            <h3>2.3 Declinazione di Responsabilità</h3>
            <p>
                La Piattaforma fornisce uno strumento per documentare e segnalare agli enti competenti.
                Il Gestore non assume alcuna responsabilità per:
            </p>
            <ul>
                <li>L'accuratezza, la completezza o l'attendibilità delle segnalazioni inserite dagli Utenti</li>
                <li>Le azioni o le inazioni delle amministrazioni pubbliche in risposta alle segnalazioni</li>
                <li>Malfunzionamenti tecnici, interruzioni di servizio, o perdita di dati</li>
                <li>Danni indiretti o consequenziali derivanti dall'uso della Piattaforma</li>
            </ul>
        </div>

        <!-- Section 3: Dati Personali -->
        <div class="terms-section">
            <h2>3. Dati Personali e Privacy</h2>
            <p>
                I dati personali forniti dall'Utente sono trattati conformemente al Regolamento UE 2016/679 (GDPR) e alla normativa italiana.
            </p>
            <p>
                I dati raccolti sono:
            </p>
            <ul>
                <li>Nome, cognome e codice fiscale del segnalante (obbligatori)</li>
                <li>Email del segnalante (facoltativa): usata per inviargli il dossier PDF e, se chiede l'invio al Comune, come indirizzo in copia</li>
                <li>Indirizzo del luogo, coordinate GPS, tipo di rifiuto, note e fotografie: sono pubblicati sulla mappa e sulla pagina della segnalazione, senza i dati identificativi del segnalante</li>
                <li>Nome, cognome e codice fiscale di chi scrive al Comune dalla pagina di una segnalazione</li>
                <li>Indirizzo IP: usato per limitare la frequenza delle richieste, registrato come impronta (hash) in file temporanei eliminati periodicamente</li>
            </ul>
            <p>
                I dati sono conservati senza un termine prestabilito, finché il servizio è attivo. L'interessato può chiederne in ogni momento
                la cancellazione scrivendo a <a href="mailto:<?= htmlspecialchars(PRIVACY_EMAIL) ?>"><?= htmlspecialchars(PRIVACY_EMAIL) ?></a>.
            </p>
            <p>
                Per funzionare la Piattaforma usa servizi tecnici di terzi: mappe e geocodifica (OpenStreetMap / Nominatim, Photon),
                il servizio di posta usato per l'invio delle email e una notifica Telegram al gestore con luogo, tipo di rifiuto,
                coordinate e note della segnalazione, senza i dati identificativi dell'Utente; il messaggio transita sui server di Telegram,
                che possono trovarsi fuori dall'Unione europea.
            </p>
        </div>

        <!-- Section 4: Responsabilità -->
        <div class="terms-section">
            <h2>4. Limitazione di Responsabilità</h2>
            <p>
                Salvo per danni causati da negligenza grave o dolo, il Gestore della Piattaforma non è responsabile per:
            </p>
            <ul>
                <li>Danni diretti, indiretti, accidentali, speciali o consequenziali derivanti dall'uso della Piattaforma</li>
                <li>Perdita di dati, guadagni, o servizio</li>
                <li>Virus, malware, o comportamenti malevoli di terzi</li>
                <li>Indisponibilità della Piattaforma per cause di forza maggiore</li>
            </ul>
            <p>
                La Piattaforma è fornita "così com'è", senza garanzie di alcun tipo, esplicite o implicite.
            </p>
        </div>

        <!-- Section 5: Cookie -->
        <div class="terms-section">
            <h2>5. Cookie e Tracciamento</h2>
            <p>
                La Piattaforma utilizza solo cookie tecnici necessari per il funzionamento. Non utilizza cookie analitici
                né di profilazione. Nessuno di questi dati è condiviso con terzi.
            </p>
            <p>
                L'Utente può disabilitare i cookie tramite le impostazioni del browser.
            </p>
        </div>

        <!-- Section 6: Modifiche -->
        <div class="terms-section">
            <h2>6. Modifiche ai Termini</h2>
            <p>
                Il Gestore si riserva il diritto di modificare i presenti Termini e Condizioni in qualsiasi momento.
                Le modifiche diventano effettive non appena pubblicate sulla Piattaforma.
                L'Utente è responsabile di controllare regolarmente eventuali aggiornamenti.
            </p>
        </div>

        <!-- Contact Section -->
        <div class="contact-info">
            <h3>Contatti e Supporto</h3>
            <p>
                Per domande o chiarimenti riguardanti i presenti Termini, contattare:
            </p>
            <p>
                <strong>Email:</strong> <a href="mailto:<?= htmlspecialchars(CONTACT_EMAIL) ?>"><?= htmlspecialchars(CONTACT_EMAIL) ?></a>
            </p>
            <p>
                <strong>Responsabile:</strong> Piantando Società Benefit s.r.l.
            </p>
        </div>

        <p class="last-updated">Ultimo aggiornamento: 24 marzo 2026</p>

    </section>

    <!-- Cookie Banner -->
    <?php include __DIR__ . '/includes/cookie-banner.php'; ?>

    <!-- Footer -->
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
