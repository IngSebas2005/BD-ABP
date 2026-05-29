<?php
// Gestión de médicos: listado, registro y edición

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/header.php';

$db = getDB();

// Listar médicos con su especialidad y conteo de citas
$medicos = $db->query("
    SELECT m.*, e.nombre_especialidad,
           COUNT(c.id_cita) AS total_citas
    FROM medico m
    JOIN especialidad e ON m.id_especialidad = e.id_especialidad
    LEFT JOIN cita c    ON c.id_medico = m.id_medico
    GROUP BY m.id_medico
    ORDER BY m.nombre_medico, m.apellido_medico
")->fetchAll();

// Listar especialidades para el selector
$especialidades = $db->query("
    SELECT id_especialidad, nombre_especialidad
    FROM especialidad ORDER BY nombre_especialidad
")->fetchAll();
?>

<div class="page-header">
    <div>
        <h1>🩺 Médicos</h1>
        <p><?= count($medicos) ?> médico<?= count($medicos) !== 1 ? 's' : '' ?> registrado<?= count($medicos) !== 1 ? 's' : '' ?></p>
    </div>
    <?php if (esAdmin()): ?>
    <button class="btn btn-primary" onclick="abrirModalMedico()">➕ Nuevo Médico</button>
    <?php endif; ?>
</div>

<!-- Búsqueda -->
<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-body" style="padding:.9rem 1.4rem;">
        <div class="search-bar">
            <div class="search-input-wrap">
                <span class="search-icon">🔍</span>
                <input type="text" class="search-input" id="search-medicos"
                       placeholder="Buscar por nombre o especialidad...">
            </div>
            <select class="form-control" id="filter-esp" style="max-width:220px;"
                    onchange="filtrarEspecialidad()">
                <option value="">Todas las especialidades</option>
                <?php foreach ($especialidades as $e): ?>
                <option value="<?= esc($e['nombre_especialidad']) ?>">
                    <?= esc($e['nombre_especialidad']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</div>

<!-- Tarjetas de médicos -->
<div id="grid-medicos" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1.25rem;">
<?php foreach ($medicos as $m): ?>
<div class="card medico-card" data-esp="<?= esc($m['nombre_especialidad']) ?>"
     style="transition:var(--transition);" onmouseover="this.style.boxShadow='var(--shadow-md)';this.style.transform='translateY(-2px)'"
     onmouseout="this.style.boxShadow='var(--shadow)';this.style.transform=''">
    <div class="card-body" style="padding:1.5rem;">

        <!-- Avatar y nombre -->
        <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.2rem;">
            <div class="avatar lg" style="background:linear-gradient(135deg,#0EA5E9,#8B5CF6);">
                <?= strtoupper(substr($m['nombre_medico'],0,1) . substr($m['apellido_medico'],0,1)) ?>
            </div>
            <div>
                <strong style="font-size:1rem;">Dr. <?= esc($m['nombre_medico'] . ' ' . $m['apellido_medico']) ?></strong>
                <div>
                    <span class="badge badge-admin" style="font-size:.7rem;">
                        <?= esc($m['nombre_especialidad']) ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Info -->
        <div style="display:flex;flex-direction:column;gap:.5rem;font-size:.85rem;color:var(--text-muted);">
            <div style="display:flex;align-items:center;gap:.5rem;">
                📞 <?= esc($m['telefono'] ?: 'Sin teléfono') ?>
            </div>
            <div style="display:flex;align-items:center;gap:.5rem;">
                📅 <?= $m['total_citas'] ?> cita<?= $m['total_citas'] != 1 ? 's' : '' ?> en total
            </div>
            <div style="display:flex;align-items:center;gap:.5rem;font-size:.75rem;">
                🗓 Registrado: <?= date('d/m/Y', strtotime($m['created_at'])) ?>
            </div>
        </div>

        <!-- Acciones -->
        <?php if (esAdmin()): ?>
        <div class="actions" style="margin-top:1.2rem;padding-top:1rem;border-top:1px solid var(--border);">
            <button class="btn btn-sm btn-outline" style="flex:1;"
                    onclick="editarMedico(<?= htmlspecialchars(json_encode($m), ENT_QUOTES) ?>)">
                ✏️ Editar
            </button>
            <button class="btn btn-sm btn-danger"
                    onclick="eliminarMedico(<?= $m['id_medico'] ?>, '<?= esc(addslashes($m['nombre_medico'])) ?>')">
                🗑
            </button>
        </div>
        <?php endif; ?>

    </div>
</div>
<?php endforeach; ?>

<?php if (empty($medicos)): ?>
<div class="card" style="grid-column:1/-1;">
    <div class="empty-state">
        <div class="empty-icon">🩺</div>
        <h3>Sin médicos registrados</h3>
        <p>Registre el primer médico para comenzar.</p>
    </div>
</div>
<?php endif; ?>
</div>

<!-- ======= MODAL MÉDICO ======= -->
<div class="modal-overlay" id="modal-medico">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title" id="modal-medico-title">➕ Nuevo Médico</div>
            <button class="modal-close" onclick="Modal.close('modal-medico')">✕</button>
        </div>
        <form id="form-medico" onsubmit="submitMedico(event)">
            <div class="modal-body">
                <input type="hidden" name="id_medico" id="m_id" value="0">

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nombre <span class="required">*</span></label>
                        <input type="text" name="nombre_medico" id="m_nombre"
                               class="form-control" placeholder="Ej: Carlos" required maxlength="100">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Apellido <span class="required">*</span></label>
                        <input type="text" name="apellido_medico" id="m_apellido"
                               class="form-control" placeholder="Ej: Mendoza" required maxlength="100">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Especialidad <span class="required">*</span></label>
                    <select name="id_especialidad" id="m_especialidad" class="form-control" required>
                        <option value="">Seleccione una especialidad</option>
                        <?php foreach ($especialidades as $e): ?>
                        <option value="<?= $e['id_especialidad'] ?>">
                            <?= esc($e['nombre_especialidad']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Teléfono</label>
                    <input type="tel" name="telefono" id="m_telefono"
                           class="form-control" placeholder="Ej: 3001234567" maxlength="15">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="Modal.close('modal-medico')">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btn-guardar-medico">💾 Guardar Médico</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModalMedico() {
    document.getElementById('modal-medico-title').textContent = '➕ Nuevo Médico';
    resetForm('form-medico');
    document.getElementById('m_id').value = '0';
    Modal.open('modal-medico');
}

function editarMedico(m) {
    document.getElementById('modal-medico-title').textContent = '✏️ Editar Médico';
    document.getElementById('m_id').value          = m.id_medico;
    document.getElementById('m_nombre').value      = m.nombre_medico;
    document.getElementById('m_apellido').value    = m.apellido_medico;
    document.getElementById('m_especialidad').value = m.id_especialidad;
    document.getElementById('m_telefono').value    = m.telefono || '';
    Modal.open('modal-medico');
}

async function submitMedico(e) {
    e.preventDefault();
    if (!validateForm('form-medico')) return;

    const btn = document.getElementById('btn-guardar-medico');
    btn.disabled = true; btn.textContent = '⏳ Guardando...';

    const data = Object.fromEntries(new FormData(document.getElementById('form-medico')));
    data.accion = 'guardar_medico';

    const res = await API.post('api.php', data);
    btn.disabled = false; btn.textContent = '💾 Guardar Médico';

    if (res.error) { Toast.error(res.mensaje); }
    else { Toast.success(res.mensaje); Modal.close('modal-medico'); setTimeout(() => location.reload(), 800); }
}

function eliminarMedico(id, nombre) {
    confirmDelete(`¿Eliminar al Dr. "${nombre}"?`, async () => {
        const res = await API.post('api.php', { accion: 'eliminar_medico', id });
        if (res.error) Toast.error(res.mensaje);
        else { Toast.success(res.mensaje); setTimeout(() => location.reload(), 800); }
    });
}

// Filtrar por especialidad
function filtrarEspecialidad() {
    const val   = document.getElementById('filter-esp').value.toLowerCase();
    const cards = document.querySelectorAll('.medico-card');
    cards.forEach(c => {
        c.style.display = !val || c.dataset.esp.toLowerCase().includes(val) ? '' : 'none';
    });
}

// Búsqueda en tarjetas (texto libre)
document.getElementById('search-medicos').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.medico-card').forEach(c => {
        c.style.display = c.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
