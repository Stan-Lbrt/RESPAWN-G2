<?php
declare(strict_types=1);

namespace Respawn\Repositories;

use Respawn\Modeles\Kit;
use Respawn\Modeles\StatutKit;

final class KitRepository extends Repository
{
    private const SELECT = '
        SELECT k.*, v.numero AS version_numero
        FROM kit k
        LEFT JOIN version_logiciel v ON v.id_version = k.id_version_installee';

    /** @return Kit[] */
    public function tous(): array
    {
        $lignes = $this->pdo->query(self::SELECT . ' ORDER BY k.id_kit')->fetchAll();
        return array_map($this->hydrater(...), $lignes);
    }

    /** @return Kit[] */
    public function disponibles(): array
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE k.statut = ? ORDER BY k.id_kit');
        $stmt->execute([StatutKit::Disponible->value]);
        return array_map($this->hydrater(...), $stmt->fetchAll());
    }

    public function trouver(string $id): ?Kit
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE k.id_kit = ?');
        $stmt->execute([$id]);
        $ligne = $stmt->fetch();
        return $ligne ? $this->hydrater($ligne) : null;
    }

    /** Lit le kit en le verrouillant jusqu'à la fin de la transaction. */
    public function verrouiller(string $id): ?Kit
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE k.id_kit = ? FOR UPDATE');
        $stmt->execute([$id]);
        $ligne = $stmt->fetch();
        return $ligne ? $this->hydrater($ligne) : null;
    }

    public function changerStatut(string $id, StatutKit $statut): void
    {
        $stmt = $this->pdo->prepare('UPDATE kit SET statut = ? WHERE id_kit = ?');
        $stmt->execute([$statut->value, $id]);
    }

    public function installerVersion(string $id, int $idVersion): void
    {
        $stmt = $this->pdo->prepare('UPDATE kit SET id_version_installee = ? WHERE id_kit = ?');
        $stmt->execute([$idVersion, $id]);
    }

    /** Accessoires attendus dans le kit. */
    public function composition(string $idKit): array
    {
        $stmt = $this->pdo->prepare('
            SELECT a.id_accessoire, a.libelle, ck.quantite
            FROM composition_kit ck
            JOIN accessoire a ON a.id_accessoire = ck.id_accessoire
            WHERE ck.id_kit = ?
            ORDER BY a.libelle');
        $stmt->execute([$idKit]);
        return $stmt->fetchAll();
    }

    public function compterParStatut(StatutKit $statut): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM kit WHERE statut = ?');
        $stmt->execute([$statut->value]);
        return (int) $stmt->fetchColumn();
    }

    private function hydrater(array $l): Kit
    {
        return new Kit(
            $l['id_kit'],
            $l['numero_serie_rpi'],
            $l['modele_voiture'],
            $l['date_acquisition'],
            StatutKit::from($l['statut']),
            $l['id_version_installee'] !== null ? (int) $l['id_version_installee'] : null,
            $l['version_numero'],
        );
    }
}
