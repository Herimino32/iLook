# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Hasiman|
| ETU 1 (numéro étudiant du membre 1) | ETU004359 |
| Membre 2 (nom, prénom) | Herimino32! |
| ETU 2 (numéro étudiant du membre 2) | ETU004362 |
| Contexte choisi (gargote, papeterie, autre) | optique |
| Nom du projet | iLook |
| Adresse du dépôt Git |https://github.com/Herimino32/iLook.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07/12/2026 |
| 2 | Environnement installé | Terminé | 07/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | En cours | — |
| 5 | Modèle de données et base SQLite | Terminé (migration testée sur base temporaire) | 11/12/2026 |
| 6 | Première entité de bout en bout (clients) | Terminé (lecture vérifiée en CLI) | 11/12/2026 |
| 7 | Authentification et rôles | Terminé côté code ; tests HTTP incomplets | 11/12/2026 |
| 8 | Maquettes et retours visuels | En cours (tests visuels à faire) | — |
| 9 | Jalon de fin de séance | En cours (tests navigateur et dépôt propre à vérifier) | — |

---

## Étape 1 : Organisation du binôme

- [ ok] Contexte et nom du projet choisis
- [ ok] Dépôt Git partagé créé, les deux membres y ont accès
- [ok ] `.gitignore` en place (au minimum `vendor/`)
- [ ok] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** on a cherche le contexte ensemble ensuite l un doit creer le repo git et les environnements flight tandis que l autre essaie d effectuer les recherches sur les cahiers de charges et ensuite ce dernier teste le repo en envoyant le cahier des charges et on revoi ensemble ce cahier de charges et apporte des modif 

**Difficultés rencontrées :** le recherche du contexte est la plus difficile

---

## Étape 2 : Environnement

- [ok ] PHP installé (version : …)
- [ok ] Composer installé (version : …)
- [ok ] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [ok ] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :**  le vendor ne marchait pas alors qu on a oublie composer install

---

## Étape 3 : Premier « Hello » avec Flight

- [ ok] FlightPHP installé
- [ ok] Une première route répond dans le navigateur
- [ ok ] Choix de départ : minimal / squelette (barrer la mention inutile)
- [ ok ] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

- le navigateur envoie une requette au serveur(via http) qui la transmit à public/index.html
- flight compare l'addresse demandé aux routes declaré,if found :fonction executed else 404
- la fonction ensuite produit la reponse(html,...) puis Flith::start() l'envoie au navigateur

---

## Étape 4 : Cahier des charges et note de recherche

- [ ok ] Cahier des charges lu par les deux membres
- [ ok ] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [ ok ] Réponses aux pistes de recherche commencées

**Droits par rôle :**

