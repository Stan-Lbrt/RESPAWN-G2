<?php
declare(strict_types=1);

namespace Respawn\Core;

abstract class Controller
{
    /** Affiche une vue dans le gabarit commun. */
    protected function render(string $vue, array $donnees = []): void
    {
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
}
