<?php
declare(strict_types=1);

namespace Respawn\Modeles;

/** Groupes de rôles utilisés pour les droits d'accès. */
final class Roles
{
    public const PERSONNEL     = ['administrateur', 'accueil', 'developpeur', 'testeur', 'coordination'];
    public const ACCUEIL       = ['administrateur', 'accueil'];
    public const DEVELOPPEMENT = ['administrateur', 'developpeur'];             // gèrent les versions
    public const SUIVI         = ['administrateur', 'developpeur', 'testeur'];  // traitent les signalements
    public const ADMIN         = ['administrateur'];
    public const TOUS          = ['administrateur', 'accueil', 'developpeur', 'testeur', 'coordination', 'partenaire'];
}
