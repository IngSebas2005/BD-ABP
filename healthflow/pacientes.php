<?php
// Gestión de pacientes: listado, registro, edición y eliminación

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/header.php';

$db = getDB();

// Obtener todos los pacientes ordenados por nombre
$pacientes = $db->query("
    SELECT p.*, COUNT(c.id_cita) AS total_citas
    FROM paciente p
    LEFT JOIN cita c ON c.id_paciente = p.id_paciente
    GROUP BY p.id_paciente
    ORDER BY p.nombre_paciente, p.apellido_paciente
")->fetchAll();

$totalPacientes = count($pacientes);
?>

<div class="page-header">
    <div>
        <h1>👥 Pacientes</h1>
        <p><?= $totalPacientes ?> paciente<?= $totalPacientes !== 1 ? 's' : '' ?> registrado<?= $totalPacientes !== 1 ? 's' : '' ?></p>
    </div>
    <?php if (esRecepcionista()): ?>
    <button class="btn btn-primary" onclick="abrirModalPaciente()">
        ➕ Nuevo Paciente
    </button>
    <?php endif; ?>
</div>

<!-- Barra de búsqueda -->
<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-body" style="padding:.9rem 1.4rem;">
        <div class="search-bar">
            <div class="search-input-wrap">
                <span class="search-icon">🔍</span>
                <input type="text" class="search-input" id="search-pacientes"
                       placeholder="Buscar por nombre, apellido o documento...">
            </div>
            <select class="form-control" id="filter-status" style="max-width:180px;"
                    onchange="filtrarPacientes()">
                <option value="">Todos</option>
                <option value="con_citas">Con citas</option>
                <option value="sin_citas">Sin citas</option>
            </select>
        </div>
    </div>
</div>

<!-- Tabla de pacientes -->
<div class="card">
    <div class="table-wrapper">
        <table class="table" id="tabla-pacientes">
            <thead>
                <tr>
                    <th>#ID</th>
                    <th>Paciente</th>
                    <th>Documento</th>
                    <th>Teléfono</th>
                    <th>Edad</th>
                    <th>Dirección</th>
                    <th>Citas</th>
                    <th>Registrado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($pacientes as $p): ?>
            <tr data-citas="<?= $p['total_citas'] ?>">
                <td><span class="text-muted text-sm">#<?= $p['id_paciente'] ?></span></td>
                <td>
                    <div style="display:flex;align-items:center;gap:.75rem;">
                        <div class="avatar">
                            <?= strtoupper(substr($p['nombre_paciente'],0,1) . substr($p['apellido_paciente'],0,1)) ?>
                        </div>
                        <div>
                            <strong><?= esc($p['nombre_paciente'] . ' ' . $p['apellido_paciente']) ?></strong>
                        </div>
                    </div>
                </td>
                <td><span class="text-sm"><?= esc($p['documento']) ?></span></td>
                <td><?= esc($p['telefono'] ?: '—') ?></td>
                <td><?= $p['edad'] ? $p['edad'] . ' años' : '—' ?></td>
                <td>
                    <span class="text-sm text-muted" style="max-width:160px;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= esc($p['direccion'] ?? '') ?>">
                        <?= esc($p['direccion'] ?: '—') ?>
                    </span>
                </td>
                <td>
                    <?php if ($p['total_citas'] > 0): ?>
                    <span class="badge badge-completado"><?= $p['total_citas'] ?> cita<?= $p['total_citas'] != 1 ? 's' : '' ?></span>
                    <?php else: ?>
                    <span class="text-muted text-sm">Sin citas</span>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="text-sm text-muted">
                        <?= date('d/m/Y', strtotime($p['created_at'])) ?>
                    </span>
                </td>
                <td>
                    <div class="actions">
                        <!-- Ver historial de citas -->
                        <button class="btn btn-sm btn-outline" title="Ver citas"
                                onclick="verCitasPaciente(<?= $p['id_paciente'] ?>, '<?= esc(addslashes($p['nombre_paciente'] . ' ' . $p['apellido_paciente'])) ?>')">
                            📋
                        </button>
                        <?php if (esRecepcionista()): ?>
                        <!-- Editar paciente -->
                        <button class="btn btn-sm btn-outline" title="Editar"
                                onclick="editarPaciente(<?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>)">
                            ✏️
                        </button>
                        <?php endif; ?>
                        <?php if (esAdmin()): ?>
                        <!-- Eliminar paciente -->
                        <button class="btn btn-sm btn-danger" title="Eliminar"
                                onclick="eliminarPaciente(<?= $p['id_paciente'] ?>, '<?= esc(addslashes($p['nombre_paciente'])) ?>')">
                            🗑
                        </button>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($pacientes)): ?>
            <tr>
                <td colspan="9">
                    <div class="empty-state">
                        <div class="empty-icon">👥</div>
                        <h3>Sin pacientes registrados</h3>
                        <p>Comience registrando el primer paciente del sistema.</p>
                    </div>
                </td>
            </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ======= MODAL: CREAR/EDITAR PACIENTE ======= -->
