<?php
// Usage : php app/database/migrate.php [--seed] [--fresh]
// --fresh est destructif : il supprime le fichier SQLite avant de le recréer.
$dir = __DIR__;
$dbFile = $dir . '/ilook.sqlite';

if (in_array('--fresh', $argv, true) && is_file($dbFile)) {
    unlink($dbFile);
}

$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(file_get_contents($dir . '/schema.sql'));

// Migration additive pour les bases déjà existantes.
$colonnes = $pdo->query('PRAGMA table_info(utilisateurs)')->fetchAll(PDO::FETCH_COLUMN, 1);
$colonnesProduits = $pdo->query('PRAGMA table_info(produits)')->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('stock', $colonnesProduits, true)) {
    $pdo->exec('ALTER TABLE produits ADD COLUMN stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0)');
}
if (!in_array('email_verified_at', $colonnes, true)) {
    $pdo->exec('ALTER TABLE utilisateurs ADD COLUMN email_verified_at TEXT DEFAULT NULL');
    // Les comptes antérieurs à cette fonctionnalité sont considérés comme historiques/validés.
    $pdo->exec("UPDATE utilisateurs SET email_verified_at = date_creation WHERE email_verified_at IS NULL");
}
if (!in_array('pending_email', $colonnes, true)) {
    $pdo->exec('ALTER TABLE utilisateurs ADD COLUMN pending_email TEXT DEFAULT NULL COLLATE NOCASE');
}
// Historise l'état initial des commandes déjà présentes avant l'activation du suivi.
$pdo->exec("INSERT INTO commande_statuts(commande_id, ancien_statut, nouveau_statut, utilisateur_id, date_changement)
    SELECT c.id, NULL, c.statut, c.utilisateur_id, c.date_creation FROM commandes c
    WHERE NOT EXISTS (SELECT 1 FROM commande_statuts h WHERE h.commande_id=c.id)");

echo "Schéma et migrations appliqués.\n";

if (in_array('--seed', $argv, true)) {
    $n = (int) $pdo->query('SELECT COUNT(*) FROM utilisateurs')->fetchColumn();
    if ($n > 0) {
        exit("Base déjà remplie : utilisez --fresh uniquement si vous acceptez de perdre les données.\n");
    }
    $pdo->exec(file_get_contents($dir . '/seed.sql'));
    echo "Données de démonstration ajoutées.\n";
}
