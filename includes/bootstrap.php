<?php
declare(strict_types=1);

$CONFIG = require __DIR__ . '/../config/config.php';
date_default_timezone_set($CONFIG['app']['timezone'] ?? 'UTC');

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

start_session();

// En production, on n'affiche pas les erreurs PHP à l'écran.
ini_set('display_errors', $CONFIG['app']['debug'] ? '1' : '0');
error_reporting(E_ALL);
