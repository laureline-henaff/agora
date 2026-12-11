# agora

## Contrôle de PHP

agora est une petite application web en PHP / MySQL qui affiche une liste de congrès et les activités qu'ils proposent.

_Laureline_

## Fonctionnalités

- **Accueil** (`index.php`) : deux cartes qui mènent à la liste des congrès et aux activités.
- **Liste des congrès** (`congres.php`) : tableau avec le code, la ville, l'édition, la date de début et la date de fin de chaque congrès. Sur chaque ligne, un bouton « Activités » mène à la page des activités.
- **Activités** (`activites.php`) : tableau avec le nom et le prix des activités proposées par au moins un congrès, triées par prix croissant.

Toutes les pages partagent une barre de navigation (logo vers l'accueil, liens Congrès et Activités). Les dates sont écrites en français (12 mars 2026) et les prix en euros (42,50 €).

## Structure du projet

| Fichier | Rôle |
|---|---|
| `index.php` | Page d'accueil / menu |
| `congres.php` | Page « Liste des congrès » |
| `activites.php` | Page « Activités » |
| `fonctions.php` | Fonctions d'affichage : haut et bas de page communs (`afficherEntete`, `afficherPied`), tableaux (`afficherCongres`, `afficherActivites`), mise en forme des dates et des prix |
| `utils.php` | Accès à la base en PDO : `dbConfig`, `connect`, `disconnect`, `execute`, `query` |
| `migrations/` | Migrations SQL versionnées du schéma (`V001__…sql`, `V002__…sql`…) |
| `bin/migrate.php` | Outil en ligne de commande qui applique les migrations |
| `tests/` | Jeu de données de test et test des pages (`smoke.sh`), utilisés par le bot |
| `.github/workflows/migrations.yml` | Bot de gestion des migrations (GitHub Actions) |
| `docker-compose.yml`, `docker/` | Environnement Docker : MySQL 8.4, migrations et application |
| `style.css` | Feuille de style : barre de navigation, cartes, tableaux, boutons, adaptation aux petits écrans |
| `SimpleHandmade.otf` / `.ttf` | Police manuscrite des titres et du logo |
| `agora.ico` | Favicon de l'accueil et de la liste des congrès |
| `activites.ico` | Favicon de la page des activités |

## Prérequis

- PHP 8.1 ou plus récent, avec l'extension `pdo_mysql`
- MySQL ou MariaDB
- Un serveur local, par exemple XAMPP, MAMP, WAMP, ou `php -S`

## Installation

1. Cloner le dépôt :
   ```bash
   git clone https://github.com/laureline-henaff/agora.git
   cd agora
   ```
2. Créer une base de données vide nommée `agora`, puis créer les tables avec les migrations :
   ```bash
   php bin/migrate.php migrate
   ```
   Les tables créées sont `congres`, `activites` et `proposer` (table d'association entre congrès et activités).
3. Identifiants de connexion : par défaut hôte `localhost`, port `3306`, utilisateur `root`, mot de passe `root`, base `agora`. Pour les changer sans toucher au code, définir les variables d'environnement `AGORA_DB_HOST`, `AGORA_DB_PORT`, `AGORA_DB_NAME`, `AGORA_DB_USER` et `AGORA_DB_PASSWORD` (sinon, modifier les valeurs par défaut dans `dbConfig()` de `utils.php`).
4. Lancer le serveur :
   ```bash
   php -S localhost:8000
   ```
5. Ouvrir <http://localhost:8000/index.php>.

## Avec Docker

Prérequis : [Docker Desktop](https://www.docker.com/products/docker-desktop/) (Windows, macOS) ou Docker avec Compose (Linux). Depuis le dossier du projet :

```bash
docker compose up -d
```

Cette commande démarre :

- `db` : MySQL 8.4 (LTS) avec la base `agora`, accessible sur `localhost:3307` (utilisateur `root`, mot de passe `root`). Les données sont conservées dans le volume Docker `agora_donnees-mysql` ;
- `migrations` : applique les migrations en attente, puis s'arrête (relancé à chaque `docker compose up`) ;
- `web` : l'application sur <http://localhost:8000>.

Commandes utiles :

| Commande | Effet |
|---|---|
| `docker compose run --rm demo` | Charge le jeu de données de démonstration (une seule fois) |
| `docker compose run --rm migrations php bin/migrate.php status` | État des migrations |
| `docker compose up -d --build` | Après un `git pull` : applique les nouvelles migrations et les nouvelles versions de PHP et MySQL |
| `docker compose logs migrations` | Journal de la dernière exécution des migrations |
| `docker compose down` | Arrête les conteneurs (les données restent) |
| `docker compose down -v` | Arrête tout et **supprime la base** |

Les ports 3307 et 8000 se changent avec les variables `AGORA_PORT_MYSQL` et `AGORA_PORT_WEB` (par exemple dans un fichier `.env` à la racine du projet).

## Migrations de la base

Le schéma de la base évolue uniquement par des **migrations** : des fichiers SQL du dossier `migrations/`, appliqués dans l'ordre et enregistrés dans la table `schema_migrations` (avec l'empreinte SHA-256 de chaque fichier).

```bash
php bin/migrate.php status             # migrations appliquées / en attente
php bin/migrate.php migrate --dry-run  # requêtes qui seraient exécutées
php bin/migrate.php migrate            # applique les migrations en attente
php bin/migrate.php check              # vérifie les fichiers, sans base de données
```

**Ajouter une migration** : créer `migrations/V<NNN>__<description>.sql` avec le numéro suivant (ex. `V002__ajout_colonne_theme_congres.sql`), description en minuscules avec des `_`. Règles :

- une migration déjà fusionnée sur `main` ne se modifie plus et ne se supprime plus : pour corriger, on ajoute une nouvelle migration ;
- MySQL valide immédiatement les `CREATE`, `ALTER` et `DROP` : si une requête échoue au milieu d'un fichier, les précédentes restent appliquées. Préférer des migrations courtes ;
- `DELIMITER` (procédures stockées, triggers) n'est pas pris en charge.

**Base existante** créée avant les migrations : `V001` utilise `CREATE TABLE IF NOT EXISTS`, donc `php bin/migrate.php migrate` ne touche pas aux tables existantes. Pour simplement enregistrer `V001` comme appliquée sans l'exécuter : `php bin/migrate.php baseline 1`.

`bin/migrate.php` ne fonctionne qu'en ligne de commande (il répond 403 depuis le navigateur). Les fichiers `.htaccess` de `bin/`, `migrations/` et `tests/` en bloquent l'accès sous Apache (XAMPP, WAMP, MAMP).

### Bot de migrations

Le workflow GitHub Actions `.github/workflows/migrations.yml` s'exécute sur chaque pull request et chaque push sur `main` :

1. vérifie la syntaxe PHP (version minimale 8.1 et version de l'image Docker) et les fichiers de migrations (nommage, numérotation continue, fichiers non vides) ;
2. bloque la PR si une migration déjà présente sur la branche cible a été modifiée, renommée ou supprimée ;
3. sur la base MySQL de `docker-compose.yml` (même version qu'en local) : installe tout le schéma depuis une base vide puis relance (rien ne doit se passer), applique les migrations de la branche cible puis celles de la PR, et vérifie que les deux schémas obtenus sont identiques ;
4. charge `tests/donnees_test.sql` et vérifie que les pages s'affichent sans erreur SQL (`tests/smoke.sh`) ;
5. publie un rapport dans le résumé de l'exécution et en commentaire de la PR (un seul commentaire, mis à jour à chaque exécution) ;
6. fusionne automatiquement les PR de Dependabot quand tout est au vert (voir ci-dessous).

Pour bloquer la fusion d'une PR tant que le bot n'est pas au vert : *Settings → Branches → Branch protection rules* (ou *Rules → Rulesets*) sur `main`, et rendre obligatoires les vérifications « Migrations sur la base Docker », « Vérification des fichiers (PHP minimum) » et « Vérification des fichiers (PHP Docker) ».

### Montées de version (Dependabot)

Les versions sont définies à un seul endroit, et le bot les utilise aussi :

| Outil | Version | Défini dans |
|---|---|---|
| MySQL | 8.4 (LTS) | `docker-compose.yml` |
| PHP | 8.6 | `docker/php/Dockerfile` |
| PHP minimal pris en charge | 8.1 | `.github/workflows/migrations.yml` (et ce README) |
| Actions GitHub du bot | — | `.github/workflows/migrations.yml` |

Dependabot (`.github/dependabot.yml`) vérifie chaque lundi s'il existe de nouvelles versions de l'image MySQL, de l'image PHP et des actions GitHub, et ouvre une PR pour chacune. Le bot de migrations teste alors le schéma et les pages avec la nouvelle version, puis **fusionne automatiquement la PR si tout est vert** (job « Fusion automatique (Dependabot) »). Si un test échoue, la PR reste ouverte pour être corrigée à la main.

La fusion automatique n'a lieu que si la PR a été ouverte par Dependabot et ne contient que ses commits : dès qu'une personne pousse sur la branche, la PR doit être fusionnée à la main. GitHub peut aussi refuser au bot la fusion d'une PR qui modifie `.github/workflows/` (mises à jour des actions) : le bot l'indique alors en commentaire de la PR. Les changements de version majeure (MySQL 9, PHP 9) sont ignorés : ils se préparent à la main, dans une PR dédiée.

Après un `git pull` qui apporte une montée de version, lancer `docker compose up -d --build` : `--build` reconstruit l'image PHP, et MySQL met à niveau la base existante au démarrage, sans perte de données. MySQL ne prend en charge que le passage d'une LTS à la suivante (8.0 → 8.4 → …) : ne pas sauter de LTS.

Pour lancer le test des pages en local, après `migrate` sur une base de test : `mysql agora < tests/donnees_test.sql`, puis `tests/smoke.sh`.

## Limites connues

- Sans variables d'environnement, les identifiants par défaut de la base (`root` / `root`) restent écrits dans `utils.php`.
- Le bouton « Activités » de la liste des congrès ne filtre pas par congrès : `activites.php` affiche toutes les activités.
- Le bloc `$_POST['congres']` de `activites.php` n'applique pas de filtre non plus. Il charge la valeur reçue, puis l'écrase. Aucun formulaire du site n'envoie d'ailleurs cette valeur.
- La fonction `execute()` de `utils.php` utilise `$connexion` et `$sql` sans les recevoir en paramètres. Elle n'est appelée nulle part.
