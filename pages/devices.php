<?php
// ============================================================
// pages/devices.php — Dispositivos en la red
// Sistema de Monitoreo Doméstico
// ============================================================

$pageTitle   = 'Dispositivos';
$breadcrumbs = [
    ['label' => 'Inicio', 'url' => ''],
    ['label' => 'Dispositivos'],
];
require_once dirname(__DIR__) . '/includes/layout.php';
$breadcrumbs[0]['url'] = APP_URL . '/pages/dashboard.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
  <div>
    <h4 class="fw-700 ls-tight mb-0"><i class="bi bi-router me-2 text-success"></i>Dispositivos</h4>
    <p class="text-muted small mb-0">Equipos detectados en la red local</p>
  </div>
  <?php if (isAdmin()): ?>
  <button class="btn btn-success fw-semibold" id="btnScanNetwork">
    <i class="bi bi-radar me-1"></i> Escanear red
  </button>
  <?php endif; ?>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card text-center">
      <div class="stat-value ls-tight text-success" id="statOnline">—</div>
      <div class="stat-label mt-1">Online ahora</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card text-center">
      <div class="stat-value ls-tight" id="statTotal">—</div>
      <div class="stat-label mt-1">Detectados</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card text-center">
      <div class="stat-value ls-tight text-accent" id="statTrusted">—</div>
      <div class="stat-label mt-1">De confianza</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card text-center">
      <div class="stat-value ls-tight text-warning" id="statUnknown">—</div>
      <div class="stat-label mt-1">Desconocidos</div>
    </div>
  </div>
</div>

<ul class="nav nav-pills mb-3 gap-1" id="deviceTabs">
  <li class="nav-item">
    <button class="nav-link active" id="tabCards" onclick="switchTab('cards')">
      <i class="bi bi-grid me-1"></i>Tarjetas
    </button>
  </li>
  <li class="nav-item">
    <button class="nav-link" id="tabTable" onclick="switchTab('table')">
      <i class="bi bi-table me-1"></i>Tabla
    </button>
  </li>
  <li class="ms-auto">
    <div class="d-flex gap-2 align-items-center">
      <button class="btn btn-sm chip-btn active" data-dfilter="all">Todos</button>
      <button class="btn btn-sm chip-btn" data-dfilter="online">
        <span class="device-online" style="width:7px;height:7px;border-radius:50%;display:inline-block;margin-right:4px;"></span>Online
      </button>
      <button class="btn btn-sm chip-btn" data-dfilter="trusted">
        <i class="bi bi-shield-check text-accent me-1"></i>Confianza
      </button>
      <button class="btn btn-sm chip-btn" data-dfilter="unknown">
        <i class="bi bi-question-circle text-warning me-1"></i>Desconocidos
      </button>
    </div>
  </li>
</ul>

<div id="viewCards">
  <div class="row g-3" id="devicesGrid">
    <div class="col-12 text-center text-muted py-4">
      <span class="spinner-border spinner-border-sm me-2"></span>Escaneando red...
    </div>
  </div>
</div>

<div id="viewTable" style="display:none;">
  <div class="card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0" id="devicesTable">
          <thead>
            <tr>
              <th>IP</th><th>MAC</th><th>Alias / Hostname</th>
              <th>Fabricante</th><th>Tipo</th><th>Estado</th>
              <th>Última vez</th><th>Acciones</th>
            </tr>
          </thead>
          <tbody id="devicesTableBody"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal editar -->
<div class="modal fade" id="modalEditDevice" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold"><i class="bi bi-pencil me-2"></i>Editar dispositivo</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="editDeviceId">
        <div class="mb-3 p-2 rounded-2" style="background:rgba(255,255,255,0.04);font-size:.82rem;">
          <div class="d-flex gap-3">
            <div>
              <div class="text-muted" style="font-size:.7rem;">IP</div>
              <div class="font-mono text-accent fw-semibold" id="editDeviceIp">—</div>
            </div>
            <div>
              <div class="text-muted" style="font-size:.7rem;">MAC</div>
              <div class="font-mono" id="editDeviceMac">—</div>
            </div>
            <div>
              <div class="text-muted" style="font-size:.7rem;">Fabricante</div>
              <div id="editDeviceVendor">—</div>
            </div>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label text-muted small fw-semibold">ALIAS</label>
          <input type="text" class="form-control" id="editDeviceAlias" placeholder="Ej: PC Escritorio, iPhone">
        </div>
        <div class="mb-3">
          <label class="form-label text-muted small fw-semibold">TIPO</label>
