<?php
declare(strict_types=1);

namespace Respawn\Modeles;

/** Version du logiciel installé sur les kits. */
final class Version
{
    public function __construct(
        public readonly int $id,
        public readonly string $numero,
        public readonly ?string $datePublication,
        public readonly StatutVersion $statut,
        public readonly ?string $description,
    ) {
    }
}
