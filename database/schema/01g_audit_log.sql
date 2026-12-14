-- Journal des actions sensibles (lecture : /admin/journal, Administrateur
-- uniquement). Ne contient jamais de mot de passe ni de jeton : target_label
-- et details sont du texte libre renseigné par le code applicatif, jamais
-- une colonne sensible copiée telle quelle.
CREATE TABLE audit_log (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    action         TEXT NOT NULL,              -- ex. 'customer.soft_deleted' (voir App\Utils\AuditLog)
    target_type    TEXT,                       -- 'user' | 'customer' | 'animal' | 'order' | NULL
    target_id      INTEGER,                    -- id de la ligne concernée, NULL si inconnue (ex. e-mail jamais inscrit)
    target_label   TEXT,                       -- repère lisible (nom, e-mail...), conservé même si la ligne est supprimée ensuite
    actor_user_id  INTEGER REFERENCES users(id), -- auteur de l'action ; NULL si anonyme (ex. connexion échouée)
    actor_email    TEXT,                       -- adresse de l'auteur au moment de l'action (reste lisible si le compte change ensuite)
    details        TEXT,                       -- contexte libre (jamais de mot de passe ni de jeton)
    created_at     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_audit_log_action ON audit_log(action, created_at);
CREATE INDEX idx_audit_log_actor ON audit_log(actor_user_id, created_at);
CREATE INDEX idx_audit_log_created ON audit_log(created_at);
