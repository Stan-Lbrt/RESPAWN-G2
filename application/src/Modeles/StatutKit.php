<?php
declare(strict_types=1);

namespace Respawn\Modeles;

enum StatutKit: string
{
    case Disponible   = 'disponible';
    case Prete        = 'prete';
    case EnControle   = 'en_controle';
    case EnReparation = 'en_reparation';
    case Retire       = 'retire';

    public function libelle(): string
    {
        return match ($this) {
            self::Disponible   => 'Disponible',
            self::Prete        => 'Prêté',
            self::EnControle   => 'En contrôle',
            self::EnReparation => 'En réparation',
            self::Retire       => 'Retiré',
        };
    }
}
