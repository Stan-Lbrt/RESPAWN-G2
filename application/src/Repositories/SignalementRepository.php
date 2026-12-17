<?php
declare(strict_types=1);

namespace Respawn\Repositories;

use Respawn\Modeles\Gravite;
use Respawn\Modeles\Signalement;
use Respawn\Modeles\StatutSignalement;

final class SignalementRepository extends Repository
{
    private const SELECT = "
        SELECT s.*, p.id_kit, p.id_groupe, g.nom AS groupe_nom,
               vj.numero AS version_jouee, vp.numero AS version_pret,
               COALESCE(CONCAT(e.prenom, ' ', e.nom), CONCAT(m.prenom, ' ', m.nom), c.adresse) AS auteur,
               CONCAT(ea.prenom, ' ', ea.nom) AS assigne
        FROM signalement s
        JOIN pret p               ON p.id_pret = s.id_pret
        JOIN groupe_partenaire g  ON g.id_groupe = p.id_groupe
        JOIN version_logiciel vj  ON vj.id_version = s.id_version
        JOIN version_logiciel vp  ON vp.id_version = p.id_version
        JOIN compte c             ON c.id_compte = s.id_compte_auteur
        LEFT JOIN employe e       ON e.id_employe = c.id_employe
        LEFT JOIN membre_groupe m ON m.id_membre = c.id_membre
        LEFT JOIN employe ea      ON ea.id_employe = s.id_employe_assigne";

    /** Partenaire : seulement son groupe. Statut vide : tous. @return Signalement[] */
    public function liste(?int $idGroupe = null, ?StatutSignalement $statut = null): array
    {
        $sql = self::SELECT . ' WHERE 1 = 1';
        $params = [];
        if ($idGroupe !== null) {
            $sql .= ' AND p.id_groupe = ?';
            $params[] = $idGroupe;
        }
        if ($statut !== null) {
            $sql .= ' AND s.statut = ?';
            $params[] = $statut->value;
        }
        $stmt = $this->pdo->prepare($sql . ' ORDER BY s.date_signalement DESC');
        $stmt->execute($params);
        return array_map($this->hydrater(...), $stmt->fetchAll());
    }

    /** Signalements encore ouverts confiés à un employé. @return Signalement[] */
    public function ouvertsAssignesA(string $idEmploye): array
    {
        $stmt = $this->pdo->prepare(self::SELECT . "
            WHERE s.id_employe_assigne = ? AND s.statut IN ('nouveau', 'en_analyse', 'en_correction')
            ORDER BY FIELD(s.gravite, 'bloquante', 'majeure', 'mineure'), s.date_signalement");
        $stmt->execute([$idEmploye]);
        return array_map($this->hydrater(...), $stmt->fetchAll());
    }

    public function trouver(int $id): ?Signalement
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE s.id_signalement = ?');
        $stmt->execute([$id]);
        $ligne = $stmt->fetch();
        return $ligne ? $this->hydrater($ligne) : null;
    }

    public function compterOuverts(): int
    {
        return (int) $this->pdo->query(
            "SELECT COUNT(*) FROM signalement WHERE statut IN ('nouveau', 'en_analyse', 'en_correction')"
        )->fetchColumn();
    }

    public function inserer(int $idPret, int $idVersion, int $idCompte, string $titre, string $description,
                            ?string $conditions, Gravite $gravite): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO signalement (titre, description, conditions_test, gravite, id_pret, id_version, id_compte_auteur)
            VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$titre, $description, $conditions, $gravite->value, $idPret, $idVersion, $idCompte]);
        return (int) $this->pdo->lastInsertId();
    }

    public function mettreAJour(int $id, StatutSignalement $statut, ?string $idEmployeAssigne): void
    {
        $stmt = $this->pdo->prepare('UPDATE signalement SET statut = ?, id_employe_assigne = ? WHERE id_signalement = ?');
        $stmt->execute([$statut->value, $idEmployeAssigne, $id]);
    }

    /** Historique du suivi ; un partenaire ne voit pas les commentaires internes. */
    public function suivis(int $idSignalement, bool $seulementVisibles): array
    {
        $sql = "
            SELECT f.date_suivi, f.nouveau_statut, f.commentaire, f.visible_partenaire,
                   CONCAT(e.prenom, ' ', e.nom) AS auteur
            FROM suivi_signalement f
            JOIN employe e ON e.id_employe = f.id_employe
            WHERE f.id_signalement = ?";
        if ($seulementVisibles) {
            $sql .= ' AND f.visible_partenaire = TRUE';
        }
        $stmt = $this->pdo->prepare($sql . ' ORDER BY f.date_suivi, f.id_suivi');
        $stmt->execute([$idSignalement]);
        return $stmt->fetchAll();
    }

    public function ajouterSuivi(int $idSignalement, StatutSignalement $statut, string $commentaire,
                                 bool $visible, string $idEmploye): void
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO suivi_signalement (nouveau_statut, commentaire, visible_partenaire, id_signalement, id_employe)
            VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$statut->value, $commentaire, (int) $visible, $idSignalement, $idEmploye]);
    }

    private function hydrater(array $l): Signalement
    {
        return new Signalement(
            (int) $l['id_signalement'],
            $l['date_signalement'],
            $l['titre'],
            $l['description'],
            $l['conditions_test'],
            Gravite::from($l['gravite']),
            StatutSignalement::from($l['statut']),
            (int) $l['id_pret'],
            $l['id_kit'],
            (int) $l['id_groupe'],
            $l['groupe_nom'],
            $l['version_jouee'],
            $l['version_pret'],
            $l['auteur'],
            $l['id_employe_assigne'],
            $l['assigne'],
        );
    }
}
