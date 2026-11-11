<?php
/**
 * PlasticPull — Navbar condivisa
 * Includi in ogni pagina con: <?php $currentPage = 'home'; include __DIR__ . '/includes/navbar.php'; ?>
 * Valori di $currentPage: home, segnala, mappa, guida
 */
$currentPage = isset($currentPage) ? $currentPage : '';
?>
<nav class="navbar navbar-expand-md pp-navbar">
    <div class="container">
        <a class="navbar-brand text-white pp-logo" href="./">PlasticPull <span class="pp-logo__by">Segnalazioni</span></a>
        <button class="navbar-toggler" type="button" id="ppNavToggler"
                aria-controls="navMain" aria-expanded="false" aria-label="Menu">
            <span class="pp-hamburger" id="ppHamburger">
                <span></span><span></span><span></span>
            </span>
        </button>
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav ms-auto gap-md-2">
                <li class="nav-item"><a class="nav-link text-white fw-medium<?= $currentPage === 'home' ? ' active' : '' ?>" href="./">Home</a></li>
                <li class="nav-item"><a class="nav-link text-white fw-medium<?= $currentPage === 'segnala' ? ' active' : '' ?>" href="segnala">Segnala</a></li>
                <li class="nav-item"><a class="nav-link text-white fw-medium<?= $currentPage === 'mappa' ? ' active' : '' ?>" href="mappa">Mappa</a></li>
                <li class="nav-item"><a class="nav-link text-white fw-medium<?= $currentPage === 'guida' ? ' active' : '' ?>" href="guida">Guida</a></li>
            </ul>
        </div>
    </div>
</nav>
<script>
(function(){
    var toggler = document.getElementById('ppNavToggler');
    var nav = document.getElementById('navMain');
    var hamburger = document.getElementById('ppHamburger');
    if (!toggler || !nav) return;
    toggler.addEventListener('click', function(){
        var open = nav.classList.toggle('show');
        toggler.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (hamburger) hamburger.classList.toggle('open', open);
    });
    nav.querySelectorAll('.nav-link').forEach(function(link){
        link.addEventListener('click', function(){
            nav.classList.remove('show');
            toggler.setAttribute('aria-expanded', 'false');
            if (hamburger) hamburger.classList.remove('open');
        });
    });
})();
</script>
