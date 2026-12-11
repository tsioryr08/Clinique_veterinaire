<?php

declare(strict_types=1);

/**
 * Dictionnaire français — langue par défaut (voir App\Utils\Translator).
 *
 * Portée volontairement limitée aux libellés "principaux" et communs à
 * (quasi) toutes les pages — navigation, pied de page, préférences — plutôt
 * qu'une traduction exhaustive de chaque écran, qui dépasserait la demande
 * ("libellés principaux de l'application").
 *
 * @return array<string,string>
 */
return [
    'nav.home' => 'Accueil',
    'nav.services' => 'Services',
    'nav.about' => 'À propos',
    'nav.clients' => 'Clients',
    'nav.animals' => 'Animaux',
    'nav.catalog' => 'Catalogue',
    'nav.orders' => 'Commandes',
    'nav.dashboard' => 'Tableau de bord',
    'nav.accounts' => 'Comptes',
    'nav.trash' => 'Corbeille',
    'nav.journal' => 'Journal',
    'nav.my_animals' => 'Mes animaux',
    'nav.my_appointments' => 'Mes rendez-vous',
    'nav.history' => 'Historique',
    'nav.my_profile' => 'Mon profil',
    'nav.logout' => 'Déconnexion',
    'nav.login' => 'Connexion',
    'nav.book_appointment' => 'Prendre rendez-vous',
    'nav.menu' => 'Ouvrir le menu',

    'footer.hours_title' => 'Horaires',
    'footer.contact_title' => 'Contact',

    'prefs.title' => 'Mes préférences',
    'prefs.language_label' => "Langue de l'interface",
    'prefs.notifications_label' => 'Recevoir les notifications',
    'prefs.notifications_hint' => "Enregistré pour un usage futur : l'application n'envoie pas encore de notifications.",
    'prefs.save' => 'Enregistrer',
    'prefs.saved' => 'Préférences enregistrées.',
    'prefs.back_to_profile' => 'Retour au profil',
    'prefs.link_from_profile' => 'Mes préférences (langue, notifications)',
];
