<?php
declare(strict_types=1);

namespace Respawn\Controleurs;

use Respawn\Core\Controller;
use Respawn\Modeles\StatutKit;
use Respawn\Repositories\KitRepository;

final class TableauDeBordController extends Controller
{
    public function index(): void
    {
        $kits = new KitRepository();
        $this->render('tableau_de_bord', [
            'stats' => [
                'Kits disponibles' => $kits->compterParStatut(StatutKit::Disponible),
                'Kits prêtés'      => $kits->compterParStatut(StatutKit::Prete),
                'Kits en contrôle' => $kits->compterParStatut(StatutKit::EnControle),
            ],
        ]);
    }
}
