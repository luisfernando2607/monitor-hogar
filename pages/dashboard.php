<?php
// ============================================================
// pages/dashboard.php — Dashboard principal
// Sistema de Monitoreo Doméstico
// ============================================================

// Define metadata ANTES del layout
$pageTitle   = 'Dashboard';
$breadcrumbs = [['label' => 'Dashboard']]; // sin url = página actual

// CORRECCIÓN: NO llamar getDashboardStats() aquí.
// layout.php carga functions.php y llama getDashboardStats(),
// dejando $stats disponible. Llamarlo antes causaba:
// Fatal error: Call to undefined function getDashboardStats()
require_once dirname(__DIR__) . '/includes/layout.php';

// $stats ya está disponible gracias a layout.php
?>

<!-- ============================================================
     STAT CARDS
     ============================================================ -->
<div class="row g-3 mb-4">

  <!-- Internet -->
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <div class="stat-icon" style="background:rgba(57,208,216,0.12);">
          <i class="bi bi-wifi text-info"></i>
        </div>
        <span class="badge <?= $stats['internet_status'] === 'online' ? 'badge-resuelto' : 'badge-activo' ?> rounded-pill">
          <?= $stats['internet_status'] === 'online' ? 'Online' : 'Offline' ?>
        </span>
      </div>
      <div class="stat-value ls-tight"><?= $stats['uptime_pct'] ?>%</div>
      <div class="stat-label mt-1">Uptime 24h</div>
      <div class="text-muted mt-1" style="font-size:.72rem;">
        <i class="bi bi-speedometer2 me-1"></i><?= $stats['avg_latency'] ?>ms promedio
      </div>
    </div>
  </div>

  <!-- Eventos activos -->
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <div class="stat-icon" style="background:rgba(248,81,73,0.12);">
          <i class="bi bi-exclamation-triangle text-danger"></i>
        </div>
        <?php if ($stats['active_events'] > 0): ?>
          <span class="badge bg-danger rounded-pill"><?= $stats['active_events'] ?></span>
        <?php endif; ?>
      </div>
      <div class="stat-value ls-tight"><?= $stats['active_events'] ?></div>
      <div class="stat-label mt-1">Eventos activos</div>
      <div class="text-muted mt-1" style="font-size:.72rem;">
        <i class="bi bi-collection me-1"></i><?= $stats['total_events'] ?> totales
      </div>
    </div>
  </div>

  <!-- Dispositivos online -->
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <div class="stat-icon" style="background:rgba(63,185,80,0.12);">
          <i class="bi bi-router text-success"></i>
        </div>
      </div>
      <div class="stat-value ls-tight"><?= $stats['devices_online'] ?></div>
      <div class="stat-label mt-1">Dispositivos online</div>
      <div class="text-muted mt-1" style="font-size:.72rem;">
        <i class="bi bi-hdd-network me-1"></i><?= $stats['devices_total'] ?> en la red
      </div>
    </div>
  </div>

  <!-- Última verificación -->
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <div class="stat-icon" style="background:rgba(88,166,255,0.12);">
          <i class="bi bi-clock-history text-accent"></i>
        </div>
      </div>
      <div class="stat-value ls-tight" style="font-size:1.2rem;"><?= $stats['last_checked'] ?></div>
      <div class="stat-label mt-1">Última verificación</div>
      <div class="text-muted mt-1" style="font-size:.72rem;">
        <i class="bi bi-arrow-repeat me-1"></i>Cada 5 minutos
      </div>
    </div>
  </div>

</div>

<!-- ============================================================
     TIMELINE INTERNET + GRÁFICO LATENCIA
     ============================================================ -->
<div class="row g-3 mb-4">

  <!-- Timeline -->
  <div class="col-12">
    <div class="card">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-activity me-2 text-info"></i>Historial de Internet — últimas 24h</span>
        <div class="d-flex align-items-center gap-2">
          <span class="d-flex align-items-center gap-1 text-muted" style="font-size:.75rem;">
            <span class="seg-online" style="width:10px;height:10px;border-radius:2px;display:inline-block;"></span> Online
          </span>
          <span class="d-flex align-items-center gap-1 text-muted" style="font-size:.75rem;">
            <span class="seg-offline" style="width:10px;height:10px;border-radius:2px;display:inline-block;"></span> Offline
          </span>
          <button class="btn btn-sm btn-outline-secondary" id="btnRefreshTimeline">
            <i class="bi bi-arrow-clockwise"></i>
          </button>
        </div>
      </div>
      <div class="card-body pb-2">
        <div class="timeline-bar" id="timelineBar">
          <div class="text-muted small w-100 text-center py-2">Cargando...</div>
        </div>
        <div class="d-flex justify-content-between mt-1">
          <span class="text-muted" style="font-size:.68rem;">Hace 24h</span>
          <span class="text-muted" style="font-size:.68rem;">Ahora</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Gráfico latencia -->
  <div class="col-12 col-lg-8">
    <div class="card h-100">
      <div class="card-header">
        <i class="bi bi-graph-up me-2 text-accent"></i>Latencia (ms) — últimas 6 horas
      </div>
      <div class="card-body">
        <canvas id="chartLatency" height="90"></canvas>
      </div>
    </div>
  </div>

  <!-- Eventos por tipo (dona) -->
  <div class="col-12 col-lg-4">
    <div class="card h-100">
      <div class="card-header">
        <i class="bi bi-pie-chart me-2 text-warning"></i>Eventos por tipo
      </div>
      <div class="card-body d-flex align-items-center justify-content-center">
        <canvas id="chartEventType" style="max-height:200px;"></canvas>
      </div>
    </div>
  </div>

