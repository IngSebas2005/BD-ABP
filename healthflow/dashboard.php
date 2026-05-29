<?php
// Dashboard principal: estadísticas, citas del día y actividad reciente

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/header.php';

$db = getDB();
$hoy = date('Y-m-d');

// ---- Estadísticas generales ----
$stats = [];

// Total pacientes
$stats['pacientes'] = $db->query("SELECT COUNT(*) FROM paciente")->fetchColumn();

// Total médicos
$stats['medicos'] = $db->query("SELECT COUNT(*) FROM medico")->fetchColumn();

// Citas de hoy
$stmt = $db->prepare("SELECT COUNT(*) FROM cita WHERE fecha = ?");
$stmt->execute([$hoy]);
$stats['citas_hoy'] = $stmt->fetchColumn();

// Turnos pendientes hoy
$stmt = $db->prepare("SELECT COUNT(*) FROM turno WHERE fecha = ? AND estado = 'pendiente'");
$stmt->execute([$hoy]);
$stats['turnos_pendientes'] = $stmt->fetchColumn();

// Turnos en atención hoy
$stmt = $db->prepare("SELECT COUNT(*) FROM turno WHERE fecha = ? AND estado = 'en_atencion'");
$stmt->execute([$hoy]);
$stats['en_atencion'] = $stmt->fetchColumn();

// Total citas este mes
$stmt = $db->prepare("SELECT COUNT(*) FROM cita WHERE YEAR(fecha) = YEAR(NOW()) AND MONTH(fecha) = MONTH(NOW())");
$stmt->execute();
$stats['citas_mes'] = $stmt->fetchColumn();

// Citas completadas hoy
$stmt = $db->prepare("SELECT COUNT(*) FROM cita WHERE fecha = ? AND estado = 'completada'");
$stmt->execute([$hoy]);
$stats['completadas_hoy'] = $stmt->fetchColumn();

// Total especialidades
$stats['especialidades'] = $db->query("SELECT COUNT(*) FROM especialidad")->fetchColumn();

