-- SCHEMA
-- >>> 01_personnes.sql
-- Module Tsiory : comptes, clients, animaux
-- email_verified_at ajouté pour la vérification d'adresse e-mail (voir
-- schema/01f_email_verifications.sql et AuthController) : NULL = adresse
-- non vérifiée, horodatage sinon.
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('user','manager','admin')),
    email_verified_at TEXT,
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

-- >>> 01b_animal_photos.sql
-- Module Tsiory : photos facultatives des animaux.
-- "01b" : exécuté après 01_personnes.sql (table animals) et avant 02_services.sql.
CREATE TABLE animal_photos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    animal_id INTEGER NOT NULL REFERENCES animals(id),
    filename TEXT NOT NULL UNIQUE,
    original_name TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE INDEX idx_animal_photos_animal ON animal_photos(animal_id);

-- >>> 01c_login_attempts.sql
-- Tentatives de connexion échouées (limitation des essais). Aucune donnée de démonstration.
CREATE TABLE login_attempts (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    email        TEXT NOT NULL,
    ip           TEXT NOT NULL,
    attempted_at INTEGER NOT NULL            -- horodatage Unix (secondes)
);

CREATE INDEX idx_login_attempts_email ON login_attempts(email, attempted_at);
CREATE INDEX idx_login_attempts_ip ON login_attempts(ip, attempted_at);

-- >>> 01d_password_resets.sql
-- Réinitialisation de mot de passe ("mot de passe oublié") : jeton à usage
-- unique, à durée de vie courte, stocké haché (jamais en clair). Il n'y a pas
-- d'envoi d'e-mail réel dans ce projet ; le jeton en clair est affiché à
-- l'écran et journalisé — limitation de démonstration assumée (voir
-- AuthController::forgotPassword()). Aucune donnée de démonstration.
CREATE TABLE password_resets (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id),
    token_hash TEXT NOT NULL UNIQUE,
    expires_at INTEGER NOT NULL,            -- horodatage Unix (secondes)
    used_at    TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_password_resets_user ON password_resets(user_id);

-- >>> 01e_animal_events.sql
-- Historique des animaux (vaccination, médicaments, visites, etc.), module
-- Tsiory. Table dédiée et indépendante du catalogue/commandes du binôme.
CREATE TABLE animal_events (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    animal_id   INTEGER NOT NULL REFERENCES animals(id),
    type        TEXT NOT NULL CHECK (type IN ('vaccination', 'medicament', 'visite', 'autre')),
    event_date  TEXT NOT NULL,              -- AAAA-MM-JJ
    description TEXT NOT NULL,
    created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at  TEXT
);

CREATE INDEX idx_animal_events_animal ON animal_events(animal_id);
CREATE INDEX idx_animal_events_date ON animal_events(event_date);

