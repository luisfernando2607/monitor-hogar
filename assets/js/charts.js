// ============================================================
// assets/js/charts.js — Gráficos Chart.js
// Sistema de Monitoreo Doméstico
// ============================================================

// ---- Paleta de colores ----
var COLORS = {
  blue:     '#58a6ff',
  green:    '#3fb950',
  yellow:   '#d29922',
  red:      '#f85149',
  cyan:     '#39d0d8',
  purple:   '#a371f7',
  muted:    '#8b949e',
  gridLine: 'rgba(48,54,61,0.8)',
};

// ---- Registro de instancias activas ----
// CORRECCIÓN: _charts se declara ANTES de cualquier uso,
// y Chart.defaults se aplica dentro de una función para
// evitar errores si Chart.js aún no cargó.
var _charts = {};

function applyChartDefaults() {
  if (typeof Chart === 'undefined') {
    console.error('Chart.js no está cargado. Verifica que el script se incluye antes de charts.js.');
    return false;
  }
  Chart.defaults.color       = COLORS.muted;
  Chart.defaults.borderColor = 'rgba(48,54,61,0.6)';
  Chart.defaults.font.family = "'Space Grotesk', sans-serif";
  Chart.defaults.font.size   = 11;
  return true;
}

function getOrCreate(id, config) {
  if (_charts[id]) {
    _charts[id].destroy();
    delete _charts[id];
  }
  var ctx = document.getElementById(id);
  if (!ctx) return null;
  _charts[id] = new Chart(ctx, config);
  return _charts[id];
}

// ============================================================
// Latencia — línea (últimas N horas)
// ============================================================
async function initLatencyChart(appUrl) {
  try {
    var res = await axios.get(appUrl + '/api/network.php?action=chart_latency&hours=6');
    var labels   = res.data.labels   || [];
    var latency  = res.data.latency  || [];
    var statuses = res.data.statuses || [];

    // Reducir etiquetas eje X
    var step    = Math.max(1, Math.floor(labels.length / 10));
    var xlabels = labels.map(function(l, i) { return i % step === 0 ? l : ''; });

    var pointColors = statuses.map(function(s) {
      return s === 'online' ? COLORS.green : COLORS.red;
    });

    getOrCreate('chartLatency', {
      type: 'line',
      data: {
        labels: xlabels,
        datasets: [{
          label: 'Latencia (ms)',
          data: latency,
          borderColor: COLORS.cyan,
          backgroundColor: 'rgba(57,208,216,0.08)',
          pointBackgroundColor: pointColors,
          pointRadius: 3,
          pointHoverRadius: 5,
          tension: 0.4,
          fill: true,
          spanGaps: false,
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function(ctx) {
                return ctx.raw !== null ? ctx.raw + ' ms' : 'Sin conexión';
              }
            }
          }
        },
        scales: {
          x: { grid: { color: COLORS.gridLine } },
          y: {
            grid: { color: COLORS.gridLine },
            beginAtZero: true,
            ticks: { callback: function(v) { return v + 'ms'; } }
          }
        }
      }
    });
  } catch(e) {
    console.error('Latency chart error', e);
  }
}

// ============================================================
// Dona — eventos por tipo
// ============================================================
async function initEventTypeChart(appUrl) {
  try {
    var res    = await axios.get(appUrl + '/api/stats.php?action=events_by_type');
    var labels = res.data.labels || [];
    var values = res.data.values || [];

    var colorMap = { luz: COLORS.yellow, internet: COLORS.cyan, otro: COLORS.muted };
    var colors   = labels.map(function(l) { return colorMap[l] || COLORS.purple; });
    var labelMap = { luz: 'Luz', internet: 'Internet', otro: 'Otros' };

    getOrCreate('chartEventType', {
      type: 'doughnut',
      data: {
        labels: labels.map(function(l) { return labelMap[l] || l; }),
        datasets: [{
          data: values,
          backgroundColor: colors,
          borderColor: '#161b22',
          borderWidth: 3,
          hoverOffset: 6,
        }]
      },
      options: {
        responsive: true,
        cutout: '65%',
        plugins: {
          legend: {
            position: 'bottom',
            labels: { boxWidth: 10, padding: 12 }
          }
        }
      }
    });
  } catch(e) {
    console.error('Event type chart error', e);
  }
}

// ============================================================
// Barras apiladas — eventos por día (reportes)
// ============================================================
async function initEventsByDayChart(appUrl) {
  try {
    var res      = await axios.get(appUrl + '/api/stats.php?action=events_by_day');
    var labels   = res.data.labels   || [];
    var luz      = res.data.luz      || [];
    var internet = res.data.internet || [];
    var otro     = res.data.otro     || [];

    getOrCreate('chartEventsByDay', {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [
          { label: 'Luz',      data: luz,      backgroundColor: COLORS.yellow, borderRadius: 4 },
          { label: 'Internet', data: internet, backgroundColor: COLORS.cyan,   borderRadius: 4 },
          { label: 'Otro',     data: otro,     backgroundColor: COLORS.muted,  borderRadius: 4 },
        ]
      },
      options: {
        responsive: true,
        plugins: { legend: { position: 'top' } },
        scales: {
          x: { stacked: true, grid: { color: COLORS.gridLine } },
          y: {
            stacked: true,
            grid: { color: COLORS.gridLine },
            beginAtZero: true,
            ticks: { stepSize: 1 }
          }
        }
      }
    });
  } catch(e) {
    console.error('Events by day chart error', e);
  }
}

// ============================================================
// Uptime barra horizontal (reportes)
// ============================================================
async function initUptimeChart(appUrl) {
  try {
    var res  = await axios.get(appUrl + '/api/stats.php?action=uptime_24h');
    var d    = res.data.data || {};
    var up   = parseFloat(d.uptime_pct   || 0);
    var down = parseFloat(d.downtime_pct || 0);

    getOrCreate('chartUptime', {
      type: 'bar',
      data: {
        labels: ['Últimas 24h'],
        datasets: [
          { label: 'Online',  data: [up],   backgroundColor: COLORS.green, borderRadius: 4 },
          { label: 'Offline', data: [down], backgroundColor: COLORS.red,   borderRadius: 4 },
        ]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        plugins: {
          legend: { position: 'bottom' },
          tooltip: {
            callbacks: {
              label: function(ctx) { return ctx.dataset.label + ': ' + ctx.raw + '%'; }
            }
          }
        },
        scales: {
          x: {
            stacked: true, max: 100,
            grid: { color: COLORS.gridLine },
            ticks: { callback: function(v) { return v + '%'; } }
          },
          y: { stacked: true, grid: { display: false } }
        }
      }
    });
  } catch(e) {
    console.error('Uptime chart error', e);
  }
}

// ============================================================
// Inicializadores
// ============================================================
async function initDashboardCharts(appUrl) {
  // CORRECCIÓN: aplicar defaults aquí, cuando Chart.js ya cargó
  if (!applyChartDefaults()) return;
  await Promise.all([
    initLatencyChart(appUrl),
    initEventTypeChart(appUrl),
  ]);
}

async function initReportCharts(appUrl) {
  if (!applyChartDefaults()) return;
  await Promise.all([
    initEventsByDayChart(appUrl),
    initUptimeChart(appUrl),
    initLatencyChart(appUrl),
  ]);
}
