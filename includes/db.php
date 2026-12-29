<?php
declare(strict_types=1);

/** Connexion PDO (singleton) à la base MySQL. */
function pdo_connect(bool $selectDatabase = true): PDO
{
    global $CONFIG;
    $db = $CONFIG['db'];
    $dsn = sprintf(
        'mysql:host=%s;port=%d;%scharset=%s',
        $db['host'],
        $db['port'],
        $selectDatabase ? 'dbname=' . $db['name'] . ';' : '',
        $db['charset']
    );

    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    // Aligne le fuseau MySQL sur celui de PHP pour que NOW() et date() coïncident.
    $pdo->exec("SET time_zone = '" . date('P') . "'");

    return $pdo;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = pdo_connect(true);
    }
    return $pdo;
}

/** Vérifie la connexion et redirige vers l'installateur si la base est absente. */
function require_db(): PDO
{
    try {
        return db();
    } catch (Throwable $e) {
        if (is_api_request()) {
            json_response(['ok' => false, 'error' => 'Base de données indisponible : ' . $e->getMessage()], 503);
        }
        redirect('install.php?err=' . urlencode($e->getMessage()));
    }
}
