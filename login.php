<?php
// ============================================================
// login.php — Página de acceso (FIXED: inputs visibles)
// Sistema de Monitoreo Doméstico
// ============================================================
require_once __DIR__ . '/config/config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . APP_URL . '/pages/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/includes/auth.php';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Completa todos los campos.';
    } else {
        $result = loginUser($username, $password);
        if ($result['success']) {
            header('Location: ' . APP_URL . '/pages/dashboard.php');
            exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Acceso — <?= APP_NAME ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    /* ---- Variables ---- */
    :root {
      --bg-base:      #0d1117;
      --bg-card:      #161b22;
      --border-color: #30363d;
      --text-primary: #e6edf3;
      --text-muted:   #8b949e;
      --accent-blue:  #58a6ff;
      --accent-cyan:  #39d0d8;
    }

    * { box-sizing: border-box; }

    body {
      font-family: 'Space Grotesk', sans-serif;
      background-color: var(--bg-base);
      background-image:
        radial-gradient(ellipse at 20% 50%, rgba(88,166,255,0.07) 0%, transparent 60%),
        radial-gradient(ellipse at 80% 20%, rgba(57,208,216,0.05) 0%, transparent 50%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--text-primary);
      margin: 0;
    }

    .login-wrapper {
      width: 100%;
      max-width: 400px;
      padding: 1rem;
      animation: fadeUp 0.4s ease;
    }

    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(20px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    /* ---- Logo ---- */
    .login-logo {
      width: 60px; height: 60px;
      background: linear-gradient(135deg, var(--accent-blue), var(--accent-cyan));
      border-radius: 16px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.7rem;
      margin: 0 auto 1rem;
      box-shadow: 0 8px 24px rgba(88,166,255,0.25);
    }

    /* ---- Card ---- */
    .login-card {
      background: var(--bg-card);
      border: 1px solid var(--border-color);
      border-radius: 14px;
      padding: 2rem;
      box-shadow: 0 8px 32px rgba(0,0,0,0.5);
    }

    /* ---- Labels ---- */
    .field-label {
      display: block;
      font-size: 0.72rem;
      font-weight: 600;
      letter-spacing: 0.5px;
      color: var(--text-muted);
      text-transform: uppercase;
      margin-bottom: 0.4rem;
    }

    /* ---- Input group ---- */
    .input-group-custom {
      display: flex;
      align-items: center;
      background: #0d1117;
      border: 1.5px solid #30363d;
      border-radius: 8px;
      overflow: hidden;
      transition: border-color 0.2s, box-shadow 0.2s;
    }
    .input-group-custom:focus-within {
      border-color: var(--accent-blue);
      box-shadow: 0 0 0 3px rgba(88,166,255,0.15);
    }
    .input-group-custom .input-icon {
      padding: 0 0.75rem;
      color: var(--text-muted);
      font-size: 1rem;
      flex-shrink: 0;
    }
    .input-group-custom input {
      flex: 1;
      background: transparent;
      border: none;
      outline: none;
      color: var(--text-primary);
      font-family: 'Space Grotesk', sans-serif;
      font-size: 0.9rem;
      padding: 0.65rem 0;
      min-width: 0;
    }
    .input-group-custom input::placeholder {
      color: #484f58;
    }
    .input-group-custom .toggle-btn {
      background: none;
      border: none;
      color: var(--text-muted);
      padding: 0 0.75rem;
      cursor: pointer;
      font-size: 1rem;
      line-height: 1;
      transition: color 0.15s;
    }
    .input-group-custom .toggle-btn:hover { color: var(--text-primary); }

    /* ---- Botón login ---- */
    .btn-login {
      width: 100%;
      padding: 0.65rem;
      background: linear-gradient(135deg, var(--accent-blue), #1f6feb);
      border: none;
      border-radius: 8px;
      color: #fff;
      font-family: 'Space Grotesk', sans-serif;
      font-size: 0.9rem;
      font-weight: 600;
      letter-spacing: 0.3px;
      cursor: pointer;
      transition: opacity 0.15s, transform 0.15s;
    }
    .btn-login:hover  { opacity: 0.9; transform: translateY(-1px); }
    .btn-login:active { transform: translateY(0); }

    /* ---- Error alert ---- */
    .alert-error {
      background: rgba(248,81,73,0.12);
      border: 1px solid rgba(248,81,73,0.3);
      border-radius: 8px;
      color: #ff7b72;
      padding: 0.6rem 0.9rem;
      font-size: 0.85rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      margin-bottom: 1.25rem;
    }

    /* ---- Footer ---- */
    .login-footer {
      text-align: center;
      margin-top: 1rem;
      font-size: 0.7rem;
      color: var(--text-muted);
      font-family: 'Courier New', monospace;
    }
  </style>
</head>
<body>

  <div class="login-wrapper">

    <!-- Logo + título -->
    <div style="text-align:center; margin-bottom:1.5rem;">
      <div class="login-logo">
        <i class="bi bi-house-heart-fill" style="color:#fff;"></i>
      </div>
      <h4 style="font-weight:700; letter-spacing:-0.5px; margin:0; color:var(--text-primary);"><?= APP_NAME ?></h4>
      <p style="color:var(--text-muted); font-size:.85rem; margin:.25rem 0 0;">Sistema de monitoreo doméstico</p>
    </div>

    <!-- Card del formulario -->
    <div class="login-card">

      <?php if ($error): ?>
        <div class="alert-error">
          <i class="bi bi-exclamation-circle-fill"></i>
          <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="" autocomplete="off">

        <!-- Usuario -->
        <div style="margin-bottom:1.1rem;">
          <label class="field-label">Usuario</label>
          <div class="input-group-custom">
            <span class="input-icon"><i class="bi bi-person"></i></span>
            <input
              type="text"
              name="username"
              placeholder="admin"
              value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
              required
              autofocus
              autocomplete="username"
            >
          </div>
        </div>

        <!-- Contraseña -->
        <div style="margin-bottom:1.5rem;">
          <label class="field-label">Contraseña</label>
          <div class="input-group-custom">
            <span class="input-icon"><i class="bi bi-lock"></i></span>
            <input
              type="password"
              name="password"
              id="passwordInput"
              placeholder="••••••••"
              required
              autocomplete="current-password"
            >
            <button type="button" class="toggle-btn" id="togglePassword">
              <i class="bi bi-eye" id="eyeIcon"></i>
            </button>
          </div>
        </div>

        <!-- Submit -->
        <button type="submit" class="btn-login">
          <i class="bi bi-box-arrow-in-right" style="margin-right:.4rem;"></i>
          Ingresar
        </button>

      </form>
    </div>

    <div class="login-footer">v<?= APP_VERSION ?> · <?= APP_NAME ?></div>
  </div>

  <script>
    document.getElementById('togglePassword').addEventListener('click', function() {
      const input = document.getElementById('passwordInput');
      const icon  = document.getElementById('eyeIcon');
      if (input.type === 'password') {
        input.type  = 'text';
        icon.className = 'bi bi-eye-slash';
      } else {
        input.type  = 'password';
        icon.className = 'bi bi-eye';
      }
    });
  </script>

</body>
</html>
