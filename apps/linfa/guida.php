<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/seo.php';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cos'è la capitozzatura e come riconoscere i danni agli alberi &mdash; LINFA</title>
    <meta name="description" content="Guida completa per riconoscere capitozzature, tagli abusivi e danni illegali agli alberi urbani. Cosa dice la legge italiana e come fare una segnalazione.">
    <meta name="keywords" content="capitozzatura cos'è, riconoscere danni alberi, taglio abusivo alberi normativa, legge tutela alberi Italia, potatura illegale">
    <?php linfa_seo_head([
        'title'       => "Cos'è la capitozzatura e come riconoscere i danni agli alberi — LINFA",
        'description' => 'Guida completa per riconoscere capitozzature, tagli abusivi e danni illegali agli alberi urbani. Cosa dice la legge italiana e come fare una segnalazione.',
        'url'         => BASE_URL . 'guida',
        'type'        => 'article',
    ]); ?>
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/theme.css">
    <link rel="stylesheet" href="style.css">
    <script type="application/ld+json">
    <?= json_encode(linfa_schema_faq([
        ['q' => "Cos'è la capitozzatura degli alberi?", 'a' => "La capitozzatura è il taglio drastico dei rami principali di un albero, che ne compromette la salute e la stabilità. È considerata una pratica dannosa e spesso illegale ai sensi della normativa italiana."],
        ['q' => 'Come si segnala un taglio abusivo di alberi?', 'a' => "Con LINFA puoi creare una segnalazione in 2 minuti: scatta una foto, compila il modulo e ricevi un dossier PDF con valore legale da inviare via PEC al tuo Comune."],
        ['q' => 'Quali leggi tutelano gli alberi in Italia?', 'a' => "Le principali norme sono: Art. 9 della Costituzione, D.Lgs. 42/2004 (Codice dei Beni Culturali), Legge 10/2013 (verde urbano), D.Lgs. 152/2006 (Codice Ambiente) e Art. 635 del Codice Penale."],
        ['q' => 'La segnalazione LINFA ha valore legale?', 'a' => "Il dossier generato da LINFA contiene tutti gli elementi per una segnalazione formale. Inviandolo via PEC al Comune, ha valore di raccomandata con ricevuta di ritorno ai sensi della legge italiana."],
        ['q' => 'Come riconoscere un danno illegale al verde urbano?', 'a' => "I principali danni illegali includono: capitozzatura (taglio drastico dei rami), abbattimento senza autorizzazione, danneggiamento delle radici durante lavori, e potature eccessive fuori stagione."],
    ]), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_PRETTY_PRINT) ?>
    </script>
