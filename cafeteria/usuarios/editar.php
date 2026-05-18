<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/acceso.php';
solo_admin();
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id=?");
$stmt->execute([$id]);
$u = $stmt->fetch();
if (!$u) { header("Location: index.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clave = $_POST['clave'] ? $_POST['clave'] : $u['clave'];
    $pdo->prepare("UPDATE usuarios SET nombre=?,usuario=?,clave=?,rol=? WHERE id=?")
        ->execute([$_POST['nombre'], $_POST['usuario'], $clave, $_POST['rol'], $id]);
    header("Location: index.php?ok=editado"); exit;
}
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Editar Usuario</title>
<style>*{box-sizing:border-box;margin:0;padding:0;}body{background:#f8f5f1;font-family:Arial,sans-serif;}
.nav{background:#3d1f0a;color:white;padding:12px 20px;display:flex;align-items:center;gap:12px;}
.nav a{color:white;text-decoration:none;font-size:14px;opacity:.8;}
.container{max-width:480px;margin:32px auto;padding:0 16px;}
.card{background:white;border-radius:12px;border:1px solid #eee;padding:28px;}
h2{font-size:20px;font-weight:700;color:#3d1f0a;margin-bottom:20px;}
label{display:block;font-size:13px;font-weight:600;margin-bottom:5px;color:#555;}
input,select{width:100%;padding:9px 12px;border:1px solid #ddd;border-radius:8px;font-size:14px;margin-bottom:16px;}
.hint{font-size:11px;color:#999;margin-top:-12px;margin-bottom:14px;}
.btn{padding:10px 20px;border-radius:8px;border:none;cursor:pointer;font-size:14px;font-weight:600;width:100%;}
.btn-primary{background:#3d1f0a;color:white;}
</style></head><body>
<div class="nav"><a href="index.php">← Usuarios</a><span style="font-weight:700;margin-left:8px;">Editar usuario</span></div>
<div class="container"><div class="card">
<h2>Editar: <?= htmlspecialchars($u['nombre']) ?></h2>
<form method="POST">
    <label>Nombre completo</label><input name="nombre" value="<?= htmlspecialchars($u['nombre']) ?>" required>
    <label>Usuario</label><input name="usuario" value="<?= htmlspecialchars($u['usuario']) ?>" required>
    <label>Nueva contraseña</label><input name="clave" type="password" placeholder="Dejar vacío para no cambiar">
    <div class="hint">Si no quieres cambiar la contraseña, deja este campo vacío.</div>
    <label>Rol</label>
    <select name="rol">
        <option value="personal" <?= $u['rol']==='personal'?'selected':'' ?>>Personal (mesera)</option>
        <option value="administrador" <?= $u['rol']==='administrador'?'selected':'' ?>>Administrador</option>
    </select>
    <button class="btn btn-primary">Guardar cambios</button>
</form>
</div></div></body></html>
