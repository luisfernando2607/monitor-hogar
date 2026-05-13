// ============================================================
// assets/js/devices.js — Lógica de dispositivos en red
// Sistema de Monitoreo Doméstico
// ============================================================

// ---- Iconos por tipo de dispositivo ----
function deviceIcon(type) {
  const map = {
    pc:       'bi-pc-display',
    laptop:   'bi-laptop',
    phone:    'bi-phone',
    tablet:   'bi-tablet',
    router:   'bi-router',
    smart_tv: 'bi-tv',
    other:    'bi-hdd-network',
  };
  return map[type] || 'bi-hdd-network';
}

// ---- Nombre legible del tipo ----
function deviceTypeName(type) {
  const map = {
    pc: 'PC', laptop: 'Laptop', phone: 'Celular',
    tablet: 'Tablet', router: 'Router', smart_tv: 'Smart TV', other: 'Otro'
  };
  return map[type] || type;
}

// ---- Card HTML de un dispositivo ----
function buildDeviceCard(d) {
  return `
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
      <div class="device-card">
        <div class="d-flex align-items-start justify-content-between mb-2">
          <div class="device-type-icon">
            <i class="bi ${deviceIcon(d.type)} text-accent"></i>
          </div>
          <div class="d-flex flex-column align-items-end gap-1">
            <span class="d-flex align-items-center gap-1" style="font-size:.7rem;">
              <span class="device-status ${d.online == 1 ? 'device-online' : 'device-offline'}"></span>
              ${d.online == 1
                ? '<span class="text-online fw-semibold">Online</span>'
                : '<span class="text-muted">Offline</span>'}
            </span>
            ${d.trusted == 1
              ? '<span class="badge badge-resuelto" style="font-size:.65rem;"><i class="bi bi-shield-check me-1"></i>Confianza</span>'
              : '<span class="badge badge-otro" style="font-size:.65rem;">Desconocido</span>'}
          </div>
        </div>

        <div class="fw-semibold" style="font-size:.9rem; margin-bottom:.15rem;">
          ${d.alias || d.hostname || 'Sin nombre'}
        </div>
        <div class="font-mono text-accent" style="font-size:.78rem;">${d.ip}</div>
        ${d.mac    ? `<div class="text-muted font-mono" style="font-size:.65rem;">${d.mac}</div>` : ''}
        ${d.vendor ? `<div class="text-muted" style="font-size:.7rem; margin-top:.1rem;">${d.vendor}</div>` : ''}

        <div class="text-muted mt-2" style="font-size:.68rem;">
          <i class="bi bi-clock me-1"></i>${d.last_seen_fmt || 'Nunca'}
        </div>

        <div class="d-flex gap-1 mt-2 pt-2" style="border-top:1px solid var(--border-color);">
          <button class="btn btn-sm btn-outline-secondary flex-fill"
            onclick="openEditDevice(${d.id}, '${(d.alias||'').replace(/'/g,"\\'")}', '${d.type}', ${d.trusted})">
            <i class="bi bi-pencil"></i>
          </button>
          <button class="btn btn-sm btn-outline-info flex-fill"
            onclick="openDeviceHistory(${d.id}, '${(d.alias || d.hostname || d.ip).replace(/'/g,"\\'")}')">
            <i class="bi bi-clock-history"></i>
          </button>
          <button class="btn btn-sm btn-outline-danger"
            onclick="removeDevice(${d.id})">
            <i class="bi bi-trash"></i>
          </button>
        </div>
      </div>
    </div>`;
}

// ---- Fila HTML de tabla ----
function buildDeviceRow(d) {
  return `
    <tr>
      <td class="font-mono text-accent small">${d.ip}</td>
      <td class="font-mono text-muted" style="font-size:.7rem;">${d.mac || '—'}</td>
      <td>
        <div class="fw-semibold small">${d.alias || d.hostname || '—'}</div>
        ${d.vendor ? `<div class="text-muted" style="font-size:.68rem;">${d.vendor}</div>` : ''}
      </td>
      <td><span class="badge bg-secondary" style="font-size:.68rem;">${deviceTypeName(d.type)}</span></td>
      <td>
        <div class="d-flex align-items-center gap-1">
          <span class="device-status ${d.online == 1 ? 'device-online' : 'device-offline'}"></span>
          <span style="font-size:.78rem;">${d.online == 1 ? 'Online' : 'Offline'}</span>
        </div>
      </td>
      <td class="text-muted small">${d.last_seen_fmt || '—'}</td>
      <td>
        <div class="d-flex gap-1">
          <button class="btn btn-sm btn-outline-secondary"
            onclick="openEditDevice(${d.id},'${(d.alias||'').replace(/'/g,"\\'")}','${d.type}',${d.trusted})">
            <i class="bi bi-pencil"></i>
          </button>
          <button class="btn btn-sm btn-outline-info"
            onclick="openDeviceHistory(${d.id},'${(d.alias||d.hostname||d.ip).replace(/'/g,"\\'")}')">
            <i class="bi bi-clock-history"></i>
          </button>
        </div>
      </td>
    </tr>`;
}

