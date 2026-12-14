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
(id, categorie_id, reference, nom, marque, modele, description, matiere, couleur, taille, genre, prix_achat, prix_vente, stock, photo)
VALUES
(1, 1, 'MT001', 'Monture Aviator noire', 'Ray-Ban', 'Aviator', 'Monture optique style aviateur.', 'Métal', 'Noir', '55', 'unisexe', 100000, 160000, 18, 'assets/images/produits/monture.svg'),
(2, 1, 'MT002', 'Monture Round dorée', 'Ray-Ban', 'Round', 'Monture ronde en métal.', 'Métal', 'Or', '52', 'unisexe', 90000, 145000, 12, 'assets/images/produits/monture.svg'),
(3, 2, 'MS001', 'Lunettes solaires Classic', 'Vogue', 'Classic', 'Monture solaire classique.', 'Acétate', 'Marron', '54', 'femme', 75000, 120000, 15, 'assets/images/produits/solaire.svg'),
(4, 3, 'VR001', 'Verre unifocal', 'Essilor', 'Standard', 'Verre correcteur unifocal, prix unitaire.', NULL, 'Transparent', NULL, 'unisexe', 40000, 80000, 40, 'assets/images/produits/verre.svg'),
(5, 4, 'AC001', 'Étui à lunettes', 'iLook', 'Étui classique', 'Étui de protection pour lunettes.', 'Similicuir', 'Noir', NULL, 'unisexe', 8000, 15000, 30, 'assets/images/produits/accessoire.svg'),
(6, 1, 'MT003', 'Monture rectangulaire écaille', 'iLook', 'Urban', 'Monture légère au motif écaille.', 'Acétate', 'Écaille', '54', 'unisexe', 48000, 89000, 14, 'assets/images/produits/monture.svg'),
(7, 1, 'MT004', 'Monture ronde argentée', 'Lunettes & Co', 'Luna', 'Monture ronde fine et élégante.', 'Métal', 'Argent', '50', 'femme', 62000, 110000, 9, 'assets/images/produits/monture.svg'),
(8, 1, 'MT005', 'Monture enfant bleue', 'Petit Regard', 'Mini', 'Monture résistante adaptée aux enfants.', 'Acétate', 'Bleu', '46', 'enfant', 35000, 69000, 20, 'assets/images/produits/monture.svg'),
(9, 1, 'MT006', 'Monture carrée havane', 'iLook', 'Havane', 'Monture carrée au coloris havane.', 'Acétate', 'Havane', '53', 'homme', 53000, 98000, 11, 'assets/images/produits/monture.svg'),
(10, 1, 'MT007', 'Monture papillon bordeaux', 'Vogue', 'Muse', 'Monture féminine aux branches fines.', 'Acétate', 'Bordeaux', '52', 'femme', 68000, 125000, 7, 'assets/images/produits/monture.svg'),
(11, 2, 'MS002', 'Lunettes solaires aviateur', 'Ray-Ban', 'Pilot', 'Lunettes solaires à verres teintés.', 'Métal', 'Noir', '58', 'unisexe', 105000, 175000, 8, 'assets/images/produits/solaire.svg'),
(12, 2, 'MS003', 'Lunettes solaires rondes', 'iLook', 'Sun Round', 'Lunettes de soleil au style rétro.', 'Métal', 'Doré', '51', 'unisexe', 47000, 92000, 16, 'assets/images/produits/solaire.svg'),
(13, 2, 'MS004', 'Lunettes solaires enfant', 'Petit Regard', 'Sun Mini', 'Protection solaire pour enfant.', 'Acétate', 'Rouge', '47', 'enfant', 32000, 65000, 13, 'assets/images/produits/solaire.svg'),
(14, 2, 'MS005', 'Lunettes polarisées sport', 'Sport Vision', 'Active', 'Monture sportive avec verres polarisés.', 'Composite', 'Noir', '57', 'homme', 88000, 149000, 6, 'assets/images/produits/solaire.svg'),
(15, 2, 'MS006', 'Lunettes solaires écaille', 'Vogue', 'Sienna', 'Lunettes solaires en acétate écaille.', 'Acétate', 'Écaille', '55', 'femme', 79000, 132000, 10, 'assets/images/produits/solaire.svg'),
(16, 3, 'VR002', 'Verre progressif confort', 'Essilor', 'Progressif', 'Verre progressif, prix unitaire.', NULL, 'Transparent', NULL, 'unisexe', 95000, 180000, 24, 'assets/images/produits/verre.svg'),
(17, 3, 'VR003', 'Verre antireflet', 'OptiPlus', 'Clair', 'Verre correcteur avec traitement antireflet.', NULL, 'Transparent', NULL, 'unisexe', 55000, 105000, 32, 'assets/images/produits/verre.svg'),
(18, 3, 'VR004', 'Verre solaire correcteur', 'Essilor', 'Solaire RX', 'Verre teinté avec correction, prix unitaire.', NULL, 'Brun', NULL, 'unisexe', 70000, 135000, 18, 'assets/images/produits/verre.svg'),
(19, 3, 'VR005', 'Verre filtre lumière bleue', 'OptiPlus', 'Écran', 'Verre conçu pour le confort devant écran.', NULL, 'Transparent', NULL, 'unisexe', 60000, 115000, 27, 'assets/images/produits/verre.svg'),
(20, 3, 'VR006', 'Verre aminci premium', 'Essilor', 'Thin', 'Verre aminci, prix unitaire.', NULL, 'Transparent', NULL, 'unisexe', 120000, 220000, 12, 'assets/images/produits/verre.svg'),
(21, 4, 'AC002', 'Étui rigide bordeaux', 'iLook', 'Étui Protect', 'Étui rigide pour protéger les lunettes.', 'Similicuir', 'Bordeaux', NULL, 'unisexe', 11000, 22000, 25, 'assets/images/produits/accessoire.svg'),
(22, 4, 'AC003', 'Chiffon microfibre', 'iLook', 'Clean', 'Chiffon doux pour nettoyer les verres.', 'Microfibre', 'Beige', NULL, 'unisexe', 2000, 5000, 80, 'assets/images/produits/accessoire.svg'),
(23, 4, 'AC004', 'Spray nettoyant optique', 'iLook', 'Spray 30 ml', 'Solution de nettoyage pour verres optiques.', NULL, 'Transparent', NULL, 'unisexe', 3500, 8000, 45, 'assets/images/produits/accessoire.svg'),
(24, 4, 'AC005', 'Cordon pour lunettes', 'iLook', 'Cordon Classic', 'Cordon pratique pour garder ses lunettes à portée.', 'Textile', 'Noir', NULL, 'unisexe', 4000, 9000, 36, 'assets/images/produits/accessoire.svg'),
(25, 4, 'AC006', 'Kit entretien lunettes', 'iLook', 'Kit Care', 'Kit de nettoyage avec chiffon et spray.', NULL, 'Noir', NULL, 'unisexe', 6000, 14000, 22, 'assets/images/produits/accessoire.svg');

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
