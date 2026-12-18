<?php
declare(strict_types=1);

namespace Respawn\Repositories;

use Respawn\Modeles\StatutVersion;
use Respawn\Modeles\Version;

final class VersionRepository extends Repository
{
    /** @return Version[] les plus récentes d'abord */
    public function toutes(): array
    {
        $lignes = $this->pdo->query('SELECT * FROM version_logiciel ORDER BY id_version DESC')->fetchAll();
        return array_map($this->hydrater(...), $lignes);
    }

    /** Versions qu'un groupe partenaire a le droit d'utiliser. @return Version[] */
    public function autoriseesPour(int $idGroupe): array
    {
        $stmt = $this->pdo->prepare("
            SELECT v.* FROM version_logiciel v
            JOIN autorisation_version a ON a.id_version = v.id_version
            WHERE a.id_groupe = ? AND v.statut IN ('en_test', 'publiee')
            ORDER BY v.id_version DESC");
        $stmt->execute([$idGroupe]);
        return array_map($this->hydrater(...), $stmt->fetchAll());
    }

    public function trouver(int $id): ?Version
    {
        $stmt = $this->pdo->prepare('SELECT * FROM version_logiciel WHERE id_version = ?');
        $stmt->execute([$id]);
        $ligne = $stmt->fetch();
        return $ligne ? $this->hydrater($ligne) : null;
    }

    public function numeroExiste(string $numero): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM version_logiciel WHERE numero = ?');
        $stmt->execute([$numero]);
        return (bool) $stmt->fetchColumn();
    }

    public function inserer(string $numero, ?string $description): int
    {
        $stmt = $this->pdo->prepare("INSERT INTO version_logiciel (numero, statut, description) VALUES (?, 'interne', ?)");
        $stmt->execute([$numero, $description]);
        return (int) $this->pdo->lastInsertId();
    }

    /** À la première publication, la date du jour est enregistrée. */
    public function changerStatut(int $id, StatutVersion $statut): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE version_logiciel
            SET statut = ?,
                date_publication = IF(? = 'publiee' AND date_publication IS NULL, CURRENT_DATE, date_publication)
            WHERE id_version = ?");
        $stmt->execute([$statut->value, $statut->value, $id]);
    }

    /** Groupes autorisés pour chaque version. @return array<int, array> id_version => liste de groupes */
    public function autorisations(): array
    {
        $lignes = $this->pdo->query('
            SELECT a.id_version, g.id_groupe, g.nom, a.date_autorisation
            FROM autorisation_version a
            JOIN groupe_partenaire g ON g.id_groupe = a.id_groupe
            ORDER BY g.nom')->fetchAll();
        $resultat = [];
        foreach ($lignes as $l) {
            $resultat[(int) $l['id_version']][] = $l;
        }
        return $resultat;
    }

    /** Autorisée pour le groupe, et toujours en test ou publiée (pas retirée entre-temps). */
    public function estAutorisee(int $idGroupe, int $idVersion): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT 1 FROM autorisation_version a
            JOIN version_logiciel v ON v.id_version = a.id_version
            WHERE a.id_groupe = ? AND a.id_version = ? AND v.statut IN ('en_test', 'publiee')");
        $stmt->execute([$idGroupe, $idVersion]);
        return (bool) $stmt->fetchColumn();
    }

    public function autoriser(int $idGroupe, int $idVersion): void
    {
        $stmt = $this->pdo->prepare('
            INSERT IGNORE INTO autorisation_version (id_groupe, id_version, date_autorisation) VALUES (?, ?, CURRENT_DATE)');
        $stmt->execute([$idGroupe, $idVersion]);
    }

    public function retirerAutorisation(int $idGroupe, int $idVersion): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM autorisation_version WHERE id_groupe = ? AND id_version = ?');
        $stmt->execute([$idGroupe, $idVersion]);
    }

    private function hydrater(array $l): Version
    {
        return new Version(
            (int) $l['id_version'],
            $l['numero'],
            $l['date_publication'],
            StatutVersion::from($l['statut']),
            $l['description'],
        );
    }
}
