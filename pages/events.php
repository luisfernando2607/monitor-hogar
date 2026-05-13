<?php
// ============================================================
// pages/events.php — Gestión de eventos
// Sistema de Monitoreo Doméstico
// ============================================================

// CORRECCIÓN: $pageTitle y $breadcrumbs se definen aquí,
// pero APP_URL solo existe DESPUÉS de que layout.php lo carga.
// Se usa una constante que layout.php define vía config.php,
// así que el require va primero y los breadcrumbs con APP_URL
// se resuelven correctamente porque layout.php ya corrió.
$pageTitle   = 'Eventos';
$breadcrumbs = [
    ['label' => 'Inicio', 'url' => ''], // se completa abajo
    ['label' => 'Eventos'],
];
require_once dirname(__DIR__) . '/includes/layout.php';

// Ahora APP_URL ya está disponible
$breadcrumbs[0]['url'] = APP_URL . '/pages/dashboard.php';

// Contadores rápidos para los filtros
$db = getDB();
$counts = $db->query("
    SELECT
        COUNT(*) AS total,
        SUM(status='activo') AS activos,
        SUM(status='resuelto') AS resueltos,
        SUM(type='luz') AS luz,
        SUM(type='internet') AS internet,
        SUM(type='otro') AS otro
    FROM events
")->fetch();
?>

<!-- ============================================================
     CABECERA + FILTROS RÁPIDOS
     ============================================================ -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
  <div>
    <h4 class="fw-700 ls-tight mb-0"><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Eventos</h4>
    <p class="text-muted small mb-0">Registro de cortes de luz, internet y otros incidentes</p>
  </div>
  <button class="btn btn-warning fw-semibold" data-bs-toggle="modal" data-bs-target="#modalNewEvent">
    <i class="bi bi-plus-lg me-1"></i> Nuevo evento
  </button>
</div>

<!-- Filtros rápidos tipo chip -->
<div class="d-flex flex-wrap gap-2 mb-3" id="filterChips">
  <button class="btn btn-sm chip-btn active" data-filter="all">
    Todos <span class="badge bg-secondary ms-1"><?= $counts['total'] ?></span>
  </button>
  <button class="btn btn-sm chip-btn" data-filter="activo">
    <span class="dot-offline" style="width:7px;height:7px;border-radius:50%;display:inline-block;margin-right:4px;"></span>
    Activos <span class="badge bg-danger ms-1"><?= $counts['activos'] ?></span>
  </button>
  <button class="btn btn-sm chip-btn" data-filter="resuelto">
    <span class="dot-online" style="width:7px;height:7px;border-radius:50%;display:inline-block;margin-right:4px;"></span>
    Resueltos <span class="badge bg-success ms-1"><?= $counts['resueltos'] ?></span>
  </button>
  <div class="vr mx-1"></div>
  <button class="btn btn-sm chip-btn" data-filter="luz">
    <i class="bi bi-lightning-fill text-warning me-1"></i>Luz <span class="badge bg-secondary ms-1"><?= $counts['luz'] ?></span>
  </button>
  <button class="btn btn-sm chip-btn" data-filter="internet">
    <i class="bi bi-wifi-off text-info me-1"></i>Internet <span class="badge bg-secondary ms-1"><?= $counts['internet'] ?></span>
  </button>
  <button class="btn btn-sm chip-btn" data-filter="otro">
    <i class="bi bi-three-dots text-secondary me-1"></i>Otro <span class="badge bg-secondary ms-1"><?= $counts['otro'] ?></span>
  </button>
  <!-- Filtro por fecha -->
  <div class="ms-auto d-flex gap-2 align-items-center">
    <input type="date" class="form-control form-control-sm bg-dark border-secondary" id="filterFrom" style="width:140px;">
    <input type="date" class="form-control form-control-sm bg-dark border-secondary" id="filterTo"   style="width:140px;">
    <button class="btn btn-sm btn-outline-secondary" id="btnClearDate" title="Limpiar fechas">
      <i class="bi bi-x-lg"></i>
    </button>
  </div>
</div>

<!-- ============================================================
     TABLA DE EVENTOS
     ============================================================ -->
<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0" id="eventsTable">
        <thead>
          <tr>
            <th style="width:40px;">#</th>
            <th style="width:110px;">Tipo</th>
            <th>Descripción</th>
            <th style="width:120px;">Estado</th>
            <th style="width:150px;">Inicio</th>
            <th style="width:100px;">Duración</th>
            <th style="width:110px;">Usuario</th>
            <th style="width:120px;">Acciones</th>
          </tr>
        </thead>
        <tbody id="eventsBody">
          <tr>
            <td colspan="8" class="text-center text-muted py-4">
              <span class="spinner-border spinner-border-sm me-2"></span>Cargando eventos...
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Ver Detalles -->
<div class="modal fade" id="modalViewEvent" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" id="viewEventTitle">Detalle del evento</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="viewEventBody">...</div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
        <button type="button" class="btn btn-success" id="btnResolveFromView" style="display:none;">
          <i class="bi bi-check-circle me-1"></i>Marcar como resuelto
        </button>
      </div>
    </div>
  </div>
</div>

<style>
.chip-btn {
  background: rgba(255,255,255,0.04);
  border: 1px solid var(--border-color);
  color: var(--text-muted);
  border-radius: 20px;
  font-size: .78rem;
  padding: .25rem .75rem;
  transition: all .15s;
}
.chip-btn:hover, .chip-btn.active {
  background: rgba(88,166,255,0.12);
  border-color: var(--accent-blue);
  color: var(--text-primary);
}
</style>

<script>
const APP_URL    = '<?= APP_URL ?>';
let activeFilter = 'all';
let allEvents    = [];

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

async function loadEvents() {
  const from = document.getElementById('filterFrom').value;
  const to   = document.getElementById('filterTo').value;
  let url = `${APP_URL}/api/events.php?action=list&limit=200`;
  if (from) url += `&from=${from}`;
  if (to)   url += `&to=${to}`;
  try {
    const res = await axios.get(url);
    allEvents = res.data.data || [];
    renderTable(allEvents);
  } catch(e) {
    document.getElementById('eventsBody').innerHTML =
      '<tr><td colspan="8" class="text-center text-danger py-4">Error al cargar eventos</td></tr>';
  }
}

function filterEvents() {
  if (activeFilter === 'all') return allEvents;
  if (['activo','resuelto'].includes(activeFilter))
    return allEvents.filter(e => e.status === activeFilter);
  return allEvents.filter(e => e.type === activeFilter);
}

function renderTable(events) {
  const filtered = filterEvents();
  const tbody    = document.getElementById('eventsBody');
  if (!filtered.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4"><i class="bi bi-inbox me-2"></i>Sin eventos</td></tr>';
    return;
  }
  tbody.innerHTML = filtered.map(e => `
    <tr>
      <td class="text-muted font-mono small">#${e.id}</td>
      <td>${eventTypeBadge(e.type)}</td>
      <td>
        <div class="fw-semibold small">${e.description}</div>
        ${e.notes ? `<div class="text-muted" style="font-size:.72rem;">${e.notes}</div>` : ''}
      </td>
      <td>${eventStatusBadge(e.status)}</td>
      <td>
        <div class="small">${e.started_fmt}</div>
        <div class="text-muted" style="font-size:.7rem;">${e.ago}</div>
      </td>
      <td><span class="font-mono small ${e.status === 'activo' ? 'text-warning' : 'text-muted'}">${e.duration_fmt}</span></td>
      <td><span class="text-muted small">${e.username}</span></td>
      <td>
        <div class="d-flex gap-1">
          <button class="btn btn-sm btn-outline-secondary" onclick="viewEvent(${e.id})" title="Ver detalles">
            <i class="bi bi-eye"></i>
          </button>
          <button class="btn btn-sm btn-outline-warning" onclick="editEvent(${e.id})" title="Editar">
            <i class="bi bi-pencil"></i>
          </button>
          ${e.status === 'activo' ? `
          <button class="btn btn-sm btn-outline-success" onclick="resolveEvent(${e.id})" title="Resolver">
            <i class="bi bi-check-circle"></i>
          </button>` : ''}
          <?php if (isAdmin()): ?>
          <button class="btn btn-sm btn-outline-danger" onclick="deleteEvent(${e.id})" title="Eliminar">
            <i class="bi bi-trash"></i>
          </button>
          <?php endif; ?>
        </div>
      </td>
    </tr>
  `).join('');
}

async function viewEvent(id) {
  try {
    const res = await axios.get(`${APP_URL}/api/events.php?action=get&id=${id}`);
    const e   = res.data.data;
    document.getElementById('viewEventTitle').innerHTML = `${eventTypeBadge(e.type)} Evento #${e.id}`;
    document.getElementById('viewEventBody').innerHTML = `
      <dl class="row mb-0">
        <dt class="col-4 text-muted small">Estado</dt>      <dd class="col-8">${eventStatusBadge(e.status)}</dd>
        <dt class="col-4 text-muted small">Descripción</dt> <dd class="col-8 small">${e.description || '—'}</dd>
        <dt class="col-4 text-muted small">Notas</dt>       <dd class="col-8 small">${e.notes || '—'}</dd>
        <dt class="col-4 text-muted small">Inicio</dt>      <dd class="col-8 small font-mono">${e.started_at}</dd>
        <dt class="col-4 text-muted small">Resuelto</dt>    <dd class="col-8 small font-mono">${e.resolved_at || '—'}</dd>
        <dt class="col-4 text-muted small">Duración</dt>    <dd class="col-8 small">${e.duration_min ? e.duration_min + ' min' : '—'}</dd>
      </dl>`;
    const btnResolve = document.getElementById('btnResolveFromView');
    btnResolve.style.display = e.status === 'activo' ? '' : 'none';
    btnResolve.onclick = () => {
      bootstrap.Modal.getInstance(document.getElementById('modalViewEvent')).hide();
      resolveEvent(id);
    };
    new bootstrap.Modal(document.getElementById('modalViewEvent')).show();
  } catch(err) { toast('error', 'No se pudo cargar el evento'); }
}

async function editEvent(id) {
  try {
    const res = await axios.get(`${APP_URL}/api/events.php?action=get&id=${id}`);
    const e   = res.data.data;
    document.getElementById('eventId').value          = e.id;
    document.getElementById('eventDescription').value = e.description;
    document.getElementById('eventNotes').value       = e.notes || '';
    document.querySelector(`input[name="eventType"][value="${e.type}"]`).checked = true;
    new bootstrap.Modal(document.getElementById('modalNewEvent')).show();
  } catch(err) { toast('error', 'No se pudo cargar el evento'); }
}

async function resolveEvent(id) {
  const confirm = await Swal.fire({
    title: '¿Marcar como resuelto?',
    text: 'Se calculará la duración del evento automáticamente.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#3fb950',
    cancelButtonColor: '#484f58',
    confirmButtonText: 'Sí, resolver',
    cancelButtonText: 'Cancelar',
  });
  if (!confirm.isConfirmed) return;
  try {
    const res = await axios.post(`${APP_URL}/api/events.php`, { action: 'resolve', id });
    if (res.data.success) { toast('success', `✅ Resuelto — ${res.data.duration_fmt}`); loadEvents(); }
    else { toast('error', res.data.message); }
  } catch(e) { toast('error', 'Error al resolver evento'); }
}

async function deleteEvent(id) {
  if (!await confirmDelete('Este evento será eliminado permanentemente.')) return;
  try {
    const res = await axios.post(`${APP_URL}/api/events.php`, { action: 'delete', id });
    if (res.data.success) { toast('success', 'Evento eliminado'); loadEvents(); }
    else { toast('error', res.data.message); }
  } catch(e) { toast('error', 'Error al eliminar'); }
}

document.querySelectorAll('.chip-btn').forEach(btn => {
  btn.addEventListener('click', function() {
    document.querySelectorAll('.chip-btn').forEach(b => b.classList.remove('active'));
    this.classList.add('active');
    activeFilter = this.dataset.filter;
    renderTable(allEvents);
  });
});

document.getElementById('filterFrom').addEventListener('change', loadEvents);
document.getElementById('filterTo').addEventListener('change',   loadEvents);
document.getElementById('btnClearDate').addEventListener('click', () => {
  document.getElementById('filterFrom').value = '';
  document.getElementById('filterTo').value   = '';
  loadEvents();
});

document.addEventListener('DOMContentLoaded', loadEvents);
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