<div class="modal-overlay" id="modal-paciente">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title" id="modal-paciente-title">➕ Nuevo Paciente</div>
            <button class="modal-close" onclick="Modal.close('modal-paciente')">✕</button>
        </div>
        <form id="form-paciente" onsubmit="submitPaciente(event)">
            <div class="modal-body">
                <input type="hidden" name="id_paciente" id="p_id" value="0">

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nombre <span class="required">*</span></label>
                        <input type="text" name="nombre_paciente" id="p_nombre"
                               class="form-control" placeholder="Ej: Juan" required maxlength="100">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Apellido <span class="required">*</span></label>
                        <input type="text" name="apellido_paciente" id="p_apellido"
                               class="form-control" placeholder="Ej: García" required maxlength="100">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Documento de identidad <span class="required">*</span></label>
                    <input type="text" name="documento" id="p_documento"
                           class="form-control" placeholder="Ej: 1234567890" required maxlength="20">
                    <span class="form-hint">Número único, no puede repetirse.</span>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Teléfono</label>
                        <input type="tel" name="telefono" id="p_telefono"
                               class="form-control" placeholder="Ej: 3001234567" maxlength="15">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Edad</label>
                        <input type="number" name="edad" id="p_edad"
                               class="form-control" placeholder="Ej: 35" min="0" max="120">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Dirección</label>
                    <input type="text" name="direccion" id="p_direccion"
                           class="form-control" placeholder="Ej: Calle 10 #20-30" maxlength="255">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="Modal.close('modal-paciente')">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btn-guardar-paciente">💾 Guardar Paciente</button>
            </div>
        </form>
    </div>
</div>

<!-- ======= MODAL: HISTORIAL DE CITAS ======= -->
<div class="modal-overlay" id="modal-historial">
    <div class="modal modal-lg">
        <div class="modal-header">
            <div class="modal-title" id="modal-historial-title">📋 Historial de Citas</div>
            <button class="modal-close" onclick="Modal.close('modal-historial')">✕</button>
        </div>
        <div class="modal-body">
            <div id="historial-content">
                <div style="text-align:center;padding:2rem;">
                    <div class="spinner" style="margin:0 auto;"></div>
                    <p style="margin-top:.75rem;color:var(--text-muted);">Cargando historial...</p>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="Modal.close('modal-historial')">Cerrar</button>
        </div>
    </div>
</div>

<script>
// ---- Abrir modal para nuevo paciente ----
function abrirModalPaciente() {
    document.getElementById('modal-paciente-title').textContent = '➕ Nuevo Paciente';
    resetForm('form-paciente');
    document.getElementById('p_id').value = '0';
    Modal.open('modal-paciente');
}

