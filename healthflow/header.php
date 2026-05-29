<?php
// Layout compartido: sidebar + topbar
// Este archivo se incluye en todas las páginas protegidas

require_once __DIR__ . '/auth.php';
requireLogin();

// Determinar página activa según el archivo actual
$pagina = basename($_SERVER['PHP_SELF'], '.php');

// Función para marcar nav item activo
function navActive(string $page, string $current): string {
    return $page === $current ? ' active' : '';
}

// Iniciales del nombre de usuario para el avatar
$iniciales = strtoupper(substr($_SESSION['nombre'] ?? 'U', 0, 2));

// Fecha y hora actuales
$fechaActual = date('d/m/Y');
$diaSemana   = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'][date('w')];

// Títulos de páginas
$titulos = [
    'dashboard'      => ['Dashboard',        'Resumen del sistema'],
    'pacientes'      => ['Pacientes',         'Gestión de pacientes'],
    'medicos'        => ['Médicos',           'Gestión de médicos'],
    'especialidades' => ['Especialidades',    'Gestión de especialidades'],
    'citas'          => ['Citas',             'Gestión de citas médicas'],
    'turnos'         => ['Turnos',            'Control de turnos'],
    'usuarios'       => ['Usuarios',          'Administración de usuarios'],
    'reportes'       => ['Reportes',          'Estadísticas y reportes'],
];

[$titulo, $subtitulo] = $titulos[$pagina] ?? ['HealthFlow', 'Sistema médico'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="HealthFlow - Sistema de gestión de turnos médicos">
    <title><?= esc($titulo) ?> · HealthFlow</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Sidebar overlay para móvil -->
<div class="sidebar-overlay" id="sidebar-overlay"></div>

<div class="app-wrapper">

<!-- ========== SIDEBAR ========== -->
<aside class="sidebar" id="sidebar">

    <!-- Logo y nombre -->
    <div class="sidebar-header">
        <div class="sidebar-logo">🏥</div>
        <div class="sidebar-brand">
            <strong>HealthFlow</strong>
            <small>Sistema Médico</small>
        </div>
    </div>

    <!-- Navegación -->
    <nav class="sidebar-nav">

        <div class="nav-section-label">Principal</div>

        <a href="dashboard.php" class="nav-item<?= navActive('dashboard', $pagina) ?>">
            <span class="nav-icon">📊</span>
            <span>Dashboard</span>
        </a>

        <a href="turnos.php" class="nav-item<?= navActive('turnos', $pagina) ?>">
            <span class="nav-icon">🎫</span>
            <span>Turnos</span>
        </a>

        <a href="citas.php" class="nav-item<?= navActive('citas', $pagina) ?>">
            <span class="nav-icon">📅</span>
            <span>Citas</span>
        </a>

        <div class="nav-section-label">Registros</div>

        <a href="pacientes.php" class="nav-item<?= navActive('pacientes', $pagina) ?>">
            <span class="nav-icon">👥</span>
            <span>Pacientes</span>
        </a>

        <a href="medicos.php" class="nav-item<?= navActive('medicos', $pagina) ?>">
            <span class="nav-icon">🩺</span>
            <span>Médicos</span>
        </a>

        <a href="especialidades.php" class="nav-item<?= navActive('especialidades', $pagina) ?>">
            <span class="nav-icon">🔬</span>
            <span>Especialidades</span>
        </a>

        <?php if (esAdmin()): ?>
        <div class="nav-section-label">Administración</div>

        <a href="usuarios.php" class="nav-item<?= navActive('usuarios', $pagina) ?>">
            <span class="nav-icon">👤</span>
            <span>Usuarios</span>
        </a>

        <a href="reportes.php" class="nav-item<?= navActive('reportes', $pagina) ?>">
            <span class="nav-icon">📈</span>
            <span>Reportes</span>
        </a>
        <?php endif; ?>

        <div class="nav-section-label">Utilidades</div>

        <a href="turnos_display.php" target="_blank" class="nav-item">
            <span class="nav-icon">📺</span>
            <span>Pantalla Turnos</span>
        </a>

    </nav>

    <!-- Usuario en sidebar -->
    <div class="sidebar-footer">
        <a href="logout.php" class="user-card" title="Cerrar sesión">
            <div class="user-avatar"><?= esc($iniciales) ?></div>
            <div class="user-info">
                <strong><?= esc($_SESSION['nombre']) ?></strong>
                <span><?= esc($_SESSION['rol']) ?> · Cerrar sesión</span>
            </div>
            <span style="color:rgba(255,255,255,.4);font-size:.9rem;">⬅</span>
        </a>
    </div>

</aside>

<!-- ========== CONTENIDO PRINCIPAL ========== -->
<div class="main-content">

    <!-- Top Bar -->
    <header class="topbar">

        <!-- Toggle menú móvil -->
        <button class="menu-toggle" id="menu-toggle" aria-label="Abrir menú">
            <span></span><span></span><span></span>
        </button>

        <!-- Título de la página -->
        <div class="topbar-title">
            <?= esc($titulo) ?>
            <small><?= esc($subtitulo) ?></small>
        </div>

        <!-- Acciones del topbar -->
        <div class="topbar-actions">
            <span class="date-badge"><?= "$diaSemana, $fechaActual" ?></span>
            <span class="date-badge" id="top-clock" style="font-variant-numeric:tabular-nums;"></span>
            <a href="turnos_display.php" target="_blank"
               class="topbar-btn" title="Ver pantalla de turnos">📺</a>
            <a href="logout.php" class="topbar-btn" title="Cerrar sesión">🚪</a>
        </div>

    </header>

    <!-- Contenido de la página -->
    <main class="page-content">
