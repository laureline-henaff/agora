<?php
/*
 * Gestionnaire de migrations de la base agora.
 *
 * Les migrations sont des fichiers SQL du dossier migrations/, nommés
 *   V<numéro sur 3 chiffres>__<description>.sql   (ex. V002__ajout_table_inscrits.sql)
 * et appliqués dans l'ordre des numéros. Chaque migration appliquée est
 * enregistrée dans la table schema_migrations avec l'empreinte SHA-256 du
 * fichier : une migration déjà appliquée ne doit plus être modifiée.
 *
 * Utilisation (en ligne de commande uniquement) :
 *   php bin/migrate.php check             Vérifie les fichiers (sans base de données)
 *   php bin/migrate.php status            Migrations appliquées / en attente
 *   php bin/migrate.php migrate           Applique les migrations en attente
 *   php bin/migrate.php migrate --dry-run Affiche ce qui serait appliqué
 *   php bin/migrate.php baseline <N>      Marque V001..VN comme appliquées sans les exécuter
 *                                         (base existante créée avant les migrations)
 *
 * Options : --format=markdown (status), --dir=<dossier de migrations>.
 * Connexion : variables AGORA_DB_HOST, AGORA_DB_PORT, AGORA_DB_NAME,
 * AGORA_DB_USER, AGORA_DB_PASSWORD (valeurs par défaut : voir utils.php).
 *
 * Codes de sortie : 0 succès, 1 erreur de migration ou de vérification,
 * 2 mauvaise utilisation.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Accès interdit.');
}

require_once __DIR__ . '/../utils.php';

const TABLE_MIGRATIONS = 'schema_migrations';
const MOTIF_FICHIER = '/^V(\d{3})__([a-z0-9_]+)\.sql$/';

// ---------------------------------------------------------------------------
// Lecture des fichiers
// ---------------------------------------------------------------------------

/**
 * Liste les migrations du dossier, triées par version.
 * Retourne [migrations, erreurs].
 */
function lireMigrations(string $dossier): array
{
    $migrations = [];
    $erreurs = [];

    if (!is_dir($dossier)) {
        return [[], ["Dossier de migrations introuvable : $dossier"]];
    }

    foreach (scandir($dossier) as $nom) {
        if ($nom[0] === '.' || is_dir("$dossier/$nom")) {
            continue;
        }
        if (!preg_match(MOTIF_FICHIER, $nom, $m)) {
            if (substr($nom, -4) === '.sql') {
                $erreurs[] = "$nom : nom invalide, attendu V<NNN>__<description_en_minuscules>.sql";
            }
            continue;
        }
        $version = (int) $m[1];
        if ($version === 0) {
            $erreurs[] = "$nom : la numérotation commence à V001";
            continue;
        }
        if (isset($migrations[$version])) {
            $erreurs[] = "$nom : version $version déjà utilisée par " . $migrations[$version]['fichier'];
            continue;
        }
        $contenu = str_replace("\r\n", "\n", file_get_contents("$dossier/$nom"));
        $requetes = decouperRequetes($contenu);
        if (count($requetes) === 0) {
            $erreurs[] = "$nom : fichier vide (aucune requête SQL)";
        }
        if (preg_match('/^\s*DELIMITER\b/mi', $contenu)) {
            $erreurs[] = "$nom : DELIMITER n'est pas pris en charge";
        }
        $migrations[$version] = [
            'version'     => $version,
            'description' => str_replace('_', ' ', $m[2]),
            'fichier'     => $nom,
            'checksum'    => hash('sha256', $contenu),
            'requetes'    => $requetes,
        ];
    }
    ksort($migrations);

    // Numérotation continue : V001, V002, V003...
    $attendu = 1;
    foreach (array_keys($migrations) as $version) {
        if ($version !== $attendu) {
            $erreurs[] = sprintf('Numérotation non continue : V%03d attendue, V%03d trouvée', $attendu, $version);
            break;
        }
        $attendu++;
    }

    return [$migrations, $erreurs];
}

