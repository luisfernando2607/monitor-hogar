<?php
// ============================================================
// pages/cameras.php — Visor de cámaras A9 V720
// Sistema de Monitoreo Doméstico
// ============================================================
require_once dirname(__DIR__) . '/config/config.php';   // necesario antes de usar APP_URL

$pageTitle   = 'Cámaras';
$breadcrumbs = [
    ['label' => 'Inicio', 'url' => APP_URL . '/pages/dashboard.php'],
    ['label' => 'Cámaras'],
];
require_once dirname(__DIR__) . '/includes/layout.php';

// Leer config del servidor de cámaras
$camServerUrl = defined('CAM_SERVER_URL') ? CAM_SERVER_URL : 'http://127.0.0.1:8080';
$mqttHost     = defined('MQTT_HOST')      ? MQTT_HOST      : '127.0.0.1';
$mqttPort     = defined('MQTT_PORT')      ? MQTT_PORT      : 1883;
?>

<!-- ============================================================
     CABECERA
     ============================================================ -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
  <div>
    <h4 class="fw-700 ls-tight mb-0">
      <i class="bi bi-camera-video me-2" style="color:var(--accent-blue)"></i>Cámaras
    </h4>
    <p class="text-muted small mb-0">Vigilancia en tiempo real — A9 V720 Naxclow</p>
  </div>
  <div class="d-flex gap-2">
    <!-- Estado del servidor Python -->
    <div class="d-flex align-items-center gap-2 px-3 py-2 rounded-2"
         style="background:rgba(255,255,255,0.03);border:1px solid var(--border-color);font-size:.78rem;"
         id="serverStatusBadge">
      <span class="spinner-border spinner-border-sm" style="width:.7rem;height:.7rem;"></span>
      <span id="serverStatusText">Verificando servidor...</span>
    </div>
    <!-- Layout toggle -->
    <div class="btn-group btn-group-sm">
      <button class="btn btn-outline-secondary active" id="btnLayout2x2" title="2×2">
        <i class="bi bi-grid-3x3-gap"></i>
      </button>
      <button class="btn btn-outline-secondary" id="btnLayout1x1" title="Pantalla completa">
        <i class="bi bi-fullscreen"></i>
      </button>
    </div>
    <?php if (isAdmin()): ?>
    <button class="btn btn-sm btn-outline-secondary" id="btnRefreshCams">
      <i class="bi bi-arrow-clockwise me-1"></i>Actualizar
    </button>
    <?php endif; ?>
  </div>
</div>

<!-- ============================================================
     SETUP GUIDE — visible solo si el servidor está offline
     ============================================================ -->
<div id="setupGuide" class="card mb-4" style="display:none!important;">
  <div class="card-header">
    <i class="bi bi-info-circle me-2 text-info"></i>Guía de configuración inicial
  </div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-md-6">
        <h6 class="text-accent fw-semibold mb-2"><span class="badge bg-secondary me-2">1</span>Instalar dependencias</h6>
        <pre class="rounded p-2" style="background:var(--bg-input);font-size:.76rem;color:#93c5fd;">git clone https://github.com/intx82/a9-v720
cd a9-v720
pip install -r requirements.txt
sudo apt install mosquitto mosquitto-clients</pre>
      </div>
      <div class="col-12 col-md-6">
        <h6 class="text-accent fw-semibold mb-2"><span class="badge bg-secondary me-2">2</span>Configurar WiFi en cada cámara</h6>
        <pre class="rounded p-2" style="background:var(--bg-input);font-size:.76rem;color:#93c5fd;"># Conectar primero al AP de la cámara (Nax_XXXXX)
python3 src/a9_naxclow.py --set-wifi "TuRedWiFi" "contraseña"</pre>
      </div>
      <div class="col-12 col-md-6">
        <h6 class="text-accent fw-semibold mb-2"><span class="badge bg-secondary me-2">3</span>Redirigir DNS en el router</h6>
        <pre class="rounded p-2" style="background:var(--bg-input);font-size:.76rem;color:#93c5fd;"># En dnsmasq agregar:
address=/naxclow.com/<?= $_SERVER['SERVER_ADDR'] ?? '192.168.1.x' ?>

