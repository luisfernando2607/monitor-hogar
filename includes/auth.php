<?php
// ============================================================
// includes/auth.php — Middleware de autenticación
// Sistema de Monitoreo Doméstico
// ============================================================

require_once dirname(__DIR__) . '/config/config.php';

// ---- Verificar sesión activa ----
function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
}

// ---- Verificar rol admin ----
function requireAdmin(): void {
    requireLogin();
    if (($_SESSION['user_role'] ?? '') !== 'admin') {
        http_response_code(403);
        die('Acceso denegado.');
    }
}

// ---- Login ----
function loginUser(string $username, string $password): array {
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, email, password, role FROM users WHERE username = ? AND active = 1 LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Usuario o contraseña incorrectos.'];
    }

    // Regenerar sesión por seguridad
    session_regenerate_id(true);
    $_SESSION['user_id']       = $user['id'];
    $_SESSION['user_username'] = $user['username'];
    $_SESSION['user_email']    = $user['email'];
    $_SESSION['user_role']     = $user['role'];

    // Registrar último login
    $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);

    return ['success' => true, 'role' => $user['role']];
}

// ---- Logout ----
function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']
        );
    }
    session_destroy();
}

// ---- Usuario actual ----
function currentUser(): array {
    return [
        'id'       => $_SESSION['user_id']       ?? null,
        'username' => $_SESSION['user_username'] ?? 'Invitado',
        'role'     => $_SESSION['user_role']     ?? '',
    ];
}

function isAdmin(): bool {
    return ($_SESSION['user_role'] ?? '') === 'admin';
}
