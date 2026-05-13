<?php
// ============================================================
// api/stats.php — Estadísticas globales para Chart.js
// Sistema de Monitoreo Doméstico
// ============================================================
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');
$action = $_GET['action'] ?? 'summary';
$db     = getDB();

switch ($action) {

    // ---- Resumen general para dashboard ----
    case 'summary':
        echo json_encode(['success' => true, 'data' => getDashboardStats()]);
        break;

    // ---- Eventos por día (últimos 30 días) ----
    case 'events_by_day':
        $rows = $db->query("
            SELECT
                DATE(started_at) AS day,
                COUNT(*) AS total,
                SUM(type='luz') AS luz,
                SUM(type='internet') AS internet,
                SUM(type='otro') AS otro
            FROM events
            WHERE started_at >= NOW() - INTERVAL 30 DAY
            GROUP BY DATE(started_at)
            ORDER BY day ASC
        ")->fetchAll();
        $labels   = array_column($rows, 'day');
        $luz      = array_column($rows, 'luz');
        $internet = array_column($rows, 'internet');
        $otro     = array_column($rows, 'otro');
        echo json_encode(compact('labels','luz','internet','otro'));
        break;

    // ---- Eventos por tipo (dona) ----
    case 'events_by_type':
        $rows = $db->query("SELECT type, COUNT(*) AS total FROM events GROUP BY type")->fetchAll();
        $labels = array_column($rows, 'type');
        $values = array_map('intval', array_column($rows, 'total'));
        echo json_encode(compact('labels','values'));
        break;

    // ---- Uptime últimas 24h (barra) ----
    case 'uptime_24h':
        $row = $db->query("
            SELECT
                ROUND(SUM(status='online')/COUNT(*)*100,1) AS uptime_pct,
                ROUND(SUM(status='offline')/COUNT(*)*100,1) AS downtime_pct,
                ROUND(AVG(latency_ms),0) AS avg_latency
            FROM network_logs
            WHERE checked_at >= NOW() - INTERVAL 24 HOUR
        ")->fetch();
        echo json_encode(['success' => true, 'data' => $row]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acción no válida']);
}
