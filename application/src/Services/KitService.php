<?php
declare(strict_types=1);

namespace Respawn\Services;

use DomainException;
use Respawn\Core\Database;
use Respawn\Modeles\Kit;
use Respawn\Modeles\StatutKit;
use Respawn\Repositories\KitRepository;
use Respawn\Repositories\PretRepository;
use Throwable;

/**
 * Remise en service d'un kit bloqué (en contrôle ou en réparation) :
 * chaque accessoire signalé au dernier retour doit avoir été remplacé ou réparé,
 * et le kit vérifié, avant qu'il redevienne disponible.
 */
final class KitService
{
    public function __construct(
        private KitRepository $kits = new KitRepository(),
        private PretRepository $prets = new PretRepository(),
    ) {
    }

    /** @param int[] $remplaces identifiants des accessoires cochés « remplacé ou réparé » */
    public function remettreEnService(string $idKit, array $remplaces, bool $verifie): Kit
    {
        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            $kit = $this->kits->verrouiller($idKit);
            if ($kit === null) {
                throw new DomainException("Le kit $idKit n'existe pas.");
            }
            if (!$kit->attendRemiseEnService()) {
                throw new DomainException("Le kit $idKit n'est ni en contrôle ni en réparation (statut : {$kit->statut->libelle()}).");
            }

            $dernierRendu = $this->prets->dernierRendu($idKit);
            $problemes = $dernierRendu !== null ? $this->prets->problemesControle($dernierRendu->id) : [];
            foreach ($problemes as $p) {
                if (!in_array((int) $p['id_accessoire'], $remplaces, true)) {
                    throw new DomainException("Cochez « {$p['libelle']} » une fois l'accessoire remplacé ou réparé.");
                }
            }
            if (!$verifie) {
                throw new DomainException('Confirmez que le kit a été vérifié avant de le remettre en service.');
            }

            $this->kits->changerStatut($idKit, StatutKit::Disponible);
            $pdo->commit();
            return $kit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