address=/naxclow.com.cn/<?= $_SERVER['SERVER_ADDR'] ?? '192.168.1.x' ?></pre>
      </div>
      <div class="col-12 col-md-6">
        <h6 class="text-accent fw-semibold mb-2"><span class="badge bg-secondary me-2">4</span>Iniciar el servidor falso</h6>
        <pre class="rounded p-2" style="background:var(--bg-input);font-size:.76rem;color:#93c5fd;">python3 src/a9_naxclow.py -s --proxy-port 8080
# O como servicio systemd (ver documentación)</pre>
      </div>
    </div>
  </div>
</div>

<!-- ============================================================
     GRID DE CÁMARAS
     ============================================================ -->
<div id="cameraGrid" class="row g-3">
  <!-- Skeleton loaders -->
  <?php for ($i = 0; $i < 4; $i++): ?>
  <div class="col-12 col-md-6 cam-col">
    <div class="camera-card skeleton-card">
      <div class="cam-feed-wrapper">
        <div class="cam-placeholder">
          <span class="spinner-border" style="width:2rem;height:2rem;border-width:.2em;color:rgba(56,189,248,0.4);"></span>
        </div>
      </div>
    </div>
  </div>
  <?php endfor; ?>
</div>

<!-- Sin cámaras -->
<div id="noCamerasMsg" style="display:none;" class="text-center py-5">
  <i class="bi bi-camera-video-off fs-1 text-muted d-block mb-3"></i>
  <p class="text-muted mb-1">No hay cámaras conectadas al servidor</p>
  <p class="text-muted small">Asegúrate de que las cámaras estén encendidas y en la red</p>
</div>

<!-- ============================================================
     MODAL — Configuración de cámara
     ============================================================ -->
<div class="modal fade" id="modalCamConfig" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold">
          <i class="bi bi-sliders me-2"></i>
          <span id="camConfigTitle">Configurar cámara</span>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="configCamId">

        <!-- Info readonly -->
        <div class="p-2 rounded-2 mb-3" style="background:rgba(255,255,255,0.03);border:1px solid var(--border-color);">
          <div class="row g-2 small">
            <div class="col-4">
              <div class="text-muted" style="font-size:.65rem;">ID</div>
              <div class="font-mono text-accent" id="cfgId">—</div>
            </div>
            <div class="col-4">
              <div class="text-muted" style="font-size:.65rem;">Firmware</div>
              <div class="font-mono small" id="cfgVersion">—</div>
            </div>
            <div class="col-4">
              <div class="text-muted" style="font-size:.65rem;">WiFi</div>
              <div class="small" id="cfgWifi">—</div>
            </div>
          </div>
        </div>

        <!-- Alias -->
        <div class="mb-3">
          <label class="form-label text-muted small fw-semibold">NOMBRE / ALIAS</label>
          <input type="text" class="form-control" id="cfgAlias" placeholder="Ej: Puerta principal, Jardín...">
        </div>

        <!-- Controles en tiempo real -->
        <div class="mb-3">
          <label class="form-label text-muted small fw-semibold">CONTROLES</label>
          <div class="d-flex flex-column gap-2">

            <div class="d-flex align-items-center justify-content-between p-2 rounded-2"
                 style="background:rgba(255,255,255,0.03);border:1px solid var(--border-color);">
              <div class="d-flex align-items-center gap-2 small">
                <i class="bi bi-moon-stars text-accent"></i>
                <div>
                  <div class="fw-semibold">Visión infrarroja (IR)</div>
                  <div class="text-muted" style="font-size:.7rem;">Ver en la oscuridad</div>
                </div>
              </div>
              <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="ctrlIrLed" onchange="sendCamCmd('IrLed', this.checked ? 1 : 0)">
              </div>
            </div>

            <div class="d-flex align-items-center justify-content-between p-2 rounded-2"
                 style="background:rgba(255,255,255,0.03);border:1px solid var(--border-color);">
              <div class="d-flex align-items-center gap-2 small">
                <i class="bi bi-lightbulb text-warning"></i>
                <div>
                  <div class="fw-semibold">LED de estado</div>
                  <div class="text-muted" style="font-size:.7rem;">Luz indicadora de encendido</div>
                </div>
              </div>
              <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="ctrlInstLed" onchange="sendCamCmd('instLed', this.checked ? 1 : 0)">
              </div>
            </div>

            <div class="d-flex align-items-center justify-content-between p-2 rounded-2"
                 style="background:rgba(255,255,255,0.03);border:1px solid var(--border-color);">
              <div class="d-flex align-items-center gap-2 small">
                <i class="bi bi-sd-card text-success"></i>
                <div>
                  <div class="fw-semibold">Grabar en SD</div>
                  <div class="text-muted" style="font-size:.7rem;">Grabación continua a tarjeta</div>
                </div>
              </div>
              <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="ctrlSdRec" onchange="sendCamCmd('sdCardReco', this.checked ? 1 : 0)">
              </div>
            </div>

            <div class="d-flex align-items-center justify-content-between p-2 rounded-2"
                 style="background:rgba(255,255,255,0.03);border:1px solid var(--border-color);">
              <div class="d-flex align-items-center gap-2 small">
                <i class="bi bi-person-bounding-box text-warning"></i>
                <div>
                  <div class="fw-semibold">Alerta de movimiento</div>
                  <div class="text-muted" style="font-size:.7rem;">Notificar al detectar movimiento</div>
                </div>
              </div>
              <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="ctrlMoveAlert" onchange="sendCamCmd('moveAlert', this.checked ? 1 : 0)">
              </div>
            </div>

          </div>
        </div>

        <!-- Zona de peligro -->
        <div class="mt-3">
          <label class="form-label text-muted small fw-semibold">ACCIONES</label>
          <div class="d-flex gap-2 flex-wrap">
            <button class="btn btn-sm btn-outline-warning" onclick="sendCamCmd('reboot', 1)">
              <i class="bi bi-arrow-clockwise me-1"></i>Reiniciar cámara
            </button>
            <button class="btn btn-sm btn-outline-info" onclick="takeCamSnapshot()">
              <i class="bi bi-camera me-1"></i>Capturar foto
            </button>
            <button class="btn btn-sm btn-outline-secondary" onclick="sendCamCmd('sdCardFormat', 1)">
              <i class="bi bi-sd-card me-1"></i>Formatear SD
            </button>
          </div>
        </div>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
        <button type="button" class="btn btn-primary fw-semibold" id="btnSaveAlias">
          <i class="bi bi-save me-1"></i>Guardar alias
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ============================================================
     MODAL — Snapshot fullscreen
     ============================================================ -->
