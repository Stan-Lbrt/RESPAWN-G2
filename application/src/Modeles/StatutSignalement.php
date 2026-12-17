<?php
declare(strict_types=1);

namespace Respawn\Modeles;

enum StatutSignalement: string
{
    case Nouveau      = 'nouveau';
    case EnAnalyse    = 'en_analyse';
    case EnCorrection = 'en_correction';
    case Corrige      = 'corrige';
    case Ferme        = 'ferme';
    case Rejete       = 'rejete';

    public function libelle(): string
    {
        return match ($this) {
            self::Nouveau      => 'Nouveau',
            self::EnAnalyse    => 'En analyse',
            self::EnCorrection => 'En correction',
            self::Corrige      => 'Corrigé',
            self::Ferme        => 'Fermé',
            self::Rejete       => 'Rejeté',
        };
    }

    /** Un signalement ouvert attend encore une action de l'équipe. */
    public function estOuvert(): bool
    {
        return in_array($this, [self::Nouveau, self::EnAnalyse, self::EnCorrection], true);
    }
}
