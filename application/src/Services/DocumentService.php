<?php
declare(strict_types=1);

namespace Respawn\Services;

use DomainException;
use Respawn\Modeles\CategorieDocument;
use Respawn\Modeles\Roles;
use Respawn\Repositories\DocumentRepository;
use Respawn\Repositories\VersionRepository;

/**
 * Dépôt des documents. Les fichiers sont rangés dans stockage/documents, hors du dossier public :
 * on ne peut les télécharger qu'en passant par l'application, qui vérifie les droits.
 */
final class DocumentService
{
    public const DOSSIER = RACINE . '/stockage/documents';
    private const EXTENSIONS = ['pdf', 'md', 'txt', 'docx', 'odt', 'xlsx', 'png', 'jpg', 'jpeg', 'zip'];
    private const TAILLE_MAX = 10 * 1024 * 1024;   // 10 Mo

    public function __construct(
        private DocumentRepository $documents = new DocumentRepository(),
        private VersionRepository $versions = new VersionRepository(),
    ) {
    }

    /**
     * @param array    $fichier entrée de $_FILES
     * @param string[] $roles   rôles cochés ; aucun = droits par défaut de la catégorie
     */
    public function ajouter(string $titre, CategorieDocument $categorie, ?int $idVersion, array $fichier,
                            array $roles, string $idEmploye): int
    {
        $titre = trim($titre);
        if ($titre === '') {
            throw new DomainException('Donnez un titre au document.');
        }
        if ($idVersion !== null && $this->versions->trouver($idVersion) === null) {
            throw new DomainException('Version inconnue.');
        }
        $roles = array_values(array_intersect($roles, Roles::TOUS));
        if ($roles === []) {
            $roles = $categorie->rolesParDefaut();
        }

        $erreur = $fichier['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($erreur === UPLOAD_ERR_INI_SIZE || $erreur === UPLOAD_ERR_FORM_SIZE) {
            throw new DomainException('Le fichier est trop lourd.');
        }
        if ($erreur !== UPLOAD_ERR_OK || !is_uploaded_file($fichier['tmp_name'])) {
            throw new DomainException('Choisissez un fichier à envoyer.');
        }
        if ($fichier['size'] > self::TAILLE_MAX) {
            throw new DomainException('Le fichier dépasse 10 Mo.');
        }
        $extension = strtolower(pathinfo((string) $fichier['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, self::EXTENSIONS, true)) {
            throw new DomainException('Type de fichier refusé. Acceptés : ' . implode(', ', self::EXTENSIONS) . '.');
        }

        // Nom choisi par l'application (jamais celui envoyé), pour éviter les collisions et les chemins piégés
        $nom = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
        if (!is_dir(self::DOSSIER) || !is_writable(self::DOSSIER)
            || !move_uploaded_file($fichier['tmp_name'], self::DOSSIER . '/' . $nom)) {
            throw new DomainException('Le serveur ne peut pas enregistrer le fichier (dossier stockage/documents).');
        }
        return $this->documents->inserer(mb_substr($titre, 0, 150), $categorie, $nom, $idVersion, $idEmploye, $roles);
    }

    /** Chemin du fichier sur le disque, ou null s'il n'a pas (encore) été déposé. */
    public function cheminFichier(array $document): ?string
    {
        $chemin = realpath(self::DOSSIER . '/' . $document['chemin_fichier']);
        $dossier = realpath(self::DOSSIER);
        if ($chemin === false || $dossier === false || !str_starts_with($chemin, $dossier . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return is_file($chemin) ? $chemin : null;
    }
}