(C = créer, L = lire, M = modifier, S = supprimer, — = interdit. La colonne « Utilisateur » = le Client dans notre projet.)

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Accueil et connexion | L | L | L | L |
| Inscription | C | — | — | — |
| Catalogue (sans prix d'achat) | L | L | C, L, M, S | L |
| Fiche client | — | L, M (la sienne) | C, L, M, S | L |
| Ordonnances | — | C, L (les siennes) | C, L, M | — |
| Devis | — | C (demande), L (les siens), accepter ou refuser | C, L, M, S | L |
| Remises | — | — | Accorder, modifier | — |
| Ventes | — | L (les siennes), voir son QR | C, L, M, S, confirmer par QR | L |
| Stock | — | — | C, L, M | — |
| Tableau de bord | — | — | Tout | Comptes seulement |
| Profil personnel | — | L, M | L, M | L, M |
| Comptes et rôles | — | — | — | C, L, M, S |
| Journal des actions | — | — | L | L |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Stocker un mot de passe en sécurité | On ne garde jamais le mot de passe en clair, seulement son empreinte, calculée par un algorithme lent avec un sel. En PHP, `password_hash()` crée l'empreinte et `password_verify()` la compare à la connexion. MD5 et SHA1 sont trop rapides à attaquer. Choix : `password_hash()` avec l'algorithme par défaut. | Manuel PHP : https://www.php.net/manual/fr/function.password-hash.php ; OWASP : https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html |
| Session ou jeton | Avec une session, les données restent sur le serveur et le navigateur garde seulement un identifiant dans un cookie. Avec un jeton (JWT), les infos voyagent dans le jeton. Choix : session, plus simple pour une application Flight classique et facile à couper. On change l'identifiant à la connexion. | OWASP : https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html |
| Authentification et autorisation, où vérifier les droits | L'authentification dit qui est la personne, l'autorisation dit ce qu'elle peut faire. Les droits se vérifient côté serveur, avant chaque route, car cacher un bouton ne protège pas. Un client ne doit voir que ses propres devis et ventes. | OWASP : https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html |
| Que désigne une route, adresse inexistante | Une route lie une adresse et une méthode (GET, POST) à une fonction, par exemple `Flight::route('/clients/@id', ...)`. Si aucune route ne correspond, on affiche une page 404 avec `Flight::map('notFound', ...)`. Pour un identifiant inexistant, on vérifie le résultat de la requête puis on renvoie la 404. | Documentation Flight, routage : https://docs.flightphp.com/fr/v3/learn/routing |
| Pagination côté client ou serveur | Côté client on charge tout, ce qui devient trop lourd quand la table grandit. Côté serveur, la requête ne renvoie qu'une page avec `LIMIT` et `OFFSET`. Choix : serveur, 10 lignes par page (valeur choisie par nous). | SQLite, SELECT : https://www.sqlite.org/lang_select.html |
| Trier et filtrer sans tout charger | Le tri et les filtres se font dans la requête SQL (`ORDER BY`, `WHERE`), pas en PHP. La colonne de tri vient d'une liste autorisée, et les valeurs passent par des requêtes préparées contre l'injection SQL. | OWASP : https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html |
| Problème N+1 | On fait une requête pour la liste, puis une de plus par ligne pour les données liées : 1 + N requêtes, donc lent. On l'évite avec un `JOIN` ou une requête groupée (`WHERE ... IN (...)`). | Laravel, eager loading : https://laravel.com/docs/eloquent-relationships#eager-loading |
| Où valider, double envoi | La validation côté serveur est obligatoire, celle du navigateur n'est qu'un confort. On échappe les sorties HTML (XSS) et on met un jeton CSRF. Contre le double envoi : redirection après un POST réussi et bouton désactivé à l'envoi. | OWASP : https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html ; MDN : https://developer.mozilla.org/fr/docs/Web/HTTP/Redirections |
| Suppression logique ou définitive | La suppression logique marque les clients (`deleted_at`) et les produits (`date_suppression`) sans les effacer, ce qui garde l'historique. Les devis et commandes sont conservés pour préserver les opérations commerciales. Un client ou produit encore référencé ne peut pas être supprimé définitivement (`RESTRICT`). Il faut activer `PRAGMA foreign_keys = ON`. | SQLite, clés étrangères : https://www.sqlite.org/foreignkeys.html |
| Indicateurs et graphique | Indicateurs : chiffre d'affaires, nombre de ventes, devis en attente, taux de conversion, stock bas. Une courbe montre l'évolution dans le temps, des barres comparent des catégories (ventes par marque). Choix : Chart.js. | Documentation Chart.js : https://www.chartjs.org/docs/latest/ |
| Vérification supplémentaire | Pour changer le mot de passe ou l'e-mail, on redemande le mot de passe actuel. Ce sont des actions sensibles : une session volée ne doit pas suffire à prendre le compte. | OWASP : https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html |
| Erreur sans détail technique | L'utilisateur voit un message simple et le détail va dans un fichier de log. Le message de connexion ne dit pas si c'est l'e-mail ou le mot de passe qui est faux. | OWASP : https://cheatsheetseries.owasp.org/cheatsheets/Error_Handling_Cheat_Sheet.html |
| États d'un écran | Chaque écran prévoit : chargement, liste vide, succès, erreur de validation, erreur serveur. L'état vide doit guider vers l'action suivante. | Nielsen Norman Group : https://www.nngroup.com/articles/visibility-system-status/ |
| Contraste et zone tactile | WCAG 2.1 demande un contraste d'au moins 4,5:1 pour le texte normal (critère 1.4.3). Pour les zones tactiles, WCAG 2.1 recommande 44 × 44 px (critère 2.5.5) et WCAG 2.2 exige au minimum 24 × 24 px (critère 2.5.8). Choix : 44 × 44 pour les boutons principaux. | W3C WCAG 2.1 : https://www.w3.org/TR/WCAG21/ ; WCAG 2.2 : https://www.w3.org/TR/WCAG22/ |
| Persona, parcours, test avec peu d'utilisateurs | Un persona est un utilisateur type inventé (le client, le gérant). Un parcours décrit les étapes pour atteindre un but, par exemple demander un devis. Pour tester, environ 5 personnes révèlent l'essentiel des problèmes, puis on corrige et on recommence. | Nielsen Norman Group : https://www.nngroup.com/articles/persona/ ; https://www.nngroup.com/articles/why-you-only-need-to-test-with-5-users/ |
| Points ouverts | Plages de valeurs d'une ordonnance, devis obligatoire à Madagascar, loi sur les données de santé, pourcentage d'acompte, réservation du stock à l'acceptation du devis. Pas encore de sources. | À compléter |
---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (fichier présent dans le dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée par migration et seed sur copie temporaire
- [x] Connexion PDO vérifiée en CLI sur copie temporaire

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**
- `utilisateurs` : comptes et rôles
- `clients` : profils des clients
- `categories` : catégories du catalogue
- `produits` : montures, verres et accessoires
- `devis` : demandes et propositions de devis
- `lignes_devis` : détail des devis
- `commandes` : commandes
- `lignes_commande` : détail des commandes
- `journaux_audit` : historique des actions (table avancée)

### clés, contraintes, suppression logique ou non
Chaque table possède une clé primaire auto-incrémentée et les relations utilisent des clés étrangères.

Les e-mails, références des produits et numéros de devis/commandes sont uniques.
Les produits utilisent une suppression logique pour préserver l'historique.
Les devis, commandes et clients sont conservés pour préserver les opérations commerciales.
L'acceptation d'un devis crée une commande indépendante en copiant ses lignes et ses prix.


**Difficultés rencontrées :**
La conception de la base a demandé d'anticiper les cas métier et les évolutions sans casser les données existantes.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [ ok] | 12/07/2026|ETU004359|
| Pagination | [ ok] |12/08/2026 |ETU004359 |
| Détail | [ok ] |12/07/2026 |ETU004359|
| Page 404 pour un identifiant inexistant | [ok ] |12/8/2026 | ETU004359 |
| Formulaire de création avec validation côté serveur | [ok ] |12/07/2026 |ETU004359|
| Modification | [ ok] |12/08/2026 | ETU004359 |
| Suppression avec confirmation | [ok ] |12/8/2026 |ETU004359|

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**
- Organisation du code : architecture MVC pour séparer les responsabilités :
  - Client.php : gestion des données et requêtes SQL.
  - ClientController.php : traitement des requêtes et logique métier.
  - views/clients/ : affichage des pages.
- Gestion des erreurs : affichage d'une page 404 lorsqu'un client n'existe pas et utilisation de requêtes préparées PDO pour sécuriser les accès à la base de données.
- Validation : contrôles côté navigateur (HTML5 et JavaScript) et côté serveur (PHP) pour vérifier les champs obligatoires, l'adresse e-mail, la date de naissance et les coordonnées.
- Suppression logique : utilisation de `deleted_at` pour désactiver un client sans supprimer définitivement ses données.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 08/12/2026 | ETU004362 |
| Connexion avec mot de passe haché | [x] | 08/12/2026 | ETU004362 |
| Déconnexion | [x] | 08/12/2026 | ETU004362 |
| Protection des pages selon le rôle | [x] | 08/12/2026 | ETU004362 |
| Contrôle des droits sur chaque route | [x] | 08/12/2026 | ETU004362 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Test rapporté : Sarah, connectée comme cliente, a ajouté `role=administrateur` aux requêtes de profil et de changement de mot de passe. Le rôle est resté `client` en base et `/tableau-de-bord` ainsi que `/clients` ont répondu 403. Le test distinct de changement d’identifiant dans l’adresse reste à exécuter.


---

## Étape 8 : Maquettes et retours visuels

- [ ok] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ok] Messages de succès et d'erreur présents
- [ ok] État « liste vide » présent
- [ ok] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** 
 - Couleurs : thème clair premium, fond ivoire, texte noir encre, accent or (#9c7a3c), en-tête noir avec le logo or. Les statuts ont leurs couleurs : ambre pour en attente, bleu pour envoyé ou confirmé, vert pour accepté ou terminé, rouge pour refusé ou annulé.

 - Polices : Cormorant Garamond (serif élégant) pour le logo, les titres, les prix et les totaux. Inter (sans-serif lisible) pour les tableaux, formulaires et textes courants.
 - Composants : cartes blanches à fin liseré et coins arrondis, boutons noir, or ou contour, badges de statut en pilule, tableaux aérés avec montants alignés à droite en Ariary, champs d’au moins 44 px de haut. Le menu change selon le rôle, et le tableau de bord KPI est réservé à l’administrateur.
---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible (un fichier de suivi non suivi est présent)
- [ok] `README` expliquant comment installer et lancer le projet
- [ok] Base SQLite créée par script
- [ok] Liste des clients affichée depuis la base (vue vérifiée en CLI)

**Adresse du dernier commit : `4dd1ea26422f94eae85dbb4f010c6c9fdd649211` (11/12/2026)**

---

## Journal de séance



Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| [07/12] | [2 h] | Choix du contexte (optique) et du nom du projet (iLook). Dépôt Git partagé créé, `.gitignore` et règles de travail (branches, commits) écrits. |  | Choisir un contexte concret : c'était le plus difficile. |
| [07/12] | [30 min] | Installation de PHP, Composer et `pdo_sqlite`. FlightPHP installé, première route « Hello » qui répond, rôle des dossiers compris. |  | Le dossier `vendor` ne marchait pas : on avait oublié `composer install`. |
| [07/12] | [1 h] | Lecture du cahier ITUniversity et adaptation au contexte de l'optique (devis, ordonnances, QR code). Rôles et tableau des droits définis. Début de la note de recherche. | Terminer les réponses aux pistes de recherche, avec leurs sources. | Adapter un cadre général à un métier précis. |
| [07/12] | [2 h] | Modèle de données : entités, clés et contraintes, MCD, `schema.sql`, `seed.sql`, base SQLite créée, connexion PDO. | Construire la première entité (clients). | Prévoir tous les cas réels et la façon dont la base évoluera sans casser les anciennes données. |
| [07/12] | [2 h] | Première entité clients : contrôleur, modèle et vues ; le suivi indique aussi la pagination, modification, suppression avec confirmation et page 404. | — | Aucun blocage consigné. |
| [08/12] | [25 min] | Environnement de base de données finalisé : script `migrate.php` (`--fresh`, `--seed`), `PRAGMA foreign_keys`, session sécurisée, mode d'erreur PDO, `app/log/.gitkeep`, `composer.lock` versionné. Le fichier `ilook.sqlite` n'est plus suivi par Git. README de la base mis à jour. | Commencer l'authentification. | Risque de conflits sur le fichier `.sqlite` versionné : réglé en le retirant de Git et en recréant la base avec le script. |
| [08/12] | [1 h] | Authentification : inscription, connexion, déconnexion et protections par rôle déclarées réalisées. Test rapporté : le rôle de Sarah reste `client` après une tentative de modification par formulaire ; accès refusé sur `/tableau-de-bord` et `/clients`. | Test de modification d'identifiant d'une fiche, script HTTP de sécurité et scénarios de navigateur. | Les scénarios HTTP complets restent à vérifier. |
| 11/12/2026 | Durée non relevée | Migration et seed, liste client, profil et tableau de bord vérifiés en CLI sur bases temporaires ; deux tests CLI corrigés pour correspondre à la migration actuelle et isoler leur base de test. | Tests HTTP, contrôles visuels et scénario de démonstration. | Le serveur HTTP n'a pas été lancé pendant cette vérification. |
---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Hasiman |
| Membre 2 | Herimino32!|

---

## Bilan du binôme

**Points réussis :** Le binôme a réalisé le CRUD des clients, les maquettes et l'authentification avec rôles. La migration SQLite et le rendu CLI de la liste des clients ont été vérifiés.

**Difficultés principales du projet :** La conception du schéma et l'intégration des routes protégées ont demandé plusieurs ajustements. Les tests HTTP et visuels restent à faire.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route associe une méthode HTTP à un contrôleur ; un middleware contrôle l'accès selon la session et le rôle. Les formulaires transmettent des données, protégées par CSRF pour certaines actions POST, et PDO utilise des requêtes préparées pour accéder à SQLite.

**Points à reprendre avec l'enseignant :** Valider les droits de chaque rôle et la gestion des clients de comptoir ayant déjà un e-mail. Compléter les protections CSRF des actions de modification/suppression et discuter de la limitation des tentatives de connexion et de l'expiration des sessions.