<div class="modal fade" id="modalSnapshot" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold"><i class="bi bi-camera me-2"></i>Captura — <span id="snapCamName"></span></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center p-2">
        <img id="snapImage" src="" alt="Captura" class="img-fluid rounded-2" style="max-height:500px;width:100%;object-fit:contain;background:#000;">
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
        <a id="btnDownloadSnap" href="#" download="snapshot.jpg" class="btn btn-success fw-semibold">
          <i class="bi bi-download me-1"></i>Descargar
        </a>
      </div>
    </div>
  </div>
</div>

<!-- ============================================================
     ESTILOS DE LA PÁGINA
     ============================================================ -->
<style>
/* --- Camera card --- */
.camera-card {
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg);
  overflow: hidden;
  transition: var(--transition);
  position: relative;
}
.camera-card:hover { border-color: var(--border-hover); }
.camera-card.cam-online { border-color: rgba(56,189,248,0.2); }

/* Feed wrapper — aspect ratio 4:3 */
.cam-feed-wrapper {
  position: relative;
  width: 100%;
  padding-top: 75%;  /* 4:3 */
  background: #000;
  overflow: hidden;
}
.cam-feed-wrapper.wide { padding-top: 56.25%; } /* 16:9 */

.cam-feed {
  position: absolute;
  top: 0; left: 0;
  width: 100%; height: 100%;
  object-fit: cover;
  display: block;
}

.cam-placeholder {
  position: absolute;
  top: 0; left: 0; right: 0; bottom: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #060a10;
  flex-direction: column;
  gap: 10px;
}

/* Overlay de estado */
.cam-overlay-top {
  position: absolute;
  top: 0; left: 0; right: 0;
  padding: 8px 10px;
  background: linear-gradient(to bottom, rgba(0,0,0,0.75) 0%, transparent 100%);
  display: flex;
  align-items: center;
  justify-content: space-between;
  z-index: 10;
}
.cam-overlay-bottom {
  position: absolute;
  bottom: 0; left: 0; right: 0;
  padding: 8px 10px;
  background: linear-gradient(to top, rgba(0,0,0,0.85) 0%, transparent 100%);
  display: flex;
  align-items: center;
  justify-content: space-between;
  z-index: 10;
}

