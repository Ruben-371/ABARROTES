<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
define('BASE_URL', '/abarrotes/');

require_once __DIR__ . '/includes/header.php';
requireLogin();

$db = getDB();

$ventas_hoy   = $db->query("SELECT COUNT(*) c, COALESCE(SUM(total),0) t FROM ventas WHERE DATE(fecha)=CURDATE()")->fetch_assoc();
$total_prod   = $db->query("SELECT COUNT(*) c FROM productos WHERE activo=1")->fetch_assoc()['c'];
$stock_bajo   = $db->query("SELECT COUNT(*) c FROM productos WHERE stock < 10 AND activo=1")->fetch_assoc()['c'];
$vencen_pronto= $db->query("SELECT COUNT(*) c FROM productos WHERE fecha_caducidad BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY) AND activo=1")->fetch_assoc()['c'];
$ventas_semana= $db->query("SELECT DATE(fecha) d, COALESCE(SUM(total),0) t FROM ventas WHERE fecha >= DATE_SUB(CURDATE(),INTERVAL 6 DAY) GROUP BY DATE(fecha) ORDER BY d")->fetch_all(MYSQLI_ASSOC);
$top_prod     = $db->query("SELECT p.nombre, SUM(dv.cantidad) cant FROM detalle_venta dv JOIN productos p ON p.id_producto=dv.id_producto GROUP BY dv.id_producto ORDER BY cant DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$ultimas_ventas=$db->query("SELECT v.id_venta, v.fecha, v.total, u.nombre cajero FROM ventas v JOIN usuarios u ON u.id_usuario=v.id_usuario ORDER BY v.fecha DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);
$stock_bajo_list=$db->query("SELECT nombre, stock FROM productos WHERE stock < 10 AND activo=1 ORDER BY stock ASC LIMIT 8")->fetch_all(MYSQLI_ASSOC);
?>

<div class="main-body">
<div class="page-header">
  <div>
    <div class="page-title">Dashboard</div>
    <div class="page-subtitle"><?= date('l, d \d\e F Y') ?></div>
  </div>
  <a href="<?= BASE_URL ?>ventas.php" class="btn btn-primary">+ Nueva venta</a>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-label">Ventas hoy</div>
    <div class="stat-value blue"><?= $ventas_hoy['c'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Ingresos hoy</div>
    <div class="stat-value green">$<?= number_format($ventas_hoy['t'],2) ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Productos activos</div>
    <div class="stat-value"><?= $total_prod ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Stock bajo</div>
    <div class="stat-value <?= $stock_bajo>0?'red':'' ?>"><?= $stock_bajo ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Por vencer (30d)</div>
    <div class="stat-value <?= $vencen_pronto>0?'orange':'' ?>"><?= $vencen_pronto ?></div>
  </div>
</div>

<div class="chart-row">
  <div class="card">
    <div class="card-title">Ventas últimos 7 días</div>
    <canvas id="chartVentas" height="140"></canvas>
  </div>
  <div class="card">
    <div class="card-title">Top 5 productos vendidos</div>
    <canvas id="chartTop" height="140"></canvas>
  </div>
</div>

<div class="chart-row" style="margin-top:16px">
  <div class="card">
    <div class="card-title">Últimas ventas</div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>#</th><th>Fecha</th><th>Cajero</th><th>Total</th></tr></thead>
        <tbody>
        <?php foreach($ultimas_ventas as $v): ?>
          <tr>
            <td><span style="font-family:var(--mono)">#<?= $v['id_venta'] ?></span></td>
            <td><?= date('d/m H:i', strtotime($v['fecha'])) ?></td>
            <td><?= htmlspecialchars($v['cajero']) ?></td>
            <td><strong style="font-family:var(--mono)">$<?= number_format($v['total'],2) ?></strong></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="card">
    <div class="card-title">Alertas de stock bajo</div>
    <?php if(empty($stock_bajo_list)): ?>
      <p style="color:var(--muted);font-size:13px;padding:10px 0">Todo el inventario está bien</p>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Producto</th><th>Stock</th></tr></thead>
        <tbody>
        <?php foreach($stock_bajo_list as $p): ?>
          <tr>
            <td><?= htmlspecialchars($p['nombre']) ?></td>
            <td><span class="<?= $p['stock']<=0?'stock-low':'badge badge-orange' ?>"><?= $p['stock'] ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const labels7 = <?= json_encode(array_map(fn($r)=>date('d/m',strtotime($r['d'])),$ventas_semana)) ?>;
const data7   = <?= json_encode(array_map(fn($r)=>(float)$r['t'],$ventas_semana)) ?>;
new Chart(document.getElementById('chartVentas'), {
  type:'bar',
  data:{ labels:labels7, datasets:[{ data:data7, backgroundColor:'#2563eb', borderRadius:4 }] },
  options:{ plugins:{legend:{display:false}}, scales:{ y:{beginAtZero:true, ticks:{callback:v=>'$'+v} }, x:{grid:{display:false}} } }
});
const topLabels = <?= json_encode(array_map(fn($r)=>$r['nombre'],$top_prod)) ?>;
const topData   = <?= json_encode(array_map(fn($r)=>(int)$r['cant'],$top_prod)) ?>;
new Chart(document.getElementById('chartTop'), {
  type:'bar',
  data:{ labels:topLabels, datasets:[{ data:topData, backgroundColor:'#16a34a', borderRadius:4 }] },
  options:{ indexAxis:'y', plugins:{legend:{display:false}}, scales:{ x:{beginAtZero:true}, y:{grid:{display:false}} } }
});
</script>

</div><!-- .main-body -->
<?php require_once __DIR__ . '/includes/footer.php'; ?>