<?php
include($_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php');

// 🔴 MESAS OCUPADAS MUCHO TIEMPO
$res = $conexion->query("
SELECT nombre, TIMESTAMPDIFF(MINUTE, tiempo_inicio, NOW()) as minutos
FROM mesas
WHERE estado='ocupado' AND tiempo_inicio IS NOT NULL
HAVING minutos >= 10
");

while($r=$res->fetch_assoc()){
    echo "<div class='alerta rojo'>
    ⏱ Mesa ".$r['nombre']." lleva ".$r['minutos']." min sin atención
    </div>";
}

// 🟠 MESAS POR PAGAR
$res2 = $conexion->query("
SELECT nombre, TIMESTAMPDIFF(MINUTE, tiempo_inicio, NOW()) as minutos
FROM mesas
WHERE estado='pagar' AND tiempo_inicio IS NOT NULL
HAVING minutos >= 5
");

while($r=$res2->fetch_assoc()){
    echo "<div class='alerta naranja'>
    💰 Mesa ".$r['nombre']." lleva ".$r['minutos']." min sin pagar
    </div>";
}

// 🔵 PEDIDOS GRANDES
$res3 = $conexion->query("
SELECT p.id, COUNT(d.id) as total, m.nombre
FROM pedidos p
JOIN detalle_pedido d ON p.id = d.pedido_id
JOIN mesas m ON p.mesa_id = m.id
GROUP BY p.id
HAVING total >= 5
");

while($r=$res3->fetch_assoc()){
    echo "<div class='alerta azul'>
    🍔 Pedido grande en mesa ".$r['nombre']." (".$r['total']." productos)
    </div>";
}