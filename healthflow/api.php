<?php
// Único punto de entrada AJAX para HealthFlow. Solo acepta POST con sesión activa.

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => true, 'mensaje' => 'Método no permitido.'], 405);
}

if (empty($_SESSION['usuario_id'])) {
    jsonResponse(['error' => true, 'mensaje' => 'Sesión expirada.'], 401);
}

$accion = trim($_POST['accion'] ?? '');
$db     = getDB();

try {
    switch ($accion) {

        case 'guardar_paciente':      guardarPaciente($db);      break;
        case 'eliminar_paciente':     eliminarPaciente($db);     break;
        case 'buscar_paciente':       buscarPaciente($db);       break;

        case 'guardar_medico':        guardarMedico($db);        break;
        case 'eliminar_medico':       eliminarMedico($db);       break;

        case 'guardar_especialidad':  guardarEspecialidad($db);  break;
        case 'eliminar_especialidad': eliminarEspecialidad($db); break;

        case 'registrarcita':        registrarCita($db);        break;
        case 'actualizar_estado':     actualizarEstado($db);     break;
        case 'eliminar_cita':         eliminarCita($db);         break;
        case 'citas_paciente':        citasPaciente($db);        break;

        case 'actualizar_turno':      actualizarTurno($db);      break;

        case 'guardar_usuario':       guardarUsuario($db);       break;
        case 'toggle_usuario':        toggleUsuario($db);        break;
        case 'eliminar_usuario':      eliminarUsuario($db);      break;
        case 'cambiar_password':      cambiarPassword($db);      break;

        default:
            jsonResponse(['error' => true, 'mensaje' => 'Acción desconocida.'], 400);
    }

} catch (PDOException $e) {
    // Extrae el mensaje personalizado de los SIGNAL SQLSTATE '45000' del SP.
    $msg = $e->getMessage();
    if (preg_match('/SQLSTATE\[45000\][^:]*:\s*(.+)$/i', $msg, $m)) {
        jsonResponse(['error' => true, 'mensaje' => ucfirst(trim($m[1])) . '.']);
    }
    jsonResponse(['error' => true, 'mensaje' => 'Error en la base de datos. Intente de nuevo.']);
}


// ── PACIENTES ─────────────────────────────────────────────────────────────────

