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