<select class="form-select" id="editDeviceType">
  <option value="other">❓ Desconocido</option>
  <option value="pc">🖥️ PC Escritorio</option>
  <option value="laptop">💻 Laptop</option>
  <option value="phone">📱 Celular</option>
  <option value="tablet">🧾 Tablet</option>
  <option value="router">📡 Router / AP</option>
  <option value="smart_tv">📺 Smart TV</option>
  <option value="camera">📷 Cámara</option>
</select>
        </div>
        <div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" id="editDeviceTrusted">
          <label class="form-check-label" for="editDeviceTrusted">Dispositivo de confianza</label>
        </div>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary fw-semibold" id="btnSaveDevice">
          <i class="bi bi-save me-1"></i>Guardar
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal historial -->
<div class="modal fade" id="modalDeviceHistory" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold"><i class="bi bi-clock-history me-2"></i>Historial</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="deviceHistoryBody">
        <div class="text-center text-muted py-3"><span class="spinner-border spinner-border-sm"></span></div>
      </div>
    </div>
  </div>
</div>

<style>
.chip-btn {
  background:rgba(255,255,255,0.04);border:1px solid var(--border-color);
  color:var(--text-muted);border-radius:20px;font-size:.78rem;padding:.25rem .75rem;transition:all .15s;
}
.chip-btn:hover,.chip-btn.active {
  background:rgba(88,166,255,0.12);border-color:var(--accent-blue);color:var(--text-primary);
}
.device-card {
  background:var(--bg-card);border:1px solid var(--border-color);
  border-radius:var(--radius);padding:1rem;transition:border-color .15s,transform .15s;
}
.device-card:hover{border-color:var(--accent-blue);transform:translateY(-2px);}
.device-card .device-type-icon {
  width:48px;height:48px;border-radius:12px;
  background:rgba(88,166,255,0.1);display:flex;align-items:center;justify-content:center;font-size:1.4rem;
}
</style>

<script>
const APP_URL    = '<?= APP_URL ?>';
let allDevices   = [];
let deviceFilter = 'all';
let currentView  = 'cards';

