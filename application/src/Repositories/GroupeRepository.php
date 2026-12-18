<?php
declare(strict_types=1);

namespace Respawn\Repositories;

final class GroupeRepository extends Repository
{
    /** @return array<int, array{id_groupe:int, nom:string, type_groupe:string}> */
    public function tous(): array
    {
        return $this->pdo->query('SELECT id_groupe, nom, type_groupe FROM groupe_partenaire ORDER BY nom')->fetchAll();
    }

    public function existe(int $idGroupe): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM groupe_partenaire WHERE id_groupe = ?');
        $stmt->execute([$idGroupe]);
        return (bool) $stmt->fetchColumn();
    }
}
