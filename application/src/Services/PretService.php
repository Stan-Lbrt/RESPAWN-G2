<?php
declare(strict_types=1);

namespace Respawn\Services;

use DomainException;
use Respawn\Core\Database;
use Respawn\Modeles\EtatAccessoire;
use Respawn\Modeles\EtatKit;
use Respawn\Modeles\StatutKit;
use Respawn\Repositories\GroupeRepository;
use Respawn\Repositories\KitRepository;
use Respawn\Repositories\PretRepository;
use Respawn\Repositories\VersionRepository;
use Throwable;

/**
 * Règles métier des prêts (cahier des charges) :
 * - on ne prête qu'un kit disponible, avec la version installée enregistrée ;
 * - cette version doit être autorisée pour le groupe ;
 * - au retour, chaque accessoire est contrôlé ; s'il manque ou est abîmé,
 *   le kit passe "en contrôle" au lieu de redevenir disponible.
 * Les erreurs de règle lèvent une DomainException avec un message pour l'utilisateur.
 */
final class PretService
{
    public function __construct(
        private KitRepository $kits = new KitRepository(),
        private PretRepository $prets = new PretRepository(),
        private GroupeRepository $groupes = new GroupeRepository(),
        private VersionRepository $versions = new VersionRepository(),
    ) {
    }

    public function sortirKit(string $idKit, int $idGroupe, string $dateRetourPrevue,
                              EtatKit $etatDepart, string $idEmploye): int
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateRetourPrevue);
        if ($date === false || $date->format('Y-m-d') !== $dateRetourPrevue) {
            throw new DomainException('La date de retour prévue est invalide.');
        }
        if ($dateRetourPrevue < date('Y-m-d')) {
            throw new DomainException('La date de retour prévue est déjà passée.');
        }
        if (!$this->groupes->existe($idGroupe)) {
            throw new DomainException('Groupe partenaire inconnu.');
        }

        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            $kit = $this->kits->verrouiller($idKit);
            if ($kit === null) {
                throw new DomainException("Le kit $idKit n'existe pas.");
            }
            if (!$kit->estDisponible()) {
                throw new DomainException("Le kit $idKit n'est pas disponible (statut : {$kit->statut->libelle()}).");
            }
            if ($kit->idVersionInstallee === null) {
                throw new DomainException("Aucune version n'est installée sur le kit $idKit.");
            }
            if (!$this->versions->estAutorisee($idGroupe, $kit->idVersionInstallee)) {
                throw new DomainException("La version {$kit->versionNumero} installée sur le kit $idKit n'est pas autorisée "
                    . 'pour ce groupe. Un développeur peut l\'autoriser depuis le menu Versions.');
            }
            $idPret = $this->prets->inserer($idKit, $idGroupe, $kit->idVersionInstallee,
                                            $dateRetourPrevue, $etatDepart, $idEmploye);
            $this->kits->changerStatut($idKit, StatutKit::Prete);
            $pdo->commit();
            return $idPret;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * @param array<int, int>    $quantites id_accessoire => quantité rendue
     * @param array<int, string> $etats     id_accessoire => ok | abime | manquant
     * @return bool true si le kit est complet et redevient disponible
     */
    public function retournerKit(int $idPret, EtatKit $etatRetour, ?string $remarque,
                                 array $quantites, array $etats, string $idEmploye): bool
    {
        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            $pret = $this->prets->verrouiller($idPret);
            if ($pret === null) {
                throw new DomainException("Le prêt n°$idPret n'existe pas.");
            }
            if (!$pret->estEnCours()) {
                throw new DomainException("Le prêt n°$idPret a déjà été rendu.");
            }

            $complet = $etatRetour !== EtatKit::Defectueux;
            foreach ($this->kits->composition($pret->idKit) as $acc) {
                $id = (int) $acc['id_accessoire'];
                $attendu = (int) $acc['quantite'];
                $rendu = max(0, min($attendu, (int) ($quantites[$id] ?? 0)));
                $etat = EtatAccessoire::tryFrom($etats[$id] ?? '');
                if ($etat === null) {
                    throw new DomainException("État manquant pour l'accessoire « {$acc['libelle']} ».");
                }
                if ($rendu === 0) {
                    $etat = EtatAccessoire::Manquant;
                }
                if ($etat !== EtatAccessoire::Ok || $rendu < $attendu) {
                    $complet = false;
                }
                $this->prets->ajouterControle($idPret, $id, $rendu, $etat->value);
            }

            $remarque = ($remarque !== null && trim($remarque) !== '') ? trim($remarque) : null;
            $this->prets->enregistrerRetour($idPret, $etatRetour, $remarque, $idEmploye);
            $this->kits->changerStatut($pret->idKit, $complet ? StatutKit::Disponible : StatutKit::EnControle);
            $pdo->commit();
            return $complet;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
