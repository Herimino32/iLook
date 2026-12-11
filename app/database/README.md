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


## Sécurité du compte et traçabilité (niveau 3, partie 1)

- `php app/database/migrate.php` applique le schéma et les migrations additives sans supprimer les données existantes.
- `php app/database/migrate.php --seed` ajoute les données de démonstration uniquement si la base est vide.
- `php app/database/migrate.php --fresh --seed` recrée entièrement la base : cette commande est destructive.
- `password_reset_tokens` et `email_verification_tokens` ne conservent que les empreintes SHA-256 des jetons ; les jetons expirent et sont à usage unique.
- `security_rate_limits` limite les demandes de réinitialisation et de renvoi de vérification.
- `audit_logs` contient les actions sensibles et ne doit jamais recevoir de mot de passe ou de jeton.
- `commande_statuts` conserve les transitions de statut et l'utilisateur qui les a déclenchées.

En environnement de développement, les e-mails sont simulés : les liens sont écrits dans `app/log/mail.log`. Ouvrir le lien dans le navigateur local pour valider l'opération. En production, remplacer `MailSimule` par un transport e-mail configuré (SMTP) et utiliser HTTPS.
