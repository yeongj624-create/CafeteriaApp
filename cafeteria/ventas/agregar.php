<?php

session_start();

require_once "../config/conexion.php";

if(!isset($_SESSION['carrito'])){

    $_SESSION['carrito'] = [];

}

$id = $_POST['id'];

$cantidad = $_POST['cantidad'];

$obs = $_POST['obs'] ?? '';

$recargo = $_POST['empaque'] ?? 0;

/*
==================================
BUSCAR PRODUCTO
==================================
*/

$sql = "SELECT * FROM productos WHERE id=?";

$stmt = $pdo->prepare($sql);

$stmt->execute([$id]);

$producto = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$producto){

    die("Producto no encontrado");

}

/*
==================================
PRECIO FINAL
==================================
*/

$precio_final = $producto['precio'] + $recargo;

$subtotal = $precio_final * $cantidad;

/*
==================================
GUARDAR EN CARRITO
==================================
*/

$_SESSION['carrito'][] = [

    'id' => $producto['id'],

    'nombre' => $producto['nombre'],

    'precio' => $precio_final,

    'cantidad' => $cantidad,

    'subtotal' => $subtotal,

    'obs' => $obs,

    'recargo' => $recargo

];

header("Location: index.php");

?>