/**
 * Découpe un script SQL en requêtes, en ignorant les ';' placés dans les
 * chaînes, les identifiants `...` et les commentaires.
 */
function decouperRequetes(string $sql): array
{
    $requetes = [];
    $courante = '';
    $n = strlen($sql);

    for ($i = 0; $i < $n; $i++) {
        $c = $sql[$i];
        $suivant = $i + 1 < $n ? $sql[$i + 1] : '';

        // Commentaires sur une ligne : "-- " et "#"
        if (($c === '-' && $suivant === '-' && ($i + 2 >= $n || ctype_space($sql[$i + 2]))) || $c === '#') {
            $fin = strpos($sql, "\n", $i);
            $i = $fin === false ? $n : $fin;
            $courante .= "\n";
            continue;
        }
        // Commentaires /* ... */
        if ($c === '/' && $suivant === '*') {
            $fin = strpos($sql, '*/', $i + 2);
            $i = $fin === false ? $n : $fin + 1;
            $courante .= ' ';
            continue;
        }
        // Chaînes et identifiants
        if ($c === "'" || $c === '"' || $c === '`') {
            $j = $i + 1;
            while ($j < $n) {
                if ($sql[$j] === '\\' && $c !== '`') {
                    $j += 2;
                    continue;
                }
                if ($sql[$j] === $c) {
                    if ($j + 1 < $n && $sql[$j + 1] === $c) { // guillemet doublé
                        $j += 2;
                        continue;
                    }
                    break;
                }
                $j++;
            }
            $courante .= substr($sql, $i, $j - $i + 1);
            $i = $j;
            continue;
        }
        if ($c === ';') {
            if (trim($courante) !== '') {
                $requetes[] = trim($courante);
            }
            $courante = '';
            continue;
        }
        $courante .= $c;
    }
    if (trim($courante) !== '') {
        $requetes[] = trim($courante);
    }

    return $requetes;
}

// ---------------------------------------------------------------------------
// Base de données
// ---------------------------------------------------------------------------

