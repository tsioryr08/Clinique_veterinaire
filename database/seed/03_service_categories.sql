INSERT INTO service_categories (id, slug, name, sort_order) VALUES
(1, 'consultation-prevention', 'Consultation et prévention', 1),
(2, 'soins-bien-etre', 'Soins et bien-être', 2),
(3, 'chirurgie', 'Chirurgie', 3),
(4, 'services-complementaires', 'Services complémentaires', 4);

INSERT INTO service_category_links (service_id, category_id)
SELECT id, 1 FROM services WHERE slug IN ('consultation-generale', 'vaccination');

INSERT INTO service_category_links (service_id, category_id)
SELECT id, 2 FROM services WHERE slug IN ('toilettage', 'soins-dentaires');

INSERT INTO service_category_links (service_id, category_id)
SELECT id, 3 FROM services WHERE slug = 'sterilisation-chirurgie';

INSERT INTO service_category_links (service_id, category_id)
SELECT id, 4 FROM services WHERE slug IN ('pension-garde', 'pharmacie-alimentation');
