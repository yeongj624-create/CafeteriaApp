<?php
// modules/mesas/api_mesas.php
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';
header('Content-Type: application/json');

$salon_id = $_GET['salon_id'] ?? 1;

if ($salon_id === 'all') {
    $stmt = $pdo->query("
        SELECT m.*, s.nombre AS salon,
            p.id AS pedido_id,
            TIMESTAMPDIFF(MINUTE, m.tiempo_inicio, NOW()) AS minutos_ocupada,
            COALESCE(SUM(d.precio * d.cantidad), 0) AS monto_actual,
            COALESCE(SUM(d.precio * d.cantidad), 0) AS pedido_total,
            COUNT(d.id) AS num_items
        FROM mesas m
        JOIN salones s ON m.salon_id = s.id
        LEFT JOIN pedidos p ON m.id = p.mesa_id AND p.estado = 'abierto'
        LEFT JOIN detalle_pedido d ON p.id = d.pedido_id
        GROUP BY m.id
        ORDER BY s.id, m.nombre
    ");
} else {
    $salon_id = intval($salon_id);
    $stmt = $pdo->prepare("
        SELECT m.*, s.nombre AS salon,
            p.id AS pedido_id,
            TIMESTAMPDIFF(MINUTE, m.tiempo_inicio, NOW()) AS minutos_ocupada,
            COALESCE(SUM(d.precio * d.cantidad), 0) AS monto_actual,
            COALESCE(SUM(d.precio * d.cantidad), 0) AS pedido_total,
            COUNT(d.id) AS num_items
        FROM mesas m
        JOIN salones s ON m.salon_id = s.id
        LEFT JOIN pedidos p ON m.id = p.mesa_id AND p.estado = 'abierto'
        LEFT JOIN detalle_pedido d ON p.id = d.pedido_id
        WHERE m.salon_id = ?
        GROUP BY m.id
        ORDER BY m.nombre
    ");
    $stmt->execute([$salon_id]);
}

echo json_encode($stmt->fetchAll());
