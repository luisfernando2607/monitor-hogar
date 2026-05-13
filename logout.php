<?php
// ============================================================
// logout.php — Cerrar sesión
// Sistema de Monitoreo Doméstico
// ============================================================
require_once __DIR__ . '/includes/auth.php';
logoutUser();
header('Location: ' . APP_URL . '/login.php');
exit;
