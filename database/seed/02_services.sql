-- Services proposés (vitrine publique). Prix provisoires à confirmer — voir README.
INSERT INTO services (id, slug, name, short_description, description, price_from, duration_minutes, image, is_active, sort_order) VALUES
(1, 'consultation-generale',
    'Consultation générale',
    'Examen général, diagnostic et suivi de la santé de votre animal.',
    'Un examen complet de votre animal par l''un de nos vétérinaires : prise des constantes, auscultation, palpation et échange sur ses habitudes de vie. C''est le point de départ pour tout nouveau symptôme, bilan de routine ou avis avant une intervention. En fin de consultation, un plan de suivi clair vous est remis (traitement, examens complémentaires si besoin, prochaine visite).',
    20000, 30, 'services/consultation.webp', 1, 1),
(2, 'vaccination',
    'Vaccination',
    'Vaccins et rappels pour chiens, chats et autres animaux de compagnie.',
    'Primo-vaccination ou rappel annuel, nous établissons avec vous un protocole adapté à l''espèce, à l''âge et au mode de vie de votre animal (carré, parvovirose, rage, typhus, coryza...). Un carnet de santé à jour vous est remis et la prochaine échéance vous est rappelée.',
    30000, 15, 'services/vaccin.webp', 1, 2),
(3, 'toilettage',
    'Toilettage',
    'Bain, coupe et soins d''hygiène pour un pelage sain.',
    'Bain avec shampoing adapté, démêlage, coupe ou tonte selon la race, nettoyage des oreilles et coupe des griffes. Un moment de soin complet qui permet aussi à notre équipe de repérer d''éventuels problèmes de peau ou de parasites externes. Le tarif varie selon la taille et le type de poil de l''animal (voir le détail ci-dessous).',
    25000, 60, 'services/toilettage.webp', 1, 3),
(4, 'sterilisation-chirurgie',
    'Stérilisation / chirurgie',
    'Stérilisation et interventions chirurgicales courantes.',
    'Stérilisations (chiennes, chiens, chattes, chats) et chirurgies courantes réalisées au bloc opératoire de la clinique, sous anesthésie surveillée. Un bilan pré-opératoire et des explications détaillées sur les suites post-opératoires vous sont systématiquement proposés avant toute intervention.',
    150000, 120, 'services/chirurgien.webp', 1, 4),
(5, 'soins-dentaires',
    'Soins dentaires',
    'Détartrage et soins bucco-dentaires sous contrôle vétérinaire.',
    'Le tartre et les maladies parodontales sont une cause fréquente d''inconfort chez le chien et le chat. Nous proposons un détartrage complet sous anesthésie contrôlée, avec polissage, et un bilan de l''état général de la dentition pour prévenir les récidives.',
    45000, 45, 'services/dentaire.webp', 1, 5),
(6, 'pension-garde',
    'Pension / garde',
    'Garde de votre animal en toute sécurité pendant votre absence.',
    'Hébergement surveillé pour chiens et chats pendant vos déplacements : alimentation adaptée, espace propre et sécurisé, et surveillance vétérinaire sur place en cas de besoin. Le tarif indiqué est une base par jour ; il varie selon la durée et les besoins spécifiques de l''animal (nous consulter).',
    15000, NULL, 'services/pension.webp', 1, 6),
(7, 'pharmacie-alimentation',
    'Pharmacie et alimentation',
    'Médicaments, antiparasitaires, croquettes et accessoires.',
    'Notre pharmacie propose les traitements prescrits par nos vétérinaires, les antiparasitaires externes et internes, ainsi qu''une sélection d''aliments et d''accessoires adaptés à chaque animal. Notre équipe vous conseille selon l''âge, le poids et l''état de santé de votre compagnon.',
    5000, NULL, 'services/pharmacie.webp', 1, 7);

-- Variantes de prix pour le toilettage (service_id = 3) : pas d'article physique,
-- stock_quantity reste NULL (valeur par défaut, omise ci-dessous).
INSERT INTO service_options (service_id, label, price, sort_order) VALUES
(3, 'Chat', 20000, 1),
(3, 'Petit chien (moins de 10 kg)', 25000, 2),
(3, 'Chien moyen (10 à 25 kg)', 32000, 3),
(3, 'Grand chien (plus de 25 kg)', 40000, 4);

-- Articles de la pharmacie (service_id = 7, service "Pharmacie et alimentation") :
-- quelques quantités volontairement basses pour illustrer l'alerte de stock bas.
INSERT INTO service_options (service_id, label, price, sort_order, stock_quantity) VALUES
(7, 'Antiparasitaire externe chien/chat', 15000, 1, 18),
(7, 'Antiparasitaire interne (vermifuge)', 8000, 2, 3),
(7, 'Croquettes chien 10 kg', 45000, 3, 25),
(7, 'Croquettes chat 3 kg', 18000, 4, 4),
(7, 'Collier anti-puces', 12000, 5, 9);