.cam-name {
  font-size: .75rem;
  font-weight: 600;
  color: #fff;
  text-shadow: 0 1px 3px rgba(0,0,0,0.8);
}

.cam-id {
  font-size: .62rem;
  color: rgba(255,255,255,0.6);
  font-family: 'IBM Plex Mono', monospace;
}

/* Live badge */
.live-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 2px 7px;
  border-radius: 99px;
  font-size: .6rem;
  font-weight: 700;
  letter-spacing: .05em;
  text-transform: uppercase;
  background: rgba(248,113,113,0.9);
  color: #fff;
  border: 1px solid rgba(255,255,255,0.2);
}
.live-badge::before {
  content: '';
  width: 5px; height: 5px;
  border-radius: 50%;
  background: #fff;
  animation: pulse-w 1s ease-in-out infinite;
}
@keyframes pulse-w {
  0%,100%{opacity:1;} 50%{opacity:.4;}
}

.cam-actions {
  display: flex;
  gap: 4px;
}
.cam-action-btn {
  width: 26px; height: 26px;
  border-radius: 5px;
  background: rgba(0,0,0,0.5);
  border: 1px solid rgba(255,255,255,0.15);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: .75rem;
  transition: background .15s;
  backdrop-filter: blur(4px);
}
.cam-action-btn:hover { background: rgba(56,189,248,0.4); }
.cam-action-btn.active { background: rgba(56,189,248,0.6); }