-- >>> 01f_email_verifications.sql
-- Vérification d'adresse e-mail : jeton à usage unique, à durée de vie
-- courte, stocké haché (jamais en clair). Sert à la fois à la vérification
-- initiale (inscription) et au changement d'adresse : "email" est l'adresse
-- à valider. Tant que le jeton n'est pas confirmé, users.email n'est jamais
-- modifié (l'ancienne adresse reste active). Pas d'envoi d'e-mail réel dans
-- ce projet : le jeton en clair est affiché à l'écran et journalisé —
-- limitation de démonstration assumée (voir AuthController).
CREATE TABLE email_verifications (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id),
    email      TEXT NOT NULL,              -- adresse à valider (nouvelle, en cas de changement)
    token_hash TEXT NOT NULL UNIQUE,
    expires_at INTEGER NOT NULL,           -- horodatage Unix (secondes)
    used_at    TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_email_verifications_user ON email_verifications(user_id);

-- >>> 01g_audit_log.sql
-- Journal des actions sensibles (lecture : /admin/journal, Administrateur
-- uniquement). Ne contient jamais de mot de passe ni de jeton : target_label
-- et details sont du texte libre renseigné par le code applicatif, jamais
-- une colonne sensible copiée telle quelle.
CREATE TABLE audit_log (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    action         TEXT NOT NULL,              -- ex. 'customer.soft_deleted' (voir App\Utils\AuditLog)
    target_type    TEXT,                       -- 'user' | 'customer' | 'animal' | 'order' | NULL
    target_id      INTEGER,                    -- id de la ligne concernée, NULL si inconnue (ex. e-mail jamais inscrit)
    target_label   TEXT,                       -- repère lisible (nom, e-mail...), conservé même si la ligne est supprimée ensuite
    actor_user_id  INTEGER REFERENCES users(id), -- auteur de l'action ; NULL si anonyme (ex. connexion échouée)
    actor_email    TEXT,                       -- adresse de l'auteur au moment de l'action (reste lisible si le compte change ensuite)
    details        TEXT,                       -- contexte libre (jamais de mot de passe ni de jeton)
    created_at     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_audit_log_action ON audit_log(action, created_at);
CREATE INDEX idx_audit_log_actor ON audit_log(actor_user_id, created_at);
CREATE INDEX idx_audit_log_created ON audit_log(created_at);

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
    deleted_at TEXT,
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Variantes de prix optionnelles pour un service (ex. toilettage petit/grand chien),
-- et, pour le seul service "Pharmacie et alimentation" (slug pharmacie-alimentation,
-- PAS une ligne de service_categories : il est classé dans la catégorie générique
-- "Services complémentaires"), les articles physiques qu'il regroupe (médicaments,
-- antiparasitaires, croquettes, accessoires...).
-- stock_quantity reste NULL pour toute option qui n'est pas un article physique
-- (ex. les tailles de toilettage ci-dessous) : une prestation n'a pas de stock.
-- Seules les lignes du service "Pharmacie et alimentation" ont une valeur non NULL
-- (voir seed/02_services.sql et ServiceAdminController::PHARMACY_SERVICE_SLUG /
-- LOW_STOCK_THRESHOLD).
CREATE TABLE service_options (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    service_id INTEGER NOT NULL REFERENCES services(id),
    label TEXT NOT NULL,
    price INTEGER NOT NULL, -- en MGA
    sort_order INTEGER NOT NULL DEFAULT 0,
    stock_quantity INTEGER -- NULL = pas un article physique (pas de suivi de stock)
);

CREATE INDEX idx_services_slug ON services(slug);
CREATE INDEX idx_services_active_deleted ON services(is_active, deleted_at, sort_order);
CREATE INDEX idx_service_options_service ON service_options(service_id);

-- >>> 02z_service_categories.sql
-- Categories for the existing veterinary services catalogue.
CREATE TABLE service_categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    slug TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL UNIQUE,
    sort_order INTEGER NOT NULL DEFAULT 0,
    is_active INTEGER NOT NULL DEFAULT 1,
    deleted_at TEXT
);

-- A service belongs to at most one category. Keep this relationship separate
-- so existing service rows and their identifiers remain unchanged.
CREATE TABLE service_category_links (
    service_id INTEGER PRIMARY KEY REFERENCES services(id),
    category_id INTEGER NOT NULL REFERENCES service_categories(id)
);

CREATE INDEX idx_service_category_links_category ON service_category_links(category_id);

-- >>> 03_orders.sql
-- The orders row keeps the existing customer link used by the people module.
CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL REFERENCES customers(id),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE INDEX idx_orders_customer ON orders(customer_id);

-- Appointment-specific information is kept separately so the existing orders
-- table remains compatible with its current consumers.
CREATE TABLE order_appointments (
    order_id INTEGER PRIMARY KEY REFERENCES orders(id),
    animal_id INTEGER NOT NULL REFERENCES animals(id),
    created_by INTEGER NOT NULL REFERENCES users(id),
    starts_at TEXT NOT NULL,
    ends_at TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'draft'
        CHECK (status IN ('draft', 'validated', 'delivered', 'cancelled')),
    payment_method TEXT NOT NULL DEFAULT 'on_site'
        CHECK (payment_method IN ('online', 'on_site')),
    payment_status TEXT NOT NULL DEFAULT 'unpaid'
        CHECK (payment_status IN ('unpaid', 'paid')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE order_lines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL REFERENCES orders(id),
    service_id INTEGER NOT NULL REFERENCES services(id),
    service_option_id INTEGER REFERENCES service_options(id),
    service_name TEXT NOT NULL,
    option_label TEXT,
    unit_price INTEGER NOT NULL CHECK (unit_price >= 0),
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes >= 0),
    quantity INTEGER NOT NULL DEFAULT 1 CHECK (quantity > 0),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_order_appointments_slot ON order_appointments(starts_at, ends_at, status);
CREATE INDEX idx_order_appointments_animal ON order_appointments(animal_id);
CREATE INDEX idx_order_appointments_creator ON order_appointments(created_by);
CREATE INDEX idx_order_lines_order ON order_lines(order_id);
CREATE INDEX idx_order_lines_service ON order_lines(service_id);

-- >>> 03b_order_status_history.sql
-- Historique des changements de statut d'une commande (en plus du statut
-- courant déjà stocké sur order_appointments). Une ligne par changement
-- réussi, jamais modifiée ni supprimée ensuite.
CREATE TABLE order_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL REFERENCES orders(id),
    old_status TEXT NOT NULL
        CHECK (old_status IN ('draft', 'validated', 'delivered', 'cancelled')),
    new_status TEXT NOT NULL
        CHECK (new_status IN ('draft', 'validated', 'delivered', 'cancelled')),
    changed_by INTEGER REFERENCES users(id), -- auteur du changement ; NULL si inconnu
    changed_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_order_status_history_order ON order_status_history(order_id, changed_at);

