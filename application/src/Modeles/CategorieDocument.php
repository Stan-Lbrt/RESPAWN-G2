<?php
declare(strict_types=1);

namespace Respawn\Modeles;

enum CategorieDocument: string
{
    case Consigne       = 'consigne';
    case NoteCorrection = 'note_correction';
    case DossierInterne = 'dossier_interne';
    case Communication  = 'communication';

    public function libelle(): string
    {
        return match ($this) {
            self::Consigne       => 'Consigne',
            self::NoteCorrection => 'Note de correction',
            self::DossierInterne => 'Dossier interne',
            self::Communication  => 'Communication',
        };
    }

    /** Rôles cochés par défaut dans le formulaire d'ajout. */
    public function rolesParDefaut(): array
    {
        return match ($this) {
            self::Consigne       => Roles::TOUS,
            self::NoteCorrection => Roles::SUIVI,
            self::DossierInterne => Roles::PERSONNEL,
            self::Communication  => Roles::TOUS,
        };
    }
}
