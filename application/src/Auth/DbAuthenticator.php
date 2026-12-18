<?php
declare(strict_types=1);

namespace Respawn\Auth;

use Respawn\Modeles\Compte;
use Respawn\Repositories\CompteRepository;

/** Connexion avec le mot de passe haché de la table compte (password_hash). */
final class DbAuthenticator implements Authenticator
{
    public function __construct(private CompteRepository $comptes)
    {
    }

    public function authentifier(string $adresse, string $mdp): ?Compte
    {
        $compte = $this->comptes->parAdresse($adresse);
        if ($compte === null || !$compte->actif) {
            return null;
        }
        return password_verify($mdp, $compte->motDePasseHash) ? $compte : null;
    }
}