// ---- Citas del día con detalles ----
$stmt = $db->prepare("
    SELECT c.id_cita, c.hora, c.estado,
           p.nombre_paciente, p.apellido_paciente, p.documento,
           m.nombre_medico, m.apellido_medico,
           e.nombre_especialidad,
           t.numero_turno, t.estado AS estado_turno
    FROM cita c
    JOIN paciente p  ON c.id_paciente = p.id_paciente
    JOIN medico m    ON c.id_medico   = m.id_medico
    JOIN especialidad e ON m.id_especialidad = e.id_especialidad
    LEFT JOIN turno t   ON t.id_cita = c.id_cita
    WHERE c.fecha = ?
    ORDER BY c.hora ASC
    LIMIT 10
");
$stmt->execute([$hoy]);
$citasHoy = $stmt->fetchAll();

// ---- Datos para gráfico de citas por día (última semana) ----
$stmt = $db->prepare("
    SELECT DATE(fecha) AS dia, COUNT(*) AS total
    FROM cita
    WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(fecha)
    ORDER BY dia ASC
");
$stmt->execute();
$citasSemana = $stmt->fetchAll();

// Formatear datos para Chart.js
$chartLabels = [];
$chartData   = [];
for ($i = 6; $i >= 0; $i--) {
    $fecha = date('Y-m-d', strtotime("-$i days"));
    $label = date('d/m', strtotime($fecha));
    $chartLabels[] = $label;
    $found = false;
    foreach ($citasSemana as $row) {
        if ($row['dia'] === $fecha) {
            $chartData[] = (int)$row['total'];
            $found = true;
            break;
        }
    }
    if (!$found) $chartData[] = 0;
}

// ---- Últimas citas registradas ----
$recientes = $db->query("
    SELECT c.id_cita, c.fecha, c.hora, c.estado,
           p.nombre_paciente, p.apellido_paciente,
           m.nombre_medico, m.apellido_medico,
           e.nombre_especialidad
    FROM cita c
    JOIN paciente p  ON c.id_paciente = p.id_paciente
    JOIN medico m    ON c.id_medico   = m.id_medico
    JOIN especialidad e ON m.id_especialidad = e.id_especialidad
    ORDER BY c.created_at DESC
    LIMIT 5
")->fetchAll();

// ---- Distribución de citas por especialidad ----
$porEspecialidad = $db->query("
    SELECT e.nombre_especialidad, COUNT(c.id_cita) AS total
    FROM especialidad e
    LEFT JOIN medico m   ON m.id_especialidad = e.id_especialidad
    LEFT JOIN cita c     ON c.id_medico = m.id_medico
    GROUP BY e.id_especialidad
    ORDER BY total DESC
    LIMIT 5
")->fetchAll();
?>

<!-- ====== DASHBOARD CONTENT ====== -->

<div class="page-header">
    <div>
        <h1>🏥 Dashboard</h1>
        <p>Resumen del sistema · <?= date('d/m/Y') ?></p>
    </div>
    <div class="d-flex gap-1">
        <a href="citas.php" class="btn btn-primary">📅 Nueva Cita</a>
        <a href="pacientes.php" class="btn btn-outline">👥 Ver Pacientes</a>
    </div>
</div>

<!-- ====== TARJETAS DE ESTADÍSTICAS ====== -->
<div class="stat-grid">

    <div class="stat-card blue">
        <div class="stat-icon">👥</div>
        <div>
            <div class="stat-value"><?= $stats['pacientes'] ?></div>
            <div class="stat-label">Total Pacientes</div>
        </div>
    </div>

    <div class="stat-card green">
        <div class="stat-icon">📅</div>
        <div>
            <div class="stat-value"><?= $stats['citas_hoy'] ?></div>
            <div class="stat-label">Citas Hoy</div>
        </div>
    </div>

    <div class="stat-card amber">
        <div class="stat-icon">🎫</div>
        <div>
            <div class="stat-value"><?= $stats['turnos_pendientes'] ?></div>
            <div class="stat-label">Turnos Pendientes</div>
        </div>
    </div>

    <div class="stat-card cyan">
        <div class="stat-icon">⏳</div>
        <div>
            <div class="stat-value"><?= $stats['en_atencion'] ?></div>
            <div class="stat-label">En Atención</div>
        </div>
    </div>

    <div class="stat-card purple">
        <div class="stat-icon">📈</div>
        <div>
            <div class="stat-value"><?= $stats['citas_mes'] ?></div>
            <div class="stat-label">Citas Este Mes</div>
        </div>
    </div>

    <div class="stat-card green">
        <div class="stat-icon">✅</div>
        <div>
            <div class="stat-value"><?= $stats['completadas_hoy'] ?></div>
            <div class="stat-label">Completadas Hoy</div>
        </div>
    </div>

    <div class="stat-card blue">
        <div class="stat-icon">🩺</div>
        <div>
            <div class="stat-value"><?= $stats['medicos'] ?></div>
            <div class="stat-label">Médicos Activos</div>
        </div>
    </div>

    <div class="stat-card purple">
        <div class="stat-icon">🔬</div>
        <div>
            <div class="stat-value"><?= $stats['especialidades'] ?></div>
            <div class="stat-label">Especialidades</div>
        </div>
    </div>

</div>

<!-- ====== GRÁFICOS Y ACTIVIDAD ====== -->
<div class="dashboard-grid">

    <!-- Gráfico de citas semanales -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">📊 Citas últimos 7 días</div>
            <a href="reportes.php" class="btn btn-sm btn-outline">Ver reportes</a>
        </div>
        <div class="card-body">
            <div class="chart-container" style="height:220px;">
                <canvas id="chart-semana"></canvas>
            </div>
        </div>
    </div>

    <!-- Acciones rápidas -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">⚡ Acciones Rápidas</div>
        </div>
        <div class="card-body">
            <div class="quick-actions">
                <a href="citas.php" class="quick-action">
                    <div class="qa-icon">📅</div>
                    <span>Nueva Cita</span>
                </a>
                <a href="pacientes.php" class="quick-action">
                    <div class="qa-icon">👤</div>
                    <span>Nuevo Paciente</span>
                </a>
                <a href="turnos.php" class="quick-action">
                    <div class="qa-icon">🎫</div>
                    <span>Ver Turnos</span>
                </a>
                <a href="turnos_display.php" target="_blank" class="quick-action">
                    <div class="qa-icon">📺</div>
                    <span>Pantalla Pública</span>
                </a>
                <?php if (esAdmin()): ?>
                <a href="medicos.php" class="quick-action">
                    <div class="qa-icon">🩺</div>
                    <span>Médicos</span>
                </a>
                <a href="reportes.php" class="quick-action">
                    <div class="qa-icon">📈</div>
                    <span>Reportes</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<!-- ====== CITAS DEL DÍA ====== -->
<div class="card mb-2" style="margin-bottom:1.5rem;">
    <div class="card-header">
        <div class="card-title">📋 Citas de Hoy</div>
        <a href="citas.php" class="btn btn-sm btn-primary">Ver todas</a>
    </div>
    <?php if (empty($citasHoy)): ?>
    <div class="empty-state">
        <div class="empty-icon">📅</div>
        <h3>Sin citas para hoy</h3>
        <p>No hay citas programadas para el día de hoy.</p>
        <a href="citas.php" class="btn btn-primary" style="margin-top:1rem;">Programar cita</a>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>Turno</th>
                    <th>Hora</th>
                    <th>Paciente</th>
                    <th>Médico</th>
                    <th>Especialidad</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($citasHoy as $c): ?>
            <tr>
                <td>
                    <?php if ($c['numero_turno']): ?>
                    <div class="turn-number"><?= $c['numero_turno'] ?></div>
                    <?php else: ?>
                    <span class="text-muted">—</span>
                    <?php endif; ?>
                </td>
                <td><strong><?= formatTime($c['hora']) ?></strong></td>
                <td>
                    <div style="display:flex;align-items:center;gap:.6rem;">
                        <div class="avatar"><?= strtoupper(substr($c['nombre_paciente'], 0, 1) . substr($c['apellido_paciente'], 0, 1)) ?></div>
                        <div>
                            <strong><?= esc($c['nombre_paciente'] . ' ' . $c['apellido_paciente']) ?></strong>
                        </div>
                    </div>
                </td>
                <td>Dr. <?= esc($c['nombre_medico'] . ' ' . $c['apellido_medico']) ?></td>
                <td><?= esc($c['nombre_especialidad']) ?></td>
                <td><span class="badge badge-<?= $c['estado'] ?>"><?= esc($c['estado']) ?></span></td>
                <td>
                    <div class="actions">
                        <a href="citas.php?id=<?= $c['id_cita'] ?>"
                           class="btn btn-sm btn-outline" title="Ver detalle">👁</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- ====== ÚLTIMAS CITAS + ESPECIALIDADES ====== -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;" class="responsive-cols">

    <!-- Últimas citas registradas -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🕐 Actividad Reciente</div>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="activity-list" style="padding:1rem;">
            <?php foreach ($recientes as $r): ?>
            <div class="activity-item">
                <div class="activity-dot" style="background:
                    <?= $r['estado'] === 'completada' ? 'var(--secondary)' :
                       ($r['estado'] === 'cancelada'  ? 'var(--danger)'    : 'var(--primary)') ?>
                "></div>
                <div class="activity-text">
                    <strong><?= esc($r['nombre_paciente'] . ' ' . $r['apellido_paciente']) ?></strong>
                    <span>Dr. <?= esc($r['nombre_medico']) ?> · <?= formatDate($r['fecha']) ?> <?= formatTime($r['hora']) ?></span>
                </div>
                <span class="badge badge-<?= $r['estado'] ?>"><?= esc($r['estado']) ?></span>
            </div>
            <?php endforeach; ?>
            <?php if (empty($recientes)): ?>
            <p class="text-muted text-sm" style="text-align:center;padding:1rem;">Sin actividad reciente</p>
            <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Por especialidad -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🔬 Citas por Especialidad</div>
        </div>
        <div class="card-body">
            <div class="chart-container" style="height:200px;margin-bottom:1rem;">
                <canvas id="chart-especialidad"></canvas>
            </div>
        </div>
    </div>

</div>

<style>
@media (max-width:768px) {
    .responsive-cols { grid-template-columns:1fr !important; }
}
</style>

<?php
// Preparar datos de especialidad para el gráfico
$espLabels = json_encode(array_column($porEspecialidad, 'nombre_especialidad'), JSON_UNESCAPED_UNICODE);
$espData   = json_encode(array_column($porEspecialidad, 'total'));
?>

<script>
// Gráfico de barras: citas por día
const ctx1 = document.getElementById('chart-semana').getContext('2d');
new Chart(ctx1, {
    type: 'bar',
    data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
            label: 'Citas',
            data: <?= json_encode($chartData) ?>,
            backgroundColor: 'rgba(14,165,233,0.2)',
            borderColor: 'rgba(14,165,233,1)',
            borderWidth: 2,
            borderRadius: 6,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { stepSize: 1, font: { size: 11 } },
                grid: { color: 'rgba(0,0,0,.05)' }
            },
            x: {
                ticks: { font: { size: 11 } },
                grid: { display: false }
            }
        }
    }
});

// Gráfico de dona: por especialidad
const ctx2 = document.getElementById('chart-especialidad').getContext('2d');
new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: <?= $espLabels ?>,
        datasets: [{
            data: <?= $espData ?>,
            backgroundColor: [
                'rgba(14,165,233,.8)',
                'rgba(16,185,129,.8)',
                'rgba(139,92,246,.8)',
                'rgba(245,158,11,.8)',
                'rgba(239,68,68,.8)',
            ],
            borderWidth: 2,
            borderColor: '#fff',
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom', labels: { font: { size: 11 }, padding: 12 } }
        },
        cutout: '65%'
    }
});
</script>

<?php require_once __DIR__ . '/footer.php'; ?>

<?php
// Función auxiliar para formatear hora (disponible en header.php via auth)
function formatTime(string $t): string {
    return substr($t, 0, 5);
}
function formatDate(string $d): string {
    [$y,$m,$dd] = explode('-', $d);
    return "$dd/$m/$y";
}
?>
