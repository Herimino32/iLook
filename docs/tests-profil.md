# Vérification du profil

Les commandes HTTP ci-dessous nécessitent de lancer l’application depuis la racine du projet avec `composer start`, puis d’ouvrir `http://localhost:8000`. Le test automatisé `bash docs/tests/profil.sh` utilise des comptes temporaires et ne modifie pas les comptes de démonstration.

Pour repartir des données de démonstration, lancer depuis la racine :

```sh
php app/database/migrate.php --fresh --seed
```

Cette commande réinitialise la base et efface les données locales. Elle est à utiliser seulement si cette perte est voulue.

## Parcours manuel

1. Se connecter avec `sarah@ilook.test` et le mot de passe `Demo123!`, puis ouvrir **Mon profil**.
2. Modifier le nom et enregistrer : le nouveau nom doit s’afficher.
3. Tenter de remplacer l’adresse par `jean@ilook.test` : la modification doit être refusée. Essayer ensuite une nouvelle adresse à soi sans mot de passe actuel : refus attendu ; refaire avec le mot de passe actuel : redirection puis nouvelle adresse affichée.
4. Dans le formulaire du mot de passe, saisir l’ancien mot de passe, un nouveau mot de passe valide et sa confirmation. Se déconnecter et vérifier que l’ancien est refusé et le nouveau accepté.
5. Pour le test du rôle : dans le navigateur, ouvrir **Inspecter**, repérer le formulaire « Informations personnelles », puis ajouter dedans `<input type="hidden" name="role" value="administrateur">`. Envoyer le formulaire et ouvrir `/tableau-de-bord` : l'accès doit répondre **403** et le profil doit toujours afficher `client`. Refaire l’essai sur le formulaire de mot de passe.
6. Vérifier dans SQLite que Sarah conserve son rôle `client` et que son nom n’a pas changé. Ne pas exécuter la réinitialisation sur une base contenant des données à garder.
7. Pour vérifier la même falsification avec `curl`, garder le cookie de la session connectée et récupérer le jeton CSRF du formulaire de profil :

```sh
curl -i -b /tmp/ilook-cookies.txt -c /tmp/ilook-cookies.txt \
  --data-urlencode 'csrf=JETON_RECUPERE' \
  --data-urlencode 'nom=Sarah Rabe' \
  --data-urlencode 'email=sarah@ilook.test' \
  --data-urlencode 'role=administrateur' \
  http://localhost:8000/profil
curl -i -b /tmp/ilook-cookies.txt http://localhost:8000/tableau-de-bord
```

La première requête doit rediriger après mise à jour ; la seconde doit répondre **403**. Pour lire le rôle enregistré, depuis la racine : `sqlite3 app/database/ilook.sqlite "SELECT id, nom, email, role FROM utilisateurs WHERE email = 'sarah@ilook.test';"`.
8. Si tu veux remettre les données de démonstration à l’état initial, lance `php app/database/migrate.php --fresh --seed` après avoir vérifié que les données locales peuvent être effacées.

Un exemple de vérification avec `curl` (une session et un jeton CSRF sont nécessaires) :

```sh
curl -i -c /tmp/ilook-cookies.txt http://localhost:8000/connexion
# Après récupération du jeton csrf dans le formulaire :
curl -i -b /tmp/ilook-cookies.txt -c /tmp/ilook-cookies.txt \
  --data-urlencode 'csrf=JETON_RECUPERE' \
  --data-urlencode 'email=sarah@ilook.test' \
  --data-urlencode 'mot_de_passe=Demo123!' \
  http://localhost:8000/connexion
curl -i -b /tmp/ilook-cookies.txt http://localhost:8000/profil
```

## Résultats à compléter

| # | Test | Attendu | Résultat | Remarque |
|---|---|---|---|---|
| 1 | Visiteur ouvre `/profil` | Redirection vers la connexion |  |  |
| 2 | Profil d’un utilisateur connecté | Nom, e-mail et rôle affichés, rôle non éditable |  |  |
| 3 | Changement du nom | Enregistré pour le compte connecté |  |  |
| 4 | E-mail déjà utilisé ou sans mot de passe actuel | Refus avec message utilisateur |  |  |
| 5 | Changement du mot de passe | Ancien vérifié, nouveau utilisable |  |  |
| 6 | Ajout de `role=administrateur` à une requête | Rôle inchangé, accès gestionnaire toujours refusé |  |  |
