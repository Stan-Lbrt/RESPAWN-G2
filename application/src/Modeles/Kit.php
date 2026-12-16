<?php
declare(strict_types=1);

namespace Respawn\Modeles;

/** Kit = petite voiture + Raspberry + accessoires. */
final class Kit
{
    public function __construct(
        public readonly string $id,
        public readonly string $numeroSerieRpi,
        public readonly string $modeleVoiture,
        public readonly ?string $dateAcquisition,
        public readonly StatutKit $statut,
        public readonly ?int $idVersionInstallee,
        public readonly ?string $versionNumero,
    ) {
    }

    public function estDisponible(): bool
    {
        return $this->statut === StatutKit::Disponible;
    }

    /** Kit bloqué après un retour incomplet ou défectueux, ou parti en réparation. */
    public function attendRemiseEnService(): bool
    {
        return $this->statut === StatutKit::EnControle || $this->statut === StatutKit::EnReparation;
    }
}
