<?php

// Prépare la base MySQL avant le lancement : création et import au premier démarrage.
// Code de sortie : 0 = prêt, 10 = prêt mais mots de passe à générer, 1 = erreur.

$racine = dirname(__DIR__);
$url = parse_url((string) getenv('DATABASE_URL'));
if (!isset($url['host'], $url['path']) || 'mysql' !== ($url['scheme'] ?? '')) {
    echo "DATABASE_URL doit désigner une base MySQL.\n";
    exit(1);
}
$base = ltrim($url['path'], '/');

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $url['host'], $url['port'] ?? 3306),
        rawurldecode($url['user'] ?? 'root'),
        rawurldecode($url['pass'] ?? ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
} catch (PDOException $e) {
    echo "MySQL ne répond pas. Démarrez MySQL dans XAMPP, puis relancez.\n", $e->getMessage(), "\n";
    exit(1);
}

// Remise à l'état d'avant (une seule fois).
if (is_file(__DIR__.'/remettre-comme-avant.php')) {
    require __DIR__.'/remettre-comme-avant.php';
}

$requete = $pdo->prepare('SELECT table_name FROM information_schema.tables WHERE table_schema = ?');
$requete->execute([$base]);
$tables = array_map('strtolower', $requete->fetchAll(PDO::FETCH_COLUMN));

if (!in_array('users', $tables, true)) {
    if ([] !== $tables) {
        echo "La base « $base » contient d'autres tables : rien n'a été modifié.\n";
        exit(1);
    }
    echo "Création de la base MySQL « $base » et import des données...\n";
    try {
        foreach (file($racine.'/crowdfunding.sql', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $ligne) {
            if (!str_starts_with($ligne, '--')) {
                $pdo->exec($ligne);
            }
        }
    } catch (PDOException $e) {
        echo "L'import a échoué : ", $e->getMessage(), "\n";
        exit(1);
    }
    exit(10);
}

// Le fichier des mots de passe doit correspondre à cette base.
$fichier = $racine.'/comptes-demo.txt';
if (is_file($fichier)) {
    $hash = $pdo->prepare("SELECT password FROM `$base`.users WHERE email = ?");
    foreach (file($fichier, FILE_IGNORE_NEW_LINES) as $ligne) {
        if (preg_match('/^(\S+@\S+)\s+\S+\s+(\S+)$/', $ligne, $m)) {
            $hash->execute([$m[1]]);
            if (password_verify($m[2], (string) $hash->fetchColumn())) {
                exit(0);
            }
        }
    }
}
exit(10);
