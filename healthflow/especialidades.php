<?php
// Gestión de especialidades médicas

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/header.php';

$db = getDB();

// Especialidades con conteo de médicos y citas asociadas
$especialidades = $db->query("
    SELECT e.*,
           COUNT(DISTINCT m.id_medico) AS total_medicos,
           COUNT(DISTINCT c.id_cita)   AS total_citas
    FROM especialidad e
    LEFT JOIN medico m ON m.id_especialidad = e.id_especialidad
    LEFT JOIN cita c   ON c.id_medico = m.id_medico
    GROUP BY e.id_especialidad
    ORDER BY e.nombre_especialidad
")->fetchAll();

// Paleta de colores para las tarjetas
$colores = [
    'linear-gradient(135deg,#0EA5E9,#0284C7)',
    'linear-gradient(135deg,#10B981,#059669)',
    'linear-gradient(135deg,#8B5CF6,#6D28D9)',
    'linear-gradient(135deg,#F59E0B,#D97706)',
    'linear-gradient(135deg,#EF4444,#DC2626)',
    'linear-gradient(135deg,#06B6D4,#0891B2)',
    'linear-gradient(135deg,#EC4899,#DB2777)',
    'linear-gradient(135deg,#84CC16,#65A30D)',
];

$iconos = ['🫀','👶','🩺','🧠','🦴','👁','🦷','🫁','🩻','💊','🧬','🔬'];
?>

<div class="page-header">
    <div>
        <h1>🔬 Especialidades</h1>
        <p><?= count($especialidades) ?> especialidad<?= count($especialidades) !== 1 ? 'es' : '' ?> registrada<?= count($especialidades) !== 1 ? 's' : '' ?></p>
    </div>
    <?php if (esAdmin()): ?>
    <button class="btn btn-primary" onclick="abrirModal()">➕ Nueva Especialidad</button>
    <?php endif; ?>
</div>

<!-- Búsqueda -->
<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-body" style="padding:.9rem 1.4rem;">
        <div class="search-input-wrap" style="max-width:400px;">
            <span class="search-icon">🔍</span>
            <input type="text" class="search-input" id="search-esp"
                   placeholder="Buscar especialidad...">
        </div>
    </div>
</div>

<!-- Grid de tarjetas -->
<div id="grid-esp" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:1.25rem;">
<?php foreach ($especialidades as $i => $e): ?>
<?php
    $color = $colores[$i % count($colores)];
    $icono = $iconos[$i % count($iconos)];
?>
<div class="card esp-card"
     style="overflow:hidden;transition:var(--transition);"
     onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='var(--shadow-lg)'"
     onmouseout="this.style.transform='';this.style.boxShadow='var(--shadow)'">

    <!-- Barra de color superior -->
    <div style="height:8px;background:<?= $color ?>;"></div>

    <div class="card-body" style="padding:1.4rem;">
        <!-- Ícono y nombre -->
        <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.2rem;">
            <div style="width:50px;height:50px;border-radius:14px;background:<?= $color ?>;
                        display:flex;align-items:center;justify-content:center;font-size:1.5rem;flex-shrink:0;">
                <?= $icono ?>
            </div>
            <div>
                <strong style="font-size:1.05rem;color:var(--text);">
                    <?= esc($e['nombre_especialidad']) ?>
                </strong>
            </div>
        </div>

        <!-- Estadísticas -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:1.2rem;">
            <div style="text-align:center;padding:.75rem;background:var(--bg);border-radius:var(--radius-sm);">
                <div style="font-size:1.4rem;font-weight:800;color:var(--primary);"><?= $e['total_medicos'] ?></div>
                <div style="font-size:.72rem;color:var(--text-muted);">Médico<?= $e['total_medicos'] != 1 ? 's' : '' ?></div>
            </div>
            <div style="text-align:center;padding:.75rem;background:var(--bg);border-radius:var(--radius-sm);">
                <div style="font-size:1.4rem;font-weight:800;color:var(--secondary);"><?= $e['total_citas'] ?></div>
                <div style="font-size:.72rem;color:var(--text-muted);">Cita<?= $e['total_citas'] != 1 ? 's' : '' ?></div>
            </div>
        </div>

        <!-- Acciones -->
        <?php if (esAdmin()): ?>
        <div class="actions">
            <button class="btn btn-sm btn-outline" style="flex:1;"
                    onclick="editarEspecialidad(<?= $e['id_especialidad'] ?>, '<?= esc(addslashes($e['nombre_especialidad'])) ?>')">
                ✏️ Editar
            </button>
            <?php if ($e['total_medicos'] == 0): ?>
            <button class="btn btn-sm btn-danger"
                    onclick="eliminarEspecialidad(<?= $e['id_especialidad'] ?>, '<?= esc(addslashes($e['nombre_especialidad'])) ?>')">
                🗑
            </button>
            <?php else: ?>
            <button class="btn btn-sm btn-outline" disabled title="Tiene médicos asociados">🔒</button>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>

<?php if (empty($especialidades)): ?>
<div class="card" style="grid-column:1/-1;">
    <div class="empty-state">
        <div class="empty-icon">🔬</div>
        <h3>Sin especialidades</h3>
        <p>Registre la primera especialidad médica.</p>
    </div>
</div>
<?php endif; ?>
</div>

<!-- ======= MODAL ESPECIALIDAD ======= -->
<div class="modal-overlay" id="modal-esp">
    <div class="modal modal-sm">
        <div class="modal-header">
            <div class="modal-title" id="modal-esp-title">➕ Nueva Especialidad</div>
            <button class="modal-close" onclick="Modal.close('modal-esp')">✕</button>
        </div>
        <form id="form-esp" onsubmit="submitEspecialidad(event)">
            <div class="modal-body">
                <input type="hidden" name="id_especialidad" id="esp_id" value="0">
                <div class="form-group">
                    <label class="form-label">Nombre de la especialidad <span class="required">*</span></label>
                    <input type="text" name="nombre_especialidad" id="esp_nombre"
                           class="form-control" placeholder="Ej: Neurología" required maxlength="100">
                    <span class="form-hint">Debe ser único en el sistema.</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="Modal.close('modal-esp')">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btn-guardar-esp">💾 Guardar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModal() {
    document.getElementById('modal-esp-title').textContent = '➕ Nueva Especialidad';
    document.getElementById('esp_id').value    = '0';
    document.getElementById('esp_nombre').value = '';
    Modal.open('modal-esp');
}

