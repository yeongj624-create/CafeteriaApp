<?php
session_start();
include($_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php');

$producto_id = $_GET['producto_id'];
$llevar = $_GET['llevar'];
$pedido_id = $_SESSION['pedido_id'];

$sql = "
SELECT p.*, c.recargo_llevar 
FROM productos p
JOIN categorias c ON p.categoria_id=c.id
WHERE p.id=$producto_id
";

$res = $conexion->query($sql);
$p = $res->fetch_assoc();

$precio = $p['precio'];

if($llevar==1){
$precio += $p['recargo_llevar'];
}

$conexion->query("
INSERT INTO detalle_pedido (pedido_id,producto_id,cantidad,precio)
VALUES ($pedido_id,$producto_id,1,$precio)
");