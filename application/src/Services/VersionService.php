<?php
declare(strict_types=1);

namespace Respawn\Services;

use DomainException;
use Respawn\Modeles\StatutKit;
use Respawn\Modeles\StatutVersion;
use Respawn\Modeles\Version;
use Respawn\Repositories\GroupeRepository;
use Respawn\Repositories\KitRepository;
use Respawn\Repositories\VersionRepository;

/**
 * Travail de l'équipe de développement sur les versions :
 * - une nouvelle version commence "interne" (visible du personnel seulement) ;
 * - on ne l'autorise pour un groupe que si elle est en test ou publiée ;
 * - on installe une version sur un kit qui n'est pas en prêt.
 */
final class VersionService
{
    public function __construct(
        private VersionRepository $versions = new VersionRepository(),
        private GroupeRepository $groupes = new GroupeRepository(),
        private KitRepository $kits = new KitRepository(),
    ) {
    }

    public function creer(string $numero, ?string $description): int
    {
        if (!preg_match('/^\d+\.\d+\.\d+$/', $numero)) {
            throw new DomainException('Le numéro doit avoir la forme 1.4.2.');
        }
        if ($this->versions->numeroExiste($numero)) {
            throw new DomainException("La version $numero existe déjà.");
        }
        $description = ($description !== null && trim($description) !== '') ? trim($description) : null;
        return $this->versions->inserer($numero, $description);
    }

    public function changerStatut(int $idVersion, StatutVersion $statut): void
    {
        $this->trouver($idVersion);
        $this->versions->changerStatut($idVersion, $statut);
    }

    public function autoriser(int $idVersion, int $idGroupe): void
    {
        $version = $this->trouver($idVersion);
        if (!$version->statut->autorisable()) {
            throw new DomainException("La version {$version->numero} est {$version->statut->libelle()} : "
                . 'passez-la en test ou publiez-la avant de la donner à un groupe.');
        }
        if (!$this->groupes->existe($idGroupe)) {
            throw new DomainException('Groupe partenaire inconnu.');
        }
        $this->versions->autoriser($idGroupe, $idVersion);
    }

    public function retirerAutorisation(int $idVersion, int $idGroupe): void
    {
        $this->versions->retirerAutorisation($idGroupe, $idVersion);
    }

    public function installerSurKit(string $idKit, int $idVersion): void
    {
        $kit = $this->kits->trouver($idKit) ?? throw new DomainException("Le kit $idKit n'existe pas.");
        if ($kit->statut === StatutKit::Prete) {
            throw new DomainException("Le kit $idKit est en prêt : attendez son retour pour changer de version.");
        }
        $version = $this->trouver($idVersion);
        if ($version->statut === StatutVersion::Retiree) {
            throw new DomainException("La version {$version->numero} est retirée.");
        }
        $this->kits->installerVersion($idKit, $idVersion);
    }

    private function trouver(int $idVersion): Version
    {
        return $this->versions->trouver($idVersion) ?? throw new DomainException('Version inconnue.');
    }
}
