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

-- >>> 03_orders.sql
-- Table "orders" minimale, créée ici (à la demande du propriétaire du projet)
-- uniquement pour pouvoir bloquer la suppression d'un client ayant des
-- commandes enregistrées (voir CustomerController::delete()). Le schéma
-- complet du module catalogue/commandes (products, categories, order_lines,
-- statut, montants...) reste à livrer séparément par le binôme ; cette table
-- ne préjuge pas de ses colonnes au-delà du lien vers customers nécessaire ici.
CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL REFERENCES customers(id),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE INDEX idx_orders_customer ON orders(customer_id);

