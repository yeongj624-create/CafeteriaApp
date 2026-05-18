<?php
// modules/alertas/verificar.php — PDO
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';
header('Content-Type: application/json');

$nuevas = 0;

function insertarAlerta($pdo, $mesa_id, $tipo, $mensaje) {
    global $nuevas;
    // No duplicar alertas activas del mismo tipo
    $check = $pdo->prepare("SELECT id FROM alertas WHERE mesa_id=? AND tipo=? AND visto=0");
    $check->execute([$mesa_id, $tipo]);
    if (!$check->fetch()) {
        $pdo->prepare("INSERT INTO alertas (mesa_id, tipo, mensaje) VALUES (?,?,?)")
            ->execute([$mesa_id, $tipo, $mensaje]);
        $nuevas++;
    }
}

// 1. Mesas ocupadas > 20 min sin pedido abierto
$stmt = $pdo->query("
    SELECT m.id, m.nombre,
           TIMESTAMPDIFF(MINUTE, m.tiempo_inicio, NOW()) AS minutos
    FROM mesas m
    LEFT JOIN pedidos p ON m.id = p.mesa_id AND p.estado = 'abierto'
    WHERE m.estado = 'ocupado' AND m.tiempo_inicio IS NOT NULL
    AND p.id IS NULL
    HAVING minutos >= 20
");
foreach ($stmt->fetchAll() as $r) {
    insertarAlerta($pdo, $r['id'], 'sin_atencion',
        "Mesa {$r['nombre']}: {$r['minutos']} min sin pedido registrado");
}

// 2. Mesas en estado 'pagar' > 10 min
$stmt = $pdo->query("
    SELECT id, nombre, TIMESTAMPDIFF(MINUTE, tiempo_inicio, NOW()) AS minutos
    FROM mesas WHERE estado='pagar' AND tiempo_inicio IS NOT NULL
    HAVING minutos >= 10
");
foreach ($stmt->fetchAll() as $r) {
    insertarAlerta($pdo, $r['id'], 'pago_pendiente',
        "Mesa {$r['nombre']}: {$r['minutos']} min esperando cobro");
}

// 3. Mesas ocupadas > 90 min
$stmt = $pdo->query("
    SELECT id, nombre, TIMESTAMPDIFF(MINUTE, tiempo_inicio, NOW()) AS minutos
    FROM mesas WHERE estado='ocupado' AND tiempo_inicio IS NOT NULL
    HAVING minutos >= 90
");
foreach ($stmt->fetchAll() as $r) {
    insertarAlerta($pdo, $r['id'], 'tiempo_excedido',
        "Mesa {$r['nombre']}: más de {$r['minutos']} min ocupada — verificar");
}

// Marcar mesas con alertas activas
$pdo->query("
    UPDATE mesas SET estado='alerta'
    WHERE id IN (SELECT DISTINCT mesa_id FROM alertas WHERE visto=0)
    AND estado IN ('ocupado','pagar')
");

echo json_encode(['ok' => true, 'nuevas' => $nuevas]);
