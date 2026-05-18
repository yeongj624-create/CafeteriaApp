<?php

session_start();

require_once "../config/conexion.php";

if(empty($_SESSION['carrito'])){

    die("Carrito vacío");

}

$carrito = $_SESSION['carrito'];

$usuario_id = $_SESSION['id'] ?? 1;

/*
==================================
TIPO DE VENTA
==================================
*/

$tipo = $_SESSION['tipo_venta'] ?? 'mostrador';

/*
==================================
MÉTODO DE PAGO
==================================
*/

$metodo_pago = $_POST['metodo_pago'] ?? 'efectivo';

/*
==================================
TOTAL
==================================
*/

$total = 0;

foreach($carrito as $item){

    $total += $item['subtotal'];

}

/*
==================================
GUARDAR PEDIDO
==================================
*/

$sql = "
INSERT INTO pedidos
(
mesa_id,
usuario_id,
tipo,
estado,
total,
metodo_pago
)

VALUES

(
NULL,
?,
?,
'pagado',
?,
?
)
";

$stmt = $pdo->prepare($sql);

$stmt->execute([

    $usuario_id,
    $tipo,
    $total,
    $metodo_pago

]);

$pedido_id = $pdo->lastInsertId();

/*
==================================
DETALLE PEDIDO
==================================
*/

foreach($carrito as $item){

    $sql2 = "
    INSERT INTO detalle_pedido
    (
    pedido_id,
    producto_id,
    nombre_manual,
    precio,
    cantidad,
    subtotal,
    observacion
    )

    VALUES

    (
    ?,
    ?,
    ?,
    ?,
    ?,
    ?,
    ?
    )
    ";

    $stmt2 = $pdo->prepare($sql2);

    $stmt2->execute([

        $pedido_id,

        $item['id'],

        $item['nombre'],

        $item['precio'],

        $item['cantidad'],

        $item['subtotal'],

        $item['obs']

    ]);

}

/*
==================================
VACIAR CARRITO
==================================
*/

unset($_SESSION['carrito']);

?>

<!DOCTYPE html>
<html lang="es">
<head>

<meta charset="UTF-8">

<title>Venta finalizada</title>

<link rel="stylesheet" href="../assets/css/finalizar.css">

</head>

<body>

<div class="box">

<h1>
✅ Venta finalizada
</h1>

<p>
Pedido #<?= $pedido_id ?>
</p>

<div class="total">

S/ <?= number_format($total,2) ?>

</div>

<p>
Método de pago:
<strong>
<?= strtoupper($metodo_pago) ?>
</strong>
</p>

<div class="detalle">

<?php foreach($carrito as $item): ?>

<div class="item">

<span>

<?= $item['nombre'] ?>

x<?= $item['cantidad'] ?>

</span>

<span>

S/ <?= number_format($item['subtotal'],2) ?>

</span>

</div>

<?php endforeach; ?>

</div>

<a href="index.php" class="btn">

Nueva venta

</a>

</div>

</body>
</html>