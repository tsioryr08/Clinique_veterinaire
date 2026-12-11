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
