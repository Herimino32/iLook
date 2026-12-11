# Tableau de bord iLook

## Périmètre et accès

La page `/tableau-de-bord` est réservée au gestionnaire et à l’administrateur. `AuthMiddleware` relit le rôle depuis `utilisateurs` avant d’appeler le contrôleur. Le gestionnaire reçoit les indicateurs d’activité ; l’administrateur reçoit seulement les indicateurs de comptes. Le contrôleur choisit la vue à partir du rôle de session réconcilié par le middleware et ignore les paramètres `role` ou `vue` de l’adresse.

Les périodes permises sont `aujourdhui`, `7j`, `30j` (par défaut), `mois` et `perso`. Les dates personnalisées sont locales, doivent être valides et ne peuvent couvrir plus de 366 jours. Une saisie invalide revient aux 30 derniers jours avec un message explicite. Les bornes locales sont converties en ISO UTC avant les requêtes préparées. Le fuseau configuré est `Indian/Antananarivo` ; les jours des graphiques utilisent `date(date_creation, '+3 hours')` afin de regrouper les ventes selon le jour de Madagascar. Les bornes UTC filtrent directement `date_creation` et peuvent utiliser son index.

## Définitions des indicateurs

| Indicateur | Définition, statuts et période | Source |
|---|---|---|
| Commandes du jour | Nombre de commandes dont `date_creation` tombe aujourd’hui à Madagascar ; tous les statuts sauf `annulee`. | `commandes` |
| Chiffre d’affaires | Somme de `commandes.total` dans la période sélectionnée pour les statuts `confirmee` et `terminee`. Le total enregistré par les triggers est déjà net de remise ; le tableau de bord ne le recalcule pas. | `commandes.total` |
| Commandes en attente | Nombre de commandes au statut `en_attente`, toutes dates. | `commandes` |
| Devis à traiter | Nombre de devis au statut `en_attente` (demandes non prises en charge), toutes dates. | `devis` |
| Taux de conversion | Dans la période, devis au statut `accepte` ÷ devis proposés (`envoye`, `accepte`, `refuse`, `expire`) × 100. Si le dénominateur vaut zéro, l’écran affiche `—`. | `devis` |
| Ventes par marque | Somme des `lignes_commande.quantite` pour les commandes `confirmee` ou `terminee` de la période ; cinq marques au plus, marque vide affichée `Sans marque`. | `commandes`, `lignes_commande`, `produits` |
| Devis à échéance | Devis `envoye` dont `date_validite` tombe entre aujourd’hui et les trois prochains jours inclus, en date locale. | `devis` |
| Commandes anciennes | Commandes `en_attente` créées il y a strictement plus de sept jours. | `commandes` |
| Comptes par rôle (administrateur) | Nombre de comptes clients, gestionnaires et administrateurs ; nombre créé dans la période ; nombre total de fiches clients. | `utilisateurs`, `clients` |

Les deux seuils des alertes (`3` jours pour les devis et `7` jours pour les commandes en attente) sont des valeurs de départ **à valider avec le client fictif**. La carte « Commandes du jour » ne dépend pas de la période choisie ; son jour local est rappelé dans sa légende.

## Requête SQL de la série de chiffre d’affaires

La requête est définie dans `TableauDeBord::SQL_SERIE_CA`. Elle agrège les totaux déjà stockés et convertit chaque date en jour local ; au-delà de 62 jours, elle regroupe par mois. Les jours ou mois absents du résultat SQL sont complétés à zéro par le modèle.

```sql
WITH commandes_periode AS (
	SELECT date(date_creation, '+3 hours') AS jour_local, total
	FROM commandes
	WHERE statut IN ('confirmee', 'terminee')
	  AND date_creation >= :debut_utc
	  AND date_creation < :fin_utc
)
SELECT CASE WHEN :par_mois = 1 THEN substr(jour_local, 1, 7) ELSE jour_local END AS periode,
	SUM(total) AS chiffre_affaires
FROM commandes_periode
GROUP BY periode
ORDER BY periode
```

## Choix de réalisation

- Les graphiques sont des SVG générés en PHP : ils respectent la CSP, fonctionnent hors ligne et n’ajoutent aucune dépendance JavaScript.
- La courbe représente le chiffre d’affaires au fil du temps ; les barres horizontales comparent des catégories de marques. Les valeurs sont aussi écrites dans les graphiques et proposées sous forme de tableaux accessibles.
- Le graphique par marque porte sur les quantités vendues plutôt que sur les montants ; il compare le volume sans confondre les marques avec des prix différents.
- Le fuseau local est explicite et les dates SQL sont filtrées avec des bornes UTC ISO ; la conversion locale des jours est documentée et testée.
- Les requêtes calculent les agrégats dans SQLite et les résultats sont groupés, sans N+1. L’index `idx_commandes_date_creation` est disponible pour les filtres temporels, mais la requête ne force aucun index.
- Avec le jeu de 5 000 commandes du test, SQLite choisit `idx_commandes_statut` pour la série, qu’il estime plus sélectif sur cette distribution ; le filtrage temporel reste appliqué. Le test retire aussi l’index de date et vérifie que la série fonctionne toujours.
- La page gestionnaire présente cinq indicateurs clés. Chaque chiffre précise sa période ou son périmètre et son origine ; la date et l’heure locales du calcul sont affichées.

