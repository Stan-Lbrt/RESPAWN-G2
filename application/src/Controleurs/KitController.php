<?php
declare(strict_types=1);

namespace Respawn\Controleurs;

use Respawn\Core\Controller;
use Respawn\Repositories\KitRepository;

final class KitController extends Controller
{
    public function liste(): void
    {
        $this->render('kits/liste', ['kits' => (new KitRepository())->tous()]);
    }

    public function detail(string $id): void
    {
        $kits = new KitRepository();
        $kit = $kits->trouver($id);
        if ($kit === null) {
            http_response_code(404);
            require RACINE . '/vues/erreurs/404.php';
            return;
        }
        $this->render('kits/detail', [
            'kit'         => $kit,
            'composition' => $kits->composition($id),
        ]);
    }
}
