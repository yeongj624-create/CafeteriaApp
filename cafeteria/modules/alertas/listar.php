<?php
// modules/alertas/listar.php
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';
header('Content-Type: application/json');

$stmt = $pdo->query("
    SELECT a.*, m.nombre AS mesa_nombre,
        TIMESTAMPDIFF(MINUTE, a.fecha, NOW()) AS hace_minutos
    FROM alertas a
    JOIN mesas m ON a.mesa_id = m.id
    WHERE a.visto = 0
    ORDER BY a.fecha DESC
");

echo json_encode($stmt->fetchAll());
