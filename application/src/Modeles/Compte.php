<?php
declare(strict_types=1);

namespace Respawn\Modeles;

/** Compte de connexion : appartient soit à un employé, soit à un membre partenaire. */
final class Compte
{
    public function __construct(
        public readonly int $id,
        public readonly string $adresse,
        public readonly string $motDePasseHash,
        public readonly bool $actif,
        public readonly string $role,          // libellé de la table role
        public readonly ?string $idEmploye,
        public readonly ?int $idMembre,
        public readonly ?int $idGroupe,        // groupe du membre partenaire
        public readonly string $nomAffiche,
    ) {
    }

    public function estPartenaire(): bool
    {
        return $this->role === 'partenaire';
    }
}
