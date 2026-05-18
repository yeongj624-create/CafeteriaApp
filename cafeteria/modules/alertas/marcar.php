<?php
// modules/alertas/marcar.php
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';
header('Content-Type: application/json');

$id = intval($_GET['id'] ?? 0);
if ($id) {
    $pdo->prepare("UPDATE alertas SET visto=1 WHERE id=?")->execute([$id]);
    echo json_encode(['ok' => true]);
} else {
    echo json_encode(['ok' => false]);
}
