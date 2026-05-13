<?php
// ============================================================
// includes/topbar.php — Barra superior
// Sistema de Monitoreo Doméstico
// ============================================================

// Breadcrumbs configurables por página
$pageTitle   ??= 'Dashboard';
$breadcrumbs ??= [['label' => 'Inicio', 'url' => APP_URL . '/pages/dashboard.php']];

// Estado de internet para el indicador
$internetStatus = $stats['internet_status'] ?? 'unknown';
$latency        = $stats['avg_latency']      ?? '—';

// CORRECCIÓN: $_SESSION['username'] no existe — se guarda como 'user_username'
$sessionUsername = $_SESSION['user_username'] ?? 'U';
$avatarInitials  = strtoupper(substr($sessionUsername, 0, 2));
?>
<header class="mh-topbar">
  <!-- CORRECCIÓN: Botón hamburguesa mobile con ID correcto para app.js -->
  <button class="mh-icon-btn d-lg-none me-2" id="btnMobileMenu" title="Menú" aria-label="Abrir menú">
    <i class="bi bi-list" style="font-size:1.1rem;"></i>
  </button>

  <!-- Breadcrumbs -->
  <div class="mh-topbar-left">
    <h1 class="mh-topbar-title"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
    <nav class="mh-breadcrumbs" aria-label="breadcrumb">
      <?php foreach ($breadcrumbs as $i => $crumb): ?>
        <?php if (isset($crumb['url'])): ?>
          <a href="<?= htmlspecialchars($crumb['url'], ENT_QUOTES, 'UTF-8') ?>" class="mh-bc-link"><?= htmlspecialchars($crumb['label'], ENT_QUOTES, 'UTF-8') ?></a>
          <span class="mh-bc-sep">/</span>
        <?php else: ?>
          <span class="mh-bc-current"><?= htmlspecialchars($crumb['label'], ENT_QUOTES, 'UTF-8') ?></span>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
  </div>

  <!-- Derecha: estado + notificaciones + ping + nuevo evento + avatar -->
  <div class="mh-topbar-right">
    <!-- Indicador internet -->
    <div class="mh-status-pill <?= $internetStatus === 'online' ? 'online' : 'offline' ?>">
      <span class="mh-status-dot"></span>
      <span class="mh-status-text">
        <?= $internetStatus === 'online' ? "Online · {$latency}ms" : 'Offline' ?>
      </span>
    </div>

    <!-- Ping manual -->
    <button class="mh-icon-btn" id="btnPingNow" title="Verificar internet ahora">
      <i class="bi bi-wifi"></i>
    </button>

    <!-- Notificaciones -->
    <button class="mh-icon-btn mh-notif-btn" id="btnNotifications" title="Notificaciones">
      <i class="bi bi-bell"></i>
      <?php if (($stats['active_events'] ?? 0) > 0): ?>
        <span class="mh-notif-dot"></span>
      <?php endif; ?>
    </button>

    <!-- Botón nuevo evento (oculto en móvil pequeño) -->
    <button class="btn btn-sm btn-warning fw-semibold d-none d-sm-flex align-items-center gap-1"
            data-bs-toggle="modal" data-bs-target="#modalNewEvent">
      <i class="bi bi-plus-lg"></i>
      <span>Evento</span>
    </button>

    <!-- Avatar / usuario -->
    <div class="mh-avatar dropdown">
      <button class="mh-avatar-btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
        <?= $avatarInitials ?>
      </button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li>
          <span class="dropdown-item-text small text-muted">
            <?= htmlspecialchars($sessionUsername, ENT_QUOTES, 'UTF-8') ?>
          </span>
        </li>
        <li><hr class="dropdown-divider"></li>
        <li>
          <a class="dropdown-item" href="<?= APP_URL ?>/pages/settings.php">
            <i class="bi bi-gear me-2"></i>Configuración
          </a>
        </li>
        <li>
          <a class="dropdown-item text-danger" href="<?= APP_URL ?>/logout.php">
            <i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión
          </a>
        </li>
      </ul>
    </div>
  </div>
</header>

<!-- ============================================================
     MODAL NUEVO / EDITAR EVENTO (global — disponible en todas las páginas)
     ============================================================ -->
<div class="modal fade" id="modalNewEvent" tabindex="-1" aria-labelledby="modalNewEventLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalNewEventLabel">
          <i class="bi bi-plus-circle me-2 text-warning"></i>Nuevo evento
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="formNewEvent" novalidate>
        <input type="hidden" id="eventId" value="">
        <div class="modal-body">

          <!-- Tipo de evento -->
          <div class="mb-3">
            <label class="form-label text-muted small fw-semibold">TIPO DE EVENTO</label>
            <div class="d-flex gap-2">
              <label class="flex-fill">
                <input type="radio" name="eventType" value="internet" class="d-none" checked>
                <div class="event-type-btn text-center p-2 rounded-2 border border-secondary" style="cursor:pointer;transition:all .15s;">
                  <i class="bi bi-wifi-off d-block mb-1 text-info" style="font-size:1.2rem;"></i>
                  <span style="font-size:.78rem;">Internet</span>
                </div>
              </label>
              <label class="flex-fill">
                <input type="radio" name="eventType" value="luz" class="d-none">
                <div class="event-type-btn text-center p-2 rounded-2 border border-secondary" style="cursor:pointer;transition:all .15s;">
                  <i class="bi bi-lightning-charge d-block mb-1 text-warning" style="font-size:1.2rem;"></i>
                  <span style="font-size:.78rem;">Luz</span>
                </div>
              </label>
              <label class="flex-fill">
                <input type="radio" name="eventType" value="otro" class="d-none">
                <div class="event-type-btn text-center p-2 rounded-2 border border-secondary" style="cursor:pointer;transition:all .15s;">
                  <i class="bi bi-three-dots d-block mb-1 text-secondary" style="font-size:1.2rem;"></i>
                  <span style="font-size:.78rem;">Otro</span>
                </div>
              </label>
            </div>
          </div>

          <!-- Descripción -->
          <div class="mb-3">
            <label for="eventDescription" class="form-label text-muted small fw-semibold">DESCRIPCIÓN</label>
            <input type="text" class="form-control" id="eventDescription"
                   placeholder="Ej: Corte de luz en el barrio" required>
          </div>

          <!-- Notas -->
          <div class="mb-0">
            <label for="eventNotes" class="form-label text-muted small fw-semibold">NOTAS <span class="text-muted fw-normal">(opcional)</span></label>
            <textarea class="form-control" id="eventNotes" rows="2"
                      placeholder="Observaciones adicionales..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-warning fw-semibold">
            <i class="bi bi-save me-1"></i>Guardar evento
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<style>
/* Selector de tipo de evento en modal */
input[name="eventType"]:checked + .event-type-btn {
  background: rgba(56,189,248,0.10);
  border-color: var(--accent-blue) !important;
  color: var(--accent-blue);
}
</style>
