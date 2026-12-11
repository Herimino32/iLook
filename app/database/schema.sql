PRAGMA foreign_keys = ON;

-- =========================================================
-- iLook - Schéma de base de données SQLite
-- Périmètre : utilisateurs, clients, catalogue, devis,
-- commandes et journal d'audit. Aucune gestion de stock.
-- Montants exprimés en Ariary (entiers).
-- =========================================================

CREATE TABLE IF NOT EXISTS utilisateurs (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    nom            TEXT NOT NULL CHECK (length(trim(nom)) > 0),
    email           TEXT NOT NULL COLLATE NOCASE UNIQUE
                    CHECK (length(trim(email)) > 0),
    mot_de_passe_hash   TEXT NOT NULL,
    role            TEXT NOT NULL
                    CHECK (role IN ('client', 'gestionnaire', 'administrateur')),
    email_verified_at TEXT DEFAULT NULL,
    pending_email   TEXT DEFAULT NULL COLLATE NOCASE,
    date_creation      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now'))
);

CREATE TABLE IF NOT EXISTS clients (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    prenom      TEXT NOT NULL CHECK (length(trim(prenom)) > 0),
    nom_famille       TEXT NOT NULL CHECK (length(trim(nom_famille)) > 0),
    telephone           TEXT,
    email           TEXT COLLATE NOCASE,
    adresse         TEXT,
    date_naissance      TEXT,
    notes           TEXT,
    utilisateur_id         INTEGER  UNIQUE,
    date_creation      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now')),
    deleted_at TEXT DEFAULT NULL,
    CONSTRAINT ck_customer_contact
        CHECK (
            (telephone IS NOT NULL AND length(trim(telephone)) > 0)
            OR
            (email IS NOT NULL AND length(trim(email)) > 0)
        ),
    CONSTRAINT fk_customer_user
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS categories (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    nom            TEXT NOT NULL COLLATE NOCASE UNIQUE
                    CHECK (length(trim(nom)) > 0),
    type            TEXT NOT NULL
                    CHECK (type IN ('monture_optique', 'monture_solaire', 'verre', 'accessoire', 'autre')),
    description     TEXT,
    date_creation      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now'))
);

CREATE TABLE IF NOT EXISTS produits (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    categorie_id     INTEGER NOT NULL,
    reference       TEXT NOT NULL COLLATE NOCASE UNIQUE
                    CHECK (length(trim(reference)) > 0),
    nom            TEXT NOT NULL CHECK (length(trim(nom)) > 0),
    marque           TEXT,
    modele           TEXT,
    description     TEXT,
    matiere        TEXT,
    couleur           TEXT,
    taille            TEXT,
    genre          TEXT CHECK (genre IS NULL OR genre IN ('homme', 'femme', 'unisexe', 'enfant')),
    prix_achat  INTEGER NOT NULL DEFAULT 0 CHECK (prix_achat >= 0),
    prix_vente      INTEGER NOT NULL CHECK (prix_vente >= 0),
    stock           INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    photo           TEXT,
    date_creation      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now')),
    date_suppression      TEXT,
    CONSTRAINT fk_product_category
        FOREIGN KEY (categorie_id) REFERENCES categories(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS devis (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    numero          TEXT NOT NULL UNIQUE CHECK (length(trim(numero)) > 0),
    client_id     INTEGER NOT NULL,
    utilisateur_id         INTEGER,
    statut          TEXT NOT NULL DEFAULT 'en_attente'
                    CHECK (statut IN ('en_attente', 'brouillon', 'envoye', 'accepte', 'refuse', 'expire')),
    note_demande    TEXT,
    montant_remise INTEGER NOT NULL DEFAULT 0 CHECK (montant_remise >= 0),
    total           INTEGER NOT NULL DEFAULT 0 CHECK (total >= 0),
    date_validite     TEXT,
    date_creation      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now')),
    date_mise_a_jour      TEXT,
    CONSTRAINT fk_quote_customer
        FOREIGN KEY (client_id) REFERENCES clients(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_quote_manager
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS lignes_devis (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    devis_id        INTEGER NOT NULL,
    produit_id      INTEGER NOT NULL,
    libelle           TEXT NOT NULL CHECK (length(trim(libelle)) > 0),
    quantite        INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire      INTEGER NOT NULL CHECK (prix_unitaire >= 0),
    CONSTRAINT fk_quote_line_quote
        FOREIGN KEY (devis_id) REFERENCES devis(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_quote_line_product
        FOREIGN KEY (produit_id) REFERENCES produits(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS commandes (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    numero          TEXT NOT NULL UNIQUE CHECK (length(trim(numero)) > 0),
    client_id     INTEGER NOT NULL,
    devis_id        INTEGER UNIQUE,
    utilisateur_id         INTEGER,
    -- Correspondance : en_attente=draft, confirmee=validated, terminee=delivered, annulee=cancelled.
    statut          TEXT NOT NULL DEFAULT 'en_attente'
                    CHECK (statut IN ('en_attente', 'confirmee', 'terminee', 'annulee')),
    montant_remise INTEGER NOT NULL DEFAULT 0 CHECK (montant_remise >= 0),
    total           INTEGER NOT NULL DEFAULT 0 CHECK (total >= 0),
    date_creation      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now')),
    CONSTRAINT fk_order_customer
        FOREIGN KEY (client_id) REFERENCES clients(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_order_quote
        FOREIGN KEY (devis_id) REFERENCES devis(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_order_manager
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS lignes_commande (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id        INTEGER NOT NULL,
    produit_id      INTEGER NOT NULL,
    libelle           TEXT NOT NULL CHECK (length(trim(libelle)) > 0),
    quantite        INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire      INTEGER NOT NULL CHECK (prix_unitaire >= 0),
    CONSTRAINT fk_order_line_order
        FOREIGN KEY (commande_id) REFERENCES commandes(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_order_line_product
        FOREIGN KEY (produit_id) REFERENCES produits(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- Sécurité du compte : jetons hachés et à usage unique.
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now')),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS email_verification_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    email_cible TEXT NOT NULL COLLATE NOCASE,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now')),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS security_rate_limits (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    scope TEXT NOT NULL,
    subject_hash TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now'))
);

-- Journal dédié : utilisateur nullable pour tracer aussi les tentatives inconnues.
CREATE TABLE IF NOT EXISTS audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER DEFAULT NULL,
    action TEXT NOT NULL,
    entite TEXT NOT NULL,
    entite_id INTEGER DEFAULT NULL,
    details TEXT DEFAULT NULL,
    ip_address TEXT DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now')),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS commande_statuts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    ancien_statut TEXT DEFAULT NULL,
    nouveau_statut TEXT NOT NULL,
    utilisateur_id INTEGER DEFAULT NULL,
    date_changement TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now')),
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS journaux_audit (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id         INTEGER NOT NULL,
    action          TEXT NOT NULL CHECK (length(trim(action)) > 0),
    entite          TEXT NOT NULL CHECK (length(trim(entite)) > 0),
    entite_id       INTEGER NOT NULL,
    date_creation      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now')),
    CONSTRAINT fk_audit_user
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- Index utiles aux recherches et aux jointures.
CREATE INDEX IF NOT EXISTS idx_clients_utilisateur_id ON clients(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_produits_categorie_id ON produits(categorie_id);
CREATE INDEX IF NOT EXISTS idx_produits_nom ON produits(nom);
CREATE INDEX IF NOT EXISTS idx_devis_client_id ON devis(client_id);
CREATE INDEX IF NOT EXISTS idx_devis_statut ON devis(statut);
CREATE INDEX IF NOT EXISTS idx_devis_utilisateur_id ON devis(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_lignes_devis_devis_id ON lignes_devis(devis_id);
CREATE INDEX IF NOT EXISTS idx_commandes_client_id ON commandes(client_id);
CREATE INDEX IF NOT EXISTS idx_commandes_statut ON commandes(statut);
-- Accélère les indicateurs qui filtrent les commandes sur une période.
CREATE INDEX IF NOT EXISTS idx_commandes_date_creation ON commandes(date_creation);
CREATE INDEX IF NOT EXISTS idx_lignes_commande_commande_id ON lignes_commande(commande_id);
CREATE INDEX IF NOT EXISTS idx_journaux_audit_utilisateur_id ON journaux_audit(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_password_reset_user ON password_reset_tokens(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_email_verification_user ON email_verification_tokens(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_security_rate_limits_scope ON security_rate_limits(scope, subject_hash, created_at);
CREATE INDEX IF NOT EXISTS idx_audit_logs_date ON audit_logs(created_at);
CREATE INDEX IF NOT EXISTS idx_audit_logs_user ON audit_logs(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_audit_logs_action ON audit_logs(action);
CREATE INDEX IF NOT EXISTS idx_commande_statuts_commande ON commande_statuts(commande_id, date_changement);

-- Un devis envoyé doit contenir au moins une ligne.
CREATE TRIGGER IF NOT EXISTS trg_quote_sent_requires_lines
BEFORE UPDATE OF statut ON devis
WHEN NEW.statut = 'envoye'
 AND OLD.statut <> 'envoye'
 AND NOT EXISTS (SELECT 1 FROM lignes_devis WHERE devis_id = NEW.id)
BEGIN
    SELECT RAISE(ABORT, 'Un devis doit contenir au moins une ligne avant son envoi.');
END;

-- Une commande confirmée ou terminée doit contenir au moins une ligne.
CREATE TRIGGER IF NOT EXISTS trg_order_confirmed_requires_lines
BEFORE UPDATE OF statut ON commandes
WHEN NEW.statut IN ('confirmee', 'terminee')
 AND OLD.statut NOT IN ('confirmee', 'terminee')
 AND NOT EXISTS (SELECT 1 FROM lignes_commande WHERE commande_id = NEW.id)
BEGIN
    SELECT RAISE(ABORT, 'Une commande doit contenir au moins une ligne avant confirmation.');
END;

-- Les changements de statut suivent le cycle de vie d'une commande.
CREATE TRIGGER IF NOT EXISTS trg_order_status_transition
BEFORE UPDATE OF statut ON commandes
WHEN NEW.statut <> OLD.statut
 AND NOT (
     (OLD.statut = 'en_attente' AND NEW.statut IN ('confirmee', 'annulee'))
  OR (OLD.statut = 'confirmee' AND NEW.statut IN ('terminee', 'annulee'))
 )
BEGIN
    SELECT RAISE(ABORT, 'Changement de statut de commande invalide.');
END;

-- Les lignes ne sont modifiables que tant que la commande est en attente.
CREATE TRIGGER IF NOT EXISTS trg_order_line_pending_insert
BEFORE INSERT ON lignes_commande
WHEN (SELECT statut FROM commandes WHERE id = NEW.commande_id) <> 'en_attente'
BEGIN
    SELECT RAISE(ABORT, 'Les lignes d’une commande non modifiable ne peuvent pas changer.');
END;

CREATE TRIGGER IF NOT EXISTS trg_order_line_pending_update
BEFORE UPDATE ON lignes_commande
WHEN (SELECT statut FROM commandes WHERE id = OLD.commande_id) <> 'en_attente'
  OR (SELECT statut FROM commandes WHERE id = NEW.commande_id) <> 'en_attente'
BEGIN
    SELECT RAISE(ABORT, 'Les lignes d’une commande non modifiable ne peuvent pas changer.');
END;

CREATE TRIGGER IF NOT EXISTS trg_order_line_pending_delete
BEFORE DELETE ON lignes_commande
WHEN (SELECT statut FROM commandes WHERE id = OLD.commande_id) <> 'en_attente'
BEGIN
    SELECT RAISE(ABORT, 'Les lignes d’une commande non modifiable ne peuvent pas changer.');
END;

-- Le client d'une commande issue d'un devis doit être le même que celui du devis.
CREATE TRIGGER IF NOT EXISTS trg_order_quote_customer_match_insert
BEFORE INSERT ON commandes
WHEN NEW.devis_id IS NOT NULL
 AND (SELECT client_id FROM devis WHERE id = NEW.devis_id) <> NEW.client_id
BEGIN
    SELECT RAISE(ABORT, 'Le client de la commande doit être celui du devis.');
END;

CREATE TRIGGER IF NOT EXISTS trg_order_quote_customer_match_update
BEFORE UPDATE OF devis_id, client_id ON commandes
WHEN NEW.devis_id IS NOT NULL
 AND (SELECT client_id FROM devis WHERE id = NEW.devis_id) <> NEW.client_id
BEGIN
    SELECT RAISE(ABORT, 'Le client de la commande doit être celui du devis.');
END;

-- Calcul automatique des totaux des devis à partir des lignes.
CREATE TRIGGER IF NOT EXISTS trg_quote_line_insert_total
AFTER INSERT ON lignes_devis
BEGIN
    UPDATE devis
       SET total = MAX(0, (SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
                           FROM lignes_devis WHERE devis_id = NEW.devis_id) - montant_remise),
           date_mise_a_jour = strftime('%Y-%m-%dT%H:%M:%fZ', 'now')
     WHERE id = NEW.devis_id;
END;

CREATE TRIGGER IF NOT EXISTS trg_quote_line_update_total
AFTER UPDATE OF devis_id, quantite, prix_unitaire ON lignes_devis
BEGIN
    UPDATE devis
       SET total = MAX(0, (SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
                           FROM lignes_devis WHERE devis_id = OLD.devis_id) - montant_remise),
           date_mise_a_jour = strftime('%Y-%m-%dT%H:%M:%fZ', 'now')
     WHERE id = OLD.devis_id;
    UPDATE devis
       SET total = MAX(0, (SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
                           FROM lignes_devis WHERE devis_id = NEW.devis_id) - montant_remise),
           date_mise_a_jour = strftime('%Y-%m-%dT%H:%M:%fZ', 'now')
     WHERE id = NEW.devis_id;
END;

CREATE TRIGGER IF NOT EXISTS trg_quote_line_delete_total
AFTER DELETE ON lignes_devis
BEGIN
    UPDATE devis
       SET total = MAX(0, (SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
                           FROM lignes_devis WHERE devis_id = OLD.devis_id) - montant_remise),
           date_mise_a_jour = strftime('%Y-%m-%dT%H:%M:%fZ', 'now')
     WHERE id = OLD.devis_id;
END;

CREATE TRIGGER IF NOT EXISTS trg_quote_discount_update_total
AFTER UPDATE OF montant_remise ON devis
BEGIN
    UPDATE devis
       SET total = MAX(0, (SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
                           FROM lignes_devis WHERE devis_id = NEW.id) - NEW.montant_remise)
     WHERE id = NEW.id;
END;

-- Calcul automatique des totaux des commandes à partir des lignes.
CREATE TRIGGER IF NOT EXISTS trg_order_line_insert_total
AFTER INSERT ON lignes_commande
BEGIN
    UPDATE commandes
       SET total = MAX(0, (SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
                           FROM lignes_commande WHERE commande_id = NEW.commande_id) - montant_remise)
     WHERE id = NEW.commande_id;
END;

CREATE TRIGGER IF NOT EXISTS trg_order_line_update_total
AFTER UPDATE OF commande_id, quantite, prix_unitaire ON lignes_commande
BEGIN
    UPDATE commandes
       SET total = MAX(0, (SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
                           FROM lignes_commande WHERE commande_id = OLD.commande_id) - montant_remise)
     WHERE id = OLD.commande_id;
    UPDATE commandes
       SET total = MAX(0, (SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
                           FROM lignes_commande WHERE commande_id = NEW.commande_id) - montant_remise)
     WHERE id = NEW.commande_id;
END;

CREATE TRIGGER IF NOT EXISTS trg_order_line_delete_total
AFTER DELETE ON lignes_commande
BEGIN
    UPDATE commandes
       SET total = MAX(0, (SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
                           FROM lignes_commande WHERE commande_id = OLD.commande_id) - montant_remise)
     WHERE id = OLD.commande_id;
END;

CREATE TRIGGER IF NOT EXISTS trg_order_discount_update_total
AFTER UPDATE OF montant_remise ON commandes
BEGIN
    UPDATE commandes
       SET total = MAX(0, (SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
                           FROM lignes_commande WHERE commande_id = NEW.id) - NEW.montant_remise)
     WHERE id = NEW.id;
END;



-- Toute modification de rôle est tracée, même si elle provient d'une requête SQL.
CREATE TRIGGER IF NOT EXISTS trg_audit_role_change
AFTER UPDATE OF role ON utilisateurs
WHEN OLD.role <> NEW.role
BEGIN
    INSERT INTO audit_logs(utilisateur_id, action, entite, entite_id, details)
    VALUES (NEW.id, 'CHANGEMENT_ROLE', 'Utilisateur', NEW.id,
        json_object('ancien_role', OLD.role, 'nouveau_role', NEW.role));
END;
