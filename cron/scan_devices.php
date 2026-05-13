<?php
// ============================================================
// cron/scan_devices.php — Escanear dispositivos en red
// Crontab: */10 * * * * php /var/www/html/monitor/cron/scan_devices.php
// ============================================================
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Solo CLI'); }

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$ts    = date('Y-m-d H:i:s');
$found = scanNetwork();

if (empty($found)) {
    echo "[{$ts}] scan_devices: Sin resultados (verifica nmap/arp-scan)" . PHP_EOL;
    exit;
}

syncDevices($found);

// Marcar offline los que no respondieron
$db = getDB();
$ips = array_column($found, 'ip');
$placeholders = implode(',', array_fill(0, count($ips), '?'));

$offlineDevices = $db->prepare("SELECT id, ip FROM devices WHERE online=1 AND ip NOT IN ({$placeholders})");
$offlineDevices->execute($ips);
$toOffline = $offlineDevices->fetchAll();

foreach ($toOffline as $dev) {
    $db->prepare("UPDATE devices SET online=0 WHERE id=?")->execute([$dev['id']]);
    logDeviceEvent($dev['id'], 'disconnected', $dev['ip']);
    echo "[{$ts}] Dispositivo desconectado: {$dev['ip']}" . PHP_EOL;
}

echo "[{$ts}] scan_devices: " . count($found) . " encontrados, " . count($toOffline) . " desconectados" . PHP_EOL;
