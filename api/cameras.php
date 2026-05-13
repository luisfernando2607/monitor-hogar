<?php
// ============================================================
// api/cameras.php — API para cámaras A9 V720
// Proxy al servidor Python + comandos MQTT
// Sistema de Monitoreo Doméstico
// ============================================================
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

requireLogin();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    requireCsrf($input);
}

// Configuración del servidor Python (fake server)
$camServer = defined('CAM_SERVER_URL') ? CAM_SERVER_URL : 'http://127.0.0.1:8080';
$mqttHost  = defined('MQTT_HOST')      ? MQTT_HOST      : '127.0.0.1';
$mqttPort  = defined('MQTT_PORT')      ? MQTT_PORT      : 1883;

// ============================================================
// Función helper: GET al servidor Python
// ============================================================
function camGet(string $url, int $timeout = 5): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    return ['body' => $body, 'code' => $code, 'error' => $err];
}

// ============================================================
// Función helper: enviar comando MQTT via mosquitto_pub
// ============================================================
function sendMqtt(string $host, int $port, string $topic, string $payload): bool {
    // Sanear para shell
    $safeHost    = escapeshellarg($host);
    $safePort    = (int)$port;
    $safeTopic   = escapeshellarg($topic);
    $safePayload = escapeshellarg($payload);
    $cmd = "mosquitto_pub -h {$safeHost} -p {$safePort} -t {$safeTopic} -m {$safePayload} 2>&1";
    exec($cmd, $output, $code);
    return $code === 0;
}

// ============================================================
// action=list — listar cámaras conectadas al servidor Python
// ============================================================
if ($action === 'list') {
    $res = camGet("{$camServer}/dev/list");

    if ($res['error'] || $res['code'] !== 200) {
        jsonResponse([
            'success' => false,
            'message' => 'Servidor de cámaras no disponible',
            'cameras' => [],
        ]);
    }

    $rawList = json_decode($res['body'], true);
    if (!is_array($rawList)) {
        jsonResponse(['success' => false, 'message' => 'Respuesta inválida del servidor', 'cameras' => []]);
    }

    // Para cada cámara, obtener su info/status
    $cameras = [];
    foreach ($rawList as $camId) {
        $id   = is_array($camId) ? ($camId['id'] ?? $camId[0] ?? null) : $camId;
        if (!$id) continue;

        // Intentar obtener info extendida del status
        $infoRes = camGet("{$camServer}/dev/{$id}/info", 2);
        $info    = [];
        if ($infoRes['code'] === 200 && $infoRes['body']) {
            $info = json_decode($infoRes['body'], true) ?? [];
        }

        $cameras[] = [
            'id'     => $id,
            'name'   => $info['name']     ?? $id,
            'online' => $info['online']   ?? true,
            'info'   => [
                'IrLed'       => $info['IrLed']       ?? 0,
                'instLed'     => $info['instLed']     ?? 1,
                'sdCardReco'  => $info['sdCardReco']  ?? 0,
                'moveAlert'   => $info['moveAlert']   ?? 0,
                'devPower'    => $info['devPower']    ?? null,
                'wifiName'    => $info['wifiName']    ?? null,
                'version'     => $info['version']     ?? null,
                'SD_freeDisk' => $info['SD_freeDisk'] ?? -1,
                'sdCapacity'  => $info['sdCapacity']  ?? 0,
            ],
        ];
    }

    jsonResponse(['success' => true, 'cameras' => $cameras]);
}

// ============================================================
// action=snapshot — proxy de imagen JPEG desde el servidor Python
// ============================================================
if ($action === 'snapshot') {
    $camId = sanitize($_GET['id'] ?? '');
    if (!$camId) {
        http_response_code(400);
        exit('Missing cam id');
    }

    $res = camGet("{$camServer}/dev/{$camId}/snapshot", 8);
    if ($res['error'] || $res['code'] !== 200) {
        // Devolver imagen placeholder si falla
        http_response_code(502);
        header('Content-Type: text/plain');
        exit('Snapshot no disponible');
    }

    header('Content-Type: image/jpeg');
    header('Cache-Control: no-store');
    header('Content-Disposition: inline; filename="snapshot.jpg"');
    echo $res['body'];
    exit;
}

