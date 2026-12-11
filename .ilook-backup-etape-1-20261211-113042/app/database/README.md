# iLook — Base de données SQLite (version française)

Cette version utilise des noms français pour les tables, les colonnes et les statuts.

## Tables
- `utilisateurs` : comptes et rôles
- `clients` : profils des clients
- `categories` : catégories du catalogue
- `produits` : montures, verres et accessoires
- `devis` : demandes et propositions de devis
- `lignes_devis` : détail des devis
- `commandes` : commandes
- `lignes_commande` : détail des commandes
- `journaux_audit` : historique des actions (table avancée)

## Création ou réinitialisation
Depuis la racine du projet, exécuter :
```bash
php app/database/migrate.php --fresh --seed
```
`--fresh` supprime puis recrée la base ; `--seed` ajoute les données de démonstration.
Le fichier `ilook.sqlite` n'est pas versionné : chaque membre du binôme le crée avec cette commande.
**Attention :** `--fresh` efface les données saisies à la main.

## Données de démonstration du tableau de bord
Après la migration, générer des commandes et des devis répartis sur les 90 derniers jours :
```bash
php app/database/demo_data.php --jours=90 --nb=60
```
Le script ajoute des données préfixées `DEMO-` et ne purge rien. Pour revenir à un jeu propre, exécuter `php app/database/migrate.php --fresh --seed` (cette commande efface les données locales). Pour générer sur une copie, préciser par exemple `--base=/tmp/ilook.sqlite`.

## Statuts
- Devis : `en_attente`, `brouillon`, `envoye`, `accepte`, `refuse`, `expire`.
- Commandes : `en_attente`, `confirmee`, `terminee`, `annulee`.
- Rôles : `client`, `gestionnaire`, `administrateur`.

Les montants sont stockés en entiers en Ariary (Ar). Cette version ne gère ni stock, ni mouvements de stock, ni paiements.

**Important :** les noms des tables, colonnes et statuts ayant changé, les requêtes SQL et le code PHP qui utilisent l'ancienne base doivent être adaptés.

Comptes de démonstration : `sarah@ilook.test`, `jean@ilook.test`, `admin@ilook.test`. Mot de passe commun : `Demo123!` (réservé aux tests locaux).
