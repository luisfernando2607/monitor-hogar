<?php
// ============================================================
// index.php — Punto de entrada (redirige automáticamente)
// Sistema de Monitoreo Doméstico
// ============================================================
require_once __DIR__ . '/config/config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . APP_URL . '/pages/dashboard.php');
} else {
    header('Location: ' . APP_URL . '/login.php');
}
exit;
