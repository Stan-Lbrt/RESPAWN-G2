<?php
declare(strict_types=1);

// Serveur intégré de PHP (php -S) : laisser passer les fichiers statiques (CSS…)
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

define('RACINE', dirname(__DIR__));

// Chargement automatique : Respawn\Core\Router -> src/Core/Router.php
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

use Respawn\Auth\AuthService;
use Respawn\Auth\DbAuthenticator;
use Respawn\Auth\LdapAuthenticator;
use Respawn\Controleurs\AuthController;
use Respawn\Controleurs\CompteController;
use Respawn\Controleurs\DocumentController;
use Respawn\Controleurs\KitController;
use Respawn\Controleurs\PretController;
use Respawn\Controleurs\SignalementController;
use Respawn\Controleurs\TableauDeBordController;
use Respawn\Controleurs\VersionController;
use Respawn\Core\Database;
use Respawn\Core\Router;
use Respawn\Repositories\CompteRepository;

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

$config = require RACINE . '/config/config.php';
Database::configurer($config['db']);

$comptes = new CompteRepository();
$authenticators = [];
if ($config['ldap']['actif']) {
    $authenticators[] = new LdapAuthenticator($config['ldap'], $comptes);
}
$authenticators[] = new DbAuthenticator($comptes);
$auth = new AuthService($authenticators, $comptes);

$router = new Router(fn (string $classe) => new $classe($auth));

$router->get('/connexion', [AuthController::class, 'formulaire']);
$router->post('/connexion', [AuthController::class, 'connexion']);
$router->post('/deconnexion', [AuthController::class, 'deconnexion']);

$router->get('/', [TableauDeBordController::class, 'index']);

$router->get('/kits', [KitController::class, 'liste']);
$router->get('/kits/{id}', [KitController::class, 'detail']);
$router->post('/kits/{id}/remise-en-service', [KitController::class, 'remettreEnService']);
$router->post('/kits/{id}/version', [KitController::class, 'installerVersion']);

$router->get('/prets', [PretController::class, 'liste']);
$router->get('/prets/nouveau', [PretController::class, 'nouveau']);
$router->post('/prets', [PretController::class, 'creer']);
$router->get('/prets/{id}/retour', [PretController::class, 'formulaireRetour']);
$router->post('/prets/{id}/retour', [PretController::class, 'retour']);

$router->get('/signalements', [SignalementController::class, 'liste']);
$router->get('/signalements/nouveau', [SignalementController::class, 'nouveau']);   // avant {id}
$router->post('/signalements', [SignalementController::class, 'creer']);
$router->get('/signalements/{id}', [SignalementController::class, 'detail']);
$router->post('/signalements/{id}/suivi', [SignalementController::class, 'suivre']);

$router->get('/versions', [VersionController::class, 'liste']);
$router->post('/versions', [VersionController::class, 'creer']);
$router->post('/versions/{id}/statut', [VersionController::class, 'changerStatut']);
$router->post('/versions/{id}/autorisations', [VersionController::class, 'autoriser']);
$router->post('/versions/{id}/autorisations/{groupe}/retirer', [VersionController::class, 'retirerAutorisation']);

$router->get('/documents', [DocumentController::class, 'liste']);
$router->post('/documents', [DocumentController::class, 'ajouter']);
$router->get('/documents/{id}/fichier', [DocumentController::class, 'telecharger']);

$router->get('/comptes', [CompteController::class, 'liste']);
$router->post('/comptes/{id}', [CompteController::class, 'modifier']);

$router->dispatch($_SERVER['REQUEST_METHOD'], parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
