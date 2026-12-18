<?php
declare(strict_types=1);

use Respawn\Core\Csrf;

/** Échappe une valeur avant de l'afficher dans le HTML (protection XSS). */
function e(mixed $valeur): string
{
    return htmlspecialchars((string) ($valeur ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Champ caché à mettre dans chaque formulaire POST. */
function champCsrf(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::jeton()) . '">';
}

/** Formate une date SQL (2026-12-15 ou 2026-12-15 10:00:00) en 15/12/2026. */
function dateFr(?string $date, bool $avecHeure = false): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $d = new DateTimeImmutable($date);
    return $d->format($avecHeure ? 'd/m/Y H:i' : 'd/m/Y');
}
