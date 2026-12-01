<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/seo.php';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Template PEC segnalazione taglio alberi &mdash; LINFA</title>
    <meta name="description" content="Template pronti per scrivere PEC e email di segnalazione danni al verde urbano al Comune. Copia, personalizza e invia con valore legale.">
    <meta name="keywords" content="template PEC taglio alberi, email segnalazione comune alberi, fac simile denuncia taglio alberi, come scrivere segnalazione verde urbano">
    <?php linfa_seo_head([
        'title'       => 'Template PEC segnalazione taglio alberi — LINFA',
        'description' => 'Template pronti per scrivere PEC e email di segnalazione danni al verde urbano al Comune.',
        'url'         => BASE_URL . 'cosa-scrivere',
        'type'        => 'article',
    ]); ?>
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/theme.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <?php $currentPage = 'cosa-scrivere'; include __DIR__ . '/includes/navbar.php'; ?>

    <section class="hero-compact">
        <div class="container">
            <h1>Cosa scrivere nella segnalazione</h1>
            <p>Template pronti da copiare e personalizzare per inviare via PEC o email agli enti competenti.</p>
        </div>
    </section>

    <section class="cosa-scrivere-section">
        <div class="container" style="max-width: 860px;">
            
            <div class="cosa-scrivere-intro">
                <p>
                    Dopo aver creato il dossier con LINFA, devi inviarlo agli enti competenti tramite <strong>PEC</strong> (posta elettronica certificata) per avere valore legale equivalente a una raccomandata A/R. Se non hai una PEC personale, puoi usare un servizio come
                    <a href="https://www.register.it/pec/" target="_blank" rel="noopener">Register.it</a> o
                    <a href="https://www.aruba.it/pec.aspx" target="_blank" rel="noopener">Aruba PEC</a>.
                </p>
                <p>
                    Di seguito trovi i template per i diversi enti. <strong>Copia il testo, sostituisci i campi tra [parentesi quadre] con i tuoi dati</strong> e allega il PDF generato da LINFA.
                </p>
            </div>
            
            <div class="template-card" id="template-comune">
                <div class="template-card__header template-card__header--green">
                    <div class="template-card__badge">Ente principale</div>
                    <h2>Segnalazione al Comune</h2>
                    <p>Il Comune &egrave; il primo ente a cui rivolgersi: ha competenza diretta sulla manutenzione del verde urbano.</p>
                </div>
                <div class="template-card__body">
                    <div class="template-card__field">
                        <label>Oggetto:</label>
                        <div class="template-card__copyable" id="oggetto-comune">Segnalazione di danno al patrimonio arboreo &mdash; [INDIRIZZO] &mdash; Token [LINFA-XXXX-XXXXX]</div>
                        <button class="template-card__copy-btn" data-call="copiaTemplate" data-args="[&quot;oggetto-comune&quot;, &quot;$this&quot;]">Copia</button>
                    </div>
                    <div class="template-card__field">
                        <label>Corpo del messaggio:</label>
<div class="template-card__copyable template-card__copyable--body" id="corpo-comune" tabindex="0" role="region" aria-label="Testo del messaggio">Spett.le [NOME COMUNE],

con la presente, il/la sottoscritto/a [NOME COGNOME], residente in [INDIRIZZO RESIDENZA], C.F. [CODICE FISCALE], in qualit&agrave; di cittadino/a attento/a alla tutela del patrimonio arboreo e del verde urbano, segnala quanto segue.

OGGETTO DELLA SEGNALAZIONE
In data [DATA], presso [INDIRIZZO DEL DANNO], ho riscontrato un intervento di [capitozzatura / taglio abusivo / danneggiamento] a carico di [numero e specie degli alberi, se nota, oppure &ldquo;uno o pi&ugrave; alberi&rdquo;].

DESCRIZIONE DEL DANNO
[Descrivere brevemente ci&ograve; che si &egrave; osservato: es. &ldquo;Sono stati tagliati drasticamente tutti i rami principali di tre tigli lungo il viale, riducendoli a monconi. Le ferite di taglio superano i 15 cm di diametro. I rami e i detriti sono stati lasciati sul posto.&rdquo;]

