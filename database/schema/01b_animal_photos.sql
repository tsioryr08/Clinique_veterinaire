-- Module Tsiory : photos facultatives des animaux.
-- "01b" : exécuté après 01_personnes.sql (table animals) et avant 02_services.sql.
CREATE TABLE animal_photos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    animal_id INTEGER NOT NULL REFERENCES animals(id),
    filename TEXT NOT NULL UNIQUE,
    original_name TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE INDEX idx_animal_photos_animal ON animal_photos(animal_id);
