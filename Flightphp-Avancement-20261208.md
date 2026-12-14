# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) |Hasiman |
| ETU 1 (numéro étudiant du membre 1) |ETU004359 |
| Membre 2 (user git) | Herimino32! |
| ETU 2 (numéro étudiant du membre 2) | ETU004362 |
| Contexte choisi (gargote, papeterie, autre) |optique |
| Nom du projet | iLook |
| Adresse du dépôt Git |https://github.com/Herimino32/iLook.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 12/08/2026 |
| 2 | Commandes et lignes de commande | Terminé | 09/12/2026 |
| 3 | Tri, recherche et filtres | Termine | 08/12/2026 |
| 4 | Formulaires complets | Terminé | 09/12/2026 |
| 5 | Suppression logique et suppression définitive | Terminé | 09/12/2026 |
| 6 | Tableau de bord | Terminé côté modèle ; contrôle HTTP à faire | 11/12/2026 |
| 7 | Profil et paramètres | Terminé côté modèle ; contrôle HTTP à faire | 11/12/2026 |
| 8 | Navigation et retours à l'utilisateur | En cours (tests navigateur non réalisés) | — |
| 9 | Design finalisé | En cours (contraste, téléphone et test utilisateur à faire) | — |
| 10 | Jalon final et démonstration | En cours (scénario complet non réalisé) | — |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] |12/08/2026 | ETU004359 |
| Liste des produits avec leur catégorie | [x] | 12/08/2026 |ETU004359 |
| Détail d'un produit | [x] | 12/08/2026 | ETU004359|
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 12/08/2026 |ETU004359 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 12/08/2026 |ETU004359 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Chaque produit est associé à une catégorie grâce à une clé étrangère (categorie_id), garantissant qu'il appartient à une catégorie existante. La suppression d'une catégorie utilisée par un produit est interdite afin de préserver la cohérence des données. Les prix d'achat et de vente ainsi que le stock sont soumis à des contraintes empêchant les valeurs négatives. Le stock est initialisé à 0 par défaut. Enfin, chaque produit possède une référence unique pour éviter les doublons.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 09/12/2026 | ETU004362 |
| Création d'une commande avec plusieurs lignes | [x] | 09/12/2026 | ETU004362 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 09/12/2026 | ETU004362 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 09/12/2026 | ETU004362 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 09/12/2026 | ETU004362 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 09/12/2026 | ETU004362 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 09/12/2026 | ETU004362 |
| Annulation d'une commande par le gestionnaire | [x] | 09/12/2026 | ETU004362 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

À la création d’une ligne, le prix courant du produit est copié dans `prix_unitaire`.
Le total est recalculé automatiquement par SQLite : somme des quantités multipliées par leur prix, moins la remise.
Le prix copié garde le montant historique même si le prix du produit change ensuite.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Test CLI sur une base temporaire : un autre utilisateur ne récupère pas la commande et sa tentative de modification est refusée. Les contrôles HTTP restent à faire manuellement.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 12/09/2026 | ETU004359 |
| Recherche textuelle avec délai de déclenchement [x] | 12/09/2026 | ETU004359 |
| Filtres (statut, date, catégorie) [x] | 12/09/2026 | ETU004359 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse [x] | 12/09/2026 | ETU004359 |
| Message clair quand aucun résultat ne correspond [x] | 12/09/2026 | ETU004359 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire filter.php envoie en GET la recherche, la catégorie, les dates, le tri et la page.
index valide ces paramètres avec getParams et la configuration de Product.
construireWhere prépare les conditions SQL; countFiltered et getFiltered appliquent le comptage, le tri et la pagination.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** …
 100 000 produits synthétiques dans SQLite en mémoire ; comptage filtré et première page de 10 produits en 69,76 ms (17 857 résultats, génération des données exclue).


