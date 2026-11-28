<?php
declare(strict_types=1);

$envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
if (!is_file($envPath)) {
    http_response_code(500);
    exit('Falta el archivo .env. Copia .env.example y configura tus credenciales.');
}

$env = parse_ini_file($envPath, false, INI_SCANNER_TYPED);
if ($env === false) {
    http_response_code(500);
    exit('No se pudo leer el archivo .env.');
}

define('APP_NAME', $env['APP_NAME'] ?? 'SaitBarber');
define('APP_ENV', $env['APP_ENV'] ?? 'local');
define('APP_URL', rtrim($env['APP_URL'] ?? '', '/'));
define('APP_TIMEZONE', $env['APP_TIMEZONE'] ?? 'America/Mexico_City');

define('DB_HOST', $env['DB_HOST'] ?? 'localhost');
define('DB_PORT', (int)($env['DB_PORT'] ?? 3306));
define('DB_NAME', $env['DB_NAME'] ?? 'SaitBarber');
define('DB_USER', $env['DB_USER'] ?? 'root');
define('DB_PASS', $env['DB_PASS'] ?? '');
define('DB_CHARSET', $env['DB_CHARSET'] ?? 'utf8mb4');

define('SESSION_NAME', $env['SESSION_NAME'] ?? 'SAITBARBER_SESS');
define('SESSION_LIFETIME', (int)($env['SESSION_LIFETIME'] ?? 7200));

date_default_timezone_set(APP_TIMEZONE);

if (APP_ENV === 'local') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage/logs/php-error.log');
}