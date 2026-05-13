<?php
// ============================================================
// diagnostic.php — Diagnóstico del sistema
// Acceder: http://localhost/monitor/diagnostic.php
// BORRAR después de usarlo
// ============================================================
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Diagnóstico</title>
<style>
  body { font-family: monospace; background:#0d1117; color:#e6edf3; padding:2rem; }
  .ok  { color:#3fb950; } .fail { color:#f85149; } .warn { color:#d29922; }
  h2   { color:#58a6ff; border-bottom:1px solid #30363d; padding-bottom:.5rem; }
  pre  { background:#161b22; padding:1rem; border-radius:8px; overflow:auto; font-size:.8rem; }
  .row { display:flex; gap:1rem; align-items:center; padding:.3rem 0; border-bottom:1px solid #21262d; }
  .lbl { width:280px; color:#8b949e; }
</style>
</head>
<body>
<h2>🔍 Diagnóstico — Monitor Hogar</h2>

<!-- ============================================================
     1. CONFIGURACIÓN
     ============================================================ -->
<h2>1. Configuración</h2>
<?php
$checks = [
  'APP_NAME'      => APP_NAME,
  'APP_URL'       => APP_URL,
  'APP_DEBUG'     => APP_DEBUG ? 'true' : 'false',
  'APP_TIMEZONE'  => APP_TIMEZONE,
  'NETWORK_RANGE' => NETWORK_RANGE,
  'PING_HOST'     => PING_HOST,
  'DB_HOST'       => DB_HOST,
  'DB_NAME'       => DB_NAME,
  'DB_USER'       => DB_USER,
  'DB_PASS'       => DB_PASS ? str_repeat('*', strlen(DB_PASS)) : '❌ VACÍO',
];
foreach ($checks as $k => $v): ?>
  <div class="row">
    <div class="lbl"><?= $k ?></div>
    <div><?= htmlspecialchars($v) ?></div>
  </div>
<?php endforeach; ?>

<!-- ============================================================
     2. BASE DE DATOS
     ============================================================ -->
<h2>2. Base de datos</h2>
<?php
try {
  $db = getDB();
  echo '<div class="ok">✅ Conexión a MySQL correcta</div>';

  $tables = ['users','events','devices','network_logs','device_logs'];
  foreach ($tables as $t) {
    $count = $db->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    echo "<div class='row'><div class='lbl'>Tabla: $t</div><div class='ok'>$count registros</div></div>";
  }
} catch (Exception $e) {
  echo '<div class="fail">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
?>

<!-- ============================================================
     3. ARCHIVOS JS REQUERIDOS
     ============================================================ -->
<h2>3. Archivos JS</h2>
<?php
$jsFiles = [
  'assets/js/app.js',
  'assets/js/charts.js',
  'assets/js/devices.js',
];
foreach ($jsFiles as $f) {
  $path   = BASE_PATH . '/' . $f;
  $exists = file_exists($path);
  $size   = $exists ? round(filesize($path)/1024, 1) . ' KB' : '';
  echo "<div class='row'>
    <div class='lbl'>$f</div>
    <div class='" . ($exists ? 'ok' : 'fail') . "'>" . ($exists ? "✅ Existe ($size)" : "❌ FALTA") . "</div>
  </div>";
}
?>

<!-- ============================================================
     4. PING A INTERNET
     ============================================================ -->
<h2>4. Conectividad</h2>
<?php
$latency = pingHost();
if ($latency !== false) {
  echo "<div class='ok'>✅ Ping a " . PING_HOST . " — {$latency}ms</div>";
} else {
  echo "<div class='fail'>❌ Sin respuesta de " . PING_HOST . " (verifica firewall)</div>";
}
?>

<!-- ============================================================
     5. HERRAMIENTAS DE SISTEMA
     ============================================================ -->
<h2>5. Herramientas del sistema</h2>
<?php
$tools = ['nmap', 'arp-scan', 'ping', 'php'];
foreach ($tools as $t) {
  exec("which $t 2>/dev/null", $out, $code);
  $path = $out[0] ?? '';
  echo "<div class='row'>
    <div class='lbl'>$t</div>
    <div class='" . ($code === 0 ? 'ok' : 'fail') . "'>" . ($code === 0 ? "✅ $path" : "❌ No instalado") . "</div>
  </div>";
  $out = [];
}
?>

<!-- ============================================================
     6. ÚLTIMOS REGISTROS DE RED
     ============================================================ -->
<h2>6. Últimos registros de network_logs</h2>
<?php
try {
  $rows = getDB()->query("SELECT status, latency_ms, checked_at FROM network_logs ORDER BY checked_at DESC LIMIT 5")->fetchAll();
  if ($rows) {
    echo '<pre>' . print_r($rows, true) . '</pre>';
  } else {
    echo '<div class="warn">⚠️ Sin registros en network_logs — el cron aún no ha corrido</div>';
    echo '<div class="warn" style="margin-top:.5rem;">Ejecuta manualmente: <code>php /var/www/html/monitor/cron/check_internet.php</code></div>';
  }
} catch(Exception $e) {
  echo '<div class="fail">❌ ' . htmlspecialchars($e->getMessage()) . '</div>';
}
?>

<!-- ============================================================
     7. URL ACTUAL vs APP_URL
     ============================================================ -->
<h2>7. URL del servidor</h2>
<?php
$serverUrl = 'http://' . $_SERVER['HTTP_HOST'];
$appUrl    = APP_URL;
$match     = str_starts_with($appUrl, $serverUrl);
echo "<div class='row'><div class='lbl'>HTTP_HOST detectado</div><div>$serverUrl</div></div>";
echo "<div class='row'><div class='lbl'>APP_URL en .env</div><div>$appUrl</div></div>";
echo "<div class='row'><div class='lbl'>¿Coinciden?</div><div class='" . ($match?'ok':'fail') . "'>" . ($match ? '✅ Sí' : '❌ No coinciden — actualiza APP_URL en .env') . "</div></div>";
?>

<br>
<div class="warn">⚠️ Borra este archivo cuando termines: <code>sudo rm /var/www/html/monitor/diagnostic.php</code></div>

</body>
</html>
