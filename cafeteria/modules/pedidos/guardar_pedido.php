<?php
// modules/pedidos/guardar_pedido.php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$data    = json_decode(file_get_contents('php://input'), true);
$pedido_id = intval($data['pedido_id'] ?? 0);
$mesa_id   = intval($data['mesa_id']   ?? 0);
$carrito   = $data['carrito']          ?? [];

if (!$pedido_id || !$mesa_id || empty($carrito)) {
    echo json_encode(['ok' => false, 'error' => 'Datos inválidos']);
    exit;
}

// Verificar pedido abierto
$check = $pdo->prepare("SELECT id FROM pedidos WHERE id = ? AND mesa_id = ? AND estado = 'abierto'");
$check->execute([$pedido_id, $mesa_id]);
if (!$check->fetch()) {
    echo json_encode(['ok' => false, 'error' => 'Pedido no encontrado']);
    exit;
}

$total = 0;
$stmt  = $pdo->prepare("
    INSERT INTO detalle_pedido (pedido_id, producto_id, nombre_manual, precio, cantidad, subtotal, es_llevar, observacion)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");

foreach ($carrito as $item) {
    $prod_id   = intval($item['id']);
    $cantidad  = max(1, intval($item['cantidad']));
    $precio    = floatval($item['precio']);
    $llevar    = intval($item['es_llevar'] ?? 0);
    $obs       = $item['observacion'] ?? '';
    $subtotal  = $precio * $cantidad;
    $total    += $subtotal;

    // Obtener nombre del producto para nombre_manual
    $np = $pdo->prepare("SELECT nombre FROM productos WHERE id = ?");
    $np->execute([$prod_id]);
    $prod = $np->fetch();
    $nombre = $prod ? $prod['nombre'] : 'Producto';
    if ($llevar) $nombre .= ' (llevar)';

    $stmt->execute([$pedido_id, $prod_id, $nombre, $precio, $cantidad, $subtotal, $llevar, $obs]);
}

// Actualizar total del pedido
$pdo->prepare("UPDATE pedidos SET total = total + ? WHERE id = ?")->execute([$total, $pedido_id]);

// Asegurar mesa como ocupada
$pdo->prepare("
    UPDATE mesas
    SET estado = 'ocupado', tiempo_inicio = COALESCE(tiempo_inicio, NOW())
    WHERE id = ? AND estado = 'libre'
")->execute([$mesa_id]);

echo json_encode(['ok' => true]);
