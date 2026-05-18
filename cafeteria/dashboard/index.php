<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/acceso.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';

$total_mesas_ocupadas = $pdo->query("SELECT COUNT(*) FROM mesas WHERE estado IN ('ocupado','pagar','alerta')")->fetchColumn();
$total_alertas        = $pdo->query("SELECT COUNT(*) FROM alertas WHERE visto=0")->fetchColumn();
$ventas_hoy           = $pdo->query("SELECT COALESCE(SUM(total),0) FROM pedidos WHERE estado='pagado' AND DATE(fecha)=CURDATE()")->fetchColumn();
$pedidos_abiertos     = $pdo->query("SELECT COUNT(*) FROM pedidos WHERE estado='abierto'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — La Crema</title>
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{background:#f8f5f1;font-family:Arial,sans-serif;}
.nav{background:#3d1f0a;color:white;padding:14px 24px;display:flex;align-items:center;gap:16px;}
.nav-title{font-size:18px;font-weight:700;}
.nav a{color:rgba(255,255,255,.75);text-decoration:none;font-size:14px;}
.nav a:hover{color:white;}
.nav-right{margin-left:auto;display:flex;align-items:center;gap:16px;}
.nav-user{font-size:13px;color:rgba(255,255,255,.6);}
.container{max-width:900px;margin:32px auto;padding:0 20px;}
.bienvenida{margin-bottom:28px;}
.bienvenida h1{font-size:26px;font-weight:700;color:#3d1f0a;}
.bienvenida p{color:#999;font-size:14px;margin-top:4px;}
.stats{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:14px;margin-bottom:32px;}
.stat-card{background:white;border-radius:12px;padding:18px;border:1px solid #eee;}
.stat-num{font-size:32px;font-weight:700;color:#3d1f0a;}
.stat-label{font-size:12px;color:#999;margin-top:4px;}
.menu-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;}
.menu-card{background:white;border-radius:14px;padding:22px 20px;border:1px solid #eee;text-decoration:none;color:#222;transition:all .2s;display:flex;align-items:center;gap:14px;}
.menu-card:hover{border-color:#3d1f0a;box-shadow:0 4px 16px rgba(61,31,10,.1);transform:translateY(-2px);}
.menu-icon{font-size:28px;width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.menu-nombre{font-size:15px;font-weight:700;}
.menu-desc{font-size:12px;color:#999;margin-top:2px;}
.admin-only{position:relative;}
.admin-badge{position:absolute;top:8px;right:8px;background:#e74c3c;color:white;font-size:10px;font-weight:700;padding:2px 6px;border-radius:6px;}
.seccion-titulo{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#999;margin-bottom:12px;margin-top:24px;}
</style>
</head>
<body>
<?php include("../modules/menu.php"); ?>

<div class="main-content">

<div class="container">
    <div class="bienvenida">
        <h1>Bienvenido, <?= htmlspecialchars($_SESSION['nombre']) ?> 👋</h1>
        <p><?= date('l d \d\e F', time()) ?></p>
    </div>
    <div class="stats">
        <div class="stat-card">
            <div class="stat-num"><?= $total_mesas_ocupadas ?></div>
            <div class="stat-label">🍽️ Mesas ocupadas</div>
        </div>
        <div class="stat-card">
            <div class="stat-num"><?= $pedidos_abiertos ?></div>
            <div class="stat-label">🧾 Pedidos abiertos</div>
        </div>
        <?php if ($total_alertas > 0): ?>
        <div class="stat-card" style="border-color:#e74c3c;">
            <div class="stat-num" style="color:#e74c3c;"><?= $total_alertas ?></div>
            <div class="stat-label">🚨 Alertas activas</div>
        </div>
        <?php endif; ?>
        <?php if (es_admin()): ?>
        <div class="stat-card">
            <div class="stat-num">S/ <?= number_format($ventas_hoy,2) ?></div>
            <div class="stat-label">💰 Ventas hoy</div>
        </div>
        <?php endif; ?>
    </div>

    <div class="seccion-titulo">Acceso rápido</div>
    <div class="menu-grid">
        <a href="/cafeteria/modules/mesas/index.php" class="menu-card">
            <div class="menu-icon" style="background:#fff3e0;">🍽️</div>
            <div><div class="menu-nombre">Mesas</div><div class="menu-desc">Vista grilla</div></div>
        </a>
        <a href="/cafeteria/modules/mesas/mapa.php" class="menu-card">
            <div class="menu-icon" style="background:#1a0f07;color:white;">🗺️</div>
            <div><div class="menu-nombre">Mapa en vivo</div><div class="menu-desc">Rastreo y alertas</div></div>
        </a>
        <a href="/cafeteria/modules/alertas/index.php" class="menu-card" style="<?= $total_alertas > 0 ? 'border-color:#e74c3c;' : '' ?>">
            <div class="menu-icon" style="background:#ffebee;">🚨</div>
            <div><div class="menu-nombre">Alertas<?= $total_alertas > 0 ? " ($total_alertas)" : '' ?></div><div class="menu-desc">Tiempo real</div></div>
        </a>
    </div>

    <?php if (es_admin()): ?>
    <div class="seccion-titulo" style="color:#e74c3c;">Solo administrador</div>
    <div class="menu-grid">
        <a href="/cafeteria/usuarios/index.php" class="menu-card admin-only">
            <div class="admin-badge">ADMIN</div>
            <div class="menu-icon" style="background:#fce4ec;">👥</div>
            <div><div class="menu-nombre">Usuarios</div><div class="menu-desc">Gestionar meseras</div></div>
        </a>
        <a href="/cafeteria/ventas/index.php" class="menu-card admin-only">
            <div class="admin-badge">ADMIN</div>
            <div class="menu-icon" style="background:#e8f5e9;">💰</div>
            <div><div class="menu-nombre">Ventas</div><div class="menu-desc">Historial y reportes</div></div>
        </a>
    </div>
    <?php endif; ?>
</div>
</body>
</div>
</html>
