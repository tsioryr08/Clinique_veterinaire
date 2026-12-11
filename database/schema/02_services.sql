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

-- Variantes de prix optionnelles pour un service (ex. toilettage petit/grand chien)
CREATE TABLE service_options (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    service_id INTEGER NOT NULL REFERENCES services(id),
    label TEXT NOT NULL,
    price INTEGER NOT NULL, -- en MGA
    sort_order INTEGER NOT NULL DEFAULT 0
);

CREATE INDEX idx_services_slug ON services(slug);
CREATE INDEX idx_services_active_deleted ON services(is_active, deleted_at, sort_order);
CREATE INDEX idx_service_options_service ON service_options(service_id);
