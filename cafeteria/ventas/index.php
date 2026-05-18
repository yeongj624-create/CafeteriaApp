<?php

session_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/acceso.php';

$categorias = $pdo->query("SELECT * FROM categorias");

$carrito = $_SESSION['carrito'] ?? [];

$total = 0;

$cantidad = count($carrito);

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Mostrador</title>

<link rel="stylesheet" href="../assets/css/ventas.css">

</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

<div class="logo">
☕ La Crema
</div>

<a href="../dashboard/index.php">
🏠 Dashboard
</a>

<a href="../modules/mesas/index.php">
🍽️ Mesas
</a>

<a href="#">
🥤 Mostrador
</a>

<a href="../ventas/carrito.php">
🛒 Carrito
</a>

</div>

<!-- MAIN -->

<div class="main">

<div class="top">

<div class="titulo">
🥤 Mostrador
</div>

<input
type="text"
class="buscar"
id="buscar"
placeholder="Buscar producto..."
onkeyup="buscarProductos()"
>
</div>

<!-- CATEGORIAS -->

<div class="categorias">

<?php while($c = $categorias->fetch(PDO::FETCH_ASSOC)): ?>

<button onclick="cargar(<?= $c['id'] ?>)">

<?= htmlspecialchars($c['nombre']) ?>

</button>

<?php endwhile; ?>

</div>

<!-- PRODUCTOS -->

<div id="productos" class="productos"></div>

</div>

<!-- CARRITO -->

<div class="carrito">

<h2>
🛒 Carrito (<?= $cantidad ?>)
</h2>

<?php if(empty($carrito)): ?>

<div class="vacio">

No hay productos

</div>

<?php else: ?>

<?php foreach($carrito as $item):

$total += $item['precio'] * $item['cantidad'];

?>

<div class="item">

<div class="item-nombre">

<?= $item['nombre'] ?>

</div>

<div class="item-precio">

S/ <?= number_format($item['precio'],2) ?>

</div>

</div>

<?php endforeach; ?>

<div class="total">

S/ <?= number_format($total,2) ?>

</div>

<a href="carrito.php" class="btn-finalizar">

💰 Cobrar

</a>

<?php endif; ?>

</div>

<script>

function cargar(id){

fetch("productos.php?id="+id)

.then(res=>res.text())

.then(data=>{

document.getElementById("productos").innerHTML = data;

});

}

cargar(1);
function buscarProductos(){

let texto = document.getElementById("buscar").value;

fetch("buscar.php?texto=" + texto)

.then(res => res.text())

.then(data => {

document.getElementById("productos").innerHTML = data;

});

}

</script>

</body>
</html>