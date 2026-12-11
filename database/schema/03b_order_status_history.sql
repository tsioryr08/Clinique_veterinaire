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
