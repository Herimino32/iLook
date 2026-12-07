# Cahier des charges : application de gestion pour un opticien

Projet en binôme · ITUniversity · Décembre 2026 · Technologie : Flight PHP

## 1. Contexte et objectif

Le contexte choisi est celui d'une **boutique d'optique** (opticien indépendant). Le gérant souhaite une application web pour gérer ses **clients**, ses **montures et verres**, ses **devis** et ses **ventes (commandes)**.

Les clients de la boutique sont eux-mêmes utilisateurs de l'application : ils consultent le catalogue, demandent un devis en ligne et suivent leurs achats. Le gérant traite les demandes, les commandes et le stock.

Le cadre général du cahier des charges ITUniversity est conservé (authentification, rôles, listes, détails, formulaires, suppression, tableau de bord, profil, retours utilisateur). Les libellés sont adaptés au métier : le « produit » devient une **monture** ou un **verre**, et la « commande » est une **vente**, souvent précédée d'un **devis**.

Objectifs principaux :

- Remplacer le carnet papier et les devis manuscrits par une base de données centralisée.
- Produire des devis clairs, les faire accepter, puis les transformer en vente sans ressaisie.
- Suivre le catalogue de montures et leur stock.
- Donner au gérant une vue synthétique de l'activité.
- Permettre au client de consulter le catalogue, demander un devis, le valider ou le refuser, puis confirmer son achat par **QR code**.
- Distinguer deux circuits de vente : **avec correction** (ordonnance, devis, acompte, fabrication) et **directe** (solaires, accessoires, sans devis).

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
| Back-end Flight | Authentification, rôles, clients | Montures, devis, ventes |
| Interface | Maquettes, charte | Intégration, états des écrans |
| Recherche | Pistes sécurité et données | Pistes design et listes |

## 3. Rôles et droits

Dans ce projet, le client de la boutique est l'utilisateur de l'application. Le rôle « Utilisateur » du modèle ITUniversity (employé qui saisit les commandes) est donc renommé **Client**, et la saisie des devis et des ventes revient au gestionnaire. Cet écart par rapport au modèle est à justifier dans le README.

