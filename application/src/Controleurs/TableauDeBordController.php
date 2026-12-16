<?php
declare(strict_types=1);

namespace Respawn\Controleurs;

use Respawn\Core\Controller;
use Respawn\Modeles\StatutKit;
use Respawn\Repositories\KitRepository;
use Respawn\Repositories\PretRepository;

final class TableauDeBordController extends Controller
{
    public function index(): void
    {
        $compte = $this->exigerConnexion();
        $prets = new PretRepository();

        if ($compte->estPartenaire()) {
            $this->render('tableau_de_bord', [
                'pretsGroupe' => $prets->enCours($compte->idGroupe),
            ]);
            return;
        }

        $kits = new KitRepository();
        $this->render('tableau_de_bord', [
            'stats' => [
                'Kits disponibles' => $kits->compterParStatut(StatutKit::Disponible),
                'Kits en contrôle' => $kits->compterParStatut(StatutKit::EnControle),
                'Prêts en cours'   => $prets->compterEnCours(),
                'Prêts en retard'  => $prets->compterEnRetard(),
            ],
        ]);
    }
}
