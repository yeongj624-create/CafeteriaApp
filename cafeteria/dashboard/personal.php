<?php
// dashboard/personal.php
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';
requireLogin();

// Si es admin lo mandamos a su dashboard
if (esAdmin()) {
    header("Location: /cafeteria/dashboard/index.php");
    exit;
}

// Stats solo del turno actual (desde inicio de sesión o últimas 8 horas)
$usuario_id = $_SESSION['id'];

$mesas_ocupadas = $pdo->query("SELECT COUNT(*) FROM mesas WHERE estado IN ('ocupado','pagar','alerta')")->fetchColumn();
$alertas        = $pdo->query("SELECT COUNT(*) FROM alertas WHERE visto=0")->fetchColumn();

// Pedidos abiertos actualmente
$pedidos_abiertos = $pdo->prepare("
    SELECT p.*, m.nombre AS mesa_nombre
    FROM pedidos p
    LEFT JOIN mesas m ON p.mesa_id = m.id
    WHERE p.estado='abierto'
    ORDER BY p.fecha DESC
");
$pedidos_abiertos->execute();
$pedidos_abiertos = $pedidos_abiertos->fetchAll();

// Ventas del turno (últimas 8 horas — aproximación al turno)
$ventas_turno = $pdo->prepare("
    SELECT COALESCE(SUM(total),0) as total, COUNT(*) as cantidad
    FROM pedidos
    WHERE estado='pagado' AND usuario_id=? AND fecha >= DATE_SUB(NOW(), INTERVAL 8 HOUR)
");
$ventas_turno->execute([$usuario_id]);
$turno = $ventas_turno->fetch();

// Pedidos pagados en el turno
$pagados_turno = $pdo->prepare("
    SELECT p.*, m.nombre AS mesa_nombre
    FROM pedidos p
    LEFT JOIN mesas m ON p.mesa_id = m.id
    WHERE p.estado='pagado' AND p.usuario_id=?
    AND p.fecha >= DATE_SUB(NOW(), INTERVAL 8 HOUR)
    ORDER BY p.fecha DESC
");
$pagados_turno->execute([$usuario_id]);
$pagados_turno = $pagados_turno->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi turno — La Crema</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0;}
        body{background:#f8f5f1;font-family:Arial,sans-serif;color:#222;}
        .nav{background:#3d1f0a;color:white;padding:12px 20px;display:flex;align-items:center;gap:14px;}
        .nav-title{font-size:17px;font-weight:700;}
        .nav a{color:#e8c99a;text-decoration:none;font-size:14px;padding:6px 12px;border-radius:6px;}
        .nav a:hover{background:#ffffff22;}
        .nav-right{margin-left:auto;display:flex;align-items:center;gap:8px;}
        .alerta-badge{background:#e74c3c;color:white;border-radius:10px;padding:1px 7px;font-size:11px;font-weight:700;}

        .container{max-width:800px;margin:24px auto;padding:0 16px;}
        .welcome{font-size:20px;font-weight:700;margin-bottom:2px;}
        .welcome-sub{font-size:13px;color:#999;margin-bottom:20px;}

        .stats-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:24px;}
        .stat-card{background:white;border-radius:12px;padding:16px;border:1px solid #eee;text-align:center;}
        .stat-card::before{content:'';display:block;height:4px;border-radius:4px;margin-bottom:10px;}
        .stat-card.orange::before{background:#e67e22;}
        .stat-card.green::before{background:#27ae60;}
        .stat-card.red::before{background:#e74c3c;}
        .stat-valor{font-size:26px;font-weight:700;}
        .stat-label{font-size:12px;color:#999;margin-top:2px;}

        .modulos-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:12px;margin-bottom:24px;}
        .modulo-btn{background:white;border:1px solid #eee;border-radius:12px;padding:18px;text-align:center;text-decoration:none;color:#222;display:block;transition:all .15s;}
        .modulo-btn:hover{border-color:#3d1f0a;box-shadow:0 4px 12px rgba(61,31,10,.1);}
        .modulo-btn.destacado{background:#3d1f0a;color:white;border-color:#3d1f0a;}
        .modulo-icon{font-size:26px;margin-bottom:6px;}
        .modulo-nombre{font-size:14px;font-weight:700;}
        .modulo-desc{font-size:11px;color:#999;margin-top:2px;}
        .modulo-btn.destacado .modulo-desc{color:#e8c99a;}

        .card{background:white;border-radius:12px;border:1px solid #eee;overflow:hidden;margin-bottom:16px;}
        .card-header{padding:14px 18px;border-bottom:1px solid #eee;font-weight:700;font-size:15px;display:flex;justify-content:space-between;align-items:center;}
        table{width:100%;border-collapse:collapse;}
        th,td{padding:10px 16px;text-align:left;border-bottom:1px solid #f5f5f5;font-size:13px;}
        th{font-size:11px;color:#999;text-transform:uppercase;background:#fafafa;}
        .badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;color:white;}
        .badge-abierto{background:#e67e22;}
        .badge-pagar{background:#e74c3c;}

        @media(max-width:500px){.stats-grid{grid-template-columns:repeat(2,1fr);}.modulos-grid{grid-template-columns:1fr;}}
    </style>
</head>
<body>

<div class="nav">
    <span class="nav-title">☕ La Crema</span>
    <a href="/cafeteria/modules/mesas/index.php">🍽️ Mesas</a>
    <a href="/cafeteria/modules/mesas/mapa.php">🗺️ Mapa</a>
    <a href="/cafeteria/modules/alertas/index.php">
        🚨 Alertas
        <?php if($alertas>0): ?><span class="alerta-badge"><?= $alertas ?></span><?php endif; ?>
    </a>
    <div class="nav-right">
        <span style="font-size:13px;color:#e8c99a;">👤 <?= htmlspecialchars($_SESSION['nombre']) ?></span>
        <a href="/cafeteria/auth/logout.php">Salir</a>
    </div>
</div>

<div class="container">
    <div class="welcome">Hola, <?= htmlspecialchars($_SESSION['nombre']) ?> 👋</div>
    <div class="welcome-sub">Tu turno · <?= date('H:i') ?> — <?= date('d/m/Y') ?></div>

    <!-- STATS TURNO -->
    <div class="stats-grid">
        <div class="stat-card orange">
            <div class="stat-valor"><?= $mesas_ocupadas ?></div>
            <div class="stat-label">Mesas ocupadas</div>
        </div>
        <div class="stat-card green">
            <div class="stat-valor">S/ <?= number_format($turno['total'], 2) ?></div>
            <div class="stat-label">Tu venta (turno)</div>
        </div>
        <div class="stat-card <?= $alertas > 0 ? 'red' : 'orange' ?>">
            <div class="stat-valor"><?= $alertas ?></div>
            <div class="stat-label">Alertas activas</div>
        </div>
    </div>

    <!-- ACCESOS RÁPIDOS -->
    <div class="modulos-grid">
        <a href="/cafeteria/modules/mesas/mapa.php" class="modulo-btn destacado">
            <div class="modulo-icon">🗺️</div>
            <div class="modulo-nombre">Mapa en vivo</div>
            <div class="modulo-desc">Ver todas las mesas</div>
        </a>
        <a href="/cafeteria/modules/mesas/index.php" class="modulo-btn">
            <div class="modulo-icon">🍽️</div>
            <div class="modulo-nombre">Mesas</div>
            <div class="modulo-desc">Tomar pedidos</div>
        </a>
        <a href="/cafeteria/modules/alertas/index.php" class="modulo-btn">
            <div class="modulo-icon">🚨</div>
            <div class="modulo-nombre">Alertas</div>
            <div class="modulo-desc"><?= $alertas ?> activa(s)</div>
        </a>
        <a href="/cafeteria/ventas/mi_turno.php" class="modulo-btn">
            <div class="modulo-icon">🧾</div>
            <div class="modulo-nombre">Mi turno</div>
            <div class="modulo-desc"><?= $turno['cantidad'] ?> pedidos cobrados</div>
        </a>
    </div>

    <!-- PEDIDOS ABIERTOS AHORA -->
    <div class="card">
        <div class="card-header">
            ⏳ Pedidos abiertos ahora
            <span style="font-size:12px;color:#999;font-weight:400;"><?= count($pedidos_abiertos) ?> mesas</span>
        </div>
        <?php if (!$pedidos_abiertos): ?>
            <div style="padding:24px;text-align:center;color:#999;font-size:13px;">Sin pedidos abiertos en este momento</div>
        <?php else: ?>
        <table>
            <thead><tr><th>Mesa</th><th>Desde</th><th>Total</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pedidos_abiertos as $p): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($p['mesa_nombre'] ?? '—') ?></strong></td>
                    <td style="color:#999;"><?= date('H:i', strtotime($p['fecha'])) ?></td>
                    <td style="font-weight:700;">S/ <?= number_format($p['total'],2) ?></td>
                    <td><a href="/cafeteria/modules/mesas/detalle.php?id=<?= $p['mesa_id'] ?>" style="font-size:12px;color:#3d1f0a;font-weight:600;">Ver →</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- PEDIDOS COBRADOS EN EL TURNO -->
    <div class="card">
        <div class="card-header">
            ✅ Cobrados en tu turno
            <span style="font-size:12px;color:#27ae60;font-weight:600;">S/ <?= number_format($turno['total'],2) ?></span>
        </div>
        <?php if (!$pagados_turno): ?>
            <div style="padding:24px;text-align:center;color:#999;font-size:13px;">Aún no has cobrado ningún pedido en este turno</div>
        <?php else: ?>
        <table>
            <thead><tr><th>Mesa</th><th>Hora</th><th style="text-align:right">Total</th></tr></thead>
            <tbody>
            <?php foreach ($pagados_turno as $p): ?>
                <tr>
                    <td><?= htmlspecialchars($p['mesa_nombre'] ?? 'Mostrador') ?></td>
                    <td style="color:#999;"><?= date('H:i', strtotime($p['fecha'])) ?></td>
                    <td style="text-align:right;font-weight:700;color:#27ae60;">S/ <?= number_format($p['total'],2) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

</div>

</body>
</html>