</head>
<body>

    <?php $currentPage = 'guida'; include __DIR__ . '/includes/navbar.php'; ?>
    
    <section class="hero-compact">
        <div class="container">
            <h1>Come riconoscere i danni agli alberi</h1>
            <p>Clicca su un tipo di danno per scoprire come identificarlo, perch&eacute; &egrave; illegale e come segnalarlo.</p>
        </div>
    </section>
    
    <section class="guida-interactive">
        <div class="container" style="max-width: 960px;">
            
            <div class="guida-tabs" id="guidaTabs">
                <button class="guida-tab guida-tab--active" data-target="capitozzatura">
                    <svg class="guida-tab__icon" viewBox="0 0 48 48" width="40" height="40">
                        <rect x="20" y="16" width="8" height="24" rx="2" fill="#8B5E3C"/>
                        <rect x="14" y="14" width="20" height="4" rx="2" fill="#d52222" opacity="0.7"/>
                        <line x1="16" y1="16" x2="16" y2="8" stroke="#8B5E3C" stroke-width="3" stroke-linecap="round"/>
                        <line x1="32" y1="16" x2="32" y2="8" stroke="#8B5E3C" stroke-width="3" stroke-linecap="round"/>
                        <line x1="24" y1="14" x2="24" y2="6" stroke="#8B5E3C" stroke-width="3" stroke-linecap="round"/>
                    </svg>
                    <span>Capitozzatura</span>
                </button>
                <button class="guida-tab" data-target="taglio">
                    <svg class="guida-tab__icon" viewBox="0 0 48 48" width="40" height="40">
                        <ellipse cx="24" cy="38" rx="10" ry="3" fill="#a3a3a3" opacity="0.3"/>
                        <rect x="20" y="32" width="8" height="6" rx="1" fill="#8B5E3C"/>
                        <ellipse cx="24" cy="32" rx="6" ry="2" fill="#D4A574"/>
                        <path d="M18 32 L12 20 C10 16 14 14 16 18 L20 28" fill="none" stroke="#d52222" stroke-width="1.5" stroke-dasharray="3 2"/>
                    </svg>
                    <span>Taglio abusivo</span>
                </button>
                <button class="guida-tab" data-target="potatura">
                    <svg class="guida-tab__icon" viewBox="0 0 48 48" width="40" height="40">
                        <rect x="21" y="18" width="6" height="22" rx="2" fill="#8B5E3C"/>
                        <circle cx="24" cy="14" r="12" fill="#11813b" opacity="0.75"/>
                        <circle cx="18" cy="18" r="6" fill="#22c55e" opacity="0.6"/>
                        <circle cx="30" cy="18" r="6" fill="#22c55e" opacity="0.6"/>
                        <circle cx="24" cy="10" r="5" fill="#4ade80" opacity="0.5"/>
                    </svg>
                    <span>Potatura corretta</span>
                </button>
                <button class="guida-tab" data-target="altri">
                    <svg class="guida-tab__icon" viewBox="0 0 48 48" width="40" height="40">
                        <rect x="21" y="18" width="6" height="22" rx="2" fill="#8B5E3C"/>
                        <circle cx="24" cy="14" r="11" fill="#11813b" opacity="0.5"/>
                        <circle cx="24" cy="28" r="3" fill="#f59e0b"/>
                        <path d="M24 23 L24 26" stroke="#f59e0b" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                    <span>Altri danni</span>
                </button>
                <button class="guida-tab" data-target="normativa">
                    <svg class="guida-tab__icon" viewBox="0 0 48 48" width="40" height="40">
                        <rect x="12" y="6" width="24" height="36" rx="2" fill="#e5e7eb"/>
                        <rect x="16" y="12" width="16" height="2" rx="1" fill="#6b7280"/>
                        <rect x="16" y="18" width="12" height="2" rx="1" fill="#6b7280"/>
                        <rect x="16" y="24" width="14" height="2" rx="1" fill="#6b7280"/>
                        <rect x="16" y="30" width="10" height="2" rx="1" fill="#6b7280"/>
                        <circle cx="36" cy="36" r="8" fill="#1a3a2a"/>
                        <text x="36" y="40" text-anchor="middle" fill="#fff" font-size="12" font-weight="bold">&sect;</text>
                    </svg>
                    <span>Normativa</span>
                </button>
            </div>
            
            <div class="guida-card-wrapper">
                
                <div class="guida-card guida-card--visible" id="card-capitozzatura">
                    <div class="guida-card__header guida-card__header--danger">
                        <span class="guida-card__badge">Illegale &mdash; Vietata dal D.M. CAM 2020</span>
                        <h2>Capitozzatura</h2>
                        <p>Taglio drastico e indiscriminato della chioma: vengono amputate le branche principali e la cima, lasciando solo il tronco e monconi spogli.</p>
                    </div>
                    
                    <div class="guida-illustration">
                        <div class="guida-illustration__panel guida-illustration__panel--before">
                            <svg viewBox="0 0 180 220" width="180" height="220">
                                
                                <rect x="80" y="110" width="20" height="90" rx="4" fill="#8B5E3C"/>
                                <ellipse cx="90" cy="80" rx="55" ry="55" fill="#11813b" opacity="0.85"/>
                                <ellipse cx="70" cy="90" rx="30" ry="28" fill="#22c55e" opacity="0.6"/>
                                <ellipse cx="110" cy="90" rx="28" ry="26" fill="#22c55e" opacity="0.6"/>
                                <ellipse cx="90" cy="55" rx="25" ry="22" fill="#4ade80" opacity="0.5"/>
                                
                                <line x1="90" y1="110" x2="55" y2="80" stroke="#8B5E3C" stroke-width="4" stroke-linecap="round"/>
                                <line x1="90" y1="110" x2="125" y2="80" stroke="#8B5E3C" stroke-width="4" stroke-linecap="round"/>
                                <line x1="90" y1="100" x2="90" y2="50" stroke="#8B5E3C" stroke-width="3" stroke-linecap="round"/>
                                
                                <ellipse cx="90" cy="200" rx="50" ry="6" fill="#a3a3a3" opacity="0.15"/>
                            </svg>
                            <span class="guida-illustration__label guida-illustration__label--good">Prima</span>
                        </div>
                        <div class="guida-illustration__arrow">&#10132;</div>
                        <div class="guida-illustration__panel guida-illustration__panel--after">
                            <svg viewBox="0 0 180 220" width="180" height="220">
                                
                                <rect x="80" y="110" width="20" height="90" rx="4" fill="#8B5E3C"/>
                                
                                <line x1="90" y1="110" x2="55" y2="85" stroke="#8B5E3C" stroke-width="5" stroke-linecap="round"/>
                                <line x1="90" y1="110" x2="125" y2="85" stroke="#8B5E3C" stroke-width="5" stroke-linecap="round"/>
                                <line x1="90" y1="100" x2="90" y2="70" stroke="#8B5E3C" stroke-width="4" stroke-linecap="round"/>
                                
                                <circle cx="55" cy="84" r="5" fill="#d52222" opacity="0.7"/>
                                <circle cx="125" cy="84" r="5" fill="#d52222" opacity="0.7"/>
                                <circle cx="90" cy="69" r="5" fill="#d52222" opacity="0.7"/>
                                
                                <line x1="56" y1="82" x2="48" y2="65" stroke="#86efac" stroke-width="1.5"/>
                                <line x1="56" y1="82" x2="60" y2="62" stroke="#86efac" stroke-width="1.5"/>
                                <line x1="56" y1="82" x2="42" y2="70" stroke="#86efac" stroke-width="1.5"/>
                                <line x1="125" y1="82" x2="132" y2="65" stroke="#86efac" stroke-width="1.5"/>
                                <line x1="125" y1="82" x2="120" y2="62" stroke="#86efac" stroke-width="1.5"/>
                                <line x1="90" y1="68" x2="85" y2="52" stroke="#86efac" stroke-width="1.5"/>
                                <line x1="90" y1="68" x2="96" y2="50" stroke="#86efac" stroke-width="1.5"/>
                                
                                <ellipse cx="90" cy="200" rx="50" ry="6" fill="#a3a3a3" opacity="0.15"/>
                            </svg>
                            <span class="guida-illustration__label guida-illustration__label--bad">Dopo</span>
                        </div>
                    </div>

                    <div class="guida-card__body">
                        <h3>Come riconoscerla</h3>
                        <div class="guida-checklist">
                            <div class="guida-checklist__item">
                                <span class="guida-checklist__bullet guida-checklist__bullet--danger"></span>
                                <div><strong>Monconi di grosso diametro</strong> &mdash; Ferite da taglio superiori a 10 cm, non cicatrizzate, con legno esposto.</div>
                            </div>
                            <div class="guida-checklist__item">
                                <span class="guida-checklist__bullet guida-checklist__bullet--danger"></span>
                                <div><strong>Chioma assente o ridotta ad &ldquo;appendiabiti&rdquo;</strong> &mdash; Resta solo il tronco con monconi laterali. La forma naturale &egrave; completamente distrutta.</div>
                            </div>
                            <div class="guida-checklist__item">
                                <span class="guida-checklist__bullet guida-checklist__bullet--danger"></span>
                                <div><strong>Polloni disordinati</strong> &mdash; Dopo qualche mese spuntano ciuffi di rami giovani, sottili e caotici dai monconi. Sono rami deboli e pericolosi.</div>
                            </div>
                            <div class="guida-checklist__item">
                                <span class="guida-checklist__bullet guida-checklist__bullet--danger"></span>
                                <div><strong>Tagli a met&agrave; ramo</strong> &mdash; I tagli corretti avvengono al &ldquo;collare&rdquo; del ramo. Nella capitozzatura i tagli sono a met&agrave; della branca, lasciando lunghi monconi.</div>
                            </div>
                        </div>

                        <div class="guida-alert guida-alert--danger">
                            <strong>Perch&eacute; &egrave; devastante.</strong>
                            Rimuove il 50&ndash;100% della chioma causando &ldquo;fame di zuccheri&rdquo;. Le ferite aperte diventano porte d'ingresso per funghi e parassiti. L'albero si indebolisce e i nuovi rami &mdash; male ancorati &mdash; possono staccarsi e cadere. <em>La capitozzatura &egrave; per sempre</em>.
                        </div>
                    </div>
                </div>
                
                <div class="guida-card" id="card-taglio">
                    <div class="guida-card__header guida-card__header--danger">
                        <span class="guida-card__badge">Reato penale &mdash; Art. 635 C.P. / D.Lgs. 42/2004</span>
                        <h2>Taglio abusivo</h2>
                        <p>Abbattimento non autorizzato di un albero su suolo pubblico, area vincolata o protetto da regolamento comunale.</p>
                    </div>

                    <div class="guida-illustration">
                        <div class="guida-illustration__panel guida-illustration__panel--before">
                            <svg viewBox="0 0 180 220" width="180" height="220">
                                <rect x="80" y="110" width="20" height="90" rx="4" fill="#8B5E3C"/>
                                <ellipse cx="90" cy="80" rx="55" ry="55" fill="#11813b" opacity="0.85"/>
                                <ellipse cx="70" cy="90" rx="30" ry="28" fill="#22c55e" opacity="0.6"/>
                                <ellipse cx="110" cy="90" rx="28" ry="26" fill="#22c55e" opacity="0.6"/>
                                <line x1="90" y1="110" x2="55" y2="80" stroke="#8B5E3C" stroke-width="4" stroke-linecap="round"/>
                                <line x1="90" y1="110" x2="125" y2="80" stroke="#8B5E3C" stroke-width="4" stroke-linecap="round"/>
                                <ellipse cx="90" cy="200" rx="50" ry="6" fill="#a3a3a3" opacity="0.15"/>
                            </svg>
                            <span class="guida-illustration__label guida-illustration__label--good">Prima</span>
                        </div>
                        <div class="guida-illustration__arrow">&#10132;</div>
                        <div class="guida-illustration__panel guida-illustration__panel--after">
                            <svg viewBox="0 0 180 220" width="180" height="220">
                                
                                <rect x="76" y="185" width="28" height="15" rx="3" fill="#8B5E3C"/>
                                <ellipse cx="90" cy="185" rx="16" ry="4" fill="#D4A574"/>
                                
                                <line x1="78" y1="186" x2="102" y2="186" stroke="#a16207" stroke-width="0.5" opacity="0.5"/>
                                <line x1="78" y1="188" x2="102" y2="188" stroke="#a16207" stroke-width="0.5" opacity="0.5"/>
                                
                                <circle cx="70" cy="198" r="1.5" fill="#D4A574" opacity="0.6"/>
                                <circle cx="75" cy="200" r="1" fill="#D4A574" opacity="0.6"/>
                                <circle cx="105" cy="199" r="1.5" fill="#D4A574" opacity="0.6"/>
                                <circle cx="112" cy="197" r="1" fill="#D4A574" opacity="0.6"/>
                                
                                <line x1="75" y1="140" x2="105" y2="170" stroke="#d52222" stroke-width="3" opacity="0.4"/>
                                <line x1="105" y1="140" x2="75" y2="170" stroke="#d52222" stroke-width="3" opacity="0.4"/>
                                <ellipse cx="90" cy="200" rx="50" ry="6" fill="#a3a3a3" opacity="0.15"/>
                            </svg>
                            <span class="guida-illustration__label guida-illustration__label--bad">Dopo</span>
                        </div>
                    </div>

                    <div class="guida-card__body">
                        <h3>Come riconoscerlo</h3>
                        <div class="guida-checklist">
                            <div class="guida-checklist__item">
                                <span class="guida-checklist__bullet guida-checklist__bullet--danger"></span>
                                <div><strong>Ceppaie fresche a livello del suolo</strong> &mdash; Tronco tagliato alla base con segni di motosega visibili e legno chiaro (non annerito).</div>
                            </div>
                            <div class="guida-checklist__item">
                                <span class="guida-checklist__bullet guida-checklist__bullet--danger"></span>
                                <div><strong>Buche vuote dove c'era un albero</strong> &mdash; Su marciapiedi, viali alberati o giardini. Il regolamento comunale spesso prevede l'obbligo di reimpianto.</div>
                            </div>
                            <div class="guida-checklist__item">
                                <span class="guida-checklist__bullet guida-checklist__bullet--danger"></span>
                                <div><strong>Nessuna ordinanza esposta</strong> &mdash; Gli abbattimenti legittimi richiedono autorizzazione comunale, spesso con avviso esposto.</div>
                            </div>
                            <div class="guida-checklist__item">
                                <span class="guida-checklist__bullet guida-checklist__bullet--danger"></span>
                                <div><strong>Detriti e segatura abbandonati</strong> &mdash; Tronchi, rami e segatura lasciati sul posto suggeriscono un intervento frettoloso e non autorizzato.</div>
                            </div>
                        </div>

                        <div class="guida-alert guida-alert--warning">
                            <strong>Anche su suolo privato pu&ograve; essere reato</strong> se l'albero &egrave; in zona vincolata paesaggisticamente (art. 142 D.Lgs. 42/2004), &egrave; censito come monumentale (L. 10/2013, sanzione 5.000&ndash;100.000&euro;), il regolamento comunale lo vieta, o &egrave; soggetto a vincolo idrogeologico.
                        </div>
                    </div>
                </div>
                
                <div class="guida-card" id="card-potatura">
                    <div class="guida-card__header guida-card__header--success">
                        <span class="guida-card__badge guida-card__badge--green">Legale &mdash; Pratica corretta</span>
                        <h2>Potatura corretta</h2>
                        <p>Intervento mirato e selettivo per migliorare la forma della chioma, eliminare rami secchi o pericolosi e favorire la crescita armoniosa.</p>
                    </div>

                    <div class="guida-illustration">
                        <div class="guida-illustration__panel">
                            <svg viewBox="0 0 180 220" width="180" height="220">
                                
                                <rect x="80" y="110" width="20" height="90" rx="4" fill="#8B5E3C"/>
                                <ellipse cx="90" cy="78" rx="50" ry="48" fill="#11813b" opacity="0.8"/>
                                <ellipse cx="72" cy="88" rx="25" ry="22" fill="#22c55e" opacity="0.6"/>
                                <ellipse cx="108" cy="88" rx="23" ry="20" fill="#22c55e" opacity="0.6"/>
                                <ellipse cx="90" cy="56" rx="22" ry="18" fill="#4ade80" opacity="0.5"/>
                                
                                <line x1="90" y1="110" x2="60" y2="85" stroke="#8B5E3C" stroke-width="4" stroke-linecap="round"/>
                                <line x1="90" y1="110" x2="120" y2="85" stroke="#8B5E3C" stroke-width="4" stroke-linecap="round"/>
                                <line x1="90" y1="100" x2="90" y2="55" stroke="#8B5E3C" stroke-width="3" stroke-linecap="round"/>
                                
                                <circle cx="60" cy="85" r="3" fill="#11813b" opacity="0.8"/>
                                
                                <text x="58" y="88" font-size="6" fill="#fff" font-weight="bold">&#10003;</text>
                                <ellipse cx="90" cy="200" rx="50" ry="6" fill="#a3a3a3" opacity="0.15"/>
                            </svg>
                            <span class="guida-illustration__label guida-illustration__label--good">Potatura corretta</span>
                        </div>
                        <div class="guida-illustration__vs">vs</div>
                        <div class="guida-illustration__panel">
                            <svg viewBox="0 0 180 220" width="180" height="220">
                                
                                <rect x="80" y="110" width="20" height="90" rx="4" fill="#8B5E3C"/>
                                <line x1="90" y1="110" x2="55" y2="85" stroke="#8B5E3C" stroke-width="5" stroke-linecap="round"/>
                                <line x1="90" y1="110" x2="125" y2="85" stroke="#8B5E3C" stroke-width="5" stroke-linecap="round"/>
                                <line x1="90" y1="100" x2="90" y2="70" stroke="#8B5E3C" stroke-width="4" stroke-linecap="round"/>
                                <circle cx="55" cy="84" r="5" fill="#d52222" opacity="0.7"/>
                                <circle cx="125" cy="84" r="5" fill="#d52222" opacity="0.7"/>
                                <circle cx="90" cy="69" r="5" fill="#d52222" opacity="0.7"/>
                                <ellipse cx="90" cy="200" rx="50" ry="6" fill="#a3a3a3" opacity="0.15"/>
                            </svg>
                            <span class="guida-illustration__label guida-illustration__label--bad">Capitozzatura</span>
                        </div>
                    </div>

                    <div class="guida-card__body">
                        <div class="guida-comparison">
                            <div class="guida-comparison__col guida-comparison__col--good">
                                <h3>Potatura corretta</h3>
                                <ul>
                                    <li>Tagli piccoli, al collare del ramo</li>
                                    <li>Rimozione max 20&ndash;25% della chioma</li>
                                    <li>Forma naturale mantenuta</li>
                                    <li>Si rimuovono rami secchi, malati o pericolosi</li>
                                    <li>Tagli netti che cicatrizzano bene</li>
                                    <li>Arboricoltori qualificati</li>
                                </ul>
                            </div>
                            <div class="guida-comparison__col guida-comparison__col--bad">
                                <h3>Capitozzatura</h3>
                                <ul>
                                    <li>Tagli grossi, a met&agrave; del ramo</li>
                                    <li>Rimozione 50&ndash;100% della chioma</li>
                                    <li>Forma completamente distrutta</li>
                                    <li>Si tagliano rami sani e vitali</li>
                                    <li>Grandi ferite che non cicatrizzano</li>
                                    <li>Personale non qualificato</li>
                                </ul>
                            </div>
                        </div>

                        <div class="guida-alert guida-alert--info">
                            <strong>Pollarding vs capitozzatura.</strong>
                            La potatura &ldquo;a testa di salice&rdquo; (pollarding) &egrave; una tecnica tradizionale simile ma diversa: viene iniziata sull'albero giovane e ripetuta regolarmente sugli stessi punti. La capitozzatura &egrave; un taglio drastico su alberi maturi mai gestiti cos&igrave;.
                        </div>
                    </div>
                </div>
                
                <div class="guida-card" id="card-altri">
                    <div class="guida-card__header guida-card__header--warning">
                        <span class="guida-card__badge guida-card__badge--orange">Da segnalare</span>
                        <h2>Altri danni al patrimonio arboreo</h2>
                        <p>Oltre alla capitozzatura e al taglio, esistono altre forme di danno che puoi documentare e segnalare.</p>
                    </div>

                    <div class="guida-card__body">
                        <div class="guida-grid">
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#fef2f2"/><path d="M12 28 L12 12 Q18 8 24 12 L24 28" fill="none" stroke="#8B5E3C" stroke-width="2"/><circle cx="18" cy="20" r="4" fill="#d52222" opacity="0.5"/><text x="18" y="23" text-anchor="middle" fill="#d52222" font-size="8" font-weight="bold">&#9888;</text></svg>
                                </div>
                                <h4>Avvelenamento</h4>
                                <p>Erbicidi, sale o acidi alla base. Segni: fogliame ingiallito, corteccia annerita, terreno sterile attorno.</p>
                            </div>
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#fff7ed"/><rect x="14" y="8" width="8" height="22" rx="2" fill="#8B5E3C"/><rect x="14" y="14" width="8" height="6" rx="0" fill="#D4A574" opacity="0.8"/></svg>
                                </div>
                                <h4>Scortecciamento</h4>
                                <p>Corteccia rimossa con mezzi meccanici (escavatori). Grandi porzioni mancanti espongono il legno a infezioni.</p>
                            </div>
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#f0f9ff"/><rect x="15" y="8" width="6" height="14" rx="2" fill="#8B5E3C"/><rect x="6" y="22" width="24" height="6" rx="1" fill="#6b7280" opacity="0.4"/><line x1="10" y1="22" x2="10" y2="28" stroke="#d52222" stroke-width="1" stroke-dasharray="2"/></svg>
                                </div>
                                <h4>Danni alle radici</h4>
                                <p>Scavi, asfaltature o compattamento nella zona radicale. Segni: lavori recenti entro pochi metri dal tronco.</p>
                            </div>
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#fef2f2"/><rect x="15" y="6" width="6" height="24" rx="2" fill="#8B5E3C"/><ellipse cx="18" cy="18" rx="8" ry="1.5" fill="none" stroke="#d52222" stroke-width="2"/></svg>
                                </div>
                                <h4>Cercinatura</h4>
                                <p>Incisione ad anello intorno al tronco che interrompe la linfa. Atto doloso che provoca la morte lenta dell'albero.</p>
                            </div>
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#fff7ed"/><rect x="15" y="12" width="6" height="18" rx="2" fill="#8B5E3C"/><circle cx="18" cy="10" r="7" fill="#11813b" opacity="0.4"/><line x1="12" y1="8" x2="24" y2="14" stroke="#ea580c" stroke-width="2"/></svg>
                                </div>
                                <h4>Potatura selvaggia</h4>
                                <p>Tagli maldestri che rimuovono porzioni eccessive di chioma: strappi, monconi, tagli non al collare.</p>
                            </div>
                            <div class="guida-grid__item">
                                <div class="guida-grid__item-icon">
                                    <svg viewBox="0 0 36 36" width="36" height="36"><circle cx="18" cy="18" r="16" fill="#f5f5f4"/><rect x="15" y="12" width="6" height="18" rx="2" fill="#8B5E3C"/><circle cx="18" cy="10" r="7" fill="#a3a3a3" opacity="0.4"/><line x1="10" y1="16" x2="14" y2="22" stroke="#a3a3a3" stroke-width="2" stroke-linecap="round"/><line x1="22" y1="18" x2="26" y2="14" stroke="#a3a3a3" stroke-width="2" stroke-linecap="round"/></svg>
                                </div>
                                <h4>Abbandono e incuria</h4>
                                <p>Rami secchi pericolanti, piante malate non curate. Segnalabile come omissione di manutenzione.</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="guida-card" id="card-normativa">
                    <div class="guida-card__header guida-card__header--dark">
                        <span class="guida-card__badge guida-card__badge--dark">Leggi italiane</span>
                        <h2>Riferimenti normativi</h2>
                        <p>La tutela del verde urbano in Italia &egrave; garantita da un solido quadro normativo, dalla Costituzione alle leggi speciali.</p>
                    </div>

                    <div class="guida-card__body">
                        <div class="guida-law-list">
                            
                            <div class="guida-law">
                                <div class="guida-law__header"><span class="guida-law__badge">Costituzione</span><h4>Art. 9 (modificato 2022)</h4></div>
                                <blockquote class="guida-law__quote">&laquo;La Repubblica [...] tutela il paesaggio e il patrimonio storico e artistico della Nazione. <strong>Tutela l'ambiente, la biodiversit&agrave; e gli ecosistemi, anche nell'interesse delle future generazioni.</strong>&raquo;</blockquote>
                                <p>Con la riforma costituzionale del 2022 (L. Cost. 1/2022), l'art. 9 eleva la protezione del patrimonio arboreo urbano a rango costituzionale.</p>
                            </div>
                            
                            <div class="guida-law">
                                <div class="guida-law__header"><span class="guida-law__badge">D.Lgs. 42/2004</span><h4>Codice dei Beni Culturali e del Paesaggio</h4></div>
                                <p>Il &ldquo;Codice Urbani&rdquo; disciplina la tutela del patrimonio culturale e del paesaggio. Gli alberi monumentali e le formazioni vegetali di pregio rientrano tra i beni paesaggistici tutelati.</p>
                                <p><strong>Art. 136</strong> &mdash; Individua tra gli immobili e le aree di notevole interesse pubblico le formazioni vegetali significative.</p>
                                <p><strong>Art. 146</strong> &mdash; Obbligo di autorizzazione paesaggistica per qualsiasi intervento che possa alterare lo stato dei luoghi sottoposti a vincolo.</p>
                                <p><strong>Art. 181</strong> &mdash; Chi interviene senza autorizzazione in aree vincolate rischia <strong>arresto fino a 2 anni e ammenda da 30.986 a 103.290&euro;</strong>.</p>
                                <p>Le <strong>Sovrintendenze</strong> sono gli organi del Ministero della Cultura preposti alla vigilanza. Ogni segnalazione LINFA include automaticamente la PEC della Sovrintendenza competente.</p>
                            </div>
                            
                            <div class="guida-law">
                                <div class="guida-law__header"><span class="guida-law__badge">L. 10/2013</span><h4>Norme per lo sviluppo degli spazi verdi urbani</h4></div>
                                <p>La &ldquo;Legge sugli Spazi Verdi&rdquo; &egrave; il riferimento normativo principale per la tutela del verde urbano in Italia.</p>
                                <p><strong>Art. 7</strong> &mdash; Obbligo per i Comuni con pi&ugrave; di 15.000 abitanti di dotarsi di un <strong>censimento del verde urbano</strong> e di un <strong>piano del verde</strong>.</p>
                                <p><strong>Art. 7, c. 2</strong> &mdash; Obbligo di adottare un <strong>regolamento del verde urbano</strong> che disciplini piantumazione, manutenzione e abbattimento.</p>
                                <p><strong>Art. 7, c. 4</strong> &mdash; Istituisce gli <strong>alberi monumentali</strong>. Chi li abbatte o danneggia: <strong>sanzione da 5.000 a 100.000&euro;</strong>.</p>
                            </div>
                            
                            <div class="guida-law">
                                <div class="guida-law__header"><span class="guida-law__badge">D.M. 10/03/2020</span><h4>Criteri Ambientali Minimi (CAM)</h4></div>
                                <p><strong>Vieta esplicitamente capitozzatura, cimatura e potatura drastica</strong> nel verde pubblico. Obbligatorio per tutti gli appalti pubblici di manutenzione del verde.</p>
                            </div>
                            
                            <div class="guida-law">
                                <div class="guida-law__header"><span class="guida-law__badge">Art. 635 C.P.</span><h4>Danneggiamento</h4></div>
                                <blockquote class="guida-law__quote">&laquo;Chiunque distrugge, disperde, deteriora o rende inservibili cose mobili o immobili altrui [...] &egrave; punito con la <strong>reclusione da sei mesi a tre anni</strong>.&raquo;</blockquote>
                                <p>Il taglio abusivo di alberi pubblici configura <strong>danneggiamento aggravato</strong>, perseguibile d'ufficio.</p>
                                <p><strong>Art. 635, c. 2, n. 3</strong> &mdash; La pena &egrave; aggravata quando il fatto &egrave; commesso su cose esistenti in parchi, giardini o aree destinate al pubblico.</p>
                            </div>
                            
                            <div class="guida-law">
                                <div class="guida-law__header"><span class="guida-law__badge">D.Lgs. 152/2006</span><h4>Codice dell'Ambiente</h4></div>
                                <p><strong>Art. 300</strong> &mdash; Introduce il principio del <strong>danno ambientale</strong>: qualsiasi deterioramento significativo delle risorse naturali, inclusa la biodiversit&agrave;.</p>
                                <p><strong>Art. 311</strong> &mdash; Prevede l'azione risarcitoria per il danno ambientale, promossa anche su segnalazione dei cittadini.</p>
                            </div>
                            
                            <div class="guida-law">
                                <div class="guida-law__header"><span class="guida-law__badge">L. 113/1992</span><h4>Un albero per ogni neonato</h4></div>
                                <p>Obbliga i Comuni a piantare un albero per ogni bambino nato o adottato e a comunicare la collocazione ai genitori entro sei mesi dalla nascita.</p>
                            </div>
                        </div>
                        
                        <div class="guida-alert guida-alert--success" style="margin-top:1.5rem;">
                            <strong>Come segnalare un danno</strong><br>
                            <strong>1. PEC (raccomandata digitale)</strong> &mdash; Ha valore legale equivalente a una raccomandata A/R. Con LINFA generi il dossier completo e lo invii via PEC al Comune e alla Sovrintendenza.<br>
                            <strong>2. Email ordinaria</strong> &mdash; Non ha valore legale ma attiva il procedimento. Puoi farlo direttamente dalla piattaforma.<br>
                            <strong>3. Esposto alle autorit&agrave;</strong> &mdash; Polizia Locale, Carabinieri Forestali, Procura della Repubblica. Allega il dossier LINFA.<br>
                            <strong>4. Segnalazione alla Sovrintendenza</strong> &mdash; Per alberi in aree vincolate. LINFA identifica automaticamente la Sovrintendenza competente.
                        </div>

                        <div class="guida-alert guida-alert--info">
                            <strong>Regolamenti comunali.</strong>
                            Molti Comuni hanno un regolamento del verde urbano con ulteriori tutele: autorizzazione per potature/abbattimenti, divieto di capitozzatura, obbligo di reimpianto. Verifica il regolamento del tuo Comune.
                        </div>
                    </div>
                </div>

            </div>
            
            <div class="text-center" style="margin-top: 2.5rem; padding-bottom: 1rem;">
                <p style="font-size: 0.92rem; color: var(--bs-gray-700); margin-bottom: 1rem;">Hai riconosciuto uno di questi danni?</p>
                <a href="segnala" class="home-hero__btn" style="font-size: 1rem; padding: 0.85rem 2.5rem;">
                    Crea una segnalazione &rarr;
                </a>
            </div>

        </div>
    </section>

    <?php include __DIR__ . '/includes/cookie-banner.php'; ?>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script nonce="<?= linfa_csp_nonce() ?>">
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
