<?php
// Reportes y estadísticas del sistema

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/header.php';

requireRole(['admin']);

$db = getDB();

// Filtros de fecha para el reporte
$fechaDesde = trim($_GET['desde'] ?? date('Y-m-01'));  // Inicio del mes actual
$fechaHasta = trim($_GET['hasta'] ?? date('Y-m-d'));

// ---- Resumen general del período ----
$stmt = $db->prepare("SELECT COUNT(*) FROM cita WHERE fecha BETWEEN ? AND ?");
$stmt->execute([$fechaDesde, $fechaHasta]);
$totalCitas = $stmt->fetchColumn();

$stmt->execute([$fechaDesde, $fechaHasta]);

$stmt = $db->prepare("SELECT COUNT(*) FROM cita WHERE fecha BETWEEN ? AND ? AND estado='completada'");
$stmt->execute([$fechaDesde, $fechaHasta]);
$citasCompletadas = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM cita WHERE fecha BETWEEN ? AND ? AND estado='cancelada'");
$stmt->execute([$fechaDesde, $fechaHasta]);
$citasCanceladas = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM cita WHERE fecha BETWEEN ? AND ? AND estado='pendiente'");
$stmt->execute([$fechaDesde, $fechaHasta]);
$citasPendientes = $stmt->fetchColumn();

// Tasa de completitud
$tasaCompletitud = $totalCitas > 0 ? round(($citasCompletadas / $totalCitas) * 100, 1) : 0;

