<?php
declare(strict_types=1);

namespace Respawn\Controleurs;

use DomainException;
use Respawn\Core\Controller;
use Respawn\Modeles\CategorieDocument;
use Respawn\Modeles\Roles;
use Respawn\Repositories\DocumentRepository;
use Respawn\Repositories\VersionRepository;
use Respawn\Services\DocumentService;

final class DocumentController extends Controller
{
    /** Chacun ne voit que les documents ouverts à son rôle (table acces_document). */
    public function liste(): void
    {
        $compte = $this->exigerRole(...Roles::TOUS);
        $peutAjouter = in_array($compte->role, Roles::PERSONNEL, true);
        $this->render('documents/liste', [
            'documents'   => (new DocumentRepository())->accessibles($compte->role, $compte->estPartenaire() ? $compte->idGroupe : null),
            'peutAjouter' => $peutAjouter,
            'categories'  => CategorieDocument::cases(),
            'versions'    => $peutAjouter ? (new VersionRepository())->toutes() : [],
            'roles'       => Roles::TOUS,
        ]);
    }

    public function telecharger(string $id): void
    {
        $compte = $this->exigerRole(...Roles::TOUS);
        $document = (new DocumentRepository())->trouverAccessible(
            (int) $id, $compte->role, $compte->estPartenaire() ? $compte->idGroupe : null
        );
        if ($document === null) {
            http_response_code(404);
            require RACINE . '/vues/erreurs/404.php';
            return;
        }
        $chemin = (new DocumentService())->cheminFichier($document);
        if ($chemin === null) {
            $this->flash('alerte', "Le fichier de « {$document['titre']} » n'a pas encore été déposé sur le serveur.");
            $this->redirect('/documents');
        }
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($chemin) . '"');
        header('Content-Length: ' . filesize($chemin));
        header('X-Content-Type-Options: nosniff');
        readfile($chemin);
    }

    public function ajouter(): void
    {
        $compte = $this->exigerRole(...Roles::PERSONNEL);
        $this->verifierCsrf();
        try {
            $categorie = CategorieDocument::tryFrom((string) ($_POST['categorie'] ?? ''))
                ?? throw new DomainException('Choisissez une catégorie.');
            if ($compte->idEmploye === null) {
                throw new DomainException('Seul un employé peut déposer un document.');
            }
            $idVersion = (int) ($_POST['id_version'] ?? 0);
            (new DocumentService())->ajouter(
                (string) ($_POST['titre'] ?? ''), $categorie, $idVersion ?: null, $_FILES['fichier'] ?? [],
                array_map('strval', (array) ($_POST['roles'] ?? [])), $compte->idEmploye
            );
            $this->flash('succes', 'Document ajouté.');
        } catch (DomainException $e) {
            $this->flash('erreur', $e->getMessage());
        }
        $this->redirect('/documents');
    }
}
