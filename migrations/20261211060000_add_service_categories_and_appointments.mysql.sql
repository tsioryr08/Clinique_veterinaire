ALTER TABLE services ADD COLUMN deleted_at DATETIME NULL;
CREATE INDEX idx_services_active_deleted
    ON services(is_active, deleted_at, sort_order);

CREATE TABLE IF NOT EXISTS service_categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(120) NOT NULL,
    name VARCHAR(160) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_service_categories_slug (slug),
    UNIQUE KEY uq_service_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS service_category_links (
    service_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (service_id),
    KEY idx_service_category_links_category (category_id),
    CONSTRAINT fk_service_category_links_service
        FOREIGN KEY (service_id) REFERENCES services(id),
    CONSTRAINT fk_service_category_links_category
        FOREIGN KEY (category_id) REFERENCES service_categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_appointments (
    order_id INT UNSIGNED NOT NULL,
    animal_id INT UNSIGNED NOT NULL,
    created_by INT UNSIGNED NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'draft',
    payment_method VARCHAR(16) NOT NULL DEFAULT 'on_site',
    payment_status VARCHAR(16) NOT NULL DEFAULT 'unpaid',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (order_id),
    KEY idx_order_appointments_slot (starts_at, ends_at, status),
    KEY idx_order_appointments_animal (animal_id),
    KEY idx_order_appointments_creator (created_by),
    CONSTRAINT fk_order_appointments_order
        FOREIGN KEY (order_id) REFERENCES orders(id),
    CONSTRAINT fk_order_appointments_animal
        FOREIGN KEY (animal_id) REFERENCES animals(id),
    CONSTRAINT fk_order_appointments_creator
        FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_lines (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NOT NULL,
    service_option_id INT UNSIGNED NULL,
    service_name VARCHAR(255) NOT NULL,
    option_label VARCHAR(255) NULL,
    unit_price INT NOT NULL,
    duration_minutes INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_order_lines_order (order_id),
    KEY idx_order_lines_service (service_id),
    CONSTRAINT fk_order_lines_order
        FOREIGN KEY (order_id) REFERENCES orders(id),
    CONSTRAINT fk_order_lines_service
        FOREIGN KEY (service_id) REFERENCES services(id),
    CONSTRAINT fk_order_lines_option
        FOREIGN KEY (service_option_id) REFERENCES service_options(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO service_categories (slug, name, sort_order) VALUES
    ('consultation-prevention', 'Consultation et prévention', 1),
    ('soins-bien-etre', 'Soins et bien-être', 2),
    ('chirurgie', 'Chirurgie', 3),
    ('services-complementaires', 'Services complémentaires', 4);

INSERT IGNORE INTO service_category_links (service_id, category_id)
SELECT s.id, c.id FROM services s JOIN service_categories c
  ON c.slug = 'consultation-prevention'
WHERE s.slug IN ('consultation-generale', 'vaccination');

INSERT IGNORE INTO service_category_links (service_id, category_id)
SELECT s.id, c.id FROM services s JOIN service_categories c
  ON c.slug = 'soins-bien-etre'
WHERE s.slug IN ('toilettage', 'soins-dentaires');

INSERT IGNORE INTO service_category_links (service_id, category_id)
SELECT s.id, c.id FROM services s JOIN service_categories c
  ON c.slug = 'chirurgie'
WHERE s.slug = 'sterilisation-chirurgie';

INSERT IGNORE INTO service_category_links (service_id, category_id)
SELECT s.id, c.id FROM services s JOIN service_categories c
  ON c.slug = 'services-complementaires'
WHERE s.slug IN ('pension-garde', 'pharmacie-alimentation');
