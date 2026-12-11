# Procédure manuelle — tableau de bord

1. Depuis la racine, exécuter `php app/database/migrate.php --fresh --seed`. Résultat attendu : schéma et comptes de démonstration recréés ; cette commande efface la base locale.
2. Exécuter `php app/database/demo_data.php --jours=90 --nb=60`. Résultat attendu : commandes de démonstration dans les quatre statuts et devis avec plusieurs états.
3. Lancer `composer start`. Résultat attendu : le serveur local écoute sur le port 8000.
4. Ouvrir `http://localhost:8000`, se connecter avec `jean@ilook.test` / `Demo123!`, puis cliquer sur « Tableau de bord ». Résultat attendu : page gestionnaire avec cinq indicateurs, deux graphiques et une date de calcul.
5. Lire les cinq cartes et leurs définitions. Résultat attendu : CA limité aux commandes confirmées ou terminées ; commandes du jour sans annulations ; attentes et demandes sans limite de période ; conversion calculée sur les devis proposés.
6. Choisir « 7 derniers jours », « Mois en cours », puis « Période personnalisée ». Résultat attendu : l’adresse reflète les paramètres ; rafraîchir ou revenir en arrière conserve la sélection.
7. Taper une période invalide dans l’adresse, par exemple `?periode=perso&du=2026-02-30&au=2026-03-01`. Résultat attendu : message de repli aux 30 derniers jours, sans détail technique.
8. Ouvrir « Voir les données » sous les graphiques puis suivre les raccourcis. Résultat attendu : tableau des valeurs accessible et ouverture des listes correspondantes.
9. Pour vérifier le CA, ouvrir `/commandes`, additionner les champs « total » des commandes `confirmee` et `terminee` qui se trouvent dans la même période locale, puis comparer la somme. La liste n’a pas de filtre de statut ou de date : faire le tri manuellement sur les statuts et dates affichés.
10. Se déconnecter ; vérifier la vue comptes avec `admin@ilook.test` / `Demo123!`, puis l’accès refusé pour `sarah@ilook.test` / `Demo123!`. Enfin choisir une période personnalisée ancienne sans vente (ex. `2003-01-01` à `2003-01-07`) : les deux graphiques doivent afficher leur état vide.

| # | Test | Attendu | Résultat | Remarque |
|---|---|---|---|---|
| 1 | Recréer la base | Schéma et seed chargés |  |  |
| 2 | Générer les données de démonstration | Commandes et devis ajoutés |  |  |
| 3 | Ouvrir le tableau de bord comme gestionnaire | Cinq indicateurs et deux graphiques |  |  |
| 4 | Changer la période, rafraîchir et revenir en arrière | La période reste dans l’adresse et la page |  |  |
| 5 | Saisir une période invalide | Repli avec message lisible |  |  |
| 6 | Comparer le CA à la liste des commandes | Totaux identiques après filtrage manuel |  |  |
| 7 | Ouvrir les données accessibles des graphiques | Tableaux consultables sous « Voir les données » |  |  |
| 8 | Ouvrir la vue administrateur | Indicateurs de comptes seulement |  |  |
| 9 | Ouvrir la page comme cliente | Accès refusé |  |  |
| 10 | Choisir une période sans vente | État vide pour les graphiques |  |  |