function guardarPaciente(PDO $db): void
{
    requireRole(['admin', 'recepcionista']);

    $id        = intval($_POST['id_paciente']      ?? 0);
    $nombre    = trim($_POST['nombre_paciente']    ?? '');
    $apellido  = trim($_POST['apellido_paciente']  ?? '');
    $documento = trim($_POST['documento']          ?? '');
    $telefono  = trim($_POST['telefono']           ?? '') ?: null;
    $edadRaw   = trim($_POST['edad']               ?? '');
    $edad      = ($edadRaw !== '' && is_numeric($edadRaw)) ? intval($edadRaw) : null;
    $direccion = trim($_POST['direccion']          ?? '') ?: null;

    if (!$nombre || !$apellido || !$documento) {
        jsonResponse(['error' => true, 'mensaje' => 'Nombre, apellido y documento son obligatorios.']);
    }
    if ($edad !== null && ($edad < 0 || $edad > 120)) {
        jsonResponse(['error' => true, 'mensaje' => 'La edad debe estar entre 0 y 120.']);
    }

    if ($id > 0) {
        $st = $db->prepare("
            UPDATE paciente
               SET nombre_paciente    = ?,
                   apellido_paciente  = ?,
                   documento          = ?,
                   telefono           = ?,
                   edad               = ?,
                   direccion          = ?
             WHERE id_paciente = ?
        ");
        $st->execute([$nombre, $apellido, $documento, $telefono, $edad, $direccion, $id]);
        jsonResponse(['error' => false, 'mensaje' => 'Paciente actualizado correctamente.']);
    } else {
        $st = $db->prepare("
            INSERT INTO paciente
                (nombre_paciente, apellido_paciente, documento, telefono, edad, direccion)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $st->execute([$nombre, $apellido, $documento, $telefono, $edad, $direccion]);
        jsonResponse(['error' => false, 'mensaje' => 'Paciente registrado correctamente.',
                      'id' => $db->lastInsertId()]);
    }
}

function eliminarPaciente(PDO $db): void
{
    requireRole(['admin']);
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) jsonResponse(['error' => true, 'mensaje' => 'ID inválido.']);

    // CASCADE en cita elimina también los turnos asociados.
    $st = $db->prepare("DELETE FROM paciente WHERE id_paciente = ?");
    $st->execute([$id]);
    jsonResponse(['error' => false, 'mensaje' => 'Paciente eliminado.']);
}

function buscarPaciente(PDO $db): void
{
    $q = trim($_POST['q'] ?? '');
    if (strlen($q) < 2) {
        jsonResponse(['error' => false, 'data' => []]);
    }

    $like = "%{$q}%";
    $st   = $db->prepare("
        SELECT id_paciente, nombre_paciente, apellido_paciente, documento, telefono
          FROM paciente
         WHERE nombre_paciente   LIKE ?
            OR apellido_paciente LIKE ?
            OR documento         LIKE ?
         LIMIT 10
    ");
    $st->execute([$like, $like, $like]);
    jsonResponse(['error' => false, 'data' => $st->fetchAll()]);
}


// ── MÉDICOS ───────────────────────────────────────────────────────────────────

function guardarMedico(PDO $db): void
{
    requireRole(['admin']);

    $id     = intval($_POST['id_medico']        ?? 0);
    $nom    = trim($_POST['nombre_medico']      ?? '');
    $ape    = trim($_POST['apellido_medico']    ?? '');
    $tel    = trim($_POST['telefono']           ?? '') ?: null;
    $idEsp  = intval($_POST['id_especialidad']  ?? 0);

    if (!$nom || !$ape || $idEsp <= 0) {
        jsonResponse(['error' => true, 'mensaje' => 'Todos los campos son obligatorios.']);
    }

    if ($id > 0) {
        $st = $db->prepare("
            UPDATE medico
               SET nombre_medico   = ?,
                   apellido_medico = ?,
                   telefono        = ?,
                   id_especialidad = ?
             WHERE id_medico = ?
        ");
        $st->execute([$nom, $ape, $tel, $idEsp, $id]);
        jsonResponse(['error' => false, 'mensaje' => 'Médico actualizado correctamente.']);
    } else {
        $st = $db->prepare("
            INSERT INTO medico (nombre_medico, apellido_medico, telefono, id_especialidad)
            VALUES (?, ?, ?, ?)
        ");
        $st->execute([$nom, $ape, $tel, $idEsp]);
        jsonResponse(['error' => false, 'mensaje' => 'Médico registrado correctamente.']);
    }
}

function eliminarMedico(PDO $db): void
{
    requireRole(['admin']);
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) jsonResponse(['error' => true, 'mensaje' => 'ID inválido.']);

    // FK en cita con RESTRICT impide borrar si el médico tiene citas.
    $st = $db->prepare("DELETE FROM medico WHERE id_medico = ?");
    $st->execute([$id]);
    jsonResponse(['error' => false, 'mensaje' => 'Médico eliminado.']);
}


// ── ESPECIALIDADES ────────────────────────────────────────────────────────────

function guardarEspecialidad(PDO $db): void
{
    requireRole(['admin']);

    $id     = intval($_POST['id_especialidad']     ?? 0);
    $nombre = trim($_POST['nombre_especialidad']   ?? '');

    if (!$nombre) jsonResponse(['error' => true, 'mensaje' => 'El nombre es obligatorio.']);

    if ($id > 0) {
        $st = $db->prepare("UPDATE especialidad SET nombre_especialidad = ? WHERE id_especialidad = ?");
        $st->execute([$nombre, $id]);
        jsonResponse(['error' => false, 'mensaje' => 'Especialidad actualizada.']);
    } else {
        $st = $db->prepare("INSERT INTO especialidad (nombre_especialidad) VALUES (?)");
        $st->execute([$nombre]);
        jsonResponse(['error' => false, 'mensaje' => 'Especialidad creada.']);
    }
}

function eliminarEspecialidad(PDO $db): void
{
    requireRole(['admin']);
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) jsonResponse(['error' => true, 'mensaje' => 'ID inválido.']);

    // FK en medico con RESTRICT impide borrar si hay médicos con esta especialidad.
    $st = $db->prepare("DELETE FROM especialidad WHERE id_especialidad = ?");
    $st->execute([$id]);
    jsonResponse(['error' => false, 'mensaje' => 'Especialidad eliminada.']);
}


// ── CITAS ─────────────────────────────────────────────────────────────────────

// Inserta la cita y genera el número de turno correlativo para esa fecha.
function registrarCita(PDO $db): void
{
    requireRole(['admin', 'recepcionista']);

    $fecha       = trim($_POST['fecha']        ?? '');
    $hora        = trim($_POST['hora']         ?? '');
    $id_paciente = intval($_POST['id_paciente'] ?? 0);
    $id_medico   = intval($_POST['id_medico']   ?? 0);

    if (!$fecha || !$hora || $id_paciente <= 0 || $id_medico <= 0) {
        jsonResponse(['error' => true, 'mensaje' => 'Todos los campos son obligatorios.']);
    }
    if (strlen($hora) === 5) $hora .= ':00';

    $st = $db->prepare("
        INSERT INTO cita (fecha, hora, id_paciente, id_medico, estado)
        VALUES (?, ?, ?, ?, 'pendiente')
    ");
    $st->execute([$fecha, $hora, $id_paciente, $id_medico]);
    $id_cita = $db->lastInsertId();

    // Siguiente número de turno del día.
    $st = $db->prepare("SELECT COALESCE(MAX(numero_turno), 0) + 1 AS siguiente FROM turno WHERE fecha = ?");
    $st->execute([$fecha]);
    $numero_turno = $st->fetchColumn();

    $st = $db->prepare("
        INSERT INTO turno (numero_turno, fecha, id_cita, estado)
        VALUES (?, ?, ?, 'pendiente')
    ");
    $st->execute([$numero_turno, $fecha, $id_cita]);

    jsonResponse([
        'error'   => false,
        'mensaje' => 'Cita registrada correctamente.',
        'id_cita' => $id_cita,
        'turno'   => $numero_turno,
    ]);
}

// Delega en el SP que actualiza cita y turno de forma sincronizada.
function actualizarEstado(PDO $db): void
{
    $id_cita = intval($_POST['id_cita'] ?? 0);
    $estado  = trim($_POST['estado']   ?? '');

    $validos = ['pendiente', 'completada', 'cancelada'];
    if ($id_cita <= 0 || !in_array($estado, $validos, true)) {
        jsonResponse(['error' => true, 'mensaje' => 'Datos inválidos.']);
    }

    $st = $db->prepare("CALL actualizar_estado_cita(?, ?)");
    $st->execute([$id_cita, $estado]);

    $fila = $st->fetch(PDO::FETCH_ASSOC);
    try { while ($st->nextRowset()) {} } catch (PDOException $ignored) {}

    jsonResponse(['error' => false, 'mensaje' => $fila['mensaje'] ?? 'Estado actualizado.']);
}

function eliminarCita(PDO $db): void
{
    requireRole(['admin']);
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) jsonResponse(['error' => true, 'mensaje' => 'ID inválido.']);

    // CASCADE en turno elimina el turno vinculado automáticamente.
    $st = $db->prepare("DELETE FROM cita WHERE id_cita = ?");
    $st->execute([$id]);
    jsonResponse(['error' => false, 'mensaje' => 'Cita eliminada.']);
}

// Devuelve el historial de citas de un paciente vía SP.
function citasPaciente(PDO $db): void
{
    $id = intval($_POST['id_paciente'] ?? 0);
    if ($id <= 0) jsonResponse(['error' => true, 'mensaje' => 'ID inválido.']);

    $st = $db->prepare("CALL obtener_citas_paciente(?)");
    $st->execute([$id]);

    $data = $st->fetchAll(PDO::FETCH_ASSOC);
    try { while ($st->nextRowset()) {} } catch (PDOException $ignored) {}

    jsonResponse(['error' => false, 'data' => $data]);
}


// ── TURNOS ────────────────────────────────────────────────────────────────────

function actualizarTurno(PDO $db): void
{
    $id_turno = intval($_POST['id_turno'] ?? 0);
    $estado   = trim($_POST['estado']    ?? '');

    $validos = ['pendiente', 'en_atencion', 'completado', 'ausente'];
    if ($id_turno <= 0 || !in_array($estado, $validos, true)) {
        jsonResponse(['error' => true, 'mensaje' => 'Datos inválidos.']);
    }

    $st = $db->prepare("UPDATE turno SET estado = ? WHERE id_turno = ?");
    $st->execute([$estado, $id_turno]);
    jsonResponse(['error' => false, 'mensaje' => 'Turno actualizado.']);
}


// ── USUARIOS ──────────────────────────────────────────────────────────────────

function guardarUsuario(PDO $db): void
{
    requireRole(['admin']);

    $id       = intval($_POST['id_usuario']    ?? 0);
    $nombre   = trim($_POST['nombre_usuario']  ?? '');
    $email    = trim($_POST['email']           ?? '');
    $rol      = trim($_POST['rol']             ?? '');
    $password = trim($_POST['password']        ?? '');

    $rolesValidos = ['admin', 'recepcionista', 'medico'];

    if (!$nombre || !$email || !in_array($rol, $rolesValidos, true)) {
        jsonResponse(['error' => true, 'mensaje' => 'Datos inválidos.']);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['error' => true, 'mensaje' => 'Correo electrónico inválido.']);
    }

    if ($id > 0) {
        // En edición la contraseña es opcional; si viene se actualiza.
        if ($password !== '') {
            if (strlen($password) < 6) {
                jsonResponse(['error' => true, 'mensaje' => 'La contraseña debe tener al menos 6 caracteres.']);
            }
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $st   = $db->prepare("
                UPDATE usuario
                   SET nombre_usuario = ?,
                       email          = ?,
                       rol            = ?,
                       password_hash  = ?
                 WHERE id_usuario = ?
            ");
            $st->execute([$nombre, $email, $rol, $hash, $id]);
        } else {
            $st = $db->prepare("
                UPDATE usuario
                   SET nombre_usuario = ?,
                       email          = ?,
                       rol            = ?
                 WHERE id_usuario = ?
            ");
            $st->execute([$nombre, $email, $rol, $id]);
        }
        jsonResponse(['error' => false, 'mensaje' => 'Usuario actualizado.']);

    } else {
        // En creación la contraseña es obligatoria.
        if (strlen($password) < 6) {
            jsonResponse(['error' => true, 'mensaje' => 'La contraseña debe tener al menos 6 caracteres.']);
        }
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $st   = $db->prepare("
            INSERT INTO usuario (nombre_usuario, email, rol, password_hash, is_active)
            VALUES (?, ?, ?, ?, 1)
        ");
        $st->execute([$nombre, $email, $rol, $hash]);
        jsonResponse(['error' => false, 'mensaje' => 'Usuario creado correctamente.']);
    }
}

function toggleUsuario(PDO $db): void
{
    requireRole(['admin']);
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) jsonResponse(['error' => true, 'mensaje' => 'ID inválido.']);

    // NOT invierte is_active entre 1 y 0.
    $st = $db->prepare("UPDATE usuario SET is_active = NOT is_active WHERE id_usuario = ?");
    $st->execute([$id]);
    jsonResponse(['error' => false, 'mensaje' => 'Estado del usuario actualizado.']);
}

function eliminarUsuario(PDO $db): void
{
    requireRole(['admin']);
    $id = intval($_POST['id'] ?? 0);

    if ($id === intval($_SESSION['usuario_id'])) {
        jsonResponse(['error' => true, 'mensaje' => 'No puede eliminar su propia cuenta.']);
    }
    $st = $db->prepare("DELETE FROM usuario WHERE id_usuario = ?");
    $st->execute([$id]);
    jsonResponse(['error' => false, 'mensaje' => 'Usuario eliminado.']);
}

function cambiarPassword(PDO $db): void
{
    requireRole(['admin']);
    $id   = intval($_POST['id']              ?? 0);
    $pass = trim($_POST['nueva_password']    ?? '');

    if ($id <= 0 || strlen($pass) < 6) {
        jsonResponse(['error' => true, 'mensaje' => 'La contraseña debe tener al menos 6 caracteres.']);
    }

    $hash = password_hash($pass, PASSWORD_BCRYPT);
    $st   = $db->prepare("UPDATE usuario SET password_hash = ? WHERE id_usuario = ?");
    $st->execute([$hash, $id]);
    jsonResponse(['error' => false, 'mensaje' => 'Contraseña actualizada.']);
}