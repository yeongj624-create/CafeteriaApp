<?php
// modules/pedidos/nuevo.php
session_start();
if (!isset($_SESSION['id'])) { header("Location: /cafeteria/auth/login.php"); exit; }
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';

$mesa_id = intval($_GET['mesa_id'] ?? 0);
if (!$mesa_id) { header("Location: /cafeteria/modules/mesas/index.php"); exit; }

// Verificar mesa
$stmt = $pdo->prepare("SELECT * FROM mesas WHERE id = ?");
$stmt->execute([$mesa_id]);
$mesa = $stmt->fetch();
if (!$mesa) { header("Location: /cafeteria/modules/mesas/index.php"); exit; }

// Obtener o crear pedido abierto
$stmt = $pdo->prepare("SELECT id FROM pedidos WHERE mesa_id = ? AND estado = 'abierto' LIMIT 1");
$stmt->execute([$mesa_id]);
$pedido_row = $stmt->fetch();

if ($pedido_row) {
    $pedido_id = $pedido_row['id'];
} else {
    $stmt = $pdo->prepare("INSERT INTO pedidos (mesa_id, usuario_id, tipo, estado) VALUES (?, ?, 'mesa', 'abierto')");
    $stmt->execute([$mesa_id, $_SESSION['id']]);
    $pedido_id = $pdo->lastInsertId();

    if ($mesa['estado'] === 'libre') {
        $pdo->prepare("UPDATE mesas SET estado='ocupado', tiempo_inicio=NOW(), atendida_por=? WHERE id=?")
            ->execute([$_SESSION['id'], $mesa_id]);
    }
}

