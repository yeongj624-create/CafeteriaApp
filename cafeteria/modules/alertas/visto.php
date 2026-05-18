<?php
include($_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php');

$id = $_GET['id'];

$conexion->query("UPDATE alertas SET visto = 1 WHERE id = $id");