-- >>> 04_user_preferences.sql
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


-- DONNEES
-- >>> 01_personnes.sql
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

-- >>> 02_services.sql
-- Services proposés (vitrine publique). Prix provisoires à confirmer — voir README.
INSERT INTO services (id, slug, name, short_description, description, price_from, duration_minutes, image, is_active, sort_order) VALUES
(1, 'consultation-generale',
    'Consultation générale',
    'Examen général, diagnostic et suivi de la santé de votre animal.',
    'Un examen complet de votre animal par l''un de nos vétérinaires : prise des constantes, auscultation, palpation et échange sur ses habitudes de vie. C''est le point de départ pour tout nouveau symptôme, bilan de routine ou avis avant une intervention. En fin de consultation, un plan de suivi clair vous est remis (traitement, examens complémentaires si besoin, prochaine visite).',
    20000, 30, 'services/consultation.webp', 1, 1),
(2, 'vaccination',
    'Vaccination',
    'Vaccins et rappels pour chiens, chats et autres animaux de compagnie.',
    'Primo-vaccination ou rappel annuel, nous établissons avec vous un protocole adapté à l''espèce, à l''âge et au mode de vie de votre animal (carré, parvovirose, rage, typhus, coryza...). Un carnet de santé à jour vous est remis et la prochaine échéance vous est rappelée.',
    30000, 15, 'services/vaccin.webp', 1, 2),
(3, 'toilettage',
    'Toilettage',
    'Bain, coupe et soins d''hygiène pour un pelage sain.',
    'Bain avec shampoing adapté, démêlage, coupe ou tonte selon la race, nettoyage des oreilles et coupe des griffes. Un moment de soin complet qui permet aussi à notre équipe de repérer d''éventuels problèmes de peau ou de parasites externes. Le tarif varie selon la taille et le type de poil de l''animal (voir le détail ci-dessous).',
    25000, 60, 'services/toilettage.webp', 1, 3),
(4, 'sterilisation-chirurgie',
    'Stérilisation / chirurgie',
    'Stérilisation et interventions chirurgicales courantes.',
    'Stérilisations (chiennes, chiens, chattes, chats) et chirurgies courantes réalisées au bloc opératoire de la clinique, sous anesthésie surveillée. Un bilan pré-opératoire et des explications détaillées sur les suites post-opératoires vous sont systématiquement proposés avant toute intervention.',
    150000, 120, 'services/chirurgien.webp', 1, 4),
(5, 'soins-dentaires',
    'Soins dentaires',
    'Détartrage et soins bucco-dentaires sous contrôle vétérinaire.',
    'Le tartre et les maladies parodontales sont une cause fréquente d''inconfort chez le chien et le chat. Nous proposons un détartrage complet sous anesthésie contrôlée, avec polissage, et un bilan de l''état général de la dentition pour prévenir les récidives.',
    45000, 45, 'services/dentaire.webp', 1, 5),
(6, 'pension-garde',
    'Pension / garde',
    'Garde de votre animal en toute sécurité pendant votre absence.',
    'Hébergement surveillé pour chiens et chats pendant vos déplacements : alimentation adaptée, espace propre et sécurisé, et surveillance vétérinaire sur place en cas de besoin. Le tarif indiqué est une base par jour ; il varie selon la durée et les besoins spécifiques de l''animal (nous consulter).',
    15000, NULL, 'services/pension.webp', 1, 6),
