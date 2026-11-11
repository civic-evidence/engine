<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PlasticPull</title>
    <meta name="description" content="Guida completa per riconoscere discariche abusive, abbandoni di rifiuti e segnalarli ai comuni competenti. Cosa dice la legge italiana e come fare una segnalazione.">
    <meta name="keywords" content="rifiuti abbandonati, discarica abusiva, abbandono rifiuti normativa, legge tutela ambiente Italia, segnalazione rifiuti">
    <link rel="shortcut icon" href="https://plasticpull.it/assets/img/favicon.png" type="image/png">
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/theme.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <?php $currentPage = 'guida'; include __DIR__ . '/includes/navbar.php'; ?>

    <!-- Hero -->
    <section class="hero-compact">
        <div class="container">
            <h1>Come riconoscere i rifiuti abbandonati</h1>
            <p>Clicca su un tipo di rifiuto per scoprire come identificarlo, perch&eacute; &egrave; illegale e come segnalarlo.</p>
        </div>
    </section>

    <!-- Selettore tipo di rifiuto -->
    <section class="guida-interactive">
        <div class="container" style="max-width: 960px;">

            <!-- Tabs -->
            <div class="guida-tabs" id="guidaTabs">
                <button class="guida-tab guida-tab--active" data-target="plastica">
                    <svg class="guida-tab__icon" viewBox="0 0 48 48" width="40" height="40">
                        <rect x="16" y="10" width="16" height="28" rx="4" fill="#0284c7" opacity="0.7"/>
                        <rect x="20" y="6" width="8" height="6" rx="2" fill="#0284c7" opacity="0.5"/>
                        <rect x="18" y="22" width="12" height="2" rx="1" fill="#fff" opacity="0.8"/>
                    </svg>
                    <span>Plastica</span>
                </button>
                <button class="guida-tab" data-target="ingombranti">
                    <svg class="guida-tab__icon" viewBox="0 0 48 48" width="40" height="40">
                        <rect x="10" y="18" width="28" height="18" rx="2" fill="#ea580c" opacity="0.7"/>
                        <rect x="14" y="12" width="20" height="8" rx="1" fill="#ea580c" opacity="0.5"/>
                        <circle cx="18" cy="40" r="3" fill="#6b7280"/>
                        <circle cx="30" cy="40" r="3" fill="#6b7280"/>
                    </svg>
                    <span>Ingombranti</span>
                </button>
                <button class="guida-tab" data-target="pericolosi">
                    <svg class="guida-tab__icon" viewBox="0 0 48 48" width="40" height="40">
                        <path d="M24 8 L40 36 H8 Z" fill="#dc2626" opacity="0.7"/>
                        <text x="24" y="32" text-anchor="middle" fill="#fff" font-size="14" font-weight="bold">!</text>
                    </svg>
                    <span>Pericolosi</span>
                </button>
                <button class="guida-tab" data-target="altri">
                    <svg class="guida-tab__icon" viewBox="0 0 48 48" width="40" height="40">
                        <rect x="8" y="14" width="32" height="22" rx="3" fill="#6b7280" opacity="0.5"/>
                        <rect x="12" y="10" width="24" height="6" rx="2" fill="#6b7280" opacity="0.3"/>
                        <circle cx="24" cy="25" r="5" fill="#f59e0b" opacity="0.7"/>
                        <text x="24" y="29" text-anchor="middle" fill="#fff" font-size="8" font-weight="bold">?</text>
                    </svg>
                    <span>Altri tipi</span>
                </button>
                <button class="guida-tab" data-target="normativa">
                    <svg class="guida-tab__icon" viewBox="0 0 48 48" width="40" height="40">
                        <rect x="12" y="6" width="24" height="36" rx="2" fill="#e5e7eb"/>
                        <rect x="16" y="12" width="16" height="2" rx="1" fill="#6b7280"/>
                        <rect x="16" y="18" width="12" height="2" rx="1" fill="#6b7280"/>
                        <rect x="16" y="24" width="14" height="2" rx="1" fill="#6b7280"/>
                        <rect x="16" y="30" width="10" height="2" rx="1" fill="#6b7280"/>
                        <circle cx="36" cy="36" r="8" fill="#21262C"/>
                        <text x="36" y="40" text-anchor="middle" fill="#fff" font-size="12" font-weight="bold">&sect;</text>
                    </svg>
                    <span>Normativa</span>
                </button>
            </div>

            <!-- Card contenuto dinamico -->
            <div class="guida-card-wrapper">

                <!-- PLASTICA -->
                <div class="guida-card guida-card--visible" id="card-plastica">
                    <div class="guida-card__header guida-card__header--danger">
                        <span class="guida-card__badge">Illegale &mdash; Art. 192 D.Lgs. 152/2006</span>
                        <h2>Rifiuti plastici abbandonati</h2>
                        <p>Sacchetti, bottiglie, imballaggi, contenitori e materiale plastico abbandonati su suolo pubblico o privato.</p>
                    </div>

                    <div class="guida-card__body">
                        <h3>Come riconoscerli</h3>
                        <div class="guida-checklist">
                            <div class="guida-checklist__item">
                                <span class="guida-checklist__bullet guida-checklist__bullet--danger"></span>
                                <div>
                                    <strong>Sacchetti sparsi</strong>
                                    <p>Buste di plastica, sacchi della spazzatura pieni o lacerati, abbandonati lungo strade, argini o aree verdi.</p>
                                </div>
                            </div>
                            <div class="guida-checklist__item">
                                <span class="guida-checklist__bullet guida-checklist__bullet--danger"></span>
                                <div>
                                    <strong>Bottiglie e contenitori</strong>
                                    <p>Bottiglie PET, flaconi di detersivo, taniche, bidoni. Spesso accumulati vicino a cassonetti stracolmi o in aree isolate.</p>
                                </div>
                            </div>
                            <div class="guida-checklist__item">
                                <span class="guida-checklist__bullet guida-checklist__bullet--danger"></span>
                                <div>
                                    <strong>Imballaggi industriali</strong>
                                    <p>Film plastici, polistirolo, reggette, pallet in plastica. Spesso di provenienza commerciale o industriale.</p>
                                </div>
                            </div>
                            <div class="guida-checklist__item">
                                <span class="guida-checklist__bullet guida-checklist__bullet--warning"></span>
                                <div>
                                    <strong>Microplastiche e frammenti</strong>
                                    <p>Frammenti di plastica degradata, polistirolo sbriciolato. Particolarmente dannosi per l'ecosistema e la fauna.</p>
                                </div>
                            </div>
                        </div>

                        <div class="guida-alert guida-alert--danger" style="margin-top:1.5rem;">
                            <strong>Perch&eacute; &egrave; grave</strong>
                            La plastica impiega da 100 a 1000 anni per degradarsi. Nel frattempo contamina suoli, falde acquifere e catene alimentari. L'abbandono &egrave; punito con sanzioni da 300&euro; a 3.000&euro; (Art. 255 D.Lgs. 152/2006).
                        </div>
                    </div>
                </div>

                <!-- INGOMBRANTI -->
                <div class="guida-card" id="card-ingombranti">
                    <div class="guida-card__header guida-card__header--warning">
                        <span class="guida-card__badge guida-card__badge--orange">Da segnalare</span>
                        <h2>Rifiuti ingombranti</h2>
                        <p>Mobili, elettrodomestici, materassi e altri oggetti voluminosi abbandonati fuori dai circuiti di raccolta.</p>
                    </div>

                    <div class="guida-card__body">
                        <h3>Come riconoscerli</h3>
                        <div class="guida-checklist">
                            <div class="guida-checklist__item">
                                <span class="guida-checklist__bullet guida-checklist__bullet--warning"></span>
                                <div>
                                    <strong>Mobili e arredi</strong>
                                    <p>Divani, armadi, sedie, tavoli lasciati accanto ai cassonetti o in aree pubbliche. Spesso derivano da traslochi o ristrutturazioni.</p>
                                </div>
                            </div>
                            <div class="guida-checklist__item">
                                <span class="guida-checklist__bullet guida-checklist__bullet--warning"></span>
                                <div>
                                    <strong>Elettrodomestici (RAEE)</strong>
                                    <p>Frigoriferi, lavatrici, forni, TV. Contengono sostanze pericolose (gas refrigeranti, metalli pesanti) e vanno smaltiti correttamente.</p>
                                </div>
                            </div>
                            <div class="guida-checklist__item">
                                <span class="guida-checklist__bullet guida-checklist__bullet--warning"></span>
                                <div>
                                    <strong>Materassi e imbottiti</strong>
                                    <p>Materassi, cuscini, divani abbandonati. Assorbono acqua piovana e diventano ricettacolo di insetti e roditori.</p>
                                </div>
                            </div>
                            <div class="guida-checklist__item">
                                <span class="guida-checklist__bullet guida-checklist__bullet--danger"></span>
                                <div>
                                    <strong>Pneumatici</strong>
                                    <p>Copertoni usati accumulati in aree isolate. Rischio incendio elevato e habitat per zanzare (rischio sanitario).</p>
                                </div>
                            </div>
                        </div>

                        <div class="guida-alert guida-alert--warning" style="margin-top:1.5rem;">
                            <strong>Ricorda</strong>
                            Tutti i comuni offrono servizio gratuito di ritiro ingombranti a domicilio. L'abbandono &egrave; sempre illegale e sanzionabile.
                        </div>
                    </div>
                </div>

                <!-- PERICOLOSI -->
                <div class="guida-card" id="card-pericolosi">
                    <div class="guida-card__header guida-card__header--danger">
                        <span class="guida-card__badge">Pericoloso &mdash; Reato penale</span>
                        <h2>Rifiuti pericolosi</h2>
                        <p>Sostanze tossiche, infiammabili o nocive abbandonate: amianto, solventi, oli esausti, batterie, rifiuti sanitari.</p>
                    </div>

                    <div class="guida-card__body">
                        <h3>Tipologie principali</h3>
                        <div class="guida-grid">
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#fef2f2"/><path d="M18 8 L30 28 H6 Z" fill="#dc2626" opacity="0.5"/><text x="18" y="25" text-anchor="middle" fill="#dc2626" font-size="10" font-weight="bold">!</text></svg>
                                </div>
                                <h4>Amianto (eternit)</h4>
                                <p>Lastre ondulate, tubazioni, guarnizioni. Estremamente pericoloso se frammentato: fibre cancerogene. Non toccare, segnalare immediatamente.</p>
                            </div>
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#fff7ed"/><rect x="14" y="10" width="8" height="18" rx="2" fill="#ea580c" opacity="0.6"/><rect x="12" y="24" width="12" height="4" rx="1" fill="#ea580c" opacity="0.4"/></svg>
                                </div>
                                <h4>Solventi e vernici</h4>
                                <p>Barattoli di vernice, solventi, diluenti, colle chimiche. Contaminano il suolo e le falde acquifere.</p>
                            </div>
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#f0f9ff"/><circle cx="18" cy="18" r="8" fill="#6b7280" opacity="0.4"/><circle cx="18" cy="18" r="4" fill="#dc2626" opacity="0.5"/></svg>
                                </div>
                                <h4>Oli esausti e batterie</h4>
                                <p>Olio motore, batterie auto, pile. Un litro di olio esausto contamina un milione di litri d'acqua.</p>
                            </div>
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#fef2f2"/><rect x="14" y="12" width="8" height="14" rx="1" fill="#dc2626" opacity="0.4"/><line x1="18" y1="8" x2="18" y2="12" stroke="#dc2626" stroke-width="2"/></svg>
                                </div>
                                <h4>Rifiuti sanitari</h4>
                                <p>Siringhe, garze, medicinali scaduti, contenitori contaminati. Rischio biologico e sanitario.</p>
                            </div>
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#fff7ed"/><rect x="10" y="14" width="16" height="12" rx="1" fill="#8B5E3C" opacity="0.5"/><rect x="12" y="10" width="12" height="6" rx="1" fill="#8B5E3C" opacity="0.3"/></svg>
                                </div>
                                <h4>Rifiuti edili con amianto</h4>
                                <p>Macerie miste con eternit, guaine catramose, materiali isolanti. Richiedono bonifica specializzata.</p>
                            </div>
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#f5f5f4"/><rect x="12" y="14" width="12" height="14" rx="2" fill="#6b7280" opacity="0.4"/><rect x="16" y="8" width="4" height="8" rx="1" fill="#6b7280" opacity="0.3"/></svg>
                                </div>
                                <h4>Apparecchiature elettroniche</h4>
                                <p>Computer, monitor CRT, stampanti. Contengono metalli pesanti (piombo, mercurio, cadmio).</p>
                            </div>
                        </div>

                        <div class="guida-alert guida-alert--danger" style="margin-top:1.5rem;">
                            <strong>Attenzione</strong>
                            In presenza di rifiuti pericolosi, NON toccare e NON avvicinarsi. Fotografa da distanza sicura. L'abbandono di rifiuti pericolosi &egrave; reato penale (Art. 256 D.Lgs. 152/2006): arresto da 3 mesi a 1 anno o ammenda da 2.600&euro; a 26.000&euro;.
                        </div>
                    </div>
                </div>

                <!-- ALTRI TIPI -->
                <div class="guida-card" id="card-altri">
                    <div class="guida-card__header guida-card__header--warning">
                        <span class="guida-card__badge guida-card__badge--orange">Da segnalare</span>
                        <h2>Altri tipi di abbandono</h2>
                        <p>Oltre alle categorie principali, esistono altre forme di abbandono che puoi documentare e segnalare.</p>
                    </div>

                    <div class="guida-card__body">
                        <div class="guida-grid">
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#fef9c3"/><rect x="10" y="16" width="16" height="12" rx="1" fill="#a16207" opacity="0.5"/><rect x="12" y="12" width="12" height="6" rx="1" fill="#a16207" opacity="0.3"/></svg>
                                </div>
                                <h4>Rifiuti edili e inerti</h4>
                                <p>Macerie, cemento, laterizi, mattoni e calcinacci abbandonati in campagna, lungo strade o in terreni incolti.</p>
                            </div>
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#E8F5F8"/><ellipse cx="18" cy="20" rx="10" ry="6" fill="#16a34a" opacity="0.4"/><path d="M14 18 Q18 10 22 18" fill="none" stroke="#16a34a" stroke-width="2"/></svg>
                                </div>
                                <h4>Rifiuti organici</h4>
                                <p>Sfalci di giardino, potature, rifiuti alimentari in grandi quantit&agrave;. Causano odori, attraggono animali e insetti.</p>
                            </div>
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#f3e8ff"/><rect x="12" y="12" width="12" height="16" rx="2" fill="#7c3aed" opacity="0.4"/><rect x="16" y="8" width="4" height="6" rx="1" fill="#7c3aed" opacity="0.3"/><line x1="14" y1="18" x2="22" y2="18" stroke="#7c3aed" stroke-width="1" opacity="0.5"/></svg>
                                </div>
                                <h4>Rifiuti misti</h4>
                                <p>Accumuli eterogenei di materiali diversi: sacchetti, mobili, macerie e plastica mescolati insieme. Tipici delle discariche abusive.</p>
                            </div>
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#f0f9ff"/><circle cx="18" cy="18" r="8" fill="#0284c7" opacity="0.3"/><circle cx="14" cy="16" r="3" fill="#0284c7" opacity="0.4"/><circle cx="22" cy="20" r="3" fill="#0284c7" opacity="0.4"/></svg>
                                </div>
                                <h4>Scarichi abusivi</h4>
                                <p>Liquami, acque reflue, scarichi industriali in corsi d'acqua, fossi o terreni. Inquinamento diretto delle risorse idriche.</p>
                            </div>
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#fff7ed"/><circle cx="18" cy="20" r="8" fill="#1a1a1a" opacity="0.3"/><circle cx="18" cy="20" r="4" fill="#1a1a1a" opacity="0.4"/></svg>
                                </div>
                                <h4>Pneumatici</h4>
                                <p>Copertoni usati accumulati. Alto rischio incendio con emissione di fumi tossici. Habitat per zanzare tigre.</p>
                            </div>
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#fef2f2"/><rect x="12" y="10" width="12" height="20" rx="3" fill="#6b7280" opacity="0.4"/><rect x="10" y="14" width="16" height="3" rx="1" fill="#dc2626" opacity="0.3"/></svg>
                                </div>
                                <h4>Veicoli abbandonati</h4>
                                <p>Auto, moto, furgoni in stato di abbandono. Contengono oli, batterie e fluidi pericolosi che contaminano il suolo.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- NORMATIVA -->
                <div class="guida-card" id="card-normativa">
                    <div class="guida-card__header guida-card__header--dark">
                        <span class="guida-card__badge guida-card__badge--dark">Leggi italiane</span>
                        <h2>Riferimenti normativi</h2>
                        <p>La tutela dell'ambiente dai rifiuti abbandonati &egrave; garantita da un solido quadro normativo, dal Codice dell'Ambiente alle leggi speciali.</p>
                    </div>

                    <div class="guida-card__body">
                        <div class="guida-law-list">

                            <!-- D.Lgs. 152/2006 Art. 192 -->
                            <div class="guida-law">
                                <div class="guida-law__header"><span class="guida-law__badge">D.Lgs. 152/2006</span><h4>Art. 192 &mdash; Divieto di abbandono</h4></div>
                                <blockquote class="guida-law__quote">&laquo;L'abbandono e il deposito incontrollati di rifiuti sul suolo e nel suolo sono vietati. &Egrave; altres&igrave; vietata l'immissione di rifiuti di qualsiasi genere, allo stato solido o liquido, nelle acque superficiali e sotterranee.&raquo;</blockquote>
                                <p>Questa &egrave; la norma cardine che vieta espressamente qualsiasi forma di abbandono di rifiuti. Il sindaco dispone con ordinanza la rimozione e il ripristino ambientale a carico del responsabile.</p>
                            </div>

                            <!-- D.Lgs. 152/2006 Art. 255 -->
                            <div class="guida-law">
                                <div class="guida-law__header"><span class="guida-law__badge">D.Lgs. 152/2006</span><h4>Art. 255 &mdash; Sanzioni amministrative</h4></div>
                                <p>Chiunque abbandona rifiuti &egrave; punito con <strong>sanzione amministrativa pecuniaria da 300&euro; a 3.000&euro;</strong>. Se l'abbandono riguarda rifiuti pericolosi, la sanzione &egrave; aumentata fino al doppio.</p>
                                <p>L'accertamento della violazione pu&ograve; avvenire anche su segnalazione dei cittadini, come quella generata da PlasticPull.</p>
                            </div>

                            <!-- D.Lgs. 152/2006 Art. 256 -->
                            <div class="guida-law">
                                <div class="guida-law__header"><span class="guida-law__badge">D.Lgs. 152/2006</span><h4>Art. 256 &mdash; Sanzioni penali</h4></div>
                                <p>La gestione non autorizzata di rifiuti (raccolta, trasporto, recupero, smaltimento, commercio) &egrave; punita con:</p>
                                <p><strong>Rifiuti non pericolosi:</strong> arresto da 3 mesi a 1 anno o ammenda da 2.600&euro; a 26.000&euro;.</p>
                                <p><strong>Rifiuti pericolosi:</strong> arresto da 6 mesi a 2 anni e ammenda da 2.600&euro; a 26.000&euro;.</p>
                                <p>La realizzazione o gestione di una <strong>discarica abusiva</strong> &egrave; punita con la reclusione da 1 a 3 anni e con la multa da 5.200&euro; a 52.000&euro;.</p>
                            </div>

                            <!-- L. 68/2015 -->
                            <div class="guida-law">
                                <div class="guida-law__header"><span class="guida-law__badge">L. 68/2015</span><h4>Ecoreati &mdash; Delitti contro l'ambiente</h4></div>
                                <p>La legge sugli ecoreati ha introdotto nel codice penale i <strong>delitti contro l'ambiente</strong>, tra cui:</p>
                                <p><strong>Art. 452-bis C.P. (Inquinamento ambientale)</strong> &mdash; Reclusione da 2 a 6 anni e multa da 10.000&euro; a 100.000&euro;.</p>
                                <p><strong>Art. 452-quater C.P. (Disastro ambientale)</strong> &mdash; Reclusione da 5 a 15 anni.</p>
                                <p><strong>Art. 452-terdecies C.P. (Omessa bonifica)</strong> &mdash; Reclusione da 1 a 4 anni e multa da 20.000&euro; a 80.000&euro;.</p>
                            </div>

                            <!-- Art. 674 C.P. -->
                            <div class="guida-law">
                                <div class="guida-law__header"><span class="guida-law__badge">Art. 674 C.P.</span><h4>Getto pericoloso di cose</h4></div>
                                <p>Chiunque getta o versa cose atte a offendere, imbrattare o molestare persone, in un luogo di pubblico transito o in un luogo privato, &egrave; punito con l'<strong>arresto fino a un mese o ammenda fino a 206&euro;</strong>.</p>
                                <p>Applicabile anche all'abbandono di rifiuti in luoghi pubblici o di transito.</p>
                            </div>

                            <!-- D.Lgs. 152/2006 Generale -->
                            <div class="guida-law">
                                <div class="guida-law__header"><span class="guida-law__badge">D.Lgs. 152/2006</span><h4>Codice dell'Ambiente &mdash; Principi generali</h4></div>
                                <p><strong>Art. 178</strong> &mdash; Stabilisce che la gestione dei rifiuti deve avvenire senza pericolo per la salute e l'ambiente, nel rispetto del principio &ldquo;<strong>chi inquina paga</strong>&rdquo;.</p>
                                <p><strong>Art. 191</strong> &mdash; Ordinanze contingibili e urgenti del sindaco in materia di rifiuti per la tutela della salute pubblica e dell'ambiente.</p>
                                <p><strong>Art. 263</strong> &mdash; Competenza degli organi di polizia locale e provinciale per l'accertamento delle violazioni.</p>
                            </div>

                        </div>

                        <!-- Come segnalare -->
                        <div class="guida-alert guida-alert--success" style="margin-top:1.5rem;">
                            <strong>Come segnalare un abbandono</strong><br>
                            <strong>1. PEC (raccomandata digitale)</strong> &mdash; Ha valore legale equivalente a una raccomandata A/R. Con PlasticPull generi il dossier completo e lo invii via PEC al Comune competente.<br>
                            <strong>2. Email ordinaria</strong> &mdash; Non ha valore legale ma attiva il procedimento. Puoi farlo direttamente dalla piattaforma.<br>
                            <strong>3. Esposto alle autorit&agrave;</strong> &mdash; Polizia Locale, Carabinieri, ARPA. Allega il dossier PlasticPull.<br>
                            <strong>4. Segnalazione all'ARPA</strong> &mdash; Per rifiuti pericolosi o scarichi abusivi, contatta l'Agenzia Regionale per la Protezione Ambientale.
                        </div>

                        <div class="guida-alert guida-alert--info">
                            <strong>Regolamenti comunali.</strong>
                            Molti Comuni hanno un regolamento specifico per la gestione dei rifiuti con ulteriori tutele e sanzioni locali. Verifica il regolamento del tuo Comune.
                        </div>
                    </div>
                </div>

            </div>

            <!-- CTA finale -->
            <div class="text-center" style="margin-top: 2.5rem; padding-bottom: 1rem;">
                <p style="font-size: 0.92rem; color: var(--bs-gray-600); margin-bottom: 1rem;">Hai individuato uno di questi abbandoni?</p>
                <a href="segnala" class="home-hero__btn" style="font-size: 1rem; padding: 0.85rem 2.5rem;">
                    Crea una segnalazione &rarr;
                </a>
            </div>

        </div>
    </section>

    <?php include __DIR__ . '/includes/cookie-banner.php'; ?>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script>
    (function() {
        var tabs = document.querySelectorAll('.guida-tab');
        var cards = document.querySelectorAll('.guida-card');

        tabs.forEach(function(tab) {
            tab.addEventListener('click', function() {
                var target = this.getAttribute('data-target');

                // Aggiorna tabs attivo
                tabs.forEach(function(t) { t.classList.remove('guida-tab--active'); });
                this.classList.add('guida-tab--active');

                // Mostra card corrispondente con animazione
                cards.forEach(function(c) {
                    if (c.id === 'card-' + target) {
                        c.classList.add('guida-card--visible');
                        c.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    } else {
                        c.classList.remove('guida-card--visible');
                    }
                });
            });
        });
    })();
    </script>

</body>
</html>