// Categorías
$categorias = $pdo->query("SELECT * FROM categorias ORDER BY id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido — <?= htmlspecialchars($mesa['nombre']) ?></title>
    <link rel="stylesheet" href="/cafeteria/assets/css/style.css">
    <style>
        .cat-scroll {
            display: flex; gap: 6px; overflow-x: auto;
            padding-bottom: 4px; margin-bottom: 16px;
        }
        .cat-chip {
            padding: 8px 16px; border-radius: 20px;
            border: 1.5px solid #ddd; background: white;
            font-size: 13px; font-weight: 500; cursor: pointer;
            white-space: nowrap; color: #666;
        }
        .cat-chip.active { background: #3d1f0a; border-color: #3d1f0a; color: white; }
        .pedido-layout { display: grid; grid-template-columns: 1fr 320px; gap: 20px; align-items: start; }
        .carrito-sticky { position: sticky; top: 80px; }
        .carrito-box { border: 1px solid #ddd; border-radius: 12px; background: white; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .carrito-header { background: #3d1f0a; color: white; padding: 14px 16px; border-radius: 12px 12px 0 0; font-size: 16px; font-weight: 600; }
        .carrito-items { max-height: 320px; overflow-y: auto; }
        .carrito-total { padding: 14px 16px; border-top: 2px solid #eee; display: flex; justify-content: space-between; align-items: center; }
        .llevar-toggle { display: flex; align-items: center; gap: 8px; font-size: 13px; cursor: pointer; margin-bottom: 12px; padding: 8px 12px; background: #fdf6ee; border-radius: 8px; border: 1px solid #e8d9c4; }
        .productos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 10px; }
        .producto-btn { background: white; border: 1px solid #eee; border-radius: 10px; padding: 12px; cursor: pointer; text-align: left; transition: all .15s; }
        .producto-btn:hover { border-color: #3d1f0a; box-shadow: 0 2px 8px rgba(61,31,10,.1); }
        .producto-nombre { font-size: 13px; font-weight: 600; margin-bottom: 4px; }
        .producto-precio { font-size: 15px; font-weight: 700; color: #2d7a22; }
        .carrito-item { display: flex; align-items: center; gap: 8px; padding: 8px 14px; border-bottom: 1px solid #f5f5f5; }
        .qty-control { display: flex; align-items: center; gap: 6px; }
        .qty-btn { width: 24px; height: 24px; border-radius: 50%; border: 1px solid #ddd; background: white; cursor: pointer; font-size: 14px; display: flex; align-items: center; justify-content: center; }
        .qty-num { font-weight: 600; min-width: 20px; text-align: center; }
        .carrito-item-precio { font-size: 13px; font-weight: 600; color: #3d1f0a; white-space: nowrap; }
        .btn { padding: 10px 18px; border-radius: 8px; border: none; cursor: pointer; font-size: 14px; font-weight: 600; text-decoration: none; display: inline-block; }
        .btn-primary { background: #3d1f0a; color: white; }
        .btn-primary:disabled { opacity: .5; cursor: not-allowed; }
        .btn-outline { border: 1.5px solid #ddd; background: white; color: #555; }
        .btn-block { width: 100%; text-align: center; }
        @media(max-width:700px){ .pedido-layout{ grid-template-columns: 1fr; } }
    </style>
</head>
<body style="background:#f8f5f1;font-family:Arial,sans-serif;">

<!-- Navbar simple -->
<div style="background:#3d1f0a;color:white;padding:12px 20px;display:flex;align-items:center;gap:12px;position:sticky;top:0;z-index:100;">
    <a href="/cafeteria/modules/mesas/detalle.php?id=<?= $mesa_id ?>" style="color:white;text-decoration:none;font-size:18px;">←</a>
    <span style="font-weight:600;">Mesa <?= htmlspecialchars($mesa['nombre']) ?> — Nuevo pedido</span>
    <span style="margin-left:auto;background:#fff3;padding:4px 10px;border-radius:20px;font-size:13px;">Pedido #<?= $pedido_id ?></span>
</div>

<div style="max-width:1100px;margin:20px auto;padding:0 16px;">
    <div class="pedido-layout">

        <!-- PRODUCTOS -->
        <div>
            <label class="llevar-toggle">
                <input type="checkbox" id="toggle-llevar">
                🥡 Para llevar <small style="color:#999;">(puede aplicar recargo)</small>
            </label>

            <div class="cat-scroll">
                <?php foreach ($categorias as $i => $c): ?>
                    <button class="cat-chip <?= $i === 0 ? 'active' : '' ?>"
                            onclick="cargarProductos(<?= $c['id'] ?>, this)"
                            data-cat="<?= $c['id'] ?>">
                        <?= htmlspecialchars($c['icono']) ?> <?= htmlspecialchars($c['nombre']) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="productos-grid" id="productos-grid">
                <div style="padding:30px;color:#999;">Cargando...</div>
            </div>
        </div>

        <!-- CARRITO -->
        <div class="carrito-sticky">
            <div class="carrito-box">
                <div class="carrito-header">🧾 Pedido actual</div>
                <div class="carrito-items" id="carrito-items">
                    <div style="text-align:center;padding:20px;color:#999;font-size:13px;">Agrega productos desde la carta</div>
                </div>
                <div class="carrito-total">
                    <span style="font-size:14px;color:#999;">Total</span>
                    <span style="font-size:22px;font-weight:700;" id="total-display">S/ 0.00</span>
                </div>
                <div style="padding:12px 16px;display:flex;flex-direction:column;gap:8px;">
                    <button onclick="guardarPedido()" class="btn btn-primary btn-block" id="btn-guardar" disabled>
                        Guardar pedido
                    </button>
                    <a href="/cafeteria/modules/mesas/detalle.php?id=<?= $mesa_id ?>" class="btn btn-outline btn-block">
                        Cancelar
                    </a>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
const PEDIDO_ID = <?= $pedido_id ?>;
const MESA_ID   = <?= $mesa_id ?>;
let carrito = [];

document.addEventListener('DOMContentLoaded', () => {
    const primera = document.querySelector('.cat-chip');
    if (primera) cargarProductos(primera.dataset.cat, primera);
});

function cargarProductos(catId, btn) {
    document.querySelectorAll('.cat-chip').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    const grid = document.getElementById('productos-grid');
    grid.innerHTML = '<div style="padding:30px;color:#999;">Cargando...</div>';

    fetch('/cafeteria/modules/pedidos/api_productos.php?cat=' + catId)
        .then(r => r.json())
        .then(productos => {
            if (!productos.length) {
                grid.innerHTML = '<div style="padding:20px;color:#999;">Sin productos en esta categoría</div>';
                return;
            }
            grid.innerHTML = productos.map(p => `
                <button class="producto-btn" onclick="agregarProducto(${p.id}, '${esc(p.nombre)}', ${p.precio}, ${p.recargo_llevar})">
                    <div class="producto-nombre">${p.nombre}</div>
                    <div class="producto-precio">S/ ${parseFloat(p.precio).toFixed(2)}</div>
                    ${p.recargo_llevar > 0 ? `<div style="font-size:11px;color:#888;">+S/${p.recargo_llevar} llevar</div>` : ''}
                </button>
            `).join('');
        });
}

function agregarProducto(id, nombre, precio, recargo) {
    const esLlevar = document.getElementById('toggle-llevar').checked;
    const precioFinal = parseFloat(precio) + (esLlevar ? parseFloat(recargo) : 0);
    const clave = id + '_' + (esLlevar ? 'L' : 'A');
    const existe = carrito.find(i => i.clave === clave);
    if (existe) { existe.cantidad++; }
    else { carrito.push({ clave, id, nombre, precio: precioFinal, cantidad: 1, es_llevar: esLlevar ? 1 : 0, observacion: '' }); }
    renderCarrito();
}

function cambiarCantidad(clave, delta) {
    const idx = carrito.findIndex(i => i.clave === clave);
    if (idx === -1) return;
    carrito[idx].cantidad += delta;
    if (carrito[idx].cantidad <= 0) carrito.splice(idx, 1);
    renderCarrito();
}

function renderCarrito() {
    const container = document.getElementById('carrito-items');
    const btn = document.getElementById('btn-guardar');
    if (!carrito.length) {
        container.innerHTML = '<div style="text-align:center;padding:20px;color:#999;font-size:13px;">Agrega productos desde la carta</div>';
        document.getElementById('total-display').textContent = 'S/ 0.00';
        btn.disabled = true;
        return;
    }
    let total = 0;
    container.innerHTML = carrito.map(item => {
        const sub = item.precio * item.cantidad;
        total += sub;
        return `
        <div class="carrito-item">
            <div style="flex:1;">
                <div style="font-size:13px;font-weight:600;">${item.nombre}${item.es_llevar ? ' 🥡' : ''}</div>
                <div style="font-size:12px;color:#999;">S/ ${item.precio.toFixed(2)} c/u</div>
            </div>
            <div class="qty-control">
                <button class="qty-btn" onclick="cambiarCantidad('${item.clave}', -1)">−</button>
                <span class="qty-num">${item.cantidad}</span>
                <button class="qty-btn" onclick="cambiarCantidad('${item.clave}', 1)">+</button>
            </div>
            <div class="carrito-item-precio">S/ ${sub.toFixed(2)}</div>
        </div>`;
    }).join('');
    document.getElementById('total-display').textContent = 'S/ ' + total.toFixed(2);
    btn.disabled = false;
}

function guardarPedido() {
    const btn = document.getElementById('btn-guardar');
    btn.disabled = true; btn.textContent = 'Guardando...';
    fetch('/cafeteria/modules/pedidos/guardar_pedido.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ pedido_id: PEDIDO_ID, mesa_id: MESA_ID, carrito })
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) { window.location.href = '/cafeteria/modules/mesas/detalle.php?id=' + MESA_ID; }
        else { alert('Error: ' + (data.error || 'Intenta de nuevo')); btn.disabled = false; btn.textContent = 'Guardar pedido'; }
    });
}

function esc(s) { return String(s).replace(/'/g, "\\'"); }
</script>
</body>
</html>
