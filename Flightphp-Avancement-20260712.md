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
| 1 | Organisation du binôme | Termine | … |
| 2 | Environnement installé |Termine | … |
| 3 | Premier « Hello » avec Flight | Termine| … |
| 4 | Cahier des charges lu et note de recherche commencée |En cours  | … |
| 5 | Modèle de données et base SQLite | À faire | … |
| 6 | Première entité de bout en bout (clients) | À faire | … |
| 7 | Authentification et rôles | À faire | … |
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de séance | À faire | … |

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

Tableau des droits proposé (C = créer, L = lire, M = modifier, S = supprimer, — = interdit). Il reste à valider avec le client fictif.

| Action | Visiteur | Client | Gestionnaire | Administrateur |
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

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Quel est le rôle d'un opticien-lunetier ? | L'opticien-lunetier conseille les personnes et leur propose des équipements adaptés à leurs besoins visuels. Il intervient notamment dans le choix des montures et des verres, la préparation et l'ajustement des lunettes ainsi que leur délivrance. Il exerce à la fois une activité technique, commerciale et de conseil. | [Ministère de la Santé – Répertoire des métiers](https://sante.gouv.fr/metiers-et-concours/les-metiers-de-la-sante/le-repertoire-des-metiers-de-la-sante-et-de-l-autonomie-fonction-publique/soins/sousfamille/appareillage-de-personnes/metier/opticien-lunetier) ; [ONISEP – Opticien-lunetier](https://www.onisep.fr/ressources/univers-metier/metiers/opticien-lunetier-opticienne-lunetiere) |
| Quelles sont les principales activités dans une boutique d'optique ? | Le professionnel accueille le client, comprend sa demande et le conseille. Il peut prendre les mesures nécessaires, préparer ou faire monter les équipements, remettre les lunettes et assurer les ajustements ou réparations courantes. Il participe aussi à la vente et au suivi des dossiers clients. | [ONISEP – Opticien-lunetier](https://www.onisep.fr/ressources/univers-metier/metiers/opticien-lunetier-opticienne-lunetiere) ; [Légifrance – Activités de montage et vente en optique-lunetterie](https://www.legifrance.gouv.fr/loda/id/JORFTEXT000028928035/2026-01-03) |
| Quels produits trouve-t-on dans un magasin d'optique ? | Un magasin d'optique propose principalement des montures de vue, des verres correcteurs, des lunettes solaires et, selon son activité, des lentilles de contact. Il peut également vendre des accessoires comme les étuis et les produits d'entretien. Les caractéristiques et les besoins diffèrent selon chaque famille de produits. | [ONISEP – Opticien-lunetier](https://www.onisep.fr/ressources/univers-metier/metiers/opticien-lunetier-opticienne-lunetiere) ; [Service francophone des métiers et des qualifications – Profil métier Opticien](https://sfmq.cfwb.be/fileadmin/sites/sfmq/uploads/Fichiers/Profils/Dispositifs_medicaux/DISPO_MEDIC-opti-V02-2023.pdf) |
| Pourquoi l'opticien doit-il connaître les besoins du client ? | Le choix d'un équipement dépend de la correction prescrite, de l'usage prévu, du confort recherché, de la morphologie et du budget du client. L'opticien doit donc écouter et questionner le client avant de lui proposer une solution. Le conseil personnalisé fait partie des compétences essentielles du métier. | [ONISEP – Opticien-lunetier](https://www.onisep.fr/ressources/univers-metier/metiers/opticien-lunetier-opticienne-lunetiere) ; [France compétences – BTS Opticien-lunetier](https://www.francecompetences.fr/recherche/rncp/1084) |
| À quoi sert une ordonnance dans la vente de lunettes correctrices ? | L'ordonnance contient les indications nécessaires à la réalisation d'un équipement de correction visuelle. Elle permet au professionnel de prendre connaissance de la correction prescrite et de préparer un équipement correspondant. Elle doit être associée au bon dossier client et traitée avec confidentialité. Les règles précises de délivrance dépendent de la réglementation du pays concerné. | [ONISEP – BTS Opticien-lunetier](https://www.onisep.fr/ressources/univers-formation/formations/post-bac/bts-opticien-lunetier) ; [Ministère de la Santé – Répertoire des métiers](https://sante.gouv.fr/metiers-et-concours/les-metiers-de-la-sante/le-repertoire-des-metiers-de-la-sante-et-de-l-autonomie-fonction-publique/soins/sousfamille/appareillage-de-personnes/metier/opticien-lunetier) |
| Pourquoi établir un devis avant certaines ventes ? | Un équipement correcteur peut comprendre une monture, des verres et différents traitements ou prestations. Son prix dépend donc de la composition de l'équipement et des besoins du client. Le devis permet de présenter les éléments et le prix avant que le client prenne sa décision. Les obligations légales relatives au devis doivent être vérifiées selon le pays, notamment à Madagascar. | [Légifrance – Activités de montage et vente en optique-lunetterie](https://www.legifrance.gouv.fr/loda/id/JORFTEXT000028928035/2026-01-03) ; [ONISEP – Opticien-lunetier](https://www.onisep.fr/ressources/univers-metier/metiers/opticien-lunetier-opticienne-lunetiere) |
| Quelles sont les étapes entre une demande de devis et la remise des lunettes ? | Le client exprime son besoin et transmet, lorsque nécessaire, son ordonnance. Le professionnel étudie la demande, propose un équipement et communique un devis. Après accord du client, la commande ou la préparation est lancée ; l'équipement est ensuite contrôlé, ajusté et remis au client. Le suivi permet de connaître l'avancement du dossier. | [Légifrance – Activités de montage et vente en optique-lunetterie](https://www.legifrance.gouv.fr/loda/id/JORFTEXT000028928035/2026-01-03) ; [France compétences – BTS Opticien-lunetier](https://www.francecompetences.fr/recherche/rncp/1084) |

---

## Étape 5 : Modèle de données et base SQLite

- [ ok] Attributs, types, clés et contraintes définis pour chaque entité
- [ok ] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [ ok] Fichier `schema.sql` écrit
- [ ok] Fichier `seed.sql` avec des données de démonstration
- [ ok] Base SQLite créée à partir des scripts
- [ok ] Connexion PDO fonctionnelle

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
la conception de la base est tres difficile car on doit predire tous les cas reels et adapter selon les besoins et penser la maniere dont elle evoluera sans casser les anciens données  .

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

…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | … | … |
| Connexion avec mot de passe haché | [ ] | … | … |
| Déconnexion | [ ] | … | … |
| Protection des pages selon le rôle | [ ] | … | … |
| Contrôle des droits sur chaque route | [ ] | … | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**
- Organisation du code : architecture MVC pour séparer les responsabilités :
  - Client.php : gestion des données et requêtes SQL.
  - ClientController.php : traitement des requêtes et logique métier.
  - views/clients/ : affichage des pages.
- Gestion des erreurs : affichage d'une page 404 lorsqu'un client n'existe pas et utilisation de requêtes préparées PDO pour sécuriser les accès à la base de données.
- Validation : contrôles côté navigateur (HTML5 et JavaScript) et côté serveur (PHP) pour vérifier les champs obligatoires, l'adresse e-mail, la date de naissance et les coordonnées.
- Suppression logique : utilisation de deleted_at pour désactiver un client sans supprimer définitivement ses données.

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

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Hasiman |
| Membre 2 | |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
