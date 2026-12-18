<?php
declare(strict_types=1);

namespace Respawn\Controleurs;

use DomainException;
use Respawn\Core\Controller;
use Respawn\Modeles\Roles;
use Respawn\Repositories\KitRepository;
use Respawn\Repositories\PretRepository;
use Respawn\Repositories\VersionRepository;
use Respawn\Services\KitService;
use Respawn\Services\VersionService;

final class KitController extends Controller
{
    public function liste(): void
    {
        $this->exigerRole(...Roles::PERSONNEL);
        $this->render('kits/liste', ['kits' => (new KitRepository())->tous()]);
    }

    public function detail(string $id): void
    {
        $this->exigerRole(...Roles::PERSONNEL);
        $kits = new KitRepository();
        $kit = $kits->trouver($id);
        if ($kit === null) {
            http_response_code(404);
            require RACINE . '/vues/erreurs/404.php';
            return;
        }
        $prets = new PretRepository();
        $dernierRendu = $kit->attendRemiseEnService() ? $prets->dernierRendu($id) : null;
        $this->render('kits/detail', [
            'kit'          => $kit,
            'composition'  => $kits->composition($id),
            'prets'        => $prets->parKit($id),
            'dernierRendu' => $dernierRendu,
            'problemes'    => $dernierRendu !== null ? $prets->problemesControle($dernierRendu->id) : [],
            'versions'     => (new VersionRepository())->toutes(),
        ]);
    }

    /** Kit recomplété ou réparé : il redevient disponible pour un prêt. */
    public function remettreEnService(string $id): void
    {
        $this->exigerRole(...Roles::ACCUEIL);
        $this->verifierCsrf();
        try {
            $kit = (new KitService())->remettreEnService(
                $id,
                array_map('intval', (array) ($_POST['remplace'] ?? [])),
                !empty($_POST['verifie'])
            );
            $message = "Le kit $id est de nouveau disponible.";
            if ($kit->idVersionInstallee === null) {
                $message .= ' Aucune version n\'est installée : il faudra en installer une avant de le prêter.';
            }
            $this->flash('succes', $message);
        } catch (DomainException $e) {
            $this->flash('erreur', $e->getMessage());
        }
        $this->redirect('/kits/' . rawurlencode($id));
    }

    /** Un développeur ou un testeur installe une autre version sur un kit qui n'est pas en prêt. */
    public function installerVersion(string $id): void
    {
        $this->exigerRole(...Roles::SUIVI);
        $this->verifierCsrf();
        try {
            (new VersionService())->installerSurKit($id, (int) ($_POST['id_version'] ?? 0));
            $this->flash('succes', "Version installée sur le kit $id.");
        } catch (DomainException $e) {
            $this->flash('erreur', $e->getMessage());
        }
        $this->redirect('/kits/' . rawurlencode($id));
    }
}
