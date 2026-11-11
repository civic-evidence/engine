<?php
/**
 * LINFA — Navbar condivisa
 * Includi in ogni pagina con: <?php $currentPage = 'home'; include __DIR__ . '/includes/navbar.php'; ?>
 * Valori di $currentPage: home, segnala, mappa, luoghi, guida, cosa-scrivere, riferimenti, comune
 */
$currentPage = isset($currentPage) ? $currentPage : '';
?>
<nav class="navbar navbar-expand-md linfa-navbar">
    <div class="container">
        <a class="navbar-brand text-white linfa-logo" href="./">LINFA <span class="linfa-logo__by">by Piantando</span></a>
        <button class="navbar-toggler" type="button" id="linfaNavToggler"
                aria-controls="navMain" aria-expanded="false" aria-label="Menu">
            <span class="linfa-hamburger" id="linfaHamburger">
                <span></span><span></span><span></span>
            </span>
        </button>
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav ms-auto gap-md-2">
                <li class="nav-item"><a class="nav-link text-white fw-medium<?= $currentPage === 'home' ? ' active' : '' ?>" href="./">Home</a></li>
                <li class="nav-item"><a class="nav-link text-white fw-medium<?= $currentPage === 'segnala' ? ' active' : '' ?>" href="segnala">Segnala</a></li>
                <li class="nav-item"><a class="nav-link text-white fw-medium<?= $currentPage === 'mappa' ? ' active' : '' ?>" href="mappa">Mappa</a></li>
                <li class="nav-item"><a class="nav-link text-white fw-medium<?= $currentPage === 'luoghi' ? ' active' : '' ?>" href="taglio-alberi">Comuni</a></li>
                <li class="nav-item"><a class="nav-link text-white fw-medium<?= $currentPage === 'guida' ? ' active' : '' ?>" href="guida">Guida</a></li>
                <li class="nav-item"><a class="nav-link text-white fw-medium<?= $currentPage === 'cosa-scrivere' ? ' active' : '' ?>" href="cosa-scrivere">Cosa scrivere</a></li>
                <li class="nav-item"><a class="nav-link fw-medium<?= $currentPage === 'comune' ? ' active' : '' ?>" href="comune" style="color: #6fbe95 !important;">Sei un Comune?</a></li>
            </ul>
        </div>
    </div>
</nav>
<script>
(function(){
    var toggler = document.getElementById('linfaNavToggler');
    var nav = document.getElementById('navMain');
    var hamburger = document.getElementById('linfaHamburger');
    if (!toggler || !nav) return;
    toggler.addEventListener('click', function(){
        var open = nav.classList.toggle('show');
        toggler.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (hamburger) hamburger.classList.toggle('open', open);
    });
    // Chiudi menu quando si clicca su un link
    nav.querySelectorAll('.nav-link').forEach(function(link){
        link.addEventListener('click', function(){
            nav.classList.remove('show');
            toggler.setAttribute('aria-expanded', 'false');
            if (hamburger) hamburger.classList.remove('open');
        });
    });
})();
</script>
