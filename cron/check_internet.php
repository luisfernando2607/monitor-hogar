<?php
// ============================================================
// cron/check_internet.php — Registrar estado de internet
// Ejecutado por crontab cada 5 minutos
// Crontab: */5 * * * * php /var/www/html/monitor/cron/check_internet.php
// ============================================================

// CLI check
if (PHP_SAPI !== 'cli' && php_uname('s') !== 'Linux') {
    http_response_code(403); exit('Solo ejecución CLI');
}

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$result  = logInternetStatus();
$ts      = date('Y-m-d H:i:s');
$status  = $result['status'];
$latency = $result['latency_ms'] !== false ? $result['latency_ms'] . 'ms' : 'N/A';

echo "[{$ts}] Internet: {$status} | Latencia: {$latency}" . PHP_EOL;

// Si hay corte activo de internet y pasa a online → resolver el evento automáticamente
if ($status === 'online') {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT id, started_at FROM events
        WHERE type='internet' AND status='activo'
        ORDER BY started_at DESC LIMIT 1
    ");
    $stmt->execute();
    $event = $stmt->fetch();

    if ($event) {
        $duration = calcDuration($event['started_at']);
        $db->prepare("UPDATE events SET status='resuelto', resolved_at=NOW(), duration_min=? WHERE id=?")
           ->execute([$duration, $event['id']]);
        echo "[{$ts}] Evento #{$event['id']} resuelto automáticamente. Duración: " . formatDuration($duration) . PHP_EOL;
    }
}
