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