## Points ouverts

- Les listes `/commandes` et `/devis` ne déclarent pas de filtre par date ou statut. Les raccourcis pointent vers les listes sans paramètre de filtre ; il faut filtrer manuellement pour comparer une liste à une carte.
- Le raccourci « Voir les commandes » n’applique pas de filtre : `CommandeController` et `Commande::lister()` n’acceptent pas de statut via l’URL.
- La TVA n’est pas portée par le modèle de données et n’est pas calculée.
- Les alertes signalent les échéances proches, mais ne font pas passer automatiquement un devis au statut `expire`.
- Le tableau de bord ne compare pas la période sélectionnée à la période précédente.
- Les seuils d’alerte restent à valider avec le client fictif.
- Le PDF « Les besoins fondamentaux d'une application » n’était pas présent dans le dépôt pendant cette réalisation ; le cahier des charges et les éléments de conformité fournis avec la tâche ont servi de référence disponible.

## Conformité aux besoins et pièges du PDF

| Traité ? | Comment | Où dans le code |
|---|---|---|
| Oui — indicateurs clés | Cinq cartes maximum sur la vue gestionnaire ; vue comptes séparée pour l’administrateur. | `app/views/tableau-de-bord/index.php`, `comptes.php` |
| Oui — graphiques adaptés | Courbe pour le temps, barres pour comparer les marques ; valeurs et tableaux lisibles en plus des SVG. | `app/helpers/GraphiqueSvg.php`, vues du tableau de bord |
| Oui — période choisie | Liste blanche, champs de dates, URL GET partageable et valeur sélectionnée conservée au rafraîchissement. | `app/helpers/Periode.php`, `_periode.php` |
| Oui — alertes | Comptage des devis proches de l’échéance et des commandes anciennes, avec seuils nommés. | `app/models/TableauDeBord.php`, `index.php` |
| Oui — raccourcis | Liens vers les listes et vers la création de commande. Le libellé « Voir les commandes » reste général car aucune liste ne filtre par statut. | `app/views/tableau-de-bord/index.php` |
| Oui — éviter trop d’indicateurs | Cinq indicateurs métier, sans ajouter de cartes secondaires ; l’administrateur a une vue de comptes distincte. | `app/views/tableau-de-bord/index.php`, `comptes.php` |
| Oui — chiffres datés et sourcés | Date/heure locale, légende de périmètre et table source sur la page. | `index.php`, `comptes.php` |
| Oui — calculs raisonnables | Agrégations SQLite, requêtes groupées, bornes préparées et index de date ; mesure CLI documentée par le test. | `TableauDeBord.php`, `schema.sql`, `docs/tests/dashboard_modele.php` |
| Oui — choix de graphique | Courbe pour une série temporelle et barres pour des catégories ; séries sans vente affichées comme état vide. | `GraphiqueSvg.php`, `index.php` |
| Testé en CLI — totaux cohérents | Comparaison indépendante sur cinq périodes ; la liste ne disposant pas de filtres, la vérification manuelle se fait par addition des commandes éligibles. | `docs/tests/dashboard_modele.php`, `docs/tests-tableau-de-bord.md` |
| Oui — autorisation côté serveur | Middleware de route et vérification du rôle par le contrôleur ; l’URL ne choisit pas le rôle ni la vue. | `routes.php`, `AuthMiddleware.php`, `TableauDeBordController.php` |
| Oui — rôle envoyé par le client | Les paramètres `role` et `vue` sont ignorés ; le rôle est relu par `AuthMiddleware`. | `AuthMiddleware.php`, `TableauDeBordController.php` |
| Sans objet pour cette page — accès par identifiant | Le tableau de bord ne reçoit aucun identifiant de compte ou de commande en paramètre. | `TableauDeBordController.php` |
| Oui — menu selon le rôle | Le lien de tableau de bord est visible seulement pour gestionnaire et administrateur ; la route protège aussi côté serveur. | `app/views/layout.php`, `app/config/routes.php` |
| Oui — fil d’Ariane | Accueil puis tableau de bord. | `_periode.php` |
| Partiel — liens filtrés | Les liens arrivent aux listes valides, sans filtre car aucun filtre de liste n’est implémenté. | `index.php`, `app/controllers/CommandeController.php`, `DevisController.php` |
| Oui — état conservé | Les paramètres de période sont dans l’adresse GET et préremplissent le formulaire. | `Periode.php`, `_periode.php` |
| Oui — erreur lisible | L’exception est journalisée via Tracy ; l’écran affiche un message générique. | `TableauDeBordController.php`, `erreur.php` |
| Oui — information autre que la couleur | Libellés textuels, valeurs SVG, tableau des données et états décrits en texte. | `GraphiqueSvg.php`, `index.php` |
| Oui — état vide | Les ventes nulles affichent une explication et invitent à changer la période. | `index.php` |
