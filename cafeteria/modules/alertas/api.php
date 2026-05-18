<?php
include($_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php');

$res = $conexion->query("
SELECT * FROM alertas 
WHERE visto = 0
ORDER BY fecha DESC
");

$alertas = [];

while($a = $res->fetch_assoc()){
    $alertas[] = $a;
}

echo json_encode($alertas);