DOCUMENTAZIONE ALLEGATA
Si allega il dossier generato dalla piattaforma civica LINFA (token: [LINFA-XXXX-XXXXX]) contenente:
&bull; Documentazione fotografica georeferenziata
&bull; Coordinate GPS precise del luogo
&bull; Riferimenti normativi applicabili

RIFERIMENTI NORMATIVI
L&rsquo;intervento descritto appare in violazione di:
&bull; Art. 9 della Costituzione (tutela dell&rsquo;ambiente e della biodiversit&agrave;)
&bull; D.M. 10 marzo 2020 &mdash; Criteri Ambientali Minimi, che vieta espressamente capitozzature, cimature e potature drastiche negli appalti pubblici
&bull; Art. 635 del Codice Penale (danneggiamento di beni pubblici)
&bull; Regolamento comunale del verde urbano (ove applicabile)

RICHIESTE
Si chiede pertanto a codesto Ente di:
1. Effettuare un sopralluogo presso il sito indicato
2. Accertare le responsabilit&agrave; dell&rsquo;intervento
3. Adottare i provvedimenti necessari a tutela del patrimonio arboreo
4. Valutare l&rsquo;applicazione delle sanzioni previste dalla normativa vigente
5. Comunicare al/alla sottoscritto/a l&rsquo;esito degli accertamenti

Ai sensi della Legge 241/1990, si chiede riscontro entro 30 giorni dal ricevimento della presente.

In fede,
[NOME COGNOME]
[EMAIL / TELEFONO]
[LUOGO], [DATA]</div>
                        <button class="template-card__copy-btn" data-call="copiaTemplate" data-args="[&quot;corpo-comune&quot;, &quot;$this&quot;]">Copia testo</button>
                    </div>
                </div>
            </div>
            
            <div class="template-card" id="template-sovrintendenza">
                <div class="template-card__header template-card__header--dark">
                    <div class="template-card__badge">Tutela paesaggistica</div>
                    <h2>Segnalazione alla Sovrintendenza</h2>
                    <p>La Sovrintendenza interviene se l&rsquo;albero si trova in area vincolata paesaggisticamente (D.Lgs. 42/2004).</p>
                </div>
                <div class="template-card__body">
                    <div class="template-card__field">
                        <label>Oggetto:</label>
                        <div class="template-card__copyable" id="oggetto-sovrintendenza">Segnalazione di danno al patrimonio arboreo in area sottoposta a vincolo paesaggistico &mdash; [INDIRIZZO] &mdash; Token [LINFA-XXXX-XXXXX]</div>
                        <button class="template-card__copy-btn" data-call="copiaTemplate" data-args="[&quot;oggetto-sovrintendenza&quot;, &quot;$this&quot;]">Copia</button>
                    </div>
                    <div class="template-card__field">
                        <label>Corpo del messaggio:</label>
<div class="template-card__copyable template-card__copyable--body" id="corpo-sovrintendenza" tabindex="0" role="region" aria-label="Testo del messaggio">Spett.le Soprintendenza [NOME SOPRINTENDENZA],

con la presente, il/la sottoscritto/a [NOME COGNOME], residente in [INDIRIZZO RESIDENZA], C.F. [CODICE FISCALE], segnala un intervento che appare lesivo del patrimonio arboreo e paesaggistico.

OGGETTO DELLA SEGNALAZIONE
In data [DATA], presso [INDIRIZZO DEL DANNO] nel Comune di [COMUNE] ([PROVINCIA]), ho riscontrato un intervento di [capitozzatura / taglio abusivo / danneggiamento] a carico di [numero e specie degli alberi] in area che risulta [sottoposta a vincolo paesaggistico ai sensi dell&rsquo;art. 142 del D.Lgs. 42/2004 / censita come area di interesse paesaggistico].

DESCRIZIONE DEL DANNO
[Descrivere brevemente ci&ograve; che si &egrave; osservato]

DOCUMENTAZIONE ALLEGATA
Si allega il dossier generato dalla piattaforma civica LINFA (token: [LINFA-XXXX-XXXXX]) contenente documentazione fotografica georeferenziata, coordinate GPS e riferimenti normativi.

