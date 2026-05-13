<?php
// ============================================================
// pages/users.php — Gestión de usuarios (solo admin)
// Sistema de Monitoreo Doméstico
// ============================================================
$pageTitle   = 'Usuarios';
$breadcrumbs = [
    ['label' => 'Inicio', 'url' => ''],
    ['label' => 'Usuarios'],
];
require_once dirname(__DIR__) . '/includes/layout.php';

// Solo admin puede entrar
requireAdmin();

$breadcrumbs[0]['url'] = APP_URL . '/pages/dashboard.php';

// Contadores para las stat cards
$db     = getDB();
$counts = $db->query("
    SELECT
        COUNT(*)                        AS total,
        SUM(role = 'admin')             AS admins,
        SUM(role = 'viewer')            AS viewers,
        SUM(active = 1)                 AS activos,
        SUM(active = 0)                 AS inactivos,
        SUM(last_login IS NOT NULL)     AS con_login
    FROM users
")->fetch();
?>

<!-- ============================================================
     CABECERA
     ============================================================ -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
  <div>
    <h4 class="fw-700 ls-tight mb-0">
      <i class="bi bi-people me-2 text-accent"></i>Usuarios
    </h4>
    <p class="text-muted small mb-0">Gestión de acceso al sistema de monitoreo</p>
  </div>
  <button class="btn btn-primary fw-semibold" id="btnNewUser">
    <i class="bi bi-person-plus me-1"></i> Nuevo usuario
  </button>
</div>

<!-- ============================================================
     STAT CARDS
     ============================================================ -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card text-center">
      <div class="stat-value ls-tight"><?= $counts['total'] ?></div>
      <div class="stat-label mt-1">Total usuarios</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card text-center">
      <div class="stat-value ls-tight text-success"><?= $counts['activos'] ?></div>
      <div class="stat-label mt-1">Activos</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card text-center">
      <div class="stat-value ls-tight text-accent"><?= $counts['admins'] ?></div>
      <div class="stat-label mt-1">Administradores</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card text-center">
      <div class="stat-value ls-tight text-warning"><?= $counts['inactivos'] ?></div>
      <div class="stat-label mt-1">Inactivos</div>
    </div>
  </div>
</div>

<!-- ============================================================
     FILTROS CHIP
     ============================================================ -->
<div class="d-flex flex-wrap gap-2 mb-3">
  <button class="btn btn-sm chip-btn active" data-ufilter="all">
    Todos <span class="badge bg-secondary ms-1"><?= $counts['total'] ?></span>
  </button>
  <button class="btn btn-sm chip-btn" data-ufilter="admin">
    <i class="bi bi-shield-fill text-accent me-1"></i>Admin
    <span class="badge bg-secondary ms-1"><?= $counts['admins'] ?></span>
  </button>
  <button class="btn btn-sm chip-btn" data-ufilter="viewer">
    <i class="bi bi-eye text-muted me-1"></i>Viewer
    <span class="badge bg-secondary ms-1"><?= $counts['viewers'] ?></span>
  </button>
  <div class="vr mx-1"></div>
  <button class="btn btn-sm chip-btn" data-ufilter="active">
    <span class="dot-online" style="width:7px;height:7px;border-radius:50%;display:inline-block;margin-right:4px;"></span>
    Activos <span class="badge bg-secondary ms-1"><?= $counts['activos'] ?></span>
  </button>
  <button class="btn btn-sm chip-btn" data-ufilter="inactive">
    <span class="dot-offline" style="width:7px;height:7px;border-radius:50%;display:inline-block;margin-right:4px;"></span>
    Inactivos <span class="badge bg-secondary ms-1"><?= $counts['inactivos'] ?></span>
  </button>
</div>

<!-- ============================================================
     TABLA DE USUARIOS
     ============================================================ -->
<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0" id="usersTable">
        <thead>
          <tr>
            <th style="width:40px;">#</th>
            <th>Usuario</th>
            <th>Email</th>
            <th style="width:110px;">Rol</th>
            <th style="width:100px;">Estado</th>
            <th style="width:160px;">Último login</th>
            <th style="width:160px;">Creado</th>
            <th style="width:120px;">Acciones</th>
          </tr>
        </thead>
        <tbody id="usersBody">
          <tr>
            <td colspan="8" class="text-center text-muted py-4">
              <span class="spinner-border spinner-border-sm me-2"></span>Cargando usuarios...
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ============================================================
     MODAL CREAR / EDITAR USUARIO
     ============================================================ -->
<div class="modal fade" id="modalUser" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">

      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" id="modalUserTitle">
          <i class="bi bi-person-plus me-2 text-accent"></i>Nuevo usuario
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <input type="hidden" id="userId">

        <!-- Username -->
        <div class="mb-3">
          <label class="form-label text-muted small fw-semibold">NOMBRE DE USUARIO</label>
          <input type="text" class="form-control" id="userUsername"
                 placeholder="Ej: juan_perez" autocomplete="off" maxlength="50">
          <div class="invalid-feedback" id="errUsername"></div>
        </div>

        <!-- Email -->
        <div class="mb-3">
          <label class="form-label text-muted small fw-semibold">EMAIL</label>
          <input type="email" class="form-control" id="userEmail"
                 placeholder="usuario@ejemplo.com" autocomplete="off" maxlength="100">
          <div class="invalid-feedback" id="errEmail"></div>
        </div>

        <!-- Password -->
        <div class="mb-3" id="passwordGroup">
          <label class="form-label text-muted small fw-semibold" id="passwordLabel">
            CONTRASEÑA
          </label>
          <div class="input-group">
            <input type="password" class="form-control" id="userPassword"
                   placeholder="Mínimo 6 caracteres" autocomplete="new-password">
            <button class="btn btn-outline-secondary" type="button" id="btnTogglePass" tabindex="-1">
              <i class="bi bi-eye"></i>
            </button>
          </div>
          <div class="form-text text-muted" id="passwordHint" style="font-size:.72rem;">
            Dejar vacío para no cambiar la contraseña
          </div>
          <div class="invalid-feedback" id="errPassword"></div>
        </div>

        <!-- Rol + Estado en fila -->
        <div class="row g-3 mb-1">
          <div class="col-6">
            <label class="form-label text-muted small fw-semibold">ROL</label>
            <select class="form-select" id="userRole">
              <option value="viewer">👁️ Viewer</option>
              <option value="admin">🛡️ Admin</option>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label text-muted small fw-semibold">ESTADO</label>
            <div class="form-control d-flex align-items-center gap-2" style="cursor:pointer;"
                 onclick="document.getElementById('userActive').click()">
              <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="userActive" checked>
              </div>
              <span id="userActiveLabel" class="small fw-semibold text-success">Activo</span>
            </div>
          </div>
        </div>

      </div><!-- /.modal-body -->

      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary fw-semibold" id="btnSaveUser">
          <i class="bi bi-save me-1"></i>Guardar
        </button>
      </div>

    </div>
  </div>
</div>

<!-- ============================================================
     MODAL VER DETALLES
     ============================================================ -->
<div class="modal fade" id="modalUserView" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" id="viewUserTitle">Detalle de usuario</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="viewUserBody"></div>
      <div class="modal-footer border-0 pt-0">
        <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
        <button class="btn btn-outline-warning btn-sm" id="btnEditFromView">
          <i class="bi bi-pencil me-1"></i>Editar
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ============================================================
     ESTILOS LOCALES
     ============================================================ -->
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
.user-avatar-sm {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: .75rem;
  font-weight: 700;
  flex-shrink: 0;
  color: #fff;
}
</style>

<!-- ============================================================
     JAVASCRIPT
     ============================================================ -->
<script>
const APP_URL   = '<?= APP_URL ?>';
let allUsers    = [];
let userFilter  = 'all';

// ---- Avatar color según username ----
function avatarColor(name) {
  const colors = ['#58a6ff','#3fb950','#f85149','#d29922','#bc8cff','#39d0d8','#ffa657'];
  let hash = 0;
  for (let i = 0; i < name.length; i++) hash = name.charCodeAt(i) + ((hash << 5) - hash);
  return colors[Math.abs(hash) % colors.length];
}

// ---- Filtrar localmente ----
function filterUsers() {
  if (userFilter === 'admin')    return allUsers.filter(u => u.role === 'admin');
  if (userFilter === 'viewer')   return allUsers.filter(u => u.role === 'viewer');
  if (userFilter === 'active')   return allUsers.filter(u => u.active == 1);
  if (userFilter === 'inactive') return allUsers.filter(u => u.active == 0);
  return allUsers;
}

// ---- Render tabla ----
function renderUsers() {
  const list  = filterUsers();
  const tbody = document.getElementById('usersBody');
  const myId  = <?= (int)($_SESSION['user_id'] ?? 0) ?>;

  if (!list.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4"><i class="bi bi-inbox me-2"></i>Sin usuarios</td></tr>';
    return;
  }

  tbody.innerHTML = list.map(u => {
    const initials = u.username.substring(0, 2).toUpperCase();
    const isMe     = u.id == myId;
    const roleBadge = u.role === 'admin'
      ? '<span class="badge" style="background:rgba(88,166,255,.15);color:#58a6ff;border:1px solid rgba(88,166,255,.3);"><i class="bi bi-shield-fill me-1"></i>Admin</span>'
      : '<span class="badge bg-secondary"><i class="bi bi-eye me-1"></i>Viewer</span>';
    const activeBadge = u.active == 1
      ? '<span class="badge badge-resuelto">Activo</span>'
      : '<span class="badge badge-activo">Inactivo</span>';

    return `
      <tr>
        <td class="text-muted font-mono small">#${u.id}</td>
        <td>
          <div class="d-flex align-items-center gap-2">
            <div class="user-avatar-sm" style="background:${avatarColor(u.username)}">
              ${initials}
            </div>
            <div>
              <div class="fw-semibold small">
                ${u.username}
                ${isMe ? '<span class="badge bg-secondary ms-1" style="font-size:.6rem;">Tú</span>' : ''}
              </div>
            </div>
          </div>
        </td>
        <td class="small text-muted">${u.email}</td>
        <td>${roleBadge}</td>
        <td>${activeBadge}</td>
        <td class="small text-muted">${u.last_login_fmt || '<span class="text-muted">Nunca</span>'}</td>
        <td class="small text-muted">${u.created_fmt}</td>
        <td>
          <div class="d-flex gap-1">
            <button class="btn btn-sm btn-outline-secondary" onclick="viewUser(${u.id})" title="Ver">
              <i class="bi bi-eye"></i>
            </button>
            <button class="btn btn-sm btn-outline-warning" onclick="editUser(${u.id})" title="Editar">
              <i class="bi bi-pencil"></i>
            </button>
            <button class="btn btn-sm btn-outline-${u.active ? 'danger' : 'success'}"
                    onclick="toggleActive(${u.id}, ${u.active})"
                    title="${u.active ? 'Desactivar' : 'Activar'}"
                    ${isMe ? 'disabled' : ''}>
              <i class="bi bi-${u.active ? 'person-slash' : 'person-check'}"></i>
            </button>
            <button class="btn btn-sm btn-outline-danger" onclick="deleteUser(${u.id})"
                    title="Eliminar" ${isMe ? 'disabled' : ''}>
              <i class="bi bi-trash"></i>
            </button>
          </div>
        </td>
      </tr>`;
  }).join('');
}

// ---- Cargar usuarios ----
async function loadUsers() {
  try {
    const res = await axios.get(`${APP_URL}/api/users.php?action=list`);
    allUsers  = res.data.data || [];
    renderUsers();
  } catch(e) {
    document.getElementById('usersBody').innerHTML =
      '<tr><td colspan="8" class="text-center text-danger py-4">Error al cargar usuarios</td></tr>';
  }
}

// ---- Ver detalle ----
async function viewUser(id) {
  try {
    const res = await axios.get(`${APP_URL}/api/users.php?action=get&id=${id}`);
    const u   = res.data.data;
    const initials = u.username.substring(0, 2).toUpperCase();

    document.getElementById('viewUserTitle').innerHTML = `
      <div class="d-flex align-items-center gap-2">
        <div class="user-avatar-sm" style="background:${avatarColor(u.username)}">${initials}</div>
        ${u.username}
      </div>`;

    document.getElementById('viewUserBody').innerHTML = `
      <dl class="row mb-0 small">
        <dt class="col-5 text-muted">Email</dt>
        <dd class="col-7">${u.email}</dd>
        <dt class="col-5 text-muted">Rol</dt>
        <dd class="col-7">${u.role === 'admin' ? '🛡️ Admin' : '👁️ Viewer'}</dd>
        <dt class="col-5 text-muted">Estado</dt>
        <dd class="col-7">${u.active ? '✅ Activo' : '❌ Inactivo'}</dd>
        <dt class="col-5 text-muted">Último login</dt>
        <dd class="col-7 font-mono">${u.last_login_fmt || '—'}</dd>
        <dt class="col-5 text-muted">Creado</dt>
        <dd class="col-7 font-mono">${u.created_fmt}</dd>
        <dt class="col-5 text-muted">Actualizado</dt>
        <dd class="col-7 font-mono">${u.updated_fmt}</dd>
      </dl>`;

    document.getElementById('btnEditFromView').onclick = () => {
      bootstrap.Modal.getInstance(document.getElementById('modalUserView')).hide();
      editUser(id);
    };

    new bootstrap.Modal(document.getElementById('modalUserView')).show();
  } catch(e) { toast('error', 'No se pudo cargar el usuario'); }
}

// ---- Abrir modal nuevo ----
document.getElementById('btnNewUser').addEventListener('click', () => {
  openModal();
});

function openModal(u = null) {
  clearErrors();
  document.getElementById('userId').value          = u ? u.id      : '';
  document.getElementById('userUsername').value    = u ? u.username : '';
  document.getElementById('userEmail').value       = u ? u.email    : '';
  document.getElementById('userPassword').value    = '';
  document.getElementById('userRole').value        = u ? u.role     : 'viewer';
  document.getElementById('userActive').checked    = u ? u.active == 1 : true;

  // Modo edición: password opcional
  const isEdit = !!u;
  document.getElementById('passwordLabel').textContent = isEdit ? 'NUEVA CONTRASEÑA' : 'CONTRASEÑA';
  document.getElementById('passwordHint').style.display = isEdit ? '' : 'none';
  document.getElementById('userPassword').placeholder = isEdit ? 'Dejar vacío para no cambiar' : 'Mínimo 6 caracteres';

  document.getElementById('modalUserTitle').innerHTML = isEdit
    ? '<i class="bi bi-pencil me-2 text-warning"></i>Editar usuario'
    : '<i class="bi bi-person-plus me-2 text-accent"></i>Nuevo usuario';

  syncActiveLabel();
  new bootstrap.Modal(document.getElementById('modalUser')).show();
}

// ---- Editar ----
async function editUser(id) {
  try {
    const res = await axios.get(`${APP_URL}/api/users.php?action=get&id=${id}`);
    openModal(res.data.data);
  } catch(e) { toast('error', 'No se pudo cargar el usuario'); }
}

// ---- Toggle activo ----
async function toggleActive(id, currentActive) {
  const action = currentActive ? 'desactivar' : 'activar';
  const confirm = await Swal.fire({
    title: `¿${action.charAt(0).toUpperCase() + action.slice(1)} usuario?`,
    icon:  'question',
    showCancelButton: true,
    confirmButtonColor: currentActive ? '#f85149' : '#3fb950',
    cancelButtonColor:  '#30363d',
    confirmButtonText:  `Sí, ${action}`,
    cancelButtonText:   'Cancelar',
    background: '#161b22',
    color: '#e6edf3',
  });
  if (!confirm.isConfirmed) return;

  try {
    const res = await axios.post(`${APP_URL}/api/users.php`, {
      action: 'toggle_active', id, active: currentActive ? 0 : 1
    });
    if (res.data.success) {
      toast('success', `Usuario ${currentActive ? 'desactivado' : 'activado'}`);
      loadUsers();
    } else { toast('error', res.data.message); }
  } catch(e) { toast('error', 'Error al cambiar estado'); }
}

// ---- Eliminar ----
async function deleteUser(id) {
  if (!await confirmDelete('El usuario será eliminado permanentemente.')) return;
  try {
    const res = await axios.post(`${APP_URL}/api/users.php`, { action: 'delete', id });
    if (res.data.success) { toast('success', 'Usuario eliminado'); loadUsers(); }
    else toast('error', res.data.message);
  } catch(e) { toast('error', 'Error al eliminar'); }
}

// ---- Guardar (crear / editar) ----
document.getElementById('btnSaveUser').addEventListener('click', async function () {
  clearErrors();
  const id       = document.getElementById('userId').value;
  const username = document.getElementById('userUsername').value.trim();
  const email    = document.getElementById('userEmail').value.trim();
  const password = document.getElementById('userPassword').value;
  const role     = document.getElementById('userRole').value;
  const active   = document.getElementById('userActive').checked ? 1 : 0;

  // Validación client-side
  let valid = true;
  if (!username) { showError('errUsername', 'El nombre de usuario es obligatorio'); valid = false; }
  if (!email || !email.includes('@')) { showError('errEmail', 'Email inválido'); valid = false; }
  if (!id && password.length < 6) { showError('errPassword', 'Mínimo 6 caracteres'); valid = false; }
  if (id && password && password.length < 6) { showError('errPassword', 'Mínimo 6 caracteres'); valid = false; }
  if (!valid) return;

  this.disabled = true;
  this.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Guardando...';

  try {
    const res = await axios.post(`${APP_URL}/api/users.php`, {
      action: id ? 'update' : 'create',
      id, username, email, password, role, active
    });

    if (res.data.success) {
      bootstrap.Modal.getInstance(document.getElementById('modalUser')).hide();
      toast('success', id ? '✅ Usuario actualizado' : '✅ Usuario creado');
      loadUsers();
    } else {
      // Mostrar errores del servidor
      const msg = res.data.message || 'Error al guardar';
      if (msg.toLowerCase().includes('username') || msg.toLowerCase().includes('usuario')) {
        showError('errUsername', msg);
      } else if (msg.toLowerCase().includes('email')) {
        showError('errEmail', msg);
      } else {
        toast('error', msg);
      }
    }
  } catch(e) { toast('error', 'Error de conexión'); }
  finally {
    this.disabled = false;
    this.innerHTML = '<i class="bi bi-save me-1"></i>Guardar';
  }
});

// ---- Helpers UI ----
function showError(fieldId, msg) {
  const el = document.getElementById(fieldId);
  if (!el) return;
  el.textContent = msg;
  el.style.display = 'block';
  // Marcar el input
  const input = el.previousElementSibling?.querySelector('input') || el.previousElementSibling;
  if (input) input.classList.add('is-invalid');
}

function clearErrors() {
  document.querySelectorAll('.invalid-feedback').forEach(el => {
    el.style.display = 'none';
    el.textContent   = '';
  });
  document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
}

function syncActiveLabel() {
  const checked = document.getElementById('userActive').checked;
  const label   = document.getElementById('userActiveLabel');
  label.textContent = checked ? 'Activo' : 'Inactivo';
  label.className   = `small fw-semibold ${checked ? 'text-success' : 'text-danger'}`;
}

document.getElementById('userActive').addEventListener('change', syncActiveLabel);

// ---- Toggle ver contraseña ----
document.getElementById('btnTogglePass').addEventListener('click', function () {
  const input = document.getElementById('userPassword');
  const icon  = this.querySelector('i');
  if (input.type === 'password') {
    input.type   = 'text';
    icon.className = 'bi bi-eye-slash';
  } else {
    input.type   = 'password';
    icon.className = 'bi bi-eye';
  }
});

// ---- Filtros chip ----
document.querySelectorAll('[data-ufilter]').forEach(btn => {
  btn.addEventListener('click', function () {
    document.querySelectorAll('[data-ufilter]').forEach(b => b.classList.remove('active'));
    this.classList.add('active');
    userFilter = this.dataset.ufilter;
    renderUsers();
  });
});

// ---- Cargar al inicio ----
document.addEventListener('DOMContentLoaded', loadUsers);
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
