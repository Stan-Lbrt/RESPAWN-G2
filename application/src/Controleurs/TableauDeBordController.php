<?php
declare(strict_types=1);

namespace Respawn\Controleurs;

use Respawn\Core\Controller;
use Respawn\Core\Database;

final class TableauDeBordController extends Controller
{
    public function index(): void
    {
        $pdo = Database::get();
        $this->render('tableau_de_bord', [
            'stats' => [
                'Employés'  => (int) $pdo->query('SELECT COUNT(*) FROM employe')->fetchColumn(),
                'Matériels' => (int) $pdo->query('SELECT COUNT(*) FROM materiel')->fetchColumn(),
                'Kits'      => (int) $pdo->query('SELECT COUNT(*) FROM kit')->fetchColumn(),
            ],
        ]);
    }
}
