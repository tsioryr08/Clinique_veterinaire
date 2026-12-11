-- Préférences utilisateur : une ligne par utilisateur, créée (ou mise à jour)
-- à la première visite de /profil/preferences (voir
-- ProfilController::savePreferences()). Tant qu'aucune ligne n'existe, les
-- valeurs par défaut ci-dessous s'appliquent (voir Auth::view() et
-- App\Utils\Translator::DEFAULT_LOCALE) : c'est pour ça que locale et
-- notifications_enabled ont un défaut ici aussi, cohérent avec le code PHP.
--
-- locale : la liste ('fr','en') doit rester synchronisée avec
-- App\Utils\Translator::LOCALES (PHP ne peut pas être lu depuis un CHECK SQL).
--
-- notifications_enabled : stocké tel que demandé par la fonctionnalité, mais
-- aucun envoi de notification n'existe encore dans l'application — ce réglage
-- n'a donc aujourd'hui aucun effet observable, il est seulement enregistré et
-- réaffiché. Câbler un vrai envoi (e-mail, in-app...) est hors périmètre ici.
CREATE TABLE user_preferences (
    user_id INTEGER PRIMARY KEY REFERENCES users(id),
    locale TEXT NOT NULL DEFAULT 'fr' CHECK (locale IN ('fr', 'en')),
    notifications_enabled INTEGER NOT NULL DEFAULT 1,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
