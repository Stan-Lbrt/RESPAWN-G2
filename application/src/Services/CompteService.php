<?php
declare(strict_types=1);

namespace Respawn\Services;

use DomainException;
use Respawn\Modeles\Compte;
use Respawn\Repositories\CompteRepository;

/**
 * Gestion des comptes par l'administrateur : quand quelqu'un change d'équipe on change son rôle,
 * quand il quitte Respawn on désactive son compte (on ne le supprime pas, pour garder l'historique).
 */
final class CompteService
{
    public function __construct(private CompteRepository $comptes = new CompteRepository())
    {
    }

    public function modifier(Compte $admin, int $idCompte, string $role, bool $actif): Compte
    {
        $compte = $this->comptes->trouver($idCompte) ?? throw new DomainException('Compte inconnu.');
        if (!in_array($role, $this->comptes->roles(), true)) {
            throw new DomainException('Rôle inconnu.');
        }
        // Celui qui fait la modification est un administrateur actif et ne peut pas se retirer ce rôle :
        // il reste donc toujours au moins un administrateur.
        if ($compte->id === $admin->id && ($role !== $compte->role || !$actif)) {
            throw new DomainException('Vous ne pouvez pas modifier votre propre rôle ni désactiver votre compte.');
        }
        // Un compte partenaire reste partenaire, un compte d'employé ne peut pas le devenir
        if (($compte->idMembre !== null) !== ($role === 'partenaire')) {
            throw new DomainException($compte->idMembre !== null
                ? 'Un membre d\'un groupe partenaire garde le rôle partenaire.'
                : 'Le rôle partenaire est réservé aux membres des groupes partenaires.');
        }
        $this->comptes->modifier($idCompte, $role, $actif);
        return $compte;
    }
}
