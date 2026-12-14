-- Réinitialisation de mot de passe ("mot de passe oublié") : jeton à usage
-- unique, à durée de vie courte, stocké haché (jamais en clair). Il n'y a pas
-- d'envoi d'e-mail réel dans ce projet ; le jeton en clair est affiché à
-- l'écran et journalisé — limitation de démonstration assumée (voir
-- AuthController::forgotPassword()). Aucune donnée de démonstration.
CREATE TABLE password_resets (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id),
    token_hash TEXT NOT NULL UNIQUE,
    expires_at INTEGER NOT NULL,            -- horodatage Unix (secondes)
    used_at    TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_password_resets_user ON password_resets(user_id);
