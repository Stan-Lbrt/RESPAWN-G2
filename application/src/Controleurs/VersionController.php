<?php
declare(strict_types=1);

namespace Respawn\Controleurs;

use DomainException;
use Respawn\Core\Controller;
use Respawn\Modeles\Roles;
use Respawn\Modeles\StatutVersion;
use Respawn\Repositories\GroupeRepository;
use Respawn\Repositories\VersionRepository;
use Respawn\Services\VersionService;

final class VersionController extends Controller
{
    /** Personnel : toutes les versions. Partenaire : celles autorisées pour son groupe. */
    public function liste(): void
    {
        $compte = $this->exigerRole(...Roles::TOUS);
        $versions = new VersionRepository();
        $this->render('versions/liste', [
            'versions'      => $compte->estPartenaire() ? $versions->autoriseesPour($compte->idGroupe) : $versions->toutes(),
            'autorisations' => $compte->estPartenaire() ? [] : $versions->autorisations(),
            'groupes'       => (new GroupeRepository())->tous(),
            'statuts'       => StatutVersion::cases(),
            'peutGerer'     => in_array($compte->role, Roles::DEVELOPPEMENT, true),
        ]);
    }

    public function creer(): void
    {
        $this->exigerRole(...Roles::DEVELOPPEMENT);
        $this->verifierCsrf();
        $numero = trim((string) ($_POST['numero'] ?? ''));
        $this->executer(fn () => (new VersionService())->creer($numero, $_POST['description'] ?? null),
                        "Version $numero créée (statut interne).");
    }

    public function changerStatut(string $id): void
    {
        $this->exigerRole(...Roles::DEVELOPPEMENT);
        $this->verifierCsrf();
        $statut = StatutVersion::tryFrom((string) ($_POST['statut'] ?? ''));
        $this->executer(function () use ($id, $statut) {
            (new VersionService())->changerStatut((int) $id, $statut ?? throw new DomainException('Statut invalide.'));
        }, 'Statut de la version mis à jour.');
    }

    public function autoriser(string $id): void
    {
        $this->exigerRole(...Roles::DEVELOPPEMENT);
        $this->verifierCsrf();
        $this->executer(fn () => (new VersionService())->autoriser((int) $id, (int) ($_POST['id_groupe'] ?? 0)),
                        'Version autorisée pour le groupe.');
    }

    public function retirerAutorisation(string $id, string $idGroupe): void
    {
        $this->exigerRole(...Roles::DEVELOPPEMENT);
        $this->verifierCsrf();
        $this->executer(fn () => (new VersionService())->retirerAutorisation((int) $id, (int) $idGroupe),
                        'Autorisation retirée.');
    }

    /** Lance l'action, affiche le message de succès ou l'erreur de règle, puis revient à la liste. */
    private function executer(callable $action, string $succes): never
    {
        try {
            $action();
            $this->flash('succes', $succes);
        } catch (DomainException $e) {
            $this->flash('erreur', $e->getMessage());
        }
        $this->redirect('/versions');
    }
}
