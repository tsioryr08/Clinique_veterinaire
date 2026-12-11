<?php

declare(strict_types=1);

/**
 * English dictionary. Same key set as fr.php (see App\Utils\Translator) —
 * same scope limitation: main/common labels (navigation, footer,
 * preferences), not an exhaustive per-screen translation.
 *
 * @return array<string,string>
 */
return [
    'nav.home' => 'Home',
    'nav.services' => 'Services',
    'nav.about' => 'About',
    'nav.clients' => 'Customers',
    'nav.animals' => 'Animals',
    'nav.catalog' => 'Catalog',
    'nav.orders' => 'Orders',
    'nav.dashboard' => 'Dashboard',
    'nav.accounts' => 'Accounts',
    'nav.trash' => 'Trash',
    'nav.journal' => 'Journal',
    'nav.my_animals' => 'My animals',
    'nav.my_appointments' => 'My appointments',
    'nav.history' => 'History',
    'nav.my_profile' => 'My profile',
    'nav.logout' => 'Log out',
    'nav.login' => 'Log in',
    'nav.book_appointment' => 'Book an appointment',
    'nav.menu' => 'Open the menu',

    'footer.hours_title' => 'Opening hours',
    'footer.contact_title' => 'Contact',

    'prefs.title' => 'My preferences',
    'prefs.language_label' => 'Interface language',
    'prefs.notifications_label' => 'Receive notifications',
    'prefs.notifications_hint' => "Saved for future use: the application does not send notifications yet.",
    'prefs.save' => 'Save',
    'prefs.saved' => 'Preferences saved.',
    'prefs.back_to_profile' => 'Back to profile',
    'prefs.link_from_profile' => 'My preferences (language, notifications)',
];
