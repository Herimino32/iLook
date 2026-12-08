# Résultats des tests de sécurité de l'authentification

| # | Test | Attendu | Résultat | Remarque |
|---|---|---|---|---|
| 1 | Visiteur : GET `/clients` | 302 vers `/connexion` |  |  |
| 2 | Connexion valide, cookie HttpOnly/SameSite et renouvellement de session | 302 ; attributs présents ; identifiant modifié |  |  |
| 3 | Mauvais mot de passe et e-mail inconnu | Même code HTTP et même message générique |  |  |
| 4 | Injection SQL dans l'e-mail | Connexion refusée |  |  |
| 5 | Droits du client et accès à sa propre fiche | Liste, formulaire et POST refusés ; fiche personnelle accessible |  |  |
| 6 | Client demandant la fiche créée pour un autre compte | 403 |  |  |
| 7 | Droits du gestionnaire et POST sans CSRF | Liste accessible ; POST refusé |  |  |
| 8 | Droits de l'administrateur | Liste et API accessibles ; formulaire de création refusé |  |  |
| 9 | Inscription avec `role=administrateur` falsifié | Le compte reste client ; liste refusée |  |  |
| 10 | Déconnexion, méthode GET et CSRF manquant | POST valide redirige ; session détruite ; GET refusé ; POST sans jeton refusé |  |  |

Test de sécurité réalisé : [RÉSULTAT]. Les scénarios d'authentification et de contrôle des rôles ont donné [RÉSULTAT]. Les protections CSRF, le renouvellement de l'identifiant de session et la déconnexion ont donné [RÉSULTAT]. Les écarts constatés sont : [RÉSULTAT].
