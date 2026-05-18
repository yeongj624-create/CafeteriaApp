<?php

require_once "../config/conexion.php";

$texto = $_GET['texto'] ?? '';

$sql = "SELECT * FROM productos
WHERE nombre LIKE ?";

$stmt = $pdo->prepare($sql);

$stmt->execute(["%$texto%"]);

while($p = $stmt->fetch(PDO::FETCH_ASSOC)){

?>

<div class="producto">

<h3>
<?= $p['nombre'] ?>
</h3>

<p>
S/<?= number_format($p['precio'],2) ?>
</p>

<form action="agregar.php" method="POST">

<input type="hidden"
name="id"
value="<?= $p['id'] ?>">

<input type="number"
name="cantidad"
value="1"
min="1"
style="
width:60px;
padding:8px;
margin-bottom:10px;
">

<br>

<select name="empaque">

<option value="0">
Sin recargo
</option>

<option value="0.50">
Empaque S/0.50
</option>

<option value="1">
Empaque S/1.00
</option>

</select>

<br><br>

<input type="text"
name="obs"
placeholder="Observación"
style="
width:90%;
padding:8px;
">

<br><br>

<button style="
padding:10px 15px;
background:#00b894;
color:white;
border:none;
border-radius:10px;
cursor:pointer;
">

Agregar

</button>

</form>

</div>

<?php
}
?>