<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PlasticPull</title>
    <meta name="description" content="PlasticPull: piattaforma civica gratuita per segnalare abbandoni di rifiuti con valore legale. Genera dossier PDF e invia alle autorità competenti.">
    <meta name="keywords" content="segnalazione rifiuti abbandonati, discarica abusiva, abbandono rifiuti, bonifica, segnalazione ambientale, PEC comune rifiuti">
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/theme.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <?php $currentPage = 'home'; include __DIR__ . '/includes/navbar.php'; ?>

    <!-- Hero semplice -->
    <section class="home-hero"<?= is_file(__DIR__ . '/img/home.png') ? ' style="--hero-image: url(img/home.png)"' : '' ?>>
        <div class="container">
            <p class="home-hero__label">Piattaforma civica per l'ambiente</p>
            <h1 class="home-hero__title">Segnala i rifiuti<br>abbandonati</h1>
            <p class="home-hero__desc">
                PlasticPull genera dossier a partire dalle tue segnalazioni:
                foto, coordinate GPS, riferimenti normativi e indirizzi PEC delle autorit&agrave; competenti.
                Tutto in pochi minuti, gratis.<br>
                <strong>Riprendiamoci il nostro territorio.</strong>
            </p>
            <a href="segnala" class="home-hero__btn">Crea una segnalazione &rarr;</a>
        </div>
    </section>

    <!-- Come funziona (semplice) -->
    <section class="home-info">
        <div class="container">
            <h2 style="text-align: center; margin-bottom: 2rem; font-size: 1.8rem; font-weight: 600;">Come funziona</h2>
            <div class="home-info__grid home-info__grid--3">
                <div class="home-info__item">
                    <strong>1. Fotografa i rifiuti abbandonati</strong>
                    <p>Scatta una foto dal tuo telefono. Il GPS registra la posizione automaticamente.</p>
                </div>
                <div class="home-info__item">
                    <strong>2. Compila il modulo in 2 minuti</strong>
                    <p>Inserisci nome, email e una breve descrizione del tipo di rifiuto. Niente di pi&ugrave;.</p>
                </div>
                <div class="home-info__item">
                    <strong>3. PlasticPull genera il dossier e ti guida nell'invio</strong>
                    <p>Ricevi un PDF privato con token. Ti forniamo gli indirizzi PEC del Comune per l'invio formale.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Il problema -->
    <section class="home-problem">
        <div class="container">
            <div class="home-problem__layout">
                <div class="home-problem__photos">
                    <?php if (is_file(__DIR__ . '/img/foto-1.jpg')): ?><img src="img/foto-1.jpg" alt="Rifiuti abbandonati in un'area urbana"><?php endif; ?>
                    <?php if (is_file(__DIR__ . '/img/foto-2.jpg')): ?><img src="img/foto-2.jpg" alt="Discarica abusiva in zona rurale"><?php endif; ?>
                    <?php if (is_file(__DIR__ . '/img/foto-3.jpg')): ?><img src="img/foto-3.jpg" alt="Rifiuti ingombranti abbandonati in strada"><?php endif; ?>
                </div>
                <div class="home-problem__text">
                    <p>
                        Ogni anno tonnellate di rifiuti vengono abbandonate illegalmente in Italia.
                        La normativa lo vieta, ma senza segnalazioni formali restano impuniti.
                    </p>
                    <a href="guida" class="home-problem__btn">Scopri come documentare un abbandono &rarr;</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Come funziona -->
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
                        <p>PlasticPull genera un PDF con token univoco, coordinate, foto e riferimenti normativi.</p>
                    </div>
                </div>
                <div class="home-steps__item home-steps__item--animated">
                    <span class="home-steps__num">3</span>
                    <div>
                        <strong>Invia via PEC</strong>
                        <p>Ti forniamo le PEC del Comune competente. Invii il dossier con valore di raccomandata.</p>
                    </div>
                </div>
            </div>
            <div class="text-center mt-4">
                <a href="segnala" class="home-steps__link">Invia una segnalazione &rarr;</a>
            </div>
        </div>
    </section>

    <!-- Animazione scroll per Come funziona -->
    <script nonce="<?= pp_csp_nonce() ?>">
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

    <!-- Info -->
    <section class="home-info">
        <div class="container">
            <div class="home-info__grid home-info__grid--3">
                <div class="home-info__item">
                    <strong>Privacy</strong>
                    <p>I tuoi dati personali restano solo nel PDF privato. La mappa pubblica &egrave; anonima.</p>
                </div>
                <div class="home-info__item">
                    <strong>~8.000 enti</strong>
                    <p>Database PEC di comuni italiani, trovati automaticamente via GPS.</p>
                </div>
                <div class="home-info__item">
                    <strong>Valore legale</strong>
                    <p>Riferimenti a D.Lgs. 152/2006, L. 68/2015, Art. 674 C.P. e Codice dell'Ambiente.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal benvenuto -->
    <div class="pp-welcome" id="ppWelcome">
        <div class="pp-welcome__box">
            <button class="pp-welcome__close" data-call="closeWelcome" data-args="[&quot;ppWelcome&quot;, &quot;pp_welcome&quot;]" aria-label="Chiudi">&times;</button>
            <h2>Benvenuto su PlasticPull</h2>
            <p>
                PlasticPull &egrave; una piattaforma civica pensata per i cittadini che vogliono proteggere
                il proprio territorio dai rifiuti abbandonati. Se vedi una discarica abusiva, sacchetti
                in strada o rifiuti pericolosi, puoi documentarli qui in pochi minuti.
            </p>
            <p>
                PlasticPull genera automaticamente un dossier con foto, coordinate GPS, riferimenti normativi
                e gli indirizzi PEC delle autorit&agrave; competenti. Tu lo invii via PEC e la tua
                segnalazione avr&agrave; valore di raccomandata A/R.
            </p>
            <p><strong>Gratuito, anonimo sulla mappa, aperto a tutti.</strong></p>
            <a href="segnala" class="pp-welcome__btn">Crea la tua prima segnalazione &rarr;</a>
        </div>
    </div>
    <script nonce="<?= pp_csp_nonce() ?>">
    (function(){
        if (!sessionStorage.getItem('pp_welcome')) {
            setTimeout(function(){ document.getElementById('ppWelcome').classList.add('active'); }, 1500);
        }
    })();
    </script>

    <?php include __DIR__ . '/includes/cookie-banner.php'; ?>

    <?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
