<?php
declare(strict_types=1);

namespace Respawn\Controleurs;

use DomainException;
use Respawn\Core\Controller;
use Respawn\Modeles\EtatKit;
use Respawn\Modeles\Roles;
use Respawn\Repositories\GroupeRepository;
use Respawn\Repositories\KitRepository;
use Respawn\Repositories\PretRepository;
use Respawn\Services\PretService;

final class PretController extends Controller
{
    /** Personnel : tous les prêts. Partenaire : seulement ceux de son groupe. */
    public function liste(): void
    {
        $compte = $this->exigerRole(...Roles::TOUS);
        $idGroupe = $compte->estPartenaire() ? $compte->idGroupe : null;
        $prets = new PretRepository();
        $this->render('prets/liste', [
            'enCours'     => $prets->enCours($idGroupe),
            'rendus'      => $prets->rendus($idGroupe),
            'peutGerer'   => in_array($compte->role, Roles::ACCUEIL, true),
        ]);
    }

    public function nouveau(): void
    {
        $this->exigerRole(...Roles::ACCUEIL);
        $this->afficherFormulaireNouveau([
            'id_kit'             => (string) ($_GET['kit'] ?? ''),
            'id_groupe'          => '',
            'date_retour_prevue' => date('Y-m-d', strtotime('+14 days')),
            'etat_depart'        => EtatKit::Bon->value,
        ]);
    }

    public function creer(): void
    {
        $compte = $this->exigerRole(...Roles::ACCUEIL);
        $this->verifierCsrf();
        $saisie = [
            'id_kit'             => trim((string) ($_POST['id_kit'] ?? '')),
            'id_groupe'          => (string) ($_POST['id_groupe'] ?? ''),
            'date_retour_prevue' => (string) ($_POST['date_retour_prevue'] ?? ''),
            'etat_depart'        => (string) ($_POST['etat_depart'] ?? ''),
        ];
        try {
            $etat = EtatKit::tryFrom($saisie['etat_depart']) ?? throw new DomainException('État de départ invalide.');
            if ($compte->idEmploye === null) {
                throw new DomainException('Seul un employé peut enregistrer un prêt.');
            }
            $id = (new PretService())->sortirKit(
                $saisie['id_kit'], (int) $saisie['id_groupe'], $saisie['date_retour_prevue'], $etat, $compte->idEmploye
            );
            $this->flash('succes', "Prêt n°$id enregistré : le kit {$saisie['id_kit']} est sorti.");
            $this->redirect('/prets');
        } catch (DomainException $e) {
            $this->flash('erreur', $e->getMessage());
            $this->afficherFormulaireNouveau($saisie);
        }
    }

    public function formulaireRetour(string $id): void
    {
        $this->exigerRole(...Roles::ACCUEIL);
        $this->afficherFormulaireRetour((int) $id);
    }

    public function retour(string $id): void
    {
        $compte = $this->exigerRole(...Roles::ACCUEIL);
        $this->verifierCsrf();
        try {
            $etat = EtatKit::tryFrom((string) ($_POST['etat_retour'] ?? ''))
                ?? throw new DomainException('Indiquez l\'état du kit au retour.');
            if ($compte->idEmploye === null) {
                throw new DomainException('Seul un employé peut enregistrer un retour.');
            }
            $complet = (new PretService())->retournerKit(
                (int) $id,
                $etat,
                $_POST['remarque'] ?? null,
                array_map('intval', (array) ($_POST['quantite'] ?? [])),
                array_map('strval', (array) ($_POST['etat'] ?? [])),
                $compte->idEmploye
            );
            $this->flash($complet ? 'succes' : 'alerte', $complet
                ? 'Retour enregistré : le kit est complet et de nouveau disponible.'
                : 'Retour enregistré : le kit est incomplet ou défectueux, il passe en contrôle. '
                  . 'Une fois recomplété ou réparé, remettez-le en service depuis sa fiche (menu Kits).');
            $this->redirect('/prets');
        } catch (DomainException $e) {
            $this->flash('erreur', $e->getMessage());
            $this->afficherFormulaireRetour((int) $id);
        }
    }

    private function afficherFormulaireNouveau(array $saisie): void
    {
        $this->render('prets/nouveau', [
            'kits'    => (new KitRepository())->disponibles(),
            'groupes' => (new GroupeRepository())->tous(),
            'etats'   => EtatKit::cases(),
            'saisie'  => $saisie,
        ]);
    }

    private function afficherFormulaireRetour(int $id): void
    {
        $pret = (new PretRepository())->trouver($id);
        if ($pret === null || !$pret->estEnCours()) {
            $this->flash('erreur', 'Ce prêt n\'existe pas ou a déjà été rendu.');
            $this->redirect('/prets');
        }
        $this->render('prets/retour', [
            'pret'        => $pret,
            'composition' => (new KitRepository())->composition($pret->idKit),
            'etats'       => EtatKit::cases(),
        ]);
    }
}