RIFERIMENTI NORMATIVI
&bull; D.Lgs. 42/2004, art. 181 &mdash; Intervento senza autorizzazione in area vincolata (arresto fino a 2 anni e ammenda da 30.986 a 103.290&euro;)
&bull; D.Lgs. 42/2004, art. 142 &mdash; Aree tutelate per legge
&bull; L. 10/2013 &mdash; Tutela alberi monumentali (sanzione da 5.000 a 100.000&euro;)

RICHIESTE
Si chiede a codesta Soprintendenza di:
1. Verificare se l&rsquo;area &egrave; sottoposta a vincolo paesaggistico
2. Accertare se l&rsquo;intervento &egrave; stato autorizzato
3. Adottare i provvedimenti di competenza
4. Valutare la sussistenza di reati paesaggistici

In fede,
[NOME COGNOME]
[EMAIL / TELEFONO]
[LUOGO], [DATA]</div>
                        <button class="template-card__copy-btn" data-call="copiaTemplate" data-args="[&quot;corpo-sovrintendenza&quot;, &quot;$this&quot;]">Copia testo</button>
                    </div>
                </div>
            </div>
            
            <div class="template-card" id="template-forze">
                <div class="template-card__header template-card__header--blue">
                    <div class="template-card__badge">Denuncia / esposto</div>
                    <h2>Esposto alla Polizia Locale o ai Carabinieri Forestali</h2>
                    <p>Per casi gravi (tagli abusivi, distruzione di alberi monumentali) puoi presentare un esposto formale.</p>
                </div>
                <div class="template-card__body">
                    <div class="template-card__field">
                        <label>Oggetto:</label>
                        <div class="template-card__copyable" id="oggetto-forze">Esposto per danneggiamento del patrimonio arboreo &mdash; Art. 635 C.P. &mdash; [INDIRIZZO]</div>
                        <button class="template-card__copy-btn" data-call="copiaTemplate" data-args="[&quot;oggetto-forze&quot;, &quot;$this&quot;]">Copia</button>
                    </div>
                    <div class="template-card__field">
                        <label>Corpo del messaggio:</label>
<div class="template-card__copyable template-card__copyable--body" id="corpo-forze" tabindex="0" role="region" aria-label="Testo del messaggio">Spett.le Comando [Polizia Locale di COMUNE / Carabinieri Forestali di PROVINCIA],

il/la sottoscritto/a [NOME COGNOME], nato/a a [LUOGO DI NASCITA] il [DATA DI NASCITA], residente in [INDIRIZZO RESIDENZA], C.F. [CODICE FISCALE], presenta il seguente esposto.

FATTI
In data [DATA], alle ore [ORA APPROSSIMATIVA], presso [INDIRIZZO DEL DANNO] nel Comune di [COMUNE] ([PROVINCIA]), il/la sottoscritto/a ha riscontrato quanto segue:

[Descrivere i fatti in modo preciso e cronologico: es. &ldquo;Ho osservato che n. 5 alberi di tiglio situati lungo Via Roma sono stati capitozzati, con rimozione completa della chioma e riduzione a monconi. I tagli, di diametro superiore ai 15 cm, presentano segni evidenti di motosega. Non risultava esposta alcuna ordinanza o autorizzazione comunale.&rdquo;]

[Se si conoscono i responsabili: &ldquo;L&rsquo;intervento &egrave; stato eseguito da operai di [DITTA/SOGGETTO], come risulta da [targhe mezzi, testimoni, etc.].&rdquo;]

QUALIFICAZIONE GIURIDICA
I fatti descritti appaiono configurare le seguenti fattispecie:
&bull; Art. 635 C.P. &mdash; Danneggiamento (distruzione di alberi verdi: reclusione da 6 mesi a 3 anni)
&bull; Art. 635 comma 2 C.P. &mdash; Danneggiamento aggravato (se su bene pubblico, procedibile d&rsquo;ufficio)
&bull; D.M. 10 marzo 2020 (CAM) &mdash; Violazione del divieto di capitozzatura nel verde pubblico
&bull; D.Lgs. 42/2004, art. 181 &mdash; Se in area vincolata paesaggisticamente
&bull; L. 10/2013, art. 7 &mdash; Se trattasi di albero monumentale

