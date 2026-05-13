<?php
// ============================================================
// pages/reports.php — Reportes y gráficos
// Sistema de Monitoreo Doméstico
// ============================================================

// CORRECCIÓN: layout.php debe incluirse antes de usar APP_URL.
// $breadcrumbs se completa después del require para que
// APP_URL ya esté definida por config.php.
$pageTitle   = 'Reportes';
$breadcrumbs = [
    ['label' => 'Inicio', 'url' => ''],
    ['label' => 'Reportes'],
];
require_once dirname(__DIR__) . '/includes/layout.php';

// APP_URL disponible a partir de aquí
$breadcrumbs[0]['url'] = APP_URL . '/pages/dashboard.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
  <div>
    <h4 class="fw-700 ls-tight mb-0"><i class="bi bi-graph-up me-2 text-accent"></i>Reportes</h4>
    <p class="text-muted small mb-0">Análisis de eventos e historial de conexión</p>
  </div>
  <div class="d-flex gap-2 align-items-center">
    <label class="text-muted small me-1">Rango:</label>
    <select class="form-select form-select-sm bg-dark border-secondary" id="rangeSelector" style="width:160px;">
      <option value="24">Últimas 24h</option>
      <option value="48">Últimas 48h</option>
      <option value="168" selected>Últimos 7 días</option>
      <option value="720">Últimos 30 días</option>
    </select>
  </div>
</div>

<!-- ============================================================
     UPTIME STATS CARDS
     ============================================================ -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card text-center">
      <div class="stat-value ls-tight text-success" id="rUptimePct">—%</div>
      <div class="stat-label mt-1">Uptime internet</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card text-center">
      <div class="stat-value ls-tight text-accent" id="rAvgLatency">— ms</div>
      <div class="stat-label mt-1">Latencia promedio</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card text-center">
      <div class="stat-value ls-tight text-warning" id="rMaxLatency">— ms</div>
      <div class="stat-label mt-1">Latencia máxima</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card text-center">
      <div class="stat-value ls-tight text-danger" id="rOutages">—</div>
      <div class="stat-label mt-1">Cortes detectados</div>
    </div>
  </div>
</div>

<!-- ============================================================
     GRÁFICOS
     ============================================================ -->
<div class="row g-3 mb-4">
  <div class="col-12 col-lg-4">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-activity me-2 text-info"></i>Uptime / Downtime</div>
      <div class="card-body d-flex align-items-center">
        <canvas id="chartUptime" height="80"></canvas>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-8">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-speedometer me-2 text-cyan"></i>Latencia en el tiempo</div>
      <div class="card-body">
        <canvas id="chartLatency" height="80"></canvas>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-12 col-lg-8">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-bar-chart me-2 text-warning"></i>Eventos por día (últimos 30 días)</div>
      <div class="card-body">
        <canvas id="chartEventsByDay" height="80"></canvas>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-4">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-pie-chart me-2 text-purple"></i>Distribución por tipo</div>
      <div class="card-body d-flex align-items-center justify-content-center">
        <canvas id="chartEventType" style="max-height:220px;"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- ============================================================
     TABLA DE CORTES DE INTERNET
     ============================================================ -->
<div class="card mb-4">
  <div class="card-header d-flex align-items-center justify-content-between">
    <span><i class="bi bi-wifi-off me-2 text-danger"></i>Historial de cortes de internet</span>
    <span class="badge badge-activo" id="outagesCount">0 cortes</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>Inicio</th>
            <th>Recuperación</th>
            <th>Duración</th>
          </tr>
        </thead>
        <tbody id="outagesBody">
          <tr><td colspan="3" class="text-center text-muted py-3">
            <span class="spinner-border spinner-border-sm me-2"></span>Cargando...
          </td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ============================================================
     TABLA DE EVENTOS COMPLETA
     ============================================================ -->
<div class="card">
  <div class="card-header"><i class="bi bi-list-ul me-2"></i>Todos los eventos registrados</div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 w-100" id="reportEventsTable">
        <thead>
          <tr>
            <th>#</th><th>Tipo</th><th>Descripción</th><th>Estado</th>
            <th>Inicio</th><th>Duración</th>
          </tr>
        </thead>
        <tbody id="reportEventsBody">
          <tr><td colspan="6" class="text-center text-muted py-3">Cargando...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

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

async function loadReportsPage() {
  const hours = document.getElementById('rangeSelector').value;

  try {
    const res = await axios.get(`${APP_URL}/api/network.php?action=uptime&hours=${hours}`);
    const d   = res.data.data;
    document.getElementById('rUptimePct').textContent  = (d.uptime_pct  || 0) + '%';
    document.getElementById('rAvgLatency').textContent = (d.avg_latency || '—') + ' ms';
    document.getElementById('rMaxLatency').textContent = (d.max_latency || '—') + ' ms';
  } catch(e) {}

  try {
    const res = await axios.get(`${APP_URL}/api/network.php?action=outages`);
    const outages = res.data.data || [];
    document.getElementById('rOutages').textContent     = outages.length;
    document.getElementById('outagesCount').textContent = outages.length + ' cortes';
    const tbody = document.getElementById('outagesBody');
    if (!outages.length) {
      tbody.innerHTML = '<tr><td colspan="3" class="text-center text-muted py-3"><i class="bi bi-check-circle text-success me-2"></i>Sin cortes registrados</td></tr>';
    } else {
      tbody.innerHTML = outages.map(o => `
        <tr>
          <td class="font-mono small">${o.started_at}</td>
          <td class="font-mono small">${o.resolved_at}</td>
          <td><span class="badge badge-activo">${o.duration_fmt}</span></td>
        </tr>`).join('');
    }
  } catch(e) {}

  try {
    const res    = await axios.get(`${APP_URL}/api/events.php?action=list&limit=100`);
    const events = res.data.data || [];
    const tbody  = document.getElementById('reportEventsBody');
    if ($.fn.DataTable.isDataTable('#reportEventsTable')) {
      $('#reportEventsTable').DataTable().destroy();
    }
    tbody.innerHTML = '';
    if (!events.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">Sin eventos</td></tr>';
    }
    $('#reportEventsTable').DataTable({
      data: events.length ? events : [],
      language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
      order: [[4,'desc']], pageLength: 15,
      columns: [
        { data: 'id',
          render: function(id) { return '<span class="text-muted font-mono small">#' + id + '</span>'; }
        },
        { data: 'type',
          render: function(type) { return eventTypeBadge(type); }
        },
        { data: 'description' },
        { data: 'status',
          render: function(status) { return eventStatusBadge(status); }
        },
        { data: 'started_fmt',
          render: function(d) { return '<span class="small text-muted">' + (d || '—') + '</span>'; }
        },
        { data: 'duration_fmt',
          render: function(d) { return '<span class="font-mono small">' + (d || '—') + '</span>'; }
        },
      ],
      columnDefs: [
        { orderable: false, targets: [1,3] },
      ]
    });
  } catch(e) {}

  await initReportCharts(APP_URL);
}

document.getElementById('rangeSelector').addEventListener('change', loadReportsPage);
document.addEventListener('DOMContentLoaded', loadReportsPage);
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
