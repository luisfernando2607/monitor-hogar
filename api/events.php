<?php
// ============================================================
// api/events.php — CRUD completo de eventos (AJAX)
// Sistema de Monitoreo Doméstico
// ============================================================
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');
$method = $_SERVER['REQUEST_METHOD'];
$input  = [];

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
}

$action = $input['action'] ?? $_GET['action'] ?? 'list';
$db     = getDB();
$user   = currentUser();

switch ($action) {

    // ---- Listar eventos ----
    case 'list':
        $type      = $_GET['type']   ?? '';
        $status    = $_GET['status'] ?? '';
        $dateFrom  = $_GET['from']   ?? '';
        $dateTo    = $_GET['to']     ?? '';
        $limit     = min((int)($_GET['limit'] ?? 50), 200);

        $where  = ['1=1'];
        $params = [];

        if ($type)     { $where[] = 'e.type = ?';           $params[] = $type; }
        if ($status)   { $where[] = 'e.status = ?';         $params[] = $status; }
        if ($dateFrom) { $where[] = 'e.started_at >= ?';    $params[] = $dateFrom . ' 00:00:00'; }
        if ($dateTo)   { $where[] = 'e.started_at <= ?';    $params[] = $dateTo . ' 23:59:59'; }

        $sql = "
            SELECT
                e.id, e.type, e.description, e.status,
                e.started_at, e.resolved_at, e.duration_min, e.notes,
                u.username,
                TIMESTAMPDIFF(MINUTE, e.started_at, IFNULL(e.resolved_at, NOW())) AS minutes_elapsed
            FROM events e
            JOIN users u ON u.id = e.user_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY e.started_at DESC
            LIMIT {$limit}
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $events = $stmt->fetchAll();

        // Formatear para frontend
        foreach ($events as &$ev) {
            $ev['started_fmt']  = formatDateTime($ev['started_at']);
            $ev['resolved_fmt'] = $ev['resolved_at'] ? formatDateTime($ev['resolved_at']) : null;
            $ev['duration_fmt'] = formatDuration((int)$ev['minutes_elapsed']);
            $ev['ago']          = timeAgo($ev['started_at']);
        }

        echo json_encode(['success' => true, 'data' => $events, 'total' => count($events)]);
        break;

    // ---- Obtener un evento ----
    case 'get':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) { echo json_encode(['success' => false, 'message' => 'ID requerido']); break; }
        $stmt = $db->prepare("SELECT * FROM events WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $event = $stmt->fetch();
        if (!$event) { echo json_encode(['success' => false, 'message' => 'Evento no encontrado']); break; }
        echo json_encode(['success' => true, 'data' => $event]);
        break;

    // ---- Crear evento ----
    case 'create':
        $type        = sanitize($input['type'] ?? '');
        $description = sanitize($input['description'] ?? '');
        $notes       = sanitize($input['notes'] ?? '');

        if (!in_array($type, ['luz', 'internet', 'otro'])) {
            echo json_encode(['success' => false, 'message' => 'Tipo de evento inválido']); break;
        }
        if (empty($description)) {
            echo json_encode(['success' => false, 'message' => 'La descripción es requerida']); break;
        }

        $stmt = $db->prepare("
            INSERT INTO events (user_id, type, description, notes, status, started_at)
            VALUES (?, ?, ?, ?, 'activo', NOW())
        ");
        $stmt->execute([$user['id'], $type, $description, $notes ?: null]);
        $newId = $db->lastInsertId();

        echo json_encode([
            'success' => true,
            'message' => 'Evento registrado correctamente',
            'id'      => $newId
        ]);
        break;

    // ---- Actualizar evento ----
    case 'update':
        $id          = (int)($input['id'] ?? 0);
        $type        = sanitize($input['type'] ?? '');
        $description = sanitize($input['description'] ?? '');
        $notes       = sanitize($input['notes'] ?? '');

        if (!$id) { echo json_encode(['success' => false, 'message' => 'ID requerido']); break; }
        if (empty($description)) {
            echo json_encode(['success' => false, 'message' => 'La descripción es requerida']); break;
        }

        $db->prepare("UPDATE events SET type=?, description=?, notes=? WHERE id=? AND user_id=?")
           ->execute([$type, $description, $notes, $id, $user['id']]);

        echo json_encode(['success' => true, 'message' => 'Evento actualizado']);
        break;

    // ---- Resolver evento ----
    case 'resolve':
        $id = (int)($input['id'] ?? 0);
        if (!$id) { echo json_encode(['success' => false, 'message' => 'ID requerido']); break; }

        // Obtener started_at para calcular duración
        $stmt = $db->prepare("SELECT started_at FROM events WHERE id = ? AND status = 'activo' LIMIT 1");
        $stmt->execute([$id]);
        $event = $stmt->fetch();

        if (!$event) {
            echo json_encode(['success' => false, 'message' => 'Evento no encontrado o ya resuelto']); break;
        }

        $duration = calcDuration($event['started_at']);
        $db->prepare("UPDATE events SET status='resuelto', resolved_at=NOW(), duration_min=? WHERE id=?")
           ->execute([$duration, $id]);

        echo json_encode([
            'success'      => true,
            'message'      => 'Evento marcado como resuelto',
            'duration_min' => $duration,
            'duration_fmt' => formatDuration($duration),
        ]);
        break;

    // ---- Eliminar evento ----
    case 'delete':
        if (!isAdmin()) {
            echo json_encode(['success' => false, 'message' => 'Sin permisos']); break;
        }
        $id = (int)($input['id'] ?? 0);
        if (!$id) { echo json_encode(['success' => false, 'message' => 'ID requerido']); break; }

        $db->prepare("DELETE FROM events WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Evento eliminado']);
        break;

    // ---- Stats para dashboard ----
    case 'stats':
        $byType = $db->query("
            SELECT type, COUNT(*) AS total,
                   SUM(status='activo') AS activos,
                   ROUND(AVG(duration_min),0) AS avg_duration
            FROM events GROUP BY type
        ")->fetchAll();

        $byDay = $db->query("
            SELECT DATE(started_at) AS day, COUNT(*) AS total
            FROM events
            WHERE started_at >= NOW() - INTERVAL 30 DAY
            GROUP BY DATE(started_at)
            ORDER BY day ASC
        ")->fetchAll();

        $recent = $db->query("
            SELECT e.id, e.type, e.description, e.status, e.started_at, u.username
            FROM events e JOIN users u ON u.id = e.user_id
            ORDER BY e.started_at DESC LIMIT 5
        ")->fetchAll();

        foreach ($recent as &$r) {
            $r['ago'] = timeAgo($r['started_at']);
        }

        echo json_encode([
            'success' => true,
            'by_type' => $byType,
            'by_day'  => $byDay,
            'recent'  => $recent,
        ]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acción no válida']);
}
