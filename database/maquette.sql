-- SCHEMA
-- >>> 01_personnes.sql
-- Module Tsiory : comptes, clients, animaux
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('user','manager','admin')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE TABLE customers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER UNIQUE REFERENCES users(id),
    first_name TEXT NOT NULL,
    last_name TEXT NOT NULL,
    email TEXT,
    phone TEXT NOT NULL,
    address TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE TABLE animals (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL REFERENCES customers(id),
    name TEXT NOT NULL,
    species TEXT NOT NULL,
    breed TEXT,
    birth_date TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE INDEX idx_customers_user ON customers(user_id);
CREATE INDEX idx_animals_customer ON animals(customer_id);

-- >>> 02_services.sql
-- Module Tsiory : site public (vitrine des services)
CREATE TABLE services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    slug TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL,
    short_description TEXT NOT NULL,
    description TEXT NOT NULL,
    price_from INTEGER NOT NULL, -- en MGA (Ariary), entier
    duration_minutes INTEGER,
    image TEXT,
    is_active INTEGER NOT NULL DEFAULT 1,
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Variantes de prix optionnelles pour un service (ex. toilettage petit/grand chien)
CREATE TABLE service_options (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    service_id INTEGER NOT NULL REFERENCES services(id),
    label TEXT NOT NULL,
    price INTEGER NOT NULL, -- en MGA
    sort_order INTEGER NOT NULL DEFAULT 0
);

CREATE INDEX idx_services_slug ON services(slug);
CREATE INDEX idx_service_options_service ON service_options(service_id);


-- DONNEES
-- >>> 01_personnes.sql
-- Comptes de démonstration (mot de passe : Clinique2026!)
INSERT INTO users (id, email, password_hash, role) VALUES
(1, 'admin@clinique.mg',   '$2y$10$J1jDTuEiGgpT7svEHmfaCOaGDKipf5/Ng5OEkkjTEvnwKiJMsrtT6', 'admin'),
(2, 'gestion@clinique.mg', '$2y$10$J1jDTuEiGgpT7svEHmfaCOaGDKipf5/Ng5OEkkjTEvnwKiJMsrtT6', 'manager'),
(3, 'hanta@example.mg',    '$2y$10$J1jDTuEiGgpT7svEHmfaCOaGDKipf5/Ng5OEkkjTEvnwKiJMsrtT6', 'user'),
(4, 'mamy@example.mg',     '$2y$10$J1jDTuEiGgpT7svEHmfaCOaGDKipf5/Ng5OEkkjTEvnwKiJMsrtT6', 'user');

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

-- >>> 02_services.sql
-- Services proposés (vitrine publique). Prix provisoires à confirmer — voir README.
INSERT INTO services (id, slug, name, short_description, description, price_from, duration_minutes, image, is_active, sort_order) VALUES
(1, 'consultation-generale',
    'Consultation générale',
    'Examen général, diagnostic et suivi de la santé de votre animal.',
    'Un examen complet de votre animal par l''un de nos vétérinaires : prise des constantes, auscultation, palpation et échange sur ses habitudes de vie. C''est le point de départ pour tout nouveau symptôme, bilan de routine ou avis avant une intervention. En fin de consultation, un plan de suivi clair vous est remis (traitement, examens complémentaires si besoin, prochaine visite).',
    20000, 30, 'services/consultation.jpg', 1, 1),
(2, 'vaccination',
    'Vaccination',
    'Vaccins et rappels pour chiens, chats et autres animaux de compagnie.',
    'Primo-vaccination ou rappel annuel, nous établissons avec vous un protocole adapté à l''espèce, à l''âge et au mode de vie de votre animal (carré, parvovirose, rage, typhus, coryza...). Un carnet de santé à jour vous est remis et la prochaine échéance vous est rappelée.',
    30000, 15, 'services/vaccination.jpg', 1, 2),
(3, 'toilettage',
    'Toilettage',
    'Bain, coupe et soins d''hygiène pour un pelage sain.',
    'Bain avec shampoing adapté, démêlage, coupe ou tonte selon la race, nettoyage des oreilles et coupe des griffes. Un moment de soin complet qui permet aussi à notre équipe de repérer d''éventuels problèmes de peau ou de parasites externes. Le tarif varie selon la taille et le type de poil de l''animal (voir le détail ci-dessous).',
    25000, 60, 'services/toilettage.jpg', 1, 3),
(4, 'sterilisation-chirurgie',
    'Stérilisation / chirurgie',
    'Stérilisation et interventions chirurgicales courantes.',
    'Stérilisations (chiennes, chiens, chattes, chats) et chirurgies courantes réalisées au bloc opératoire de la clinique, sous anesthésie surveillée. Un bilan pré-opératoire et des explications détaillées sur les suites post-opératoires vous sont systématiquement proposés avant toute intervention.',
    150000, 120, 'services/chirurgie.jpg', 1, 4),
(5, 'soins-dentaires',
    'Soins dentaires',
    'Détartrage et soins bucco-dentaires sous contrôle vétérinaire.',
    'Le tartre et les maladies parodontales sont une cause fréquente d''inconfort chez le chien et le chat. Nous proposons un détartrage complet sous anesthésie contrôlée, avec polissage, et un bilan de l''état général de la dentition pour prévenir les récidives.',
    45000, 45, 'services/dentaire.jpg', 1, 5),
(6, 'pension-garde',
    'Pension / garde',
    'Garde de votre animal en toute sécurité pendant votre absence.',
    'Hébergement surveillé pour chiens et chats pendant vos déplacements : alimentation adaptée, espace propre et sécurisé, et surveillance vétérinaire sur place en cas de besoin. Le tarif indiqué est une base par jour ; il varie selon la durée et les besoins spécifiques de l''animal (nous consulter).',
    15000, NULL, 'services/pension.jpg', 1, 6),
(7, 'pharmacie-alimentation',
    'Pharmacie et alimentation',
    'Médicaments, antiparasitaires, croquettes et accessoires.',
    'Notre pharmacie propose les traitements prescrits par nos vétérinaires, les antiparasitaires externes et internes, ainsi qu''une sélection d''aliments et d''accessoires adaptés à chaque animal. Notre équipe vous conseille selon l''âge, le poids et l''état de santé de votre compagnon.',
    5000, NULL, 'services/pharmacie.jpg', 1, 7);

-- Variantes de prix pour le toilettage (service_id = 3)
INSERT INTO service_options (service_id, label, price, sort_order) VALUES
(3, 'Chat', 20000, 1),
(3, 'Petit chien (moins de 10 kg)', 25000, 2),
(3, 'Chien moyen (10 à 25 kg)', 32000, 3),
(3, 'Grand chien (plus de 25 kg)', 40000, 4);

