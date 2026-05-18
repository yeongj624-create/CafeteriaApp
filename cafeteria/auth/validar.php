<?php
// auth/validar.php
session_start();
require_once "../config/conexion.php";

$usuario = $_POST['usuario'] ?? '';
$clave   = $_POST['clave']   ?? '';

// Busca por columna "clave" (no "password")
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = ? AND clave = ?");
$stmt->execute([$usuario, $clave]);
$user = $stmt->fetch();

if ($user) {
    $_SESSION['id']     = $user['id'];
    $_SESSION['nombre'] = $user['nombre'];
    $_SESSION['rol']    = $user['rol'];
    header("Location: ../dashboard/index.php");
} else {
    header("Location: login.php?error=1");
}
exit;
