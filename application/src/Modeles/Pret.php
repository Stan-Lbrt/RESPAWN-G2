<?php
declare(strict_types=1);

namespace Respawn\Modeles;

final class Pret
{
    public function __construct(
        public readonly int $id,
        public readonly string $idKit,
        public readonly int $idGroupe,
        public readonly string $groupeNom,
        public readonly int $idVersion,
        public readonly string $versionNumero,
        public readonly string $dateSortie,
        public readonly string $dateRetourPrevue,
        public readonly ?string $dateRetour,
        public readonly EtatKit $etatDepart,
        public readonly ?EtatKit $etatRetour,
        public readonly ?string $remarqueRetour,
        public readonly string $remisPar,
        public readonly ?string $recuPar,
    ) {
    }

    public function estEnCours(): bool
    {
        return $this->dateRetour === null;
    }

    public function estEnRetard(): bool
    {
        return $this->estEnCours() && $this->dateRetourPrevue < date('Y-m-d');
    }
}