---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné (hors connexion)
- [x] Saisie conservée après une erreur (hors connexion ; les mots de passe ne sont jamais réaffichés)
- [x] Protection contre le double envoi (boutons désactivés après soumission)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Inscription | Prénom et nom obligatoires (100 caractères max.) ; e-mail obligatoire, valide et limité à 150 caractères ; mot de passe de 8 à 72 octets ; confirmation identique ; e-mail unique. | Message dédié affiché près de chaque champ ; prénom, nom et e-mail conservés après erreur. Les mots de passe ne sont pas réaffichés. |
| Connexion | E-mail et mot de passe obligatoires ; vérification des identifiants. | « E-mail ou mot de passe incorrect. » et erreur CSRF affichées en alerte en haut ; l'e-mail reste conservé, le mot de passe n'est pas réaffiché. Le formulaire de connexion est exclu des changements d'affichage local et de conservation. |
| Création/modification d'un client | Prénom et nom obligatoires (100 caractères max.) ; téléphone ou e-mail obligatoire ; e-mail valide si fourni ; date de naissance au format `AAAA-MM-JJ` et non future. | Erreurs associées au champ concerné ; les autres valeurs saisies sont conservées. |
| Création/modification d'un produit | Référence et nom obligatoires ; catégorie existante ; prix d'achat, prix de vente et stock entiers positifs ou nuls ; genre parmi les valeurs autorisées ; référence unique. | Erreurs affichées sous le champ correspondant ; valeurs saisies conservées. |
| Demande de devis | Session avec le rôle client et profil client associé ; la note est facultative. | Erreur de profil ou d'enregistrement affichée en alerte ; note conservée. |
| Préparation/envoi d'un devis | Statut brouillon ou envoyé ; remise entière positive ou nulle ; date facultative, valide et non passée ; lignes avec produits actifs et quantités entières positives ; au moins une ligne pour envoyer. | Erreurs affichées auprès des lignes, de la remise, de la validité ou de l'action ; valeurs saisies conservées. |
| Acceptation/refus d'un devis | Décision limitée à accepter/refuser ; devis envoyé, appartenant au client connecté et non expiré pour acceptation. | Décision invalide, devis non traitable ou devis expiré affiché près des boutons de décision. |
| Création d'une commande directe | Réservée au gestionnaire ; client valide sélectionné ; au moins une ligne ; produits actifs et quantités entières positives. | Erreurs affichées près du client ou de la ligne concernée ; client et lignes conservés. |
| Modification des lignes d'une commande | Réservée au gestionnaire ; commande en attente ; au moins une ligne avec produit actif et quantité entière positive. | Erreurs affichées près du produit ou de la quantité concernés ; lignes saisies conservées. |
| Changement de statut d'une commande | Réservé au gestionnaire ; statut parmi les transitions autorisées par le modèle et le schéma. | Erreur affichée près du champ de statut ; valeur soumise conservée. |
| Suppression d'un client / déconnexion | Jeton CSRF valide ; suppression réservée au gestionnaire et client existant ; déconnexion réservée à l'utilisateur connecté. | Refus HTTP 403 pour l'action non autorisée ou jeton invalide ; confirmation de suppression compatible avec la CSP. Les soumissions POST sont protégées contre les doubles envois. |
| Recherche et filtres (GET) | Tri sur liste blanche ; ordre ascendant/descendant ; filtres de catégories autorisées et dates au format `AAAA-MM-JJ`. | Valeurs hors liste ignorées ou remplacées par les valeurs par défaut ; message de liste vide si aucun résultat. |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ de suppression logique présent sur les entités concernées (`clients.deleted_at`, `produits.date_suppression`)
- [x] La suppression normale remplit la date de suppression au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées par défaut
- [x] Suppression définitive réservée à l'administrateur et possible seulement après suppression logique
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

La suppression logique d’un client ou d’un produit conserve la ligne et toutes ses références historiques. La suppression définitive est réservée à l’administrateur et n’est possible que depuis la liste des éléments supprimés. Les clés étrangères en `ON DELETE RESTRICT` bloquent l’effacement d’un client encore lié à un devis ou une commande, et d’un produit utilisé dans une ligne de devis ou de commande. Un client lié à un compte utilisateur est également conservé pour ne pas laisser un compte client sans profil. Cette règle privilégie la cohérence et l’historique des ventes plutôt qu’une suppression en cascade.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 09/12/2026 | ETU004362 |
| Chiffre d'affaires | [x] | 09/12/2026 | ETU004362 |
| Commandes en attente | [x] | 09/12/2026 | ETU004362 |
| Choix de la période | [x] | 09/12/2026 | ETU004362 |
| Graphique d'évolution adapté à la donnée | [x] | 09/12/2026 | ETU004362 |
| Totaux identiques à ceux des listes | [x] | 09/12/2026 | ETU004362 |

