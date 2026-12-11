ALTER TABLE services ADD COLUMN deleted_at TEXT;
CREATE INDEX IF NOT EXISTS idx_services_active_deleted
    ON services(is_active, deleted_at, sort_order);

CREATE TABLE IF NOT EXISTS service_categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    slug TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL UNIQUE,
    sort_order INTEGER NOT NULL DEFAULT 0,
    is_active INTEGER NOT NULL DEFAULT 1,
    deleted_at TEXT
);

CREATE TABLE IF NOT EXISTS service_category_links (
    service_id INTEGER PRIMARY KEY REFERENCES services(id),
    category_id INTEGER NOT NULL REFERENCES service_categories(id)
);

CREATE INDEX IF NOT EXISTS idx_service_category_links_category
    ON service_category_links(category_id);

CREATE TABLE IF NOT EXISTS order_appointments (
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

CREATE TABLE IF NOT EXISTS order_lines (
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

CREATE INDEX IF NOT EXISTS idx_order_appointments_slot
    ON order_appointments(starts_at, ends_at, status);
CREATE INDEX IF NOT EXISTS idx_order_appointments_animal
    ON order_appointments(animal_id);
CREATE INDEX IF NOT EXISTS idx_order_appointments_creator
    ON order_appointments(created_by);
CREATE INDEX IF NOT EXISTS idx_order_lines_order ON order_lines(order_id);
CREATE INDEX IF NOT EXISTS idx_order_lines_service ON order_lines(service_id);

INSERT OR IGNORE INTO service_categories (slug, name, sort_order) VALUES
    ('consultation-prevention', 'Consultation et prévention', 1),
    ('soins-bien-etre', 'Soins et bien-être', 2),
    ('chirurgie', 'Chirurgie', 3),
    ('services-complementaires', 'Services complémentaires', 4);

INSERT OR IGNORE INTO service_category_links (service_id, category_id)
SELECT s.id, c.id FROM services s, service_categories c
WHERE c.slug = 'consultation-prevention'
  AND s.slug IN ('consultation-generale', 'vaccination');

INSERT OR IGNORE INTO service_category_links (service_id, category_id)
SELECT s.id, c.id FROM services s, service_categories c
WHERE c.slug = 'soins-bien-etre'
  AND s.slug IN ('toilettage', 'soins-dentaires');

INSERT OR IGNORE INTO service_category_links (service_id, category_id)
SELECT s.id, c.id FROM services s, service_categories c
WHERE c.slug = 'chirurgie'
  AND s.slug = 'sterilisation-chirurgie';

INSERT OR IGNORE INTO service_category_links (service_id, category_id)
SELECT s.id, c.id FROM services s, service_categories c
WHERE c.slug = 'services-complementaires'
  AND s.slug IN ('pension-garde', 'pharmacie-alimentation');
