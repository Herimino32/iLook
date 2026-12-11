# Plan de tests — Niveau 3, partie 1

Les tests ci-dessous doivent être exécutés sur une base de test, après `php app/database/migrate.php`. Les comptes de démonstration sont pré-vérifiés ; le mot de passe indiqué dans `app/database/seed.sql` est `Demo123!`.

## Préparation

1. Sauvegarder `app/database/ilook.sqlite`.
2. Exécuter `php app/database/migrate.php` (ne pas utiliser `--fresh` sur une base contenant des données à conserver).
3. Démarrer l'application avec `composer start` ou `php -S localhost:8000 -t public`.
4. Les e-mails de test sont simulés dans `app/log/mail.log`. Ouvrir le lien complet du dernier message dans le navigateur.

## Mot de passe oublié

| Cas | Action | Résultat attendu |
|---|---|---|
| Adresse existante | Demander une réinitialisation | Message générique ; lien ajouté au journal mail |
| Adresse inconnue | Refaire la demande | Même message générique ; aucun lien créé |
| Jeton valide | Ouvrir le lien et saisir un nouveau mot de passe | Mot de passe modifié et redirection vers connexion |
| Jeton réutilisé | Rejouer le même lien après succès | Refus : lien invalide, expiré ou déjà utilisé |
| Jeton expiré | Modifier `expires_at` en base pour le mettre dans le passé, puis ouvrir le lien | Refus |
| Limite | Envoyer plus de 3 demandes pour la même adresse en 15 minutes | La limite est appliquée sans révéler si le compte existe |

## Vérification de l'adresse e-mail

| Cas | Action | Résultat attendu |
|---|---|---|
| Inscription | Créer un compte avec une nouvelle adresse | Lien écrit dans `app/log/mail.log` ; `email_verified_at` reste NULL |
| Connexion non vérifiée | Essayer de se connecter avant confirmation | Connexion refusée avec invitation à vérifier l'adresse |
| Confirmation | Ouvrir le lien reçu | `email_verified_at` renseigné ; connexion possible |
| Réutilisation | Réouvrir le même lien | Refus du jeton déjà utilisé |
| Renvoi | Demander le renvoi du lien | Réponse générique ; nouveau lien si le compte n'est pas vérifié |
| Changement d'adresse | Depuis le profil, demander une nouvelle adresse | L'ancienne adresse reste active ; `pending_email` est renseigné |
| Confirmation de la nouvelle adresse | Ouvrir le nouveau lien | La nouvelle adresse remplace l'ancienne et le profil client est synchronisé |

## Journal des actions sensibles

1. Se connecter avec un mauvais mot de passe et vérifier `CONNEXION_ECHOUEE` dans `audit_logs`.
2. Se connecter correctement et vérifier `CONNEXION_REUSSIE`.
3. Avec un gestionnaire, supprimer logiquement un client ou produit puis vérifier `SUPPRESSION_LOGIQUE`.
4. Avec un administrateur, effectuer une suppression définitive autorisée et vérifier `SUPPRESSION_DEFINITIVE`.
5. Modifier le rôle d'un compte dans une base de test et vérifier le déclencheur `CHANGEMENT_ROLE`.
6. Ouvrir `/admin/journal` avec l'administrateur : la liste doit être paginée et filtrable.
7. Ouvrir `/admin/journal` avec un client ou un gestionnaire : réponse 403.
8. Vérifier qu'aucun mot de passe ni jeton brut n'apparaît dans `audit_logs`.

## Historique des statuts de commande

1. Créer une commande : l'historique doit contenir son statut initial `en_attente`.
2. Avec un gestionnaire, passer `en_attente` à `confirmee` : une ligne doit être ajoutée.
3. Passer `confirmee` à `terminee` ou `annulee` : une nouvelle ligne doit être ajoutée.
4. Tenter une transition inverse ou non prévue : refus côté modèle et par le déclencheur SQLite.
5. Vérifier que le détail de commande affiche l'historique du plus ancien au plus récent.
6. Tenter le changement de statut avec un compte client : refus 403.

## Contrôles techniques déjà réalisés lors de la préparation

- `php -l` sur les fichiers PHP du projet.
- Exécution de `schema.sql` et `seed.sql` avec SQLite/Python.
- Réexécution du schéma pour contrôler son idempotence.
- Vérification du déclencheur de changement de rôle, de l'usage unique d'un jeton et du blocage d'une transition de statut invalide.
- Simulation de la migration d'une base créée avec le schéma antérieur.

Les scénarios HTTP et navigateur doivent être exécutés par les deux membres et les résultats constatés doivent être reportés dans `Avancement_binome_niveau3_partie1.md`.
