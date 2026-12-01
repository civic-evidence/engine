<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PlasticPull</title>
    <meta name="description" content="Segnala rifiuti abbandonati sul territorio. Compila il modulo e genera un dossier PDF con token univoco, pronto per l'invio al Comune via PEC.">
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/theme.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <?php $currentPage = 'segnala'; include __DIR__ . '/includes/navbar.php'; ?>

    <!-- Hero compatto -->
    <section class="hero-compact">
        <div class="container">
            <h1>Segnala rifiuti abbandonati</h1>
            <p>Compila il modulo in 3 semplici passaggi. Riceverai un dossier PDF con token univoco, pronto per l'invio al Comune via PEC.</p>
        </div>
    </section>

    <!-- Form multi-step -->
    <section class="py-10">
        <div class="container" style="max-width: 720px;">

            <!-- Stepper -->
            <div class="stepper" id="stepper">
                <div class="stepper__step active" data-step="1">
                    <span class="stepper__circle">1</span>
                    Dati personali
                </div>
                <div class="stepper__step" data-step="2">
                    <span class="stepper__circle">2</span>
                    Luogo e rifiuto
                </div>
                <div class="stepper__step" data-step="3">
                    <span class="stepper__circle">3</span>
                    Foto e invio
                </div>
            </div>

            <!-- Alert feedback -->
            <div id="formAlert" class="alert d-none" role="alert"></div>

            <form id="reportForm" enctype="multipart/form-data" novalidate>
                <div class="card shadow-sm">
                    <div class="card-body p-6">

                        <!-- ==================== STEP 1: Dati anagrafici ==================== -->
                        <div class="form-step active" id="step1">
                            <h2 class="mb-1">Chi sei</h2>
                            <p class="text-muted mb-5">
                                I tuoi dati resteranno riservati: saranno inclusi solo nel dossier PDF privato che scaricherai tu.
                                Non verranno mai resi pubblici.
                            </p>

                            <div class="mb-4">
                                <label for="nome" class="form-label fw-medium">
                                    Nome <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="nome" name="nome" class="form-control" required
                                       placeholder="Il tuo nome" autocomplete="given-name">
                                <div class="invalid-feedback" id="errNome">Inserisci il tuo nome.</div>
                            </div>

                            <div class="mb-4">
                                <label for="cognome" class="form-label fw-medium">
                                    Cognome <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="cognome" name="cognome" class="form-control" required
                                       placeholder="Il tuo cognome" autocomplete="family-name">
                                <div class="invalid-feedback" id="errCognome">Inserisci il tuo cognome.</div>
                            </div>

                            <div class="mb-4">
                                <label for="codice_fiscale" class="form-label fw-medium">
                                    Codice Fiscale <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="codice_fiscale" name="codice_fiscale" class="form-control" required
                                       maxlength="16" placeholder="Es. RSSMRA85M01H501Z" style="text-transform: uppercase;">
                                <div class="invalid-feedback" id="errCF">
                                    Inserisci un Codice Fiscale valido (16 caratteri).
                                </div>
                            </div>

                            <!-- Email opzionale -->
                            <div class="mb-4">
                                <label for="email" class="form-label fw-medium">
                                    Email <span class="text-muted fw-normal">(opzionale)</span>
                                </label>
                                <input type="email" id="email" name="email" class="form-control"
                                       placeholder="La tua email per ricevere il PDF" autocomplete="email">
                                <div class="form-text">
                                    Se inserisci la tua email, riceverai il dossier PDF direttamente nella tua casella di posta.
                                </div>
                                <div class="invalid-feedback" id="errEmail">Inserisci un indirizzo email valido.</div>
                            </div>

                            <!-- Consenso termini (appare solo se email compilata) -->
                            <div class="mb-4" id="termsWrapper" style="display: none;">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="accettoTermini" name="accetto_termini">
                                    <label class="form-check-label" for="accettoTermini">
                                        Accetto che il mio indirizzo email venga utilizzato esclusivamente per l'invio del dossier PDF.
                                        <a href="#" id="termsModalLink" class="fw-medium">Leggi i termini completi</a>
                                    </label>
                                </div>
                                <div class="invalid-feedback d-block" id="errTerms" style="display: none !important;">
                                    Devi accettare i termini per procedere con l'invio email.
                                </div>
                            </div>

                            <div class="d-flex justify-content-end mt-5">
                                <button type="button" class="btn btn-primary btn-lg" data-call="goToStep" data-args="[2]">
                                    Avanti &#8594;
                                </button>
                            </div>
                        </div>

                        <!-- ==================== STEP 2: Luogo e tipo rifiuto ==================== -->
                        <div class="form-step" id="step2">
                            <h2 class="mb-1">Dove e cosa</h2>
                            <p class="text-muted mb-5">Indica dove si trovano i rifiuti e di che tipo si tratta.</p>

                            <div id="geoStatus" class="geo-status geo-status--loading">
                                &#8987; Rilevamento posizione in corso&hellip;
                            </div>

                            <!-- Badge PEC -->
                            <div id="pecBadge" class="geo-status geo-status--success mt-0 mb-3" style="display: none;"></div>

                            <div class="mb-4">
                                <label for="indirizzo" class="form-label fw-medium">
                                    Indirizzo / Localit&agrave; <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="indirizzo" name="indirizzo" class="form-control" required
                                       placeholder="Via, numero civico, citt&agrave;">
                                <div class="form-text" id="geoHint" style="display:none;"></div>
                                <div class="invalid-feedback" id="errIndirizzo">Inserisci l'indirizzo del luogo.</div>
                            </div>

                            <!-- Coordinate nascoste -->
                            <input type="hidden" id="lat" name="lat">
                            <input type="hidden" id="lng" name="lng">

                            <div class="mb-4">
                                <label for="tipo_rifiuto" class="form-label fw-medium">
                                    Tipo di rifiuto <span class="text-danger">*</span>
                                </label>
                                <select id="tipo_rifiuto" name="tipo_rifiuto" class="form-select" required>
                                    <option value="">&mdash; Seleziona &mdash;</option>
                                    <option value="plastica">Rifiuti in plastica</option>
                                    <option value="ingombranti">Rifiuti ingombranti</option>
                                    <option value="edili">Rifiuti edili/inerti</option>
                                    <option value="organici">Rifiuti organici</option>
                                    <option value="pericolosi">Rifiuti pericolosi</option>
                                    <option value="misti">Rifiuti misti</option>
                                    <option value="altro">Altro</option>
                                </select>
                                <div class="invalid-feedback" id="errTipoRifiuto">Seleziona il tipo di rifiuto.</div>
                            </div>

                            <div class="mb-4">
                                <label for="note" class="form-label fw-medium">Note aggiuntive</label>
                                <div class="note-presets mb-2">
                                    <span class="note-presets__label">Aggiungi un dettaglio:</span>
                                    <button type="button" class="note-presets__btn" data-call="aggiungiNota" data-args="[&quot;Cumulo di sacchetti e plastica abbandonati lungo la strada.&quot;]">Plastica abbandonata</button>
                                    <button type="button" class="note-presets__btn" data-call="aggiungiNota" data-args="[&quot;Rifiuti ingombranti (mobili, elettrodomestici) scaricati in area pubblica.&quot;]">Ingombranti</button>
                                    <button type="button" class="note-presets__btn" data-call="aggiungiNota" data-args="[&quot;Materiale edile e calcinacci abbandonati su terreno.&quot;]">Edili</button>
                                    <button type="button" class="note-presets__btn" data-call="aggiungiNota" data-args="[&quot;Rifiuti pericolosi (batterie, vernici, oli) abbandonati in modo improprio.&quot;]">Pericolosi</button>
                                    <button type="button" class="note-presets__btn" data-call="aggiungiNota" data-args="[&quot;Discarica abusiva con accumulo di rifiuti misti.&quot;]">Discarica abusiva</button>
                                </div>
                                <textarea id="note" name="note" class="form-control" rows="3"
                                          placeholder="Descrivi cosa hai osservato: tipo e quantit&agrave; di rifiuti, contesto (area pubblica, terreno abbandonato, ecc.)"></textarea>
                                <div class="form-text">Note e foto sono pubbliche: non inserire nomi di persone, numeri di targa o altri dati di terzi, ed evita di riprendere volti.</div>
                            </div>

                            <div class="d-flex justify-content-between mt-5">
                                <button type="button" class="btn btn-outline-secondary" data-call="goToStep" data-args="[1]">
                                    &#8592; Indietro
                                </button>
                                <button type="button" class="btn btn-primary btn-lg" data-call="goToStep" data-args="[3]">
                                    Avanti &#8594;
                                </button>
                            </div>
                        </div>

                        <!-- ==================== STEP 3: Foto e invio ==================== -->
                        <div class="form-step" id="step3">
                            <h2 class="mb-1">Documenta e invia</h2>
                            <p class="text-muted mb-5">Carica almeno una foto dei rifiuti, controlla il riepilogo e invia la segnalazione.</p>

                            <div class="mb-4">
                                <label class="form-label fw-medium">
                                    Foto dei rifiuti (max 3, JPG/PNG, max 5 MB ciascuna) <span class="text-danger">*</span>
                                </label>

                                <div class="photo-upload-area" id="photoDropArea">
                                    <div class="photo-upload-area__icon">&#128247;</div>
                                    <div class="photo-upload-area__text">
                                        Tocca per scattare una foto o trascina le tue foto<br>
                                        <small class="text-muted">JPG o PNG &mdash; max 5 MB ciascuna</small>
                                    </div>
                                    <input type="file" id="photoInput" name="photos[]" multiple
                                           accept="image/jpeg,image/png;capture=environment" style="display: none;">
                                </div>

                                <div class="photo-previews" id="photoPreviews"></div>
                                <div class="invalid-feedback d-block" id="errPhotos" style="display: none !important;">
                                    Carica almeno una foto.
                                </div>
                            </div>

                            <!-- Riepilogo -->
                            <div class="card bg-soft-primary mb-5">
                                <div class="card-body">
                                    <h3 class="mb-2">Riepilogo segnalazione</h3>
                                    <div id="riepilogo" class="mb-0" style="font-size: 0.85rem; line-height: 1.7;"></div>
                                </div>
                            </div>

                            <!-- Info post-invio -->
                            <div class="alert alert-info mb-5" style="font-size: 0.85rem;">
                                Dopo l'invio riceverai un <strong>dossier PDF privato</strong> con un <strong>token univoco</strong>.
                                La segnalazione comparir&agrave; immediatamente sulla mappa pubblica.
                            </div>

                            <?php require_once __DIR__ . '/includes/captcha.php'; if (captcha_enabled()): ?>
                            <div class=\"mb-4 d-flex justify-content-center\">
                                <?= captcha_widget() ?>
                            </div>
                            <div class="invalid-feedback d-block text-center" id="errCaptcha" style="display: none !important;">
                                Completa la verifica anti-spam prima di inviare.
                            </div>
                            <?php endif; ?>

                            <div class="d-flex flex-column flex-sm-row justify-content-between gap-3">
                                <button type="button" class="btn btn-outline-secondary" data-call="goToStep" data-args="[2]">
                                    &#8592; Indietro
                                </button>
                                <button type="submit" class="btn btn-primary btn-lg flex-grow-1" id="btnSubmit">
                                    Invia segnalazione
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            </form>

            <!-- Blocco successo (popolato da app.js) -->
            <div id="successBox" style="display: none;"></div>

        </div>
    </section>

    <!-- Overlay caricamento -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-overlay__content">
            <div class="pp-loader">
                <div class="pp-loader__leaf"></div>
                <div class="pp-loader__leaf"></div>
                <div class="pp-loader__leaf"></div>
            </div>
            <p class="text-white mt-4 mb-0 loading-text" style="font-size: 0.9rem;">Generazione del dossier in corso&hellip;</p>
        </div>
    </div>

    <!-- Modal termini email -->
    <div class="pp-modal" id="termsModal">
        <div class="pp-modal__backdrop" data-call="chiudiModalTermini"></div>
        <div class="pp-modal__content">
            <div class="pp-modal__header">
                <h3>Informativa sull'uso dell'email</h3>
                <button type="button" class="pp-modal__close" data-call="chiudiModalTermini">&times;</button>
            </div>
            <div class="pp-modal__body">
                <p>Fornendo il tuo indirizzo email, acconsenti a quanto segue:</p>
                <p><strong>Finalit&agrave; esclusiva:</strong> il tuo indirizzo email verr&agrave; utilizzato unicamente
                   per inviarti il dossier PDF relativo alla segnalazione che stai compilando.</p>
                <p><strong>Nessun uso commerciale:</strong> il tuo indirizzo non verr&agrave; utilizzato per newsletter,
                   comunicazioni promozionali o ceduto a terze parti.</p>
                <p><strong>Conservazione:</strong> l'indirizzo email verr&agrave; conservato nel database della piattaforma
                   al solo fine di poter certificare l'avvenuto invio del dossier.</p>
                <p><strong>Cancellazione:</strong> puoi richiedere la cancellazione del tuo indirizzo email in qualsiasi momento
                   scrivendo a <a href="mailto:<?= htmlspecialchars(CONTACT_EMAIL) ?>"><?= htmlspecialchars(CONTACT_EMAIL) ?></a>.</p>
                <p><strong>Titolare del trattamento:</strong> Piantando Societ&agrave; Benefit / PlasticPull.</p>
            </div>
            <div class="pp-modal__footer">
                <button type="button" class="btn btn-primary" data-call="accettaTermini">Ho capito, accetto</button>
                <button type="button" class="btn btn-outline-secondary" data-call="chiudiModalTermini">Chiudi</button>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/includes/cookie-banner.php'; ?>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <?php require __DIR__ . '/includes/client-config.php'; ?>
    <script src="app.js"></script>
</body>
</html>
