<?php
declare(strict_types=1);

namespace Respawn\Repositories;

use Respawn\Modeles\EtatKit;
use Respawn\Modeles\Pret;

final class PretRepository extends Repository
{
    private const SELECT = "
        SELECT p.*, g.nom AS groupe_nom, v.numero AS version_numero,
               CONCAT(es.prenom, ' ', es.nom) AS remis_par,
               CONCAT(er.prenom, ' ', er.nom) AS recu_par
        FROM pret p
        JOIN groupe_partenaire g ON g.id_groupe = p.id_groupe
        JOIN version_logiciel v  ON v.id_version = p.id_version
        JOIN employe es          ON es.id_employe = p.id_employe_sortie
        LEFT JOIN employe er     ON er.id_employe = p.id_employe_retour";

    /** Prêts en cours, éventuellement limités à un groupe (vue partenaire). @return Pret[] */
    public function enCours(?int $idGroupe = null): array
    {
        $sql = self::SELECT . ' WHERE p.date_retour IS NULL';
        $params = [];
        if ($idGroupe !== null) {
            $sql .= ' AND p.id_groupe = ?';
            $params[] = $idGroupe;
        }
        $stmt = $this->pdo->prepare($sql . ' ORDER BY p.date_retour_prevue');
        $stmt->execute($params);
        return array_map($this->hydrater(...), $stmt->fetchAll());
    }

    /** Prêts rendus, les plus récents d'abord. @return Pret[] */
    public function rendus(?int $idGroupe = null, int $limite = 50): array
    {
        $sql = self::SELECT . ' WHERE p.date_retour IS NOT NULL';
        $params = [];
        if ($idGroupe !== null) {
            $sql .= ' AND p.id_groupe = ?';
            $params[] = $idGroupe;
        }
        $stmt = $this->pdo->prepare($sql . ' ORDER BY p.date_retour DESC LIMIT ' . $limite);
        $stmt->execute($params);
        return array_map($this->hydrater(...), $stmt->fetchAll());
    }

    /** Historique complet d'un kit. @return Pret[] */
    public function parKit(string $idKit): array
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE p.id_kit = ? ORDER BY p.date_sortie DESC');
        $stmt->execute([$idKit]);
        return array_map($this->hydrater(...), $stmt->fetchAll());
    }

    public function trouver(int $id): ?Pret
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE p.id_pret = ?');
        $stmt->execute([$id]);
        $ligne = $stmt->fetch();
        return $ligne ? $this->hydrater($ligne) : null;
    }

    /** Lit le prêt en le verrouillant jusqu'à la fin de la transaction. */
    public function verrouiller(int $id): ?Pret
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE p.id_pret = ? FOR UPDATE');
        $stmt->execute([$id]);
        $ligne = $stmt->fetch();
        return $ligne ? $this->hydrater($ligne) : null;
    }

    public function inserer(string $idKit, int $idGroupe, int $idVersion, string $dateRetourPrevue,
                            EtatKit $etatDepart, string $idEmployeSortie): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO pret (date_sortie, date_retour_prevue, etat_depart, id_kit, id_groupe, id_version, id_employe_sortie)
            VALUES (NOW(), ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$dateRetourPrevue, $etatDepart->value, $idKit, $idGroupe, $idVersion, $idEmployeSortie]);
        return (int) $this->pdo->lastInsertId();
    }

    public function enregistrerRetour(int $idPret, EtatKit $etatRetour, ?string $remarque, string $idEmployeRetour): void
    {
        $stmt = $this->pdo->prepare('
            UPDATE pret SET date_retour = NOW(), etat_retour = ?, remarque_retour = ?, id_employe_retour = ?
            WHERE id_pret = ? AND date_retour IS NULL');
        $stmt->execute([$etatRetour->value, $remarque, $idEmployeRetour, $idPret]);
    }

    public function ajouterControle(int $idPret, int $idAccessoire, int $quantiteRendue, string $etat): void
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO controle_retour (id_pret, id_accessoire, quantite_rendue, etat) VALUES (?, ?, ?, ?)');
        $stmt->execute([$idPret, $idAccessoire, $quantiteRendue, $etat]);
    }

    /** Contrôle des accessoires d'un prêt rendu. */
    public function controles(int $idPret): array
    {
        $stmt = $this->pdo->prepare('
            SELECT a.libelle, c.quantite_rendue, c.etat
            FROM controle_retour c JOIN accessoire a ON a.id_accessoire = c.id_accessoire
            WHERE c.id_pret = ? ORDER BY a.libelle');
        $stmt->execute([$idPret]);
        return $stmt->fetchAll();
    }

    /** Dernier prêt rendu d'un kit, ou null s'il n'a jamais été rendu. */
    public function dernierRendu(string $idKit): ?Pret
    {
        $stmt = $this->pdo->prepare(self::SELECT . '
            WHERE p.id_kit = ? AND p.date_retour IS NOT NULL
            ORDER BY p.date_retour DESC LIMIT 1');
        $stmt->execute([$idKit]);
        $ligne = $stmt->fetch();
        return $ligne ? $this->hydrater($ligne) : null;
    }

    /** Accessoires manquants, abîmés ou rendus en nombre insuffisant lors d'un retour. */
    public function problemesControle(int $idPret): array
    {
        $stmt = $this->pdo->prepare("
            SELECT a.id_accessoire, a.libelle, ck.quantite AS attendu, c.quantite_rendue, c.etat
            FROM controle_retour c
            JOIN pret p            ON p.id_pret = c.id_pret
            JOIN accessoire a      ON a.id_accessoire = c.id_accessoire
            JOIN composition_kit ck ON ck.id_kit = p.id_kit AND ck.id_accessoire = c.id_accessoire
            WHERE c.id_pret = ? AND (c.etat <> 'ok' OR c.quantite_rendue < ck.quantite)
            ORDER BY a.libelle");
        $stmt->execute([$idPret]);
        return $stmt->fetchAll();
    }

    public function compterEnCours(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM pret WHERE date_retour IS NULL')->fetchColumn();
    }

    public function compterEnRetard(): int
    {
        return (int) $this->pdo->query(
            'SELECT COUNT(*) FROM pret WHERE date_retour IS NULL AND date_retour_prevue < CURRENT_DATE'
        )->fetchColumn();
    }

    private function hydrater(array $l): Pret
    {
        return new Pret(
            (int) $l['id_pret'],
            $l['id_kit'],
            (int) $l['id_groupe'],
            $l['groupe_nom'],
            (int) $l['id_version'],
            $l['version_numero'],
            $l['date_sortie'],
            $l['date_retour_prevue'],
            $l['date_retour'],
            EtatKit::from($l['etat_depart']),
            $l['etat_retour'] !== null ? EtatKit::from($l['etat_retour']) : null,
            $l['remarque_retour'],
            $l['remis_par'],
            $l['recu_par'],
        );
    }
}
