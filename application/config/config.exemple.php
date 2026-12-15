<?php
// A copier en config.php avec les vrais identifiants
// Avec WAMP, MariaDB écoute sur le port 3307 : ajouter ;port=3307 au dsn
return [
    'db' => [
        'dsn'  => 'mysql:host=localhost;dbname=respawn;charset=utf8mb4',
        'user' => 'root',
        'mdp'  => '',
    ],
];