// ---- Abrir modal edición ----
function openEditDevice(id, alias, type, trusted) {
  document.getElementById('editDeviceId').value        = id;
  document.getElementById('editDeviceAlias').value     = alias;
  document.getElementById('editDeviceType').value      = type;
  document.getElementById('editDeviceTrusted').checked = trusted == 1;
  new bootstrap.Modal(document.getElementById('modalEditDevice')).show();
}

// ---- Guardar edición ----
async function saveDevice() {
  const id      = document.getElementById('editDeviceId').value;
  const alias   = document.getElementById('editDeviceAlias').value.trim();
  const type    = document.getElementById('editDeviceType').value;
  const trusted = document.getElementById('editDeviceTrusted').checked ? 1 : 0;
  try {
    const res = await axios.post(`${APP_URL}/api/devices.php`, { action: 'update', id, alias, type, trusted });
    if (res.data.success) {
      bootstrap.Modal.getInstance(document.getElementById('modalEditDevice')).hide();
      toast('success', '✅ Dispositivo actualizado');
      if (typeof loadDevicesPage === 'function') loadDevicesPage();
    } else { toast('error', res.data.message || 'Error al guardar'); }
  } catch(e) { toast('error', 'Error de red'); }
}

// ---- Historial de conexiones ----
async function openDeviceHistory(id, name) {
  const bodyEl = document.getElementById('deviceHistoryBody');
  const titleEl = document.getElementById('deviceHistoryTitle');
  if (titleEl) titleEl.textContent = name;
  bodyEl.innerHTML = '<div class="text-center text-muted py-3"><span class="spinner-border spinner-border-sm"></span> Cargando...</div>';
  new bootstrap.Modal(document.getElementById('modalDeviceHistory')).show();

  try {
    const res  = await axios.get(`${APP_URL}/api/devices.php?action=history&id=${id}&limit=20`);
    const logs = res.data.data || [];
    if (!logs.length) {
      bodyEl.innerHTML = '<div class="text-muted text-center py-3"><i class="bi bi-inbox me-2"></i>Sin historial</div>';
      return;
    }
    bodyEl.innerHTML = logs.map(l => `
      <div class="d-flex align-items-center gap-2 py-2" style="border-bottom:1px solid rgba(48,54,61,.6);">
        <i class="bi bi-${l.event === 'connected' ? 'plug-fill text-success' : 'plug text-muted'} fs-6"></i>
        <div class="flex-grow-1">
          <div class="small fw-semibold">${l.event === 'connected' ? 'Conectado' : 'Desconectado'}</div>
          <div class="text-muted font-mono" style="font-size:.68rem;">${l.logged_fmt}</div>
        </div>
        <div class="font-mono text-muted" style="font-size:.68rem;">${l.ip}</div>
      </div>`).join('');
  } catch(e) {
    bodyEl.innerHTML = '<div class="text-danger text-center py-2">Error al cargar historial</div>';
  }
}

// ---- Eliminar dispositivo ----
async function removeDevice(id) {
  if (!await confirmDelete('Este dispositivo y su historial serán eliminados permanentemente.')) return;
  try {
    const res = await axios.post(`${APP_URL}/api/devices.php`, { action: 'delete', id });
    if (res.data.success) {
      toast('success', 'Dispositivo eliminado');
      if (typeof loadDevicesPage === 'function') loadDevicesPage();
    } else { toast('error', res.data.message || 'Error al eliminar'); }
  } catch(e) { toast('error', 'Error de red'); }
}

// ---- Escanear red ----
async function scanNetwork(btnEl) {
  if (btnEl) {
    btnEl.disabled = true;
    btnEl.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Escaneando...';
  }
  try {
    const res = await axios.post(`${APP_URL}/api/devices.php`, { action: 'scan' });
    if (res.data.success) {
      toast('success', `� ${res.data.message}`);
      if (typeof loadDevicesPage === 'function') loadDevicesPage();
    } else {
      toast('error', res.data.message || 'No se pudo escanear');
    }
  } catch(e) { toast('error', 'Error al escanear la red'); }
  finally {
    if (btnEl) {
      btnEl.disabled = false;
      btnEl.innerHTML = '<i class="bi bi-radar me-1"></i> Escanear red';
    }
  }
}
