<?php
declare(strict_types=1);

namespace Respawn\Modeles;

/** État général d'un kit au départ et au retour d'un prêt. */
enum EtatKit: string
{
    case Neuf       = 'neuf';
    case Bon        = 'bon';
    case Use        = 'use';
    case Defectueux = 'defectueux';

    public function libelle(): string
    {
        return match ($this) {
            self::Neuf       => 'Neuf',
            self::Bon        => 'Bon',
            self::Use        => 'Usé',
            self::Defectueux => 'Défectueux',
        };
    }
}
