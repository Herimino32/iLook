<?php
// Usage : php app/database/migrate.php --fresh --seed
// ATTENTION : --fresh efface la base. Les clients ajoutés à la main seront perdus.
$dir = __DIR__;
$dbFile = $dir . '/ilook.sqlite';

if (in_array('--fresh', $argv, true) && file_exists($dbFile)) {
    unlink($dbFile);
}

$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');

$pdo->exec(file_get_contents($dir . '/schema.sql'));
echo "Schéma créé.\n";

if (in_array('--seed', $argv, true)) {
    $n = (int) $pdo->query('SELECT COUNT(*) FROM utilisateurs')->fetchColumn();
    if ($n > 0) {
        exit("Base déjà remplie : relancez avec --fresh.\n");
    }
    $pdo->exec(file_get_contents($dir . '/seed.sql'));
    echo "Données de démonstration ajoutées.\n";
}