function escHtml(str) {
  return String(str ?? '')
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function deviceIcon(type) {
  var map = {
    router:'bi-router', pc:'bi-pc-display', laptop:'bi-laptop',
    phone:'bi-phone', tablet:'bi-tablet', smart_tv:'bi-tv',
    printer:'bi-printer', camera:'bi-camera-video', other:'bi-hdd-network',
  };
  return map[type] || 'bi-hdd-network';
}

function renderCards(list) {
  const grid = document.getElementById('devicesGrid');
  if (!list.length) {
    grid.innerHTML = '<div class="col-12 text-center text-muted py-4"><i class="bi bi-wifi-off fs-3 d-block mb-2"></i>No hay dispositivos</div>';
    return;
  }
  grid.innerHTML = list.map(d => `
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
      <div class="device-card">
        <div class="d-flex align-items-start justify-content-between mb-2">
          <div class="device-type-icon">
            <i class="bi ${deviceIcon(d.type)} text-accent"></i>
          </div>
          <div class="d-flex flex-column align-items-end gap-1">
            <span class="d-flex align-items-center gap-1" style="font-size:.7rem;">
              <span class="device-status ${d.online ? 'device-online' : 'device-offline'}"></span>
              ${d.online ? '<span class="text-success">Online</span>' : '<span class="text-muted">Offline</span>'}
            </span>
            ${d.trusted
              ? '<span class="badge badge-resuelto"><i class="bi bi-shield-check me-1"></i>Confianza</span>'
              : '<span class="badge bg-secondary">Desconocido</span>'}
          </div>
        </div>
        <div class="fw-semibold">${escHtml(d.alias || d.hostname || 'Sin nombre')}</div>
        <div class="font-mono text-accent" style="font-size:.75rem;">${escHtml(d.ip)}</div>
        ${d.mac    ? `<div class="text-muted font-mono" style="font-size:.66rem;">${escHtml(d.mac)}</div>` : ''}
        ${d.vendor ? `<div class="text-muted" style="font-size:.7rem;">${escHtml(d.vendor)}</div>` : ''}
        <div class="text-muted mt-1" style="font-size:.68rem;">
          <i class="bi bi-clock me-1"></i>${escHtml(d.last_seen_fmt || '—')}
        </div>
        <div class="d-flex gap-1 mt-2">
          <button class="btn btn-sm btn-outline-secondary flex-fill btn-edit" data-id="${d.id}">
            <i class="bi bi-pencil"></i>
          </button>
          <button class="btn btn-sm btn-outline-info flex-fill btn-history" data-id="${d.id}">
            <i class="bi bi-clock-history"></i>
          </button>
          <?php if (isAdmin()): ?>
          <button class="btn btn-sm btn-outline-danger btn-delete" data-id="${d.id}">
            <i class="bi bi-trash"></i>
          </button>
          <?php endif; ?>
        </div>
      </div>
    </div>`).join('');

  bindEvents();
}

function renderTable(list) {
  const tbody = document.getElementById('devicesTableBody');
  if (!list.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">Sin dispositivos</td></tr>';
    return;
  }
  tbody.innerHTML = list.map(d => `
    <tr>
      <td class="font-mono text-accent small">${escHtml(d.ip)}</td>
      <td class="font-mono text-muted" style="font-size:.72rem;">${escHtml(d.mac || '—')}</td>
      <td>
        <div class="fw-semibold small">${escHtml(d.alias || d.hostname || '—')}</div>
        ${d.vendor ? `<div class="text-muted" style="font-size:.68rem;">${escHtml(d.vendor)}</div>` : ''}
      </td>
      <td class="text-muted small">${escHtml(d.vendor || '—')}</td>
      <td><span class="badge bg-secondary">${escHtml(d.type || 'other')}</span></td>
      <td>
        <span class="d-flex align-items-center gap-1">
          <span class="device-status ${d.online ? 'device-online' : 'device-offline'}"></span>
          <span style="font-size:.75rem;">${d.online ? 'Online' : 'Offline'}</span>
        </span>
      </td>
      <td class="text-muted small">${escHtml(d.last_seen_fmt || '—')}</td>
      <td>
        <div class="d-flex gap-1">
          <button class="btn btn-sm btn-outline-secondary btn-edit" data-id="${d.id}">
            <i class="bi bi-pencil"></i>
          </button>
          <button class="btn btn-sm btn-outline-info btn-history" data-id="${d.id}">
            <i class="bi bi-clock-history"></i>
          </button>
        </div>
      </td>
    </tr>`).join('');

  bindEvents();
}

function bindEvents() {
  document.querySelectorAll('.btn-edit').forEach(btn => {
    btn.addEventListener('click', () => {
      const d = allDevices.find(x => x.id == btn.dataset.id);
      if (d) openEditModal(d);
    });
  });
  document.querySelectorAll('.btn-history').forEach(btn => {
    btn.addEventListener('click', () => viewHistory(btn.dataset.id));
  });
  document.querySelectorAll('.btn-delete').forEach(btn => {
    btn.addEventListener('click', () => deleteDevice(btn.dataset.id));
  });
}

function openEditModal(d) {
  document.getElementById('editDeviceId').value        = d.id    || '';
  document.getElementById('editDeviceAlias').value     = d.alias || '';
  document.getElementById('editDeviceType').value      = d.type  || 'other';
  document.getElementById('editDeviceTrusted').checked = !!d.trusted;
  document.getElementById('editDeviceIp').textContent     = d.ip     || '—';
  document.getElementById('editDeviceMac').textContent    = d.mac    || '—';
  document.getElementById('editDeviceVendor').textContent = d.vendor || '—';
  new bootstrap.Modal(document.getElementById('modalEditDevice')).show();
}

async function scanAndLoad(showToast = false) {
  document.getElementById('devicesGrid').innerHTML =
    '<div class="col-12 text-center text-muted py-4"><span class="spinner-border spinner-border-sm me-2"></span>Escaneando red...</div>';
  try {
    const scanRes = await axios.post(`${APP_URL}/api/devices.php`, { action: 'scan' });
    if (showToast && scanRes.data.message) toast('success', scanRes.data.message);
  } catch(e) {
    console.warn('Escaneo falló, usando datos de BD:', e.message);
  }
  await loadFromDB();
}

async function loadFromDB() {
  try {
    const [statsRes, devRes] = await Promise.all([
      axios.get(`${APP_URL}/api/devices.php?action=stats`),
      axios.get(`${APP_URL}/api/devices.php?action=list`),
    ]);
    const s = statsRes.data;
    document.getElementById('statOnline').textContent  = s.online  ?? '—';
    document.getElementById('statTotal').textContent   = s.total   ?? '—';
    document.getElementById('statTrusted').textContent = s.trusted ?? '—';
    document.getElementById('statUnknown').textContent = s.unknown ?? '—';
    allDevices = devRes.data.data || [];
    renderDevices();
  } catch(e) {
    console.error('Error cargando dispositivos:', e);
    document.getElementById('devicesGrid').innerHTML =
      '<div class="col-12 text-center text-danger py-4"><i class="bi bi-exclamation-triangle me-2"></i>Error al cargar dispositivos</div>';
  }
}

function filtered() {
  if (deviceFilter === 'online')  return allDevices.filter(d => d.online == 1);
  if (deviceFilter === 'trusted') return allDevices.filter(d => d.trusted == 1);
  if (deviceFilter === 'unknown') return allDevices.filter(d => d.trusted == 0);
  return allDevices;
}

function renderDevices() {
  const list = filtered();
  if (currentView === 'cards') renderCards(list);
  else renderTable(list);
}

function switchTab(view) {
  currentView = view;
  document.getElementById('viewCards').style.display = view === 'cards' ? '' : 'none';
  document.getElementById('viewTable').style.display = view === 'table' ? '' : 'none';
  document.getElementById('tabCards').classList.toggle('active', view === 'cards');
  document.getElementById('tabTable').classList.toggle('active', view === 'table');
  renderDevices();
}

document.getElementById('btnSaveDevice')?.addEventListener('click', async function() {
  const id      = document.getElementById('editDeviceId').value;
  const alias   = document.getElementById('editDeviceAlias').value.trim();
  const type    = document.getElementById('editDeviceType').value;
  const trusted = document.getElementById('editDeviceTrusted').checked ? 1 : 0;
  if (!id) { toast('error', 'Sin ID de dispositivo'); return; }
  try {
    const res = await axios.post(`${APP_URL}/api/devices.php`, { action:'update', id, alias, type, trusted });
    if (res.data.success) {
      bootstrap.Modal.getInstance(document.getElementById('modalEditDevice')).hide();
      toast('success', 'Dispositivo actualizado');
      await loadFromDB();
    } else { toast('error', res.data.message || 'Error al guardar'); }
  } catch(e) { toast('error', 'Error al guardar'); }
});

async function viewHistory(id) {
  if (!id) { toast('error', 'Sin historial'); return; }
  document.getElementById('deviceHistoryBody').innerHTML =
    '<div class="text-center text-muted py-3"><span class="spinner-border spinner-border-sm"></span></div>';
  new bootstrap.Modal(document.getElementById('modalDeviceHistory')).show();
  try {
    const res  = await axios.get(`${APP_URL}/api/devices.php?action=history&id=${id}&limit=15`);
    const logs = res.data.data || [];
    if (!logs.length) {
      document.getElementById('deviceHistoryBody').innerHTML = '<div class="text-muted text-center py-3">Sin historial</div>';
      return;
    }
    document.getElementById('deviceHistoryBody').innerHTML = logs.map(l => `
      <div class="d-flex align-items-center gap-2 py-1 border-bottom border-secondary border-opacity-25">
        <i class="bi bi-${l.event === 'connected' ? 'plug-fill text-success' : 'plug text-muted'}"></i>
        <div class="flex-grow-1">
          <div class="small fw-semibold">${l.event === 'connected' ? 'Conectado' : 'Desconectado'}</div>
          <div class="text-muted font-mono" style="font-size:.68rem;">${escHtml(l.logged_fmt)}</div>
        </div>
        <div class="font-mono text-muted" style="font-size:.68rem;">${escHtml(l.ip)}</div>
      </div>`).join('');
  } catch(e) {
    document.getElementById('deviceHistoryBody').innerHTML = '<div class="text-danger text-center">Error</div>';
  }
}

async function deleteDevice(id) {
  if (!await confirmDelete('Este dispositivo y su historial serán eliminados.')) return;
  try {
    const res = await axios.post(`${APP_URL}/api/devices.php`, { action:'delete', id });
    if (res.data.success) { toast('success', 'Dispositivo eliminado'); await loadFromDB(); }
    else toast('error', res.data.message || 'Error al eliminar');
  } catch(e) { toast('error', 'Error al eliminar'); }
}

document.getElementById('btnScanNetwork')?.addEventListener('click', async function() {
  this.disabled = true;
  this.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Escaneando...';
  try { await scanAndLoad(true); }
  finally {
    this.disabled = false;
    this.innerHTML = '<i class="bi bi-radar me-1"></i> Escanear red';
  }
});

document.querySelectorAll('[data-dfilter]').forEach(btn => {
  btn.addEventListener('click', function() {
    document.querySelectorAll('[data-dfilter]').forEach(b => b.classList.remove('active'));
    this.classList.add('active');
    deviceFilter = this.dataset.dfilter;
    renderDevices();
  });
});

document.addEventListener('DOMContentLoaded', () => scanAndLoad(false));
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