- **Visiteur** : personne non connectée. Elle consulte le catalogue (sans prix d'achat) et peut s'inscrire ou se connecter.
- **Client** : visiteur qui a créé un compte. Il demande des devis, les accepte ou les refuse, et suit ses achats.
- **Gestionnaire** : responsable de l'activité (gérant). Il traite les demandes de devis, propose les devis avec un délai, gère les ventes, le stock et les remises, et confirme les achats par QR code.
- **Administrateur** : responsable des comptes et des droits.

### 3.1 Parcours simples par rôle

**Visiteur → Client : demande de devis (cas principal, avec correction)**

1. Le visiteur consulte le catalogue (montures, verres, solaires), sans compte.
2. Il demande un devis : l'application l'invite à créer un compte ou à se connecter.
3. Il s'inscrit et s'authentifie (rôle Client), puis revient à sa demande.
4. Il remplit la demande : monture souhaitée, ordonnance jointe, message. Statut du devis : **demandé**.
5. Le gestionnaire traite la demande : vérifie le stock, chiffre verres et traitements, applique une remise éventuelle, fixe le **délai**, puis envoie. Statut : **proposé**.
6. Le client consulte le devis et l'**accepte** ou le **refuse**.
7. S'il accepte, le devis devient une vente et un **QR code** est généré.
8. Le client présente le QR en boutique ; le gestionnaire le scanne : **l'achat est confirmé** (acompte, stock mis à jour).
9. Suivi de la vente : en préparation → prête → remise au client.

**Vente directe (solaires, accessoires)** : le gestionnaire saisit la vente au comptoir, sans devis ; le client peut ne pas avoir de compte.

**Gestionnaire** : tableau de bord (devis à traiter, ventes, stock bas) → traite les demandes → confirme les achats par QR → valide les annulations.

**Administrateur** : crée les comptes → attribue les rôles → désactive un compte.

### 3.2 Tableau des droits

Tableau des droits proposé (C = créer, L = lire, M = modifier, S = supprimer, — = interdit). Il reste à valider avec le client fictif.

| Fonctionnalité | Visiteur | Client | Gestionnaire | Administrateur |
| --- | --- | --- | --- | --- |
| Page d'accueil et connexion | L | L | L | L |
| Inscription | C | — | — | — |
| Catalogue montures et verres (sans prix d'achat pour visiteur et client) | L | L | C, L, M, S | L |
| Fiche client | — | L, M (la sienne) | C, L, M, S | L |
| Ordonnances | — | C, L (les siennes) | C, L, M | — |
| Devis | — | C (demande), L (les siens), accepter ou refuser | C, L, M, S | L |
| Remises | — | — | Accorder, modifier | — |
| Ventes | — | L (les siennes), afficher son QR | C, L, M, S (annulation), confirmer par QR | L |
| Stock (ajustements) | — | — | C, L, M | — |
| Tableau de bord | — | — | Tous les indicateurs | Indicateurs de comptes |
| Profil personnel | — | L, M | L, M | L, M |
| Gestion des comptes et rôles | — | — | — | C, L, M, S |
| Journal des actions | — | — | L | L |

Décisions à justifier dans le README : qui peut voir les ordonnances (données de santé) et pourquoi l'administrateur n'y a pas accès par défaut ; pourquoi seul le gestionnaire accorde les remises ; pourquoi un client ne voit que ses propres devis et ventes (vérification côté serveur de l'appartenance de chaque donnée).

## 4. Fonctionnalités attendues

### 4.1 Authentification

- Inscription, connexion, déconnexion, réinitialisation du mot de passe.
- Mots de passe stockés sous forme de hachage avec `password_hash()` et vérifiés avec `password_verify()` (fonctions natives de PHP).
- Gestion par session côté serveur, avec régénération de l'identifiant de session à la connexion.
- Un nouveau compte reçoit le rôle Client et une fiche client liée ; seul l'Administrateur peut changer un rôle.
- Un visiteur qui demande un devis est redirigé vers la connexion, puis revient à sa demande.
- Pistes à documenter : comment stocker un mot de passe en sécurité ; session ou jeton.

### 4.2 Autorisation

- Quatre rôles, pages et actions réservées selon le tableau de la section 3.
- Vérification **côté serveur** avant chaque action sensible, via un filtre exécuté avant la route (`Flight::before('start', ...)` ou une classe middleware). Masquer un bouton dans l'interface ne suffit pas.
- Réponse 403 claire pour une action interdite, 401 ou redirection vers la connexion pour un visiteur.
- Pistes : différence entre authentification et autorisation ; où vérifier les droits.

### 4.3 Navigation

- Menu adapté au rôle connecté.
- Une adresse par écran, déclarée avec `Flight::route()` (par exemple `/clients`, `/clients/@id`, `/devis`, `/ventes`).
- Page introuvable gérée avec `Flight::map('notFound', ...)`.
- Pistes : ce qu'est une route ; traitement d'une adresse inexistante.

### 4.4 Listes

Listes des clients, montures, devis et ventes avec :

- pagination côté serveur (`LIMIT` / `OFFSET` en SQL),
- tri sur une colonne choisie parmi une liste blanche,
- recherche (nom, téléphone, référence de monture),
- filtres adaptés : marque, matière, genre, fourchette de prix, statut du devis, période de vente.

Les paramètres de tri et de filtre passent par requêtes préparées, jamais par concaténation SQL.

### 4.5 Détail

- **Fiche client** : coordonnées, ordonnances, devis, ventes.
- **Fiche monture** : photo, référence, marque, matière, couleur, prix, stock.
- **Fiche devis** : lignes, totaux, statut, historique.
- Les données liées sont chargées par jointures ou requêtes groupées pour éviter le problème N+1.
- Identifiant inexistant : page 404, sans message technique.

### 4.6 Formulaires

- Création et modification pour clients, ordonnances, montures, verres, devis, ventes.
- Validation **côté serveur** (obligatoire) et côté navigateur (confort).
- Protection contre le double envoi (désactivation du bouton, jeton de formulaire à usage unique ou redirection après envoi).
- Protection CSRF sur tous les formulaires modifiant des données.
- Échappement systématique des sorties HTML contre le XSS.

### 4.7 Suppression

- Suppression précédée d'une confirmation.
- **Suppression logique** (champ `deleted_at`) pour clients, montures et devis, car des ventes et des documents comptables y sont liés ; suppression définitive réservée aux données sans lien.
- Règle pour les données liées : un client ayant des ventes ne peut pas être supprimé définitivement (clé étrangère `RESTRICT`).

### 4.8 Tableau de bord

Indicateurs proposés pour le métier :

- chiffre d'affaires de la période,
- nombre de ventes de la période,
- nombre de devis en attente et taux de conversion devis → vente,
- montures en stock bas,
- top des marques vendues.

Graphique : courbe du chiffre d'affaires dans le temps (donnée continue) et barres pour les ventes par marque (comparaison de catégories). Choix de la bibliothèque (par exemple Chart.js) à justifier.

### 4.9 Profil et paramètres

- Modification du nom et de l'e-mail.
- Changement de mot de passe : demande du mot de passe actuel.
- Changement d'e-mail : vérification supplémentaire (ressaisie du mot de passe, confirmation par e-mail en niveau 3).

### 4.10 Retour utilisateur

Pour chaque écran, prévoir les états : chargement, état vide, succès, erreur de validation, erreur serveur. Les erreurs montrées à l'utilisateur sont rédigées simplement ; le détail technique va dans un fichier de log, jamais à l'écran.

## 5. Fonctionnalités propres à l'optique

### 5.1 Ordonnances

Chaque client peut avoir plusieurs ordonnances, avec pour chaque œil : sphère, cylindre, axe, addition, plus l'écart pupillaire, la date et le prescripteur. Les intervalles de valeurs acceptés par la validation doivent être **sourcés** (documentation d'optique ou ophtalmologie) avant d'être codés. Le client peut joindre un scan de son ordonnance (image ou PDF) à sa demande de devis ; le gestionnaire saisit les valeurs. Le téléversement est contrôlé (type, taille) et le fichier est stocké hors du dossier `public/`.

### 5.2 Devis

**Pourquoi un devis ?** Une paire correctrice est faite sur mesure : son prix dépend de la monture, des verres (selon l'ordonnance) et des traitements. Le client doit voir le prix avant de s'engager. Dans certains pays (par exemple la France), le devis est même obligatoire pour l'optique correctrice : à vérifier pour Madagascar et à citer en source dans la note de recherche. Pour les solaires, accessoires ou une monture seule, une vente directe sans devis suffit.

- Le client demande un devis depuis le catalogue (monture souhaitée, message, ordonnance jointe) ; le gestionnaire le prend en charge, vérifie le stock, chiffre verres et traitements, fixe le délai et l'envoie.
- Un devis est rattaché à un client, éventuellement à une ordonnance, et contient des lignes : monture, verres, traitements (antireflet, durcissement, etc.), main-d'œuvre éventuelle.
- Numérotation unique et séquentielle (par exemple `DEV-2026-0001`).
- Statuts : demandé (par le client), proposé (par le gestionnaire, avec délai), accepté, refusé, expiré. Un brouillon interne reste possible avant l'envoi.
- Remise : fixée uniquement par le gestionnaire sur le devis proposé.
- Deux délais à ne pas confondre : la **validité du devis** (date limite pour accepter, valeur par défaut à décider et justifier) et le **délai de fabrication** annoncé (en jours, à compter de l'acceptation).
- Un devis accepté devient **non modifiable** ; une modification crée une nouvelle version.
- Export du devis en PDF (bibliothèque à choisir et justifier, par exemple Dompdf ou TCPDF).
- À l'acceptation par le client, le devis est converti en vente avec reprise des lignes, puis le QR code est généré (voir 5.7).

### 5.3 Vente de montures et verres

- Une vente vient en principe d'un devis accepté ; le gestionnaire peut aussi la saisir directement (client au comptoir, solaires, accessoires).
- Statuts : en attente de confirmation (QR), en préparation (verres commandés ou montage), prête, remise au client, annulée.
- Une vente issue d'un devis commence par un acompte (montant ou pourcentage à décider et justifier) ; une vente directe est payée en une fois.
- Paiement : acompte et solde, mode de paiement (espèces, mobile money, carte, selon le contexte local). Devise : Ariary (MGA), avec format d'affichage cohérent.
- À la confirmation de la vente (scan du QR), le stock de la monture est décrémenté dans une **transaction SQL** ; en cas d'annulation, il est réincrémenté. Réserver ou non le stock dès l'acceptation du devis est un point ouvert.
- Facture ou reçu imprimable.

### 5.4 Catalogue et stock

- Catégories : montures optiques, solaires, verres, accessoires, entretien.
- Montures : référence, marque, modèle, matière, forme, couleur, taille, genre, prix d'achat, prix de vente, stock, seuil d'alerte, photo.
- Verres : type (unifocal, progressif), indice, traitements, prix.
- Alerte de stock bas visible sur le tableau de bord.

### 5.5 Données personnelles et santé

Les ordonnances sont des données de santé. À documenter dans le README : minimisation des données, accès restreint par rôle, absence de données sensibles dans les logs, droit de suppression ou d'anonymisation d'un client. Le cadre légal applicable (Madagascar et éventuellement international) est à rechercher et citer.

### 5.6 Types de lunettes et priorités

La monture n'est qu'un support : ce sont les **verres** qui corrigent la vue. Il est donc possible de vendre tous les genres, mais avec des priorités pour l'application.

| Catégorie | Utilité | Priorité |
| --- | --- | --- |
| Montures optiques + verres unifocaux | Myopie, hypermétropie, astigmatisme | **Essentiel** |
| Verres progressifs / bifocaux | Presbytie | **Essentiel** |
| Traitements (antireflet, filtre lumière bleue, photochromique) | Confort, écrans, soleil | Options sur le devis |
| Lunettes solaires (avec ou sans correction) | Protection UV | Niveau 2 |
| Accessoires (étuis, chiffons, produits d'entretien) | Vente additionnelle | Optionnel |
| Lentilles de contact | Alternative aux lunettes | Niveau 3 : stock et renouvellement plus complexes, règles propres |

Ordre conseillé : montures + verres + solaires, traitements en options. Aucune affirmation de popularité n'est faite ici ; si le binôme en avance une, elle doit être appuyée sur une source fiable (étude de marché, ordre professionnel).

### 5.7 Confirmation d'achat par QR code

- Quand le client accepte un devis, l'application crée la vente et génère un QR code affiché dans son espace (et imprimable).
- Le QR ne contient qu'une adresse avec un **jeton aléatoire** (par exemple `/ventes/verifier/<jeton>`), généré avec `random_bytes()`. Il ne contient aucune donnée personnelle ni de santé.
- Le gestionnaire connecté scanne le QR (ou saisit le code) : la page affiche la vente et lui permet de **confirmer l'achat** (enregistrement de l'acompte, baisse du stock, statut « en préparation »).
- Le jeton est à usage unique, a une date d'expiration, et sa vérification se fait côté serveur ; un client ne peut pas confirmer lui-même sa vente.
- Bibliothèque de génération de QR à choisir et justifier. Les règles de sécurité (jeton, expiration, usage unique) sont à sourcer, par exemple dans l'OWASP.

## 6. Modèle de données

Entités du cahier des charges de base : User, Customer, Category, Product, Order, OrderLine. Entités ajoutées pour l'optique : Prescription, Quote, QuoteLine, Payment. Entité avancée : AuditLog.

| Entité | Attributs principaux | Clés et contraintes |
| --- | --- | --- |
| User | id, name, email, password\_hash, role, created\_at | PK id ; email unique ; role dans (client, gestionnaire, administrateur) |
| Customer | id, first\_name, last\_name, phone, email, address, birth\_date, notes, user\_id, deleted\_at | PK id ; téléphone ou e-mail obligatoire ; user\_id FK nullable et unique (compte lié ; vide pour un client de comptoir sans compte) |
| Prescription | id, customer\_id, od\_sphere, od\_cylinder, od\_axis, od\_addition, og\_sphere, og\_cylinder, og\_axis, og\_addition, pupillary\_distance, prescriber, issued\_on, scan\_file | PK id ; FK customer\_id ; contraintes de plage à sourcer |
| Category | id, name, type | PK id ; name unique |
| Product | id, category\_id, reference, brand, model, material, color, size, gender, purchase\_price, sale\_price, stock, stock\_alert, photo, lens\_type, lens\_index, deleted\_at | PK id ; FK category\_id ; reference unique ; prix ≥ 0 ; stock ≥ 0 ; lens\_type et lens\_index renseignés seulement pour les verres |
| Quote | id, number, customer\_id, prescription\_id, user\_id, status, request\_note, lead\_time\_days, valid\_until, discount\_amount, total, requested\_at, created\_at | PK id ; number unique ; FK customer\_id, prescription\_id (nullable), user\_id (gestionnaire, nullable tant que le devis n'est pas pris en charge) ; lead\_time\_days > 0 une fois le devis proposé |
| QuoteLine | id, quote\_id, product\_id, label, quantity, unit\_price | PK id ; FK quote\_id (CASCADE), product\_id ; quantité > 0 |
| Order | id, number, customer\_id, quote\_id (nullable), user\_id, status, qr\_token, qr\_expires\_at, confirmed\_at, discount\_amount, total, created\_at | PK id ; number unique ; FK customer\_id (RESTRICT), quote\_id, user\_id (gestionnaire) ; qr\_token unique |
| OrderLine | id, order\_id, product\_id, quantity, unit\_price | PK id ; FK order\_id (CASCADE), product\_id ; prix figé à la vente |
| Payment | id, order\_id, amount, method, paid\_at | PK id ; FK order\_id ; amount > 0 |
| AuditLog (niveau 3) | id, user\_id, action, entity, entity\_id, created\_at | PK id ; FK user\_id |

Relations : un client a plusieurs ordonnances, devis et ventes ; un devis a plusieurs lignes et peut donner une vente ; une vente a plusieurs lignes et plusieurs paiements ; chaque ligne concerne un produit.

### MCD (Merise)

Le MCD suit la méthode Merise : un rectangle est une entité, un ovale une association, et chaque couple (min,max) donne la cardinalité lue du côté de l’entité. Les attributs sont ceux du tableau ci-dessus, `id` étant l’identifiant. Le MCD est coupé en deux dessins pour rester lisible ; DEVIS et COMMANDE figurent dans les deux.

&#91;embedded content: MCD · ventes et devis · 7 entités, 9 associations\]

Une ordonnance appartient à un seul client ; un devis, demandé par un client et éventuellement basé sur une ordonnance, devient au plus une commande.

&#91;embedded content: MCD · comptes et traçabilité · 4 entités, 3 associations\]

Chaque commande et chaque ligne du journal est attribuée à un seul utilisateur ; un devis l'est dès que le gestionnaire le prend en charge.

| Association | Entité A (min,max) | Entité B (min,max) | Attributs portés | Traduction en SQLite |
| --- | --- | --- | --- | --- |
| AVOIR | ORDONNANCE (1,1) | CLIENT (0,n) | — | `customer_id` dans `prescription` |
| BASER SUR | ORDONNANCE (0,n) | DEVIS (0,1) | — | `prescription_id` (nullable) dans `quote` |
| DEMANDER | CLIENT (0,n) | DEVIS (1,1) | — | `customer_id` dans `quote` |
| RÉDIGER | UTILISATEUR (0,n) | DEVIS (0,1) | — | `user_id` (nullable) dans `quote` |
| POSSÉDER | UTILISATEUR (0,1) | CLIENT (0,1) | — | `user_id` (nullable, UNIQUE) dans `customer` |
| TRANSFORMER | DEVIS (0,1) | COMMANDE (0,1) | — | `quote_id` (nullable, UNIQUE) dans `orders` |
| COMPOSER | DEVIS (1,n) | PRODUIT (0,n) | libellé, quantité, prix unitaire | table `quote_line` |
| PASSER | CLIENT (0,n) | COMMANDE (1,1) | — | `customer_id` dans `orders` |
| ENREGISTRER | UTILISATEUR (0,n) | COMMANDE (1,1) | — | `user_id` dans `orders` |
| CONTENIR | COMMANDE (1,n) | PRODUIT (0,n) | quantité, prix unitaire (figé à la vente) | table `order_line` |
| RÉGLER | COMMANDE (0,n) | PAIEMENT (1,1) | — | `order_id` dans `payment` |
| CLASSER | PRODUIT (1,1) | CATÉGORIE (0,n) | — | `category_id` dans `product` |
| TRACER | JOURNAL (1,1) | UTILISATEUR (0,n) | — | `user_id` dans `audit_log` |

Comptes clients : l'association POSSÉDER (UTILISATEUR (0,1) – CLIENT (0,1)) est à ajouter au MCD, et RÉDIGER passe à (0,1) côté DEVIS tant que le gestionnaire n'a pas pris la demande en charge. Les deux schémas du MCD sont à mettre à jour en conséquence.

### Du MCD au MLD avec SQLite

Règles de passage appliquées : chaque entité devient une table ; une association dont un côté est de cardinalité maximale 1 devient une clé étrangère dans la table de ce côté ; une association (x,n)–(x,n) devient une table, ici `quote_line` et `order_line`.

Particularités de SQLite à respecter et à justifier dans le README :

- La base est un fichier unique (par exemple `database/optique.sqlite`), ouvert avec PDO et le pilote `sqlite`. Le fichier reste hors du dossier `public/`, sinon il serait téléchargeable.
- Les clés étrangères sont désactivées par défaut : exécuter `PRAGMA foreign_keys = ON;` à chaque ouverture de connexion.
- SQLite type les colonnes par affinité (INTEGER, TEXT, REAL, BLOB) : dates en TEXT au format ISO 8601, montants en INTEGER pour éviter les erreurs d’arrondi des REAL (choix à justifier), identifiants en `INTEGER PRIMARY KEY AUTOINCREMENT`.
- Pas de type énuméré : rôles et statuts de devis ou de vente sont contrôlés par des contraintes `CHECK`, comme les prix et le stock (≥ 0).
- `order` est un mot réservé SQL : la table des ventes s’appelle `orders`.
- La vente (création, lignes, baisse du stock) s’exécute dans une transaction PDO.
- SQLite verrouille la base pendant une écriture : acceptable pour une boutique à faible trafic, limite à signaler dans les points ouverts. Les détails (types, clés étrangères, verrouillage) sont à sourcer dans la documentation officielle de SQLite.

À produire : le MCD final, le MLD et le script SQL SQLite (schéma, index, contraintes, jeu de données de démonstration) ; l'outil de modélisation est à justifier (par exemple Looping pour Merise, draw.io ou dbdiagram.io).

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
| QR code | Bibliothèque PHP de génération de QR (à choisir) | À comparer ; le QR ne contient qu'une adresse avec jeton aléatoire |
| Dépendances | Composer | Gestion et verrouillage des versions |
| Versionnement | Git, branches par fonctionnalité | Travail en binôme |

Structure de dossiers proposée : `public/` (point d'entrée `index.php`), `app/controllers`, `app/models`, `app/views`, `app/middleware`, `config/`, `database/` (schéma et jeu de données), `docs/` (maquettes, note de recherche).

## 8. Design d'interface

| Besoin de design | Décisions et pistes à documenter |
| --- | --- |
| Comprendre l'utilisateur | Personas : client (visiteur puis connecté), gérant, administrateur. Parcours principal : consulter le catalogue → demander un devis → accepter ou refuser le devis proposé → présenter le QR code en boutique |
| Structurer l'information | Menu selon le rôle : Catalogue (tous) ; Mes devis, Mes achats, Profil (client) ; Clients, Devis, Ventes, Stock, Tableau de bord (gestionnaire) ; Administration (administrateur). Un tri par cartes peut servir à valider ce regroupement avec de vrais utilisateurs |
| Identité visuelle | Charte : nom de la boutique, logo, palette, typographies, ton des messages |
| Mise en forme | Grille, échelle d'espacement, hiérarchie typographique : choix à justifier |
| Couleur et accessibilité | Contraste minimal : se référer aux critères WCAG 2.1 (W3C) ; taille des zones tactiles : valeur à citer depuis la source retenue |
| Composants cohérents | Mini design system : boutons, champs, tableaux, badges de statut (devis, vente), alertes |
| Retour visuel et états | États à dessiner par composant : normal, survol, focus, désactivé, erreur, chargement |
| Prototyper et tester | Outil de maquette (Figma, Penpot, etc.) ; test avec un petit nombre d'utilisateurs, protocole à décrire |

Écrans à maquetter : connexion, inscription, tableau de bord, liste et fiche client, formulaire d'ordonnance, catalogue, fiche monture, demande de devis, proposition de devis, mes devis (accepter ou refuser), QR code d'achat et écran de vérification, aperçu PDF du devis, liste et détail de vente, profil, administration des comptes, page 404.

## 9. Niveaux de réalisation

- **Niveau 1, socle** : inscription, connexion, rôles, gestion des clients (liste, détail, formulaire, suppression).
- **Niveau 2, complet** : montures et verres, demande et validation de devis par le client, ventes, QR code de confirmation (lien avec jeton), tri, recherche, filtres, ordonnances, tableau de bord, profil, gestion du stock.
- **Niveau 3, avancé** : mot de passe oublié par e-mail, historique des devis (versions), corbeille (restauration), journal des actions, export PDF des devis et factures, paiements échelonnés, lentilles de contact, lecture du QR par la caméra (sinon saisie manuelle du code).

Objectif du binôme : niveau 2 complet, puis les éléments du niveau 3 par ordre de valeur (PDF du devis en priorité).

## 10. Livrables

- Dépôt Git avec un README (installation, comptes de démonstration, points ouverts).
- Script SQL SQLite du schéma et jeu de données de démonstration (clients, montures, devis, ventes réalistes).
- Maquettes de l'interface.
- Application fonctionnelle.
- Note de recherche : une réponse courte (3 à 5 lignes) par piste, avec les sources consultées.

## 11. Scénario de démonstration

1. En visiteur, consulter le catalogue, puis demander un devis : redirection vers l'inscription.
2. S'inscrire, se connecter (rôle Client), joindre son ordonnance et envoyer la demande.
3. En gestionnaire, traiter la demande : choisir verres et traitements, fixer remise et délai, envoyer le devis.
4. En client, accepter le devis : la vente est créée et le QR code s'affiche.
5. En gestionnaire, scanner le QR : l'achat est confirmé, le stock baisse.
6. Filtrer la liste des montures (marque, prix).
7. Tenter une action interdite avec un compte Client (par exemple ouvrir le devis d'un autre client ou accorder une remise) : refus affiché.
8. Supprimer un client ou une monture avec confirmation.
9. Consulter le tableau de bord.

## 12. Points ouverts à trancher par le binôme

- Plages de valeurs valides pour les ordonnances (sources à trouver).
- Durée de validité par défaut d'un devis.
- Prise en compte d'une mutuelle ou d'une assurance (hors périmètre ou niveau 3).
- Gestion de la TVA ou des taxes applicables localement.
- Hébergement cible et envoi d'e-mails (service SMTP à choisir).
- Cadre légal pour les données de santé.
- Devis obligatoire ou non pour l'optique correctrice à Madagascar (source à citer).
- Pourcentage d'acompte par défaut.
- Lentilles de contact : hors périmètre ou niveau 3.
- Sens exact du QR : preuve d'acceptation présentée en boutique et scannée par le gérant (hypothèse retenue ici), ou autre usage (retrait, paiement) à confirmer.
- Rôle employé du modèle ITUniversity fusionné dans le gestionnaire : à justifier, ou ajouter un rôle Vendeur si la boutique a du personnel.
- Réservation du stock à l'acceptation du devis ou seulement à la confirmation par QR.