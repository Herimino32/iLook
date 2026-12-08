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

## Structure principale

- `app/config/` : configuration, services Flight et routes.
- `app/controllers/` : contrôleurs.
- `app/models/` : accès aux données.
- `app/views/` : vues HTML/PHP.
- `app/database/` : schéma, données de démonstration et script de migration.
- `public/` : point d'entrée du serveur web.