</div>

<!-- ============================================================
     EVENTOS RECIENTES + DISPOSITIVOS ONLINE
     ============================================================ -->
<div class="row g-3">

  <!-- Eventos recientes -->
  <div class="col-12 col-lg-7">
    <div class="card">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-clock me-2 text-warning"></i>Eventos recientes</span>
        <a href="<?= APP_URL ?>/pages/events.php" class="btn btn-sm btn-outline-secondary">Ver todos</a>
      </div>
      <div class="card-body p-0">
        <div id="recentEvents" class="p-3">
          <div class="text-muted text-center py-3"><span class="spinner-border spinner-border-sm me-2"></span>Cargando...</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Dispositivos online -->
  <div class="col-12 col-lg-5">
    <div class="card">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-router me-2 text-success"></i>Dispositivos en red</span>
        <a href="<?= APP_URL ?>/pages/devices.php" class="btn btn-sm btn-outline-secondary">Ver todos</a>
      </div>
      <div class="card-body">
        <div id="devicesList">
          <div class="text-muted text-center py-3"><span class="spinner-border spinner-border-sm me-2"></span>Cargando...</div>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- ============================================================
     SCRIPTS DEL DASHBOARD
     ============================================================ -->
<script src="<?= APP_URL ?>/assets/js/charts.js"></script>
<script>
const APP_URL = '<?= APP_URL ?>';

function eventTypeBadge(type) {
  var map = {
    internet: '<span class="badge bg-info text-dark"><i class="bi bi-wifi me-1"></i>Internet</span>',
    luz:      '<span class="badge bg-warning text-dark"><i class="bi bi-lightning-charge me-1"></i>Luz</span>',
    otro:     '<span class="badge bg-secondary"><i class="bi bi-three-dots me-1"></i>Otro</span>',
  };
  return map[type] || '<span class="badge bg-secondary">' + type + '</span>';
}

function eventStatusBadge(status) {
  if (status === 'activo') return '<span class="badge badge-activo">Activo</span>';
  return '<span class="badge badge-resuelto">Resuelto</span>';
}

function deviceIcon(type) {
  var map = {
    router:'bi-router', pc:'bi-pc-display', laptop:'bi-laptop',
    phone:'bi-phone', tablet:'bi-tablet', tv:'bi-tv',
    printer:'bi-printer', camera:'bi-camera-video', otro:'bi-hdd-network',
  };
  return map[type] || 'bi-hdd-network';
}

async function loadTimeline() {
  try {
    const res = await axios.get(`${APP_URL}/api/network.php?action=timeline&hours=24`);
    const data = res.data.data || [];
    const bar  = document.getElementById('timelineBar');
    if (!data.length) {
      bar.innerHTML = '<div class="text-muted small w-100 text-center py-2">Sin datos</div>';
      return;
    }
    bar.innerHTML = data.map(r =>
      `<div class="seg seg-${r.status}" title="${r.checked_at}\n${r.status === 'online' ? r.latency_ms + 'ms' : 'Sin conexión'}"></div>`
    ).join('');
  } catch(e) { console.error('Timeline error', e); }
}

async function loadRecentEvents() {
  try {
    const res = await axios.get(`${APP_URL}/api/events.php?action=list&limit=6`);
    const events = res.data.data || [];
    const el = document.getElementById('recentEvents');
    if (!events.length) {
      el.innerHTML = '<div class="text-muted text-center py-3"><i class="bi bi-inbox me-2"></i>Sin eventos registrados</div>';
      return;
    }
    el.innerHTML = events.map(e => `
      <div class="d-flex align-items-start gap-3 py-2 border-bottom border-secondary border-opacity-25">
        <div class="mt-1">${eventTypeBadge(e.type)}</div>
        <div class="flex-grow-1 overflow-hidden">
          <div class="text-truncate fw-semibold small">${e.description}</div>
          <div class="text-muted" style="font-size:.72rem;">${e.ago} · ${e.username}</div>
        </div>
        <div>${eventStatusBadge(e.status)}</div>
      </div>
    `).join('');
  } catch(e) { console.error(e); }
}

async function loadDevices() {
  try {
    const res = await axios.get(`${APP_URL}/api/devices.php?action=list`);
    const devices = res.data.data || [];
    const el = document.getElementById('devicesList');
    if (!devices.length) {
      el.innerHTML = '<div class="text-muted text-center py-3"><i class="bi bi-wifi-off me-2"></i>No hay dispositivos registrados</div>';
      return;
    }
    el.innerHTML = '<div class="d-flex flex-column gap-2">' + devices.slice(0, 6).map(d => `
      <div class="device-item">
        <div class="device-icon">
          <i class="bi ${deviceIcon(d.type)} text-accent"></i>
        </div>
        <div class="flex-grow-1 overflow-hidden">
          <div class="fw-semibold small text-truncate">${d.alias || d.hostname || d.ip}</div>
          <div class="text-muted font-mono" style="font-size:.68rem;">${d.ip}</div>
        </div>
        <div class="device-status ${d.online ? 'device-online' : 'device-offline'}"></div>
      </div>
    `).join('') + '</div>';
  } catch(e) { console.error(e); }
}

document.addEventListener('DOMContentLoaded', async () => {
  loadTimeline();
  loadRecentEvents();
  loadDevices();
  initDashboardCharts(APP_URL);
});

document.getElementById('btnRefreshTimeline')?.addEventListener('click', loadTimeline);

setInterval(() => {
  loadTimeline();
  loadRecentEvents();
  loadDevices();
}, 120000);
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
