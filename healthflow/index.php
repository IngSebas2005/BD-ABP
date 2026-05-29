<?php
// Página de inicio de sesión

require_once __DIR__ . '/auth.php';

// Si ya tiene sesión, ir al dashboard
if (!empty($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error   = '';
$msgType = '';

// Procesar formulario de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Por favor complete todos los campos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Ingrese un correo electrónico válido.';
    } else {
        $usuario = autenticarUsuario($email, $password);
        if ($usuario) {
            iniciarSesion($usuario);
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Credenciales incorrectas. Verifique su correo y contraseña.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión · HealthFlow</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Estilos específicos del login */
        .login-form-group { margin-bottom: 1.2rem; }
        .input-icon-wrap  { position: relative; }
        .input-icon       { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); font-size: .95rem; color: var(--text-muted); }
        .input-with-icon  { padding-left: 2.5rem !important; }
        .alert-error {
            background: #FEE2E2; border: 1px solid #FCA5A5;
            color: #991B1B; border-radius: var(--radius-sm);
            padding: .85rem 1rem; font-size: .88rem; margin-bottom: 1.2rem;
            display: flex; align-items: center; gap: .5rem;
        }
        .divider { text-align:center; color:var(--text-muted); font-size:.8rem; margin:1rem 0; position:relative; }
        .divider::before { content:''; position:absolute; top:50%; left:0; right:0; height:1px; background:var(--border); z-index:0; }
        .divider span { background:var(--bg); padding:0 .75rem; position:relative; z-index:1; }
        .demo-accounts { background:var(--primary-light); border-radius:var(--radius-sm); padding:1rem; }
        .demo-accounts p { font-size:.8rem; color:var(--primary-dark); font-weight:600; margin-bottom:.5rem; }
        .demo-account { font-size:.78rem; color:var(--text-muted); margin:.2rem 0; font-family:monospace; }
    </style>
</head>
<body>

<div class="login-page">

    <!-- Panel izquierdo: hero visual -->
    <div class="login-hero">
        <div class="hero-content">
            <div class="hero-logo">🏥</div>
            <h1 class="hero-title">Health<span>Flow</span></h1>
            <p class="hero-subtitle">Sistema inteligente de gestión<br>de turnos médicos</p>

            <div class="hero-features">
                <div class="hero-feature">
                    <div class="hero-feature-icon">🎫</div>
                    <span>Gestión de turnos en tiempo real</span>
                </div>
                <div class="hero-feature">
                    <div class="hero-feature-icon">📅</div>
                    <span>Programación de citas simplificada</span>
                </div>
                <div class="hero-feature">
                    <div class="hero-feature-icon">📊</div>
                    <span>Reportes y estadísticas avanzadas</span>
                </div>
                <div class="hero-feature">
                    <div class="hero-feature-icon">👥</div>
                    <span>Gestión integral de pacientes</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Panel derecho: formulario -->
    <div class="login-form-area">
        <div class="login-box">

            <h2>Bienvenido de nuevo</h2>
            <p class="subtitle">Ingrese sus credenciales para continuar</p>

            <?php if ($error): ?>
            <div class="alert-error">
                <span>⚠️</span>
                <?= esc($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="" id="login-form" novalidate>

                <div class="login-form-group">
                    <label class="form-label" for="email">Correo electrónico</label>
                    <div class="input-icon-wrap">
                        <span class="input-icon">✉️</span>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control input-with-icon"
                            placeholder="usuario@clinica.com"
                            value="<?= esc($_POST['email'] ?? '') ?>"
                            required
                            autocomplete="email"
                        >
                    </div>
                </div>

                <div class="login-form-group">
                    <label class="form-label" for="password">Contraseña</label>
                    <div class="input-icon-wrap">
                        <span class="input-icon">🔒</span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control input-with-icon"
                            placeholder="••••••••"
                            required
                            autocomplete="current-password"
                        >
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100" style="margin-top:.5rem; display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
                     Ingresar al sistema
                </button>


            </form>
            <p style="text-align:center;margin-top:1.5rem;font-size:.78rem;color:var(--text-muted);">
                HealthFlow v1.0 · Sistema de Gestión Médica
            </p>


        </div>
    </div>

</div>

<script src="assets/js/main.js"></script>
</body>
</html>
