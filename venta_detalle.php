<?php
define('BASE_URL', '/abarrotes/');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();
$db = getDB();

$id = (int)($_GET['id'] ?? 0);
$venta = $db->query("SELECT v.*, u.nombre cajero, c.nombre cliente FROM ventas v JOIN usuarios u ON u.id_usuario=v.id_usuario LEFT JOIN clientes c ON c.id_cliente=v.id_cliente WHERE v.id_venta=$id")->fetch_assoc();
if (!$venta) { setFlash('error','Venta no encontrada'); header('Location: ' . BASE_URL . 'ventas.php'); exit; }

$detalles = $db->query("SELECT dv.*, p.nombre FROM detalle_venta dv JOIN productos p ON p.id_producto=dv.id_producto WHERE dv.id_venta=$id")->fetch_all(MYSQLI_ASSOC);
$pago     = $db->query("SELECT p.monto, mp.nombre metodo FROM pagos p JOIN metodos_pago mp ON mp.id_metodo=p.id_metodo WHERE p.id_venta=$id")->fetch_assoc();
?>

<?php require_once __DIR__ . '/includes/header.php'; ?>
<div class="main-body">
<div class="page-header">
  <div>
    <div class="page-title">Venta #<?= $id ?></div>
    <div class="page-subtitle"><?= date('d/m/Y H:i', strtotime($venta['fecha'])) ?> · <?= htmlspecialchars($venta['cajero']) ?></div>
  </div>
  <a href="<?= BASE_URL ?>ventas.php" class="btn btn-outline">← Volver</a>
</div>

<div class="card" style="max-width:620px">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Producto</th><th>Cant.</th><th>Precio</th><th>Subtotal</th></tr></thead>
      <tbody>
      <?php foreach($detalles as $d): ?>
        <tr>
          <td><?= htmlspecialchars($d['nombre']) ?></td>
          <td><?= $d['cantidad'] ?></td>
          <td style="font-family:var(--mono)">$<?= number_format($d['precio_unitario'],2) ?></td>
          <td style="font-family:var(--mono)"><strong>$<?= number_format($d['subtotal'],2) ?></strong></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="divider"></div>
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
      <div style="font-size:12px;color:var(--muted)">Método de pago</div>
      <div style="font-weight:500"><?= $pago ? htmlspecialchars($pago['metodo']) : '—' ?></div>
      <?php if($venta['cliente']): ?>
        <div style="font-size:12px;color:var(--muted);margin-top:6px">Cliente</div>
        <div style="font-weight:500"><?= htmlspecialchars($venta['cliente']) ?></div>
      <?php endif; ?>
    </div>
    <div style="text-align:right">
      <div style="font-size:12px;color:var(--muted)">Total</div>
      <div style="font-size:28px;font-weight:600;font-family:var(--mono)">$<?= number_format($venta['total'],2) ?></div>
    </div>
  </div>
</div>

</div><!-- .main-body -->
<?php require_once __DIR__ . '/includes/footer.php'; ?>