// ---- Citas por día en el período ----
$stmt = $db->prepare("
    SELECT fecha, COUNT(*) AS total,
           SUM(estado='completada') AS completadas,
           SUM(estado='cancelada') AS canceladas
    FROM cita
    WHERE fecha BETWEEN ? AND ?
    GROUP BY fecha
    ORDER BY fecha ASC
");
$stmt->execute([$fechaDesde, $fechaHasta]);
$citasPorDia = $stmt->fetchAll();

// ---- Citas por médico ----
$stmt = $db->prepare("
    SELECT m.nombre_medico, m.apellido_medico, e.nombre_especialidad,
           COUNT(c.id_cita) AS total,
           SUM(c.estado='completada') AS completadas,
           SUM(c.estado='cancelada')  AS canceladas
    FROM medico m
    JOIN especialidad e ON m.id_especialidad = e.id_especialidad
    LEFT JOIN cita c    ON c.id_medico = m.id_medico
                       AND c.fecha BETWEEN ? AND ?
    GROUP BY m.id_medico
    ORDER BY total DESC
");
$stmt->execute([$fechaDesde, $fechaHasta]);
$citasPorMedico = $stmt->fetchAll();

// ---- Citas por especialidad ----
$stmt = $db->prepare("
    SELECT e.nombre_especialidad, COUNT(c.id_cita) AS total
    FROM especialidad e
    LEFT JOIN medico m ON m.id_especialidad = e.id_especialidad
    LEFT JOIN cita c   ON c.id_medico = m.id_medico
                      AND c.fecha BETWEEN ? AND ?
    GROUP BY e.id_especialidad
    ORDER BY total DESC
");
$stmt->execute([$fechaDesde, $fechaHasta]);
$citasPorEsp = $stmt->fetchAll();

// ---- Pacientes más frecuentes ----
$stmt = $db->prepare("
    SELECT p.nombre_paciente, p.apellido_paciente, p.documento,
           COUNT(c.id_cita) AS total_citas
    FROM paciente p
    JOIN cita c ON c.id_paciente = p.id_paciente
    WHERE c.fecha BETWEEN ? AND ?
    GROUP BY p.id_paciente
    ORDER BY total_citas DESC
    LIMIT 5
");
$stmt->execute([$fechaDesde, $fechaHasta]);
$pacientesFrecuentes = $stmt->fetchAll();

// ---- Auditoría reciente ----
$auditoria = $db->query("
    SELECT a.*, c.fecha AS fecha_cita
    FROM auditoria_cita a
    LEFT JOIN cita c ON a.id_cita = c.id_cita
    ORDER BY a.fecha_cambio DESC
    LIMIT 20
")->fetchAll();

// Datos para gráfico de líneas por día
$chartDias    = array_column($citasPorDia, 'fecha');
$chartTotales = array_map('intval', array_column($citasPorDia, 'total'));
$chartComplet = array_map('intval', array_column($citasPorDia, 'completadas'));
$chartCancel  = array_map('intval', array_column($citasPorDia, 'canceladas'));

$chartDiasLabel = array_map(fn($d) => date('d/m', strtotime($d)), $chartDias);
?>

<div class="page-header">
    <div>
        <h1>📈 Reportes y Estadísticas</h1>
        <p>Análisis del período <?= date('d/m/Y', strtotime($fechaDesde)) ?> — <?= date('d/m/Y', strtotime($fechaHasta)) ?></p>
    </div>
</div>

<!-- ====== FILTROS ====== -->
<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-body" style="padding:.9rem 1.4rem;">
        <form method="GET" class="report-filter-bar">
            <div class="form-group" style="min-width:140px;">
                <label class="form-label">Desde</label>
                <input type="date" name="desde" class="form-control" value="<?= esc($fechaDesde) ?>">
            </div>
            <div class="form-group" style="min-width:140px;">
                <label class="form-label">Hasta</label>
                <input type="date" name="hasta" class="form-control" value="<?= esc($fechaHasta) ?>">
            </div>
            <button type="submit" class="btn btn-primary">🔍 Aplicar</button>
            <!-- Accesos rápidos de período -->
            <a href="reportes.php?desde=<?= date('Y-m-d') ?>&hasta=<?= date('Y-m-d') ?>" class="btn btn-outline btn-sm">Hoy</a>
            <a href="reportes.php?desde=<?= date('Y-m-d', strtotime('monday this week')) ?>&hasta=<?= date('Y-m-d') ?>" class="btn btn-outline btn-sm">Esta semana</a>
            <a href="reportes.php?desde=<?= date('Y-m-01') ?>&hasta=<?= date('Y-m-d') ?>" class="btn btn-outline btn-sm">Este mes</a>
        </form>
    </div>
</div>

<!-- ====== KPIs PRINCIPALES ====== -->
<div class="stat-grid" style="margin-bottom:1.75rem;">
    <div class="stat-card blue">
        <div class="stat-icon">📅</div>
        <div>
            <div class="stat-value"><?= $totalCitas ?></div>
            <div class="stat-label">Total Citas</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon">✅</div>
        <div>
            <div class="stat-value"><?= $citasCompletadas ?></div>
            <div class="stat-label">Completadas</div>
        </div>
    </div>
    <div class="stat-card red">
        <div class="stat-icon">❌</div>
        <div>
            <div class="stat-value"><?= $citasCanceladas ?></div>
            <div class="stat-label">Canceladas</div>
        </div>
    </div>
    <div class="stat-card amber">
        <div class="stat-icon">⏳</div>
        <div>
            <div class="stat-value"><?= $citasPendientes ?></div>
            <div class="stat-label">Pendientes</div>
        </div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon">📊</div>
        <div>
            <div class="stat-value"><?= $tasaCompletitud ?>%</div>
            <div class="stat-label">Tasa Completitud</div>
        </div>
    </div>
</div>

<!-- ====== GRÁFICO DE EVOLUCIÓN ====== -->
<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-header">
        <div class="card-title">📊 Evolución de Citas en el Período</div>
    </div>
    <div class="card-body">
        <?php if (empty($citasPorDia)): ?>
        <div class="empty-state"><div class="empty-icon">📊</div><p>Sin datos para este período.</p></div>
        <?php else: ?>
        <div class="chart-container" style="height:260px;">
            <canvas id="chart-evolucion"></canvas>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ====== DOS COLUMNAS: Médicos + Especialidades ====== -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem;">

    <!-- Citas por médico -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🩺 Citas por Médico</div>
        </div>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr><th>Médico</th><th>Especialidad</th><th>Total</th><th>Completadas</th><th>Canceladas</th></tr>
                </thead>
                <tbody>
                <?php foreach ($citasPorMedico as $r): ?>
                <?php if ($r['total'] == 0) continue; ?>
                <tr>
                    <td><strong>Dr. <?= esc($r['nombre_medico'].' '.$r['apellido_medico']) ?></strong></td>
                    <td><span class="text-sm"><?= esc($r['nombre_especialidad']) ?></span></td>
                    <td><strong><?= $r['total'] ?></strong></td>
                    <td><span class="badge badge-completado"><?= $r['completadas'] ?></span></td>
                    <td><span class="badge badge-cancelada"><?= $r['canceladas'] ?></span></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!array_filter($citasPorMedico, fn($r)=>$r['total']>0)): ?>
                <tr><td colspan="5"><div class="empty-state" style="padding:1rem;"><p>Sin datos.</p></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Citas por especialidad + gráfico -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🔬 Distribución por Especialidad</div>
        </div>
        <div class="card-body">
            <div class="chart-container" style="height:180px;margin-bottom:1rem;">
                <canvas id="chart-esp-report"></canvas>
            </div>
            <div style="display:flex;flex-direction:column;gap:.4rem;">
                <?php foreach ($citasPorEsp as $r): ?>
                <?php if (!$r['total']) continue; ?>
                <div style="display:flex;justify-content:space-between;align-items:center;font-size:.85rem;">
                    <span><?= esc($r['nombre_especialidad']) ?></span>
                    <strong><?= $r['total'] ?></strong>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- ====== PACIENTES FRECUENTES + AUDITORÍA ====== -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">

    <!-- Pacientes más frecuentes -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">👥 Pacientes más Frecuentes</div>
        </div>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr><th>Paciente</th><th>Documento</th><th>Citas</th></tr>
                </thead>
                <tbody>
                <?php if (empty($pacientesFrecuentes)): ?>
                <tr><td colspan="3"><div class="empty-state" style="padding:1rem;"><p>Sin datos.</p></div></td></tr>
                <?php else: ?>
                <?php foreach ($pacientesFrecuentes as $i => $p): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:.6rem;">
                            <div class="avatar" style="<?= $i===0 ? 'background:linear-gradient(135deg,#F59E0B,#D97706)' : '' ?>">
                                <?= strtoupper(substr($p['nombre_paciente'],0,1).substr($p['apellido_paciente'],0,1)) ?>
                            </div>
                            <?= esc($p['nombre_paciente'].' '.$p['apellido_paciente']) ?>
                        </div>
                    </td>
                    <td><span class="text-xs text-muted"><?= esc($p['documento']) ?></span></td>
                    <td>
                        <strong><?= $p['total_citas'] ?></strong>
                        <?php if ($i===0): ?><span class="badge badge-admin" style="margin-left:.3rem;font-size:.65rem;">Top</span><?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Auditoría de cambios de citas -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🔍 Auditoría Reciente</div>
        </div>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr><th>#Cita</th><th>Acción</th><th>De</th><th>A</th><th>Fecha</th></tr>
                </thead>
                <tbody>
                <?php if (empty($auditoria)): ?>
                <tr><td colspan="5"><div class="empty-state" style="padding:1rem;"><p>Sin registros de auditoría.</p></div></td></tr>
                <?php else: ?>
                <?php foreach ($auditoria as $a): ?>
                <tr>
                    <td>#<?= $a['id_cita'] ?></td>
                    <td><span class="text-sm"><?= esc($a['accion']) ?></span></td>
                    <td><span class="badge badge-<?= $a['estado_anterior'] ?>"><?= esc($a['estado_anterior'] ?? '—') ?></span></td>
                    <td><span class="badge badge-<?= $a['estado_nuevo'] ?>"><?= esc($a['estado_nuevo'] ?? '—') ?></span></td>
                    <td><span class="text-xs text-muted"><?= date('d/m H:i', strtotime($a['fecha_cambio'])) ?></span></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<style>
@media (max-width:860px) {
    div[style*="grid-template-columns:1fr 1fr"] { grid-template-columns: 1fr !important; }
}
</style>

<script>
<?php if (!empty($citasPorDia)): ?>
// Gráfico de evolución diaria
const ctxEvo = document.getElementById('chart-evolucion').getContext('2d');
new Chart(ctxEvo, {
    type: 'line',
    data: {
        labels: <?= json_encode($chartDiasLabel) ?>,
        datasets: [
            {
                label: 'Total', data: <?= json_encode($chartTotales) ?>,
                borderColor: '#0EA5E9', backgroundColor: 'rgba(14,165,233,.08)',
                borderWidth: 2.5, fill: true, tension: .35, pointRadius: 4
            },
            {
                label: 'Completadas', data: <?= json_encode($chartComplet) ?>,
                borderColor: '#10B981', backgroundColor: 'transparent',
                borderWidth: 2, tension: .35, pointRadius: 3, borderDash: []
            },
            {
                label: 'Canceladas', data: <?= json_encode($chartCancel) ?>,
                borderColor: '#EF4444', backgroundColor: 'transparent',
                borderWidth: 2, tension: .35, pointRadius: 3
            }
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'top', labels: { font: { size: 11 }, padding: 16 } } },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 11 } }, grid: { color: 'rgba(0,0,0,.05)' } },
            x: { ticks: { font: { size: 10 } }, grid: { display: false } }
        }
    }
});
<?php endif; ?>

// Gráfico dona especialidades
const ctxEsp = document.getElementById('chart-esp-report').getContext('2d');
new Chart(ctxEsp, {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($citasPorEsp, 'nombre_especialidad'), JSON_UNESCAPED_UNICODE) ?>,
        datasets: [{
            data: <?= json_encode(array_map('intval', array_column($citasPorEsp, 'total'))) ?>,
            backgroundColor: ['rgba(14,165,233,.8)','rgba(16,185,129,.8)','rgba(139,92,246,.8)','rgba(245,158,11,.8)','rgba(239,68,68,.8)'],
            borderWidth: 2, borderColor: '#fff',
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'right', labels: { font: { size: 10 }, padding: 8 } } },
        cutout: '60%'
    }
});
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
