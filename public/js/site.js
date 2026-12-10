(function () {
    'use strict';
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
    // <form class="confirm-submit" data-confirm="...">.
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (form && form.classList && form.classList.contains('confirm-submit')) {
            var message = form.getAttribute('data-confirm') || 'Confirmer ?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        }
    });
})();
