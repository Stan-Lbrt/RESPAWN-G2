<?php

return [
    'db' => [
        'dsn'  => 'mysql:host=localhost;dbname=respawn;charset=utf8mb4',
        'user' => 'root',
        'mdp'  => '',
    ],
    'ldap' => [
        'actif'   => false,
        'serveur' => 'ldaps://srv-ad.respawn.local',
        'domaine' => 'respawn.local',
    ],
];
