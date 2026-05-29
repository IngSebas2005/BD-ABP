<?php
// Panel de gestión de turnos: control en tiempo real

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/header.php';

$db  = getDB();
$hoy = date('Y-m-d');

// Turnos de hoy con toda la información
$stmt = $db->prepare("
    SELECT t.id_turno, t.numero_turno, t.fecha, t.estado AS estado_turno, t.created_at,
           c.id_cita, c.hora, c.estado AS estado_cita,
           p.nombre_paciente, p.apellido_paciente, p.documento, p.telefono,
           m.nombre_medico, m.apellido_medico,
           e.nombre_especialidad
    FROM turno t
    JOIN cita c      ON t.id_cita     = c.id_cita
    JOIN paciente p  ON c.id_paciente = p.id_paciente
    JOIN medico m    ON c.id_medico   = m.id_medico
    JOIN especialidad e ON m.id_especialidad = e.id_especialidad
    WHERE t.fecha = ?
    ORDER BY t.numero_turno ASC
");
$stmt->execute([$hoy]);
$turnos = $stmt->fetchAll();

// Conteos por estado
$pendientes   = array_filter($turnos, fn($t) => $t['estado_turno'] === 'pendiente');
$enAtencion   = array_filter($turnos, fn($t) => $t['estado_turno'] === 'en_atencion');
$completados  = array_filter($turnos, fn($t) => $t['estado_turno'] === 'completado');
$ausentes     = array_filter($turnos, fn($t) => $t['estado_turno'] === 'ausente');
?>

<div class="page-header">
    <div>
        <h1>🎫 Turnos de Hoy</h1>
        <p><?= date('d/m/Y') ?> · <?= count($turnos) ?> turno<?= count($turnos) !== 1 ? 's' : '' ?> registrado<?= count($turnos) !== 1 ? 's' : '' ?></p>
    </div>
    <div class="d-flex gap-1">
        <a href="turnos_display.php" target="_blank" class="btn btn-outline">📺 Pantalla Pública</a>
        <button class="btn btn-primary" onclick="recargarTurnos()">🔄 Actualizar</button>
    </div>
</div>

<!-- Resumen de estados -->
<div class="stat-grid" style="margin-bottom:1.5rem;">
    <div class="stat-card amber">
        <div class="stat-icon">⏳</div>
        <div>
            <div class="stat-value"><?= count($pendientes) ?></div>
            <div class="stat-label">En Espera</div>
        </div>
    </div>
    <div class="stat-card cyan">
        <div class="stat-icon">🔵</div>
        <div>
            <div class="stat-value"><?= count($enAtencion) ?></div>
            <div class="stat-label">En Atención</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon">✅</div>
        <div>
            <div class="stat-value"><?= count($completados) ?></div>
            <div class="stat-label">Completados</div>
        </div>
    </div>
    <div class="stat-card red">
        <div class="stat-icon">🚫</div>
        <div>
            <div class="stat-value"><?= count($ausentes) ?></div>
            <div class="stat-label">Ausentes</div>
        </div>
    </div>
</div>

<!-- Tabs de filtro por estado -->
<div style="display:flex;gap:.5rem;margin-bottom:1rem;flex-wrap:wrap;">
    <button class="btn btn-primary tab-btn" onclick="filtrarEstado('todos')" data-tab="todos">
        Todos (<?= count($turnos) ?>)
    </button>
    <button class="btn btn-outline tab-btn" onclick="filtrarEstado('pendiente')" data-tab="pendiente">
        ⏳ En Espera (<?= count($pendientes) ?>)
    </button>
    <button class="btn btn-outline tab-btn" onclick="filtrarEstado('en_atencion')" data-tab="en_atencion">
        🔵 En Atención (<?= count($enAtencion) ?>)
    </button>
    <button class="btn btn-outline tab-btn" onclick="filtrarEstado('completado')" data-tab="completado">
        ✅ Completados (<?= count($completados) ?>)
    </button>
    <button class="btn btn-outline tab-btn" onclick="filtrarEstado('ausente')" data-tab="ausente">
        🚫 Ausentes (<?= count($ausentes) ?>)
    </button>
</div>

<!-- Tabla de turnos -->
<div class="card">
    <div class="card-header">
        <div class="card-title">🎫 Control de Turnos</div>
        <div class="search-input-wrap" style="max-width:260px;">
            <span class="search-icon">🔍</span>
            <input type="text" class="search-input" id="search-turnos"
                   placeholder="Buscar turno...">
        </div>
    </div>
    <div class="table-wrapper">
        <table class="table" id="tabla-turnos">
            <thead>
                <tr>
                    <th>Nº Turno</th>
                    <th>Hora</th>
                    <th>Paciente</th>
                    <th>Documento</th>
                    <th>Médico</th>
                    <th>Especialidad</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="tbody-turnos">
            <?php if (empty($turnos)): ?>
            <tr><td colspan="8">
                <div class="empty-state">
                    <div class="empty-icon">🎫</div>
                    <h3>Sin turnos para hoy</h3>
                    <p>Registre citas en la sección de Citas para generar turnos.</p>
                    <a href="citas.php" class="btn btn-primary" style="margin-top:1rem;">Ir a Citas</a>
                </div>
            </td></tr>
            <?php else: ?>
            <?php foreach ($turnos as $t): ?>
            <tr data-estado="<?= esc($t['estado_turno']) ?>" data-id="<?= $t['id_turno'] ?>">
                <td>
                    <div class="turn-number"
                         style="<?= $t['estado_turno'] === 'en_atencion' ? 'background:var(--primary);color:#fff;animation:pulse-number 1.5s ease-in-out infinite;' : '' ?>">
                        <?= $t['numero_turno'] ?>
                    </div>
                </td>
                <td>
                    <strong><?= substr($t['hora'],0,5) ?></strong>
                </td>
                <td>
                    <div style="display:flex;align-items:center;gap:.6rem;">
                        <div class="avatar" style="<?= $t['estado_turno'] === 'en_atencion' ? 'background:linear-gradient(135deg,var(--primary),var(--secondary))' : '' ?>">
                            <?= strtoupper(substr($t['nombre_paciente'],0,1).substr($t['apellido_paciente'],0,1)) ?>
                        </div>
                        <div>
                            <strong style="font-size:.88rem;"><?= esc($t['nombre_paciente'].' '.$t['apellido_paciente']) ?></strong>
                            <?php if ($t['telefono']): ?>
                            <div style="font-size:.74rem;color:var(--text-muted);">📞 <?= esc($t['telefono']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </td>
                <td><span class="text-sm text-muted"><?= esc($t['documento']) ?></span></td>
                <td>Dr. <?= esc($t['nombre_medico'].' '.$t['apellido_medico']) ?></td>
                <td><span class="text-sm"><?= esc($t['nombre_especialidad']) ?></span></td>
                <td>
                    <span class="badge badge-<?= $t['estado_turno'] ?>">
                        <?= esc($t['estado_turno']) ?>
                    </span>
                </td>
                <td>
                    <div class="actions">
                        <?php if ($t['estado_turno'] === 'pendiente'): ?>
                        <button class="btn btn-sm btn-primary" title="Llamar / Pasar a atención"
                                onclick="cambiarTurno(<?= $t['id_turno'] ?>, <?= $t['id_cita'] ?>, 'en_atencion')">
                            📢 Llamar
                        </button>
                        <button class="btn btn-sm btn-danger" title="Marcar ausente"
                                onclick="cambiarTurno(<?= $t['id_turno'] ?>, <?= $t['id_cita'] ?>, 'ausente')">
                            🚫
                        </button>

                        <?php elseif ($t['estado_turno'] === 'en_atencion'): ?>
                        <button class="btn btn-sm btn-success" title="Marcar completado"
                                onclick="cambiarTurno(<?= $t['id_turno'] ?>, <?= $t['id_cita'] ?>, 'completado')">
                            ✅ Completar
                        </button>

                        <?php elseif ($t['estado_turno'] === 'ausente'): ?>
                        <button class="btn btn-sm btn-outline" title="Reactivar turno"
                                onclick="cambiarTurno(<?= $t['id_turno'] ?>, <?= $t['id_cita'] ?>, 'pendiente')">
                            🔄 Reactivar
                        </button>

                        <?php else: ?>
                        <span class="text-muted text-sm">Finalizado</span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
@keyframes pulse-number {
    0%,100% { box-shadow:0 0 0 0 rgba(14,165,233,.4); }
    50%      { box-shadow:0 0 0 8px rgba(14,165,233,0); }
}
</style>

<script>
// ---- Cambiar estado de un turno ----
async function cambiarTurno(idTurno, idCita, estado) {
    const labels = {
        'en_atencion': '¿Llamar a este paciente?',
        'completado':  '¿Marcar como completado?',
        'ausente':     '¿Marcar como ausente?',
        'pendiente':   '¿Reactivar este turno?',
    };

    confirmDelete(labels[estado] || '¿Confirmar cambio?', async () => {
        const res = await API.post('api.php', {
            accion: 'actualizar_turno',
            id_turno: idTurno,
            estado
        });

        if (res.error) {
            Toast.error(res.mensaje);
        } else {
            Toast.success(res.mensaje);
            // Si se llama a un paciente, actualizar también la cita
            if (estado === 'completado') {
                await API.post('api.php', {
                    accion: 'actualizar_estado',
                    id_cita: idCita,
                    estado: 'completada'
                });
            }
            setTimeout(() => location.reload(), 700);
        }
    });
}

// ---- Filtrar por estado ----
function filtrarEstado(estado) {
    // Actualizar tabs
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.toggle('btn-primary', btn.dataset.tab === estado);
        btn.classList.toggle('btn-outline',  btn.dataset.tab !== estado);
    });

    // Mostrar/ocultar filas
    document.querySelectorAll('#tbody-turnos tr').forEach(row => {
        if (estado === 'todos' || row.dataset.estado === estado) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// ---- Recargar turnos ----
function recargarTurnos() {
    location.reload();
}

// ---- Auto-refresh cada 30 segundos ----
setInterval(() => {
    // Refrescar silenciosamente si no hay modales abiertos
    if (!document.querySelector('.modal-overlay.show')) {
        location.reload();
    }
}, 30000);

// Búsqueda en tabla
initTableSearch('search-turnos', 'tabla-turnos');

// Indicador de auto-refresh
let countdown = 30;
const refreshIndicator = document.createElement('div');
refreshIndicator.style.cssText = 'position:fixed;bottom:1rem;right:1rem;background:var(--bg-card);border:1px solid var(--border);border-radius:99px;padding:.4rem .9rem;font-size:.75rem;color:var(--text-muted);box-shadow:var(--shadow);z-index:50;';
document.body.appendChild(refreshIndicator);

setInterval(() => {
    countdown--;
    refreshIndicator.textContent = `🔄 Auto-actualiza en ${countdown}s`;
    if (countdown <= 0) countdown = 30;
}, 1000);
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