DOCUMENTAZIONE
Si allega il dossier generato dalla piattaforma civica LINFA (token: [LINFA-XXXX-XXXXX]) contenente:
&bull; Documentazione fotografica con data e ora
&bull; Coordinate GPS precise (lat: [XX.XXXXX], lng: [XX.XXXXX])
&bull; Riferimenti normativi applicabili

RICHIESTE
Si chiede di voler:
1. Effettuare le verifiche e gli accertamenti del caso
2. Identificare i responsabili dell&rsquo;intervento
3. Procedere secondo quanto previsto dalla legge
4. Comunicare al/alla sottoscritto/a l&rsquo;esito degli accertamenti

Dichiaro di essere disponibile a rendere ulteriori dichiarazioni e a essere sentito/a come persona informata sui fatti.

In fede,
[NOME COGNOME]
[EMAIL / TELEFONO]
[LUOGO], [DATA]

Allegati:
- Dossier LINFA (PDF)
- [Eventuali foto aggiuntive]</div>
                        <button class="template-card__copy-btn" data-call="copiaTemplate" data-args="[&quot;corpo-forze&quot;, &quot;$this&quot;]">Copia testo</button>
                    </div>
                </div>
            </div>
            
            <div class="template-tips">
                <h3>Consigli per una segnalazione efficace</h3>
                <div class="template-tips__grid">
                    <div class="template-tips__item">
                        <strong>Sii preciso/a</strong>
                        <p>Indica data, ora approssimativa, luogo esatto e descrivi oggettivamente ci&ograve; che hai visto. Evita opinioni: attieniti ai fatti.</p>
                    </div>
                    <div class="template-tips__item">
                        <strong>Allega sempre il dossier LINFA</strong>
                        <p>Il PDF contiene foto georeferenziate, coordinate GPS e riferimenti normativi: &egrave; la tua prova documentale.</p>
                    </div>
                    <div class="template-tips__item">
                        <strong>Invia a pi&ugrave; enti contemporaneamente</strong>
                        <p>Metti in copia (CC) tutti gli enti competenti: Comune, Sovrintendenza e, per casi gravi, Carabinieri Forestali.</p>
                    </div>
                    <div class="template-tips__item">
                        <strong>Conserva le ricevute</strong>
                        <p>La PEC genera automaticamente una ricevuta di accettazione e consegna con valore legale. Conservale.</p>
                    </div>
                    <div class="template-tips__item">
                        <strong>Chiedi il riscontro</strong>
                        <p>La Legge 241/1990 prevede che la PA risponda entro 30 giorni. Se non rispondono, puoi sollecitare o segnalare al Difensore Civico.</p>
                    </div>
                    <div class="template-tips__item">
                        <strong>Non hai una PEC?</strong>
                        <p>Puoi attivarne una a basso costo su <a href="https://www.aruba.it/pec.aspx" target="_blank" rel="noopener">Aruba</a> o <a href="https://www.register.it/pec/" target="_blank" rel="noopener">Register.it</a>. In alternativa, invia via email ordinaria (ha meno valore legale).</p>
                    </div>
                </div>
            </div>
            
            <div class="text-center" style="margin-top: 2.5rem; padding-bottom: 1rem;">
                <p style="font-size: 0.92rem; color: var(--bs-gray-700); margin-bottom: 1rem;">Non hai ancora creato il dossier?</p>
                <a href="segnala" class="home-hero__btn" style="font-size: 1rem; padding: 0.85rem 2.5rem;">
                    Crea una segnalazione &rarr;
                </a>
            </div>

        </div>
    </section>

    <?php include __DIR__ . '/includes/cookie-banner.php'; ?>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script nonce="<?= linfa_csp_nonce() ?>">
    function copiaTemplate(id, btn) {
        var el = document.getElementById(id);
        if (!el) return;
        var testo = el.innerText;
        navigator.clipboard.writeText(testo).then(function() {
            var orig = btn.textContent;
            btn.textContent = 'Copiato!';
            btn.classList.add('template-card__copy-btn--success');
            setTimeout(function() {
                btn.textContent = orig;
                btn.classList.remove('template-card__copy-btn--success');
            }, 2000);
        });
    }
    </script>

</body>
</html>
