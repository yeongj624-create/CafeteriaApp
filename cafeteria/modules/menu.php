<?php
if(session_status() === PHP_SESSION_NONE){
    session_start();
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/acceso.php';
?>

<style>
.sidebar{
width:240px;
height:100vh;
background:#3d1f0a;
position:fixed;
left:0;
top:0;
padding:20px;
color:white;
overflow-y:auto;
}

.logo{
font-size:24px;
font-weight:bold;
margin-bottom:30px;
text-align:center;
}

.menu-link{
display:block;
padding:12px 14px;
margin-bottom:10px;
border-radius:10px;
color:white;
text-decoration:none;
transition:.2s;
font-size:14px;
}

.menu-link:hover{
background:#5a2d0c;
}

.menu-link.active{
background:#e67e22;
}

.menu-user{
margin-top:30px;
padding-top:20px;
border-top:1px solid rgba(255,255,255,.2);
font-size:13px;
color:#ddd;
}

.main-content{
margin-left:260px;
padding:20px;
}
</style>

<div class="sidebar">

<div class="logo">
☕ La Crema
</div>

<a class="menu-link" href="/cafeteria/dashboard/index.php">
🏠 Dashboard
</a>

<a class="menu-link" href="/cafeteria/modules/mesas/index.php">
🍽️ Mesas
</a>

<a class="menu-link" href="/cafeteria/modules/mesas/mapa.php">
🗺️ Mapa
</a>

<a class="menu-link" href="/cafeteria/ventas/index.php">
🛒 Ventas
</a>

<a class="menu-link" href="/cafeteria/modules/alertas/index.php">
🚨 Alertas
</a>

<?php if(es_admin()): ?>

<a class="menu-link" href="/cafeteria/usuarios/index.php">
👥 Usuarios
</a>

<?php endif; ?>

<a class="menu-link" href="/cafeteria/auth/logout.php">
🚪 Salir
</a>

<div class="menu-user">
👤 <?= htmlspecialchars($_SESSION['nombre']) ?>
<br>
<?= es_admin() ? 'Administrador' : 'Personal' ?>
</div>

</div>