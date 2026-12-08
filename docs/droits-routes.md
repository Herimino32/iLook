# Droits par route

Référence : [cahier des charges, tableau des droits](../cahier/cahier-des-charges.md#32-tableau-des-droits), lignes 78 à 90.

| Méthode | URL | Accès (rôles) | Contrôle supplémentaire | Ligne du tableau des droits correspondante |
|---|---|---|---|---|
| GET | `/` | Public | Aucun | 80 — Page d'accueil et connexion |
| GET | `/inscription` | Public | Aucun | 81 — Inscription |
| POST | `/inscription` | Public | CSRF, validation et rôle client forcé côté serveur | 81 — Inscription |
| GET | `/connexion` | Public | Aucun | 80 — Page d'accueil et connexion |
| POST | `/connexion` | Public | CSRF et vérification du mot de passe haché | 80 — Page d'accueil et connexion |
| POST | `/deconnexion` | Client, gestionnaire, administrateur | CSRF | 80 — Page d'accueil et connexion |
| GET | `/clients` | Gestionnaire, administrateur | Authentification et rôle vérifiés en base | 83 — Fiche client |
| GET | `/clients/create` | Gestionnaire | Authentification et rôle vérifiés en base | 83 — Fiche client |
| POST | `/clients` | Gestionnaire | Authentification, rôle et CSRF | 83 — Fiche client |
| GET | `/clients/@id` | Client, gestionnaire, administrateur | Un client ne peut voir que la fiche liée à son compte | 83 — Fiche client |
| GET | `/api/users` | Administrateur | Authentification et rôle vérifiés en base | 89 — Gestion des comptes et rôles |
| GET | `/api/users/@id` | Administrateur | Authentification et rôle vérifiés en base | 89 — Gestion des comptes et rôles |
| POST | `/api/users/@id` | Administrateur | Authentification et rôle vérifiés en base | 89 — Gestion des comptes et rôles |
| GET | `/hello-world/@name` | Public | Aucun | Aucune ligne dédiée ; route de démonstration |

Routes ne respectant pas encore le cahier des charges : `/hello-world/@name` reste une route publique de démonstration, comme demandé. La gestion des clients n'implémente pas encore toutes les actions de modification prévues à la ligne 83.
