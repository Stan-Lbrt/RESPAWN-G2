<?php
declare(strict_types=1);

namespace Respawn\Auth;

use Respawn\Modeles\Compte;
use Respawn\Repositories\CompteRepository;

final class AuthService
{
    private ?Compte $courant = null;
    private bool $charge = false;

    /** @param Authenticator[] $authenticators essayés dans l'ordre */
    public function __construct(private array $authenticators, private CompteRepository $comptes)
    {
    }

    public function connecter(string $adresse, string $mdp): bool
    {
        foreach ($this->authenticators as $authenticator) {
            $compte = $authenticator->authentifier($adresse, $mdp);
            if ($compte !== null) {
                session_regenerate_id(true);   // nouvel identifiant de session après connexion
                $_SESSION['id_compte'] = $compte->id;
                $this->courant = $compte;
                $this->charge = true;
                return true;
            }
        }
        return false;
    }

    public function deconnecter(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        $this->courant = null;
        $this->charge = true;
    }

    public function compteCourant(): ?Compte
    {
        if (!$this->charge) {
            $this->charge = true;
            $id = $_SESSION['id_compte'] ?? null;
            if ($id !== null) {
                $compte = $this->comptes->trouver((int) $id);
                $this->courant = ($compte !== null && $compte->actif) ? $compte : null;
            }
        }
        return $this->courant;
    }

    public function aLeRole(string ...$roles): bool
    {
        $compte = $this->compteCourant();
        return $compte !== null && in_array($compte->role, $roles, true);
    }
}
