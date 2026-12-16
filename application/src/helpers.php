<?php
declare(strict_types=1);

/** Échappe une valeur avant de l'afficher dans le HTML (protection XSS). */
function e(mixed $valeur): string
{
    return htmlspecialchars((string) ($valeur ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
