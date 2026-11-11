<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy e Riferimenti - PlasticPull</title>
    <meta name="description" content="Informazioni su privacy, protezione dati, policy sui cookie e riferimenti normativi della piattaforma PlasticPull.">
    <meta name="language" content="it">

    <!-- Favicon -->
    <link rel="icon" href="favicon.svg" type="image/svg+xml">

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
        .riferimenti-hero {
            background: linear-gradient(135deg, var(--color-primary) 0%, #3a88a8 100%);
            color: white;
            padding: 60px 20px;
            text-align: center;
        }

        .riferimenti-hero h1 {
            font-size: 2.8rem;
            font-weight: 800;
            margin-bottom: 15px;
            line-height: 1.2;
        }

        .riferimenti-hero p {
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
            opacity: 0.95;
        }

        /* Content Sections */
        .riferimenti-content {
            padding: 60px 20px;
            max-width: 900px;
            margin: 0 auto;
        }

        .riferimenti-section {
            margin-bottom: 40px;
        }

        .riferimenti-section h2 {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--color-dark);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--color-primary);
        }

        .riferimenti-section h3 {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--color-dark);
            margin-top: 20px;
            margin-bottom: 10px;
        }

        .riferimenti-section p {
            font-size: 1rem;
            color: #555;
            line-height: 1.7;
            margin-bottom: 15px;
        }

        .riferimenti-section ul {
            list-style: none;
            padding: 0;
            margin: 15px 0;
        }

        .riferimenti-section ul li {
            font-size: 1rem;
            color: #555;
            line-height: 1.7;
            margin-bottom: 10px;
            padding-left: 25px;
            position: relative;
        }

        .riferimenti-section ul li:before {
            content: "•";
            position: absolute;
            left: 0;
            color: var(--color-primary);
            font-weight: 700;
        }

        .riferimenti-section strong {
            color: var(--color-dark);
            font-weight: 600;
        }

        .info-box {
            background: #e8f4f8;
            padding: 20px;
            border-left: 4px solid var(--color-primary);
            border-radius: 6px;
            margin: 20px 0;
        }

        .info-box p {
            margin-bottom: 10px;
        }

        .info-box p:last-child {
            margin-bottom: 0;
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
    <section class="riferimenti-hero">
        <h1>Privacy e Riferimenti</h1>
        <p>Informazioni sulla protezione dei tuoi dati e sulla normativa applicabile</p>
    </section>

    <!-- Main Content -->
    <section class="riferimenti-content">

        <!-- Section 1: Privacy Policy -->
        <div class="riferimenti-section">
            <h2>1. Politica sulla Privacy</h2>
            <p>
                Piantando Società Benefit s.r.l. ("Gestore") è consapevole dell'importanza della protezione dei dati personali
                e si impegna a tutelare la privacy degli utenti della piattaforma PlasticPull.
            </p>
            <h3>1.1 Titolare del Trattamento</h3>
            <p>
                Il Titolare del trattamento dei dati personali è:
            </p>
            <div class="info-box">
                <p><strong>Piantando Società Benefit s.r.l.</strong></p>
                <p>Email: <a href="mailto:<?= htmlspecialchars(PRIVACY_EMAIL) ?>" style="color: #2f748e;"><?= htmlspecialchars(PRIVACY_EMAIL) ?></a></p>
            </div>
            <h3>1.2 Base Legale del Trattamento</h3>
            <p>
                I dati personali sono trattati sulla base di:
            </p>
            <ul>
                <li>Consenso esplicito dell'Utente (art. 6, comma 1, lett. a, GDPR)</li>
                <li>Adempimento di obblighi legali (art. 6, comma 1, lett. c, GDPR)</li>
                <li>Interesse legittimo del Gestore (art. 6, comma 1, lett. f, GDPR)</li>
            </ul>
        </div>

        <!-- Section 2: Data Handling -->
        <div class="riferimenti-section">
            <h2>2. Trattamento dei Dati Personali</h2>
            <h3>2.1 Dati Raccolti</h3>
            <p>
                La Piattaforma raccoglie i seguenti dati:
            </p>
            <ul>
                <li><strong>Dati di identificazione:</strong> Nome, cognome, email, telefono (facoltativi)</li>
                <li><strong>Dati di localizzazione:</strong> Indirizzo del sito segnalato, coordinate GPS (obbligatori)</li>
                <li><strong>Contenuti utente:</strong> Descrizione dell'abbandono, foto e file allegati</li>
                <li><strong>Dati tecnici:</strong> Indirizzo IP, tipo di browser, sistema operativo, cookie, log di accesso</li>
                <li><strong>Metadati foto:</strong> Data, ora, coordinate geografiche (EXIF)</li>
            </ul>
            <h3>2.2 Finalità del Trattamento</h3>
            <p>
                I dati sono trattati per le seguenti finalità:
            </p>
            <ul>
                <li>Ricezione e gestione delle segnalazioni di abbandono rifiuti</li>
                <li>Generazione di dossier ufficiali in formato PDF</li>
                <li>Comunicazione con i comuni competenti via PEC</li>
                <li>Monitoraggio dello stato delle segnalazioni</li>
                <li>Analisi statistica e miglioramento del servizio</li>
                <li>Conformità agli obblighi legali e normativi</li>
                <li>Prevenzione di frodi e abusi della Piattaforma</li>
            </ul>
            <h3>2.3 Conservazione dei Dati</h3>
            <p>
                I dati personali sono conservati per il tempo necessario alle finalità per le quali sono stati raccolti:
            </p>
            <ul>
                <li>Dati relativi alle segnalazioni: 5 anni dalla data della segnalazione</li>
                <li>Foto e allegati: 5 anni dalla data della segnalazione (poi eliminati definitivamente)</li>
                <li>Log di accesso: 6 mesi</li>
                <li>Dati per finalità statistiche: anonimizzati dopo 2 anni</li>
            </ul>
            <h3>2.4 Condivisione dei Dati</h3>
            <p>
                I dati personali sono condivisi con:
            </p>
            <ul>
                <li><strong>Amministrazioni comunali:</strong> Tramite PEC per la gestione delle segnalazioni</li>
                <li><strong>Autorità ambientali:</strong> Quando necessario per la bonifica dei siti</li>
                <li><strong>Provider tecnici:</strong> Ospitatori e fornitori di servizi cloud (con contratto DPA)</li>
            </ul>
            <p>
                I dati <strong>non</strong> sono condivisi con terzi commerciali o utilizzati per marketing.
            </p>
        </div>

        <!-- Section 3: GDPR Rights -->
        <div class="riferimenti-section">
            <h2>3. Diritti dell'Utente (GDPR)</h2>
            <p>
                Conformemente al Regolamento UE 2016/679, ogni Utente ha diritto a:
            </p>
            <ul>
                <li><strong>Diritto di accesso:</strong> Ottenere informazioni su quali dati sono trattati e come</li>
                <li><strong>Diritto di rettifica:</strong> Correggere dati inesatti o incompleti</li>
                <li><strong>Diritto all'oblio:</strong> Richiedere l'eliminazione dei propri dati (salvo obblighi legali)</li>
                <li><strong>Diritto di limitazione:</strong> Limitare il trattamento dei dati</li>
                <li><strong>Diritto di portabilità:</strong> Ricevere i propri dati in formato strutturato</li>
                <li><strong>Diritto di opposizione:</strong> Opporsi al trattamento per finalità specifiche</li>
                <li><strong>Diritto di non essere sottoposto a decisioni automatizzate:</strong> Esclusivamente basate su decisioni automatizzate</li>
            </ul>
            <p>
                Per esercitare i suddetti diritti, contattare <a href="mailto:<?= htmlspecialchars(PRIVACY_EMAIL) ?>" style="color: var(--color-primary); font-weight: 600;"><?= htmlspecialchars(PRIVACY_EMAIL) ?></a>
            </p>
        </div>

        <!-- Section 4: Cookie Policy -->
        <div class="riferimenti-section">
            <h2>4. Politica sui Cookie</h2>
            <h3>4.1 Tipologie di Cookie</h3>
            <p>
                La Piattaforma utilizza i seguenti cookie:
            </p>
            <ul>
                <li><strong>Cookie tecnici (necessari):</strong> Autenticazione, sessione, sicurezza CSRF, preferenze utente. Non richiedono consenso.</li>
                <li><strong>Cookie analitici:</strong> Google Analytics per analizzare il comportamento degli utenti. Richiedono consenso.</li>
                <li><strong>Cookie di tracciamento:</strong> Non utilizzati. Questa Piattaforma non utilizza cookie di advertising o profiling.</li>
            </ul>
            <h3>4.2 Gestione dei Cookie</h3>
            <p>
                L'Utente può:
            </p>
            <ul>
                <li>Accettare o rifiutare i cookie tramite il banner di consenso</li>
                <li>Modificare le impostazioni dei cookie nel browser</li>
                <li>Eliminare i cookie dalla cronologia di navigazione</li>
            </ul>
            <div class="info-box">
                <p>
                    <strong>Nota:</strong> Disabilitare i cookie tecnici potrebbe compromettere il funzionamento della Piattaforma.
                    I cookie analitici possono essere rifiutati senza impatto sulla funzionalità.
                </p>
            </div>
        </div>

        <!-- Section 5: Normative Riferimenti -->
        <div class="riferimenti-section">
            <h2>5. Riferimenti Normativi</h2>
            <p>
                La Piattaforma e il trattamento dei dati sono conformi alle seguenti normative:
            </p>
            <ul>
                <li><strong>Regolamento UE 2016/679 (GDPR):</strong> Protezione dei dati personali nell'UE</li>
                <li><strong>D.Lgs. 196/2003 (Codice Privacy):</strong> Legislazione italiana sulla privacy</li>
                <li><strong>D.Lgs. 152/2006 (Testo Unico Ambientale):</strong> Norme in materia di rifiuti e ambiente</li>
                <li><strong>L. 68/2015 (Ecoreati):</strong> Delitti ambientali nel codice penale</li>
                <li><strong>AGID (Agenzia per l'Italia Digitale):</strong> Linee guida sulla sicurezza informatica</li>
                <li><strong>Decreto Legislativo 82/2005 (CAD):</strong> Codice dell'amministrazione digitale</li>
            </ul>
        </div>

        <!-- Section 6: Security -->
        <div class="riferimenti-section">
            <h2>6. Sicurezza dei Dati</h2>
            <p>
                La Piattaforma implementa misure tecniche e organizzative per proteggere i dati personali:
            </p>
            <ul>
                <li>Connessione HTTPS crittografata (SSL/TLS)</li>
                <li>Autenticazione con token sicuri</li>
                <li>Validazione e sanitizzazione degli input</li>
                <li>Protezione da attacchi SQL Injection e XSS</li>
                <li>Backup regolari e disaster recovery</li>
                <li>Accesso ai dati limitato al personale autorizzato</li>
                <li>Audit regolari di sicurezza</li>
            </ul>
        </div>

        <!-- Contact Section -->
        <div class="contact-info">
            <h3>Contatti per la Privacy</h3>
            <p>
                Per qualsiasi domanda riguardante la privacy, il trattamento dei dati, o per esercitare i diritti GDPR:
            </p>
            <p>
                <strong>Email Privacy:</strong> <a href="mailto:<?= htmlspecialchars(PRIVACY_EMAIL) ?>"><?= htmlspecialchars(PRIVACY_EMAIL) ?></a>
            </p>
            <p>
                <strong>Email Generale:</strong> <a href="mailto:<?= htmlspecialchars(CONTACT_EMAIL) ?>"><?= htmlspecialchars(CONTACT_EMAIL) ?></a>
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
