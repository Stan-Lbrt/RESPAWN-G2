<?php
declare(strict_types=1);

namespace Respawn\Repositories;

use Respawn\Modeles\CategorieDocument;

final class DocumentRepository extends Repository
{
    /**
     * Documents ouverts au rôle donné. Pour un partenaire, un document lié à une version
     * n'apparaît que si cette version est autorisée pour son groupe.
     */
    public function accessibles(string $role, ?int $idGroupe = null): array
    {
        [$sql, $params] = $this->requeteAcces($role, $idGroupe);
        $stmt = $this->pdo->prepare($sql . ' ORDER BY d.categorie, d.date_ajout DESC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Le document, seulement si le rôle (et le groupe du partenaire) y a accès ; sinon null. */
    public function trouverAccessible(int $id, string $role, ?int $idGroupe = null): ?array
    {
        [$sql, $params] = $this->requeteAcces($role, $idGroupe);
        $stmt = $this->pdo->prepare($sql . ' AND d.id_document = ?');
        $stmt->execute([...$params, $id]);
        return $stmt->fetch() ?: null;
    }

    private function requeteAcces(string $role, ?int $idGroupe): array
    {
        $sql = "
            SELECT d.id_document, d.titre, d.categorie, d.chemin_fichier, d.date_ajout, v.numero AS version,
                   CONCAT(e.prenom, ' ', e.nom) AS auteur
            FROM document d
            JOIN acces_document ad       ON ad.id_document = d.id_document
            JOIN role r                  ON r.id_role = ad.id_role
            JOIN employe e               ON e.id_employe = d.id_employe_auteur
            LEFT JOIN version_logiciel v ON v.id_version = d.id_version
            WHERE r.libelle = ?";
        $params = [$role];
        if ($idGroupe !== null) {
            $sql .= " AND (d.id_version IS NULL OR (v.statut IN ('en_test', 'publiee') AND EXISTS (
                          SELECT 1 FROM autorisation_version a
                          WHERE a.id_version = d.id_version AND a.id_groupe = ?)))";
            $params[] = $idGroupe;
        }
        return [$sql, $params];
    }

    /** @return array<int, array{id_role:int, libelle:string}> */
    public function roles(): array
    {
        return $this->pdo->query('SELECT id_role, libelle FROM role ORDER BY id_role')->fetchAll();
    }

    /** @param string[] $roles libellés des rôles qui pourront lire le document */
    public function inserer(string $titre, CategorieDocument $categorie, string $chemin, ?int $idVersion,
                            string $idEmploye, array $roles): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO document (titre, categorie, chemin_fichier, id_version, id_employe_auteur) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$titre, $categorie->value, $chemin, $idVersion, $idEmploye]);
        $id = (int) $this->pdo->lastInsertId();

        $acces = $this->pdo->prepare('
            INSERT INTO acces_document (id_document, id_role) SELECT ?, id_role FROM role WHERE libelle = ?');
        foreach ($roles as $role) {
            $acces->execute([$id, $role]);
        }
        return $id;
    }
}
