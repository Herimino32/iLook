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

## Statuts
- Devis : `en_attente`, `brouillon`, `envoye`, `accepte`, `refuse`, `expire`.
- Commandes : `en_attente`, `confirmee`, `terminee`, `annulee`.
- Rôles : `client`, `gestionnaire`, `administrateur`.

Les montants sont stockés en entiers en Ariary (Ar). Cette version ne gère ni stock, ni mouvements de stock, ni paiements.

**Important :** les noms des tables, colonnes et statuts ayant changé, les requêtes SQL et le code PHP qui utilisent l'ancienne base doivent être adaptés.

Comptes de démonstration : `sarah@ilook.test`, `jean@ilook.test`, `admin@ilook.test`. Mot de passe commun : `Demo123!` (réservé aux tests locaux).
