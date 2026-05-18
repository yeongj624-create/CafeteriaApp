<?php
// modules/mesas/mapa.php — Mapa interactivo + predictor de fuga
session_start();
if (!isset($_SESSION['id'])) { header("Location: /cafeteria/auth/login.php"); exit; }
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';

// Cargar todas las mesas con estado actual y pedido activo
$stmt = $pdo->query("
    SELECT m.*, s.nombre AS salon,
        p.id AS pedido_id,
        p.total AS pedido_total,
        p.fecha AS pedido_fecha,
        TIMESTAMPDIFF(MINUTE, m.tiempo_inicio, NOW()) AS minutos_ocupada,
        COALESCE(SUM(d.precio * d.cantidad), 0) AS monto_actual,
        COUNT(d.id) AS num_items
    FROM mesas m
    JOIN salones s ON m.salon_id = s.id
    LEFT JOIN pedidos p ON m.id = p.mesa_id AND p.estado = 'abierto'
    LEFT JOIN detalle_pedido d ON p.id = d.pedido_id
    GROUP BY m.id
    ORDER BY s.id, m.nombre
");
$mesas_raw = $stmt->fetchAll();

// Clientes activos en mesas
$clientes_stmt = $pdo->query("
    SELECT c.*, m.nombre AS mesa_nombre, s.nombre AS salon
    FROM clientes_mesa c
    JOIN mesas m ON c.mesa_id = m.id
    JOIN salones s ON m.salon_id = s.id
    WHERE c.activo = 1
    ORDER BY c.fecha_entrada
");
$clientes = $clientes_stmt->fetchAll();

// Historial reciente de movimientos
$historial_stmt = $pdo->query("
    SELECT mv.*, 
        c.nombre AS cliente_nombre, c.color,
        mo.nombre AS mesa_origen, md.nombre AS mesa_destino,
        u.nombre AS mesera,
        TIMESTAMPDIFF(MINUTE, mv.fecha, NOW()) AS hace_minutos
    FROM movimientos_cliente mv
    JOIN clientes_mesa c ON mv.cliente_id = c.id
    JOIN mesas mo ON mv.mesa_origen_id = mo.id
    JOIN mesas md ON mv.mesa_destino_id = md.id
    JOIN usuarios u ON mv.usuario_id = u.id
    ORDER BY mv.fecha DESC LIMIT 15
");
$historial = $historial_stmt->fetchAll();

// Agrupar mesas por salón
$salones = [];
foreach ($mesas_raw as $m) {
    $salones[$m['salon']][] = $m;
}

// Calcular riesgo de fuga por mesa
function calcularRiesgo($mesa) {
    if ($mesa['estado'] === 'libre') return 0;
    $min = intval($mesa['minutos_ocupada']);
    $monto = floatval($mesa['monto_actual']);
    $items = intval($mesa['num_items']);
    $riesgo = 0;
    if ($mesa['estado'] === 'pagar') $riesgo += 50;
    if ($min > 90) $riesgo += 30;
    elseif ($min > 60) $riesgo += 15;
    elseif ($min > 30) $riesgo += 5;
    if ($monto > 0 && $items === 0) $riesgo += 20; // pedido sin items = raro
    if ($min > 45 && $mesa['estado'] === 'ocupado' && $items === 0) $riesgo += 25;
    return min($riesgo, 100);
}

$mesas_json = json_encode($mesas_raw);
$clientes_json = json_encode($clientes);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mapa — La Crema</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0;}
        body{background:#1a0f07;font-family:Arial,sans-serif;color:#fff;min-height:100vh;}

        .nav{background:#2d1508;padding:12px 20px;display:flex;align-items:center;gap:16px;border-bottom:1px solid #4a2510;}
        .nav-title{font-size:18px;font-weight:700;color:#f5c842;}
        .nav a{color:#ccc;text-decoration:none;font-size:13px;}
        .nav a:hover{color:white;}
        .nav-right{margin-left:auto;display:flex;align-items:center;gap:12px;}

        .layout{display:grid;grid-template-columns:1fr 300px;height:calc(100vh - 52px);}

        /* MAPA */
        .mapa-area{overflow-y:auto;padding:20px;}
        .salon-section{margin-bottom:28px;}
        .salon-titulo{font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#f5c842;margin-bottom:12px;padding-bottom:6px;border-bottom:1px solid #4a2510;}
        .mesas-grid{display:flex;flex-wrap:wrap;gap:10px;}

        .mesa-card{
            width:110px;height:100px;border-radius:12px;
            display:flex;flex-direction:column;align-items:center;justify-content:center;
            cursor:pointer;border:2px solid transparent;
            transition:all .2s;position:relative;user-select:none;
        }
        .mesa-card:hover{transform:scale(1.05);}
        .mesa-card.libre   {background:#1a3a1a;border-color:#27ae60;}
        .mesa-card.ocupado {background:#3a2a0a;border-color:#e67e22;}
        .mesa-card.pagar   {background:#3a0a0a;border-color:#e74c3c;}
        .mesa-card.alerta  {background:#2a0a3a;border-color:#8e44ad;}
        .mesa-card.drag-over{border-color:#f5c842 !important;background:#3a3000 !important;box-shadow:0 0 20px #f5c84255;}

        .mesa-nombre{font-size:14px;font-weight:700;}
        .mesa-cap{font-size:10px;color:#aaa;margin-top:2px;}
        .mesa-tiempo{font-size:11px;font-weight:600;margin-top:4px;}
        .mesa-monto{font-size:12px;font-weight:700;color:#f5c842;margin-top:2px;}

        /* Indicador de riesgo */
        .riesgo-bar{
            position:absolute;bottom:0;left:0;right:0;height:4px;
            border-radius:0 0 10px 10px;
        }
        .riesgo-bajo  {background:linear-gradient(90deg,#27ae60,#2ecc71);}
        .riesgo-medio {background:linear-gradient(90deg,#e67e22,#f39c12);}
        .riesgo-alto  {background:linear-gradient(90deg,#e74c3c,#c0392b);}

        /* Clientes en mesa */
        .clientes-en-mesa{
            position:absolute;top:-8px;right:-8px;
            display:flex;gap:2px;
        }
        .cliente-dot{
            width:18px;height:18px;border-radius:50%;
            border:2px solid #1a0f07;
            display:flex;align-items:center;justify-content:center;
            font-size:9px;font-weight:700;cursor:grab;
            transition:transform .15s;
        }
        .cliente-dot:hover{transform:scale(1.3);}
        .cliente-dot.dragging{opacity:.5;}

        /* PANEL DERECHO */
        .panel{background:#2d1508;border-left:1px solid #4a2510;display:flex;flex-direction:column;overflow:hidden;}
        .panel-tabs{display:flex;border-bottom:1px solid #4a2510;}
        .panel-tab{flex:1;padding:10px;text-align:center;font-size:12px;font-weight:600;cursor:pointer;color:#aaa;border:none;background:none;}
        .panel-tab.active{color:#f5c842;border-bottom:2px solid #f5c842;}
        .panel-content{flex:1;overflow-y:auto;padding:14px;}

        /* Alertas panel */
        .alerta-item{background:#1a0f07;border-radius:8px;padding:10px;margin-bottom:8px;border-left:3px solid;}
        .alerta-item.rojo   {border-color:#e74c3c;}
        .alerta-item.naranja{border-color:#e67e22;}
        .alerta-item.purpura{border-color:#8e44ad;}
        .alerta-titulo{font-size:12px;font-weight:700;margin-bottom:2px;}
        .alerta-desc{font-size:11px;color:#aaa;}

        /* Historial */
        .mov-item{background:#1a0f07;border-radius:8px;padding:8px 10px;margin-bottom:6px;font-size:12px;}
        .mov-cliente{font-weight:700;}
        .mov-ruta{color:#aaa;font-size:11px;margin-top:2px;}

        /* Leyenda */
        .leyenda{display:flex;gap:10px;flex-wrap:wrap;padding:10px 20px;background:#2d1508;border-top:1px solid #4a2510;font-size:11px;}
        .ley-item{display:flex;align-items:center;gap:5px;}
        .ley-dot{width:10px;height:10px;border-radius:50%;}

        /* Modal mover cliente */
        .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:500;align-items:center;justify-content:center;}
        .modal-overlay.open{display:flex;}
        .modal{background:#2d1508;border:1px solid #4a2510;border-radius:16px;padding:24px;width:90%;max-width:400px;}
        .modal h3{font-size:16px;font-weight:700;margin-bottom:16px;color:#f5c842;}
        .btn{padding:8px 16px;border-radius:8px;border:none;cursor:pointer;font-size:13px;font-weight:600;}
        .btn-gold{background:#f5c842;color:#1a0f07;}
        .btn-outline{border:1px solid #4a2510;background:transparent;color:#ccc;}
        select,input{background:#1a0f07;border:1px solid #4a2510;color:white;padding:8px 12px;border-radius:8px;width:100%;margin-bottom:12px;font-size:13px;}

        /* Pulso alerta */
        @keyframes pulso{0%,100%{opacity:1}50%{opacity:.4}}
        .pulso{animation:pulso 1s infinite;}

        /* Badge alertas */
        .badge-alerta{background:#e74c3c;color:white;border-radius:10px;padding:1px 6px;font-size:10px;font-weight:700;}

        @media(max-width:700px){
            .layout{grid-template-columns:1fr;}
            .panel{display:none;}
        }
    </style>
</head>
<body>

<div class="nav">
    <span class="nav-title">☕ La Crema — Mapa</span>
    <a href="index.php">⊞ Vista grilla</a>
    <div class="nav-right">
        <span id="reloj" style="color:#f5c842;font-weight:700;"></span>
        <span id="badge-alertas" class="badge-alerta" style="display:none;">0</span>
        <a href="/cafeteria/dashboard/index.php">🏠</a>
        <a href="/cafeteria/auth/logout.php">Salir</a>
    </div>
</div>

<div class="layout">

    <!-- ═══ MAPA DE MESAS ═══ -->
    <div class="mapa-area" id="mapa">
        <?php foreach ($salones as $nombre_salon => $mesas): ?>
        <div class="salon-section">
            <div class="salon-titulo">📍 Salón <?= htmlspecialchars($nombre_salon) ?></div>
            <div class="mesas-grid">
                <?php foreach ($mesas as $m):
                    $riesgo = calcularRiesgo($m);
                    $riesgoClass = $riesgo >= 60 ? 'riesgo-alto' : ($riesgo >= 30 ? 'riesgo-medio' : 'riesgo-bajo');
                    $tiempo = '';
                    if ($m['minutos_ocupada'] !== null && $m['estado'] !== 'libre') {
                        $min = intval($m['minutos_ocupada']);
                        $tiempo = $min >= 60 ? floor($min/60).'h '.($min%60).'m' : $min.'m';
                    }
                    $clientes_mesa = array_filter($clientes, fn($c) => $c['mesa_id'] == $m['id']);
                ?>
                <div class="mesa-card <?= $m['estado'] ?>"
                     id="mesa-<?= $m['id'] ?>"
                     data-id="<?= $m['id'] ?>"
                     data-nombre="<?= htmlspecialchars($m['nombre']) ?>"
                     data-estado="<?= $m['estado'] ?>"
                     data-pedido="<?= $m['pedido_id'] ?? '' ?>"
                     onclick="clickMesa(<?= $m['id'] ?>, '<?= htmlspecialchars($m['nombre']) ?>', '<?= $m['estado'] ?>')"
                     ondragover="dragOver(event, <?= $m['id'] ?>)"
                     ondragleave="dragLeave(<?= $m['id'] ?>)"
                     ondrop="dropCliente(event, <?= $m['id'] ?>, '<?= htmlspecialchars($m['nombre']) ?>')">

                    <!-- Clientes asignados -->
                    <?php if ($clientes_mesa): ?>
                    <div class="clientes-en-mesa">
                        <?php foreach ($clientes_mesa as $c): ?>
                        <div class="cliente-dot"
                             style="background:<?= htmlspecialchars($c['color']) ?>"
                             title="<?= htmlspecialchars($c['nombre']) ?>"
                             draggable="true"
                             data-cliente-id="<?= $c['id'] ?>"
                             data-cliente-nombre="<?= htmlspecialchars($c['nombre']) ?>"
                             data-mesa-origen="<?= $m['id'] ?>"
                             onclick="event.stopPropagation(); seleccionarCliente(<?= $c['id'] ?>, '<?= htmlspecialchars($c['nombre']) ?>', <?= $m['id'] ?>)"
                             ondragstart="dragStartCliente(event, <?= $c['id'] ?>, '<?= htmlspecialchars($c['nombre']) ?>', <?= $m['id'] ?>)">
                            <?= strtoupper(substr($c['nombre'], 0, 1)) ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <div class="mesa-nombre"><?= htmlspecialchars($m['nombre']) ?></div>
                    <div class="mesa-cap">👤 <?= $m['capacidad'] ?></div>
                    <?php if ($tiempo): ?>
                        <div class="mesa-tiempo" style="color:<?= $m['estado']==='pagar'?'#e74c3c':'#e67e22' ?>"><?= $tiempo ?></div>
                    <?php endif; ?>
                    <?php if ($m['monto_actual'] > 0): ?>
                        <div class="mesa-monto">S/ <?= number_format($m['monto_actual'],2) ?></div>
                    <?php endif; ?>

                    <?php if ($m['estado'] !== 'libre' && $riesgo > 10): ?>
                        <div class="riesgo-bar <?= $riesgoClass ?>" title="Riesgo fuga: <?= $riesgo ?>%"></div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- ═══ PANEL DERECHO ═══ -->
    <div class="panel">
        <div class="panel-tabs">
            <button class="panel-tab active" onclick="cambiarTab('alertas', this)">🚨 Alertas <span id="cnt-alertas"></span></button>
            <button class="panel-tab" onclick="cambiarTab('historial', this)">🔀 Movimientos</button>
            <button class="panel-tab" onclick="cambiarTab('riesgo', this)">⚠️ Riesgo</button>
        </div>

        <!-- TAB ALERTAS -->
        <div class="panel-content" id="tab-alertas">
            <div id="alertas-container">
                <div style="color:#aaa;font-size:13px;text-align:center;padding:20px;">Verificando...</div>
            </div>
        </div>

        <!-- TAB HISTORIAL -->
        <div class="panel-content" id="tab-historial" style="display:none;">
            <?php if (!$historial): ?>
                <div style="color:#aaa;font-size:13px;text-align:center;padding:20px;">Sin movimientos registrados aún.</div>
            <?php else: ?>
                <?php foreach ($historial as $mv): ?>
                <div class="mov-item">
                    <div class="mov-cliente" style="color:<?= htmlspecialchars($mv['color']) ?>">
                        <?= htmlspecialchars($mv['cliente_nombre']) ?>
                    </div>
                    <div class="mov-ruta">
                        <?= htmlspecialchars($mv['mesa_origen']) ?> → <?= htmlspecialchars($mv['mesa_destino']) ?>
                    </div>
                    <div style="font-size:10px;color:#666;margin-top:2px;">
                        hace <?= $mv['hace_minutos'] ?>m · <?= htmlspecialchars($mv['mesera']) ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- TAB RIESGO -->
        <div class="panel-content" id="tab-riesgo" style="display:none;">
            <div id="riesgo-container"></div>
        </div>
    </div>

</div>

<!-- Leyenda -->
<div class="leyenda">
    <div class="ley-item"><div class="ley-dot" style="background:#27ae60"></div> Libre</div>
    <div class="ley-item"><div class="ley-dot" style="background:#e67e22"></div> Ocupada</div>
    <div class="ley-item"><div class="ley-dot" style="background:#e74c3c"></div> Por cobrar</div>
    <div class="ley-item"><div class="ley-dot" style="background:#8e44ad"></div> Alerta</div>
    <div class="ley-item" style="margin-left:10px;">
        <div style="width:30px;height:4px;background:linear-gradient(90deg,#27ae60,#2ecc71);border-radius:2px;"></div> Riesgo bajo
    </div>
    <div class="ley-item">
        <div style="width:30px;height:4px;background:linear-gradient(90deg,#e67e22,#f39c12);border-radius:2px;"></div> Riesgo medio
    </div>
    <div class="ley-item">
        <div style="width:30px;height:4px;background:linear-gradient(90deg,#e74c3c,#c0392b);border-radius:2px;"></div> Riesgo alto
    </div>
    <div style="margin-left:auto;font-size:11px;color:#666;">Arrastra los círculos de color para mover clientes entre mesas</div>
</div>

<!-- ═══ MODAL: CLICK MESA ═══ -->
<div class="modal-overlay" id="modal-mesa">
    <div class="modal">
        <h3 id="modal-mesa-titulo">Mesa</h3>
        <div id="modal-mesa-body"></div>
        <div style="display:flex;gap:8px;margin-top:16px;">
            <button class="btn btn-gold" id="modal-mesa-ir">Ver detalle →</button>
            <button class="btn btn-outline" onclick="cerrarModal('modal-mesa')">Cerrar</button>
        </div>
    </div>
</div>

<!-- ═══ MODAL: MOVER CLIENTE ═══ -->
<div class="modal-overlay" id="modal-mover-cliente">
    <div class="modal">
        <h3>🔀 Mover cliente</h3>
        <p style="color:#aaa;font-size:13px;margin-bottom:16px;">
            <span id="mv-nombre" style="color:#f5c842;font-weight:700;"></span> — ¿A qué mesa se mueve?
        </p>
        <select id="mv-mesa-destino">
            <option value="">Seleccionar mesa...</option>
            <?php foreach ($mesas_raw as $m): ?>
                <option value="<?= $m['id'] ?>" data-nombre="<?= htmlspecialchars($m['nombre']) ?>">
                    <?= htmlspecialchars($m['salon'] . ' — ' . $m['nombre']) ?> (<?= $m['estado'] ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <div style="display:flex;gap:8px;">
            <button class="btn btn-gold" onclick="confirmarMoverCliente()" style="flex:1;">Mover</button>
            <button class="btn btn-outline" onclick="cerrarModal('modal-mover-cliente')">Cancelar</button>
        </div>
    </div>
</div>

<!-- ═══ MODAL: AGREGAR CLIENTE ═══ -->
<div class="modal-overlay" id="modal-agregar-cliente">
    <div class="modal">
        <h3>👤 Registrar cliente en mesa <span id="ac-mesa-nombre" style="color:#f5c842;"></span></h3>
        <input type="text" id="ac-nombre" placeholder="Nombre del cliente (ej: Dr. García)">
        <div style="margin-bottom:12px;">
            <label style="font-size:12px;color:#aaa;display:block;margin-bottom:6px;">Color identificador:</label>
            <div style="display:flex;gap:8px;">
                <?php $colores = ['#3498db','#e74c3c','#27ae60','#f39c12','#8e44ad','#e67e22','#1abc9c','#e91e63']; ?>
                <?php foreach ($colores as $col): ?>
                    <div onclick="selColor('<?= $col ?>')"
                         style="width:28px;height:28px;border-radius:50%;background:<?= $col ?>;cursor:pointer;border:3px solid transparent;transition:border .15s;"
                         data-color="<?= $col ?>" class="color-opt"></div>
                <?php endforeach; ?>
            </div>
        </div>
        <div style="display:flex;gap:8px;">
            <button class="btn btn-gold" onclick="confirmarAgregarCliente()" style="flex:1;">+ Registrar</button>
            <button class="btn btn-outline" onclick="cerrarModal('modal-agregar-cliente')">Cancelar</button>
        </div>
    </div>
</div>

<audio id="sonido-alerta" preload="auto">
    <source src="data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAA..." type="audio/wav">
</audio>

<script>
const MESAS = <?= $mesas_json ?>;
let clienteSeleccionado = null;
let mesaOrigenDrag = null;
let colorSeleccionado = '#3498db';
let mesaClickActual = null;
let sonidoPermitido = false;

// ─── RELOJ ───
function actualizarReloj() {
    const now = new Date();
    document.getElementById('reloj').textContent =
        now.toLocaleTimeString('es-PE', {hour:'2-digit', minute:'2-digit', second:'2-digit'});
}
setInterval(actualizarReloj, 1000);
actualizarReloj();

// ─── TABS ───
function cambiarTab(tab, btn) {
    ['alertas','historial','riesgo'].forEach(t => {
        document.getElementById('tab-' + t).style.display = 'none';
    });
    document.querySelectorAll('.panel-tab').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + tab).style.display = 'block';
    btn.classList.add('active');
}

// ─── MODALES ───
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); });
});

// ─── CLICK MESA ───
function clickMesa(id, nombre, estado) {
    mesaClickActual = id;
    const mesa = MESAS.find(m => m.id == id);
    document.getElementById('modal-mesa-titulo').textContent = '🪑 Mesa ' + nombre;

    let html = `<div style="font-size:13px;color:#aaa;margin-bottom:12px;">Estado: <strong style="color:white">${estado}</strong></div>`;
    if (mesa) {
        if (mesa.monto_actual > 0) html += `<div style="font-size:14px;margin-bottom:8px;">💰 Cuenta: <strong style="color:#f5c842">S/ ${parseFloat(mesa.monto_actual).toFixed(2)}</strong></div>`;
        if (mesa.minutos_ocupada) html += `<div style="font-size:13px;color:#aaa;margin-bottom:12px;">⏱ Tiempo: ${mesa.minutos_ocupada} minutos</div>`;
    }
    html += `<button class="btn btn-outline" style="width:100%;margin-bottom:8px;" onclick="abrirAgregarCliente(${id}, '${nombre}')">👤 Registrar cliente aquí</button>`;

    document.getElementById('modal-mesa-body').innerHTML = html;
    document.getElementById('modal-mesa-ir').onclick = () => { window.location.href = 'detalle.php?id=' + id; };
    abrirModal('modal-mesa');
}

// ─── AGREGAR CLIENTE ───
function abrirAgregarCliente(mesa_id, mesa_nombre) {
    cerrarModal('modal-mesa');
    document.getElementById('ac-mesa-nombre').textContent = mesa_nombre;
    document.getElementById('ac-nombre').value = '';
    abrirModal('modal-agregar-cliente');
    mesaClickActual = mesa_id;
}

function selColor(color) {
    colorSeleccionado = color;
    document.querySelectorAll('.color-opt').forEach(el => {
        el.style.borderColor = el.dataset.color === color ? 'white' : 'transparent';
    });
}

function confirmarAgregarCliente() {
    const nombre = document.getElementById('ac-nombre').value.trim() || 'Cliente';
    fetch('api_clientes.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ accion: 'agregar', mesa_id: mesaClickActual, nombre, color: colorSeleccionado })
    })
    .then(r => r.json())
    .then(d => {
        if (d.ok) { cerrarModal('modal-agregar-cliente'); location.reload(); }
        else alert('Error: ' + d.error);
    });
}

// ─── DRAG & DROP CLIENTES ───
function dragStartCliente(e, clienteId, nombre, mesaOrigen) {
    clienteSeleccionado = { id: clienteId, nombre, mesaOrigen };
    e.dataTransfer.setData('text/plain', clienteId);
    e.target.classList.add('dragging');
    sonidoPermitido = true;
}

function dragOver(e, mesaId) {
    e.preventDefault();
    document.getElementById('mesa-' + mesaId)?.classList.add('drag-over');
}

function dragLeave(mesaId) {
    document.getElementById('mesa-' + mesaId)?.classList.remove('drag-over');
}

function dropCliente(e, mesaDestino, mesaNombre) {
    e.preventDefault();
    document.getElementById('mesa-' + mesaDestino)?.classList.remove('drag-over');
    if (!clienteSeleccionado || clienteSeleccionado.mesaOrigen === mesaDestino) return;

    if (confirm(`¿Mover ${clienteSeleccionado.nombre} a mesa ${mesaNombre}?`)) {
        moverCliente(clienteSeleccionado.id, mesaDestino);
    }
    clienteSeleccionado = null;
}

// ─── SELECCIONAR CLIENTE (click) ───
function seleccionarCliente(clienteId, nombre, mesaOrigen) {
    clienteSeleccionado = { id: clienteId, nombre, mesaOrigen };
    document.getElementById('mv-nombre').textContent = nombre;
    abrirModal('modal-mover-cliente');
}

function confirmarMoverCliente() {
    const destino = document.getElementById('mv-mesa-destino').value;
    if (!destino) { alert('Selecciona una mesa destino.'); return; }
    moverCliente(clienteSeleccionado.id, destino);
    cerrarModal('modal-mover-cliente');
}

function moverCliente(clienteId, mesaDestino) {
    fetch('api_clientes.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ accion: 'mover', cliente_id: clienteId, mesa_destino: mesaDestino, usuario_id: <?= $_SESSION['id'] ?> })
    })
    .then(r => r.json())
    .then(d => {
        if (d.ok) location.reload();
        else alert('Error: ' + d.error);
    });
}

// ─── ALERTAS EN TIEMPO REAL ───
let alertasSonadas = new Set();

function verificarAlertas() {
    fetch('/cafeteria/modules/alertas/verificar.php')
        .then(r => r.json())
        .then(data => {
            if (data.nuevas > 0) actualizarMapa();
        });

    fetch('/cafeteria/modules/alertas/listar.php')
        .then(r => r.json())
        .then(alertas => {
            const container = document.getElementById('alertas-container');
            const badge = document.getElementById('badge-alertas');

            if (!alertas.length) {
                container.innerHTML = '<div style="color:#aaa;font-size:13px;text-align:center;padding:20px;">✅ Sin alertas activas</div>';
                badge.style.display = 'none';
                return;
            }

            badge.textContent = alertas.length;
            badge.style.display = 'inline';

            // Sonar si hay nuevas alertas
            alertas.forEach(a => {
                if (!alertasSonadas.has(a.id)) {
                    alertasSonadas.add(a.id);
                    if (sonidoPermitido) reproducirAlerta();
                }
            });

            const iconos = {sin_atencion:'⏱', pago_pendiente:'💸', tiempo_excedido:'⚠️', fuga_riesgo:'🏃'};
            const colores = {sin_atencion:'naranja', pago_pendiente:'rojo', tiempo_excedido:'naranja', fuga_riesgo:'rojo'};

            container.innerHTML = alertas.map(a => `
                <div class="alerta-item ${colores[a.tipo] || 'naranja'}">
                    <div class="alerta-titulo">${iconos[a.tipo] || '🔔'} ${a.mesa_nombre}</div>
                    <div class="alerta-desc">${a.mensaje}</div>
                    <div style="font-size:10px;color:#555;margin-top:4px;">${a.hace_minutos}m atrás</div>
                    <button onclick="resolverAlerta(${a.id})" style="margin-top:6px;font-size:11px;background:#27ae60;color:white;border:none;border-radius:6px;padding:3px 8px;cursor:pointer;">✓ Resolver</button>
                </div>
            `).join('');
        });
}

function resolverAlerta(id) {
    fetch('/cafeteria/modules/alertas/marcar.php?id=' + id)
        .then(() => verificarAlertas());
}

// ─── PREDICTOR DE RIESGO ───
function actualizarRiesgo() {
    fetch('api_mesas.php?salon_id=all')
        .then(r => r.json())
        .then(mesas => {
            const enRiesgo = mesas
                .map(m => {
                    let r = 0;
                    if (m.estado === 'pagar') r += 50;
                    const min = parseInt(m.minutos_ocupada) || 0;
                    if (min > 90) r += 30;
                    else if (min > 60) r += 15;
                    else if (min > 30) r += 5;
                    if (min > 45 && m.estado === 'ocupado' && m.num_items == 0) r += 25;
                    return {...m, riesgo: Math.min(r, 100)};
                })
                .filter(m => m.riesgo > 20 && m.estado !== 'libre')
                .sort((a, b) => b.riesgo - a.riesgo);

            const container = document.getElementById('riesgo-container');
            if (!enRiesgo.length) {
                container.innerHTML = '<div style="color:#aaa;font-size:13px;text-align:center;padding:20px;">✅ Sin mesas en riesgo</div>';
                return;
            }

            container.innerHTML = enRiesgo.map(m => {
                const color = m.riesgo >= 60 ? '#e74c3c' : m.riesgo >= 30 ? '#e67e22' : '#f5c842';
                const min = parseInt(m.minutos_ocupada) || 0;
                return `
                <div style="background:#1a0f07;border-radius:8px;padding:10px;margin-bottom:8px;border-left:3px solid ${color};">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <span style="font-weight:700;">${m.nombre} <small style="color:#aaa;font-weight:400;">${m.salon}</small></span>
                        <span style="font-weight:700;color:${color}">${m.riesgo}%</span>
                    </div>
                    <div style="background:#333;border-radius:4px;height:6px;margin:6px 0;">
                        <div style="background:${color};width:${m.riesgo}%;height:6px;border-radius:4px;transition:width .5s;"></div>
                    </div>
                    <div style="font-size:11px;color:#aaa;">${min}min · S/ ${parseFloat(m.monto_actual||0).toFixed(2)} · ${m.estado}</div>
                    <a href="detalle.php?id=${m.id}" style="font-size:11px;color:#f5c842;text-decoration:none;">Ver mesa →</a>
                </div>`;
            }).join('');
        });
}

// ─── ACTUALIZAR MAPA ───
function actualizarMapa() {
    fetch('api_mesas.php?salon_id=all')
        .then(r => r.json())
        .then(mesas => {
            mesas.forEach(m => {
                const card = document.getElementById('mesa-' + m.id);
                if (!card) return;
                card.className = 'mesa-card ' + m.estado;
                card.dataset.estado = m.estado;
            });
        });
}

function reproducirAlerta() {
    // Vibración en móvil
    if (navigator.vibrate) navigator.vibrate([200, 100, 200]);
    // Beep sintético
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.frequency.value = 880;
        gain.gain.setValueAtTime(0.3, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.5);
        osc.start(ctx.currentTime);
        osc.stop(ctx.currentTime + 0.5);
    } catch(e) {}
}

// Habilitar sonido al primer toque
document.addEventListener('click', () => { sonidoPermitido = true; }, { once: true });

// ─── INIT ───
selColor('#3498db');
verificarAlertas();
actualizarRiesgo();
setInterval(verificarAlertas, 30000);
setInterval(actualizarRiesgo, 60000);
setInterval(actualizarMapa, 15000);
</script>
</body>
</html>
