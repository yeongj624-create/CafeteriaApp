<?php

session_start();

$nombre = $_POST['nombre'];
$precio = $_POST['precio'];

$_SESSION['carrito'][] = [

'id' => 0,
'nombre' => $nombre,
'precio' => $precio,
'cantidad' => 1,
'subtotal' => $precio

];

header("Location: carrito.php");

?>