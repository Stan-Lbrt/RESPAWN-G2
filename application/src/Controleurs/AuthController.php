<?php
declare(strict_types=1);

namespace Respawn\Controleurs;

use Respawn\Core\Controller;

final class AuthController extends Controller
{
    public function formulaire(): void
    {
        if ($this->auth->compteCourant() !== null) {
            $this->redirect('/');
        }
        $this->render('auth/connexion', ['adresse' => '']);
    }

    public function connexion(): void
    {
        $this->verifierCsrf();
        $adresse = trim((string) ($_POST['adresse'] ?? ''));
        $mdp = (string) ($_POST['mdp'] ?? '');

        if ($adresse !== '' && $this->auth->connecter($adresse, $mdp)) {
            $this->redirect('/');
        }
        usleep(300_000); // ralentit les essais de mots de passe en série
        $this->flash('erreur', 'Adresse ou mot de passe incorrect.');
        $this->render('auth/connexion', ['adresse' => $adresse]);
    }

    public function deconnexion(): void
    {
        $this->verifierCsrf();
        $this->auth->deconnecter();
        $this->redirect('/connexion');
    }
}
