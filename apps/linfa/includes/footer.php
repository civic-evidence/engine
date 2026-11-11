    
    <footer class="site-footer">
        <div class="container">
            <p class="site-footer__desc">
                LINFA &egrave; una piattaforma civica gratuita e open-source che permette a ogni cittadino
                di documentare e segnalare danni al patrimonio arboreo urbano alle autorit&agrave; competenti.
            </p>
            <p class="site-footer__contact">Contatti: <a href="mailto:<?= htmlspecialchars(CONTACT_EMAIL) ?>"><?= htmlspecialchars(CONTACT_EMAIL) ?></a></p>
            <p class="site-footer__social">
                <a href="https://www.instagram.com/piantando/" target="_blank" rel="noopener" class="site-footer__ig" aria-label="Seguici su Instagram">
                    <svg class="site-footer__ig-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" xmlns="http://www.w3.org/2000/svg"><defs><radialGradient id="ig" cx="30%" cy="107%" r="150%"><stop offset="0%" stop-color="#fdf497"/><stop offset="5%" stop-color="#fdf497"/><stop offset="45%" stop-color="#fd5949"/><stop offset="60%" stop-color="#d6249f"/><stop offset="90%" stop-color="#285AEB"/></radialGradient></defs><rect x="2" y="2" width="20" height="20" rx="5" stroke="url(#ig)" stroke-width="2"/><circle cx="12" cy="12" r="5" stroke="url(#ig)" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1.5" fill="url(#ig)"/></svg>
                    Seguici su Instagram
                </a>
                <a href="https://t.me/CanaleLinfa" target="_blank" rel="noopener" class="site-footer__tg" aria-label="Resta aggiornato su Telegram">
                    <svg class="site-footer__tg-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#167caf"/><path d="M6.5 12.3l2.1.8 .8 2.6c.1.3.4.3.6.1l1.2-1 2.4 1.8c.4.3.8.1.9-.3l1.6-7.8c.1-.5-.2-.8-.7-.6L6.5 11.5c-.5.2-.5.5 0 .8z" fill="#fff"/></svg>
                    Resta aggiornato
                </a>
            </p>
            <p class="mb-1" style="font-size: 0.7rem;"><a href="termini" style="color: rgba(255,255,255,0.6);">Termini e Condizioni d&rsquo;Uso</a></p>
            <p class="mb-0" style="font-size: 0.65rem;">
                Promossa da <a href="<?= htmlspecialchars(OPERATOR_URL) ?>" target="_blank" rel="noopener"><?= htmlspecialchars(OPERATOR_NAME) ?></a>
            </p>
        </div>
    </footer>