(7, 'pharmacie-alimentation',
    'Pharmacie et alimentation',
    'Médicaments, antiparasitaires, croquettes et accessoires.',
    'Notre pharmacie propose les traitements prescrits par nos vétérinaires, les antiparasitaires externes et internes, ainsi qu''une sélection d''aliments et d''accessoires adaptés à chaque animal. Notre équipe vous conseille selon l''âge, le poids et l''état de santé de votre compagnon.',
    5000, NULL, 'services/pharmacie.webp', 1, 7);

-- Variantes de prix pour le toilettage (service_id = 3) : pas d'article physique,
-- stock_quantity reste NULL (valeur par défaut, omise ci-dessous).
INSERT INTO service_options (service_id, label, price, sort_order) VALUES
(3, 'Chat', 20000, 1),
(3, 'Petit chien (moins de 10 kg)', 25000, 2),
(3, 'Chien moyen (10 à 25 kg)', 32000, 3),
(3, 'Grand chien (plus de 25 kg)', 40000, 4);

-- Articles de la pharmacie (service_id = 7, service "Pharmacie et alimentation") :
-- quelques quantités volontairement basses pour illustrer l'alerte de stock bas.
INSERT INTO service_options (service_id, label, price, sort_order, stock_quantity) VALUES
(7, 'Antiparasitaire externe chien/chat', 15000, 1, 18),
(7, 'Antiparasitaire interne (vermifuge)', 8000, 2, 3),
(7, 'Croquettes chien 10 kg', 45000, 3, 25),
(7, 'Croquettes chat 3 kg', 18000, 4, 4),
(7, 'Collier anti-puces', 12000, 5, 9);

-- >>> 03_service_categories.sql
INSERT INTO service_categories (id, slug, name, sort_order) VALUES
(1, 'consultation-prevention', 'Consultation et prévention', 1),
(2, 'soins-bien-etre', 'Soins et bien-être', 2),
(3, 'chirurgie', 'Chirurgie', 3),
(4, 'services-complementaires', 'Services complémentaires', 4);

INSERT INTO service_category_links (service_id, category_id)
SELECT id, 1 FROM services WHERE slug IN ('consultation-generale', 'vaccination');

INSERT INTO service_category_links (service_id, category_id)
SELECT id, 2 FROM services WHERE slug IN ('toilettage', 'soins-dentaires');

INSERT INTO service_category_links (service_id, category_id)
SELECT id, 3 FROM services WHERE slug = 'sterilisation-chirurgie';

INSERT INTO service_category_links (service_id, category_id)
SELECT id, 4 FROM services WHERE slug IN ('pension-garde', 'pharmacie-alimentation');

