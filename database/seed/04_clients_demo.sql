-- Module Tsiory : clients fictifs supplémentaires, pour tester la pagination de /clients.
-- Ids 6 à 25 explicitement fixés : les ids 1 à 5 (utilisés dans 01_personnes.sql) ne sont jamais touchés.
-- Aucun compte (user_id NULL) : clients connus seulement à la réception.
INSERT INTO customers (id, user_id, first_name, last_name, email, phone, address) VALUES
(6,  NULL, 'Noro',      'Rabenja',    NULL, '034 10 101 01', 'Antananarivo, Antanimena'),
(7,  NULL, 'Rivo',      'Andrianaly', NULL, '032 10 202 02', 'Antananarivo, Ambohipo'),
(8,  NULL, 'Hery',      'Rasolofo',   NULL, '033 10 303 03', 'Antananarivo, Tsaralalàna'),
(9,  NULL, 'Lalaina',   'Rakotondra', NULL, '034 10 404 04', 'Antananarivo, Ampasampito'),
(10, NULL, 'Mino',      'Razafy',     NULL, '032 10 505 05', 'Antananarivo, Itaosy'),
(11, NULL, 'Tahiana',   'Rabary',     NULL, '033 10 606 06', 'Antananarivo, Ambohimanarina'),
(12, NULL, 'Zo',        'Randrianja', NULL, '034 10 707 07', 'Antananarivo, Ankadifotsy'),
(13, NULL, 'Ony',       'Ravelo',     NULL, '032 10 808 08', 'Antananarivo, Mahamasina'),
(14, NULL, 'Ravo',      'Rakotoson',  NULL, '033 10 909 09', 'Antananarivo, Ampandrana'),
(15, NULL, 'Seta',      'Andriamanana', NULL, '034 10 111 11', 'Antananarivo, Faravohitra'),
(16, NULL, 'Niry',      'Rakotobe',   NULL, '032 10 222 22', 'Antananarivo, Besarety'),
(17, NULL, 'Dera',      'Rasoanaivo', NULL, '033 10 333 33', 'Antananarivo, Soavimasoandro'),
(18, NULL, 'Anja',      'Razanadrakoto', NULL, '034 10 444 44', 'Antananarivo, Alasora'),
(19, NULL, 'Hasina',    'Randriamora', NULL, '032 10 555 55', 'Antananarivo, Avaradoha'),
(20, NULL, 'Fenitra',   'Rakotonirina', NULL, '033 10 666 66', 'Antananarivo, Ankatso'),
(21, NULL, 'Mamitiana', 'Rabe',       NULL, '034 10 777 77', 'Antananarivo, Andravoahangy'),
(22, NULL, 'Sitraka',   'Rasolonjatovo', NULL, '032 10 888 88', 'Antananarivo, Antohomadinika'),
(23, NULL, 'Voninavoko', 'Ramiandrisoa', NULL, '033 10 999 99', 'Antananarivo, Ankadindramamy'),
(24, NULL, 'Lova',      'Ratsimbazafy', NULL, '034 10 123 12', 'Antananarivo, Ivato'),
(25, NULL, 'Andry',     'Rakotomalala', NULL, '032 10 456 45', 'Antananarivo, Mandroseza');
