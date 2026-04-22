<?php
define('BASE_URL', '/abarrotes/');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$compra = $db->query("SELECT c.*, pr.nombre proveedor FROM compras c JOIN proveedores pr ON pr.id_proveedor=c.id_proveedor WHERE c.id_compra=$id")->fetch_assoc();
if (!$compra) { setFlash('error','Compra no encontrada'); header('Location: ' . BASE_URL . 'compras.php'); exit; }
$detalles = $db->query("SELECT dc.*, p.nombre FROM detalle_compra dc JOIN productos p ON p.id_producto=dc.id_producto WHERE dc.id_compra=$id")->fetch_all(MYSQLI_ASSOC);
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>
<div class="main-body">
<div class="page-header">
  <div>
    <div class="page-title">Compra #<?= $id ?></div>
    <div class="page-subtitle"><?= date('d/m/Y H:i', strtotime($compra['fecha'])) ?> · <?= htmlspecialchars($compra['proveedor']) ?></div>
  </div>
  <a href="<?= BASE_URL ?>compras.php" class="btn btn-outline">← Volver</a>
</div>
<div class="card" style="max-width:580px">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Producto</th><th>Cantidad</th><th>Precio compra</th><th>Subtotal</th></tr></thead>
      <tbody>
      <?php foreach($detalles as $d): ?>
        <tr>
          <td><?= htmlspecialchars($d['nombre']) ?></td>
          <td><?= $d['cantidad'] ?></td>
          <td style="font-family:var(--mono)">$<?= number_format($d['precio_compra'],2) ?></td>
          <td style="font-family:var(--mono)"><strong>$<?= number_format($d['cantidad']*$d['precio_compra'],2) ?></strong></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="divider"></div>
  <div style="text-align:right">
    <div style="font-size:12px;color:var(--muted)">Total pagado</div>
    <div style="font-size:26px;font-weight:600;font-family:var(--mono)">$<?= number_format($compra['total'],2) ?></div>
  </div>
</div>
</div><!-- .main-body -->
<?php require_once __DIR__ . '/includes/footer.php'; ?>