<?php
// ============================================================
// api/network.php — API estado de internet
// Sistema de Monitoreo Doméstico
// ============================================================
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');
$method = $_SERVER['REQUEST_METHOD'];
$action = '';

if ($method === 'GET') {
    $action = $_GET['action'] ?? '';
} elseif ($method === 'POST') {
    $input  = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $action = $input['action'] ?? '';
    requireCsrf($input);
}

$db = getDB();

switch ($action) {

    // ---- Último estado ----
    case 'last_status':
        $row = $db->query("SELECT status, latency_ms, checked_at FROM network_logs ORDER BY checked_at DESC LIMIT 1")->fetch();
        echo json_encode([
            'status'     => $row['status'] ?? 'unknown',
            'latency_ms' => $row['latency_ms'] ?? null,
            'checked_at' => $row ? formatDateTime($row['checked_at']) : null,
        ]);
        break;

    // ---- Ping manual ----
    case 'ping':
        $result = logInternetStatus();
        echo json_encode([
            'success'    => true,
            'status'     => $result['status'],
            'latency_ms' => $result['latency_ms'],
        ]);
        break;

    // ---- Historial timeline (últimas N horas) ----
    case 'timeline':
        $hours = min((int)($_GET['hours'] ?? 24), 168); // máx 7 días
        $rows  = $db->prepare("
            SELECT status, latency_ms, checked_at
            FROM network_logs
            WHERE checked_at >= NOW() - INTERVAL ? HOUR
            ORDER BY checked_at ASC
        ");
        $rows->execute([$hours]);
        echo json_encode(['success' => true, 'data' => $rows->fetchAll()]);
        break;

    // ---- Uptime stats ----
    case 'uptime':
        $hours = min((int)($_GET['hours'] ?? 24), 168);
        $row   = $db->prepare("
            SELECT
                COUNT(*)                                           AS total,
                SUM(status='online')                               AS online_count,
                SUM(status='offline')                              AS offline_count,
                ROUND(SUM(status='online')/COUNT(*)*100, 2)        AS uptime_pct,
                ROUND(AVG(latency_ms), 1)                          AS avg_latency,
                MAX(latency_ms)                                    AS max_latency,
                MIN(latency_ms)                                    AS min_latency
            FROM network_logs
            WHERE checked_at >= NOW() - INTERVAL ? HOUR
        ");
        $row->execute([$hours]);
        echo json_encode(['success' => true, 'data' => $row->fetch()]);
        break;

    // ---- Chart: latencia por hora ----
    case 'chart_latency':
        $hours = min((int)($_GET['hours'] ?? 24), 168);
        $rows  = $db->prepare("
            SELECT
                DATE_FORMAT(checked_at, '%H:%i') AS label,
                latency_ms,
                status,
                checked_at
            FROM network_logs
            WHERE checked_at >= NOW() - INTERVAL ? HOUR
            ORDER BY checked_at ASC
        ");
        $rows->execute([$hours]);
        $data = $rows->fetchAll();
        $labels   = array_column($data, 'label');
        $latency  = array_map(fn($r) => $r['status'] === 'online' ? (int)$r['latency_ms'] : null, $data);
        $statuses = array_column($data, 'status');
        echo json_encode(['success' => true, 'labels' => $labels, 'latency' => $latency, 'statuses' => $statuses]);
        break;

    // ---- Cortes: listar períodos offline ----
    case 'outages':
        $rows = $db->query("
            SELECT checked_at, status
            FROM network_logs
            ORDER BY checked_at DESC
            LIMIT 500
        ")->fetchAll();

        $outages = [];
        $offlineStart = null;
        foreach (array_reverse($rows) as $row) {
            if ($row['status'] === 'offline' && $offlineStart === null) {
                $offlineStart = $row['checked_at'];
            } elseif ($row['status'] === 'online' && $offlineStart !== null) {
                $duration = calcDuration($offlineStart, $row['checked_at']);
                $outages[] = [
                    'started_at'   => formatDateTime($offlineStart),
                    'resolved_at'  => formatDateTime($row['checked_at']),
                    'duration_min' => $duration,
                    'duration_fmt' => formatDuration($duration),
                ];
                $offlineStart = null;
            }
        }
        echo json_encode(['success' => true, 'data' => array_reverse($outages)]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acción no válida']);
}
