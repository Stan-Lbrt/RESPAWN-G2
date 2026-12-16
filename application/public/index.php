<?php
declare(strict_types=1);

// Serveur intégré de PHP (php -S) : laisser passer les fichiers qui existent (CSS…)
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

define('RACINE', dirname(__DIR__));

// Respawn\Core\Router -> src/Core/Router.php
spl_autoload_register(function (string $classe): void {
    $prefixe = 'Respawn\\';
    if (str_starts_with($classe, $prefixe)) {
        $fichier = RACINE . '/src/' . str_replace('\\', '/', substr($classe, strlen($prefixe))) . '.php';
        if (is_file($fichier)) {
            require $fichier;
        }
    }
});
require RACINE . '/src/helpers.php';

use Respawn\Controleurs\KitController;
use Respawn\Controleurs\TableauDeBordController;
use Respawn\Core\Database;
use Respawn\Core\Router;

$fichierConfig = RACINE . '/config/config.php';
if (!is_file($fichierConfig)) {
    exit('config/config.php introuvable : copier config/config.exemple.php et l\'adapter.');
}
$config = require $fichierConfig;
Database::configurer($config['db']);

$router = new Router(fn (string $classe) => new $classe());

$router->get('/', [TableauDeBordController::class, 'index']);

$router->get('/kits', [KitController::class, 'liste']);
$router->get('/kits/{id}', [KitController::class, 'detail']);

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'], parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Base de données inaccessible : vérifier config/config.php.');
}
