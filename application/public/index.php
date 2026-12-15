<?php
declare(strict_types=1);

define('RACINE', dirname(__DIR__));

// Respawn\Core\Database -> src/Core/Database.php
spl_autoload_register(function (string $classe): void {
    $prefixe = 'Respawn\\';
    if (str_starts_with($classe, $prefixe)) {
        $fichier = RACINE . '/src/' . str_replace('\\', '/', substr($classe, strlen($prefixe))) . '.php';
        if (is_file($fichier)) {
            require $fichier;
        }
    }
});

use Respawn\Core\Database;

$fichierConfig = RACINE . '/config/config.php';
if (!is_file($fichierConfig)) {
    exit('config/config.php introuvable : copier config/config.exemple.php et l\'adapter.');
}
$config = require $fichierConfig;
Database::configurer($config['db']);

try {
    $pdo = Database::get();
    $version = $pdo->query('SELECT VERSION()')->fetchColumn();
    $nbEmployes = $pdo->query('SELECT COUNT(*) FROM employe')->fetchColumn();
    $message = "Connexion réussie (serveur $version) : $nbEmployes employés dans la base.";
} catch (PDOException $e) {
    $message = 'Connexion impossible : ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Respawn</title>
</head>
<body>
    <h1>Respawn</h1>
    <p>Le serveur fonctionne. Version de PHP : <?= PHP_VERSION ?></p>
    <p><?= htmlspecialchars($message) ?></p>
</body>
</html>
