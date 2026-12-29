<?php
declare(strict_types=1);

/**
 * Configuration de l'application.
 * Les variables d'environnement (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS)
 * permettent de surcharger ces valeurs sans modifier ce fichier.
 */
return [
    'db' => [
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'port'    => (int) (getenv('DB_PORT') ?: 3306),
        'name'    => getenv('DB_NAME') ?: 'univ_manager',
        'user'    => getenv('DB_USER') ?: 'root',
        'pass'    => getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name'       => 'UnivManager',
        'university' => 'Université des Sciences & Technologies',
        'base_url'   => '', // Ex. '/univmanager' si installé dans un sous-dossier
        'timezone'   => 'Europe/Paris',
        'debug'      => false,
    ],
];
