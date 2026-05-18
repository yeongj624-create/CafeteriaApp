<?php
include($_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php');

$id = $_GET['id'];

$conexion->query("DELETE FROM detalle_pedido WHERE id=$id");