<?php
// modules/pedidos/api_productos.php
// Devuelve JSON con productos de una categoría

require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';
header('Content-Type: application/json');

$cat_id = intval($_GET['cat'] ?? 0);

$stmt = $pdo->prepare("
    SELECT
        p.id,
        p.nombre,
        p.descripcion,
        p.precio,
        p.tipo,
        COALESCE(c.recargo_llevar, 0) AS recargo_llevar
    FROM productos p
    JOIN categorias c ON p.categoria_id = c.id
    WHERE p.categoria_id = ?
    ORDER BY p.nombre
");
$stmt->execute([$cat_id]);
$productos = $stmt->fetchAll();

echo json_encode($productos);