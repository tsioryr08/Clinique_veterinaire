-- Commande de démonstration : sert à tester la protection à la suppression
-- pour un client qui a une commande mais aucun animal (client 6, "Noro
-- Rabenja", défini dans seed/04_clients_demo.sql — d'où le tri "05" après "04").
INSERT INTO orders (id, customer_id) VALUES
(1, 6);
