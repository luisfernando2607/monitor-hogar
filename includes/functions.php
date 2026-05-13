<?php
// ============================================================
// includes/functions.php — Funciones helper del sistema
// Sistema de Monitoreo Doméstico
// ============================================================

// ============================================================
// � RED — Ping e Internet
// ============================================================

/**
 * Hace ping a un host y retorna latencia en ms o false si falla
 */
function pingHost(string $host = PING_HOST, int $timeout = PING_TIMEOUT): int|false {
    $start = microtime(true);
    $socket = @fsockopen($host, 53, $errno, $errstr, $timeout);
    if ($socket) {
        fclose($socket);
        return (int)(( microtime(true) - $start ) * 1000);
    }
    // Fallback: ping por exec
    $output = null;
    exec("ping -c 1 -W {$timeout} " . escapeshellarg($host) . " 2>/dev/null", $output, $code);
    if ($code === 0) {
        foreach ($output as $line) {
            if (preg_match('/time[=<]([\d.]+)\s*ms/i', $line, $m)) {
                return (int)$m[1];
            }
        }
        return 1;
    }
    return false;
}

/**
 * Registra el estado de internet en network_logs
 */
function logInternetStatus(): array {
    $latency = pingHost();
    $status  = ($latency !== false) ? 'online' : 'offline';
    $db      = getDB();
    $db->prepare("INSERT INTO network_logs (status, latency_ms, target_host) VALUES (?, ?, ?)")
       ->execute([$status, ($latency ?: null), PING_HOST]);
    return ['status' => $status, 'latency_ms' => $latency];
}

// ============================================================
// �️ DISPOSITIVOS — nmap / arp-scan
// ============================================================

/**
 * Escanea la red local y retorna array de dispositivos encontrados
 */
function scanNetwork(string $range = NETWORK_RANGE): array {
    $devices = [];

    // Intentar arp-scan primero (más rápido)
    $output = [];
    exec("sudo arp-scan --localnet 2>/dev/null", $output, $code);

    if ($code === 0 && count($output) > 2) {
        foreach ($output as $line) {
            if (preg_match('/^([\d.]+)\s+([\w:]{17})\s+(.*)$/', trim($line), $m)) {
                $devices[] = [
                    'ip'       => $m[1],
                    'mac'      => strtoupper($m[2]),
                    'vendor'   => trim($m[3]),
                    'hostname' => gethostbyaddr($m[1]) ?: null,
                ];
            }
        }
        return $devices;
    }

    // Fallback: nmap ping scan
    $output = [];
    exec("sudo nmap -sn " . escapeshellarg($range) . " 2>/dev/null", $output, $code);

    $currentDevice = [];
    foreach ($output as $line) {
        if (preg_match('/Nmap scan report for (.+)\s+\(([\d.]+)\)/', $line, $m)) {
            $currentDevice = ['hostname' => $m[1], 'ip' => $m[2], 'mac' => null, 'vendor' => null];
        } elseif (preg_match('/Nmap scan report for ([\d.]+)/', $line, $m)) {
            $currentDevice = ['hostname' => null, 'ip' => $m[1], 'mac' => null, 'vendor' => null];
        } elseif (preg_match('/MAC Address: ([\w:]{17})\s*\((.+)\)/', $line, $m) && $currentDevice) {
            $currentDevice['mac']    = strtoupper($m[1]);
            $currentDevice['vendor'] = $m[2];
            $devices[] = $currentDevice;
            $currentDevice = [];
        }
    }
    return $devices;
}

/**
 * Sincroniza dispositivos escaneados con la BD
 */
function syncDevices(array $scanned): void {
    $db = getDB();

    // Marcar todos offline antes de actualizar
    $db->exec("UPDATE devices SET online = 0");

    foreach ($scanned as $dev) {
        if (empty($dev['ip'])) continue;

        // Buscar por MAC o IP
        $stmt = $db->prepare("SELECT id FROM devices WHERE mac = ? OR ip = ? LIMIT 1");
        $stmt->execute([$dev['mac'] ?? null, $dev['ip']]);
        $existing = $stmt->fetch();

        if ($existing) {
            // CORRECCIÓN: se eliminó la línea buggy:
            // $prev = $db->prepare("SELECT online FROM devices WHERE id=?")->execute([$existing['id']]);
            // ->execute() devuelve bool, no un PDOStatement consultable.
            // Esa línea emitía un warning de PHP que se colaba en la respuesta JSON
            // produciendo una "v" (u otro carácter) antes del "{" y rompiendo el parseo.
            $db->prepare("UPDATE devices SET ip=?, mac=?, hostname=?, vendor=?, online=1, last_seen=NOW() WHERE id=?")
               ->execute([$dev['ip'], $dev['mac'], $dev['hostname'], $dev['vendor'], $existing['id']]);
            logDeviceEvent($existing['id'], 'connected', $dev['ip']);
        } else {
            $db->prepare("INSERT INTO devices (ip, mac, hostname, vendor, online, last_seen) VALUES (?,?,?,?,1,NOW())")
               ->execute([$dev['ip'], $dev['mac'], $dev['hostname'], $dev['vendor']]);
            $newId = $db->lastInsertId();
            logDeviceEvent($newId, 'connected', $dev['ip']);
        }
    }
}

