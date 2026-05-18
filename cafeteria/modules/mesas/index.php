<?php
// modules/mesas/index.php
session_start();
if (!isset($_SESSION['id'])) { header("Location: /cafeteria/auth/login.php"); exit; }
require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/conexion.php';

$stmt = $pdo->query("SELECT * FROM salones ORDER BY id");
$salones = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mesas — La Crema</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #f8f5f1; font-family: Arial, sans-serif; }

        .nav {
            background: #3d1f0a; color: white;
            padding: 12px 20px; display: flex;
            align-items: center; gap: 16px;
            position: sticky; top: 0; z-index: 100;
        }
        .nav a { color: white; text-decoration: none; font-size: 14px; opacity: .8; }
        .nav a:hover { opacity: 1; }
        .nav-title { font-size: 17px; font-weight: 700; }

        .container { max-width: 1000px; margin: 24px auto; padding: 0 16px; }

        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .page-title { font-size: 24px; font-weight: 700; }
        .page-subtitle { font-size: 13px; color: #999; margin-top: 2px; }

        .legend { display: flex; gap: 16px; flex-wrap: wrap; margin-bottom: 16px; }
        .legend-item { display: flex; align-items: center; gap: 6px; font-size: 13px; color: #666; }
        .legend-dot { width: 10px; height: 10px; border-radius: 50%; }

        .tabs { display: flex; gap: 6px; margin-bottom: 16px; flex-wrap: wrap; }
        .tab-btn {
            padding: 8px 18px; border-radius: 20px;
            border: 1.5px solid #ddd; background: white;
            font-size: 13px; font-weight: 600; cursor: pointer; color: #555;
        }
        .tab-btn.active { background: #3d1f0a; border-color: #3d1f0a; color: white; }

        .mesas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
            gap: 12px;
        }

        .mesa-card {
            background: white; border-radius: 12px;
            border: 2px solid #eee; padding: 16px 12px;
            cursor: pointer; text-align: center;
            transition: all .15s;
        }
        .mesa-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,.1); }
        .mesa-card.libre   { border-color: #27ae60; background: #f0fff4; }
        .mesa-card.ocupado { border-color: #e67e22; background: #fff8f0; }
        .mesa-card.pagar   { border-color: #e74c3c; background: #fff5f5; }
        .mesa-card.alerta  { border-color: #8e44ad; background: #fdf5ff; }

        .mesa-nombre { font-size: 18px; font-weight: 700; margin-bottom: 4px; }
        .mesa-desc   { font-size: 11px; color: #999; margin-bottom: 8px; }
        .mesa-timer  { font-size: 13px; font-weight: 600; color: #555; }
        .mesa-total  { margin-top: 6px; font-size: 12px; font-weight: 700; color: #3d1f0a; }

        .btn { padding: 9px 16px; border-radius: 8px; border: none; cursor: pointer; font-size: 13px; font-weight: 600; }
        .btn-outline { border: 1.5px solid #ddd; background: white; color: #555; }

        .empty-state { grid-column: 1/-1; text-align: center; padding: 40px; color: #999; }
    </style>
</head>
<body>

<div class="nav">
    <span class="nav-title">☕ La Crema</span>
    <a href="/cafeteria/dashboard/index.php">🏠 Inicio</a>
    <a href="/cafeteria/modules/alertas/index.php">🚨 Alertas</a>
    <a href="/cafeteria/auth/logout.php" style="margin-left:auto;">Salir</a>
</div>

<div class="container">
    <div class="page-header">
        <div>
            <div class="page-title">🍽️ Mesas</div>
            <div class="page-subtitle" id="reloj">Cargando...</div>
        </div>
        <button onclick="verificarAlertas()" class="btn btn-outline">🔔 Verificar alertas</button>
    </div>

    <!-- Leyenda -->
    <div class="legend">
        <div class="legend-item"><div class="legend-dot" style="background:#27ae60"></div> Libre</div>
        <div class="legend-item"><div class="legend-dot" style="background:#e67e22"></div> Ocupada</div>
        <div class="legend-item"><div class="legend-dot" style="background:#e74c3c"></div> Por cobrar</div>
        <div class="legend-item"><div class="legend-dot" style="background:#8e44ad"></div> Alerta</div>
    </div>

    <!-- Tabs salones -->
    <div class="tabs">
        <?php foreach ($salones as $i => $s): ?>
            <button class="tab-btn <?= $i === 0 ? 'active' : '' ?>"
                    onclick="cambiarSalon(<?= $s['id'] ?>, this)"
                    data-salon="<?= $s['id'] ?>">
                <?= htmlspecialchars($s['nombre']) ?>
            </button>
        <?php endforeach; ?>
    </div>

    <!-- Grid mesas -->
    <div class="mesas-grid" id="mesas-container">
        <div class="empty-state">Cargando mesas...</div>
    </div>
</div>

<script>
let salonActual = <?= $salones[0]['id'] ?? 1 ?>;

function cambiarSalon(id, btn) {
    salonActual = id;
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    cargarMesas();
}

function cargarMesas() {
    fetch('/cafeteria/modules/mesas/api_mesas.php?salon_id=' + salonActual)
        .then(r => r.json())
        .then(mesas => {
            const c = document.getElementById('mesas-container');
            if (!mesas.length) {
                c.innerHTML = '<div class="empty-state">Sin mesas en este salón</div>';
                return;
            }
            c.innerHTML = mesas.map(buildMesaCard).join('');
        })
        .catch(() => {
            document.getElementById('mesas-container').innerHTML =
                '<div class="empty-state" style="color:red;">Error al cargar mesas. Verifica la conexión.</div>';
        });
}

function buildMesaCard(m) {
    const tiempo = m.tiempo_inicio ? calcularTiempo(m.tiempo_inicio) : '';
    const timerHtml = m.tiempo_inicio
        ? `<div class="mesa-timer" data-inicio="${m.tiempo_inicio}">${tiempo}</div>`
        : '<div class="mesa-timer" style="color:#bbb;font-size:11px;">Disponible</div>';
    const totalHtml = m.pedido_total > 0
        ? `<div class="mesa-total">S/ ${parseFloat(m.pedido_total).toFixed(2)}</div>`
        : '';
    return `
        <div class="mesa-card ${m.estado}" onclick="abrirMesa(${m.id})">
            <div class="mesa-nombre">${m.nombre}</div>
            <div class="mesa-desc">${m.descripcion}</div>
            ${timerHtml}
            ${totalHtml}
        </div>`;
}

function calcularTiempo(inicio) {
    const diff = Math.floor((Date.now() - new Date(inicio.replace(' ', 'T')).getTime()) / 1000);
    if (isNaN(diff) || diff < 0) return '0m';
    const h = Math.floor(diff / 3600);
    const m = Math.floor((diff % 3600) / 60);
    return h > 0 ? `${h}h ${m}m` : `${m}m`;
}

function actualizarTimers() {
    document.querySelectorAll('.mesa-timer[data-inicio]').forEach(el => {
        el.textContent = calcularTiempo(el.dataset.inicio);
    });
}

function abrirMesa(id) {
    window.location.href = '/cafeteria/modules/mesas/detalle.php?id=' + id;
}

function verificarAlertas() {
    fetch('/cafeteria/modules/alertas/verificar.php')
        .then(r => r.json())
        .then(data => {
            alert(data.nuevas > 0
                ? `Se generaron ${data.nuevas} nueva(s) alerta(s).`
                : 'Todo en orden. Sin nuevas alertas.');
            if (data.nuevas > 0) cargarMesas();
        });
}

function actualizarReloj() {
    const now = new Date();
    document.getElementById('reloj').textContent =
        now.toLocaleDateString('es-PE', {weekday:'long', day:'numeric', month:'long'}) +
        ' — ' + now.toLocaleTimeString('es-PE', {hour:'2-digit', minute:'2-digit'});
}

cargarMesas();
actualizarReloj();
setInterval(actualizarReloj, 1000);
setInterval(actualizarTimers, 10000);
setInterval(cargarMesas, 30000);
</script>
</body>
</html>