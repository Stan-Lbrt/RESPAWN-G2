<?php
declare(strict_types=1);

namespace Respawn\Controleurs;

use DomainException;
use Respawn\Core\Controller;
use Respawn\Modeles\Roles;
use Respawn\Repositories\CompteRepository;
use Respawn\Services\CompteService;

/** Administration des comptes : rôle et activation. */
final class CompteController extends Controller
{
    public function liste(): void
    {
        $this->exigerRole(...Roles::ADMIN);
        $comptes = new CompteRepository();
        $this->render('comptes/liste', ['comptes' => $comptes->tous(), 'roles' => $comptes->roles()]);
    }

    public function modifier(string $id): void
    {
        $admin = $this->exigerRole(...Roles::ADMIN);
        $this->verifierCsrf();
        try {
            $compte = (new CompteService())->modifier(
                $admin, (int) $id, (string) ($_POST['role'] ?? ''), !empty($_POST['actif'])
            );
            $this->flash('succes', "Compte {$compte->adresse} mis à jour.");
        } catch (DomainException $e) {
            $this->flash('erreur', $e->getMessage());
        }
        $this->redirect('/comptes');
    }
}
