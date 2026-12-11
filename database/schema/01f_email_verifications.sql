-- Vérification d'adresse e-mail : jeton à usage unique, à durée de vie
-- courte, stocké haché (jamais en clair). Sert à la fois à la vérification
-- initiale (inscription) et au changement d'adresse : "email" est l'adresse
-- à valider. Tant que le jeton n'est pas confirmé, users.email n'est jamais
-- modifié (l'ancienne adresse reste active). Pas d'envoi d'e-mail réel dans
-- ce projet : le jeton en clair est affiché à l'écran et journalisé —
-- limitation de démonstration assumée (voir AuthController).
CREATE TABLE email_verifications (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id),
    email      TEXT NOT NULL,              -- adresse à valider (nouvelle, en cas de changement)
    token_hash TEXT NOT NULL UNIQUE,
    expires_at INTEGER NOT NULL,           -- horodatage Unix (secondes)
    used_at    TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_email_verifications_user ON email_verifications(user_id);
