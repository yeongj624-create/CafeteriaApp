<?php
session_start();
include($_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php');

$pedido_id = $_SESSION['pedido_id'];

$res = $conexion->query("
SELECT d.id, p.nombre, d.precio, d.cantidad
FROM detalle_pedido d
JOIN productos p ON d.producto_id = p.id
WHERE pedido_id=$pedido_id
");

$total = 0;

while($r=$res->fetch_assoc()){
    $sub = $r['precio'] * $r['cantidad'];
    $total += $sub;

    echo "
    <div style='background:#ddd;margin:5px;padding:8px'>
        ".$r['nombre']." x".$r['cantidad']." - S/$sub
        <button onclick='eliminar(".$r['id'].")'>❌</button>
    </div>
    ";
}

echo "<h3>Total: S/ $total</h3>";
echo "<br><button onclick='finalizar()'>💰 Finalizar Pedido</button>";