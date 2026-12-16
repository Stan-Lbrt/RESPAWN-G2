<?php
declare(strict_types=1);

namespace Respawn\Core;

use Respawn\Auth\AuthService;
use Respawn\Modeles\Compte;

abstract class Controller
{
    public function __construct(protected AuthService $auth)
    {
    }

    /** Affiche une vue dans le gabarit commun. */
    protected function render(string $vue, array $donnees = []): void
    {
        $compte = $this->auth->compteCourant();
        $flash = $_SESSION['_flash'] ?? null;
        unset($_SESSION['_flash']);
        extract($donnees, EXTR_SKIP);
        ob_start();
        require RACINE . '/vues/' . $vue . '.php';
        $contenu = ob_get_clean();
        require RACINE . '/vues/layout.php';
    }

    protected function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    protected function flash(string $type, string $message): void
    {
        $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
    }

    /** Renvoie le compte connecté, ou redirige vers la page de connexion. */
    protected function exigerConnexion(): Compte
    {
        $compte = $this->auth->compteCourant();
        if ($compte === null) {
            $this->redirect('/connexion');
        }
        return $compte;
    }

    /** Vérifie que le compte connecté a l'un des rôles donnés (sinon 403). */
    protected function exigerRole(string ...$roles): Compte
    {
        $compte = $this->exigerConnexion();
        if (!in_array($compte->role, $roles, true)) {
            http_response_code(403);
            $this->render('erreurs/403');
            exit;
        }
        return $compte;
    }

    protected function verifierCsrf(): void
    {
        if (!Csrf::verifier($_POST['_csrf'] ?? null)) {
            http_response_code(400);
            exit('Jeton de sécurité invalide. Rechargez la page et recommencez.');
        }
    }
}
