<?php
// ============================================================
// api/users.php — API REST de usuarios
// Sistema de Monitoreo Doméstico
// ============================================================
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

requireAdmin(); // Solo admins pueden gestionar usuarios

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$action = '';

if ($method === 'GET') {
    $action = $_GET['action'] ?? '';
} else {
    $body   = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $action = $body['action'] ?? '';
}

// ============================================================
// GET — Listar todos
// ============================================================
if ($method === 'GET' && $action === 'list') {
    $stmt = $db->query("
        SELECT
            id, username, email, role, active,
            DATE_FORMAT(last_login,  '%d/%m/%Y %H:%i') AS last_login_fmt,
            DATE_FORMAT(created_at,  '%d/%m/%Y %H:%i') AS created_fmt,
            DATE_FORMAT(updated_at,  '%d/%m/%Y %H:%i') AS updated_fmt
        FROM users
        ORDER BY created_at DESC
    ");
    jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
}

// ============================================================
// GET — Obtener uno
// ============================================================
if ($method === 'GET' && $action === 'get') {
    $id   = (int)($_GET['id'] ?? 0);
    $stmt = $db->prepare("
        SELECT
            id, username, email, role, active,
            DATE_FORMAT(last_login,  '%d/%m/%Y %H:%i') AS last_login_fmt,
            DATE_FORMAT(created_at,  '%d/%m/%Y %H:%i') AS created_fmt,
            DATE_FORMAT(updated_at,  '%d/%m/%Y %H:%i') AS updated_fmt
        FROM users WHERE id = ? LIMIT 1
    ");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user) jsonResponse(['success' => false, 'message' => 'Usuario no encontrado'], 404);
    jsonResponse(['success' => true, 'data' => $user]);
}

// ============================================================
// POST — Crear usuario
// ============================================================
if ($method === 'POST' && $action === 'create') {
    $username = trim($body['username'] ?? '');
    $email    = trim($body['email']    ?? '');
    $password = $body['password']      ?? '';
    $role     = $body['role']          ?? 'viewer';
    $active   = (int)($body['active']  ?? 1);

    // Validaciones
    if (!$username || !$email || !$password) {
        jsonResponse(['success' => false, 'message' => 'Username, email y contraseña son obligatorios'], 400);
    }
    if (strlen($password) < 6) {
        jsonResponse(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres'], 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'message' => 'Email inválido'], 400);
    }
    if (!in_array($role, ['admin', 'viewer'])) {
        jsonResponse(['success' => false, 'message' => 'Rol inválido'], 400);
    }

    // Verificar duplicados
    $check = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
    $check->execute([$username, $email]);
    if ($dup = $check->fetch()) {
        // Averiguar cuál duplica
        $dupUser  = $db->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $dupUser->execute([$username]);
        if ($dupUser->fetch()) {
            jsonResponse(['success' => false, 'message' => 'El nombre de usuario ya existe'], 409);
        }
        jsonResponse(['success' => false, 'message' => 'El email ya está registrado'], 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("
        INSERT INTO users (username, email, password, role, active)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$username, $email, $hash, $role, $active]);

    jsonResponse(['success' => true, 'id' => $db->lastInsertId(), 'message' => 'Usuario creado']);
}

// ============================================================
// POST — Actualizar usuario
// ============================================================
if ($method === 'POST' && $action === 'update') {
    $id       = (int)($body['id']       ?? 0);
    $username = trim($body['username']  ?? '');
    $email    = trim($body['email']     ?? '');
    $password = $body['password']       ?? '';
    $role     = $body['role']           ?? 'viewer';
    $active   = (int)($body['active']   ?? 1);

    if (!$id || !$username || !$email) {
        jsonResponse(['success' => false, 'message' => 'Datos incompletos'], 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'message' => 'Email inválido'], 400);
    }
    if (!in_array($role, ['admin', 'viewer'])) {
        jsonResponse(['success' => false, 'message' => 'Rol inválido'], 400);
    }
    if ($password && strlen($password) < 6) {
        jsonResponse(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres'], 400);
    }

    // Verificar duplicados excluyendo al mismo usuario
    $check = $db->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ? LIMIT 1");
    $check->execute([$username, $email, $id]);
    if ($dup = $check->fetch()) {
        $dupUser = $db->prepare("SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1");
        $dupUser->execute([$username, $id]);
        if ($dupUser->fetch()) {
            jsonResponse(['success' => false, 'message' => 'El nombre de usuario ya existe'], 409);
        }
        jsonResponse(['success' => false, 'message' => 'El email ya está registrado'], 409);
    }

    if ($password) {
        // Actualizar con nueva contraseña
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("
            UPDATE users SET username=?, email=?, password=?, role=?, active=?
            WHERE id=?
        ");
        $stmt->execute([$username, $email, $hash, $role, $active, $id]);
    } else {
        // Sin cambio de contraseña
        $stmt = $db->prepare("
            UPDATE users SET username=?, email=?, role=?, active=?
            WHERE id=?
        ");
        $stmt->execute([$username, $email, $role, $active, $id]);
    }

    jsonResponse(['success' => true, 'message' => 'Usuario actualizado']);
}

// ============================================================
// POST — Activar / Desactivar
// ============================================================
if ($method === 'POST' && $action === 'toggle_active') {
    $id     = (int)($body['id']     ?? 0);
    $active = (int)($body['active'] ?? 0);

    // No puede desactivarse a sí mismo
    if ($id === (int)($_SESSION['user_id'] ?? 0)) {
        jsonResponse(['success' => false, 'message' => 'No puedes desactivar tu propia cuenta'], 403);
    }

    $db->prepare("UPDATE users SET active = ? WHERE id = ?")->execute([$active, $id]);
    jsonResponse(['success' => true, 'message' => $active ? 'Usuario activado' : 'Usuario desactivado']);
}

// ============================================================
// POST — Eliminar
// ============================================================
if ($method === 'POST' && $action === 'delete') {
    $id = (int)($body['id'] ?? 0);

    // No puede eliminarse a sí mismo
    if ($id === (int)($_SESSION['user_id'] ?? 0)) {
        jsonResponse(['success' => false, 'message' => 'No puedes eliminar tu propia cuenta'], 403);
    }

    // Debe quedar al menos un admin
    $adminCount = $db->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND active = 1")->fetchColumn();
    $userToDelete = $db->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
    $userToDelete->execute([$id]);
    $target = $userToDelete->fetch();

    if ($target && $target['role'] === 'admin' && $adminCount <= 1) {
        jsonResponse(['success' => false, 'message' => 'Debe quedar al menos un administrador activo'], 400);
    }

    $db->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
    jsonResponse(['success' => true, 'message' => 'Usuario eliminado']);
}

// ============================================================
// Acción no reconocida
// ============================================================
jsonResponse(['success' => false, 'message' => 'Acción no válida'], 400);
