<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/acceso.php';
solo_admin();
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';
$id = intval($_GET['id'] ?? 0);
if ($id && $id != $_SESSION['id']) {
    $pdo->prepare("DELETE FROM usuarios WHERE id=?")->execute([$id]);
}
header("Location: index.php?ok=eliminado");