// ============================================================
// action=stream — proxy del stream MJPEG (para uso interno)
// El browser puede acceder directamente al servidor Python,
// pero este endpoint sirve como fallback si hay CORS.
// ============================================================
if ($action === 'stream') {
    $camId = sanitize($_GET['id'] ?? '');
    if (!$camId) { http_response_code(400); exit('Missing cam id'); }

    header('Content-Type: multipart/x-mixed-replace; boundary=mjpeg_boundary');
    header('Cache-Control: no-store');
    header('Pragma: no-cache');
    header('Connection: keep-alive');

    // Abrir stream con cURL
    $ch = curl_init("{$camServer}/dev/{$camId}/live");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_TIMEOUT        => 0,          // sin timeout — stream continuo
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_WRITEFUNCTION  => function($curl, $data) {
            echo $data;
            ob_flush();
            flush();
            return strlen($data);
        },
    ]);
    curl_exec($ch);
    curl_close($ch);
    exit;
}

// ============================================================
// action=command — enviar comando MQTT a una cámara
// ============================================================
if ($action === 'command') {
    requireAdmin();   // solo admins pueden enviar comandos

    $camId   = sanitize($_POST['cam_id'] ?? '');
    $payload = $_POST['payload'] ?? '';

    if (!$camId || !$payload) {
        jsonResponse(['success' => false, 'message' => 'Parámetros inválidos']);
    }

    // Validar que el payload sea JSON válido
    $decoded = json_decode($payload, true);
    if (!$decoded || !isset($decoded['code'])) {
        jsonResponse(['success' => false, 'message' => 'Payload JSON inválido']);
    }

    // Tópico MQTT de la cámara
    $topic = "Naxclow/P2P/Users/Device/sub/{$camId}";

    $ok = sendMqtt($mqttHost, $mqttPort, $topic, $payload);
    if ($ok) {
        // Log en BD (opcional)
        try {
            $db = getDB();
            $db->prepare("INSERT INTO camera_logs (cam_id, command_code, payload, sent_at)
                          VALUES (?, ?, ?, NOW())")
               ->execute([$camId, $decoded['code'], $payload]);
        } catch(Exception $e) {
            // Si la tabla no existe, ignorar
        }
        jsonResponse(['success' => true, 'message' => 'Comando enviado']);
    } else {
        jsonResponse([
            'success' => false,
            'message' => 'Error al enviar vía MQTT. ¿Está mosquitto-clients instalado?',
        ]);
    }
}

// ============================================================
// action=setwifi — conectar cámara a una red WiFi
// ============================================================
if ($action === 'setwifi') {
    requireAdmin();

    $camId = sanitize($_POST['cam_id'] ?? '');
    $ssid  = $_POST['ssid'] ?? '';
    $pwd   = $_POST['pwd']  ?? '';

    if (!$camId || !$ssid) {
        jsonResponse(['success' => false, 'message' => 'cam_id y ssid son requeridos']);
    }

    // Validar longitud de contraseña (8–36 según el repo)
    if ($pwd && (strlen($pwd) < 8 || strlen($pwd) > 36)) {
        jsonResponse(['success' => false, 'message' => 'La contraseña debe tener entre 8 y 36 caracteres']);
    }

    $payload = json_encode(['code' => 204, 's' => $ssid, 'p' => $pwd]);
    $topic   = "Naxclow/P2P/Users/Device/sub/{$camId}";

    $ok = sendMqtt($mqttHost, $mqttPort, $topic, $payload);
    jsonResponse([
        'success' => $ok,
        'message' => $ok ? 'Comando WiFi enviado. La cámara tardará ~30s en reconectarse.' : 'Error MQTT',
    ]);
}

// ============================================================
// action=status — estado del servidor Python
// ============================================================
if ($action === 'status') {
    $res = camGet("{$camServer}/dev/list", 3);
    $ok  = ($res['code'] === 200 && !$res['error']);
    jsonResponse([
        'success'     => $ok,
        'server_url'  => $camServer,
        'server_up'   => $ok,
        'mqtt_host'   => $mqttHost,
        'mqtt_port'   => $mqttPort,
    ]);
}

jsonResponse(['success' => false, 'message' => "Acción desconocida: {$action}"], 400);
