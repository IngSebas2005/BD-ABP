<?php
// Administración de usuarios del sistema (solo admin)

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/header.php';

requireRole(['admin']);

$db = getDB();

// Listar todos los usuarios con último acceso
$usuarios = $db->query("
    SELECT id_usuario, nombre_usuario, email, rol, is_active, created_at, last_login
    FROM usuario
    ORDER BY created_at DESC
")->fetchAll();

$iconosRol = ['admin' => '👑', 'recepcionista' => '🖥', 'medico' => '🩺'];
?>

<div class="page-header">
    <div>
        <h1>👤 Usuarios del Sistema</h1>
        <p><?= count($usuarios) ?> usuario<?= count($usuarios) !== 1 ? 's' : '' ?> registrado<?= count($usuarios) !== 1 ? 's' : '' ?></p>
    </div>
    <button class="btn btn-primary" onclick="abrirModalUsuario()">➕ Nuevo Usuario</button>
</div>

<!-- Búsqueda -->
<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-body" style="padding:.9rem 1.4rem;">
        <div class="search-input-wrap" style="max-width:380px;">
            <span class="search-icon">🔍</span>
            <input type="text" class="search-input" id="search-usuarios"
                   placeholder="Buscar por nombre, email o rol...">
        </div>
    </div>
</div>

<!-- Tabla de usuarios -->
<div class="card">
    <div class="table-wrapper">
        <table class="table" id="tabla-usuarios">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Usuario</th>
                    <th>Email</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th>Último Acceso</th>
                    <th>Registrado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($usuarios as $u): ?>
            <tr>
                <td><span class="text-muted text-xs">#<?= $u['id_usuario'] ?></span></td>
                <td>
                    <div style="display:flex;align-items:center;gap:.75rem;">
                        <div class="avatar"><?= strtoupper(substr($u['nombre_usuario'],0,2)) ?></div>
                        <strong><?= esc($u['nombre_usuario']) ?></strong>
                    </div>
                </td>
                <td><span class="text-sm"><?= esc($u['email']) ?></span></td>
                <td>
                    <span class="badge badge-<?= $u['rol'] ?>">
                        <?= $iconosRol[$u['rol']] ?? '' ?> <?= esc($u['rol']) ?>
                    </span>
                </td>
                <td>
                    <?php if ($u['is_active']): ?>
                    <span class="badge badge-activo">● Activo</span>
                    <?php else: ?>
                    <span class="badge badge-inactivo">○ Inactivo</span>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="text-sm text-muted">
                        <?= $u['last_login'] ? date('d/m/Y H:i', strtotime($u['last_login'])) : 'Nunca' ?>
                    </span>
                </td>
                <td>
                    <span class="text-sm text-muted">
                        <?= date('d/m/Y', strtotime($u['created_at'])) ?>
                    </span>
                </td>
                <td>
                    <div class="actions">
                        <!-- Editar -->
                        <button class="btn btn-sm btn-outline" title="Editar"
                                onclick="editarUsuario(<?= htmlspecialchars(json_encode($u), ENT_QUOTES) ?>)">
                            ✏️
                        </button>
                        <!-- Cambiar contraseña -->
                        <button class="btn btn-sm btn-outline" title="Cambiar contraseña"
                                onclick="abrirCambioPass(<?= $u['id_usuario'] ?>, '<?= esc(addslashes($u['nombre_usuario'])) ?>')">
                            🔑
                        </button>
                        <!-- Activar/Desactivar -->
                        <?php if ($u['id_usuario'] != $_SESSION['usuario_id']): ?>
                        <button class="btn btn-sm <?= $u['is_active'] ? 'btn-warning' : 'btn-success' ?>"
                                title="<?= $u['is_active'] ? 'Desactivar' : 'Activar' ?>"
                                onclick="toggleUsuario(<?= $u['id_usuario'] ?>, '<?= esc(addslashes($u['nombre_usuario'])) ?>', <?= $u['is_active'] ? 'true' : 'false' ?>)">
                            <?= $u['is_active'] ? '🔒' : '🔓' ?>
                        </button>
                        <!-- Eliminar -->
                        <button class="btn btn-sm btn-danger" title="Eliminar"
                                onclick="eliminarUsuario(<?= $u['id_usuario'] ?>, '<?= esc(addslashes($u['nombre_usuario'])) ?>')">
                            🗑
                        </button>
                        <?php else: ?>
                        <span class="badge" style="background:#f0f9ff;color:var(--primary);font-size:.68rem;">Tú</span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ======= MODAL USUARIO ======= -->
<div class="modal-overlay" id="modal-usuario">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title" id="modal-usuario-title">➕ Nuevo Usuario</div>
            <button class="modal-close" onclick="Modal.close('modal-usuario')">✕</button>
        </div>
        <form id="form-usuario" onsubmit="submitUsuario(event)">
            <div class="modal-body">
                <input type="hidden" name="id_usuario" id="u_id" value="0">

                <div class="form-group">
                    <label class="form-label">Nombre de usuario <span class="required">*</span></label>
                    <input type="text" name="nombre_usuario" id="u_nombre"
                           class="form-control" placeholder="Ej: dr_perez" required maxlength="100">
                </div>

                <div class="form-group">
                    <label class="form-label">Correo electrónico <span class="required">*</span></label>
                    <input type="email" name="email" id="u_email"
                           class="form-control" placeholder="usuario@clinica.com" required maxlength="100">
                </div>

                <div class="form-group">
                    <label class="form-label">Rol <span class="required">*</span></label>
                    <div class="rol-selector">
                        <label class="rol-option" id="rol-admin">
                            <input type="radio" name="rol" value="admin" style="display:none">
                            <div class="rol-icon">👑</div>
                            <div class="rol-name">Admin</div>
                        </label>
                        <label class="rol-option" id="rol-recepcionista">
                            <input type="radio" name="rol" value="recepcionista" style="display:none">
                            <div class="rol-icon">🖥</div>
                            <div class="rol-name">Recepcionista</div>
                        </label>
                        <label class="rol-option" id="rol-medico">
                            <input type="radio" name="rol" value="medico" style="display:none">
                            <div class="rol-icon">🩺</div>
                            <div class="rol-name">Médico</div>
                        </label>
                    </div>
                    <!-- Campo oculto auxiliar para validación -->
                    <input type="hidden" name="rol" id="rol_val" required>
                </div>

                <div class="form-group" id="grupo-password">
                    <label class="form-label">
                        Contraseña <span class="required" id="pass-required">*</span>
                        <span id="pass-opcional" style="display:none;" class="text-muted text-xs">(dejar vacío para no cambiar)</span>
                    </label>
                    <input type="password" name="password" id="u_password"
                           class="form-control" placeholder="Mínimo 6 caracteres" minlength="6">
                    <span class="form-hint">Use una combinación de letras y números.</span>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="Modal.close('modal-usuario')">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btn-guardar-usuario">💾 Guardar Usuario</button>
            </div>
        </form>
    </div>
</div>

<!-- ======= MODAL CAMBIO DE CONTRASEÑA ======= -->
<div class="modal-overlay" id="modal-password">
    <div class="modal modal-sm">
        <div class="modal-header">
            <div class="modal-title">🔑 Cambiar Contraseña</div>
            <button class="modal-close" onclick="Modal.close('modal-password')">✕</button>
        </div>
        <form id="form-password" onsubmit="submitPassword(event)">
            <div class="modal-body">
                <input type="hidden" name="id" id="pass_uid" value="">
                <p id="pass_nombre" class="text-muted text-sm" style="margin-bottom:1rem;"></p>
                <div class="form-group">
                    <label class="form-label">Nueva contraseña <span class="required">*</span></label>
                    <input type="password" name="nueva_password" id="nueva_password"
                           class="form-control" placeholder="Mínimo 6 caracteres" required minlength="6">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="Modal.close('modal-password')">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btn-cambiar-pass">🔑 Cambiar</button>
            </div>
        </form>
    </div>
</div>

<script>
// ---- Selección de rol con tarjetas ----
document.querySelectorAll('.rol-option').forEach(opt => {
    opt.addEventListener('click', () => {
        document.querySelectorAll('.rol-option').forEach(o => o.classList.remove('selected'));
        opt.classList.add('selected');
        const val = opt.querySelector('input[type=radio]').value;
        document.getElementById('rol_val').value = val;
        opt.querySelector('input[type=radio]').checked = true;
    });
});

function seleccionarRol(rol) {
    document.querySelectorAll('.rol-option').forEach(o => o.classList.remove('selected'));
    const el = document.getElementById('rol-' + rol);
    if (el) { el.classList.add('selected'); el.querySelector('input').checked = true; }
    document.getElementById('rol_val').value = rol;
}

// ---- Abrir modal nuevo usuario ----
function abrirModalUsuario() {
    document.getElementById('modal-usuario-title').textContent = '➕ Nuevo Usuario';
    resetForm('form-usuario');
    document.getElementById('u_id').value = '0';
    document.getElementById('pass-required').style.display = '';
    document.getElementById('pass-opcional').style.display = 'none';
    document.getElementById('u_password').required = true;
    document.querySelectorAll('.rol-option').forEach(o => o.classList.remove('selected'));
    document.getElementById('rol_val').value = '';
    Modal.open('modal-usuario');
}

// ---- Editar usuario ----
function editarUsuario(u) {
    document.getElementById('modal-usuario-title').textContent = '✏️ Editar Usuario';
    document.getElementById('u_id').value     = u.id_usuario;
    document.getElementById('u_nombre').value = u.nombre_usuario;
    document.getElementById('u_email').value  = u.email;
    document.getElementById('pass-required').style.display = 'none';
    document.getElementById('pass-opcional').style.display = '';
    document.getElementById('u_password').required = false;
    seleccionarRol(u.rol);
    Modal.open('modal-usuario');
}

// ---- Enviar formulario usuario ----
async function submitUsuario(e) {
    e.preventDefault();
    const rolVal = document.getElementById('rol_val').value;
    if (!rolVal) { Toast.error('Seleccione un rol para el usuario.'); return; }

    const btn = document.getElementById('btn-guardar-usuario');
    btn.disabled = true; btn.textContent = '⏳ Guardando...';

    const data = Object.fromEntries(new FormData(document.getElementById('form-usuario')));
    // Usar el campo oculto como rol definitivo
    data.rol    = rolVal;
    data.accion = 'guardar_usuario';

    const res = await API.post('api.php', data);
    btn.disabled = false; btn.textContent = '💾 Guardar Usuario';

    if (res.error) Toast.error(res.mensaje);
    else { Toast.success(res.mensaje); Modal.close('modal-usuario'); setTimeout(() => location.reload(), 800); }
}

// ---- Abrir cambio de contraseña ----
function abrirCambioPass(id, nombre) {
    document.getElementById('pass_uid').value   = id;
    document.getElementById('pass_nombre').textContent = `Usuario: ${nombre}`;
    document.getElementById('nueva_password').value = '';
    Modal.open('modal-password');
}

// ---- Enviar nueva contraseña ----
async function submitPassword(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-cambiar-pass');
    btn.disabled = true; btn.textContent = '⏳ Cambiando...';

    const data = Object.fromEntries(new FormData(document.getElementById('form-password')));
    data.accion = 'cambiar_password';

    const res = await API.post('api.php', data);
    btn.disabled = false; btn.textContent = '🔑 Cambiar';

    if (res.error) Toast.error(res.mensaje);
    else { Toast.success(res.mensaje); Modal.close('modal-password'); }
}

// ---- Activar / Desactivar usuario ----
function toggleUsuario(id, nombre, activo) {
    const accion = activo ? `desactivar a "${nombre}"` : `activar a "${nombre}"`;
    confirmDelete(`¿Confirma ${accion}?`, async () => {
        const res = await API.post('api.php', { accion:'toggle_usuario', id });
        if (res.error) Toast.error(res.mensaje);
        else { Toast.success(res.mensaje); setTimeout(() => location.reload(), 700); }
    });
}

// ---- Eliminar usuario ----
function eliminarUsuario(id, nombre) {
    confirmDelete(`¿Eliminar al usuario "${nombre}"? Esta acción no se puede deshacer.`, async () => {
        const res = await API.post('api.php', { accion:'eliminar_usuario', id });
        if (res.error) Toast.error(res.mensaje);
        else { Toast.success(res.mensaje); setTimeout(() => location.reload(), 700); }
    });
}

initTableSearch('search-usuarios', 'tabla-usuarios');
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
