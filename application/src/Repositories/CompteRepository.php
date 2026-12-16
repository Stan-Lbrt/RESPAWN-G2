<?php
declare(strict_types=1);

namespace Respawn\Repositories;

use Respawn\Modeles\Compte;

final class CompteRepository extends Repository
{
    private const SELECT = "
        SELECT c.id_compte, c.adresse, c.mot_de_passe_hash, c.actif, r.libelle AS role,
               c.id_employe, c.id_membre, m.id_groupe,
               COALESCE(CONCAT(e.prenom, ' ', e.nom), CONCAT(m.prenom, ' ', m.nom)) AS nom
        FROM compte c
        JOIN role r               ON r.id_role = c.id_role
        LEFT JOIN employe e       ON e.id_employe = c.id_employe
        LEFT JOIN membre_groupe m ON m.id_membre = c.id_membre";

    public function trouver(int $id): ?Compte
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE c.id_compte = ?');
        $stmt->execute([$id]);
        $ligne = $stmt->fetch();
        return $ligne ? $this->hydrater($ligne) : null;
    }

    public function parAdresse(string $adresse): ?Compte
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE c.adresse = ?');
        $stmt->execute([$adresse]);
        $ligne = $stmt->fetch();
        return $ligne ? $this->hydrater($ligne) : null;
    }

    private function hydrater(array $l): Compte
    {
        return new Compte(
            (int) $l['id_compte'],
            $l['adresse'],
            $l['mot_de_passe_hash'],
            (bool) $l['actif'],
            $l['role'],
            $l['id_employe'],
            $l['id_membre'] !== null ? (int) $l['id_membre'] : null,
            $l['id_groupe'] !== null ? (int) $l['id_groupe'] : null,
            $l['nom'] ?? $l['adresse'],
        );
    }
}
