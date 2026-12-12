(function () {
    var icones = {
        'tableau de bord': 'speedometer2', 'bandes': 'collection', 'alimentation': 'basket',
        'activit': 'clipboard-check', 'mortalit': 'heartbreak', 'pes': 'speedometer',
        'stocks': 'box-seam', 'intrants': 'box-seam', 'alertes': 'bell', 'observations': 'file-earmark-lock',
        'ventes': 'cash-coin', 'finances': 'graph-up-arrow', 'poulaillers': 'house-door',
        'productions': 'egg', 'exploitations': 'buildings', 'utilisateurs': 'people', 'mon exploitation': 'building-gear'
    };
    document.querySelectorAll('.av-sidebar .nav-link').forEach(function (lien) {
        var texte = lien.textContent.trim().toLowerCase();
        var cle = Object.keys(icones).find(function (k) { return texte.indexOf(k) === 0; });
        var i = document.createElement('i');
        i.className = 'bi bi-' + (cle ? icones[cle] : 'dot');
        lien.insertBefore(i, lien.firstChild);
    });

    var barre = document.querySelector('.av-barre .container-fluid');
    if (barre && document.querySelector('.av-sidebar')) {
        var bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.className = 'av-bouton-menu me-2';
        bouton.setAttribute('aria-label', 'Menu');
        bouton.innerHTML = '<i class="bi bi-list"></i>';
        bouton.addEventListener('click', function () { document.body.classList.toggle('menu-ouvert'); });
        barre.insertBefore(bouton, barre.firstChild);
    }

    document.querySelectorAll('.alert-success').forEach(function (a) {
        setTimeout(function () { a.style.transition = 'opacity .6s'; a.style.opacity = '0'; setTimeout(function () { a.remove(); }, 700); }, 5000);
    });
})();