// ---- Llenar formulario con datos del paciente ----
function editarPaciente(p) {
    document.getElementById('modal-paciente-title').textContent = '✏️ Editar Paciente';
    document.getElementById('p_id').value       = p.id_paciente;
    document.getElementById('p_nombre').value   = p.nombre_paciente;
    document.getElementById('p_apellido').value = p.apellido_paciente;
    document.getElementById('p_documento').value = p.documento;
    document.getElementById('p_telefono').value = p.telefono || '';
    document.getElementById('p_edad').value     = p.edad || '';
    document.getElementById('p_direccion').value = p.direccion || '';
    Modal.open('modal-paciente');
}

// ---- Enviar formulario de paciente ----
async function submitPaciente(e) {
    e.preventDefault();
    if (!validateForm('form-paciente')) return;

    const btn = document.getElementById('btn-guardar-paciente');
    btn.disabled = true;
    btn.textContent = '⏳ Guardando...';

    const data = Object.fromEntries(new FormData(document.getElementById('form-paciente')));
    data.accion = 'guardar_paciente';

    const res = await API.post('api.php', data);
    btn.disabled = false;
    btn.textContent = '💾 Guardar Paciente';

    if (res.error) {
        Toast.error(res.mensaje);
    } else {
        Toast.success(res.mensaje);
        Modal.close('modal-paciente');
        // Recargar página para mostrar cambios
        setTimeout(() => location.reload(), 800);
    }
}

// ---- Eliminar paciente ----
function eliminarPaciente(id, nombre) {
    confirmDelete(`¿Eliminar al paciente "${nombre}"? También se eliminarán sus citas.`, async () => {
        const res = await API.post('api.php', { accion: 'eliminar_paciente', id });
        if (res.error) {
            Toast.error(res.mensaje);
        } else {
            Toast.success(res.mensaje);
            setTimeout(() => location.reload(), 800);
        }
    });
}

// ---- Ver historial de citas del paciente ----
async function verCitasPaciente(id, nombre) {
    document.getElementById('modal-historial-title').textContent = `📋 Historial: ${nombre}`;
    Modal.open('modal-historial');

    const res = await API.post('api.php', { accion: 'citas_paciente', id_paciente: id });
    const contenedor = document.getElementById('historial-content');

    if (res.error || !res.data?.length) {
        contenedor.innerHTML = `
            <div class="empty-state">
                <div class="empty-icon">📅</div>
                <h3>Sin citas registradas</h3>
                <p>Este paciente no tiene historial de citas.</p>
            </div>`;
        return;
    }

    // Construir tabla de historial
    let html = `<div class="table-wrapper"><table class="table">
        <thead><tr>
            <th>#Cita</th><th>Fecha</th><th>Hora</th>
            <th>Médico</th><th>Especialidad</th><th>Estado</th>
        </tr></thead><tbody>`;

    res.data.forEach(c => {
        const fecha = formatDate(c.fecha);
        const hora  = c.hora.substring(0,5);
        html += `<tr>
            <td>#${c.id_cita}</td>
            <td>${fecha}</td>
            <td>${hora}</td>
            <td>Dr. ${c.nombre_medico} ${c.apellido_medico}</td>
            <td>${c.especialidad}</td>
            <td><span class="badge badge-${c.estado}">${c.estado}</span></td>
        </tr>`;
    });

    html += '</tbody></table></div>';
    contenedor.innerHTML = html;
}

// ---- Filtro por citas ----
function filtrarPacientes() {
    const val  = document.getElementById('filter-status').value;
    const rows = document.querySelectorAll('#tabla-pacientes tbody tr');
    rows.forEach(row => {
        const citas = parseInt(row.dataset.citas || '0');
        if (val === 'con_citas')  row.style.display = citas > 0 ? '' : 'none';
        else if (val === 'sin_citas') row.style.display = citas === 0 ? '' : 'none';
        else row.style.display = '';
    });
}

// Inicializar búsqueda en tabla
initTableSearch('search-pacientes', 'tabla-pacientes');

// Utilitarios de formato de fecha
function formatDate(d) {
    if (!d) return '';
    const [y,m,dd] = d.split('-');
    return `${dd}/${m}/${y}`;
}
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
