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

    /** Tous les comptes, pour l'écran d'administration. @return Compte[] */
    public function tous(): array
    {
        $lignes = $this->pdo->query(self::SELECT . ' ORDER BY c.id_membre IS NOT NULL, r.libelle, nom')->fetchAll();
        return array_map($this->hydrater(...), $lignes);
    }

    /** @return string[] libellés des rôles */
    public function roles(): array
    {
        return $this->pdo->query('SELECT libelle FROM role ORDER BY id_role')->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function modifier(int $id, string $role, bool $actif): void
    {
        $stmt = $this->pdo->prepare('
            UPDATE compte SET id_role = (SELECT id_role FROM role WHERE libelle = ?), actif = ? WHERE id_compte = ?');
        $stmt->execute([$role, (int) $actif, $id]);
    }

    /** Employés actifs ayant l'un des rôles donnés (pour assigner un signalement). */
    public function employesParRoles(array $roles): array
    {
        $marques = implode(', ', array_fill(0, count($roles), '?'));
        $stmt = $this->pdo->prepare("
            SELECT e.id_employe, CONCAT(e.prenom, ' ', e.nom) AS nom, r.libelle AS role
            FROM compte c
            JOIN employe e ON e.id_employe = c.id_employe
            JOIN role r    ON r.id_role = c.id_role
            WHERE c.actif = TRUE AND r.libelle IN ($marques)
            ORDER BY r.libelle, e.nom");
        $stmt->execute($roles);
        return $stmt->fetchAll();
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
