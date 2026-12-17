(function () {
    'use strict';
    var $ = function (s, c) { return (c || document).querySelector(s); };
    var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
    var el = function (tag, cls, text) {
        var e = document.createElement(tag);
        if (cls) { e.className = cls; }
        if (text !== undefined) { e.textContent = text; }
        return e;
    };
    var shell = $('.shell');

    /* ---------- thème ---------- */
    function theme(t) {
        document.documentElement.dataset.theme = t;
        try { localStorage.setItem('avi-theme', t); } catch (e) { /* stockage indisponible */ }
        document.dispatchEvent(new CustomEvent('theme'));
    }

    /* ---------- menus déroulants ---------- */
    var pop = null, popBtn = null;
    function fermerMenu() {
        if (!pop) { return; }
        pop.hidden = true;
        popBtn.setAttribute('aria-expanded', 'false');
        pop = popBtn = null;
    }
    function ouvrirMenu(btn) {
        var cible = document.getElementById(btn.dataset.menu);
        var deja = pop === cible;
        fermerMenu();
        if (!cible || deja) { return; }
        pop = cible;
        popBtn = btn;
        pop.hidden = false;
        btn.setAttribute('aria-expanded', 'true');
        var b = btn.getBoundingClientRect();
        var haut = b.bottom + 4;
        if (haut + pop.offsetHeight > window.innerHeight - 8) { haut = b.top - pop.offsetHeight - 4; }
        pop.style.top = haut + 'px';
        pop.style.left = Math.max(8, b.right - pop.offsetWidth) + 'px';
    }

    /* ---------- confirmation ---------- */
    var modale = null, retour = null;
    function fermerModale() {
        if (modale) { modale.remove(); modale = null; if (retour) { retour.focus(); } }
    }
    function confirmer(form, bouton) {
        fermerMenu();
        var danger = form.dataset.danger !== undefined;
        retour = bouton;
        modale = el('div', 'ov');
        var boite = el('div', 'modal');
        boite.setAttribute('role', 'dialog');
        boite.setAttribute('aria-modal', 'true');
        var corps = el('div', 'b'), texte = el('div'), actions = el('div', 'a');
        var icone = el('span', 'g' + (danger ? ' ko' : ''), danger ? '!' : '✓');
        var titre = el('h3', '', form.dataset.confirm);
        titre.id = 'titre-modale';
        boite.setAttribute('aria-labelledby', titre.id);
        texte.append(titre, el('p', '', form.dataset.message || ''));
        corps.append(icone, texte);
        var non = el('button', 'btn', form.dataset.non || 'Annuler');
        var oui = el('button', 'btn ' + (danger ? 'ds' : 'pr'), form.dataset.oui || 'Confirmer');
        non.type = oui.type = 'button';
        non.addEventListener('click', fermerModale);
        oui.addEventListener('click', function () {
            form.dataset.ok = '1';
            fermerModale();
            form.requestSubmit();
        });
        actions.append(non, oui);
        boite.append(corps, actions);
        modale.append(boite);
        modale.addEventListener('click', function (e) { if (e.target === modale) { fermerModale(); } });
        document.body.append(modale);
        non.focus();
    }

    /* ---------- envoi des formulaires ---------- */
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form.dataset.confirm && !form.dataset.ok) {
            e.preventDefault();
            confirmer(form, e.submitter);
            return;
        }
        if (form.method.toLowerCase() !== 'post') { return; }
        if (form.dataset.envoi) { e.preventDefault(); return; }
        form.dataset.envoi = '1';
        if (e.submitter) { e.submitter.setAttribute('aria-busy', 'true'); }
    });
    window.addEventListener('pageshow', function () {
        $$('form[data-envoi]').forEach(function (f) { delete f.dataset.envoi; delete f.dataset.ok; });
        $$('[aria-busy]').forEach(function (b) { b.removeAttribute('aria-busy'); });
    });

    /* ---------- clics et clavier ---------- */
    document.addEventListener('click', function (e) {
        var t = e.target;
        var menu = t.closest('[data-menu]');
        if (menu) { ouvrirMenu(menu); return; }
        if (t.closest('[data-theme-toggle]')) {
            theme(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark');
            fermerMenu();
            return;
        }
        if (pop && !pop.contains(t)) { fermerMenu(); }
        if (t.closest('[data-ouvrir-nav]') && shell) { shell.classList.add('open'); }
        if (t.closest('.scrim') && shell) { shell.classList.remove('open'); }
        var fichier = t.closest('[data-fichier]');
        if (fichier) { document.getElementById(fichier.dataset.fichier).click(); }
        var fermer = t.closest('[data-fermer]');
        if (fermer) { fermer.parentNode.remove(); }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') { return; }
        fermerMenu();
        fermerModale();
        if (shell) { shell.classList.remove('open'); }
    });
    var principal = $('.main');
    if (principal) { principal.addEventListener('scroll', fermerMenu); }

    /* ---------- filtres et champs à envoi automatique ---------- */
    document.addEventListener('change', function (e) {
        var champ = e.target;
        if (champ.matches('.filters select, .filters input[type=checkbox], [data-auto]')) {
            champ.form.requestSubmit();
        }
        if (champ.matches('.filters input[type=date]') && champ.value) { champ.form.requestSubmit(); }
    });

    /* ---------- tableaux transformés en fiches sur mobile ---------- */
    $$('table.rs').forEach(function (table) {
        var titres = $$('thead th', table).map(function (th) { return th.textContent.replace(/[↑↓]/g, '').trim(); });
        $$('tbody tr', table).forEach(function (tr) {
            if (tr.cells.length !== titres.length) { return; }
            Array.prototype.forEach.call(tr.cells, function (td, i) { td.dataset.l = titres[i]; });
        });
    });

    /* ---------- notifications ---------- */
    $$('.toast[data-auto-fermeture]').forEach(function (t) {
        setTimeout(function () { t.style.opacity = '0'; setTimeout(function () { t.remove(); }, 400); }, 5000);
    });

    /* ---------- fiche de la bande choisie (saisies terrain) ---------- */
    var choix = $('[data-choix-bande]');
    if (choix) {
        var montrer = function () {
            var trouve = false;
            $$('[data-bande]').forEach(function (f) {
                f.hidden = f.dataset.bande !== choix.value;
                trouve = trouve || !f.hidden;
            });
            var vide = $('[data-bande-vide]');
            if (vide) { vide.hidden = trouve; }
        };
        choix.addEventListener('change', montrer);
        montrer();
    }

    /* ---------- catégories selon le type d'opération ---------- */
    var type = $('[data-categories]');
    if (type) {
        var options = JSON.parse(type.dataset.categories);
        var cat = document.getElementById(type.dataset.cible);
        var remplir = function () {
            var courant = cat.value;
            cat.innerHTML = '';
            Object.keys(options[type.value]).forEach(function (v) {
                cat.add(new Option(options[type.value][v], v, false, v === courant));
            });
        };
        type.addEventListener('change', remplir);
        remplir();
    }

    /* ---------- courbe de croissance ---------- */
    var graphe = $('.gchart');
    if (graphe) {
        var courbe = JSON.parse(graphe.dataset.courbe);
        var reels = JSON.parse(graphe.dataset.reels);
        var ns = 'http://www.w3.org/2000/svg';
        var dessiner = function () {
            var w = Math.round(graphe.clientWidth);
            if (!w) { return; }
            var H = 220, g = 40, d = 10, h = 10, bas = 38;
            var tousAges = courbe.ages.concat(reels.map(function (p) { return p.age; }));
            var tousPoids = courbe.poids.concat(reels.map(function (p) { return p.reel; }));
            var ageMax = Math.ceil(Math.max.apply(null, tousAges.concat([7])) / 7) * 7;
            var poidsMax = Math.max(1, Math.ceil(Math.max.apply(null, tousPoids)));
            var x = function (a) { return g + a / ageMax * (w - g - d); };
            var y = function (p) { return H - bas - p / poidsMax * (H - h - bas); };
            var noeud = function (nom, attrs, texte) {
                var n = document.createElementNS(ns, nom);
                Object.keys(attrs).forEach(function (k) { n.setAttribute(k, attrs[k]); });
                if (texte !== undefined) { n.textContent = texte; }
                return n;
            };
            var svg = noeud('svg', { width: w, height: H, role: 'img', 'aria-label': 'Courbe de croissance, poids réel et prévu' });
            for (var i = 0; i <= poidsMax; i++) {
                svg.append(noeud('line', { x1: g, x2: w - d, y1: y(i), y2: y(i), stroke: i ? 'var(--chart-grid)' : 'var(--border-strong)' }));
                svg.append(noeud('text', { x: g - 8, y: y(i) + 4, 'font-size': 11, fill: 'var(--text-3)', 'text-anchor': 'end' }, i + ' kg'));
            }
            for (var a = 0; a <= ageMax; a += 7) {
                svg.append(noeud('text', { x: x(a), y: H - bas + 17, 'font-size': 11, fill: 'var(--text-3)', 'text-anchor': 'middle' }, a));
            }
            svg.append(noeud('text', { x: (w + g) / 2, y: H - 3, 'font-size': 11, fill: 'var(--text-3)', 'text-anchor': 'middle' }, 'Âge (jours)'));
            svg.append(noeud('polyline', {
                fill: 'none', stroke: 'var(--chart-2)', 'stroke-width': 2, 'stroke-dasharray': '5 4',
                points: courbe.ages.map(function (age, k) { return x(age) + ',' + y(courbe.poids[k]); }).join(' ')
            }));
            svg.append(noeud('polyline', {
                fill: 'none', stroke: 'var(--chart-1)', 'stroke-width': 2,
                points: reels.map(function (p) { return x(p.age) + ',' + y(p.reel); }).join(' ')
            }));
            var tip = el('div', 'tip');
            var kg = function (v) { return v.toFixed(3).replace('.', ',') + ' kg'; };
            reels.forEach(function (p) {
                var c = noeud('circle', { cx: x(p.age), cy: y(p.reel), r: 4.5, fill: 'var(--chart-1)', stroke: 'var(--surface)', 'stroke-width': 2 });
                c.addEventListener('pointerenter', function () {
                    tip.innerHTML = '';
                    tip.append(el('b', '', 'Jour ' + p.age), el('br'), document.createTextNode('Réel : ' + kg(p.reel)));
                    if (p.predit !== null) { tip.append(el('br'), document.createTextNode('Prévu : ' + kg(p.predit))); }
                    tip.style.display = 'block';
                    tip.style.left = Math.min(Math.max(0, x(p.age) - 65), w - 135) + 'px';
                    tip.style.top = Math.max(0, y(p.reel) - 76) + 'px';
                });
                c.addEventListener('pointerleave', function () { tip.style.display = 'none'; });
                svg.append(c);
            });
            graphe.innerHTML = '';
            graphe.append(svg, tip);
        };
        if (window.ResizeObserver) { new ResizeObserver(dessiner).observe(graphe); } else { dessiner(); }
    }
})();
