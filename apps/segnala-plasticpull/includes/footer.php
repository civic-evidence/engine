    <!-- Footer -->
    <footer class="site-footer">
        <div class="container">
            <p class="site-footer__desc">
                Questa piattaforma &egrave; una piattaforma civica gratuita che permette a ogni cittadino
                di documentare e segnalare la presenza di rifiuti abbandonati sul territorio alle autorit&agrave; comunali competenti.
            </p>
            <p class="site-footer__contact">Contatti: <a href="mailto:<?= htmlspecialchars(CONTACT_EMAIL) ?>"><?= htmlspecialchars(CONTACT_EMAIL) ?></a></p>
            <p class="site-footer__social">
                <a href="https://www.facebook.com/piantando/" target="_blank" rel="noopener" class="site-footer__fb" aria-label="Seguici su Facebook">
                    <svg class="site-footer__social-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" fill="#1877F2"/></svg>
                    Facebook
                </a>
                <a href="https://www.instagram.com/piantando/" target="_blank" rel="noopener" class="site-footer__ig" aria-label="Seguici su Instagram">
                    <svg class="site-footer__social-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" xmlns="http://www.w3.org/2000/svg"><defs><radialGradient id="ig" cx="30%" cy="107%" r="150%"><stop offset="0%" stop-color="#fdf497"/><stop offset="5%" stop-color="#fdf497"/><stop offset="45%" stop-color="#fd5949"/><stop offset="60%" stop-color="#d6249f"/><stop offset="90%" stop-color="#285AEB"/></radialGradient></defs><rect x="2" y="2" width="20" height="20" rx="5" stroke="url(#ig)" stroke-width="2"/><circle cx="12" cy="12" r="5" stroke="url(#ig)" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1.5" fill="url(#ig)"/></svg>
                    Instagram
                </a>
            </p>
            <p class="mb-1" style="font-size: 0.7rem;"><a href="termini" style="color: rgba(202,202,202,0.85);">Termini e Condizioni d&rsquo;Uso</a></p>
            <p class="mb-0" style="font-size: 0.65rem;">
                Un progetto di <a href="https://plasticpull.it" target="_blank" rel="noopener">PlasticPull</a> — promosso da <a href="<?= htmlspecialchars(OPERATOR_URL) ?>" target="_blank" rel="noopener"><?= htmlspecialchars(OPERATOR_NAME) ?></a>
            </p>
        </div>
    </footer>
