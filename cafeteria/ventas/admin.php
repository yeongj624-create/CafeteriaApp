<?php

session_start();

require_once "../config/conexion.php";
require_once "../config/acceso.php";

solo_admin();

/*
==================================
VENTAS HOY
==================================
*/

$ventas_hoy = $pdo->query("
SELECT
COUNT(*) as total_ventas,
COALESCE(SUM(total),0) as dinero
FROM pedidos
WHERE DATE(fecha)=CURDATE()
AND estado='pagado'
")->fetch();

/*
==================================
MÉTODO MÁS USADO
==================================
*/

$metodo = $pdo->query("
SELECT metodo_pago, COUNT(*) total
FROM pedidos
GROUP BY metodo_pago
ORDER BY total DESC
LIMIT 1
")->fetch();

/*
==================================
PRODUCTOS MÁS VENDIDOS
==================================
*/

$productos = $pdo->query("
SELECT
d.nombre_manual,
SUM(d.cantidad) as vendidos
FROM detalle_pedido d
GROUP BY d.nombre_manual
ORDER BY vendidos DESC
LIMIT 5
");

/*
==================================
ÚLTIMAS VENTAS
==================================
*/

$ventas = $pdo->query("
SELECT
p.*,
u.nombre as usuario
FROM pedidos p
LEFT JOIN usuarios u
ON u.id = p.usuario_id
ORDER BY p.id DESC
LIMIT 10
");

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<title>Panel Ventas</title>

<link rel="stylesheet"
href="../assets/css/admin-ventas.css">

</head>

<body>

<div class="sidebar">

<div class="logo">
☕ La Crema
</div>

<a href="../dashboard/index.php">
🏠 Dashboard
</a>

<a href="../ventas/index.php">
🥤 Mostrador
</a>

<a href="#">
📊 Reportes
</a>

</div>

<div class="main">

<h1 class="titulo">
📊 Panel de Ventas
</h1>

<!-- STATS -->

<div class="stats">

<div class="stat card">

<h3>
💰 Ventas hoy
</h3>

<p>
S/ <?= number_format($ventas_hoy['dinero'],2) ?>
</p>

</div>

<div class="stat card">

<h3>
🧾 Pedidos
</h3>

<p>
<?= $ventas_hoy['total_ventas'] ?>
</p>

</div>

<div class="stat card">

<h3>
💳 Método top
</h3>

<p>
<?= strtoupper($metodo['metodo_pago'] ?? '-') ?>
</p>

</div>

</div>

<!-- PRODUCTOS -->

<div class="card bloque">

<h2>
🏆 Productos más vendidos
</h2>

<table>

<tr>
<th>Producto</th>
<th>Vendidos</th>
</tr>

<?php while($p = $productos->fetch()): ?>

<tr>

<td>
<?= $p['nombre_manual'] ?>
</td>

<td>
<?= $p['vendidos'] ?>
</td>

</tr>

<?php endwhile; ?>

</table>

</div>

<!-- VENTAS -->

<div class="card bloque">

<h2>
🧾 Últimas ventas
</h2>

<table>

<tr>

<th>#</th>
<th>Total</th>
<th>Pago</th>
<th>Usuario</th>
<th>Fecha</th>

</tr>

<?php while($v = $ventas->fetch()): ?>

<tr>

<td>
#<?= $v['id'] ?>
</td>

<td>
S/ <?= number_format($v['total'],2) ?>
</td>

<td>
<?= strtoupper($v['metodo_pago']) ?>
</td>

<td>
<?= $v['usuario'] ?>
</td>

<td>
<?= $v['fecha'] ?>
</td>

</tr>

<?php endwhile; ?>

</table>

</div>

</div>

</body>
</html>