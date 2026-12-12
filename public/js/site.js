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

// ---------------------------------------------------------------------------
// Bandeau de connectivité : window.addEventListener('online'/'offline', ...)
// + navigator.onLine au chargement (cas où la page est ouverte alors que la
// connexion est déjà coupée). Le bandeau "hors ligne" reste affiché tant que
// la connexion n'est pas revenue ; le message "Connexion rétablie" disparaît
// seul après quelques secondes. IIFE indépendante du reste du fichier : elle
// doit s'exécuter même sur une page qui n'a pas de nav-toggle.
// ---------------------------------------------------------------------------
(function () {
    'use strict';
    var banner = document.getElementById('connectivity-banner');
    var text = document.getElementById('connectivity-banner-text');
    if (!banner || !text) {
        return;
    }
    var restoredTimer;

    function showOffline() {
        window.clearTimeout(restoredTimer);
        banner.classList.remove('is-online');
        text.textContent = 'Connexion perdue, vérifiez votre réseau.';
        banner.hidden = false;
    }

    function showRestored() {
        banner.classList.add('is-online');
        text.textContent = 'Connexion rétablie.';
        banner.hidden = false;
        restoredTimer = window.setTimeout(function () {
            banner.hidden = true;
        }, 4000);
    }

    window.addEventListener('offline', showOffline);
    window.addEventListener('online', showRestored);

    // Page chargée alors que la connexion était déjà coupée (ex. onglet resté
    // ouvert, rechargement pendant une coupure) : pas de message "rétablie"
    // dans ce cas, rien ne vient d'être rétabli.
    if (navigator.onLine === false) {
        showOffline();
    }
})();

// ---------------------------------------------------------------------------
// Brouillon de formulaire dans localStorage : <form data-autosave="cle">.
// Sauvegarde au fur et à mesure (debounce) + juste avant l'envoi ; restaure
// au chargement si un brouillon existe pour la même page (clé = chemin de
// l'URL + identifiant) ; vidé une fois le formulaire soumis AVEC SUCCÈS.
//
// "Avec succès" sans AJAX (ce projet n'utilise que des envois de formulaire
// classiques) : on ne peut pas savoir, au moment de l'évènement submit
// lui-même, si le serveur va accepter ou rejeter l'envoi. On pose donc un
// repère dans sessionStorage juste avant l'envoi, et on ne vide le brouillon
// que si une PROCHAINE page se charge avec ce repère présent :
//   - envoi accepté -> redirection vers une autre page -> le repère y est lu,
//     le brouillon est vidé (comportement demandé) ;
//   - validation refusée -> le serveur réaffiche le MÊME formulaire, déjà
//     pré-rempli avec ce qui a été saisi (motif $old déjà utilisé partout
//     dans ce projet) -> vider le brouillon à ce moment-là ne perd rien,
//     les champs visibles sont déjà la dernière saisie ;
//   - coupure réseau pendant l'envoi -> aucune nouvelle page ne se charge,
//     ce code ne s'exécute jamais, le brouillon reste intact : c'est
//     exactement le cas que l'autosave doit protéger.
// ---------------------------------------------------------------------------
(function () {
    'use strict';
    var PENDING_KEY = 'formDraftPending';

    try {
        var pendingKey = window.sessionStorage.getItem(PENDING_KEY);
        if (pendingKey) {
            window.localStorage.removeItem(pendingKey);
            window.sessionStorage.removeItem(PENDING_KEY);
        }
    } catch (e) {
        // Stockage indisponible (navigation privée, quota, etc.) : rien à nettoyer.
    }

    document.querySelectorAll('form[data-autosave]').forEach(function (form) {
        var draftKey = 'formDraft:' + window.location.pathname + ':' + form.getAttribute('data-autosave');

        try {
            var saved = window.localStorage.getItem(draftKey);
            if (saved) {
                var data = JSON.parse(saved);
                Object.keys(data).forEach(function (name) {
                    var selector = '[name="' + name.replace(/"/g, '\\"') + '"]';
                    if (Array.isArray(data[name])) {
                        // Groupe de cases à cocher de même nom (ex. name="service_ids[]").
                        form.querySelectorAll(selector).forEach(function (box) {
                            box.checked = data[name].indexOf(box.value) !== -1;
                        });
                        return;
                    }
                    var field = form.elements.namedItem(name);
                    if (!field) {
                        return;
                    }
                    var type = field.type; // undefined pour un groupe de radios (plusieurs champs, même nom)
                    if (type === 'hidden' || type === 'file') {
                        return; // jamais le jeton CSRF ; un champ fichier ne peut pas être restauré par JS
                    }
                    if (type === 'checkbox') {
                        field.checked = !!data[name];
                        return;
                    }
                    field.value = data[name]; // marche aussi pour un groupe de radios (coche la bonne valeur)
                });
            }
        } catch (e) {
            // Brouillon corrompu ou stockage indisponible : on repart d'un formulaire vide.
        }

        var save = function () {
            var values = {};
            Array.prototype.forEach.call(form.elements, function (field) {
                if (!field.name || field.disabled) {
                    return;
                }
                var type = field.type;
                if (type === 'hidden' || type === 'file' || type === 'password') {
                    return; // jamais le CSRF, un fichier (non sérialisable) ou un mot de passe
                }
                if (type === 'checkbox') {
                    if (field.name.slice(-2) === '[]') {
                        if (!Array.isArray(values[field.name])) {
                            values[field.name] = [];
                        }
                        if (field.checked) {
                            values[field.name].push(field.value);
                        }
                    } else {
                        values[field.name] = field.checked;
                    }
                    return;
                }
                if (type === 'radio') {
                    if (field.checked) {
                        values[field.name] = field.value;
                    }
                    return;
                }
                values[field.name] = field.value;
            });
            try {
                window.localStorage.setItem(draftKey, JSON.stringify(values));
            } catch (e) {
                // Quota dépassé ou stockage désactivé : pas d'autosave pour cette saisie, sans bloquer l'utilisateur.
            }
        };

        var timer;
        form.addEventListener('input', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(save, 500);
        });

        form.addEventListener('submit', function () {
            save(); // dernière sauvegarde juste avant l'envoi
            try {
                window.sessionStorage.setItem(PENDING_KEY, draftKey);
            } catch (e) {
                // Pas grave : au pire le brouillon ne sera pas nettoyé automatiquement.
            }
        });
    });
})();
