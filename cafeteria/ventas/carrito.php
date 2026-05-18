<?php

session_start();

$carrito = $_SESSION['carrito'] ?? [];

$total = 0;

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<title>Carrito Mostrador</title>
<link rel="stylesheet" href="../assets/css/carrito.css">

</head>

<body>

<div class="top">

<h1>🥤 Carrito Mostrador</h1>

<a class="back" href="index.php">
← Seguir agregando
</a>

</div>

<?php if(empty($carrito)): ?>

<div class="vacio">

🛒 El carrito está vacío

</div>

<?php else: ?>

<table>

<tr>

<th>Producto</th>
<th>Precio</th>
<th>Cantidad</th>
<th>Subtotal</th>
<th></th>

</tr>

<?php foreach($carrito as $i => $item):

$subtotal = $item['precio'] * $item['cantidad'];

$total += $subtotal;

?>

<tr>

<td>

<div class="nombre">
<?php echo $item['nombre']; ?>
</div>

<?php if(!empty($item['obs'])): ?>

<div class="obs">
📝 <?php echo $item['obs']; ?>
</div>

<?php endif; ?>

</td>

<td>
S/<?php echo number_format($item['precio'],2); ?>
</td>

<td>
<?php echo $item['cantidad']; ?>
</td>

<td>
S/<?php echo number_format($subtotal,2); ?>
</td>

<td>

<a class="eliminar"
href="eliminar.php?i=<?php echo $i; ?>">
X
</a>

</td>

</tr>

<?php endforeach; ?>

</table>

<div class="total-box">

<div class="total">

TOTAL:
S/<?php echo number_format($total,2); ?>

</div>

<form action="finalizar.php" method="POST">

<select name="metodo_pago" required
style="
padding:12px;
border-radius:10px;
border:1px solid #ccc;
margin-right:10px;
">

<option value="">
Método de pago
</option>

<option value="efectivo">
💵 Efectivo
</option>

<option value="tarjeta">
💳 Tarjeta
</option>

<option value="yape">
📱 Yape
</option>

</select>

<button class="btn finalizar">

💰 Finalizar venta

</button>

</form>

</div>

<?php endif; ?>

<!-- PRODUCTO MANUAL -->

<div class="extra-box">

<h2>➕ Agregar producto manual</h2>

<form action="manual.php" method="POST">

<input type="text"
name="nombre"
placeholder="Ej: huevo extra"
required>

<input type="number"
step="0.01"
name="precio"
placeholder="Precio"
required>

<button>

Agregar

</button>

</form>

</div>

</body>
</html>