function editarEspecialidad(id, nombre) {
    document.getElementById('modal-esp-title').textContent = '✏️ Editar Especialidad';
    document.getElementById('esp_id').value     = id;
    document.getElementById('esp_nombre').value = nombre;
    Modal.open('modal-esp');
}

async function submitEspecialidad(e) {
    e.preventDefault();
    if (!validateForm('form-esp')) return;

    const btn = document.getElementById('btn-guardar-esp');
    btn.disabled = true; btn.textContent = '⏳ Guardando...';

    const data = Object.fromEntries(new FormData(document.getElementById('form-esp')));
    data.accion = 'guardar_especialidad';

    const res = await API.post('api.php', data);
    btn.disabled = false; btn.textContent = '💾 Guardar';

    if (res.error) Toast.error(res.mensaje);
    else { Toast.success(res.mensaje); Modal.close('modal-esp'); setTimeout(() => location.reload(), 800); }
}

function eliminarEspecialidad(id, nombre) {
    confirmDelete(`¿Eliminar la especialidad "${nombre}"?`, async () => {
        const res = await API.post('api.php', { accion: 'eliminar_especialidad', id });
        if (res.error) Toast.error(res.mensaje);
        else { Toast.success(res.mensaje); setTimeout(() => location.reload(), 800); }
    });
}

// Búsqueda en tarjetas
document.getElementById('search-esp').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.esp-card').forEach(c => {
        c.style.display = c.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
