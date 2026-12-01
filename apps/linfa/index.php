<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/seo.php';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LINFA &mdash; Segnala danni al verde urbano | Capitozzature e tagli abusivi</title>
    <meta name="description" content="LINFA: piattaforma civica gratuita per segnalare tagli abusivi, capitozzature e danni al patrimonio arboreo urbano con valore legale. Genera dossier PDF e invia alle autorità.">
    <meta name="keywords" content="segnalazione taglio alberi, capitozzatura, danni verde urbano, tutela alberi, patrimonio arboreo, segnalazione ambientale, taglio abusivo alberi, PEC comune alberi">
    <?php linfa_seo_head([
        'title'       => 'LINFA — Segnala danni al verde urbano | Capitozzature e tagli abusivi',
        'description' => 'Piattaforma civica gratuita per segnalare tagli abusivi, capitozzature e danni al patrimonio arboreo urbano con valore legale.',
        'url'         => BASE_URL,
        'schema'      => linfa_schema_homepage(),
    ]); ?>
    
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/theme.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <?php $currentPage = 'home'; include __DIR__ . '/includes/navbar.php'; ?>
    
    <section class="home-hero"<?= is_file(__DIR__ . '/img/home.png') ? ' style="--hero-image: url(img/home.png)"' : '' ?>>
        <div class="container">
            <p class="home-hero__label">Piattaforma civica open-source</p>
            <h1 class="home-hero__title">Documenta i danni<br>al verde urbano</h1>
            <p class="home-hero__desc">
                LINFA genera dossier a partire dalle tue segnalazioni:
                foto, coordinate GPS, riferimenti normativi e indirizzi PEC delle autorit&agrave; competenti.
                Tutto in pochi minuti, gratis.<br>
                <strong>Riprendiamoci il nostro verde.</strong>
            </p>
            <a href="segnala" class="home-hero__btn">Crea una segnalazione &rarr;</a>
        </div>
    </section>
    
    <section class="home-info">
        <div class="container">
            <h2 style="text-align: center; margin-bottom: 2rem; font-size: 1.8rem; font-weight: 600;">Come funziona</h2>
            <div class="home-info__grid home-info__grid--3">
                <div class="home-info__item">
                    <strong>1. Fotografa l'albero danneggiato</strong>
                    <p>Scatta una foto dell'albero dal tuo telefono. Il GPS registra la posizione automaticamente.</p>
                </div>
                <div class="home-info__item">
                    <strong>2. Compila il modulo in 2 minuti</strong>
                    <p>Inserisci nome, email e una breve descrizione del danno. Niente di più.</p>
                </div>
                <div class="home-info__item">
                    <strong>3. LINFA genera il dossier e ti guida nell'invio</strong>
                    <p>Ricevi un PDF privato con token. Ti forniamo gli indirizzi PEC del Comune per l'invio formale.</p>
                </div>
            </div>
        </div>
    </section>
    
    <section class="home-problem">
        <div class="container">
            <div class="home-problem__layout">
                <div class="home-problem__photos">
                    <?php if (is_file(__DIR__ . '/img/foto-1.jpg')): ?><img src="img/foto-1.jpg" alt="Operaio su piattaforma che capitozza un albero con motosega"><?php endif; ?>
                    <?php if (is_file(__DIR__ . '/img/foto-2.jpg')): ?><img src="img/foto-2.jpg" alt="Alberi capitozzati lungo un viale a Roma"><?php endif; ?>
                    <?php if (is_file(__DIR__ . '/img/foto-3.jpg')): ?><img src="img/foto-3.jpg" alt="Area urbana con alberi abbattuti e detriti"><?php endif; ?>
                </div>
                <div class="home-problem__text">
                    <p>
                        Ogni anno migliaia di alberi in Italia subiscono capitozzature e tagli non autorizzati.
                        La normativa li vieta, ma senza segnalazioni formali restano impuniti.
                    </p>
                    <a href="guida" class="home-problem__btn">Scopri come riconoscere i danni &rarr;</a>
                </div>
            </div>
        </div>
    </section>
    
    <section class="home-steps">
        <div class="container">
            <h2 class="home-steps__title">Come funziona</h2>
            <div class="home-steps__grid">
                <div class="home-steps__item home-steps__item--animated">
                    <span class="home-steps__num">1</span>
                    <div>
                        <strong>Compila il modulo</strong>
                        <p>Inserisci i dati, il GPS rileva la posizione automaticamente. Aggiungi fino a 3 foto.</p>
                    </div>
                </div>
                <div class="home-steps__item home-steps__item--animated">
                    <span class="home-steps__num">2</span>
                    <div>
                        <strong>Ricevi il dossier</strong>
                        <p>LINFA genera un PDF con token univoco, coordinate, foto e riferimenti normativi.</p>
                    </div>
                </div>
                <div class="home-steps__item home-steps__item--animated">
                    <span class="home-steps__num">3</span>
                    <div>
                        <strong>Invia via PEC</strong>
                        <p>Ti forniamo le PEC di Comune e Sovrintendenza. Invii il dossier con valore di raccomandata.</p>
                    </div>
                </div>
            </div>
            <div class="text-center mt-4">
                <a href="segnala" class="home-steps__link">Invia una segnalazione &rarr;</a>
            </div>
        </div>
    </section>
    
    <script nonce="<?= linfa_csp_nonce() ?>">
    (function() {
        var items = document.querySelectorAll('.home-steps__item--animated');
        if (!items.length || !('IntersectionObserver' in window)) {
            items.forEach(function(el) { el.classList.add('is-visible'); });
            return;
        }
        var observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.2 });
        items.forEach(function(el) { observer.observe(el); });
    })();
    </script>
    
    <section class="home-info">
        <div class="container">
            <div class="home-info__grid home-info__grid--3">
                <div class="home-info__item">
                    <strong>Privacy</strong>
                    <p>I tuoi dati personali restano solo nel PDF privato. La mappa pubblica &egrave; anonima.</p>
                </div>
                <div class="home-info__item">
                    <strong>~8.000 enti</strong>
                    <p>Database PEC di comuni e sovrintendenze italiane, trovati automaticamente via GPS.</p>
                </div>
                <div class="home-info__item">
                    <strong>Valore legale</strong>
                    <p>Riferimenti a Art. 9 Cost., D.Lgs. 42/2004, L. 10/2013 e Codice dell'Ambiente.</p>
                </div>
            </div>
        </div>
    </section>
    
    <div class="linfa-welcome" id="linfaWelcome">
        <div class="linfa-welcome__box">
            <button class="linfa-welcome__close" data-call="closeWelcome" data-args="[&quot;linfaWelcome&quot;, &quot;linfa_welcome&quot;]" aria-label="Chiudi">&times;</button>
            <h2>Benvenuto su LINFA</h2>
            <p>
                LINFA &egrave; una piattaforma civica pensata per i cittadini che vogliono proteggere
                il verde della propria citt&agrave;. Se vedi un albero danneggiato, capitozzato o
                tagliato illegalmente, puoi documentarlo qui in pochi minuti.
            </p>
            <p>
                LINFA genera automaticamente un dossier con foto, coordinate GPS, riferimenti normativi
                e gli indirizzi PEC delle autorit&agrave; competenti. Tu lo invii via PEC e la tua
                segnalazione avr&agrave; valore di raccomandata A/R.
            </p>
            <p><strong>Gratuito, anonimo sulla mappa, aperto a tutti.</strong></p>
            <a href="segnala" class="linfa-welcome__btn">Crea la tua prima segnalazione &rarr;</a>
            <a href="https://t.me/CanaleLinfa" target="_blank" rel="noopener" class="linfa-welcome__tg">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg" style="vertical-align:-3px;margin-right:4px;"><circle cx="12" cy="12" r="10" fill="#167caf"/><path d="M6.5 12.3l2.1.8 .8 2.6c.1.3.4.3.6.1l1.2-1 2.4 1.8c.4.3.8.1.9-.3l1.6-7.8c.1-.5-.2-.8-.7-.6L6.5 11.5c-.5.2-.5.5 0 .8z" fill="#fff"/></svg>
                Resta aggiornato su Telegram
            </a>
        </div>
    </div>
    <script nonce="<?= linfa_csp_nonce() ?>">
    (function(){
        if (!sessionStorage.getItem('linfa_welcome')) {
            setTimeout(function(){ document.getElementById('linfaWelcome').classList.add('active'); }, 1500);
        }
    })();
    </script>
    
    <div class="cookie-banner" id="cookieBanner">
        <div class="cookie-banner__text">
            Questo sito utilizza cookie tecnici.
            <a href="riferimenti">Maggiori info</a>
        </div>
        <div class="cookie-banner__actions">
            <button class="cookie-banner__btn cookie-banner__btn--accept" data-call="accettaCookie">Accetta</button>
            <button class="cookie-banner__btn cookie-banner__btn--reject" data-call="rifiutaCookie">Rifiuta</button>
        </div>
    </div>
    <script nonce="<?= linfa_csp_nonce() ?>">
    function accettaCookie() {
        localStorage.setItem('linfa_cookie', 'accepted');
        document.getElementById('cookieBanner').style.display = 'none';
    }
    function rifiutaCookie() {
        localStorage.setItem('linfa_cookie', 'rejected');
        document.getElementById('cookieBanner').style.display = 'none';
    }
    (function(){
        var consent = localStorage.getItem('linfa_cookie');
        if (consent) {
            document.getElementById('cookieBanner').style.display = 'none';
        }
    })();
    </script>

    <?php include __DIR__ . '/includes/footer.php'; ?>

<script src="assets/actions.js"></script>
</body>
</html>