function connexionMigrations(): PDO
{
    $config = dbConfig();
    $dsn = 'mysql:host=' . $config['serveur'] . ';port=' . $config['port']
         . ';dbname=' . $config['bdd'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $config['identifiant'], $config['password'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('CREATE TABLE IF NOT EXISTS ' . TABLE_MIGRATIONS . ' (
        version      INT          NOT NULL PRIMARY KEY,
        description  VARCHAR(255) NOT NULL,
        fichier      VARCHAR(255) NOT NULL,
        checksum     CHAR(64)     NOT NULL,
        applique_le  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        duree_ms     INT          NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    return $pdo;
}

function migrationsAppliquees(PDO $pdo): array
{
    $lignes = $pdo->query('SELECT version, description, fichier, checksum, applique_le
                           FROM ' . TABLE_MIGRATIONS . ' ORDER BY version')->fetchAll();
    $resultat = [];
    foreach ($lignes as $ligne) {
        $resultat[(int) $ligne['version']] = $ligne;
    }
    return $resultat;
}

/**
 * Compare les fichiers et la table schema_migrations.
 * Retourne la liste des lignes d'état et la liste des problèmes bloquants.
 */
function etat(array $migrations, array $appliquees): array
{
    $lignes = [];
    $problemes = [];

    foreach ($migrations as $version => $mig) {
        if (!isset($appliquees[$version])) {
            $lignes[] = [$mig['fichier'], 'en attente', ''];
            continue;
        }
        if ($appliquees[$version]['checksum'] !== $mig['checksum']) {
            $lignes[] = [$mig['fichier'], 'MODIFIÉE', $appliquees[$version]['applique_le']];
            $problemes[] = $mig['fichier'] . ' a été modifiée après avoir été appliquée. '
                . 'Ne modifiez jamais une migration appliquée : créez-en une nouvelle.';
            continue;
        }
        $lignes[] = [$mig['fichier'], 'appliquée', $appliquees[$version]['applique_le']];
    }
    foreach ($appliquees as $version => $ligne) {
        if (!isset($migrations[$version])) {
            $lignes[] = [$ligne['fichier'], 'FICHIER MANQUANT', $ligne['applique_le']];
            $problemes[] = $ligne['fichier'] . ' est enregistrée en base mais le fichier n\'existe plus.';
        }
    }
    usort($lignes, fn($a, $b) => strcmp($a[0], $b[0]));

    return [$lignes, $problemes];
}

// ---------------------------------------------------------------------------
// Commandes
// ---------------------------------------------------------------------------

function cmdCheck(array $migrations, array $erreurs): int
{
    foreach ($migrations as $mig) {
        foreach ($erreurs as $e) {
            if (strpos($e, $mig['fichier'] . ' :') === 0) {
                continue 2; // affichée plus bas avec son erreur
            }
        }
        printf("  ok  %s (%d requête%s)\n", $mig['fichier'], count($mig['requetes']), count($mig['requetes']) > 1 ? 's' : '');
    }
    if ($erreurs) {
        foreach ($erreurs as $e) {
            fwrite(STDERR, "  ERREUR  $e\n");
        }
        return 1;
    }
    echo count($migrations) . " migration(s) valide(s).\n";
    return 0;
}

function longueur(string $texte): int
{
    return function_exists('mb_strlen') ? mb_strlen($texte, 'UTF-8') : strlen($texte);
}

function cmdStatus(array $migrations, string $format): int
{
    $config = dbConfig();
    [$lignes, $problemes] = etat($migrations, migrationsAppliquees(connexionMigrations()));
    $enAttente = count(array_filter($lignes, fn($l) => $l[1] === 'en attente'));

    if ($format === 'markdown') {
        echo "| Migration | État | Appliquée le |\n|---|---|---|\n";
        foreach ($lignes as [$fichier, $statut, $date]) {
            $icone = ['appliquée' => '✅', 'en attente' => '⏳'][$statut] ?? '❌';
            echo "| `$fichier` | $icone $statut | $date |\n";
        }
    } else {
        echo "Base : {$config['bdd']} sur {$config['serveur']}:{$config['port']}\n";
        foreach ($lignes as [$fichier, $statut, $date]) {
            echo '  ' . $statut . str_repeat(' ', max(1, 17 - longueur($statut))) . $fichier
                . str_repeat(' ', max(1, 46 - longueur($fichier))) . $date . "\n";
        }
        echo "$enAttente migration(s) en attente.\n";
    }
    foreach ($problemes as $p) {
        fwrite(STDERR, "ERREUR : $p\n");
    }
    return $problemes ? 1 : 0;
}

function cmdMigrate(array $migrations, bool $dryRun): int
{
    $pdo = connexionMigrations();
    [, $problemes] = etat($migrations, migrationsAppliquees($pdo));
    if ($problemes) {
        foreach ($problemes as $p) {
            fwrite(STDERR, "ERREUR : $p\n");
        }
        fwrite(STDERR, "Aucune migration appliquée.\n");
        return 1;
    }

    // Verrou nommé MySQL : deux exécutions simultanées ne se marchent pas dessus
    if ((int) $pdo->query("SELECT GET_LOCK('agora_migrations', 30)")->fetchColumn() !== 1) {
        fwrite(STDERR, "ERREUR : une autre migration est en cours (verrou non obtenu).\n");
        return 1;
    }

    try {
        $appliquees = migrationsAppliquees($pdo);
        $aAppliquer = array_diff_key($migrations, $appliquees);
        if (!$aAppliquer) {
            echo "Base à jour, aucune migration en attente.\n";
            return 0;
        }

        foreach ($aAppliquer as $mig) {
            if ($dryRun) {
                echo "[simulation] {$mig['fichier']}\n";
                foreach ($mig['requetes'] as $requete) {
                    echo '    ' . preg_replace('/\s+/', ' ', $requete) . ";\n";
                }
                continue;
            }

            echo "Application de {$mig['fichier']}... ";
            $debut = microtime(true);
            // MySQL valide implicitement les CREATE/ALTER/DROP : une transaction
            // n'annulerait pas ces requêtes. On s'arrête donc à la première erreur.
            foreach ($mig['requetes'] as $i => $requete) {
                try {
                    $pdo->exec($requete);
                } catch (PDOException $e) {
                    echo "ÉCHEC\n";
                    fwrite(STDERR, sprintf("ERREUR dans %s, requête n°%d : %s\n%s\n",
                        $mig['fichier'], $i + 1, $e->getMessage(), $requete));
                    fwrite(STDERR, "La migration n'est pas enregistrée. Corrigez la base à la main "
                        . "si une partie des requêtes a déjà été exécutée, puis relancez.\n");
                    return 1;
                }
            }
            $duree = (int) round((microtime(true) - $debut) * 1000);
            $stmt = $pdo->prepare('INSERT INTO ' . TABLE_MIGRATIONS
                . ' (version, description, fichier, checksum, duree_ms) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$mig['version'], $mig['description'], $mig['fichier'], $mig['checksum'], $duree]);
            echo "ok ({$duree} ms)\n";
        }
        if (!$dryRun) {
            echo count($aAppliquer) . " migration(s) appliquée(s).\n";
        }
        return 0;
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('agora_migrations')");
    }
}

function cmdBaseline(array $migrations, string $jusqua): int
{
    if (!ctype_digit($jusqua) || !isset($migrations[(int) $jusqua])) {
        fwrite(STDERR, "Usage : php bin/migrate.php baseline <numéro de version existant>\n");
        return 2;
    }
    $pdo = connexionMigrations();
    $appliquees = migrationsAppliquees($pdo);
    $stmt = $pdo->prepare('INSERT INTO ' . TABLE_MIGRATIONS
        . ' (version, description, fichier, checksum) VALUES (?, ?, ?, ?)');
    foreach ($migrations as $version => $mig) {
        if ($version > (int) $jusqua || isset($appliquees[$version])) {
            continue;
        }
        $stmt->execute([$version, $mig['description'], $mig['fichier'], $mig['checksum']]);
        echo "Marquée comme appliquée : {$mig['fichier']}\n";
    }
    return 0;
}

// ---------------------------------------------------------------------------
// Point d'entrée
// ---------------------------------------------------------------------------

function main(array $argv): int
{
    $options = [];
    $args = [];
    foreach (array_slice($argv, 1) as $arg) {
        if (preg_match('/^--([a-z-]+)(?:=(.*))?$/', $arg, $m)) {
            $options[$m[1]] = $m[2] ?? true;
        } else {
            $args[] = $arg;
        }
    }
    $commande = $args[0] ?? 'migrate';
    $dossier = $options['dir'] ?? __DIR__ . '/../migrations';

    [$migrations, $erreurs] = lireMigrations($dossier);

    if ($commande === 'check') {
        return cmdCheck($migrations, $erreurs);
    }
    if (!in_array($commande, ['status', 'migrate', 'baseline'], true)) {
        fwrite(STDERR, "Commande inconnue : $commande (check, status, migrate, baseline)\n");
        return 2;
    }
    if ($erreurs) {
        cmdCheck($migrations, $erreurs);
        return 1;
    }

    try {
        switch ($commande) {
            case 'status':
                return cmdStatus($migrations, (string) ($options['format'] ?? 'texte'));
            case 'baseline':
                return cmdBaseline($migrations, (string) ($args[1] ?? ''));
            default:
                return cmdMigrate($migrations, isset($options['dry-run']));
        }
    } catch (PDOException $e) {
        fwrite(STDERR, 'ERREUR base de données : ' . $e->getMessage() . "\n");
        return 1;
    }
}

exit(main($argv));
