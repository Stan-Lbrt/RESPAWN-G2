<?php
declare(strict_types=1);

namespace Respawn\Services;

use DomainException;
use Respawn\Core\Database;
use Respawn\Modeles\Compte;
use Respawn\Modeles\Gravite;
use Respawn\Modeles\Roles;
use Respawn\Modeles\StatutSignalement;
use Respawn\Repositories\CompteRepository;
use Respawn\Repositories\PretRepository;
use Respawn\Repositories\SignalementRepository;
use Respawn\Repositories\VersionRepository;
use Throwable;

/**
 * Règles des signalements (cahier des charges) :
 * - un signalement est toujours lié à un prêt : on connaît le kit, le groupe et la version prêtée ;
 * - le groupe indique la version qu'il a réellement jouée et les conditions du test ;
 * - chaque changement de statut laisse une trace dans le suivi, visible ou non par le groupe.
 */
final class SignalementService
{
    public function __construct(
        private SignalementRepository $signalements = new SignalementRepository(),
        private PretRepository $prets = new PretRepository(),
        private VersionRepository $versions = new VersionRepository(),
        private CompteRepository $comptes = new CompteRepository(),
    ) {
    }

    public function creer(Compte $auteur, int $idPret, int $idVersion, string $titre, string $description,
                          ?string $conditions, Gravite $gravite): int
    {
        $pret = $this->prets->trouver($idPret) ?? throw new DomainException('Choisissez le prêt concerné.');
        if ($auteur->estPartenaire() && $pret->idGroupe !== $auteur->idGroupe) {
            throw new DomainException('Ce prêt ne concerne pas votre groupe.');
        }
        // Sans précision, on retient la version installée sur le kit au moment du prêt
        $version = $this->versions->trouver($idVersion ?: $pret->idVersion)
            ?? throw new DomainException('Version inconnue.');
        if ($auteur->estPartenaire() && $version->id !== $pret->idVersion
            && !$this->versions->estAutorisee($pret->idGroupe, $version->id)) {
            throw new DomainException("La version {$version->numero} n'est pas autorisée pour votre groupe.");
        }
        $titre = trim($titre);
        $description = trim($description);
        if ($titre === '' || $description === '') {
            throw new DomainException('Le titre et la description sont obligatoires.');
        }
        $conditions = ($conditions !== null && trim($conditions) !== '') ? trim($conditions) : null;
        return $this->signalements->inserer($idPret, $version->id, $auteur->id, mb_substr($titre, 0, 150),
                                            $description, $conditions, $gravite);
    }

    /** Un développeur ou un testeur fait avancer le signalement et explique pourquoi. */
    public function suivre(Compte $employe, int $idSignalement, StatutSignalement $statut, string $commentaire,
                           bool $visiblePartenaire, ?string $idEmployeAssigne): void
    {
        if ($employe->idEmploye === null) {
            throw new DomainException('Seul un employé peut suivre un signalement.');
        }
        $commentaire = trim($commentaire);
        if ($commentaire === '') {
            throw new DomainException('Ajoutez un commentaire pour expliquer ce qui a été fait.');
        }
        $idEmployeAssigne = $idEmployeAssigne ?: null;
        $possibles = array_column($this->comptes->employesParRoles(Roles::SUIVI), 'id_employe');
        if ($idEmployeAssigne !== null && !in_array($idEmployeAssigne, $possibles, true)) {
            throw new DomainException('Le signalement doit être confié à un développeur ou à un testeur.');
        }
        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            if ($this->signalements->trouver($idSignalement) === null) {
                throw new DomainException('Ce signalement n\'existe pas.');
            }
            $this->signalements->mettreAJour($idSignalement, $statut, $idEmployeAssigne);
            $this->signalements->ajouterSuivi($idSignalement, $statut, $commentaire, $visiblePartenaire, $employe->idEmploye);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
