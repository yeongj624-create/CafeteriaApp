<?php
session_start();
if (!isset($_SESSION['id'])) { header("Location: ../../login.php"); exit; }
include(__DIR__ . '/../../config/conexion.php');
$base_path = '/cafeteria/';

// Marcar como visto
if (isset($_GET['marcar']) && intval($_GET['marcar'])) {
    $mid = intval($_GET['marcar']);
    $pdo->exec("UPDATE alertas SET visto=1 WHERE id=$mid");
    $mesa_id_check = $pdo->query("SELECT mesa_id FROM alertas WHERE id=$mid")->fetch()['mesa_id'] ?? 0;
    $restantes = $pdo->query("SELECT COUNT(*) as c FROM alertas WHERE mesa_id=$mesa_id_check AND visto=0")->fetch()['c'];
    if ($restantes == 0) {
        $pdo->exec("UPDATE mesas SET estado='ocupado' WHERE id=$mesa_id_check AND estado='alerta'");
    }
    header("Location: index.php");
    exit;
}

if (isset($_GET['marcar_todo'])) {
    $pdo->exec("UPDATE alertas SET visto=1 WHERE visto=0");
    $pdo->exec("UPDATE mesas SET estado='ocupado' WHERE estado='alerta'");
    header("Location: index.php");
    exit;
}

// ✅ fetchAll() UNA SOLA VEZ aquí arriba
$alertas_data = $pdo->query("SELECT a.*, m.nombre as mesa_nombre, m.estado as mesa_estado
    FROM alertas a JOIN mesas m ON a.mesa_id = m.id
    WHERE a.visto = 0 ORDER BY a.fecha DESC")->fetchAll(PDO::FETCH_ASSOC);

$historial_data = $pdo->query("SELECT a.*, m.nombre as mesa_nombre
    FROM alertas a JOIN mesas m ON a.mesa_id = m.id
    WHERE a.visto = 1 ORDER BY a.fecha DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alertas — La Crema</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .alerta-card {
            background: white;
            border-radius: var(--radius);
            border: 1px solid var(--border);
            padding: 16px 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 10px;
            transition: all 0.2s;
        }
        .alerta-card:hover { box-shadow: var(--shadow); }

        .alerta-tipo-icon {
            width: 44px; height: 44px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        .tipo-sin_atencion .alerta-tipo-icon { background: #FFF3E0; }
        .tipo-pago_pendiente .alerta-tipo-icon { background: #FFEBEE; }
        .tipo-tiempo_excedido .alerta-tipo-icon { background: #F3E5F5; }

        .tipo-sin_atencion { border-left: 4px solid var(--ocupado); }
        .tipo-pago_pendiente { border-left: 4px solid var(--pagar); }
        .tipo-tiempo_excedido { border-left: 4px solid var(--alerta); }
    </style>
</head>
<body>

<?php include(__DIR__ . '/../../modules/menu.php'); ?>

<div class="container" style="margin-left: 320px;">
    <div class="page-header">
        <div>
            <div class="page-title">🚨 Alertas</div>
            <div class="page-subtitle">Monitoreo inteligente en tiempo real</div>
        </div>
        <div style="display:flex;gap:8px;">
            <button onclick="verificar()" class="btn btn-outline btn-sm">↻ Verificar ahora</button>
            <?php if (count($alertas_data) > 0): ?>
                <a href="?marcar_todo=1" class="btn btn-success btn-sm" onclick="return confirm('¿Marcar todas como vistas?')">
                    ✓ Resolver todas
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- ALERTAS ACTIVAS -->
    <?php if (count($alertas_data) > 0): ?>
        <div style="margin-bottom:24px;">
            <h3 style="font-size:14px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:12px;">
                Activas (<?= count($alertas_data) ?>)
            </h3>
            <?php foreach ($alertas_data as $a): ?>
                <div class="alerta-card tipo-<?= $a['tipo'] ?>">
                    <div class="alerta-tipo-icon">
                        <?= $a['tipo'] === 'sin_atencion' ? '⏱' : ($a['tipo'] === 'pago_pendiente' ? '💸' : '⚠️') ?>
                    </div>
                    <div style="flex:1;">
                        <div style="font-weight:600;font-size:15px;margin-bottom:2px;">
                            <?= htmlspecialchars($a['mensaje']) ?>
                        </div>
                        <div style="font-size:12px;color:var(--text-muted);">
                            <?= date('H:i', strtotime($a['fecha'])) ?> · Mesa <?= htmlspecialchars($a['mesa_nombre']) ?>
                        </div>
                    </div>
                    <div style="display:flex;gap:8px;">
                        <a href="../mesas/detalle.php?id=<?= $a['mesa_id'] ?>" class="btn btn-outline btn-sm">Ver mesa</a>
                        <a href="?marcar=<?= $a['id'] ?>" class="btn btn-success btn-sm">✓ Resolver</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card" style="margin-bottom:24px;">
            <div class="card-body" style="text-align:center;padding:40px;">
                <div style="font-size:40px;margin-bottom:12px;">✅</div>
                <div style="font-size:16px;font-weight:600;color:var(--text);">Todo en orden</div>
                <div style="font-size:14px;color:var(--text-muted);margin-top:4px;">Sin alertas activas en este momento</div>
            </div>
        </div>
    <?php endif; ?>

    <!-- HISTORIAL -->
    <?php if (count($historial_data) > 0): ?>
        <div>
            <h3 style="font-size:14px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:12px;">
                Historial reciente
            </h3>
            <div class="card">
                <div class="card-body" style="padding:0;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Mesa</th>
                                <th>Alerta</th>
                                <th>Hora</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($historial_data as $h): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($h['mesa_nombre']) ?></strong></td>
                                <td style="color:var(--text-muted);"><?= htmlspecialchars($h['mensaje']) ?></td>
                                <td style="color:var(--text-muted);"><?= date('H:i d/m', strtotime($h['fecha'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function verificar() {
    const btn = event.target;
    btn.textContent = '↻ Verificando...';
    btn.disabled = true;

    fetch('verificar.php')
        .then(r => r.json())
        .then(data => {
            if (data.nuevas > 0) {
                location.reload();
            } else {
                btn.textContent = '✓ Sin novedades';
                setTimeout(() => {
                    btn.textContent = '↻ Verificar ahora';
                    btn.disabled = false;
                }, 2000);
            }
        });
}

// Auto-refresh cada 60 segundos
setInterval(() => {
    fetch('verificar.php').then(r => r.json()).then(d => {
        if (d.nuevas > 0) location.reload();
    });
}, 60000);
</script>

</body>
</html>