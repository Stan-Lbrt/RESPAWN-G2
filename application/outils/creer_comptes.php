<?php
declare(strict_types=1);

// Crée un compte pour chaque employé actif qui n'en a pas encore.
// Le rôle dépend du département. Les comptes existants ne sont pas modifiés.
// Utilisation, depuis le dossier de l'application : php outils/creer_comptes.php

if (PHP_SAPI !== 'cli') {
    exit('A lancer en ligne de commande.');
}

$racine = dirname(__DIR__);
require_once $racine . '/src/Core/Database.php';

use Respawn\Core\Database;

const ROLES = [
    'ACC' => 'accueil',
    'DEV' => 'developpeur',
    'TES' => 'testeur',
    'COO' => 'coordination',
];

$config = require $racine . '/config/config.php';
$domaine = $config['ldap']['domaine'] ?? 'respawn.local';
Database::configurer($config['db']);
$pdo = Database::get();

$employes = $pdo->query('
    SELECT e.id_employe, e.identifiant, e.code_departement
    FROM employe e
    LEFT JOIN compte c ON c.id_employe = e.id_employe
    WHERE c.id_compte IS NULL AND e.actif = TRUE
    ORDER BY e.id_employe')->fetchAll();

if (!$employes) {
    exit("Tous les employés ont déjà un compte.\n");
}
echo count($employes) . " employés sans compte.\n";

// Sous Linux, le mot de passe n'est pas affiché pendant la saisie
$masquer = PHP_OS_FAMILY === 'Linux' && stream_isatty(STDIN);
echo 'Mot de passe provisoire (8 caractères minimum) : ';
if ($masquer) {
    shell_exec('stty -echo');
}
$mdp = rtrim((string) fgets(STDIN), "\r\n");
if ($masquer) {
    shell_exec('stty echo');
}
echo "\n";
if (strlen($mdp) < 8) {
    exit("Mot de passe trop court, aucun compte créé.\n");
}

$idRoles = $pdo->query('SELECT libelle, id_role FROM role')->fetchAll(PDO::FETCH_KEY_PAIR);
$ajout = $pdo->prepare('INSERT INTO compte (adresse, mot_de_passe_hash, id_role, id_employe) VALUES (?, ?, ?, ?)');

// Tout ou rien : en cas d'erreur, aucun compte n'est créé
$pdo->beginTransaction();
try {
    foreach ($employes as $e) {
        $role = ROLES[$e['code_departement']] ?? null;
        if ($role === null || !isset($idRoles[$role])) {
            throw new RuntimeException("Pas de rôle prévu pour le département {$e['code_departement']}.");
        }
        $adresse = $e['identifiant'] . '@' . $domaine;
        $ajout->execute([$adresse, password_hash($mdp, PASSWORD_DEFAULT), $idRoles[$role], $e['id_employe']]);
        echo "$adresse ($role)\n";
    }
    $pdo->commit();
} catch (Throwable $erreur) {
    $pdo->rollBack();
    exit("Erreur, aucun compte créé : " . $erreur->getMessage() . "\n");
}
echo count($employes) . " comptes créés.\n";
