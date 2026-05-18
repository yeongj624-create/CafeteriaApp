<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/acceso.php';
solo_admin(); // ← SOLO ADMIN
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';

$stmt = $pdo->query("SELECT * FROM usuarios ORDER BY rol, nombre");
$usuarios = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Usuarios — La Crema</title>
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{background:#f8f5f1;font-family:Arial,sans-serif;}
.nav{background:#3d1f0a;color:white;padding:12px 20px;display:flex;align-items:center;gap:12px;}
.nav a{color:white;text-decoration:none;font-size:14px;opacity:.8;}
.nav a:hover{opacity:1;}
.container{max-width:800px;margin:24px auto;padding:0 16px;}
.page-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;}
.page-title{font-size:22px;font-weight:700;color:#3d1f0a;}
.card{background:white;border-radius:12px;border:1px solid #eee;overflow:hidden;}
table{width:100%;border-collapse:collapse;}
th,td{padding:12px 16px;text-align:left;border-bottom:1px solid #f0f0f0;font-size:14px;}
th{font-size:11px;color:#999;text-transform:uppercase;font-weight:700;background:#fafafa;}
.badge{padding:3px 10px;border-radius:10px;font-size:11px;font-weight:700;color:white;}
.badge-admin{background:#e74c3c;}
.badge-personal{background:#3498db;}
.btn{padding:6px 12px;border-radius:6px;border:none;cursor:pointer;font-size:12px;font-weight:600;text-decoration:none;display:inline-block;margin:1px;}
.btn-primary{background:#3d1f0a;color:white;}
.btn-outline{border:1.5px solid #ddd;background:white;color:#555;}
.btn-danger{background:#e74c3c;color:white;}
.alert{padding:10px 16px;border-radius:8px;margin-bottom:16px;font-size:13px;background:#d4edda;color:#155724;}
</style>
</head>
<body>
<div class="nav">
    <a href="/cafeteria/dashboard/index.php">← Dashboard</a>
    <span style="font-weight:700;margin-left:8px;">👥 Usuarios</span>
    <span style="margin-left:auto;font-size:12px;background:#e74c3c;padding:2px 8px;border-radius:6px;">SOLO ADMIN</span>
</div>
<div class="container">
    <?php if (isset($_GET['ok'])): ?>
    <div class="alert">✓ <?= $_GET['ok'] === 'creado' ? 'Usuario creado' : ($_GET['ok'] === 'editado' ? 'Usuario actualizado' : 'Usuario eliminado') ?> correctamente.</div>
    <?php endif; ?>
    <div class="page-header">
        <div class="page-title">Gestión de usuarios</div>
        <a href="agregar.php" class="btn btn-primary">+ Nuevo usuario</a>
    </div>
    <div class="card">
        <table>
            <thead><tr><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($usuarios as $u): ?>
            <tr>
                <td><strong><?= htmlspecialchars($u['nombre']) ?></strong></td>
                <td style="color:#999;"><?= htmlspecialchars($u['usuario']) ?></td>
                <td><span class="badge badge-<?= $u['rol'] === 'administrador' ? 'admin' : 'personal' ?>"><?= $u['rol'] ?></span></td>
                <td>
                    <a href="editar.php?id=<?= $u['id'] ?>" class="btn btn-outline">Editar</a>
                    <?php if ($u['id'] != $_SESSION['id']): ?>
                    <a href="eliminar.php?id=<?= $u['id'] ?>" class="btn btn-danger" onclick="return confirm('¿Eliminar usuario?')">Eliminar</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
