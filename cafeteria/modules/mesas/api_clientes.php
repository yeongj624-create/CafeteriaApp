<?php
// modules/mesas/api_clientes.php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$accion = $data['accion'] ?? '';

if ($accion === 'agregar') {
    $mesa_id = intval($data['mesa_id']);
    $nombre  = trim($data['nombre'] ?? 'Cliente');
    $color   = $data['color'] ?? '#3498db';

    // Buscar pedido abierto en esa mesa
    $stmt = $pdo->prepare("SELECT id FROM pedidos WHERE mesa_id=? AND estado='abierto' LIMIT 1");
    $stmt->execute([$mesa_id]);
    $pedido = $stmt->fetch();

    if (!$pedido) {
        // Crear pedido si no existe
        $pdo->prepare("INSERT INTO pedidos (mesa_id, usuario_id, tipo, estado) VALUES (?,?,'mesa','abierto')")
            ->execute([$mesa_id, $_SESSION['id']]);
        $pedido_id = $pdo->lastInsertId();
        $pdo->prepare("UPDATE mesas SET estado='ocupado', tiempo_inicio=COALESCE(tiempo_inicio,NOW()), atendida_por=? WHERE id=?")
            ->execute([$_SESSION['id'], $mesa_id]);
    } else {
        $pedido_id = $pedido['id'];
    }

    $pdo->prepare("INSERT INTO clientes_mesa (pedido_id, mesa_id, nombre, color) VALUES (?,?,?,?)")
        ->execute([$pedido_id, $mesa_id, $nombre, $color]);

    echo json_encode(['ok' => true]);

} elseif ($accion === 'mover') {
    $cliente_id   = intval($data['cliente_id']);
    $mesa_destino = intval($data['mesa_destino']);
    $usuario_id   = intval($data['usuario_id'] ?? $_SESSION['id']);

    // Obtener datos del cliente
    $stmt = $pdo->prepare("SELECT * FROM clientes_mesa WHERE id=?");
    $stmt->execute([$cliente_id]);
    $cliente = $stmt->fetch();

    if (!$cliente) {
        echo json_encode(['ok' => false, 'error' => 'Cliente no encontrado']);
        exit;
    }

    $mesa_origen = $cliente['mesa_id'];

    // Registrar movimiento en historial
    $pdo->prepare("INSERT INTO movimientos_cliente (cliente_id, mesa_origen_id, mesa_destino_id, usuario_id) VALUES (?,?,?,?)")
        ->execute([$cliente_id, $mesa_origen, $mesa_destino, $usuario_id]);

    // Actualizar mesa del cliente
    $pdo->prepare("UPDATE clientes_mesa SET mesa_id=? WHERE id=?")
        ->execute([$mesa_destino, $cliente_id]);

    // Buscar o crear pedido en mesa destino
    $stmt = $pdo->prepare("SELECT id FROM pedidos WHERE mesa_id=? AND estado='abierto' LIMIT 1");
    $stmt->execute([$mesa_destino]);
    $ped_dest = $stmt->fetch();

    if (!$ped_dest) {
        $pdo->prepare("INSERT INTO pedidos (mesa_id, usuario_id, tipo, estado) VALUES (?,?,'mesa','abierto')")
            ->execute([$mesa_destino, $usuario_id]);
        $pdo->prepare("UPDATE mesas SET estado='ocupado', tiempo_inicio=COALESCE(tiempo_inicio,NOW()) WHERE id=?")
            ->execute([$mesa_destino]);
    }

    // Actualizar pedido_id del cliente al nuevo pedido
    $stmt = $pdo->prepare("SELECT id FROM pedidos WHERE mesa_id=? AND estado='abierto' LIMIT 1");
    $stmt->execute([$mesa_destino]);
    $nuevo_pedido = $stmt->fetch();
    if ($nuevo_pedido) {
        $pdo->prepare("UPDATE clientes_mesa SET pedido_id=? WHERE id=?")
            ->execute([$nuevo_pedido['id'], $cliente_id]);
    }

    echo json_encode(['ok' => true]);

} elseif ($accion === 'eliminar') {
    $cliente_id = intval($data['cliente_id']);
    $pdo->prepare("UPDATE clientes_mesa SET activo=0 WHERE id=?")->execute([$cliente_id]);
    echo json_encode(['ok' => true]);

} else {
    echo json_encode(['ok' => false, 'error' => 'Acción no válida']);
}
