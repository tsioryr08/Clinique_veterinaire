-- Historique des animaux (vaccination, médicaments, visites, etc.), module
-- Tsiory. Table dédiée et indépendante du catalogue/commandes du binôme.
CREATE TABLE animal_events (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    animal_id   INTEGER NOT NULL REFERENCES animals(id),
    type        TEXT NOT NULL CHECK (type IN ('vaccination', 'medicament', 'visite', 'autre')),
    event_date  TEXT NOT NULL,              -- AAAA-MM-JJ
    description TEXT NOT NULL,
    created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at  TEXT
);

CREATE INDEX idx_animal_events_animal ON animal_events(animal_id);
CREATE INDEX idx_animal_events_date ON animal_events(event_date);
