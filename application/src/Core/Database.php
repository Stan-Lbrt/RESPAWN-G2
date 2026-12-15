<?php
declare(strict_types=1);

namespace Respawn\Core;

use PDO;

/** Connexion PDO unique, créée à la première utilisation. */
final class Database
{
    private static ?PDO $instance = null;
    private static array $config = [];

    public static function configurer(array $config): void
    {
        self::$config = $config;
    }

    public static function get(): PDO
    {
        if (self::$instance === null) {
            self::$instance = new PDO(self::$config['dsn'], self::$config['user'], self::$config['mdp'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$instance;
    }
}
