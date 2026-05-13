<?php
// ============================================================
// includes/header.php — Header HTML + navegación
// Sistema de Monitoreo Doméstico
// ============================================================
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
requireLogin();
$user = currentUser();

// Determinar página activa
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$pageMap = [
    'dashboard' => 'Dashboard',
    'events'    => 'Eventos',
    'devices'   => 'Dispositivos',
    'reports'   => 'Reportes',
];
$pageTitle = $pageMap[$currentPage] ?? 'Monitor';

// Estado de internet en tiempo real (caché simple)
$internetStatus = 'unknown';
$db = getDB();
$lastNet = $db->query("SELECT status FROM network_logs ORDER BY checked_at DESC LIMIT 1")->fetch();
if ($lastNet) $internetStatus = $lastNet['status'];
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= sanitize($pageTitle) ?> — <?= APP_NAME ?></title>

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <!-- SweetAlert2 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
  <!-- DataTables CSS -->
  <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  <!-- Custom CSS -->
  <link href="<?= APP_URL ?>/assets/css/custom.css" rel="stylesheet">

  <!-- ============================================================
       SCRIPTS BASE — deben cargarse en el <head> con defer o
       bien antes del </body>. Los ponemos aquí con defer para
       que estén disponibles cuando el DOM esté listo.
       Chart.js y Axios van ANTES que charts.js (ver footer.php).
       ============================================================ -->
  <!-- Chart.js — OBLIGATORIO antes de charts.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
  <!-- Axios -->
  <script src="https://cdn.jsdelivr.net/npm/axios@1.6.7/dist/axios.min.js"></script>
  <!-- Bootstrap 5 JS (bundle incluye Popper) -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- SweetAlert2 JS -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
  <!-- jQuery (requerido por DataTables) -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <!-- DataTables JS -->
  <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
</head>
<body>

<!-- ============================================================
     SIDEBAR
     ============================================================ -->
<div class="d-flex" id="wrapper">

  <!-- Sidebar -->
  <nav id="sidebar" class="sidebar d-flex flex-column flex-shrink-0 p-3">

    <!-- Logo -->
    <a href="<?= APP_URL ?>/pages/dashboard.php" class="sidebar-brand d-flex align-items-center mb-4 text-decoration-none">
      <span class="sidebar-brand-icon me-2">
        <i class="bi bi-house-heart-fill"></i>
      </span>
      <span class="sidebar-brand-text"><?= APP_NAME ?></span>
    </a>

    <!-- Estado Internet Badge -->
    <div class="internet-badge mb-4 p-2 rounded-3 d-flex align-items-center gap-2">
      <span class="status-dot <?= $internetStatus === 'online' ? 'dot-online' : 'dot-offline' ?>"></span>
      <span class="small fw-semibold">
        Internet: <strong><?= $internetStatus === 'online' ? 'En línea' : 'Sin conexión' ?></strong>
      </span>
    </div>

    <!-- Nav Links -->
    <ul class="nav nav-pills flex-column mb-auto gap-1">
      <li class="nav-item">
        <a href="<?= APP_URL ?>/pages/dashboard.php"
           class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
          <i class="bi bi-speedometer2 me-2"></i> Dashboard
        </a>
      </li>
      <li class="nav-item">
        <a href="<?= APP_URL ?>/pages/events.php"
           class="nav-link <?= $currentPage === 'events' ? 'active' : '' ?>">
          <i class="bi bi-exclamation-triangle me-2"></i> Eventos
          <?php
            $activeEvt = $db->query("SELECT COUNT(*) FROM events WHERE status='activo'")->fetchColumn();
            if ($activeEvt > 0): ?>
            <span class="badge bg-danger ms-auto"><?= $activeEvt ?></span>
          <?php endif; ?>
        </a>
      </li>
      <li class="nav-item">
        <a href="<?= APP_URL ?>/pages/devices.php"
           class="nav-link <?= $currentPage === 'devices' ? 'active' : '' ?>">
          <i class="bi bi-router me-2"></i> Dispositivos
        </a>
      </li>
      <li class="nav-item">
        <a href="<?= APP_URL ?>/pages/reports.php"
           class="nav-link <?= $currentPage === 'reports' ? 'active' : '' ?>">
          <i class="bi bi-graph-up me-2"></i> Reportes
        </a>
      </li>
    </ul>

    <!-- Divisor -->
    <hr class="border-secondary">

    <!-- Usuario -->
    <div class="sidebar-user d-flex align-items-center gap-2">
      <div class="user-avatar">
        <?= strtoupper(substr($user['username'], 0, 1)) ?>
      </div>
      <div class="flex-grow-1 overflow-hidden">
        <div class="fw-semibold small text-truncate"><?= sanitize($user['username']) ?></div>
        <div class="text-muted" style="font-size:0.7rem;"><?= $user['role'] === 'admin' ? 'Administrador' : 'Visor' ?></div>
      </div>
      <a href="<?= APP_URL ?>/logout.php" class="btn btn-sm btn-outline-secondary" title="Cerrar sesión">
        <i class="bi bi-box-arrow-right"></i>
      </a>
    </div>
  </nav>

  <!-- ============================================================
       CONTENIDO PRINCIPAL
       ============================================================ -->
  <div id="page-content-wrapper" class="flex-grow-1">

    <!-- Topbar -->
    <nav class="navbar topbar px-3 py-2 d-flex align-items-center justify-content-between">
      <!-- Toggle sidebar (mobile) -->
      <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle">
        <i class="bi bi-list fs-5"></i>
      </button>

      <!-- Breadcrumb -->
      <nav aria-label="breadcrumb" class="d-none d-md-block">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="<?= APP_URL ?>/pages/dashboard.php">Inicio</a></li>
          <?php if ($currentPage !== 'dashboard'): ?>
            <li class="breadcrumb-item active"><?= $pageTitle ?></li>
          <?php endif; ?>
        </ol>
      </nav>

      <!-- Acciones rápidas -->
      <div class="d-flex align-items-center gap-2">
        <!-- Ping manual -->
        <button class="btn btn-sm btn-outline-info" id="btnPingNow" title="Verificar internet ahora">
          <i class="bi bi-wifi"></i>
        </button>
        <!-- Nuevo evento -->
        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#modalNewEvent">
          <i class="bi bi-plus-lg me-1"></i>
          <span class="d-none d-sm-inline">Nuevo evento</span>
        </button>
      </div>
    </nav>

    <!-- Contenido de la página empieza aquí -->
    <main class="p-3 p-md-4">
