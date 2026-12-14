# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Hasiman |
| ETU 1 (numéro étudiant du membre 1) | ETU004359|
| Membre 2 (user git) | Herimino32!|
| ETU 2 (numéro étudiant du membre 2) | ETU004362 |
| Contexte choisi (gargote, papeterie, autre) | Optique |
| Nom du projet | iLook |
| Adresse du dépôt Git | https://github.com/Herimino32/iLook.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place (validation finale des parcours à terminer)
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** validation manuelle complète du profil, des retours utilisateur et des parcours de commande sur navigateur ; tests avec les deux rôles du binôme.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | En cours (implémentation ajoutée, tests applicatifs à faire) | — |
| 2 | Vérification de l'adresse e-mail | En cours (implémentation ajoutée, tests applicatifs à faire) | — |
| 3 | Journal des actions sensibles | En cours (implémentation ajoutée, tests applicatifs à faire) | — |
| 4 | Historique des changements de statut des commandes | En cours (implémentation ajoutée, tests applicatifs à faire) | — |
| 5 | Tests de sécurité de la partie 1 | À faire | — |
| 6 | Jalon de la partie 1 | À faire | — |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11/12/2026 | ETU004359 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 11/12/2026 | ETU004359 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 11/12/2026 | ETU004359 |
| Page de saisie du nouveau mot de passe | [x] | 11/12/2026 | ETU004359 |
| Jeton à usage unique, invalidé après emploi | [x] | 11/12/2026 | ETU004359 |
| Message identique que le compte existe ou non | [x] | 11/12/2026 | ETU004359 |
| Limite du nombre de demandes par adresse ou par période | [x] | 11/12/2026 | ETU004359 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 60 minutes pour laisser le temps de consulter le message tout en limitant la fenêtre d’exploitation.
- Jeton stocké en clair ou haché, avec la raison : empreinte SHA-256 stockée en base ; le jeton brut n’est présent que dans le lien simulé envoyé au destinataire.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé dans `app/log/mail.log` ; un transport SMTP sera à configurer pour la production.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le jeton expire après 60 minutes pour réduire la durée pendant laquelle un lien intercepté pourrait être utilisé. Il est stocké sous forme hachée afin qu'une fuite de la base ne fournisse pas directement un lien utilisable. Après une réinitialisation réussie, il est marqué comme utilisé et ne peut plus servir.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 11/12/2026 | ETU004362 |
| Lien de vérification envoyé à l'inscription | [x] | 11/12/2026 | ETU004362 |
| Renvoi possible du lien | [x] | 11/12/2026 | ETU004362 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11/12/2026 | ETU004362 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11/12/2026 | ETU004362 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11/12/2026 | ETU004362 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Un compte nouvellement inscrit ne peut pas se connecter tant que `email_verified_at` est nul. Les pages publiques de connexion, d'inscription et de renvoi restent accessibles. Lors d'un changement d'adresse depuis le profil, l'adresse actuelle reste active ; la nouvelle est enregistrée dans `pending_email` et ne remplace l'ancienne qu'après confirmation du jeton. Les comptes déjà présents avant cette évolution sont considérés comme vérifiés par la migration afin de ne pas bloquer les utilisateurs existants.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 11/12/2026 | ETU004359 |
| Connexions échouées enregistrées | [x] | 11/12/2026 | ETU004359 |
| Suppressions (logiques et définitives) enregistrées | [x] | 11/12/2026 | ETU004359 |
| Changements de rôle enregistrés | [x] | 11/12/2026 | ETU004359 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11/12/2026 | ETU004359 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11/12/2026 | ETU004359 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11/12/2026 | ETU004359 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| CONNEXION_ECHOUEE / CONNEXION_REUSSIE | Détecter les tentatives de connexion et garder une trace des accès ; les adresses inconnues sont identifiées par empreinte, pas en clair dans les détails. |
| SUPPRESSION_LOGIQUE / SUPPRESSION_DEFINITIVE | Retrouver qui a supprimé un client ou un produit et distinguer l’archivage de l’effacement définitif. |
| CHANGEMENT_ROLE | Tracer toute modification de rôle via un déclencheur SQLite. |
| INSCRIPTION / MOT_DE_PASSE_REINITIALISE | Tracer les événements majeurs du cycle de vie du compte sans enregistrer de secret. |
| EMAIL_VERIFIE / CHANGEMENT_EMAIL_DEMANDE | Tracer les vérifications et demandes de changement d’adresse. |
| CHANGEMENT_STATUT_COMMANDE | Conserver l’acteur et l’évolution du statut de commande. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 11/12/2026 | ETU004362 |
| Enregistrement automatique à chaque changement de statut | [x] | 11/12/2026 | ETU004362 |
| Affichage chronologique dans le détail d'une commande | [x] | 11/12/2026 | ETU004362 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 11/12/2026 | Implémentation assistée IA, à valider par le binôme |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| `en_attente` | `confirmee` ou `annulee` | Gestionnaire |
| `confirmee` | `terminee` ou `annulee` | Gestionnaire |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Ca martche |
| Jeton de réinitialisation déjà utilisé | Refusé | Ca martche |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Ca martche |
| Plusieurs demandes rapprochées | Limite appliquée | il y a des erreurs bizzares |
| Accès au journal avec un compte non administrateur | Refus (403) | Ca martche |
| Changement de statut non autorisé par un utilisateur | Refus | Ca martche |

**Autres tests réalisés :** contrôle syntaxique PHP sur les 75 fichiers PHP ; validation du schéma et des migrations SQLite avec SQLite/Python (création, seed, réexécution du schéma, déclencheur de rôle, invalidation du jeton et blocage d’une transition invalide). Les tests HTTP et les tests manuels dans le navigateur restent à exécuter ; PDO SQLite n’est pas disponible dans l’environnement de préparation.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit :** à renseigner après intégration dans le dépôt Git du binôme.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 à 4 | ChatGPT | Implémentation assistée des jetons de réinitialisation et de vérification, du journal d’audit, de l’historique des statuts et des migrations SQLite. | PHP lint sur 75 fichiers ; tests du schéma SQLite et de plusieurs contraintes avec SQLite/Python. Les tests web et la validation par les deux membres restent à faire. | Adaptation au code existant iLook, conservation des comptes historiques, e-mails simulés dans `app/log/mail.log`, jetons hachés et documentation ajoutée. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | — | Ajout initial des fonctions de sécurité du compte, de l’audit et de l’historique ; mise à jour des migrations et de la documentation. | Tests navigateur, vérification par les deux membres, tests sécurité et commits Git séparés. | Extension PDO SQLite absente dans l’environnement de préparation ; envoi SMTP réel non configuré. |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | ETU004359|
| Membre 2 (ETU 2) |ETU004362 |

---

## Bilan de la partie 1

**Points réussis :** les principales briques de sécurité sont ajoutées au code ; les jetons sont hachés et à usage unique ; les liens e-mail sont simulés pour le développement ; le journal et l’historique sont accessibles dans les interfaces prévues.

**Difficultés principales :** l’envoi SMTP réel n’est pas configuré ; les tests HTTP et les parcours de navigateur restent à réaliser ; l’environnement de préparation ne dispose pas de PDO SQLite.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** à rédiger et valider par les deux membres après avoir compris le fonctionnement des jetons, des expirations, des empreintes et du journal d’audit.

**Points à reprendre avec l'enseignant :** choix du délai de vérification e-mail (24 h), politique d'accès des comptes non vérifiés, et modalités de mise en production de l'envoi SMTP.
