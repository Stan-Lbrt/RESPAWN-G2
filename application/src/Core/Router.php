<?php
declare(strict_types=1);

namespace Respawn\Core;

/**
 * Routeur minimal : associe "méthode + chemin" à [Contrôleur::class, 'action'].
 * Les segments {nom} deviennent des paramètres passés à l'action.
 */
final class Router
{
    private array $routes = [];

    public function __construct(private \Closure $fabrique)
    {
    }

    public function get(string $chemin, array $action): void
    {
        $this->ajouter('GET', $chemin, $action);
    }

    public function post(string $chemin, array $action): void
    {
        $this->ajouter('POST', $chemin, $action);
    }

    private function ajouter(string $methode, string $chemin, array $action): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $chemin) . '$#';
        $this->routes[] = [$methode, $regex, $action];
    }

    public function dispatch(string $methode, string $uri): void
    {
        $uri = rtrim($uri, '/') ?: '/';
        foreach ($this->routes as [$m, $regex, [$classe, $action]]) {
            if ($m === $methode && preg_match($regex, $uri, $trouve)) {
                $params = array_filter($trouve, 'is_string', ARRAY_FILTER_USE_KEY);
                $controleur = ($this->fabrique)($classe);
                $controleur->$action(...array_values($params));
                return;
            }
        }
        http_response_code(404);
        require RACINE . '/vues/erreurs/404.php';
    }
}
