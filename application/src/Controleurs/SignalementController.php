<?php
declare(strict_types=1);

namespace Respawn\Controleurs;

use DomainException;
use Respawn\Core\Controller;
use Respawn\Modeles\Gravite;
use Respawn\Modeles\Roles;
use Respawn\Modeles\StatutSignalement;
use Respawn\Repositories\CompteRepository;
use Respawn\Repositories\PretRepository;
use Respawn\Repositories\SignalementRepository;
use Respawn\Repositories\VersionRepository;
use Respawn\Services\SignalementService;

final class SignalementController extends Controller
{
    /** Personnel : tous les signalements (filtre par statut). Partenaire : ceux de son groupe. */
    public function liste(): void
    {
        $compte = $this->exigerRole(...Roles::TOUS);
        $statut = StatutSignalement::tryFrom((string) ($_GET['statut'] ?? ''));
        $this->render('signalements/liste', [
            'signalements' => (new SignalementRepository())->liste($compte->estPartenaire() ? $compte->idGroupe : null, $statut),
            'statuts'      => StatutSignalement::cases(),
            'filtre'       => $statut,
        ]);
    }

    public function nouveau(): void
    {
        $this->exigerRole(...Roles::TOUS);
        $this->afficherFormulaire([
            'id_pret' => (string) ($_GET['pret'] ?? ''), 'id_version' => '', 'titre' => '',
            'description' => '', 'conditions' => '', 'gravite' => Gravite::Mineure->value,
        ]);
    }

    public function creer(): void
    {
        $compte = $this->exigerRole(...Roles::TOUS);
        $this->verifierCsrf();
        $saisie = [
            'id_pret'     => (string) ($_POST['id_pret'] ?? ''),
            'id_version'  => (string) ($_POST['id_version'] ?? ''),
            'titre'       => (string) ($_POST['titre'] ?? ''),
            'description' => (string) ($_POST['description'] ?? ''),
            'conditions'  => (string) ($_POST['conditions'] ?? ''),
            'gravite'     => (string) ($_POST['gravite'] ?? ''),
        ];
        try {
            $gravite = Gravite::tryFrom($saisie['gravite']) ?? throw new DomainException('Choisissez la gravité.');
            $id = (new SignalementService())->creer($compte, (int) $saisie['id_pret'], (int) $saisie['id_version'],
                $saisie['titre'], $saisie['description'], $saisie['conditions'], $gravite);
            $this->flash('succes', "Signalement n°$id envoyé. Vous suivrez ici ce que l'équipe en fait.");
            $this->redirect('/signalements/' . $id);
        } catch (DomainException $e) {
            $this->flash('erreur', $e->getMessage());
            $this->afficherFormulaire($saisie);
        }
    }

    public function detail(string $id): void
    {
        $compte = $this->exigerRole(...Roles::TOUS);
        $signalements = new SignalementRepository();
        $signalement = $signalements->trouver((int) $id);
        // Un partenaire ne voit que les signalements de son groupe, même en changeant le numéro dans l'URL
        if ($signalement === null || ($compte->estPartenaire() && $signalement->idGroupe !== $compte->idGroupe)) {
            http_response_code(404);
            require RACINE . '/vues/erreurs/404.php';
            return;
        }
        $peutSuivre = in_array($compte->role, Roles::SUIVI, true);
        $this->render('signalements/detail', [
            'signalement' => $signalement,
            'suivis'      => $signalements->suivis($signalement->id, $compte->estPartenaire()),
            'peutSuivre'  => $peutSuivre,
            'statuts'     => StatutSignalement::cases(),
            'employes'    => $peutSuivre ? (new CompteRepository())->employesParRoles(Roles::SUIVI) : [],
        ]);
    }

    public function suivre(string $id): void
    {
        $compte = $this->exigerRole(...Roles::SUIVI);
        $this->verifierCsrf();
        try {
            $statut = StatutSignalement::tryFrom((string) ($_POST['statut'] ?? ''))
                ?? throw new DomainException('Statut invalide.');
            (new SignalementService())->suivre($compte, (int) $id, $statut, (string) ($_POST['commentaire'] ?? ''),
                !empty($_POST['visible']), (string) ($_POST['assigne'] ?? ''));
            $this->flash('succes', 'Suivi enregistré.');
        } catch (DomainException $e) {
            $this->flash('erreur', $e->getMessage());
        }
        $this->redirect('/signalements/' . (int) $id);
    }

    private function afficherFormulaire(array $saisie): void
    {
        $compte = $this->auth->compteCourant();
        $idGroupe = $compte->estPartenaire() ? $compte->idGroupe : null;
        $prets = new PretRepository();
        $versions = new VersionRepository();
        $this->render('signalements/nouveau', [
            'prets'    => array_merge($prets->enCours($idGroupe), $prets->rendus($idGroupe, 20)),
            'versions' => $idGroupe !== null ? $versions->autoriseesPour($idGroupe) : $versions->toutes(),
            'gravites' => Gravite::cases(),
            'saisie'   => $saisie,
        ]);
    }
}