**Type de graphique choisi et justification :** …
Deux graphiques en SVG générés par PHP, sans Chart.js : la CSP du projet bloque les scripts externes, et le SVG marche hors ligne. Une courbe pour le chiffre d'affaires par jour, car c'est une donnée qui évolue dans le temps ; les jours sans vente sont à zéro, et on regroupe par mois au-delà de 62 jours (seuil choisi par le binôme). Des barres pour les 5 marques les plus vendues, car on compare des catégories ; en quantités et non en montants pour ne pas mélanger des prix différents. Les valeurs sont écrites et un tableau « Voir les données » complète chaque graphique.
Vérification CLI du 11/12/2026 sur base temporaire : test du modèle passé avec 5 000 commandes synthétiques, sans échec ; les totaux ont correspondu aux requêtes de contrôle indépendantes. Cela ne remplace pas le test d'affichage HTTP.
**Requête SQL principale du tableau de bord (à coller) :**

```sql
-- Série du chiffre d'affaires (TableauDeBord::SQL_SERIE_CA)
-- Commandes confirmées et terminées de la période ; jour local = UTC + 3 h (Madagascar)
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
ORDER BY periode;

-- Carte « Chiffre d'affaires » (même règle, total de la période)
SELECT COALESCE(SUM(total), 0) FROM commandes
WHERE statut IN ('confirmee', 'terminee')
  AND date_creation >= :debut AND date_creation < :fin;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail (modèle vérifié en CLI)
- [x] Changement de mot de passe avec saisie de l'ancien (modèle vérifié en CLI)
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Connecté avec le compte client `sarah@ilook.test`, j’ai ajouté `role=administrateur` aux requêtes de modification du profil et du mot de passe. Le profil a bien été enregistré, mais le rôle est resté « client » en base. Sarah reçoit toujours une réponse 403 sur `/tableau-de-bord` et `/clients` : le champ `role` est ignoré et le rôle est relu depuis la base à chaque requête.

Le test précédent est rapporté comme réalisé. Le test CLI du modèle a aussi passé les contrôles de profil (0 échec) sur une base temporaire. Les scénarios HTTP automatisés du profil ne sont pas vérifiés dans cette séance.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [ ] Message de succès et d'erreur après chaque action
- [ ] Indicateur de chargement ou retour visuel après une action
- [ ] État « liste vide » avec consigne
- [ ] Aucune trace technique affichée à l'utilisateur
- [ ] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** …

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

…

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` présents ; migration et seed exécutés sur base temporaire
- [x] Maquettes et charte présentes dans le dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : `4dd1ea26422f94eae85dbb4f010c6c9fdd649211` (11/12/2026)**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étape 2 | Assistant IA | Verifications  des commandes, lignes et protections d’accès | `php -l` et script CLI sur base temporaire | Relecture du code et ajustements avant validation |
| Étape 4 | Assistant IA | Correction des formulaires : erreurs locales, conservation des saisies et anti-double-envoi | `php -l` sur les fichiers PHP modifiés, `git diff --check` et rendu CLI des erreurs/saisies des devis et commandes | Erreurs affichées près des champs, valeurs conservées (hors connexion et mots de passe), protection POST compatible CSP ajoutée aux formulaires rendus sans layout ; critères vérifiés et cochés |
| Étapes 6 et 7 | Assistant IA | Vérification des tests CLI du tableau de bord et du profil | Tests PHP sur bases temporaires ; `php -l` sur app/, public/ et docs/tests/ | Les tests utilisent une migration fraîche temporaire et attendent le message actuel de migration ; aucun contrôle HTTP n'a été déclaré réussi |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | Non relevée | Tests CLI du profil et du tableau de bord passés sur bases temporaires (0 échec ; tableau de bord avec 5 000 commandes) ; lint PHP passé ; tests adaptés à la migration actuelle et isolés de la base locale. | Tests HTTP du profil/tableau de bord, contrôles de navigation et affichage mobile, scénario de démonstration. | Vérification HTTP non effectuée pendant cette séance. |
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
