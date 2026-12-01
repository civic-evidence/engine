    <!-- Cookie banner -->
    <script src="assets/actions.js"></script>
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
    <script nonce="<?= pp_csp_nonce() ?>">
    function accettaCookie() {
        localStorage.setItem('pp_cookie', 'accepted');
        document.getElementById('cookieBanner').style.display = 'none';
    }
    function rifiutaCookie() {
        localStorage.setItem('pp_cookie', 'rejected');
        document.getElementById('cookieBanner').style.display = 'none';
    }
    (function(){
        var consent = localStorage.getItem('pp_cookie');
        if (consent) {
            document.getElementById('cookieBanner').style.display = 'none';
        }
    })();
    </script>
