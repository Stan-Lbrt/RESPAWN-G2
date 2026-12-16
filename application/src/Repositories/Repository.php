<?php
declare(strict_types=1);

namespace Respawn\Repositories;

use PDO;
use Respawn\Core\Database;

/** Base des repositories : seules ces classes parlent à la base. */
abstract class Repository
{
    protected PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::get();
    }
}
