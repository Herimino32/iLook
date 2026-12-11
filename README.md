# iLook

Application web de gestion pour un opticien, construite avec PHP 8 et Flight PHP 3. Les données sont stockées dans SQLite via PDO.

## Prérequis

- PHP 8.0 ou supérieur, avec les extensions `pdo_sqlite` et `mbstring` activées.
- Composer.

Vérifier la version de PHP et le pilote SQLite :

```bash
php -v
php -m | grep -i pdo_sqlite
```

## Installation et lancement

Depuis la racine du projet :

```bash
composer install
php app/database/migrate.php --fresh --seed
composer start
```

Ouvrir ensuite [http://localhost:8000](http://localhost:8000). Arrêter le serveur avec `Ctrl+C`.

La migration crée `app/database/ilook.sqlite`, applique `schema.sql`, puis ajoute les données de démonstration de `seed.sql`. Attention : `--fresh` efface la base et les données saisies à la main. Le fichier SQLite est destiné à être créé localement par chaque membre de l'équipe.

## Comptes de démonstration

Ces comptes sont réservés au développement local. Mot de passe commun : `Demo123!`.

| Rôle | E-mail |
|---|---|
| Client | `sarah@ilook.test` |
| Gestionnaire | `jean@ilook.test` |
| Administrateur | `admin@ilook.test` |

Se connecter à [http://localhost:8000/connexion](http://localhost:8000/connexion). La liste des clients, accessible au gestionnaire et à l'administrateur, se trouve sur `/clients`.

## Fonctionnalités

- Gestion des clients, produits, devis et commandes selon les rôles.
- Recherche, filtres, tri et pagination côté serveur.
- Profil : modification du nom et de l'e-mail, changement du mot de passe avec vérification de l'ancien.
- Tableau de bord avec indicateurs et graphiques SVG.
- Mise en page commune, fil d'Ariane, messages de retour et styles adaptés aux petits écrans.

Les styles de l'application sont servis depuis `public/css/app.css`. Les vues de clients et de produits utilisent le même layout que les autres modules.

## Vérifications manuelles avant démonstration

Consulter `docs/tests-navigation-design.md` pour vérifier les retours navigateur, les messages, le responsive et le parcours de démonstration. Le contrôle visuel sur téléphone, la mesure du contraste et le test auprès d'une personne extérieure doivent être réalisés sur un navigateur réel.

## Structure principale

- `app/config/` : configuration, services Flight et routes.
- `app/controllers/` : contrôleurs.
- `app/models/` : accès aux données.
- `app/views/` : vues HTML/PHP.
- `app/database/` : schéma, données de démonstration et script de migration.
- `public/` : point d'entrée du serveur web.
