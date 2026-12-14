-- Comptes de démonstration (mot de passe : Clinique2026!)
-- Adresses déjà vérifiées (email_verified_at) pour que les scénarios de
-- démonstration existants (créer un animal, etc.) fonctionnent sans étape
-- de vérification supplémentaire.
INSERT INTO users (id, email, password_hash, role, email_verified_at) VALUES
(1, 'admin@clinique.mg',   '$2y$10$J1jDTuEiGgpT7svEHmfaCOaGDKipf5/Ng5OEkkjTEvnwKiJMsrtT6', 'admin',   CURRENT_TIMESTAMP),
(2, 'gestion@clinique.mg', '$2y$10$J1jDTuEiGgpT7svEHmfaCOaGDKipf5/Ng5OEkkjTEvnwKiJMsrtT6', 'manager', CURRENT_TIMESTAMP),
(3, 'hanta@example.mg',    '$2y$10$J1jDTuEiGgpT7svEHmfaCOaGDKipf5/Ng5OEkkjTEvnwKiJMsrtT6', 'user',    CURRENT_TIMESTAMP),
(4, 'mamy@example.mg',     '$2y$10$J1jDTuEiGgpT7svEHmfaCOaGDKipf5/Ng5OEkkjTEvnwKiJMsrtT6', 'user',    CURRENT_TIMESTAMP);

INSERT INTO customers (id, user_id, first_name, last_name, email, phone, address) VALUES
(1, 3,    'Hanta',   'Rakoto',      'hanta@example.mg', '034 11 222 33', 'Antananarivo, Analakely'),
(2, 4,    'Mamy',    'Andria',      'mamy@example.mg',  '032 22 333 44', 'Antananarivo, Ivandry'),
(3, NULL, 'Voahirana','Rasoa',      NULL,               '033 33 444 55', 'Antananarivo, Ankorondrano'),
(4, NULL, 'Fanja',   'Randria',     NULL,               '034 44 555 66', 'Antananarivo, Isoraka'),
(5, NULL, 'Tojo',    'Rabe',        NULL,               '032 55 666 77', 'Antananarivo, Andoharanofotsy');

INSERT INTO animals (id, customer_id, name, species, breed, birth_date) VALUES
(1, 1, 'Rex',    'Chien', 'Berger allemand', '2019-04-12'),
(2, 1, 'Mimi',   'Chat',  'Européen',        '2021-08-03'),
(3, 2, 'Bella',  'Chien', 'Labrador',        '2020-01-25'),
(4, 3, 'Tigre',  'Chat',  'Siamois',         '2018-11-30'),
(5, 3, 'Rocky',  'Chien', 'Boxer',           '2022-06-14'),
(6, 4, 'Coco',   'Oiseau','Perroquet gris',  '2017-03-09'),
(7, 5, 'Luna',   'Chat',  'Persan',          '2023-02-18'),
(8, 5, 'Max',    'Chien', 'Croisé',          '2021-12-01');
