<?php
// ============================================================
// api/devices.php — Dispositivos en red (scan + CRUD)
// Sistema de Monitoreo Doméstico
// ============================================================
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');
$method = $_SERVER['REQUEST_METHOD'];
$input  = $method === 'POST'
    ? (json_decode(file_get_contents('php://input'), true) ?? $_POST)
    : [];

$action = $input['action'] ?? $_GET['action'] ?? 'list';
$db     = getDB();

switch ($action) {

    // ---- Listar dispositivos ----
    case 'list':
        $onlyOnline = ($_GET['online'] ?? '') === '1';
        $sql = "SELECT * FROM devices" . ($onlyOnline ? " WHERE online=1" : "") . " ORDER BY trusted DESC, online DESC, alias ASC, ip ASC";
        $devices = $db->query($sql)->fetchAll();
        foreach ($devices as &$d) {
            $d['last_seen_fmt'] = $d['last_seen'] ? timeAgo($d['last_seen']) : 'Nunca';
            $d['first_seen_fmt'] = formatDateTime($d['first_seen']);
        }
        echo json_encode(['success' => true, 'data' => $devices, 'total' => count($devices)]);
        break;

    // ---- Escanear red ----
    case 'scan':
        if (!isAdmin()) {
            echo json_encode(['success' => false, 'message' => 'Sin permisos']); break;
        }
        $found = scanNetwork();
        if (empty($found)) {
            echo json_encode(['success' => false, 'message' => 'No se encontraron dispositivos. Verifica que nmap o arp-scan estén instalados.']);
            break;
        }
        syncDevices($found);
        echo json_encode([
            'success' => true,
            'message' => count($found) . ' dispositivos encontrados',
            'found'   => $found,
        ]);
        break;

    // ---- Actualizar alias / tipo / trusted ----
    case 'update':
        $id      = (int)($input['id'] ?? 0);
        $alias   = sanitize($input['alias'] ?? '');
        $type    = sanitize($input['type'] ?? 'other');
        $trusted = isset($input['trusted']) ? (int)$input['trusted'] : null;

        if (!$id) { echo json_encode(['success' => false, 'message' => 'ID requerido']); break; }

        $fields = []; $params = [];
        if ($alias)        { $fields[] = 'alias=?';   $params[] = $alias; }
        if ($type)         { $fields[] = 'type=?';    $params[] = $type; }
        if ($trusted !== null) { $fields[] = 'trusted=?'; $params[] = $trusted; }

        if (empty($fields)) {
            echo json_encode(['success' => false, 'message' => 'Nada que actualizar']); break;
        }

        $params[] = $id;
        $db->prepare("UPDATE devices SET " . implode(', ', $fields) . " WHERE id=?")->execute($params);
        echo json_encode(['success' => true, 'message' => 'Dispositivo actualizado']);
        break;

    // ---- Eliminar dispositivo ----
    case 'delete':
        if (!isAdmin()) {
            echo json_encode(['success' => false, 'message' => 'Sin permisos']); break;
        }
        $id = (int)($input['id'] ?? 0);
        $db->prepare("DELETE FROM devices WHERE id=?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Dispositivo eliminado']);
        break;

    // ---- Historial de conexiones de un dispositivo ----
    case 'history':
        $id    = (int)($_GET['id'] ?? 0);
        $limit = min((int)($_GET['limit'] ?? 20), 100);
        if (!$id) { echo json_encode(['success' => false, 'message' => 'ID requerido']); break; }
        $rows = $db->prepare("SELECT event, ip, logged_at FROM device_logs WHERE device_id=? ORDER BY logged_at DESC LIMIT {$limit}");
        $rows->execute([$id]);
        $logs = $rows->fetchAll();
        foreach ($logs as &$l) { $l['logged_fmt'] = formatDateTime($l['logged_at']); }
        echo json_encode(['success' => true, 'data' => $logs]);
        break;

    // ---- Stats para dashboard ----
    case 'stats':
        $online   = $db->query("SELECT COUNT(*) FROM devices WHERE online=1")->fetchColumn();
        $total    = $db->query("SELECT COUNT(*) FROM devices")->fetchColumn();
        $trusted  = $db->query("SELECT COUNT(*) FROM devices WHERE trusted=1")->fetchColumn();
        $unknown  = $db->query("SELECT COUNT(*) FROM devices WHERE trusted=0")->fetchColumn();
        $recent   = $db->query("SELECT id, ip, mac, alias, hostname, vendor, type, online, last_seen FROM devices ORDER BY last_seen DESC LIMIT 8")->fetchAll();
        foreach ($recent as &$r) { $r['last_seen_fmt'] = $r['last_seen'] ? timeAgo($r['last_seen']) : 'Nunca'; }
        echo json_encode([
            'success' => true,
            'online'  => (int)$online,
            'total'   => (int)$total,
            'trusted' => (int)$trusted,
            'unknown' => (int)$unknown,
            'recent'  => $recent,
        ]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acción no válida']);
}
