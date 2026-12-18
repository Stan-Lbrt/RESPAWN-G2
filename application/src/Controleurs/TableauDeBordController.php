<?php
declare(strict_types=1);

namespace Respawn\Controleurs;

use Respawn\Core\Controller;
use Respawn\Modeles\Roles;
use Respawn\Modeles\StatutKit;
use Respawn\Repositories\KitRepository;
use Respawn\Repositories\PretRepository;
use Respawn\Repositories\SignalementRepository;
use Respawn\Repositories\VersionRepository;

final class TableauDeBordController extends Controller
{
    public function index(): void
    {
        $compte = $this->exigerConnexion();
        $prets = new PretRepository();
        $signalements = new SignalementRepository();

        if ($compte->estPartenaire()) {
            $this->render('tableau_de_bord', [
                'pretsGroupe'         => $prets->enCours($compte->idGroupe),
                'versionsAutorisees'  => (new VersionRepository())->autoriseesPour($compte->idGroupe),
                'signalementsGroupe'  => $signalements->liste($compte->idGroupe),
            ]);
            return;
        }

        $kits = new KitRepository();
        $this->render('tableau_de_bord', [
            'stats' => [
                'Kits disponibles'     => $kits->compterParStatut(StatutKit::Disponible),
                'Kits en contrôle'     => $kits->compterParStatut(StatutKit::EnControle),
                'Prêts en cours'       => $prets->compterEnCours(),
                'Prêts en retard'      => $prets->compterEnRetard(),
                'Signalements ouverts' => $signalements->compterOuverts(),
            ],
            // Développeurs et testeurs : les signalements qui leur sont confiés
            'aTraiter' => in_array($compte->role, Roles::SUIVI, true) && $compte->idEmploye !== null
                ? $signalements->ouvertsAssignesA($compte->idEmploye) : null,
        ]);
    }
}
