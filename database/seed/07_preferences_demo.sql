-- Démonstration : Hanta (user_id = 3) a déjà choisi l'anglais et désactivé
-- les notifications, sans passer par le formulaire — pour vérifier que la
-- préférence est bien lue dès la connexion (y compris depuis un autre
-- navigateur), et pas seulement juste après l'avoir enregistrée soi-même.
INSERT INTO user_preferences (user_id, locale, notifications_enabled) VALUES
(3, 'en', 0);
