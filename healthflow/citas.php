<?php
// Gestión de citas médicas.

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/header.php';

$db  = getDB();
$hoy = date('Y-m-d');

// Filtros opcionales por GET.
$filtroFecha  = trim($_GET['fecha']  ?? '');
$filtroEstado = trim($_GET['estado'] ?? '');
$filtroMedico = intval($_GET['medico'] ?? 0);

$where  = ['1=1'];
$params = [];

if ($filtroFecha) {
    $where[]  = 'c.fecha = ?';
    $params[] = $filtroFecha;
}
if ($filtroEstado) {
    $where[]  = 'c.estado = ?';
    $params[] = $filtroEstado;
}
if ($filtroMedico > 0) {
    $where[]  = 'c.id_medico = ?';
    $params[] = $filtroMedico;
}

$whereSql = implode(' AND ', $where);

// Listado de citas con JOIN a todas las tablas relacionadas.
$stmt = $db->prepare("
    SELECT c.id_cita,
           c.fecha,
           c.hora,
           c.estado,
           c.created_at,
           p.id_paciente,
           p.nombre_paciente,
           p.apellido_paciente,
           p.documento,
           m.id_medico,
           m.nombre_medico,
           m.apellido_medico,
           e.nombre_especialidad,
           t.id_turno,
           t.numero_turno,
           t.estado AS estado_turno
      FROM cita c
      JOIN paciente     p  ON c.id_paciente    = p.id_paciente
      JOIN medico       m  ON c.id_medico      = m.id_medico
      JOIN especialidad e  ON m.id_especialidad = e.id_especialidad
      LEFT JOIN turno   t  ON t.id_cita        = c.id_cita
     WHERE $whereSql
     ORDER BY c.fecha DESC, c.hora ASC
     LIMIT 200
");
$stmt->execute($params);
$citas = $stmt->fetchAll();

// Datos para los selectores del formulario de nueva cita.
$pacientes = $db->query("
    SELECT id_paciente, nombre_paciente, apellido_paciente, documento
      FROM paciente
     ORDER BY nombre_paciente, apellido_paciente
")->fetchAll();

$medicos = $db->query("
    SELECT m.id_medico,
           m.nombre_medico,
           m.apellido_medico,
           e.nombre_especialidad
      FROM medico m
      JOIN especialidad e ON m.id_especialidad = e.id_especialidad
     ORDER BY m.nombre_medico
")->fetchAll();

// Conteo de citas del día por estado para el resumen superior.
$stCount = $db->prepare(
    "SELECT COUNT(*) FROM cita WHERE fecha = ? AND estado = ?"
);
$stCount->execute([$hoy, 'pendiente']);
$pendientesHoy  = $stCount->fetchColumn();

$stCount->execute([$hoy, 'completada']);
$completadasHoy = $stCount->fetchColumn();

$stCount->execute([$hoy, 'cancelada']);
$canceladasHoy  = $stCount->fetchColumn();
?>

<div class="page-header">
    <div>
        <h1>📅 Citas Médicas</h1>
        <p>Gestión y seguimiento de todas las citas</p>
    </div>
    <?php if (esRecepcionista()): ?>
    <button class="btn btn-primary" onclick="Modal.open('modal-cita')">
        ➕ Nueva Cita
    </button>
    <?php endif; ?>
</div>

<!-- Resumen rápido del día actual. -->
<div class="stat-grid" style="margin-bottom:1.5rem;">
    <div class="stat-card amber">
        <div class="stat-icon">⏳</div>
        <div>
            <div class="stat-value"><?= $pendientesHoy ?></div>
            <div class="stat-label">Pendientes Hoy</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon">✅</div>
        <div>
            <div class="stat-value"><?= $completadasHoy ?></div>
            <div class="stat-label">Completadas Hoy</div>
        </div>
    </div>
    <div class="stat-card red">
        <div class="stat-icon">❌</div>
        <div>
            <div class="stat-value"><?= $canceladasHoy ?></div>
            <div class="stat-label">Canceladas Hoy</div>
        </div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon">📋</div>
        <div>
            <div class="stat-value"><?= count($citas) ?></div>
            <div class="stat-label">Resultados</div>
        </div>
    </div>
</div>

<!-- Filtros de búsqueda por fecha, estado y médico. -->
<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-body" style="padding:.9rem 1.4rem;">
        <form method="GET" action="" class="search-bar">
            <div class="search-input-wrap">
                <span class="search-icon">📅</span>
                <input type="date" name="fecha" class="search-input"
                       style="padding-left:.9rem;"
                       value="<?= esc($filtroFecha) ?>">
            </div>
            <select name="estado" class="form-control" style="max-width:165px;">
                <option value="">Todos los estados</option>
                <option value="pendiente"  <?= $filtroEstado === 'pendiente'  ? 'selected' : '' ?>>⏳ Pendiente</option>
                <option value="completada" <?= $filtroEstado === 'completada' ? 'selected' : '' ?>>✅ Completada</option>
                <option value="cancelada"  <?= $filtroEstado === 'cancelada'  ? 'selected' : '' ?>>❌ Cancelada</option>
            </select>
            <select name="medico" class="form-control" style="max-width:210px;">
                <option value="">Todos los médicos</option>
                <?php foreach ($medicos as $m): ?>
                <option value="<?= $m['id_medico'] ?>"
                    <?= $filtroMedico === $m['id_medico'] ? 'selected' : '' ?>>
                    Dr. <?= esc($m['nombre_medico'] . ' ' . $m['apellido_medico']) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">🔍 Filtrar</button>
            <a href="citas.php" class="btn btn-outline">✕ Limpiar</a>
        </form>
    </div>
</div>

<!-- Tabla principal de citas. -->
<div class="card">
    <div class="card-header">
        <div class="card-title">📋 Lista de Citas</div>
        <div class="search-input-wrap" style="max-width:280px;">
            <span class="search-icon">🔍</span>
            <input type="text" class="search-input" id="search-citas"
                   placeholder="Buscar en resultados...">
        </div>
    </div>
    <div class="table-wrapper">
        <table class="table" id="tabla-citas">
            <thead>
                <tr>
                    <th>Turno</th>
                    <th>Fecha / Hora</th>
                    <th>Paciente</th>
                    <th>Médico</th>
                    <th>Especialidad</th>
                    <th>Estado Cita</th>
                    <th>Estado Turno</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($citas as $c): ?>
            <tr>
                <td>
                    <?php if ($c['numero_turno']): ?>
                    <div class="turn-number"><?= $c['numero_turno'] ?></div>
                    <?php else: ?>—<?php endif; ?>
                </td>
                <td>
                    <strong><?= date('d/m/Y', strtotime($c['fecha'])) ?></strong><br>
                    <span class="text-muted text-sm"><?= substr($c['hora'], 0, 5) ?></span>
                </td>
                <td>
                    <div style="display:flex;align-items:center;gap:.6rem;">
                        <div class="avatar">
                            <?= strtoupper(
                                substr($c['nombre_paciente'], 0, 1) .
                                substr($c['apellido_paciente'], 0, 1)
                            ) ?>
                        </div>
                        <div>
                            <strong style="font-size:.88rem;">
                                <?= esc($c['nombre_paciente'] . ' ' . $c['apellido_paciente']) ?>
                            </strong><br>
                            <span class="text-xs text-muted"><?= esc($c['documento']) ?></span>
                        </div>
                    </div>
                </td>
                <td>Dr. <?= esc($c['nombre_medico'] . ' ' . $c['apellido_medico']) ?></td>
                <td><span class="text-sm"><?= esc($c['nombre_especialidad']) ?></span></td>
                <td>
                    <span class="badge badge-<?= $c['estado'] ?>">
                        <?= esc($c['estado']) ?>
                    </span>
                </td>
                <td>
                    <?php if ($c['estado_turno']): ?>
                    <span class="badge badge-<?= $c['estado_turno'] ?>">
                        <?= esc($c['estado_turno']) ?>
                    </span>
                    <?php else: ?><span class="text-muted text-sm">—</span><?php endif; ?>
                </td>
                <td>
                    <div class="actions">
                        <?php if ($c['estado'] === 'pendiente'): ?>
                        <button class="btn btn-sm btn-success" title="Marcar completada"
                                onclick="cambiarEstado(<?= $c['id_cita'] ?>, 'completada')">✅</button>
                        <button class="btn btn-sm btn-danger" title="Cancelar"
                                onclick="cambiarEstado(<?= $c['id_cita'] ?>, 'cancelada')">❌</button>
                        <?php elseif ($c['estado'] === 'cancelada'): ?>
                        <button class="btn btn-sm btn-outline" title="Reactivar"
                                onclick="cambiarEstado(<?= $c['id_cita'] ?>, 'pendiente')">🔄</button>
                        <?php endif; ?>
                        <?php if (esAdmin()): ?>
                        <button class="btn btn-sm btn-danger" title="Eliminar"
                                onclick="eliminarCita(<?= $c['id_cita'] ?>)">🗑</button>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($citas)): ?>
            <tr><td colspan="8">
                <div class="empty-state">
                    <div class="empty-icon">📅</div>
                    <h3>Sin citas encontradas</h3>
                    <p>Intente con otros filtros o registre una nueva cita.</p>
                </div>
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal para registrar una nueva cita. -->
<div class="modal-overlay" id="modal-cita">
    <div class="modal modal-lg">
        <div class="modal-header">
            <div class="modal-title">📅 Registrar Nueva Cita</div>
            <button class="modal-close" onclick="Modal.close('modal-cita')">✕</button>
        </div>

        <form id="form-cita" onsubmit="submitCita(event)">
            <div class="modal-body">

                <!-- Búsqueda de paciente con autocompletado. -->
                <div class="form-group">
                    <label class="form-label">
                        Paciente <span class="required">*</span>
                    </label>
                    <div style="position:relative;">
                        <input type="text" id="buscar-paciente" class="form-control"
                               placeholder="Escriba nombre o número de documento..."
                               autocomplete="off"
                               oninput="buscarPacienteAuto(this.value)">
                        <div id="sugerencias-paciente" style="
                            position:absolute;top:100%;left:0;right:0;z-index:50;
                            background:#fff;border:1.5px solid var(--border);
                            border-top:none;
                            border-radius:0 0 var(--radius-sm) var(--radius-sm);
                            max-height:200px;overflow-y:auto;display:none;
                            box-shadow:var(--shadow-md);"></div>
                    </div>
                    <!-- Campo oculto que guarda el id_paciente seleccionado. -->
                    <input type="hidden" name="id_paciente" id="id_paciente_sel">
                    <div id="paciente-elegido" style="
                        margin-top:.5rem;padding:.6rem .9rem;
                        background:var(--primary-light);border-radius:var(--radius-xs);
                        font-size:.85rem;color:var(--primary-dark);display:none;">
                    </div>
                    <span class="form-hint">Busque por nombre, apellido o documento.</span>
                </div>

                <!-- Médico -->
                <div class="form-group">
                    <label class="form-label">
                        Médico <span class="required">*</span>
                    </label>
                    <select name="id_medico" id="cita_medico" class="form-control" required
                            onchange="poblarHoras()">
                        <option value="">Seleccione un médico</option>
                        <?php foreach ($medicos as $m): ?>
                        <option value="<?= $m['id_medico'] ?>">
                            Dr. <?= esc($m['nombre_medico'] . ' ' . $m['apellido_medico']) ?>
                            — <?= esc($m['nombre_especialidad']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Fecha y hora -->
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">
                            Fecha <span class="required">*</span>
                        </label>
                        <input type="date" name="fecha" id="cita_fecha"
                               class="form-control" required
                               min="<?= $hoy ?>"
                               onchange="poblarHoras()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">
                            Hora <span class="required">*</span>
                        </label>
                        <select name="hora" id="cita_hora" class="form-control" required>
                            <option value="">Seleccione médico y fecha primero</option>
                        </select>
                    </div>
                </div>

                <!-- Aviso informativo sobre la asignación automática de turno. -->
                <div id="aviso-turno" style="
                    background:var(--primary-light);
                    border-radius:var(--radius-sm);
                    padding:.85rem 1rem;
                    font-size:.85rem;
                    color:var(--primary-dark);
                    display:none;">
                    ℹ️ Al guardar se asignará automáticamente un número de turno para esa fecha.
                </div>

            </div><!-- /modal-body -->

            <div class="modal-footer">
                <button type="button" class="btn btn-outline"
                        onclick="Modal.close('modal-cita')">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btn-guardar-cita">
                    📅 Registrar Cita
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Slots disponibles: 07:00–12:00 y 14:00–17:00 cada 30 min.
// El valor enviado al servidor usa formato HH:MM:00 (TIME de MySQL).
const SLOTS = [
    '07:00','07:30','08:00','08:30','09:00','09:30','10:00','10:30',
    '11:00','11:30','12:00',
    '14:00','14:30','15:00','15:30','16:00','16:30','17:00'
];

// Autocompletado de paciente con debounce de 300 ms.
let timerBuscar;

function buscarPacienteAuto(q) {
    clearTimeout(timerBuscar);
    const sug = document.getElementById('sugerencias-paciente');

    if (q.length < 2) { sug.style.display = 'none'; return; }

    timerBuscar = setTimeout(async () => {
        const res = await API.post('api.php', { accion: 'buscar_paciente', q });
        if (!res.data || !res.data.length) { sug.style.display = 'none'; return; }

        sug.innerHTML = res.data.map(p => `
            <div onclick="elegirPaciente(${p.id_paciente},
                          '${esc(p.nombre_paciente)} ${esc(p.apellido_paciente)}',
                          '${esc(p.documento)}')"
                 style="padding:.6rem 1rem;cursor:pointer;
                        border-bottom:1px solid var(--border);font-size:.88rem;"
                 onmouseover="this.style.background='var(--bg)'"
                 onmouseout="this.style.background=''">
                <strong>${esc(p.nombre_paciente)} ${esc(p.apellido_paciente)}</strong>
                <span style="color:var(--text-muted);margin-left:.5rem;">${esc(p.documento)}</span>
            </div>
        `).join('');
        sug.style.display = 'block';
    }, 300);
}

function esc(s) {
    return String(s ?? '')
        .replace(/&/g,'&amp;').replace(/</g,'&lt;')
        .replace(/>/g,'&gt;').replace(/"/g,'&quot;')
        .replace(/'/g,'&#39;');
}

function elegirPaciente(id, nombre, doc) {
    document.getElementById('id_paciente_sel').value = id;
    document.getElementById('buscar-paciente').value  = nombre;
    document.getElementById('sugerencias-paciente').style.display = 'none';

    const aviso = document.getElementById('paciente-elegido');
    aviso.textContent = `✅ Paciente seleccionado: ${nombre} · Doc: ${doc}`;
    aviso.style.display = 'block';
}

// Cierra el dropdown de sugerencias al hacer clic fuera de él.
document.addEventListener('click', e => {
    if (!e.target.closest('#buscar-paciente') &&
        !e.target.closest('#sugerencias-paciente')) {
        document.getElementById('sugerencias-paciente').style.display = 'none';
    }
});

// Rellena el select de horas una vez que el médico y la fecha están elegidos.
function poblarHoras() {
    const medico = document.getElementById('cita_medico').value;
    const fecha  = document.getElementById('cita_fecha').value;
    const sel    = document.getElementById('cita_hora');
    const aviso  = document.getElementById('aviso-turno');

    if (!medico || !fecha) {
        sel.innerHTML = '<option value="">Seleccione médico y fecha primero</option>';
        aviso.style.display = 'none';
        return;
    }

    sel.innerHTML = '<option value="">Seleccione una hora</option>';
    SLOTS.forEach(slot => {
        const opt       = document.createElement('option');
        opt.value       = slot + ':00';
        opt.textContent = slot;
        sel.appendChild(opt);
    });

    aviso.style.display = 'block';
}

// Envía el formulario de nueva cita y recarga la página al confirmar.
async function submitCita(e) {
    e.preventDefault();

    const idPaciente = document.getElementById('id_paciente_sel').value;
    if (!idPaciente) {
        Toast.error('Por favor seleccione un paciente de la lista de sugerencias.');
        return;
    }

    const btn = document.getElementById('btn-guardar-cita');
    btn.disabled    = true;
    btn.textContent = '⏳ Registrando...';

    // id_paciente viene del campo oculto, no del input de texto.
    const data   = Object.fromEntries(new FormData(document.getElementById('form-cita')));
    data.accion     = 'registrarcita';
    data.id_paciente = idPaciente;

    const res = await API.post('api.php', data);

    btn.disabled    = false;
    btn.textContent = '📅 Registrar Cita';

    if (res.error) {
        Toast.error(res.mensaje);
    } else {
        Toast.success(`Cita registrada ✅ · Turno asignado: #${res.turno ?? '—'}`);
        Modal.close('modal-cita');
        setTimeout(() => location.reload(), 900);
    }
}

// Cambia el estado de una cita tras confirmación del usuario.
async function cambiarEstado(idCita, estado) {
    const etiquetas = {
        completada: '¿Marcar esta cita como completada?',
        cancelada:  '¿Cancelar esta cita?',
        pendiente:  '¿Reactivar esta cita?',
    };
    confirmDelete(etiquetas[estado] ?? '¿Confirmar cambio?', async () => {
        const res = await API.post('api.php', {
            accion:  'actualizar_estado',
            id_cita: idCita,
            estado
        });
        if (res.error) Toast.error(res.mensaje);
        else { Toast.success(res.mensaje); setTimeout(() => location.reload(), 700); }
    });
}

// Elimina una cita tras confirmación del usuario.
function eliminarCita(id) {
    confirmDelete('¿Eliminar esta cita permanentemente?', async () => {
        const res = await API.post('api.php', { accion: 'eliminar_cita', id });
        if (res.error) Toast.error(res.mensaje);
        else { Toast.success(res.mensaje); setTimeout(() => location.reload(), 700); }
    });
}

// Búsqueda rápida sobre las filas ya cargadas en la tabla.
initTableSearch('search-citas', 'tabla-citas');
</script>

<?php require_once __DIR__ . '/footer.php'; ?>