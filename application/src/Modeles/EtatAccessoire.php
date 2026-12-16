<?php
declare(strict_types=1);

namespace Respawn\Modeles;

/** Résultat du contrôle d'un accessoire au retour. */
enum EtatAccessoire: string
{
    case Ok       = 'ok';
    case Abime    = 'abime';
    case Manquant = 'manquant';

    public function libelle(): string
    {
        return match ($this) {
            self::Ok       => 'OK',
            self::Abime    => 'Abîmé',
            self::Manquant => 'Manquant',
        };
    }
}
