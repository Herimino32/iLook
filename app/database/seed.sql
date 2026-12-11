PRAGMA foreign_keys = ON;

-- =========================================================
-- Données de démonstration iLook
-- Comptes de test : mots de passe à définir via mot_de_passe_hash()
-- Mot de passe commun des trois comptes de démonstration : Demo123!
-- Hash généré avec PHP mot_de_passe_hash(..., PASSWORD_DEFAULT).
-- =========================================================

INSERT INTO utilisateurs (id, nom, email, mot_de_passe_hash, role) VALUES
(1, 'Sarah Rabe', 'sarah@ilook.test', '$2y$12$S1bzwLtPMdwVG5WURWHDRu1LWvu.N5cSh5FmiKqYhd5viJbmV6sSu', 'client'),
(2, 'Jean Rakoto', 'jean@ilook.test', '$2y$12$S1bzwLtPMdwVG5WURWHDRu1LWvu.N5cSh5FmiKqYhd5viJbmV6sSu', 'gestionnaire'),
(3, 'Admin iLook', 'admin@ilook.test', '$2y$12$S1bzwLtPMdwVG5WURWHDRu1LWvu.N5cSh5FmiKqYhd5viJbmV6sSu', 'administrateur');

INSERT INTO clients
(id, prenom, nom_famille, telephone, email, adresse, date_naissance, notes, utilisateur_id)
VALUES
(1, 'Sarah', 'Rabe', '0340000001', 'sarah@ilook.test', 'Antananarivo', '2002-05-14', NULL, 1);

INSERT INTO categories (id, nom, type, description) VALUES
(1, 'Montures optiques', 'monture_optique', 'Montures destinées aux lunettes correctrices.'),
(2, 'Montures solaires', 'monture_solaire', 'Lunettes de soleil.'),
(3, 'Verres correcteurs', 'verre', 'Verres destinés à la correction visuelle.'),
(4, 'Accessoires', 'accessoire', 'Étuis, lingettes et accessoires optiques.');

INSERT INTO produits
(id, categorie_id, reference, nom, marque, modele, description, matiere, couleur, taille, genre, prix_achat, prix_vente, photo)
VALUES
(1, 1, 'MT001', 'Monture Aviator noire', 'Ray-Ban', 'Aviator', 'Monture optique style aviateur.', 'Métal', 'Noir', '55', 'unisexe', 100000, 160000, 'assets/images/produits/mt001.jpg'),
(2, 1, 'MT002', 'Monture Round dorée', 'Ray-Ban', 'Round', 'Monture ronde en métal.', 'Métal', 'Or', '52', 'unisexe', 90000, 145000, 'assets/images/produits/mt002.jpg'),
(3, 2, 'MS001', 'Lunettes solaires Classic', 'Vogue', 'Classic', 'Monture solaire classique.', 'Acétate', 'Marron', '54', 'femme', 75000, 120000, 'assets/images/produits/ms001.jpg'),
(4, 3, 'VR001', 'Verre unifocal', 'Essilor', 'Standard', 'Verre correcteur unifocal, prix unitaire.', NULL, 'Transparent', NULL, 'unisexe', 40000, 80000, 'assets/images/produits/vr001.jpg'),
(5, 4, 'AC001', 'Étui à lunettes', 'iLook', 'Étui classique', 'Étui de protection pour lunettes.', 'Similicuir', 'Noir', NULL, 'unisexe', 8000, 15000, 'assets/images/produits/ac001.jpg');

-- Demande de devis en attente, créée par Sarah.
INSERT INTO devis
(id, numero, client_id, utilisateur_id, statut, note_demande, montant_remise, date_validite)
VALUES
(1, 'DEV-2026-001', 1, NULL, 'en_attente', 'Je souhaite une paire de lunettes avec des verres correcteurs.', 0, NULL);

INSERT INTO lignes_devis (devis_id, produit_id, libelle, quantite, prix_unitaire) VALUES
(1, 1, 'Monture Aviator noire', 1, 160000),
(1, 4, 'Verre unifocal', 2, 80000);

-- Deuxième devis envoyé par le gestionnaire, pour illustrer le cycle complet.
INSERT INTO devis
(id, numero, client_id, utilisateur_id, statut, note_demande, montant_remise, date_validite)
VALUES
(2, 'DEV-2026-002', 1, 2, 'brouillon', 'Proposition pour une monture et des verres.', 10000, '2026-12-31');

INSERT INTO lignes_devis (devis_id, produit_id, libelle, quantite, prix_unitaire) VALUES
(2, 2, 'Monture Round dorée', 1, 145000),
(2, 4, 'Verre unifocal', 2, 80000);

UPDATE devis SET statut = 'envoye' WHERE id = 2;

-- Commande directe de démonstration, sans devis.
INSERT INTO commandes
(id, numero, client_id, devis_id, utilisateur_id, statut, montant_remise)
VALUES
(1, 'CMD-2026-001', 1, NULL, 2, 'en_attente', 0);

INSERT INTO lignes_commande (commande_id, produit_id, libelle, quantite, prix_unitaire) VALUES
(1, 5, 'Étui à lunettes', 1, 15000);

UPDATE commandes SET statut = 'confirmee' WHERE id = 1;

INSERT INTO journaux_audit (utilisateur_id, action, entite, entite_id) VALUES
(2, 'CREATION', 'Devis', 2),
(2, 'ENVOI', 'Devis', 2),
(2, 'CREATION', 'Commande', 1);

-- Les comptes de démonstration sont pré-vérifiés pour permettre les tests de connexion.
UPDATE utilisateurs SET email_verified_at = COALESCE(email_verified_at, date_creation);

-- Historique initial de la commande de démonstration.
INSERT INTO commande_statuts (commande_id, ancien_statut, nouveau_statut, utilisateur_id, date_changement)
SELECT id, NULL, statut, utilisateur_id, date_creation FROM commandes;
