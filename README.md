# agora

## Contrôle de PHP

agora est une petite application web en PHP / MySQL qui affiche une liste de congrès et les activités qu'ils proposent.

_Laureline_

## Fonctionnalités

- **Accueil** (`index.php`) : menu avec un lien vers la liste des congrès.
- **Liste des congrès** (`congres.php`) : tableau avec le code, la ville, l'édition, la date de début et la date de fin de chaque congrès. Sur chaque ligne, un bouton « Activités » mène à la page des activités.
- **Activités** (`activites.php`) : tableau avec le nom et le prix des activités proposées par au moins un congrès, triées par prix croissant.

Chaque page affiche un lien « Accueil » qui ramène au menu, sauf l'accueil lui-même.

## Structure du projet

| Fichier | Rôle |
|---|---|
| `index.php` | Page d'accueil / menu |
| `congres.php` | Page « Liste des congrès » |
| `activites.php` | Page « Activités » |
| `fonctions.php` | Fonctions d'affichage en tableau HTML (`afficherCongres`, `afficherActivites`) |
| `utils.php` | Accès à la base en PDO : `connect`, `disconnect`, `execute`, `query` |
| `style.css` | Feuille de style (police, tableaux, fond bleu clair) |
| `SimpleHandmade.otf` / `.ttf` | Police utilisée par le site |
| `agora.ico` | Favicon de l'accueil et de la liste des congrès |
| `activites.ico` | Favicon de la page des activités |

## Prérequis

- PHP 7.4 ou plus récent, avec l'extension `pdo_mysql`
- MySQL ou MariaDB
- Un serveur local, par exemple XAMPP, MAMP, WAMP, ou `php -S`

## Installation

1. Cloner le dépôt :
   ```bash
   git clone https://github.com/laureline-henaff/congres.git
   cd congres
   ```
2. Créer une base de données nommée `agora`. Elle doit contenir au minimum les tables :
   - `congres` : `CODECONGRES`, `VILLECONGRES`, `NUMEDITIONCONGRES`, `DTDEBUTCONGRES`, `DTFINCONGRES`
   - `activites` : `CODEACTIVITE`, `NOMACTIVITE`, `PRIXACTIVITE`
   - `proposer` : `CODECONGRES`, `CODEACTIVITE` (table d'association entre congrès et activités)
3. Adapter les identifiants de connexion dans `utils.php`. Par défaut : hôte `localhost`, utilisateur `root`, mot de passe `root`, base `agora`.
4. Lancer le serveur :
   ```bash
   php -S localhost:8000
   ```
5. Ouvrir <http://localhost:8000/index.php>.

## Limites connues

- Les identifiants de la base sont écrits en dur dans `utils.php`. Il vaudrait mieux les placer dans un fichier de configuration ignoré par Git.
- Le bouton « Activités » de la liste des congrès ne filtre pas par congrès : `activites.php` affiche toutes les activités.
- Le bloc `$_POST['congres']` de `activites.php` n'applique pas de filtre non plus. Il charge la valeur reçue, puis l'écrase. Aucun formulaire du site n'envoie d'ailleurs cette valeur.
- La requête de `activites.php` fait un `SELECT *` avec `GROUP BY activites.CODEACTIVITE`. Elle peut être refusée par MySQL 5.7+ quand le mode `ONLY_FULL_GROUP_BY` est actif (c'est le cas par défaut).
- La fonction `execute()` de `utils.php` utilise `$connexion` et `$sql` sans les recevoir en paramètres. Elle n'est appelée nulle part.
- Dans `fonctions.php`, le bouton « Activités » contient un lien `<a>` mal imbriqué (`<button><a>…</button></a>`).
- Les valeurs venant de la base sont affichées sans `htmlspecialchars`.
- `index.php` et `activites.php` ne ferment pas la balise `</html>`, et toutes les pages déclarent `lang="en"` alors que le contenu est en français.
- Dans `style.css`, `format('otf')` n'est pas un format reconnu (le bon mot-clé est `opentype`). Les navigateurs se rabattent sur le fichier `.ttf`.
- `congres.php` appelle `affichercongres`, alors que la fonction s'appelle `afficherCongres`. PHP ignore la casse des noms de fonctions, donc cela marche.