/**
 * Registra evento de dispositivo (connected/disconnected)
 */
function logDeviceEvent(int $deviceId, string $event, string $ip): void {
    $db = getDB();
    // Evitar duplicados en menos de 5 minutos
    $stmt = $db->prepare("SELECT id FROM device_logs WHERE device_id=? AND event=? AND logged_at > NOW() - INTERVAL 5 MINUTE");
    $stmt->execute([$deviceId, $event]);
    if (!$stmt->fetch()) {
        $db->prepare("INSERT INTO device_logs (device_id, event, ip) VALUES (?,?,?)")
           ->execute([$deviceId, $event, $ip]);
    }
}

// ============================================================
// ⏱️ TIEMPO — Duración y formato
// ============================================================

/**
 * Calcula duración en minutos entre dos fechas
 */
function calcDuration(string $start, ?string $end = null): int {
    $startTime = new DateTime($start);
    $endTime   = $end ? new DateTime($end) : new DateTime();
    return (int)($startTime->diff($endTime)->days * 1440
               + $startTime->diff($endTime)->h * 60
               + $startTime->diff($endTime)->i);
}

/**
 * Formatea minutos en texto legible: "2h 30m"
 */
function formatDuration(int $minutes): string {
    if ($minutes < 1)   return 'Menos de 1 min';
    if ($minutes < 60)  return "{$minutes} min";
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return $m > 0 ? "{$h}h {$m}m" : "{$h}h";
}

/**
 * Fecha/hora en formato local amigable
 */
function formatDateTime(string $datetime): string {
    return (new DateTime($datetime))->format('d/m/Y H:i');
}

/**
 * "Hace X minutos / horas / días"
 */
function timeAgo(string $datetime): string {
    $diff = (new DateTime())->diff(new DateTime($datetime));
    if ($diff->days > 0)  return "hace {$diff->days} día" . ($diff->days > 1 ? 's' : '');
    if ($diff->h > 0)     return "hace {$diff->h} hora" . ($diff->h > 1 ? 's' : '');
    if ($diff->i > 0)     return "hace {$diff->i} min";
    return 'ahora mismo';
}

// ============================================================
// � SEGURIDAD — Helpers
// ============================================================

function sanitize(mixed $value): string {
    return htmlspecialchars(strip_tags(trim((string)$value)), ENT_QUOTES, 'UTF-8');
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    // Limpiar cualquier output previo que pueda corromper el JSON
    if (ob_get_level()) ob_clean();
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function requireCsrf(): void {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $token = $input['_csrf_token'] ?? '';
    if (!verifyCsrf($token)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Token CSRF inválido']);
        exit;
    }
}

// ============================================================
// � ESTADÍSTICAS — Dashboard
// ============================================================

function getDashboardStats(): array {
    $db = getDB();

    $totalEvents   = $db->query("SELECT COUNT(*) FROM events")->fetchColumn();
    $activeEvents  = $db->query("SELECT COUNT(*) FROM events WHERE status='activo'")->fetchColumn();
    $devicesOnline = $db->query("SELECT COUNT(*) FROM devices WHERE online=1")->fetchColumn();
    $devicesTotal  = $db->query("SELECT COUNT(*) FROM devices")->fetchColumn();

    // Uptime últimas 24h
    $uptime = $db->query("
        SELECT
            ROUND(SUM(status='online') / COUNT(*) * 100, 1) AS uptime_pct,
            ROUND(AVG(latency_ms), 0) AS avg_latency
        FROM network_logs
        WHERE checked_at >= NOW() - INTERVAL 24 HOUR
    ")->fetch();

    // Último estado de internet
    $lastLog = $db->query("SELECT status, latency_ms, checked_at FROM network_logs ORDER BY checked_at DESC LIMIT 1")->fetch();

    // Eventos por tipo
    $byType = $db->query("
        SELECT type, COUNT(*) AS total
        FROM events
        GROUP BY type
    ")->fetchAll();

    return [
        'total_events'   => (int)$totalEvents,
        'active_events'  => (int)$activeEvents,
        'devices_online' => (int)$devicesOnline,
        'devices_total'  => (int)$devicesTotal,
        'uptime_pct'     => $uptime['uptime_pct'] ?? 0,
        'avg_latency'    => $uptime['avg_latency'] ?? 0,
        'internet_status'=> $lastLog['status'] ?? 'unknown',
        'last_checked'   => $lastLog ? timeAgo($lastLog['checked_at']) : 'N/A',
        'events_by_type' => $byType,
    ];
}
