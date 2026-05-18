<?php
// modules/mesas/detalle.php — versión avanzada
session_start();
if (!isset($_SESSION['id'])) { header("Location: /cafeteria/auth/login.php"); exit; }
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header("Location: index.php"); exit; }

// Mesa + salón
$stmt = $pdo->prepare("SELECT m.*, s.nombre AS salon_nombre FROM mesas m JOIN salones s ON m.salon_id = s.id WHERE m.id = ?");
$stmt->execute([$id]);
$mesa = $stmt->fetch();
if (!$mesa) { header("Location: index.php"); exit; }

// Pedido abierto
$stmt = $pdo->prepare("SELECT p.*, u.nombre AS mesera_nombre FROM pedidos p JOIN usuarios u ON p.usuario_id = u.id WHERE p.mesa_id = ? AND p.estado = 'abierto' ORDER BY p.fecha DESC LIMIT 1");
$stmt->execute([$id]);
$pedido = $stmt->fetch();

// Detalle con comensales
$detalle = [];
if ($pedido) {
    $stmt = $pdo->prepare("
        SELECT d.*, prod.nombre AS producto_nombre, c.nombre AS comensal_nombre
        FROM detalle_pedido d
        JOIN productos prod ON d.producto_id = prod.id
        LEFT JOIN comensales c ON d.comensal_id = c.id
        WHERE d.pedido_id = ?
        ORDER BY d.comensal_id, d.id
    ");
    $stmt->execute([$pedido['id']]);
    $detalle = $stmt->fetchAll();
}

// Comensales del pedido
$comensales = [];
if ($pedido) {
    $stmt = $pdo->prepare("SELECT * FROM comensales WHERE pedido_id = ? ORDER BY id");
    $stmt->execute([$pedido['id']]);
    $comensales = $stmt->fetchAll();
}

// Mesas unidas a esta
$mesas_unidas = [];
$stmt = $pdo->prepare("
    SELECT mu.*, m.nombre as mesa_nombre, m.id as mesa_id
    FROM mesas_unidas mu
    JOIN mesas m ON mu.mesa_secundaria_id = m.id
    WHERE mu.mesa_principal_id = ? AND mu.activo = 1
");
$stmt->execute([$id]);
$mesas_unidas = $stmt->fetchAll();

// Todas las mesas para mover/unir
$todas_mesas = $pdo->prepare("SELECT m.id, m.nombre, m.estado, s.nombre as salon FROM mesas m JOIN salones s ON m.salon_id = s.id WHERE m.id != ? ORDER BY s.nombre, m.nombre");
$todas_mesas->execute([$id]);
$todas_mesas = $todas_mesas->fetchAll();

// ACCIONES POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // — Cambiar estado —
    if ($accion === 'cambiar_estado') {
        $estado = $_POST['estado'];
        if ($estado === 'ocupado') {
            $pdo->prepare("UPDATE mesas SET estado='ocupado', tiempo_inicio=NOW(), atendida_por=? WHERE id=?")->execute([$_SESSION['id'], $id]);
        } elseif ($estado === 'libre') {
            $pdo->prepare("UPDATE mesas SET estado='libre', tiempo_inicio=NULL, atendida_por=NULL WHERE id=?")->execute([$id]);
        } else {
            $pdo->prepare("UPDATE mesas SET estado=? WHERE id=?")->execute([$estado, $id]);
        }
        header("Location: detalle.php?id=$id"); exit;
    }

    // — Pagar todo —
    if ($accion === 'pagar') {
        if ($pedido) {
            $total = array_sum(array_map(fn($d) => $d['precio'] * $d['cantidad'], $detalle));
            $pdo->prepare("UPDATE pedidos SET estado='pagado', total=? WHERE id=?")->execute([$total, $pedido['id']]);
            $pdo->prepare("UPDATE mesas SET estado='libre', tiempo_inicio=NULL, atendida_por=NULL WHERE id=?")->execute([$id]);
            $pdo->prepare("UPDATE alertas SET visto=1 WHERE mesa_id=? AND visto=0")->execute([$id]);
            // Separar mesas unidas
            $pdo->prepare("UPDATE mesas_unidas SET activo=0 WHERE mesa_principal_id=?")->execute([$id]);
            header("Location: index.php?msg=pagado"); exit;
        }
    }

    // — Mover ítems a otra mesa —
    if ($accion === 'mover_items') {
        $mesa_destino = intval($_POST['mesa_destino']);
        $items_mover  = $_POST['items_mover'] ?? [];

        if ($mesa_destino && count($items_mover) > 0 && $pedido) {
            // Obtener o crear pedido en mesa destino
            $stmt = $pdo->prepare("SELECT id FROM pedidos WHERE mesa_id=? AND estado='abierto' LIMIT 1");
            $stmt->execute([$mesa_destino]);
            $ped_dest = $stmt->fetch();

            if ($ped_dest) {
                $pedido_dest_id = $ped_dest['id'];
            } else {
                $pdo->prepare("INSERT INTO pedidos (mesa_id, usuario_id, tipo, estado) VALUES (?,?,'mesa','abierto')")->execute([$mesa_destino, $_SESSION['id']]);
                $pedido_dest_id = $pdo->lastInsertId();
                $pdo->prepare("UPDATE mesas SET estado='ocupado', tiempo_inicio=COALESCE(tiempo_inicio,NOW()) WHERE id=?")->execute([$mesa_destino]);
            }

            // Mover los ítems seleccionados
            foreach ($items_mover as $item_id) {
                $item_id = intval($item_id);
                $pdo->prepare("UPDATE detalle_pedido SET pedido_id=?, origen_mesa_id=? WHERE id=? AND pedido_id=?")
                    ->execute([$pedido_dest_id, $id, $item_id, $pedido['id']]);
            }

            // Recalcular totales
            $tot_orig = $pdo->prepare("SELECT SUM(precio*cantidad) FROM detalle_pedido WHERE pedido_id=?");
            $tot_orig->execute([$pedido['id']]);
            $pdo->prepare("UPDATE pedidos SET total=? WHERE id=?")->execute([$tot_orig->fetchColumn(), $pedido['id']]);

            $tot_dest = $pdo->prepare("SELECT SUM(precio*cantidad) FROM detalle_pedido WHERE pedido_id=?");
            $tot_dest->execute([$pedido_dest_id]);
            $pdo->prepare("UPDATE pedidos SET total=? WHERE id=?")->execute([$tot_dest->fetchColumn(), $pedido_dest_id]);
        }
        header("Location: detalle.php?id=$id&msg=movido"); exit;
    }

    // — Unir mesa —
    if ($accion === 'unir_mesa') {
        $mesa_secundaria = intval($_POST['mesa_secundaria']);
        if ($mesa_secundaria && $pedido) {
            // Verificar que no esté ya unida
            $check = $pdo->prepare("SELECT id FROM mesas_unidas WHERE mesa_principal_id=? AND mesa_secundaria_id=? AND activo=1");
            $check->execute([$id, $mesa_secundaria]);
            if (!$check->fetch()) {
                $pdo->prepare("INSERT INTO mesas_unidas (mesa_principal_id, mesa_secundaria_id) VALUES (?,?)")->execute([$id, $mesa_secundaria]);

                // Mover pedido de la mesa secundaria a esta si existe
                $stmt = $pdo->prepare("SELECT id FROM pedidos WHERE mesa_id=? AND estado='abierto' LIMIT 1");
                $stmt->execute([$mesa_secundaria]);
                $ped_sec = $stmt->fetch();
                if ($ped_sec) {
                    $pdo->prepare("UPDATE detalle_pedido SET pedido_id=?, origen_mesa_id=? WHERE pedido_id=?")
                        ->execute([$pedido['id'], $mesa_secundaria, $ped_sec['id']]);
                    $pdo->prepare("UPDATE pedidos SET estado='cancelado' WHERE id=?")->execute([$ped_sec['id']]);
                }
                $pdo->prepare("UPDATE mesas SET estado='ocupado' WHERE id=?")->execute([$mesa_secundaria]);
            }
        }
        header("Location: detalle.php?id=$id&msg=unida"); exit;
    }

    // — Separar mesa unida —
    if ($accion === 'separar_mesa') {
        $union_id = intval($_POST['union_id']);
        $pdo->prepare("UPDATE mesas_unidas SET activo=0 WHERE id=?")->execute([$union_id]);
        header("Location: detalle.php?id=$id"); exit;
    }

    // — Agregar comensal —
    if ($accion === 'agregar_comensal') {
        $nombre = trim($_POST['nombre_comensal'] ?? 'Cliente');
        if ($pedido) {
            $count = $pdo->prepare("SELECT COUNT(*) FROM comensales WHERE pedido_id=?");
            $count->execute([$pedido['id']]);
            $n = $count->fetchColumn() + 1;
            $nombre = $nombre ?: "Cliente $n";
            $pdo->prepare("INSERT INTO comensales (pedido_id, nombre) VALUES (?,?)")->execute([$pedido['id'], $nombre]);
        }
        header("Location: detalle.php?id=$id"); exit;
    }

    // — Asignar ítem a comensal —
    if ($accion === 'asignar_comensal') {
        $item_id      = intval($_POST['item_id']);
        $comensal_id  = intval($_POST['comensal_id']) ?: null;
        $pdo->prepare("UPDATE detalle_pedido SET comensal_id=? WHERE id=?")->execute([$comensal_id, $item_id]);
        header("Location: detalle.php?id=$id"); exit;
    }

    // — Transferir (mover pedido completo) —
    if ($accion === 'transferir') {
        $dest = intval($_POST['mesa_destino']);
        if ($pedido && $dest > 0) {
            $pdo->prepare("UPDATE pedidos SET mesa_id=? WHERE id=?")->execute([$dest, $pedido['id']]);
            $pdo->prepare("UPDATE mesas SET estado='libre', tiempo_inicio=NULL WHERE id=?")->execute([$id]);
            $pdo->prepare("UPDATE mesas SET estado='ocupado', tiempo_inicio=NOW() WHERE id=?")->execute([$dest]);
            header("Location: detalle.php?id=$dest&msg=transferido"); exit;
        }
    }
}

// Total pedido
$total_pedido = array_sum(array_map(fn($d) => $d['precio'] * $d['cantidad'], $detalle));

// Tiempo transcurrido
$tiempo_str = '';
if ($mesa['tiempo_inicio']) {
    $diff = time() - strtotime($mesa['tiempo_inicio']);
    $h = floor($diff / 3600); $m = floor(($diff % 3600) / 60);
    $tiempo_str = $h > 0 ? "{$h}h {$m}m" : "{$m}m";
}

$colores = ['libre'=>'#27ae60','ocupado'=>'#e67e22','pagar'=>'#e74c3c','alerta'=>'#8e44ad'];
$color = $colores[$mesa['estado']] ?? '#999';

// Mesas ocupadas (para mover ítems / transferir)
$mesas_ocupadas = array_filter($todas_mesas, fn($m) => in_array($m['estado'], ['ocupado','pagar','alerta']));
$mesas_libres   = array_filter($todas_mesas, fn($m) => $m['estado'] === 'libre');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mesa <?= htmlspecialchars($mesa['nombre']) ?> — La Crema</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0;}
        body{background:#f8f5f1;font-family:Arial,sans-serif;color:#222;}
        .nav{background:#3d1f0a;color:white;padding:12px 20px;display:flex;align-items:center;gap:12px;position:sticky;top:0;z-index:200;}
        .nav a{color:white;text-decoration:none;opacity:.8;}
        .nav a:hover{opacity:1;}
        .container{max-width:860px;margin:20px auto;padding:0 16px;}
        .card{background:white;border-radius:12px;border:1px solid #eee;margin-bottom:16px;overflow:hidden;}
        .card-header{padding:14px 18px;border-bottom:1px solid #eee;display:flex;justify-content:space-between;align-items:center;font-weight:700;font-size:15px;}
        .card-body{padding:16px 18px;}
        .btn{padding:8px 14px;border-radius:8px;border:none;cursor:pointer;font-size:13px;font-weight:600;text-decoration:none;display:inline-block;margin:2px;}
        .btn-primary{background:#3d1f0a;color:white;}
        .btn-success{background:#27ae60;color:white;}
        .btn-warning{background:#e67e22;color:white;}
        .btn-danger{background:#e74c3c;color:white;}
        .btn-purple{background:#8e44ad;color:white;}
        .btn-outline{border:1.5px solid #ddd;background:white;color:#555;}
        .btn-sm{padding:5px 10px;font-size:12px;}
        .btn-lg{font-size:15px;padding:11px 20px;}
        .badge{padding:4px 12px;border-radius:20px;font-size:12px;font-weight:700;color:white;}
        table{width:100%;border-collapse:collapse;}
        th,td{padding:10px 14px;text-align:left;border-bottom:1px solid #f0f0f0;font-size:13px;}
        th{font-size:11px;color:#999;text-transform:uppercase;font-weight:700;}
        tfoot td{border-top:2px solid #eee;border-bottom:none;font-weight:700;}
        select,input[type=text]{padding:7px 11px;border:1px solid #ddd;border-radius:8px;font-size:13px;}
        .alert{padding:10px 16px;border-radius:8px;margin-bottom:12px;font-size:13px;}
        .alert-success{background:#d4edda;color:#155724;}
        .alert-info{background:#d1ecf1;color:#0c5460;}

        /* Modal */
        .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:500;align-items:center;justify-content:center;}
        .modal-overlay.open{display:flex;}
        .modal{background:white;border-radius:16px;padding:24px;width:90%;max-width:480px;max-height:90vh;overflow-y:auto;}
        .modal h3{margin-bottom:16px;font-size:18px;}
        .modal-close{float:right;background:none;border:none;font-size:20px;cursor:pointer;color:#999;}

        /* Checkbox items */
        .item-check{display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #f5f5f5;}
        .item-check input{width:16px;height:16px;cursor:pointer;}

        /* Comensal tags */
        .tag{display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;color:white;margin-left:6px;}
        .tag-0{background:#3498db;}
        .tag-1{background:#e67e22;}
        .tag-2{background:#27ae60;}
        .tag-3{background:#8e44ad;}
        .tag-4{background:#e74c3c;}

        /* Alerta mesa pagar */
        @keyframes pulso{0%,100%{opacity:1;}50%{opacity:.5;}}
        .pulso{animation:pulso 1.5s infinite;}
    </style>
</head>
<body>

<div class="nav">
    <a href="index.php" style="font-size:18px;">←</a>
    <span style="font-weight:700;">Mesa <?= htmlspecialchars($mesa['nombre']) ?></span>
    <span style="font-size:12px;opacity:.6;"><?= htmlspecialchars($mesa['salon_nombre']) ?></span>
    <a href="/cafeteria/dashboard/index.php" style="margin-left:auto;font-size:13px;">🏠</a>
    <a href="/cafeteria/auth/logout.php" style="font-size:13px;">Salir</a>
</div>

<div class="container">

    <?php if (isset($_GET['msg'])): ?>
        <?php $msgs = ['movido'=>'✓ Ítems movidos correctamente.','unida'=>'✓ Mesa unida correctamente.','transferido'=>'✓ Pedido transferido.']; ?>
        <div class="alert alert-success"><?= $msgs[$_GET['msg']] ?? '' ?></div>
    <?php endif; ?>

    <?php if ($mesa['estado'] === 'pagar'): ?>
        <div class="alert pulso" style="background:#fff3cd;color:#856404;border:1px solid #ffc107;font-weight:700;">
            ⚠️ Esta mesa lleva <?= $tiempo_str ?> esperando cobro — ¡atender pronto!
        </div>
    <?php endif; ?>

    <!-- ═══ INFO MESA ═══ -->
    <div class="card">
        <div class="card-body" style="display:flex;align-items:center;gap:14px;">
            <div style="width:52px;height:52px;border-radius:50%;background:<?= $color ?>22;display:flex;align-items:center;justify-content:center;font-size:24px;">🪑</div>
            <div style="flex:1;">
                <div style="font-size:20px;font-weight:700;">Mesa <?= htmlspecialchars($mesa['nombre']) ?></div>
                <div style="color:#999;font-size:13px;"><?= htmlspecialchars($mesa['descripcion']) ?></div>
                <?php if ($mesas_unidas): ?>
                    <div style="margin-top:4px;font-size:12px;color:#8e44ad;font-weight:600;">
                        🔗 Unida con: <?= implode(', ', array_column($mesas_unidas, 'mesa_nombre')) ?>
                    </div>
                <?php endif; ?>
            </div>
            <div style="text-align:right;">
                <span class="badge" style="background:<?= $color ?>"><?= $mesa['estado'] ?></span>
                <?php if ($tiempo_str): ?>
                    <div style="font-size:22px;font-weight:700;margin-top:4px;"><?= $tiempo_str ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body" style="border-top:1px solid #eee;display:flex;flex-wrap:wrap;gap:4px;">

            <!-- Estado -->
            <form method="POST" style="display:inline;">
                <input type="hidden" name="accion" value="cambiar_estado">
                <?php if ($mesa['estado'] === 'libre'): ?>
                    <input type="hidden" name="estado" value="ocupado">
                    <button class="btn btn-warning">🧍 Abrir mesa</button>
                <?php elseif ($mesa['estado'] === 'ocupado'): ?>
                    <input type="hidden" name="estado" value="pagar">
                    <button class="btn btn-danger">💰 Marcar por cobrar</button>
                <?php endif; ?>
            </form>

            <?php if ($mesa['estado'] !== 'libre'): ?>
                <form method="POST" style="display:inline;" onsubmit="return confirm('¿Liberar sin cobrar?')">
                    <input type="hidden" name="accion" value="cambiar_estado">
                    <input type="hidden" name="estado" value="libre">
                    <button class="btn btn-outline btn-sm">✕ Liberar</button>
                </form>
            <?php endif; ?>

            <?php if (in_array($mesa['estado'], ['ocupado','pagar','alerta'])): ?>
                <a href="/cafeteria/modules/pedidos/nuevo.php?mesa_id=<?= $id ?>" class="btn btn-primary">+ Agregar pedido</a>
                <button class="btn btn-purple btn-sm" onclick="abrirModal('modal-unir')">🔗 Unir mesa</button>
                <button class="btn btn-outline btn-sm" onclick="abrirModal('modal-transferir')">↪ Transferir todo</button>
            <?php endif; ?>

            <?php if ($pedido && $mesa['estado'] === 'pagar'): ?>
                <form method="POST" style="display:inline;" onsubmit="return confirm('¿Confirmar pago total de S/ <?= number_format($total_pedido,2) ?>?')">
                    <input type="hidden" name="accion" value="pagar">
                    <button class="btn btn-success btn-lg">✓ Cobrar S/ <?= number_format($total_pedido,2) ?></button>
                </form>
            <?php endif; ?>

        </div>
    </div>

    <?php if ($pedido && count($detalle) > 0): ?>

    <!-- ═══ PEDIDO ACTIVO ═══ -->
    <div class="card">
        <div class="card-header">
            <span>🧾 Pedido #<?= $pedido['id'] ?></span>
            <span style="font-size:12px;color:#999;font-weight:400;">Mesera: <?= htmlspecialchars($pedido['mesera_nombre']) ?></span>
        </div>
        <table>
            <thead>
                <tr>
                    <th><input type="checkbox" id="check-all" onchange="toggleTodos(this)"> Producto</th>
                    <th style="text-align:center">Cant.</th>
                    <th style="text-align:right">Subtotal</th>
                    <th>Comensal</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($detalle as $i => $d): ?>
                <tr>
                    <td>
                        <input type="checkbox" class="item-cb" value="<?= $d['id'] ?>" style="margin-right:6px;">
                        <?= htmlspecialchars($d['producto_nombre']) ?>
                        <?= $d['es_llevar'] ? ' 🥡' : '' ?>
                        <?php if ($d['observacion']): ?>
                            <span style="color:#999;font-size:11px;">(<?= htmlspecialchars($d['observacion']) ?>)</span>
                        <?php endif; ?>
                        <?php if ($d['comensal_nombre']): ?>
                            <span class="tag tag-<?= $i % 5 ?>"><?= htmlspecialchars($d['comensal_nombre']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:center"><?= $d['cantidad'] ?></td>
                    <td style="text-align:right">S/ <?= number_format($d['precio'] * $d['cantidad'], 2) ?></td>
                    <td>
                        <?php if ($comensales): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="accion" value="asignar_comensal">
                            <input type="hidden" name="item_id" value="<?= $d['id'] ?>">
                            <select name="comensal_id" onchange="this.form.submit()" style="padding:3px 6px;font-size:12px;">
                                <option value="">—</option>
                                <?php foreach ($comensales as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= $d['comensal_id'] == $c['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" style="text-align:right">TOTAL</td>
                    <td style="text-align:right;font-size:17px;color:#3d1f0a;">S/ <?= number_format($total_pedido, 2) ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        <!-- Acciones sobre ítems seleccionados -->
        <div class="card-body" style="border-top:1px solid #eee;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <span style="font-size:12px;color:#999;">Con seleccionados:</span>
            <button class="btn btn-outline btn-sm" onclick="abrirMoverItems()">🔀 Mover a otra mesa</button>
            <?php if ($comensales): ?>
                <button class="btn btn-outline btn-sm" onclick="abrirModal('modal-cuenta-separada')">👥 Ver cuentas separadas</button>
            <?php endif; ?>
        </div>
    </div>

    <!-- ═══ COMENSALES ═══ -->
    <div class="card">
        <div class="card-header">
            <span>👥 Comensales</span>
            <button class="btn btn-outline btn-sm" onclick="abrirModal('modal-comensal')">+ Agregar</button>
        </div>
        <div class="card-body">
            <?php if (!$comensales): ?>
                <p style="color:#999;font-size:13px;">Sin comensales registrados. Agrega para dividir la cuenta por persona.</p>
            <?php else: ?>
                <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
                <?php foreach ($comensales as $i => $c): ?>
                    <span class="tag tag-<?= $i % 5 ?>" style="font-size:13px;padding:4px 12px;">
                        <?= htmlspecialchars($c['nombre']) ?>
                        <?php
                            $items_c = array_filter($detalle, fn($d) => $d['comensal_id'] == $c['id']);
                            $total_c = array_sum(array_map(fn($d) => $d['precio'] * $d['cantidad'], $items_c));
                            if ($total_c > 0) echo " — S/ " . number_format($total_c, 2);
                        ?>
                    </span>
                <?php endforeach; ?>
                </div>
                <p style="font-size:12px;color:#999;">Asigna cada ítem del pedido a un comensal usando el selector en la tabla.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php elseif ($pedido): ?>
    <div class="card">
        <div class="card-body" style="text-align:center;padding:30px;color:#999;">
            Pedido vacío. <a href="/cafeteria/modules/pedidos/nuevo.php?mesa_id=<?= $id ?>">Agregar productos →</a>
        </div>
    </div>
    <?php else: ?>
    <div class="card">
        <div class="card-body" style="text-align:center;padding:30px;color:#999;">
            <?= $mesa['estado'] === 'libre' ? 'Mesa disponible. Abre la mesa para tomar pedidos.' : 'Sin pedido registrado. <a href="/cafeteria/modules/pedidos/nuevo.php?mesa_id='.$id.'">Crear pedido →</a>' ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ═══ MESAS UNIDAS ═══ -->
    <?php if ($mesas_unidas): ?>
    <div class="card">
        <div class="card-header">🔗 Mesas unidas a esta</div>
        <div class="card-body" style="display:flex;flex-wrap:wrap;gap:8px;">
            <?php foreach ($mesas_unidas as $mu): ?>
                <div style="background:#f5f0ff;border:1px solid #d8b4fe;border-radius:8px;padding:8px 12px;display:flex;align-items:center;gap:10px;">
                    <span style="font-weight:700;">🪑 <?= htmlspecialchars($mu['mesa_nombre']) ?></span>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="accion" value="separar_mesa">
                        <input type="hidden" name="union_id" value="<?= $mu['id'] ?>">
                        <button class="btn btn-outline btn-sm" onclick="return confirm('¿Separar esta mesa?')">✕ Separar</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<!-- ═══ MODAL: MOVER ÍTEMS ═══ -->
<div class="modal-overlay" id="modal-mover">
    <div class="modal">
        <button class="modal-close" onclick="cerrarModal('modal-mover')">✕</button>
        <h3>🔀 Mover ítems a otra mesa</h3>
        <p style="font-size:13px;color:#999;margin-bottom:16px;">Selecciona los productos en la tabla y elige a qué mesa se van.</p>
        <form method="POST">
            <input type="hidden" name="accion" value="mover_items">
            <div id="items-seleccionados" style="margin-bottom:14px;"></div>
            <label style="font-size:13px;font-weight:600;display:block;margin-bottom:6px;">Mesa destino:</label>
            <select name="mesa_destino" style="width:100%;margin-bottom:16px;">
                <option value="">Seleccionar...</option>
                <?php foreach ($todas_mesas as $tm): ?>
                    <option value="<?= $tm['id'] ?>"><?= htmlspecialchars($tm['salon'] . ' — ' . $tm['nombre']) ?> (<?= $tm['estado'] ?>)</option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary" style="width:100%;">Mover ítems seleccionados</button>
        </form>
    </div>
</div>

<!-- ═══ MODAL: UNIR MESA ═══ -->
<div class="modal-overlay" id="modal-unir">
    <div class="modal">
        <button class="modal-close" onclick="cerrarModal('modal-unir')">✕</button>
        <h3>🔗 Unir con otra mesa</h3>
        <p style="font-size:13px;color:#999;margin-bottom:16px;">Los productos de la mesa seleccionada se unirán a esta cuenta.</p>
        <form method="POST">
            <input type="hidden" name="accion" value="unir_mesa">
            <label style="font-size:13px;font-weight:600;display:block;margin-bottom:6px;">Mesa a unir:</label>
            <select name="mesa_secundaria" style="width:100%;margin-bottom:16px;">
                <option value="">Seleccionar...</option>
                <?php foreach ($todas_mesas as $tm): ?>
                    <?php if (in_array($tm['estado'], ['ocupado','pagar','alerta'])): ?>
                    <option value="<?= $tm['id'] ?>"><?= htmlspecialchars($tm['salon'] . ' — ' . $tm['nombre']) ?></option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-purple" style="width:100%;" onclick="return confirm('¿Unir mesas? Los productos se combinarán en esta cuenta.')">🔗 Unir mesas</button>
        </form>
    </div>
</div>

<!-- ═══ MODAL: TRANSFERIR TODO ═══ -->
<div class="modal-overlay" id="modal-transferir">
    <div class="modal">
        <button class="modal-close" onclick="cerrarModal('modal-transferir')">✕</button>
        <h3>↪ Transferir pedido completo</h3>
        <p style="font-size:13px;color:#999;margin-bottom:16px;">Mueve TODO el pedido a otra mesa y libera esta.</p>
        <form method="POST" onsubmit="return confirm('¿Transferir pedido completo?')">
            <input type="hidden" name="accion" value="transferir">
            <select name="mesa_destino" style="width:100%;margin-bottom:16px;">
                <option value="">Seleccionar...</option>
                <?php foreach ($todas_mesas as $tm): ?>
                    <option value="<?= $tm['id'] ?>"><?= htmlspecialchars($tm['salon'] . ' — ' . $tm['nombre']) ?> (<?= $tm['estado'] ?>)</option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-warning" style="width:100%;">↪ Transferir todo</button>
        </form>
    </div>
</div>

<!-- ═══ MODAL: AGREGAR COMENSAL ═══ -->
<div class="modal-overlay" id="modal-comensal">
    <div class="modal">
        <button class="modal-close" onclick="cerrarModal('modal-comensal')">✕</button>
        <h3>👤 Agregar comensal</h3>
        <form method="POST">
            <input type="hidden" name="accion" value="agregar_comensal">
            <label style="font-size:13px;font-weight:600;display:block;margin-bottom:6px;">Nombre (opcional):</label>
            <input type="text" name="nombre_comensal" placeholder="Ej: Dr. García, Cliente 1..." style="width:100%;margin-bottom:16px;">
            <button type="submit" class="btn btn-primary" style="width:100%;">+ Agregar</button>
        </form>
    </div>
</div>

<!-- ═══ MODAL: CUENTA SEPARADA ═══ -->
<div class="modal-overlay" id="modal-cuenta-separada">
    <div class="modal">
        <button class="modal-close" onclick="cerrarModal('modal-cuenta-separada')">✕</button>
        <h3>💳 Cuentas separadas</h3>
        <?php if ($comensales): ?>
            <?php foreach ($comensales as $i => $c):
                $items_c = array_filter($detalle, fn($d) => $d['comensal_id'] == $c['id']);
                $total_c = array_sum(array_map(fn($d) => $d['precio'] * $d['cantidad'], $items_c));
            ?>
            <div style="margin-bottom:16px;padding:12px;background:#f8f5f1;border-radius:10px;border-left:4px solid hsl(<?= $i*70 ?>,60%,45%);">
                <div style="font-weight:700;margin-bottom:8px;"><?= htmlspecialchars($c['nombre']) ?></div>
                <?php if ($items_c): ?>
                    <?php foreach ($items_c as $d): ?>
                        <div style="display:flex;justify-content:space-between;font-size:13px;padding:3px 0;">
                            <span><?= htmlspecialchars($d['producto_nombre']) ?> x<?= $d['cantidad'] ?></span>
                            <span>S/ <?= number_format($d['precio'] * $d['cantidad'], 2) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <div style="text-align:right;font-weight:700;margin-top:6px;padding-top:6px;border-top:1px solid #ddd;">
                        Total: S/ <?= number_format($total_c, 2) ?>
                    </div>
                <?php else: ?>
                    <div style="color:#999;font-size:13px;">Sin ítems asignados</div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>

            <?php
                $sin_asignar = array_filter($detalle, fn($d) => !$d['comensal_id']);
                $total_sin = array_sum(array_map(fn($d) => $d['precio'] * $d['cantidad'], $sin_asignar));
                if ($sin_asignar):
            ?>
            <div style="margin-bottom:16px;padding:12px;background:#fff8f0;border-radius:10px;border-left:4px solid #999;">
                <div style="font-weight:700;margin-bottom:8px;color:#999;">Sin asignar</div>
                <?php foreach ($sin_asignar as $d): ?>
                    <div style="display:flex;justify-content:space-between;font-size:13px;padding:3px 0;">
                        <span><?= htmlspecialchars($d['producto_nombre']) ?> x<?= $d['cantidad'] ?></span>
                        <span>S/ <?= number_format($d['precio'] * $d['cantidad'], 2) ?></span>
                    </div>
                <?php endforeach; ?>
                <div style="text-align:right;font-weight:700;margin-top:6px;">S/ <?= number_format($total_sin, 2) ?></div>
            </div>
            <?php endif; ?>

        <?php else: ?>
            <p style="color:#999;font-size:13px;">Primero agrega comensales y asigna los ítems a cada uno.</p>
        <?php endif; ?>
    </div>
</div>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

// Cerrar modal al click fuera
document.querySelectorAll('.modal-overlay').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); });
});

function toggleTodos(cb) {
    document.querySelectorAll('.item-cb').forEach(c => c.checked = cb.checked);
}

function abrirMoverItems() {
    const seleccionados = [...document.querySelectorAll('.item-cb:checked')].map(c => c.value);
    if (!seleccionados.length) { alert('Selecciona al menos un producto.'); return; }

    const container = document.getElementById('items-seleccionados');
    container.innerHTML = seleccionados.map(id =>
        `<input type="hidden" name="items_mover[]" value="${id}">`
    ).join('') + `<p style="font-size:13px;color:#555;margin-bottom:10px;">📦 ${seleccionados.length} producto(s) seleccionado(s)</p>`;

    abrirModal('modal-mover');
}

// Alerta visual si lleva mucho en "pagar"
<?php if ($mesa['estado'] === 'pagar' && $mesa['tiempo_inicio']): ?>
const minutosPagar = <?= floor((time() - strtotime($mesa['tiempo_inicio'])) / 60) ?>;
if (minutosPagar >= 10) {
    document.title = '⚠️ ' + document.title;
}
<?php endif; ?>
</script>
</body>
</html>