-- >>> 04_clients_demo.sql
-- Module Tsiory : clients fictifs supplémentaires, pour tester la pagination de /clients.
-- Ids 6 à 25 explicitement fixés : les ids 1 à 5 (utilisés dans 01_personnes.sql) ne sont jamais touchés.
-- Aucun compte (user_id NULL) : clients connus seulement à la réception.
INSERT INTO customers (id, user_id, first_name, last_name, email, phone, address) VALUES
(6,  NULL, 'Noro',      'Rabenja',    NULL, '034 10 101 01', 'Antananarivo, Antanimena'),
(7,  NULL, 'Rivo',      'Andrianaly', NULL, '032 10 202 02', 'Antananarivo, Ambohipo'),
(8,  NULL, 'Hery',      'Rasolofo',   NULL, '033 10 303 03', 'Antananarivo, Tsaralalàna'),
(9,  NULL, 'Lalaina',   'Rakotondra', NULL, '034 10 404 04', 'Antananarivo, Ampasampito'),
(10, NULL, 'Mino',      'Razafy',     NULL, '032 10 505 05', 'Antananarivo, Itaosy'),
(11, NULL, 'Tahiana',   'Rabary',     NULL, '033 10 606 06', 'Antananarivo, Ambohimanarina'),
(12, NULL, 'Zo',        'Randrianja', NULL, '034 10 707 07', 'Antananarivo, Ankadifotsy'),
(13, NULL, 'Ony',       'Ravelo',     NULL, '032 10 808 08', 'Antananarivo, Mahamasina'),
(14, NULL, 'Ravo',      'Rakotoson',  NULL, '033 10 909 09', 'Antananarivo, Ampandrana'),
(15, NULL, 'Seta',      'Andriamanana', NULL, '034 10 111 11', 'Antananarivo, Faravohitra'),
(16, NULL, 'Niry',      'Rakotobe',   NULL, '032 10 222 22', 'Antananarivo, Besarety'),
(17, NULL, 'Dera',      'Rasoanaivo', NULL, '033 10 333 33', 'Antananarivo, Soavimasoandro'),
(18, NULL, 'Anja',      'Razanadrakoto', NULL, '034 10 444 44', 'Antananarivo, Alasora'),
(19, NULL, 'Hasina',    'Randriamora', NULL, '032 10 555 55', 'Antananarivo, Avaradoha'),
(20, NULL, 'Fenitra',   'Rakotonirina', NULL, '033 10 666 66', 'Antananarivo, Ankatso'),
(21, NULL, 'Mamitiana', 'Rabe',       NULL, '034 10 777 77', 'Antananarivo, Andravoahangy'),
(22, NULL, 'Sitraka',   'Rasolonjatovo', NULL, '032 10 888 88', 'Antananarivo, Antohomadinika'),
(23, NULL, 'Voninavoko', 'Ramiandrisoa', NULL, '033 10 999 99', 'Antananarivo, Ankadindramamy'),
(24, NULL, 'Lova',      'Ratsimbazafy', NULL, '034 10 123 12', 'Antananarivo, Ivato'),
(25, NULL, 'Andry',     'Rakotomalala', NULL, '032 10 456 45', 'Antananarivo, Mandroseza');

-- >>> 05_commandes_demo.sql
-- Commande de démonstration : sert à tester la protection à la suppression
-- pour un client qui a une commande mais aucun animal (client 6, "Noro
-- Rabenja", défini dans seed/04_clients_demo.sql — d'où le tri "05" après "04").
INSERT INTO orders (id, customer_id) VALUES
(1, 6);

-- >>> 06_historique_demo.sql
-- Événements de démonstration pour tester /historique (filtres par animal,
-- type et période). Animaux 1 à 8, déjà définis dans seed/01_personnes.sql.
INSERT INTO animal_events (animal_id, type, event_date, description) VALUES
(1, 'vaccination', '2025-03-10', 'Vaccin antirabique'),
(1, 'visite',       '2025-09-02', 'Visite annuelle de contrôle'),
(1, 'medicament',   '2026-01-15', 'Traitement antipuce'),
(2, 'vaccination',  '2025-04-05', 'Vaccin typhus'),
(2, 'visite',       '2026-02-01', 'Consultation : perte d''appétit'),
(3, 'vaccination',  '2025-06-20', 'Vaccin antirabique'),
(3, 'medicament',   '2025-11-11', 'Vermifuge'),
(4, 'visite',       '2025-05-30', 'Consultation de routine'),
(4, 'vaccination',  '2026-01-20', 'Rappel vaccin typhus'),
(5, 'medicament',   '2025-08-14', 'Traitement anti-inflammatoire'),
(5, 'visite',       '2026-03-01', 'Suivi post-opératoire'),
(6, 'autre',        '2025-07-07', 'Contrôle du bec et des plumes'),
(6, 'visite',       '2026-11-20', 'Consultation : toux'),
(7, 'vaccination',  '2025-02-14', 'Vaccin typhus'),
(7, 'medicament',   '2026-10-05', 'Traitement antiparasitaire'),
(8, 'visite',       '2025-12-01', 'Visite annuelle de contrôle'),
(8, 'vaccination',  '2026-09-18', 'Rappel vaccin antirabique');

-- >>> 07_preferences_demo.sql
-- Démonstration : Hanta (user_id = 3) a déjà choisi l'anglais et désactivé
-- les notifications, sans passer par le formulaire — pour vérifier que la
-- préférence est bien lue dès la connexion (y compris depuis un autre
-- navigateur), et pas seulement juste après l'avoir enregistrée soi-même.
INSERT INTO user_preferences (user_id, locale, notifications_enabled) VALUES
(3, 'en', 0);

