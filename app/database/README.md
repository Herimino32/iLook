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
Depuis le dossier contenant les fichiers :
```bash
sqlite3 ilook.sqlite < schema.sql
sqlite3 ilook.sqlite < seed.sql
```
Pour recréer une base vide, supprimer `ilook.sqlite` avant ces commandes.



## Statuts
- Devis : `en_attente`, `brouillon`, `envoye`, `accepte`, `refuse`, `expire`.
- Commandes : `en_attente`, `confirmee`, `terminee`, `annulee`.
- Rôles : `client`, `gestionnaire`, `administrateur`.

Les montants sont stockés en entiers en Ariary (Ar). Cette version ne gère ni stock, ni mouvements de stock, ni paiements.

**Important :** les noms des tables, colonnes et statuts ayant changé, les requêtes SQL et le code PHP qui utilisent l'ancienne base doivent être adaptés.

Comptes de démonstration : `sarah@ilook.test`, `jean@ilook.test`, `admin@ilook.test`. Mot de passe commun : `Demo123!` (réservé aux tests locaux).
