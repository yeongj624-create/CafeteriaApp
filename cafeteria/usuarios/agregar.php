<?php
session_start();

require_once "../config/conexion.php";

if($_SERVER['REQUEST_METHOD'] == 'POST'){

    $nombre = $_POST['nombre'];
    $usuario = $_POST['usuario'];
    $clave = $_POST['clave'];
    $rol = $_POST['rol'];

    $sql = "INSERT INTO usuarios
    (nombre,usuario,clave,rol)
    VALUES(?,?,?,?)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $nombre,
        $usuario,
        $clave,
        $rol
    ]);

    header("Location: index.php");
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
<meta charset="UTF-8">
<title>Agregar Usuario</title>
</head>

<body>

<h1>Nuevo Usuario</h1>

<form method="POST">

<input type="text"
name="nombre"
placeholder="Nombre"
required>

<br><br>

<input type="text"
name="usuario"
placeholder="Usuario"
required>

<br><br>

<input type="password"
name="clave"
placeholder="Contraseña"
required>

<br><br>

<select name="rol">

<option value="administrador">
Administrador
</option>

<option value="personal">
Personal
</option>

</select>

<br><br>

<button type="submit">
Guardar
</button>

</form>

</body>
</html>