/* Skeleton */
.skeleton-card .cam-feed-wrapper {
  background: linear-gradient(90deg, #0f1624 25%, #16202f 50%, #0f1624 75%);
  background-size: 200% 100%;
  animation: shimmer 1.5s ease-in-out infinite;
}
@keyframes shimmer {
  0%{background-position:200% 0}
  100%{background-position:-200% 0}
}

/* Info bar debajo del feed */
.cam-info-bar {
  padding: 8px 12px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  border-top: 1px solid var(--border-color);
}

/* Offline overlay */
.cam-offline-overlay {
  position: absolute;
  top: 0; left: 0; right: 0; bottom: 0;
  background: rgba(6,10,16,0.85);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  z-index: 20;
  backdrop-filter: blur(2px);
}

/* Layout fullscreen */
.layout-fullscreen .cam-col {
  width: 100%;
  max-width: 100%;
  flex: 0 0 100%;
}

/* Server status */
.server-online  { color: var(--accent-green); }
.server-offline { color: var(--accent-red); }
</style>

<!-- ============================================================
     SCRIPTS
     ============================================================ -->
<script>
const APP_URL      = '<?= APP_URL ?>';
const CAM_SERVER   = '<?= $camServerUrl ?>';
let cameras        = [];     // lista de cámaras del servidor
let camAliases     = {};     // alias guardados localmente (localStorage)
let currentCamId   = null;   // cámara en el modal de config
let isFullscreen   = false;

// Cargar aliases guardados
try { camAliases = JSON.parse(localStorage.getItem('mh-cam-aliases') || '{}'); } catch(e) {}

// ============================================================
// SERVIDOR — verificar estado
// ============================================================
async function checkServer() {
  const badge = document.getElementById('serverStatusBadge');
  const text  = document.getElementById('serverStatusText');
  try {
    const res = await axios.get(`${APP_URL}/api/cameras.php?action=list`, { timeout: 4000 });
    if (res.data.success) {
      badge.style.borderColor = 'rgba(52,211,153,0.3)';
      badge.style.background  = 'rgba(52,211,153,0.07)';
      text.innerHTML = `<span class="server-online"><i class="bi bi-check-circle me-1"></i>Servidor activo</span>`;
      cameras = res.data.cameras || [];
      renderCameras();
    } else throw new Error();
  } catch(e) {
    badge.style.borderColor = 'rgba(248,113,113,0.3)';
    badge.style.background  = 'rgba(248,113,113,0.07)';
    text.innerHTML = `<span class="server-offline"><i class="bi bi-x-circle me-1"></i>Servidor offline</span>`;
    showSetupGuide();
    renderOfflinePlaceholders();
  }
}

function showSetupGuide() {
  document.getElementById('setupGuide').style.display = '';
  document.getElementById('setupGuide').style.setProperty('display', 'block', 'important');
}

// ============================================================
// RENDER — grid de cámaras
// ============================================================
function renderCameras() {
  const grid = document.getElementById('cameraGrid');
  const noMsg = document.getElementById('noCamerasMsg');

  if (!cameras.length) {
    grid.innerHTML = '';
    noMsg.style.display = '';
    return;
  }
  noMsg.style.display = 'none';

  // Asegurar exactamente 4 slots (cámaras reales + placeholders vacíos)
  const slots = [...cameras];
  while (slots.length < 4) slots.push(null);

  grid.innerHTML = slots.map((cam, idx) => {
    if (!cam) return `
      <div class="col-12 col-md-6 cam-col">
        <div class="camera-card" style="height:100%;">
          <div class="cam-feed-wrapper">
            <div class="cam-placeholder">
              <i class="bi bi-camera-video-off" style="font-size:2rem;color:rgba(255,255,255,0.12);"></i>
              <span style="font-size:.72rem;color:rgba(255,255,255,0.2);">Slot vacío</span>
            </div>
          </div>
        </div>
      </div>`;

    const alias  = camAliases[cam.id] || cam.name || `Cámara ${idx + 1}`;
    const status = cam.online !== false;
    const ir     = cam.info?.IrLed     || 0;
    const sd     = cam.info?.sdCardReco || 0;
    const led    = cam.info?.instLed   || 0;
    const batt   = cam.info?.devPower;
    const wifi   = cam.info?.wifiName;
    const ver    = cam.info?.version;
    const sdFree = cam.info?.SD_freeDisk;

    return `
    <div class="col-12 col-md-6 cam-col">
      <div class="camera-card ${status ? 'cam-online' : ''}">
        <div class="cam-feed-wrapper" id="wrapper-${cam.id}">

          ${status ? `
          <!-- Feed MJPEG en vivo -->
          <img
            class="cam-feed"
            id="feed-${cam.id}"
            src="${CAM_SERVER}/dev/${cam.id}/live"
            alt="${alias}"
            onerror="handleFeedError('${cam.id}')"
            onload="handleFeedLoad('${cam.id}')"
          >` : `
          <!-- Cámara offline -->
          <div class="cam-offline-overlay">
            <i class="bi bi-camera-video-off" style="font-size:2rem;color:rgba(255,255,255,0.3);"></i>
            <span style="font-size:.75rem;color:rgba(255,255,255,0.4);">Sin conexión</span>
          </div>`}

          <!-- Overlay superior -->
          <div class="cam-overlay-top">
            <div>
              <div class="cam-name">${alias}</div>
              <div class="cam-id">${cam.id}</div>
            </div>
            ${status ? '<span class="live-badge">Live</span>' : '<span class="badge bg-secondary" style="font-size:.6rem;">Offline</span>'}
          </div>

          <!-- Overlay inferior — controles rápidos -->
          <div class="cam-overlay-bottom">
            <div class="d-flex align-items-center gap-2" style="font-size:.68rem;color:rgba(255,255,255,0.55);">
              ${batt != null ? `<span><i class="bi bi-battery-half me-1"></i>${batt}%</span>` : ''}
              ${wifi ? `<span><i class="bi bi-wifi me-1"></i>${wifi}</span>` : ''}
              ${sdFree > 0 ? `<span><i class="bi bi-sd-card me-1"></i>${sdFree}MB</span>` : ''}
            </div>
            <div class="cam-actions">
              <!-- IR toggle -->
              <button class="cam-action-btn ${ir ? 'active' : ''}"
                      id="btn-ir-${cam.id}"
                      onclick="quickToggle('${cam.id}', 'IrLed', ${ir})"
                      title="Infrarrojo">
                <i class="bi bi-moon-stars"></i>
              </button>
              <!-- LED toggle -->
              <button class="cam-action-btn ${led ? 'active' : ''}"
                      id="btn-led-${cam.id}"
                      onclick="quickToggle('${cam.id}', 'instLed', ${led})"
                      title="LED">
                <i class="bi bi-lightbulb"></i>
              </button>
              <!-- Snapshot -->
              <button class="cam-action-btn"
                      onclick="openSnapshot('${cam.id}', '${alias}')"
                      title="Capturar foto">
                <i class="bi bi-camera"></i>
              </button>
              <!-- Config -->
              <button class="cam-action-btn"
                      onclick="openCamConfig('${cam.id}')"
                      title="Configurar">
                <i class="bi bi-sliders"></i>
              </button>
            </div>
          </div>
        </div>

        <!-- Info bar -->
        <div class="cam-info-bar">
          <div class="d-flex align-items-center gap-2" style="font-size:.72rem;">
            <span class="d-flex align-items-center gap-1">
              <span class="${status ? 'dot-online' : 'dot-offline'}"
                    style="width:7px;height:7px;border-radius:50%;display:inline-block;"></span>
              <span class="text-muted">${status ? 'Online' : 'Offline'}</span>
            </span>
            ${sd ? '<span class="badge bg-danger" style="font-size:.6rem;"><i class="bi bi-record-circle me-1"></i>Grabando</span>' : ''}
            ${ir ? '<span class="badge bg-secondary" style="font-size:.6rem;"><i class="bi bi-moon-stars me-1"></i>IR</span>' : ''}
            ${ver ? `<span class="font-mono text-muted" style="font-size:.63rem;">${ver}</span>` : ''}
          </div>
          <div class="d-flex gap-1">
            <button class="btn btn-sm btn-outline-secondary" style="padding:2px 8px;font-size:.72rem;"
                    onclick="openCamConfig('${cam.id}')">
              <i class="bi bi-gear"></i>
            </button>
          </div>
        </div>
      </div>
    </div>`;
  }).join('');
}

function renderOfflinePlaceholders() {
  const grid = document.getElementById('cameraGrid');
  grid.innerHTML = Array(4).fill(null).map((_, i) => `
    <div class="col-12 col-md-6 cam-col">
      <div class="camera-card">
        <div class="cam-feed-wrapper">
          <div class="cam-placeholder">
            <i class="bi bi-wifi-off" style="font-size:2rem;color:rgba(248,113,113,0.35);"></i>
            <span style="font-size:.72rem;color:rgba(255,255,255,0.2);">Servidor desconectado</span>
          </div>
        </div>
        <div class="cam-info-bar">
          <span class="text-muted small">Cámara ${i+1}</span>
        </div>
      </div>
    </div>`).join('');
}

// ============================================================
// FEED — manejo de errores del stream MJPEG
// ============================================================
function handleFeedError(camId) {
  const wrapper = document.getElementById(`wrapper-${camId}`);
  const feed    = document.getElementById(`feed-${camId}`);
  if (feed) feed.style.display = 'none';
  const offline = document.createElement('div');
  offline.className = 'cam-offline-overlay';
  offline.innerHTML = `
    <i class="bi bi-exclamation-triangle" style="font-size:2rem;color:rgba(251,191,36,0.5);"></i>
    <span style="font-size:.72rem;color:rgba(255,255,255,0.4);">Error de stream</span>
    <button class="btn btn-sm btn-outline-secondary" style="font-size:.7rem;"
            onclick="retryFeed('${camId}')">Reintentar</button>`;
  if (wrapper) wrapper.appendChild(offline);
}

function handleFeedLoad(camId) {
  // Feed cargó correctamente
  console.log(`[CAM] Feed OK: ${camId}`);
}

function retryFeed(camId) {
  const feed = document.getElementById(`feed-${camId}`);
  if (feed) {
    feed.style.display = '';
    feed.src = `${CAM_SERVER}/dev/${camId}/live?t=${Date.now()}`;
    const overlay = feed.closest('.cam-feed-wrapper')?.querySelector('.cam-offline-overlay');
    if (overlay) overlay.remove();
  }
}

// ============================================================
// SNAPSHOT
// ============================================================
async function openSnapshot(camId, camName) {
  document.getElementById('snapCamName').textContent = camName;
  document.getElementById('snapImage').src = '';

  const modal = new bootstrap.Modal(document.getElementById('modalSnapshot'));
  modal.show();

  try {
    const url = `${APP_URL}/api/cameras.php?action=snapshot&id=${encodeURIComponent(camId)}`;
    document.getElementById('snapImage').src = url;
    document.getElementById('btnDownloadSnap').href = url;
    document.getElementById('btnDownloadSnap').download = `${camName}-${new Date().toISOString().slice(0,19)}.jpg`;
  } catch(e) {
    toast('error', 'No se pudo capturar la imagen');
  }
}

// Snapshot desde el modal de config
async function takeCamSnapshot() {
  if (!currentCamId) return;
  const cam = cameras.find(c => c.id === currentCamId);
  await openSnapshot(currentCamId, camAliases[currentCamId] || cam?.name || currentCamId);
}

// ============================================================
// CONFIGURACIÓN — modal
// ============================================================
function openCamConfig(camId) {
  currentCamId = camId;
  const cam    = cameras.find(c => c.id === camId);
  if (!cam) return;

  const alias = camAliases[camId] || cam.name || camId;
  const info  = cam.info || {};

  document.getElementById('configCamId').value  = camId;
  document.getElementById('camConfigTitle').textContent = alias;
  document.getElementById('cfgId').textContent      = camId;
  document.getElementById('cfgVersion').textContent = info.version || '—';
  document.getElementById('cfgWifi').textContent    = info.wifiName || '—';
  document.getElementById('cfgAlias').value         = alias !== camId ? alias : '';

  document.getElementById('ctrlIrLed').checked    = !!info.IrLed;
  document.getElementById('ctrlInstLed').checked  = !!info.instLed;
  document.getElementById('ctrlSdRec').checked    = !!info.sdCardReco;
  document.getElementById('ctrlMoveAlert').checked = !!info.moveAlert;

  new bootstrap.Modal(document.getElementById('modalCamConfig')).show();
}

// Guardar alias
document.getElementById('btnSaveAlias').addEventListener('click', () => {
  const alias = document.getElementById('cfgAlias').value.trim();
  if (currentCamId) {
    if (alias) camAliases[currentCamId] = alias;
    else delete camAliases[currentCamId];
    localStorage.setItem('mh-cam-aliases', JSON.stringify(camAliases));
    bootstrap.Modal.getInstance(document.getElementById('modalCamConfig'))?.hide();
    toast('success', 'Alias guardado');
    renderCameras(); // re-render con nuevo alias
  }
});

// ============================================================
// COMANDOS — MQTT vía API PHP
// ============================================================
async function sendCamCmd(key, value) {
  if (!currentCamId) return;
  const codes = {
    IrLed:       202,
    sdMoveMode:  203,
    setWifi:     204,
    moveAlert:   205,
    moveGrade:   206,
    sdCardFormat:207,
    apMode:      208,
    sdCardReco:  209,
    instLed:     210,
    reboot:      299,
  };
  const code = codes[key];
  if (!code) { toast('error', `Comando desconocido: ${key}`); return; }

  // Payload MQTT
  const payload = { code };
  if (key === 'reboot') { payload.reboot = 1; }
  else { payload[key] = value; }

  try {
    const res = await axios.post(`${APP_URL}/api/cameras.php`, {
      action:  'command',
      cam_id:  currentCamId,
      payload: JSON.stringify(payload),
    });
    if (res.data.success) {
      toast('success', `Comando enviado`);
    } else {
      toast('error', res.data.message || 'Error al enviar comando');
    }
  } catch(e) {
    toast('error', 'Error de conexión');
  }
}

// Toggle rápido desde los botones del feed
async function quickToggle(camId, key, currentVal) {
  currentCamId = camId;
  await sendCamCmd(key, currentVal ? 0 : 1);
  // Actualizar visualmente el botón
  const btn = document.getElementById(`btn-${key === 'IrLed' ? 'ir' : 'led'}-${camId}`);
  if (btn) btn.classList.toggle('active');
}

// ============================================================
// LAYOUT TOGGLE
// ============================================================
document.getElementById('btnLayout2x2').addEventListener('click', function() {
  document.getElementById('cameraGrid').classList.remove('layout-fullscreen');
  document.querySelectorAll('.cam-col').forEach(c => {
    c.className = 'col-12 col-md-6 cam-col';
  });
  this.classList.add('active');
  document.getElementById('btnLayout1x1').classList.remove('active');
  isFullscreen = false;
});

document.getElementById('btnLayout1x1').addEventListener('click', function() {
  document.getElementById('cameraGrid').classList.add('layout-fullscreen');
  document.querySelectorAll('.cam-col').forEach(c => {
    c.className = 'col-12 cam-col';
  });
  this.classList.add('active');
  document.getElementById('btnLayout2x2').classList.remove('active');
  isFullscreen = true;
});

// ============================================================
// INIT & AUTO-REFRESH
// ============================================================
document.getElementById('btnRefreshCams')?.addEventListener('click', () => {
  cameras = [];
  renderOfflinePlaceholders();
  checkServer();
});

document.addEventListener('DOMContentLoaded', () => {
  checkServer();
  // Refrescar lista de cámaras cada 30s (no el stream, solo la lista)
  setInterval(checkServer, 30000);
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
