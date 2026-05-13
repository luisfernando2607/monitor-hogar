<?php
// ============================================================
// config/config.php — Constantes globales del sistema
// Sistema de Monitoreo Doméstico
// ============================================================
ini_set('display_errors', 1);
   error_reporting(E_ALL);
require_once __DIR__ . '/database.php';

// ---- App ----
define('APP_NAME',     $_ENV['APP_NAME']     ?? 'Monitor Hogar');
define('APP_URL',      $_ENV['APP_URL']      ?? 'http://192.168.100.12:8090/monitor');
define('APP_DEBUG',    ($_ENV['APP_DEBUG']   ?? 'false') === 'true');
define('APP_TIMEZONE', $_ENV['APP_TIMEZONE'] ?? 'America/Guayaquil');
define('APP_VERSION',  '1.0.0');

// ---- Red ----
define('NETWORK_RANGE', $_ENV['NETWORK_RANGE'] ?? '192.168.1.0/24');
define('PING_HOST',     $_ENV['PING_HOST']     ?? '8.8.8.8');
define('PING_TIMEOUT',  2);   // segundos

// ---- Rutas ----
define('BASE_PATH', dirname(__DIR__));
define('LOG_PATH',  BASE_PATH . '/logs');

// ---- Zona horaria ----
date_default_timezone_set(APP_TIMEZONE);

// ---- Sesión ----
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
}

// ---- Errores ----
if (APP_DEBUG) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// ---- Helper rápido ----
function dd($data): void {
    echo '<pre style="background:#1e1e1e;color:#d4d4d4;padding:1rem;border-radius:8px;">';
    print_r($data);
    echo '</pre>';
    exit;
}

// ---- Cámaras A9 V720 ----
define('CAM_SERVER_URL', $_ENV['CAM_SERVER_URL'] ?? 'http://127.0.0.1:8880');
define('MQTT_HOST',      $_ENV['MQTT_HOST']      ?? '127.0.0.1');
define('MQTT_PORT',      (int)($_ENV['MQTT_PORT'] ?? 1883));
