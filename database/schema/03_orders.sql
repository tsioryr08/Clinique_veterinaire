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
