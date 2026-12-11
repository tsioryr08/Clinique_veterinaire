(function () {
    'use strict';
    document.querySelectorAll('form[data-debounce-search]').forEach(function (form) {
        var input = form.querySelector('[data-debounce-input]');
        if (!input) {
            return;
        }
        var timer;
        input.addEventListener('input', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(function () {
                form.requestSubmit();
            }, 400);
        });
    });

    var toggle = document.querySelector('.nav-toggle');
    var nav = document.getElementById('site-nav');
    if (!toggle || !nav) {
        return;
    }
    toggle.addEventListener('click', function () {
        var isOpen = nav.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    // Confirmation avant envoi, sans gestionnaire inline (compatible CSP sans 'unsafe-inline') :
    // <form class="confirm-submit" data-confirm="...">. Puis, si l'envoi a bien lieu, un
    // retour visuel (bouton désactivé + petit indicateur) pendant l'aller-retour serveur —
    // sert aussi d'anti double-clic.
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || !form.classList) {
            return;
        }
        if (form.classList.contains('confirm-submit')) {
            var message = form.getAttribute('data-confirm') || 'Confirmer ?';
            if (!window.confirm(message)) {
                event.preventDefault();
                return;
            }
        }
        if (form.classList.contains('is-loading')) {
            return; // déjà en cours (ex. double soumission programmatique) : rien à refaire.
        }
        form.classList.add('is-loading');
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
            btn.disabled = true;
        });
    });
})();
