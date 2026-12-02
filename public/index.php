<?php

define('BASE_PATH', dirname(__DIR__));

// Los errores nunca se muestran al cliente (rutas y SQL); van al log del servidor.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once BASE_PATH . '/vendor/autoload.php';

use App\Core\Router;

// Cargar variables de entorno
$dotenv = Dotenv\Dotenv::createImmutable(BASE_PATH);
$dotenv->load();

// Constantes globales
define('BASE_URL', rtrim($_ENV['APP_URL'], '/'));
define('APP_VERSION', $_ENV['APP_VERSION'] ?? '1.0.0');
define('APP_NAME', ($_ENV['APP_NAME'] ?? '') !== '' ? $_ENV['APP_NAME'] : 'Sistema de Ventas');
define('APP_CURRENCY_SYMBOL', $_ENV['APP_CURRENCY_SYMBOL'] ?? 'Bs.');

// Zona horaria
date_default_timezone_set($_ENV['APP_TIMEZONE']);

// Una excepción sin capturar no debe depender de display_errors: se registra y se responde la página 500.
set_exception_handler(static function (Throwable $e): void {
    error_log('Excepción no capturada: ' . $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    require BASE_PATH . '/views/errors/500.php';
});

// Cabeceras de seguridad (defensa en profundidad)
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
App\Helpers\SecurityHeaders::send();

// Variables backward-compat para vistas y controladores
try {
    $pdo = App\Core\Database::getInstance()->getConnection();
} catch (RuntimeException $e) {
    http_response_code(500);
    require BASE_PATH . '/views/errors/500.php';
    exit;
}
$URL = BASE_URL;
$Año = date('Y');
$fechaHora = date("Y-m-d H:i:s");

/** @var Router $router */
$router = require_once BASE_PATH . '/routes/web.php';

// Extraer URI relativa (sin el basePath del proyecto)
$basePath = rtrim(parse_url($_ENV['APP_URL'], PHP_URL_PATH), '/');
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = '/' . ltrim(substr($uri, strlen($basePath)), '/');

$router->dispatch($_SERVER['REQUEST_METHOD'], $uri);
