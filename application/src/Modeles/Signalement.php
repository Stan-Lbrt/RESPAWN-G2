<?php
declare(strict_types=1);

namespace Respawn\Modeles;

/** Problème signalé sur un prêt : on garde la version jouée et les conditions du test. */
final class Signalement
{
    public function __construct(
        public readonly int $id,
        public readonly string $date,
        public readonly string $titre,
        public readonly string $description,
        public readonly ?string $conditionsTest,
        public readonly Gravite $gravite,
        public readonly StatutSignalement $statut,
        public readonly int $idPret,
        public readonly string $idKit,
        public readonly int $idGroupe,
        public readonly string $groupeNom,
        public readonly string $versionJouee,      // version indiquée par le groupe
        public readonly string $versionPret,       // version installée quand le kit est sorti
        public readonly string $auteur,
        public readonly ?string $idEmployeAssigne,
        public readonly ?string $assigne,
    ) {
    }

    /** Le cas du cahier des charges : le groupe jouait une autre version que celle du prêt. */
    public function versionDifferente(): bool
    {
        return $this->versionJouee !== $this->versionPret;
    }
}
