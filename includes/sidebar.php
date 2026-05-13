<?php
// ============================================================
// includes/sidebar.php — Barra lateral de navegación
// Sistema de Monitoreo Doméstico
// ============================================================

// Detectar página activa
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

$nav = [
    'dashboard' => ['icon' => 'bi-grid',                 'label' => 'Dashboard'],
    'events'    => ['icon' => 'bi-exclamation-triangle',  'label' => 'Eventos'],
    'devices'   => ['icon' => 'bi-router',                'label' => 'Dispositivos'],
    'reports'   => ['icon' => 'bi-graph-up',              'label' => 'Reportes'],
];

$adminNav = [
    'users'    => ['icon' => 'bi-people', 'label' => 'Usuarios'],
    'cameras' => ['icon' => 'bi-camera',   'label' => 'Camaras'],
];

// CORRECCIÓN: obtener eventos activos desde $stats (ya calculado por layout.php)
// evitamos una consulta extra a BD
$activeEvents = (int)($stats['active_events'] ?? 0);

// Datos del usuario actual (session)
$currentUser = currentUser();
?>
<aside id="sidebar" class="mh-sidebar">

  <!-- Brand -->
  <div class="mh-sidebar-brand">
    <div class="mh-brand-icon">
      <i class="bi bi-house-fill"></i>
    </div>
    <span class="mh-brand-text"><?= APP_NAME ?></span>
  </div>

  <!-- Nav principal -->
  <nav class="mh-sidebar-nav">
    <div class="mh-nav-section">Principal</div>

    <?php foreach ($nav as $page => $item): ?>
    <a href="<?= APP_URL ?>/pages/<?= $page ?>.php"
       class="mh-nav-item <?= $currentPage === $page ? 'active' : '' ?>">
      <i class="bi <?= $item['icon'] ?>"></i>
      <span class="mh-nav-label"><?= $item['label'] ?></span>
      <?php if ($page === 'events' && $activeEvents > 0): ?>
        <span class="mh-nav-badge"><?= $activeEvents ?></span>
      <?php endif; ?>
    </a>
    <?php endforeach; ?>

    <?php if (isAdmin()): ?>
    <div class="mh-nav-section">Sistema</div>
    <?php foreach ($adminNav as $page => $item): ?>
    <a href="<?= APP_URL ?>/pages/<?= $page ?>.php"
       class="mh-nav-item <?= $currentPage === $page ? 'active' : '' ?>">
      <i class="bi <?= $item['icon'] ?>"></i>
      <span class="mh-nav-label"><?= $item['label'] ?></span>
    </a>
    <?php endforeach; ?>
    <?php endif; ?>
  </nav>

  <!-- Usuario en el fondo del sidebar -->
  <div class="mh-sidebar-user">
    <div class="mh-sidebar-user-avatar">
      <?= strtoupper(substr($currentUser['username'], 0, 1)) ?>
    </div>
    <div class="mh-sidebar-user-info">
      <div class="mh-sidebar-user-name"><?= htmlspecialchars($currentUser['username'], ENT_QUOTES, 'UTF-8') ?></div>
      <div class="mh-sidebar-user-role">
        <?= $currentUser['role'] === 'admin' ? 'Administrador' : 'Visor' ?>
      </div>
    </div>
  </div>

  <!-- Toggle collapse (desktop) -->
  <div class="mh-sidebar-footer">
    <button class="mh-sidebar-toggle" id="btnSidebarToggle" title="Colapsar sidebar">
      <i class="bi bi-chevron-left"></i>
    </button>
  </div>

</aside>
