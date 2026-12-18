<?php
declare(strict_types=1);

namespace Respawn\Modeles;

enum Gravite: string
{
    case Mineure   = 'mineure';
    case Majeure   = 'majeure';
    case Bloquante = 'bloquante';

    public function libelle(): string
    {
        return match ($this) {
            self::Mineure   => 'Mineure',
            self::Majeure   => 'Majeure',
            self::Bloquante => 'Bloquante',
        };
    }
}
