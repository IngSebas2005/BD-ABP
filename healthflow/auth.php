<?php
// Manejo de sesiones y control de acceso por roles

require_once __DIR__ . '/conexion.php';

// Iniciar sesión de forma segura
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
        'use_strict_mode' => true,
    ]);
}

/**
 * Verifica si el usuario tiene sesión activa.
 * Redirige al login si no está autenticado.
 */
function requireLogin(): void {
    if (empty($_SESSION['usuario_id'])) {
        header('Location: index.php');
        exit;
    }
}

/**
 * Verifica que el usuario tenga uno de los roles permitidos.
 */
function requireRole(array $rolesPermitidos): void {
    requireLogin();
    if (!in_array($_SESSION['rol'], $rolesPermitidos, true)) {
        header('Location: dashboard.php?acceso=denegado');
        exit;
    }
}

/**
 * Retorna true si el usuario es administrador.
 */
function esAdmin(): bool {
    return ($_SESSION['rol'] ?? '') === 'admin';
}

/**
 * Retorna true si el usuario es recepcionista o admin.
 */
function esRecepcionista(): bool {
    return in_array($_SESSION['rol'] ?? '', ['admin', 'recepcionista'], true);
}

/**
 * Retorna true si el usuario es médico.
 */
function esMedico(): bool {
    return ($_SESSION['rol'] ?? '') === 'medico';
}

/**
 * Autenticar usuario con email y contraseña.
 * Retorna datos del usuario o false si falla.
 */
function autenticarUsuario(string $email, string $password): array|false {
    $db = getDB();
    $stmt = $db->prepare(
        "SELECT id_usuario, nombre_usuario, email, rol, password_hash, is_active
         FROM usuario WHERE email = ? LIMIT 1"
    );
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    if (!$usuario || !$usuario['is_active']) {
        return false;
    }

    // Verificar contraseña con bcrypt
    if (!password_verify($password, $usuario['password_hash'])) {
        return false;
    }

    // Registrar último login
    $upd = $db->prepare("UPDATE usuario SET last_login = NOW() WHERE id_usuario = ?");
    $upd->execute([$usuario['id_usuario']]);

    return $usuario;
}

/**
 * Iniciar sesión del usuario autenticado.
 */
function iniciarSesion(array $usuario): void {
    session_regenerate_id(true);
    $_SESSION['usuario_id']   = $usuario['id_usuario'];
    $_SESSION['nombre']       = $usuario['nombre_usuario'];
    $_SESSION['email']        = $usuario['email'];
    $_SESSION['rol']          = $usuario['rol'];
}

/**
 * Escapar salida HTML para evitar XSS.
 */
function esc(mixed $valor): string {
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Responder en formato JSON (para la API).
 */
function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
