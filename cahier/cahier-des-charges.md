# Cahier des charges : application de gestion pour un opticien

Projet en binôme · ITUniversity · Décembre 2026 · Technologie : Flight PHP

## 1. Contexte et objectif

Le contexte choisi est celui d'une **boutique d'optique** (opticien indépendant). Le gérant souhaite une application web pour gérer ses **clients**, son **catalogue** (montures, verres, accessoires), ses **devis** et ses **commandes**.

Les clients de la boutique sont eux-mêmes utilisateurs de l'application : ils consultent le catalogue, demandent un devis en ligne et suivent leurs commandes. Le gestionnaire traite les demandes et les commandes.

Le cadre général du cahier des charges ITUniversity est conservé (authentification, rôles, listes, détails, formulaires, suppression, tableau de bord, profil, retours utilisateur). Les libellés sont adaptés au métier : le « produit » devient une **monture**, un **verre** ou un **accessoire**, et la « commande » est souvent précédée d'un **devis**.

Objectifs principaux :

- Remplacer le carnet papier et les devis manuscrits par une base de données centralisée.
- Produire des devis clairs, les faire accepter, puis les transformer en commande sans ressaisie.
- Gérer le catalogue de produits avec leurs prix de vente (et d'achat, visible du seul personnel).
- Donner au gérant une vue synthétique de l'activité.
- Permettre au client de consulter le catalogue, demander un devis, l'accepter ou le refuser, puis suivre sa commande.

### 1.1 Périmètre

Le périmètre est celui du schéma SQL du projet. Il couvre **neuf tables** : `utilisateurs`, `clients`, `categories`, `produits`, `devis`, `lignes_devis`, `commandes`, `lignes_commande` et `journaux_audit`.

Sont **hors périmètre** car aucune table ne les porte : la gestion de stock, les ordonnances, les paiements et acomptes, le QR code de confirmation, les délais de fabrication et les versions de devis. Les montants sont exprimés en **Ariary (MGA), en entiers**.

## 2. Organisation et consignes

- Travail en binôme : les deux membres participent à la recherche, à la conception et à la démonstration, et chacun sait présenter l'ensemble.
- Chaque piste de recherche reçoit une réponse de 3 à 5 lignes avec au moins une source fiable (voir la note de recherche, livrable 8).
- Chaque choix technique (outil, méthode, bibliothèque) est justifié.
- Toute valeur chiffrée (taille, contraste, durée) s'appuie sur une source citée.
- Les points ouverts ou non résolus sont signalés dans une section dédiée du README.

Répartition proposée (à confirmer entre les deux membres, chacun restant capable de tout présenter) :

| Domaine | Membre A | Membre B |
| --- | --- | --- |
| Base de données et modèle | Conception, script SQL | Relecture, jeu de données |
| Back-end Flight | Authentification, rôles, clients | Catalogue, devis, commandes |
| Interface | Maquettes, charte | Intégration, états des écrans |
| Recherche | Pistes sécurité et données | Pistes design et listes |

## 3. Rôles et droits

Dans ce projet, le client de la boutique est l'utilisateur de l'application. Le rôle « Utilisateur » du modèle ITUniversity (employé qui saisit les commandes) est donc renommé **Client**, et la saisie des devis et des commandes revient au gestionnaire. Cet écart par rapport au modèle est à justifier dans le README.

- **Visiteur** : personne non connectée. Elle consulte le catalogue (sans prix d'achat) et peut s'inscrire ou se connecter.
- **Client** : visiteur qui a créé un compte. Il demande des devis, les accepte ou les refuse, et suit ses commandes.
- **Gestionnaire** : responsable de l'activité (gérant). Il traite les demandes de devis, prépare et envoie les devis, accorde les remises, gère le catalogue et les commandes.
- **Administrateur** : responsable des comptes et des droits.

Ces rôles correspondent aux valeurs de la colonne `utilisateurs.role` (`client`, `gestionnaire`, `administrateur`) ; le visiteur n'a pas de compte.

### 3.1 Parcours simples par rôle

**Visiteur → Client : demande de devis (cas principal)**

1. Le visiteur consulte le catalogue (montures, verres, solaires), sans compte.
2. Il demande un devis : l'application l'invite à créer un compte ou à se connecter.
3. Il s'inscrit et s'authentifie (rôle Client), puis revient à sa demande.
4. Il remplit la demande : produit souhaité (optionnel) et message (`note_demande`). Statut du devis : **en_attente**.
5. Le gestionnaire prend en charge la demande : il ajoute les lignes (monture, verres, traitements), applique une remise éventuelle, fixe la date de validité. Le devis est d'abord **brouillon**, puis **envoye** une fois complet.
6. Le client consulte le devis et l'**accepte** (`accepte`) ou le **refuse** (`refuse`). Un devis dont la date de validité est dépassée passe à `expire`.
7. S'il accepte, le devis est transformé en commande (statut **en_attente**, lignes reprises du devis).
8. Le gestionnaire **confirme** la commande (`confirmee`), puis la marque **terminee** quand elle est remise au client. Une commande peut être **annulee**.

**Commande directe (solaires, accessoires)** : le gestionnaire saisit la commande au comptoir, sans devis (`devis_id` vide). Le client doit disposer d'une fiche client liée à un compte utilisateur, que le gestionnaire peut créer pour lui.

**Gestionnaire** : tableau de bord (devis à traiter, commandes en cours) → traite les demandes → envoie les devis → confirme et clôture les commandes.

**Administrateur** : crée les comptes → attribue les rôles → consulte le journal des actions.

### 3.2 Tableau des droits

Tableau des droits proposé (C = créer, L = lire, M = modifier, S = supprimer, — = interdit). Il reste à valider avec le client fictif.

| Fonctionnalité | Visiteur | Client | Gestionnaire | Administrateur |
| --- | --- | --- | --- | --- |
| Page d'accueil et connexion | L | L | L | L |
| Inscription | C | — | — | — |
| Catalogue (sans prix d'achat pour visiteur et client) | L | L | C, L, M, S (logique) | L |
| Fiche client | — | L, M (la sienne) | C, L, M | L |
| Devis | — | C (demande), L (les siens), accepter ou refuser | C, L, M | L |
| Remises | — | — | Accorder, modifier | — |
| Commandes | — | L (les siennes) | C, L, M, annuler | L |
| Tableau de bord | — | — | Tous les indicateurs | Indicateurs de comptes |
| Profil personnel | — | L, M | L, M | L, M |
| Gestion des comptes et rôles | — | — | — | C, L, M |
| Journal des actions | — | — | L | L |

Décisions à justifier dans le README : pourquoi seul le gestionnaire accorde les remises ; pourquoi un client ne voit que ses propres devis et commandes (vérification côté serveur de l'appartenance de chaque donnée) ; pourquoi le prix d'achat n'est jamais exposé aux visiteurs et aux clients.

## 4. Fonctionnalités attendues

### 4.1 Authentification

- Inscription, connexion, déconnexion, réinitialisation du mot de passe.
- Mots de passe stockés sous forme de hachage (`mot_de_passe_hash`) avec `password_hash()` et vérifiés avec `password_verify()` (fonctions natives de PHP).
- Gestion par session côté serveur, avec régénération de l'identifiant de session à la connexion.
- Un nouveau compte reçoit le rôle Client et une fiche client liée (`clients.utilisateur_id`, obligatoire et unique) ; seul l'Administrateur peut changer un rôle.
- Un visiteur qui demande un devis est redirigé vers la connexion, puis revient à sa demande.
- Pistes à documenter : comment stocker un mot de passe en sécurité ; session ou jeton.

### 4.2 Autorisation

- Trois rôles enregistrés (client, gestionnaire, administrateur) plus le visiteur, pages et actions réservées selon le tableau de la section 3.
- Vérification **côté serveur** avant chaque action sensible, via un filtre exécuté avant la route (`Flight::before('start', ...)` ou une classe middleware). Masquer un bouton dans l'interface ne suffit pas.
- Réponse 403 claire pour une action interdite, 401 ou redirection vers la connexion pour un visiteur.
- Pistes : différence entre authentification et autorisation ; où vérifier les droits.

### 4.3 Navigation

- Menu adapté au rôle connecté.
- Une adresse par écran, déclarée avec `Flight::route()` (par exemple `/clients`, `/clients/@id`, `/devis`, `/commandes`).
- Page introuvable gérée avec `Flight::map('notFound', ...)`.
- Pistes : ce qu'est une route ; traitement d'une adresse inexistante.

### 4.4 Listes

Listes des clients, produits, devis et commandes avec :

- pagination côté serveur (`LIMIT` / `OFFSET` en SQL),
- tri sur une colonne choisie parmi une liste blanche,
- recherche (nom, téléphone, référence de produit),
- filtres adaptés : catégorie, marque, matière, genre, fourchette de prix, statut du devis ou de la commande, période.

Les paramètres de tri et de filtre passent par requêtes préparées, jamais par concaténation SQL.

### 4.5 Détail

- **Fiche client** : coordonnées, devis, commandes.
- **Fiche produit** : photo, référence, nom, marque, modèle, matière, couleur, taille, genre, description, prix de vente.
- **Fiche devis** : lignes, remise, total, statut, dates.
- **Fiche commande** : lignes, remise, total, statut, devis d'origine éventuel.
- Les données liées sont chargées par jointures ou requêtes groupées pour éviter le problème N+1.
- Identifiant inexistant : page 404, sans message technique.

### 4.6 Formulaires

- Création et modification pour clients, produits, catégories, devis, commandes.
- Validation **côté serveur** (obligatoire) et côté navigateur (confort).
- Protection contre le double envoi (désactivation du bouton, jeton de formulaire à usage unique ou redirection après envoi).
- Protection CSRF sur tous les formulaires modifiant des données.
- Échappement systématique des sorties HTML contre le XSS.

### 4.7 Suppression

- Suppression précédée d'une confirmation.
- **Suppression logique** pour les produits (champ `produits.date_suppression`), car des lignes de devis et de commande y sont liées ; un produit supprimé logiquement n'apparaît plus au catalogue mais reste lisible dans les documents existants.
- Les clients, devis et commandes ne sont pas supprimés par l'application : les clés étrangères en `RESTRICT` empêchent de supprimer un client ayant des devis ou des commandes, ou un devis ayant donné une commande. Une commande se clôture par le statut `annulee`.
- Les lignes d'un devis ou d'une commande sont supprimées en cascade avec leur document (`ON DELETE CASCADE`).

### 4.8 Tableau de bord

Indicateurs proposés pour le métier :

- chiffre d'affaires de la période (somme des totaux des commandes confirmées ou terminées),
- nombre de commandes de la période,
- nombre de devis en attente et taux de conversion devis → commande,
- top des marques vendues.

Graphique : courbe du chiffre d'affaires dans le temps (donnée continue) et barres pour les ventes par marque (comparaison de catégories). Choix de la bibliothèque (par exemple Chart.js) à justifier.

### 4.9 Profil et paramètres

- Modification du nom et de l'e-mail (`utilisateurs.nom`, `utilisateurs.email`).
- Changement de mot de passe : demande du mot de passe actuel.
- Changement d'e-mail : vérification supplémentaire (ressaisie du mot de passe, confirmation par e-mail en niveau 3).

### 4.10 Retour utilisateur

Pour chaque écran, prévoir les états : chargement, état vide, succès, erreur de validation, erreur serveur. Les erreurs montrées à l'utilisateur sont rédigées simplement ; le détail technique va dans un fichier de log, jamais à l'écran.

### 4.11 Journal des actions

Chaque action sensible (création ou changement de statut d'un devis ou d'une commande, modification d'un client ou d'un produit, changement de rôle) ajoute une ligne dans `journaux_audit` : utilisateur, action, entité concernée, identifiant de l'entité, date. Le journal est consultable par le gestionnaire et l'administrateur, en lecture seule.

## 5. Fonctionnalités propres à l'optique

### 5.1 Devis

**Pourquoi un devis ?** Une paire correctrice est faite sur mesure : son prix dépend de la monture, des verres et des traitements. Le client doit voir le prix avant de s'engager. Dans certains pays (par exemple la France), le devis est même obligatoire pour l'optique correctrice : à vérifier pour Madagascar et à citer en source dans la note de recherche. Pour les solaires, accessoires ou une monture seule, une commande directe sans devis suffit.

- Le client demande un devis depuis le catalogue (produit souhaité, message) ; le gestionnaire le prend en charge (son identifiant est alors enregistré dans `utilisateur_id`), ajoute les lignes et l'envoie.
- Un devis est rattaché à un client (`client_id`) et contient des lignes (`lignes_devis`) : monture, verres, traitements (antireflet, durcissement, etc.), main-d'œuvre éventuelle. Chaque ligne référence un produit du catalogue, avec un libellé, une quantité et un prix unitaire figé.
- Numérotation unique et séquentielle (par exemple `DEV-2026-0001`).
- Statuts : `en_attente` (demande du client), `brouillon` (préparé par le gestionnaire), `envoye`, `accepte`, `refuse`, `expire`.
- Un devis ne peut passer à `envoye` que s'il contient au moins une ligne (règle garantie par la base).
- Remise : montant en Ariary (`montant_remise`), fixé uniquement par le gestionnaire.
- Le **total** est calculé par la base à partir des lignes, moins la remise, et ne descend jamais sous zéro : l'application ne l'écrit jamais elle-même.
- Validité : `date_validite` est la date limite pour accepter (durée par défaut à décider et justifier).
- Un devis accepté est **non modifiable** (règle appliquée par l'application ; un trigger SQL peut la renforcer).
- Export du devis en PDF (bibliothèque à choisir et justifier, par exemple Dompdf ou TCPDF).
- À l'acceptation par le client, le devis est converti en commande avec reprise des lignes, dans une transaction (voir 5.2).

### 5.2 Commandes

- Une commande vient en principe d'un devis accepté (`devis_id`, unique : un devis ne donne qu'une seule commande) ; le gestionnaire peut aussi la saisir directement (client au comptoir, solaires, accessoires).
- Le client d'une commande issue d'un devis est obligatoirement celui du devis (règle garantie par la base).
- Statuts : `en_attente`, `confirmee`, `terminee`, `annulee`. Une commande ne peut être confirmée ou terminée que si elle contient au moins une ligne (règle garantie par la base).
- Numérotation unique et séquentielle (par exemple `CMD-2026-0001`).
- Lignes (`lignes_commande`) : produit, libellé, quantité, prix unitaire **figé à la commande**.
- Remise et total : mêmes règles que pour le devis (total calculé par la base).
- La création de la commande à partir du devis (commande, copie des lignes, passage du devis à `accepte`) s'exécute dans une **transaction PDO**.
- Devise : Ariary (MGA), montants entiers, avec un format d'affichage cohérent.
- Reçu ou facture imprimable (niveau 3).

### 5.3 Catalogue

- Catégories (`categories`) : nom unique et type parmi `monture_optique`, `monture_solaire`, `verre`, `accessoire`, `autre`.
- Produits (`produits`) : référence unique, nom, marque, modèle, description, matière, couleur, taille, genre (`homme`, `femme`, `unisexe`, `enfant`), prix d'achat, prix de vente, photo.
- Les verres et traitements sont des produits de catégories de type `verre` ou `autre` ; leurs caractéristiques (unifocal, progressif, indice) se décrivent dans le nom et la description.
- Le catalogue ne suit pas de stock : la disponibilité d'une monture est vérifiée par le gestionnaire au moment de traiter le devis.

### 5.4 Données personnelles

L'application conserve des données personnelles (coordonnées, adresse, date de naissance, notes) mais **n'enregistre pas d'ordonnance** : les valeurs de correction restent hors de la base. À documenter dans le README : minimisation des données, accès restreint par rôle, absence de données sensibles dans les logs, notes du client limitées à des informations non médicales. Le cadre légal applicable (Madagascar et éventuellement international) est à rechercher et citer.

### 5.5 Types de lunettes et priorités

La monture n'est qu'un support : ce sont les **verres** qui corrigent la vue. Il est donc possible de vendre tous les genres, mais avec des priorités pour l'application.

| Catégorie | Utilité | Priorité |
| --- | --- | --- |
| Montures optiques + verres unifocaux | Myopie, hypermétropie, astigmatisme | **Essentiel** |
| Verres progressifs / bifocaux | Presbytie | **Essentiel** |
| Traitements (antireflet, filtre lumière bleue, photochromique) | Confort, écrans, soleil | Lignes optionnelles du devis |
| Lunettes solaires | Protection UV | Niveau 2 |
| Accessoires (étuis, chiffons, produits d'entretien) | Vente additionnelle | Optionnel |
| Lentilles de contact | Alternative aux lunettes | Hors périmètre |

Ordre conseillé : montures + verres + solaires, traitements en lignes de devis. Aucune affirmation de popularité n'est faite ici ; si le binôme en avance une, elle doit être appuyée sur une source fiable (étude de marché, ordre professionnel).

## 6. Modèle de données

Le modèle comprend **neuf tables**, toutes présentes dans le script SQL : `utilisateurs`, `clients`, `categories`, `produits`, `devis`, `lignes_devis`, `commandes`, `lignes_commande`, `journaux_audit`.

| Table | Colonnes principales | Clés et contraintes |
| --- | --- | --- |
| utilisateurs | id, nom, email, mot\_de\_passe\_hash, role, date\_creation | PK id ; email unique (insensible à la casse) ; nom et email non vides ; role dans (client, gestionnaire, administrateur) |
| clients | id, prenom, nom\_famille, telephone, email, adresse, date\_naissance, notes, utilisateur\_id, date\_creation | PK id ; téléphone ou e-mail obligatoire ; utilisateur\_id obligatoire et unique, FK vers utilisateurs (RESTRICT) |
| categories | id, nom, type, description, date\_creation | PK id ; nom unique ; type dans (monture\_optique, monture\_solaire, verre, accessoire, autre) |
| produits | id, categorie\_id, reference, nom, marque, modele, description, matiere, couleur, taille, genre, prix\_achat, prix\_vente, photo, date\_creation, date\_suppression | PK id ; FK categorie\_id (RESTRICT) ; reference unique ; prix ≥ 0 ; genre dans (homme, femme, unisexe, enfant) ou vide ; date\_suppression renseignée pour la suppression logique |
| devis | id, numero, client\_id, utilisateur\_id, statut, note\_demande, montant\_remise, total, date\_validite, date\_creation, date\_mise\_a\_jour | PK id ; numero unique ; FK client\_id (RESTRICT) ; FK utilisateur\_id (gestionnaire, nullable tant que le devis n'est pas pris en charge) ; statut dans (en\_attente, brouillon, envoye, accepte, refuse, expire) ; remise et total ≥ 0 |
| lignes\_devis | id, devis\_id, produit\_id, libelle, quantite, prix\_unitaire | PK id ; FK devis\_id (CASCADE), produit\_id (RESTRICT) ; quantité > 0 ; prix ≥ 0 |
| commandes | id, numero, client\_id, devis\_id, utilisateur\_id, statut, montant\_remise, total, date\_creation | PK id ; numero unique ; FK client\_id (RESTRICT) ; devis\_id nullable et unique, FK (RESTRICT) ; FK utilisateur\_id (gestionnaire, nullable) ; statut dans (en\_attente, confirmee, terminee, annulee) |
| lignes\_commande | id, commande\_id, produit\_id, libelle, quantite, prix\_unitaire | PK id ; FK commande\_id (CASCADE), produit\_id (RESTRICT) ; quantité > 0 ; prix figé à la commande |
| journaux\_audit | id, utilisateur\_id, action, entite, entite\_id, date\_creation | PK id ; FK utilisateur\_id (RESTRICT) ; action et entité non vides |

Relations : un utilisateur de rôle client possède une fiche client ; un client a plusieurs devis et commandes ; un devis a plusieurs lignes et peut donner au plus une commande ; une commande a plusieurs lignes ; chaque ligne concerne un produit ; chaque produit appartient à une catégorie.

### Règles garanties par la base (triggers)

- Un devis ne peut pas passer à `envoye` sans au moins une ligne.
- Une commande ne peut pas passer à `confirmee` ou `terminee` sans au moins une ligne.
- Le client d'une commande issue d'un devis doit être celui du devis (à l'insertion et à la modification).
- Le total d'un devis ou d'une commande est recalculé automatiquement à chaque ajout, modification ou suppression d'une ligne, et à chaque changement de remise : total = somme (quantité × prix unitaire) − remise, avec un minimum de zéro. La date de mise à jour du devis est actualisée au passage.

### MCD (Merise)

Le MCD suit la méthode Merise : un rectangle est une entité, un ovale une association, et chaque couple (min,max) donne la cardinalité lue du côté de l'entité. Les attributs sont ceux du tableau ci-dessus. Le schéma ci-dessous est un équivalent relationnel du MCD pour les neuf tables ; le MCD graphique (Looping ou autre outil) est à redessiner d'après le tableau des associations, sans les entités retirées du périmètre (ordonnance, paiement).

```mermaid
erDiagram
    UTILISATEURS ||--o| CLIENTS : possede
    UTILISATEURS |o--o{ DEVIS : redige
    UTILISATEURS |o--o{ COMMANDES : enregistre
    UTILISATEURS ||--o{ JOURNAUX_AUDIT : trace
    CLIENTS ||--o{ DEVIS : demande
    CLIENTS ||--o{ COMMANDES : passe
    DEVIS ||--o| COMMANDES : transforme
    DEVIS ||--|{ LIGNES_DEVIS : compose
    COMMANDES ||--|{ LIGNES_COMMANDE : contient
    CATEGORIES ||--o{ PRODUITS : classe
    PRODUITS ||--o{ LIGNES_DEVIS : concerne
    PRODUITS ||--o{ LIGNES_COMMANDE : concerne
```

| Association | Entité A (min,max) | Entité B (min,max) | Attributs portés | Traduction en SQLite |
| --- | --- | --- | --- | --- |
| POSSÉDER | CLIENT (1,1) | UTILISATEUR (0,1) | — | `utilisateur_id` (NOT NULL, UNIQUE) dans `clients` |
| DEMANDER | CLIENT (0,n) | DEVIS (1,1) | — | `client_id` dans `devis` |
| RÉDIGER | UTILISATEUR (0,n) | DEVIS (0,1) | — | `utilisateur_id` (nullable) dans `devis` |
| TRANSFORMER | DEVIS (0,1) | COMMANDE (0,1) | — | `devis_id` (nullable, UNIQUE) dans `commandes` |
| COMPOSER | DEVIS (1,n) | PRODUIT (0,n) | libellé, quantité, prix unitaire | table `lignes_devis` |
| PASSER | CLIENT (0,n) | COMMANDE (1,1) | — | `client_id` dans `commandes` |
| ENREGISTRER | UTILISATEUR (0,n) | COMMANDE (0,1) | — | `utilisateur_id` (nullable) dans `commandes` |
| CONTENIR | COMMANDE (1,n) | PRODUIT (0,n) | libellé, quantité, prix unitaire (figé à la commande) | table `lignes_commande` |
| CLASSER | PRODUIT (1,1) | CATÉGORIE (0,n) | — | `categorie_id` dans `produits` |
| TRACER | JOURNAL (1,1) | UTILISATEUR (0,n) | — | `utilisateur_id` dans `journaux_audit` |

Un devis ou une commande est attribué au gestionnaire dès que celui-ci la prend en charge ; tant que ce n'est pas le cas, `utilisateur_id` reste vide. Un devis `en_attente` créé par un client n'a pas encore de ligne : la cardinalité (1,n) côté lignes s'applique à partir de l'envoi.

### Du MCD au MLD avec SQLite

Règles de passage appliquées : chaque entité devient une table ; une association dont un côté est de cardinalité maximale 1 devient une clé étrangère dans la table de ce côté ; une association (x,n)–(x,n) devient une table, ici `lignes_devis` et `lignes_commande`.

Particularités de SQLite à respecter et à justifier dans le README :

- La base est un fichier unique (par exemple `database/optique.sqlite`), ouvert avec PDO et le pilote `sqlite`. Le fichier reste hors du dossier `public/`, sinon il serait téléchargeable.
- Les clés étrangères sont désactivées par défaut : exécuter `PRAGMA foreign_keys = ON;` à chaque ouverture de connexion (le script SQL le fait pour sa propre exécution, pas pour les connexions de l'application).
- SQLite type les colonnes par affinité (INTEGER, TEXT, REAL, BLOB) : dates en TEXT au format ISO 8601 (UTC), montants en INTEGER pour éviter les erreurs d'arrondi des REAL (choix à justifier), identifiants en `INTEGER PRIMARY KEY AUTOINCREMENT`.
- Pas de type énuméré : rôles, types de catégorie, genres et statuts sont contrôlés par des contraintes `CHECK`, comme les prix et les quantités.
- E-mails, noms de catégorie et références produit sont comparés sans tenir compte de la casse (`COLLATE NOCASE`).
- Les noms de tables sont en français ; `commandes` évite le mot réservé SQL `order`.
- La création d'une commande à partir d'un devis s'exécute dans une transaction PDO.
- SQLite verrouille la base pendant une écriture : acceptable pour une boutique à faible trafic, limite à signaler dans les points ouverts. Les détails (types, clés étrangères, verrouillage, triggers) sont à sourcer dans la documentation officielle de SQLite.

À produire : le MCD final, le MLD et le script SQL SQLite (schéma, index, contraintes, triggers, jeu de données de démonstration) ; l'outil de modélisation est à justifier (par exemple Looping pour Merise, draw.io ou dbdiagram.io).

## 7. Choix techniques (à justifier dans la note de recherche)

| Besoin | Proposition | Justification à développer |
| --- | --- | --- |
| Framework | Flight PHP (micro-framework) | Léger, routage simple, extensible ; absence de structure imposée, donc l'organisation du code est à définir par le binôme |
| Base de données | SQLite via PDO (extension pdo\_sqlite) | Base contenue dans un seul fichier, sans serveur à installer ; requêtes préparées et transactions ; clés étrangères à activer à chaque connexion (voir section 6) |
| Vues | Moteur de vues de Flight (ou Latte) | Séparation logique et affichage, échappement automatique selon le moteur |
| Sécurité | `password_hash`, sessions, CSRF, requêtes préparées | Protection contre les failles les plus courantes (se référer à l'OWASP Top 10) |
| Front-end | HTML, CSS, JavaScript léger, éventuellement un framework CSS | Accessibilité et simplicité |
| Graphiques | Chart.js ou équivalent | À comparer |
| PDF | Dompdf ou TCPDF | À comparer |
| Dépendances | Composer | Gestion et verrouillage des versions |
| Versionnement | Git, branches par fonctionnalité | Travail en binôme |

Structure de dossiers proposée : `public/` (point d'entrée `index.php`), `app/controllers`, `app/models`, `app/views`, `app/middleware`, `config/`, `database/` (schéma et jeu de données), `docs/` (maquettes, note de recherche).

## 8. Design d'interface

| Besoin de design | Décisions et pistes à documenter |
| --- | --- |
| Comprendre l'utilisateur | Personas : client (visiteur puis connecté), gérant, administrateur. Parcours principal : consulter le catalogue → demander un devis → accepter ou refuser le devis proposé → suivre sa commande |
| Structurer l'information | Menu selon le rôle : Catalogue (tous) ; Mes devis, Mes commandes, Profil (client) ; Clients, Devis, Commandes, Catalogue, Tableau de bord (gestionnaire) ; Administration (administrateur). Un tri par cartes peut servir à valider ce regroupement avec de vrais utilisateurs |
| Identité visuelle | Charte : nom de la boutique, logo, palette, typographies, ton des messages |
| Mise en forme | Grille, échelle d'espacement, hiérarchie typographique : choix à justifier |
| Couleur et accessibilité | Contraste minimal : se référer aux critères WCAG 2.1 (W3C) ; taille des zones tactiles : valeur à citer depuis la source retenue |
| Composants cohérents | Mini design system : boutons, champs, tableaux, badges de statut (devis, commande), alertes |
| Retour visuel et états | États à dessiner par composant : normal, survol, focus, désactivé, erreur, chargement |
| Prototyper et tester | Outil de maquette (Figma, Penpot, etc.) ; test avec un petit nombre d'utilisateurs, protocole à décrire |

Écrans à maquetter : connexion, inscription, tableau de bord, liste et fiche client, catalogue, fiche produit, formulaire de produit, demande de devis, préparation de devis (gestionnaire), mes devis (accepter ou refuser), aperçu PDF du devis, liste et détail de commande, journal des actions, profil, administration des comptes, page 404.

## 9. Niveaux de réalisation

- **Niveau 1, socle** : inscription, connexion, rôles, gestion des clients (liste, détail, formulaire).
- **Niveau 2, complet** : catalogue (catégories et produits), demande et validation de devis par le client, commandes, tri, recherche, filtres, tableau de bord, profil, journal des actions.
- **Niveau 3, avancé** : mot de passe oublié par e-mail, corbeille des produits (restauration depuis `date_suppression`), export PDF des devis, reçu ou facture imprimable.

Objectif du binôme : niveau 2 complet, puis les éléments du niveau 3 par ordre de valeur (PDF du devis en priorité).

## 10. Livrables

- Dépôt Git avec un README (installation, comptes de démonstration, points ouverts).
- Script SQL SQLite du schéma (tables, index, triggers) et jeu de données de démonstration (clients, produits, devis, commandes réalistes).
- Maquettes de l'interface.
- Application fonctionnelle.
- Note de recherche : une réponse courte (3 à 5 lignes) par piste, avec les sources consultées.

## 11. Scénario de démonstration

1. En visiteur, consulter le catalogue, puis demander un devis : redirection vers l'inscription.
2. S'inscrire, se connecter (rôle Client) et envoyer la demande : le devis est `en_attente`.
3. En gestionnaire, traiter la demande : ajouter les lignes (monture, verres, traitements), fixer remise et date de validité, envoyer le devis (le total se calcule seul).
4. En client, accepter le devis : la commande est créée avec les lignes du devis.
5. En gestionnaire, confirmer la commande, puis la marquer terminée.
6. Filtrer la liste des produits (catégorie, marque, prix).
7. Tenter une action interdite avec un compte Client (par exemple ouvrir le devis d'un autre client ou accorder une remise) : refus affiché.
8. Supprimer un produit avec confirmation (suppression logique) et constater qu'il reste visible dans un ancien devis.
9. Consulter le tableau de bord et le journal des actions.

## 12. Points ouverts à trancher par le binôme

- Durée de validité par défaut d'un devis.
- Gestion de la TVA ou des taxes applicables localement (le schéma ne stocke qu'un total en Ariary).
- Hébergement cible et envoi d'e-mails (service SMTP à choisir).
- Cadre légal pour les données personnelles, sachant que les ordonnances ne sont pas enregistrées.
- Devis obligatoire ou non pour l'optique correctrice à Madagascar (source à citer).
- Rôle employé du modèle ITUniversity fusionné dans le gestionnaire : à justifier, ou ajouter un rôle Vendeur si la boutique a du personnel.
- Client de comptoir : la fiche client exigeant un compte utilisateur, décider comment le gestionnaire crée ce compte (mot de passe provisoire, activation par le client).
- Règle de changement de statut d'un devis ou d'une commande (transitions autorisées) : à appliquer côté application, le schéma ne contrôle que les valeurs.
- Expiration des devis : tâche planifiée ou vérification à la consultation.
- Mutuelle ou assurance : hors périmètre.
