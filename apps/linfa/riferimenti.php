<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/seo.php';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Normativa tutela alberi: leggi italiane sul verde urbano &mdash; LINFA</title>
    <meta name="description" content="Riferimenti normativi sulla tutela degli alberi in Italia: Art. 9 Costituzione, D.Lgs. 42/2004, Legge 10/2013, D.Lgs. 152/2006, Art. 635 Codice Penale.">
    <meta name="keywords" content="normativa tutela alberi Italia, legge taglio alberi, D.Lgs. 42/2004 alberi, legge 10/2013 verde urbano, art 635 codice penale danneggiamento alberi">
    <?php linfa_seo_head([
        'title'       => 'Normativa tutela alberi: leggi italiane sul verde urbano — LINFA',
        'description' => 'Riferimenti normativi sulla tutela degli alberi in Italia: Costituzione, D.Lgs. 42/2004, L. 10/2013, Codice Penale.',
        'url'         => BASE_URL . 'riferimenti',
        'type'        => 'article',
    ]); ?>
    
    <link rel="icon" href="https://piantando.it/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/theme.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <?php $currentPage = 'riferimenti'; include __DIR__ . '/includes/navbar.php'; ?>

    <section class="hero-compact">
        <div class="container text-center">
            <h1 class="display-4 mb-2">Riferimenti normativi</h1>
            <p class="lead mb-0" style="max-width: 640px; margin: 0 auto; opacity: 0.92;">
                La tutela del verde urbano in Italia &egrave; garantita da un solido quadro normativo,
                dalla Costituzione alle leggi speciali.
            </p>
        </div>
    </section>
    
    <section class="py-10">
        <div class="container" style="max-width: 820px;">
            
            <div class="law-card" id="art9">
                <div class="law-card__badge">Costituzione</div>
                <h2 class="law-card__title">Art. 9 della Costituzione</h2>
                <div class="law-card__body">
                    <blockquote class="law-card__quote">
                        &laquo;La Repubblica promuove lo sviluppo della cultura e la ricerca scientifica e tecnica.
                        Tutela il paesaggio e il patrimonio storico e artistico della Nazione.
                        <strong>Tutela l'ambiente, la biodiversit&agrave; e gli ecosistemi, anche nell'interesse
                        delle future generazioni.</strong>&raquo;
                    </blockquote>
                    <p>
                        Con la riforma costituzionale del 2022 (L. Cost. 1/2022), l'art. 9 &egrave; stato integrato
                        con un esplicito riferimento alla tutela dell'ambiente e della biodiversit&agrave;.
                        Questo principio fondamentale eleva la protezione del patrimonio arboreo urbano
                        a rango costituzionale, rafforzando tutte le norme settoriali che seguono.
                    </p>
                </div>
            </div>
            
            <div class="law-card" id="dlgs42">
                <div class="law-card__badge">Decreto Legislativo</div>
                <h2 class="law-card__title">D.Lgs. 42/2004 &mdash; Codice dei Beni Culturali e del Paesaggio</h2>
                <div class="law-card__body">
                    <p>
                        Il &ldquo;Codice Urbani&rdquo; disciplina la tutela e la valorizzazione del patrimonio culturale
                        e del paesaggio. Gli alberi monumentali e le formazioni vegetali di pregio rientrano
                        tra i beni paesaggistici tutelati.
                    </p>
                    <p><strong>Articoli chiave:</strong></p>
                    <p>
                        <strong>Art. 136</strong> &mdash; Individua tra gli immobili e le aree di notevole interesse
                        pubblico le &laquo;bellezze panoramiche e cos&igrave; pure quei punti di vista o di belvedere,
                        accessibili al pubblico, dai quali si goda lo spettacolo di quelle bellezze&raquo;, includendo
                        espressamente le formazioni vegetali significative.
                    </p>
                    <p>
                        <strong>Art. 146</strong> &mdash; Prevede l'obbligo di autorizzazione paesaggistica per
                        qualsiasi intervento che possa alterare lo stato dei luoghi sottoposti a vincolo.
                        Il taglio di alberi in aree vincolate senza questa autorizzazione costituisce illecito.
                    </p>
                    <p>
                        <strong>Art. 181</strong> &mdash; Sanziona penalmente le opere eseguite in assenza o
                        in difformit&agrave; dall'autorizzazione paesaggistica.
                    </p>
                    <p>
                        Le <strong>Sovrintendenze</strong> (oggi Soprintendenze Archeologia, Belle Arti e Paesaggio)
                        sono gli organi del Ministero della Cultura preposti alla vigilanza su questi vincoli.
                        Ogni segnalazione LINFA include automaticamente la PEC della Sovrintendenza competente.
                    </p>
                </div>
            </div>
            
            <div class="law-card" id="l10">
                <div class="law-card__badge">Legge</div>
                <h2 class="law-card__title">L. 10/2013 &mdash; Norme per lo sviluppo degli spazi verdi urbani</h2>
                <div class="law-card__body">
                    <p>
                        La &ldquo;Legge sugli Spazi Verdi&rdquo; rappresenta il riferimento normativo principale
                        per la tutela del verde urbano in Italia.
                    </p>
                    <p><strong>Principali disposizioni:</strong></p>
                    <p>
                        <strong>Art. 7</strong> &mdash; Istituisce l'obbligo per i Comuni con pi&ugrave; di 15.000
                        abitanti di dotarsi di un <strong>censimento del verde urbano</strong> e di un
                        <strong>piano del verde</strong> come strumento di pianificazione.
                    </p>
                    <p>
                        <strong>Art. 7, c. 2</strong> &mdash; Impone ai Comuni l'obbligo di adottare un
                        <strong>regolamento del verde urbano</strong> che disciplini le attivit&agrave; di
                        piantumazione, manutenzione e abbattimento degli alberi.
                    </p>
                    <p>
                        <strong>Art. 7, c. 3</strong> &mdash; Prevede che i Comuni rendano noto il
                        <strong>bilancio arboreo</strong> a fine mandato, indicando il rapporto fra alberi piantati
                        e alberi abbattuti.
                    </p>
                    <p>
                        <strong>Art. 7, c. 4</strong> &mdash; Istituisce il concetto di <strong>alberi monumentali</strong>
                        e prevede un elenco regionale e nazionale degli alberi monumentali d'Italia. L'abbattimento
                        o il danneggiamento di un albero monumentale &egrave; sanzionato con una multa fino a 100.000 euro.
                    </p>
                </div>
            </div>
            
            <div class="law-card" id="dlgs152">
                <div class="law-card__badge">Decreto Legislativo</div>
                <h2 class="law-card__title">D.Lgs. 152/2006 &mdash; Codice dell'Ambiente</h2>
                <div class="law-card__body">
                    <p>
                        Il Testo Unico Ambientale disciplina la tutela dell'ambiente in senso ampio,
                        includendo la protezione del suolo, delle acque e degli ecosistemi naturali.
                    </p>
                    <p>
                        <strong>Art. 300</strong> &mdash; Introduce il principio del <strong>danno ambientale</strong>,
                        definito come qualsiasi deterioramento significativo e misurabile delle risorse naturali,
                        inclusa la biodiversit&agrave; e le specie vegetali protette.
                    </p>
                    <p>
                        <strong>Art. 311</strong> &mdash; Prevede l'<strong>azione risarcitoria</strong> per il danno
                        ambientale, che pu&ograve; essere promossa dal Ministero dell'Ambiente anche su segnalazione
                        dei cittadini e delle associazioni ambientaliste.
                    </p>
                    <p>
                        Il danneggiamento sistematico del patrimonio arboreo urbano pu&ograve; configurare un danno
                        ambientale ai sensi di questa normativa, con conseguente obbligo di ripristino e risarcimento.
                    </p>
                </div>
            </div>
            
            <div class="law-card" id="art635">
                <div class="law-card__badge">Codice Penale</div>
                <h2 class="law-card__title">Art. 635 C.P. &mdash; Danneggiamento</h2>
                <div class="law-card__body">
                    <blockquote class="law-card__quote">
                        &laquo;Chiunque distrugge, disperde, deteriora o rende, in tutto o in parte, inservibili
                        cose mobili o immobili altrui con violenza alla persona o con minaccia ovvero in occasione
                        [...] &egrave; punito con la reclusione da sei mesi a tre anni.&raquo;
                    </blockquote>
                    <p>
                        Il taglio abusivo di alberi di propriet&agrave; pubblica o altrui pu&ograve; configurare il reato
                        di <strong>danneggiamento</strong>. Se gli alberi sono di propriet&agrave; comunale, si tratta
                        di danneggiamento di beni pubblici, perseguibile d'ufficio.
                    </p>
                    <p>
                        <strong>Art. 635, c. 2, n. 3</strong> &mdash; La pena &egrave; aggravata quando il fatto
                        &egrave; commesso su &laquo;cose esistenti in [...] parchi, giardini o aree destinate
                        al pubblico&raquo;.
                    </p>
                </div>
            </div>
            
            <div class="law-card" id="l113">
                <div class="law-card__badge">Legge</div>
                <h2 class="law-card__title">L. 113/1992 &mdash; Un albero per ogni neonato</h2>
                <div class="law-card__body">
                    <p>
                        Questa legge, rafforzata dalla L. 10/2013, obbliga i Comuni a piantare un albero
                        per ogni bambino nato o adottato e a comunicare ai genitori la collocazione dell'albero
                        entro sei mesi dalla nascita. Dispone inoltre che i Comuni censiscano gli alberi piantati
                        e rendano pubbliche le informazioni.
                    </p>
                </div>
            </div>
            
            <div class="law-card" id="come-segnalare" style="background: #f0fdf4; border-color: #bbf7d0;">
                <div class="law-card__badge" style="background: var(--bs-success); color: #fff;">Guida pratica</div>
                <h2 class="law-card__title">Come segnalare un danno al verde urbano</h2>
                <div class="law-card__body">
                    <p>Esistono diversi strumenti a disposizione del cittadino:</p>

                    <p><strong>1. Segnalazione via PEC (raccomandata digitale)</strong></p>
                    <p>
                        La PEC (Posta Elettronica Certificata) ha valore legale equivalente a una raccomandata A/R.
                        Con LINFA puoi generare un dossier completo e inviarlo via PEC al Comune e alla Sovrintendenza.
                        Il dossier include coordinate GPS, foto, riferimenti normativi e un token univoco di tracciamento.
                    </p>

                    <p><strong>2. Esposto alle autorit&agrave;</strong></p>
                    <p>
                        Un esposto &egrave; una comunicazione formale che chiede alle autorit&agrave; di verificare
                        una possibile violazione. Pu&ograve; essere presentato alla Polizia Locale, ai Carabinieri
                        (Nucleo Forestale), alla Procura della Repubblica o direttamente al Comune.
                    </p>

                    <p><strong>3. Denuncia penale</strong></p>
                    <p>
                        Se si ritiene che sia stato commesso un reato (es. taglio abusivo, danneggiamento),
                        si pu&ograve; presentare una denuncia-querela presso le Forze dell'Ordine o la Procura.
                        Il dossier LINFA pu&ograve; essere allegato come documentazione a supporto.
                    </p>

                    <p><strong>4. Segnalazione alla Sovrintendenza</strong></p>
                    <p>
                        Le Soprintendenze Archeologia, Belle Arti e Paesaggio vigilano sul rispetto dei vincoli
                        paesaggistici. Se il danno riguarda alberi in aree vincolate, la segnalazione alla
                        Sovrintendenza competente &egrave; particolarmente efficace. LINFA identifica automaticamente
                        la Sovrintendenza competente in base alla geolocalizzazione della segnalazione.
                    </p>
                </div>
            </div>
            
            <div class="text-center mt-6">
                <a href="segnala" class="btn btn-primary btn-lg">Segnala un danno al verde urbano</a>
            </div>

        </div>
    </section>

    <?php include __DIR__ . '/includes/cookie-banner.php'; ?>

    <?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
