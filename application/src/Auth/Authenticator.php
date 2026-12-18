<?php
declare(strict_types=1);

namespace Respawn\Auth;

use Respawn\Modeles\Compte;

interface Authenticator
{
    /** Renvoie le compte si l'adresse et le mot de passe sont valides, sinon null. */
    public function authentifier(string $adresse, string $mdp): ?Compte;
}
