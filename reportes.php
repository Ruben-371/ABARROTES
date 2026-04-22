<?php
define('BASE_URL', '/abarrotes/');
require_once __DIR__ . '/includes/header.php';
requireLogin();
$db = getDB();

$ventas_mes   = $db->query("SELECT COALESCE(SUM(total),0) t, COUNT(*) c FROM ventas WHERE MONTH(fecha)=MONTH(CURDATE()) AND YEAR(fecha)=YEAR(CURDATE())")->fetch_assoc();
$ventas_hoy   = $db->query("SELECT COALESCE(SUM(total),0) t FROM ventas WHERE DATE(fecha)=CURDATE()")->fetch_assoc();
$top_prod     = $db->query("SELECT p.nombre, SUM(dv.cantidad) cant, SUM(dv.subtotal) total FROM detalle_venta dv JOIN productos p ON p.id_producto=dv.id_producto GROUP BY dv.id_producto ORDER BY cant DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);
$top_cats     = $db->query("SELECT c.nombre, SUM(dv.subtotal) total FROM detalle_venta dv JOIN productos p ON p.id_producto=dv.id_producto JOIN categorias c ON c.id_categoria=p.id_categoria GROUP BY c.id_categoria ORDER BY total DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);
$stock_bajo   = $db->query("SELECT nombre, stock FROM productos WHERE stock < 10 AND activo=1 ORDER BY stock ASC")->fetch_all(MYSQLI_ASSOC);
$por_vencer   = $db->query("SELECT nombre, stock, fecha_caducidad, DATEDIFF(fecha_caducidad,CURDATE()) dias FROM productos WHERE fecha_caducidad BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY) AND activo=1 ORDER BY fecha_caducidad")->fetch_all(MYSQLI_ASSOC);
$ventas_7dias = $db->query("SELECT DATE(fecha) d, COALESCE(SUM(total),0) t, COUNT(*) c FROM ventas WHERE fecha >= DATE_SUB(CURDATE(),INTERVAL 6 DAY) GROUP BY DATE(fecha) ORDER BY d")->fetch_all(MYSQLI_ASSOC);
?>
<div class="main-body">
<div class="page-header">
  <div>
    <div class="page-title">Reportes</div>
    <div class="page-subtitle">Resumen general del negocio</div>
  </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;margin-bottom:20px">
  <div class="stat-card"><div class="stat-label">Ventas hoy</div><div class="stat-value green">$<?= number_format($ventas_hoy['t'],2) ?></div></div>
  <div class="stat-card"><div class="stat-label">Ventas este mes</div><div class="stat-value blue">$<?= number_format($ventas_mes['t'],2) ?></div></div>
  <div class="stat-card"><div class="stat-label">Transacciones mes</div><div class="stat-value blue"><?= $ventas_mes['c'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Productos stock bajo</div><div class="stat-value <?= count($stock_bajo)>0?'red':'' ?>"><?= count($stock_bajo) ?></div></div>
  <div class="stat-card"><div class="stat-label">Por vencer (30d)</div><div class="stat-value <?= count($por_vencer)>0?'orange':'' ?>"><?= count($por_vencer) ?></div></div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px">
  <div class="card">
    <div class="card-title">Top 10 productos más vendidos</div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>#</th><th>Producto</th><th>Unidades</th><th>Total</th></tr></thead>
        <tbody>
        <?php foreach($top_prod as $i=>$p): ?>
          <tr>
            <td style="color:#9ca3af;font-weight:700"><?= $i+1 ?></td>
            <td><?= htmlspecialchars($p['nombre']) ?></td>
            <td><span class="badge badge-blue"><?= $p['cant'] ?></span></td>
            <td style="font-family:var(--mono);font-weight:700;color:#10b981">$<?= number_format($p['total'],2) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if(empty($top_prod)): ?><tr><td colspan="4" style="text-align:center;color:#9ca3af;padding:20px">Sin datos</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-title">Ventas por categoría</div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Categoría</th><th>Total vendido</th></tr></thead>
        <tbody>
        <?php foreach($top_cats as $c): ?>
          <tr>
            <td><span class="badge badge-blue"><?= htmlspecialchars($c['nombre']) ?></span></td>
            <td style="font-family:var(--mono);font-weight:700;color:#10b981">$<?= number_format($c['total'],2) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if(empty($top_cats)): ?><tr><td colspan="2" style="text-align:center;color:#9ca3af;padding:20px">Sin datos</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
  <div class="card">
    <div class="card-title">Productos con stock bajo (&lt;10)</div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Producto</th><th>Stock</th></tr></thead>
        <tbody>
        <?php foreach($stock_bajo as $p): ?>
          <tr>
            <td><?= htmlspecialchars($p['nombre']) ?></td>
            <td><span class="badge <?= $p['stock']<=0?'badge-red':'badge-orange' ?>"><?= $p['stock'] ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if(empty($stock_bajo)): ?><tr><td colspan="2" style="text-align:center;color:#6b7280;padding:20px">Inventario sin alertas</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-title">Productos próximos a vencer (30 días)</div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Producto</th><th>Caducidad</th><th>Días</th></tr></thead>
        <tbody>
        <?php foreach($por_vencer as $p): ?>
          <tr>
            <td><?= htmlspecialchars($p['nombre']) ?></td>
            <td><?= date('d/m/Y',strtotime($p['fecha_caducidad'])) ?></td>
            <td><span class="badge <?= $p['dias']<=7?'badge-red':'badge-orange' ?>"><?= $p['dias'] ?>d</span></td>
          </tr>
        <?php endforeach; ?>
        <?php if(empty($por_vencer)): ?><tr><td colspan="3" style="text-align:center;color:#6b7280;padding:20px">Sin productos por vencer</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

</div><!-- .main-body -->
<?php require_once __DIR__ . '/includes/footer.php'; ?>
