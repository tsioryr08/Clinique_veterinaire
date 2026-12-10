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
