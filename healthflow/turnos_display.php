<?php
// Pantalla pública de turnos — se muestra en TV/monitor de sala de espera
require_once __DIR__ . '/conexion.php';

// esc() no viene de header.php porque esta página es pública
if (!function_exists('esc')) {
    function esc(string $s): string {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    }
}
$db  = getDB();
$hoy = date('Y-m-d');

// Turno actualmente en atención
$stmt = $db->prepare("
    SELECT t.numero_turno,
           p.nombre_paciente, p.apellido_paciente,
           m.nombre_medico, m.apellido_medico,
           e.nombre_especialidad,
           c.hora
    FROM turno t
    JOIN cita c      ON t.id_cita     = c.id_cita
    JOIN paciente p  ON c.id_paciente = p.id_paciente
    JOIN medico m    ON c.id_medico   = m.id_medico
    JOIN especialidad e ON m.id_especialidad = e.id_especialidad
    WHERE t.fecha = ? AND t.estado = 'en_atencion'
    ORDER BY t.numero_turno DESC
    LIMIT 1
");
$stmt->execute([$hoy]);
$enAtencion = $stmt->fetch();

// Próximos turnos pendientes
$stmt2 = $db->prepare("
    SELECT t.numero_turno, t.estado AS estado_turno,
           p.nombre_paciente, p.apellido_paciente,
           m.nombre_medico, m.apellido_medico,
           e.nombre_especialidad, c.hora
    FROM turno t
    JOIN cita c      ON t.id_cita     = c.id_cita
    JOIN paciente p  ON c.id_paciente = p.id_paciente
    JOIN medico m    ON c.id_medico   = m.id_medico
    JOIN especialidad e ON m.id_especialidad = e.id_especialidad
    WHERE t.fecha = ? AND t.estado = 'pendiente'
    ORDER BY t.numero_turno ASC
    LIMIT 8
");
$stmt2->execute([$hoy]);
$proximos = $stmt2->fetchAll();

// Últimos completados
$stmt3 = $db->prepare("
    SELECT t.numero_turno,
           m.nombre_medico, m.apellido_medico,
           e.nombre_especialidad
    FROM turno t
    JOIN cita c      ON t.id_cita     = c.id_cita
    JOIN medico m    ON c.id_medico   = m.id_medico
    JOIN especialidad e ON m.id_especialidad = e.id_especialidad
    WHERE t.fecha = ? AND t.estado = 'completado'
    ORDER BY t.id_turno DESC
    LIMIT 3
");
$stmt3->execute([$hoy]);
$completados = $stmt3->fetchAll();

// Total del día
$stmt4 = $db->prepare("SELECT COUNT(*) FROM turno WHERE fecha=?");
$stmt4->execute([$hoy]);
$totalDia = $stmt4->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="20"><!-- Auto-refresh cada 20s -->
    <title>Turnos en Curso · HealthFlow</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { background: #0F172A; overflow-x: hidden; }

        /* Ticker de información en la parte inferior */
        .ticker {
            background: linear-gradient(90deg, #0284C7, #059669);
            padding: .6rem 0;
            overflow: hidden;
            white-space: nowrap;
        }

        .ticker-inner {
            display: inline-block;
            animation: ticker-scroll 30s linear infinite;
            font-size: .9rem; color: #fff; font-weight: 500;
        }

        @keyframes ticker-scroll {
            0%   { transform: translateX(100vw); }
            100% { transform: translateX(-100%); }
        }

        /* Número pulsante del turno en atención */
        .current-number-wrapper {
            position: relative;
        }

        .current-number-wrapper::before,
        .current-number-wrapper::after {
            content: '';
            position: absolute;
            inset: -20px;
            border-radius: 50%;
            border: 2px solid rgba(255,255,255,.15);
            animation: ripple 2.5s ease-out infinite;
        }

        .current-number-wrapper::after {
            animation-delay: 1.25s;
        }

        @keyframes ripple {
            0%   { transform: scale(.8); opacity: 1; }
            100% { transform: scale(1.4); opacity: 0; }
        }

        /* Número grande */
        .numero-grande {
            font-size: clamp(4rem, 15vw, 10rem);
            font-weight: 900;
            line-height: 1;
            font-variant-numeric: tabular-nums;
            text-shadow: 0 4px 30px rgba(0,0,0,.3);
        }

        /* Panel de estadísticas superior */
        .stats-bar {
            display: flex; justify-content: center; gap: 2rem;
            padding: .75rem 2rem;
            background: rgba(255,255,255,.04);
            border-bottom: 1px solid rgba(255,255,255,.06);
            flex-wrap: wrap;
        }

        .stat-chip {
            display: flex; align-items: center; gap: .5rem;
            font-size: .85rem; color: rgba(255,255,255,.65);
        }

        .stat-chip strong { color: #fff; font-size: 1rem; }
    </style>
</head>
<body class="turnos-display">

<!-- ====== HEADER ====== -->
<div class="turnos-header">
    <div class="brand">
        <span style="font-size:2rem;">🏥</span>
        <div>
            <strong>HealthFlow</strong><br>
            <small>Sistema de Turnos Médicos</small>
        </div>
    </div>

    <div style="text-align:center;">
        <div style="font-size:.75rem;opacity:.5;text-transform:uppercase;letter-spacing:1px;">
            <?= date('l, d \d\e F \d\e Y', strtotime($hoy)) ?>
        </div>
        <div class="turnos-time" id="clock">--:--:--</div>
    </div>

    <div style="text-align:right;">
        <div style="font-size:.75rem;opacity:.5;">Total del día</div>
        <div style="font-size:1.8rem;font-weight:800;"><?= $totalDia ?> turnos</div>
        <div style="font-size:.75rem;color:var(--secondary);">
            <?= count($completados) ?> completados · <?= count($proximos) ?> en espera
        </div>
    </div>
</div>

<!-- ====== BARRA DE ESTADÍSTICAS ====== -->
<div class="stats-bar">
    <div class="stat-chip">⏳ En espera: <strong><?= count($proximos) ?></strong></div>
    <div class="stat-chip">🔵 En atención: <strong><?= $enAtencion ? 1 : 0 ?></strong></div>
    <div class="stat-chip">✅ Completados: <strong><?= count($completados) ?></strong></div>
</div>

<!-- ====== CUERPO PRINCIPAL ====== -->
<div class="turnos-body">

    <!-- ===== TURNO ACTUAL ===== -->
    <div class="current-turn-section">
        <h2>🔵 Turno en Atención</h2>

        <?php if ($enAtencion): ?>
        <div class="current-turn-card">
            <div class="current-turn-label">TURNO ACTUAL</div>
            <div class="current-number-wrapper" style="display:inline-block;position:relative;margin:1rem auto;">
                <div class="numero-grande"><?= str_pad($enAtencion['numero_turno'], 3, '0', STR_PAD_LEFT) ?></div>
            </div>
            <div class="current-turn-info">
                <div style="font-size:1.3rem;font-weight:700;margin-bottom:.5rem;">
                    <?= esc($enAtencion['nombre_paciente'] . ' ' . $enAtencion['apellido_paciente']) ?>
                </div>
                <div style="opacity:.8;margin-bottom:.3rem;">
                    🩺 Dr. <?= esc($enAtencion['nombre_medico'] . ' ' . $enAtencion['apellido_medico']) ?>
                </div>
                <div style="opacity:.7;font-size:.9rem;">
                    🔬 <?= esc($enAtencion['nombre_especialidad']) ?>
                    &nbsp;·&nbsp;
                    🕐 <?= substr($enAtencion['hora'],0,5) ?>
                </div>
            </div>
        </div>

        <?php else: ?>
        <div style="
            border: 2px dashed rgba(255,255,255,.15);
            border-radius: 24px;
            padding: 4rem 2rem;
            text-align: center;
            color: rgba(255,255,255,.35);
        ">
            <div style="font-size:3rem;margin-bottom:1rem;">⏸</div>
            <div style="font-size:1.4rem;font-weight:700;">Sin turno activo</div>
            <div style="font-size:.9rem;margin-top:.5rem;">Esperando llamado del próximo paciente</div>
        </div>
        <?php endif; ?>

        <!-- Completados recientes -->
        <?php if (!empty($completados)): ?>
        <div style="margin-top:2rem;">
            <h2>✅ Últimos Atendidos</h2>
            <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
                <?php foreach ($completados as $c): ?>
                <div style="
                    background: rgba(16,185,129,.15);
                    border: 1px solid rgba(16,185,129,.25);
                    border-radius: 12px;
                    padding: .6rem 1rem;
                    display: flex; align-items: center; gap: .6rem;
                ">
                    <span style="font-size:1.2rem;font-weight:800;color:var(--secondary);">
                        <?= str_pad($c['numero_turno'], 3, '0', STR_PAD_LEFT) ?>
                    </span>
                    <span style="font-size:.8rem;opacity:.65;">
                        <?= esc($c['nombre_especialidad']) ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- ===== COLA DE ESPERA ===== -->
    <div class="queue-section">
        <h2>⏳ Próximos Turnos</h2>

        <?php if (empty($proximos)): ?>
        <div style="
            text-align:center; padding:3rem 1rem;
            color:rgba(255,255,255,.3);
        ">
            <div style="font-size:2.5rem;margin-bottom:.75rem;">🎉</div>
            <div style="font-size:1rem;font-weight:600;">Sin más turnos en espera</div>
        </div>
        <?php else: ?>
        <div class="queue-list">
            <?php foreach ($proximos as $i => $q): ?>
            <div class="queue-item" style="<?= $i === 0 ? 'border-color:rgba(14,165,233,.4);background:rgba(14,165,233,.08);' : '' ?>">
                <div class="queue-num">
                    <?= str_pad($q['numero_turno'], 3, '0', STR_PAD_LEFT) ?>
                    <?php if ($i === 0): ?><span style="font-size:.65rem;color:var(--primary);display:block;font-weight:600;">SIGUIENTE</span><?php endif; ?>
                </div>
                <div class="queue-info">
                    <strong><?= esc($q['nombre_paciente'] . ' ' . $q['apellido_paciente']) ?></strong>
                    <small>🩺 Dr. <?= esc($q['nombre_medico']) ?> · <?= substr($q['hora'],0,5) ?></small>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

</div>

<!-- ====== TICKER INFERIOR ====== -->
<div class="ticker">
    <span class="ticker-inner">
        &nbsp;&nbsp;&nbsp;&nbsp;
        🏥 HealthFlow — Sistema de Atención Médica
        &nbsp;&nbsp;·&nbsp;&nbsp;
        Por favor esté atento al llamado de su turno
        &nbsp;&nbsp;·&nbsp;&nbsp;
        📢 Cuando su número sea llamado, diríjase al consultorio indicado
        &nbsp;&nbsp;·&nbsp;&nbsp;
        ⏰ Si no se presenta al llamado, su turno será marcado como ausente
        &nbsp;&nbsp;·&nbsp;&nbsp;
        🙏 Gracias por su paciencia y comprensión
        &nbsp;&nbsp;&nbsp;&nbsp;
    </span>
</div>

<script>
// Reloj en tiempo real
function actualizarReloj() {
    document.getElementById('clock').textContent =
        new Date().toLocaleTimeString('es-CO', { hour:'2-digit', minute:'2-digit', second:'2-digit' });
}
actualizarReloj();
setInterval(actualizarReloj, 1000);
</script>
</body>
</html>
