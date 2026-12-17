<?php
declare(strict_types=1);

namespace Respawn\Modeles;

/** Cycle de vie d'une version du logiciel embarqué. */
enum StatutVersion: string
{
    case Interne = 'interne';
    case EnTest  = 'en_test';
    case Publiee = 'publiee';
    case Retiree = 'retiree';

    public function libelle(): string
    {
        return match ($this) {
            self::Interne => 'Interne',
            self::EnTest  => 'En test',
            self::Publiee => 'Publiée',
            self::Retiree => 'Retirée',
        };
    }

    /** Seules les versions en test ou publiées peuvent être données à un groupe partenaire. */
    public function autorisable(): bool
    {
        return $this === self::EnTest || $this === self::Publiee;
    }
}
