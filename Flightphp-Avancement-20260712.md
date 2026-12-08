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

(Légende : C = créer, L = lire, M = modifier, S = supprimer, — = interdit. La colonne « Utilisateur » correspond au rôle Client de notre projet.)

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| … | … | … | … | … |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| … | … | … |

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
| Liste | [ ] | … | … |
| Pagination | [ ] | … | … |
| Détail | [ ] | … | … |
| Page 404 pour un identifiant inexistant | [ ] | … | … |
| Formulaire de création avec validation côté serveur | [ ] | … | … |
| Modification | [ ] | … | … |
| Suppression avec confirmation | [ ] | … | … |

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

…

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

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
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
