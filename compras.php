<?php
define('BASE_URL', '/abarrotes/');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();
$db = getDB();

// Save purchase
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_proveedor'])) {
    $id_prov = (int)$_POST['id_proveedor'];
    $ids     = $_POST['prod_id'] ?? [];
    $qtys    = $_POST['prod_qty'] ?? [];
    $prices  = $_POST['prod_price'] ?? [];

    $items = [];
    foreach($ids as $k => $pid) {
        $pid = (int)$pid;
        $qty = (int)$qtys[$k];
        $precio = (float)$prices[$k];
        if ($pid > 0 && $qty > 0) $items[] = [$pid, $qty, $precio];
    }

    if (!empty($items) && $id_prov > 0) {
        $db->begin_transaction();
        try {
            $total = array_sum(array_map(fn($i) => $i[1]*$i[2], $items));
            $stmt = $db->prepare("INSERT INTO compras (id_proveedor, total) VALUES (?,?)");
            $stmt->bind_param('id', $id_prov, $total);
            $stmt->execute();
            $id_compra = $db->insert_id;
            $stmtD = $db->prepare("INSERT INTO detalle_compra (id_compra,id_producto,cantidad,precio_compra) VALUES (?,?,?,?)");
            foreach($items as $item) {
                $stmtD->bind_param('iiid', $id_compra, $item[0], $item[1], $item[2]);
                $stmtD->execute();
                // update precio_compra on product
                $db->query("UPDATE productos SET precio_compra={$item[2]} WHERE id_producto={$item[0]}");
            }
            $db->commit();
            setFlash('success', "Compra #$id_compra registrada por $$total");
        } catch(Exception $e) {
            $db->rollback();
            setFlash('error', 'Error: ' . $e->getMessage());
        }
    } else {
        setFlash('error', 'Agrega al menos un producto a la compra.');
    }
    header('Location: ' . BASE_URL . 'compras.php'); exit;
}

$proveedores = $db->query("SELECT * FROM proveedores ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
$productos   = $db->query("SELECT id_producto, nombre, precio_compra FROM productos WHERE activo=1 ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
$compras     = $db->query("SELECT c.*, pr.nombre proveedor FROM compras c JOIN proveedores pr ON pr.id_proveedor=c.id_proveedor ORDER BY c.fecha DESC LIMIT 30")->fetch_all(MYSQLI_ASSOC);
?>

<?php require_once __DIR__ . '/includes/header.php'; ?>
<div class="main-body">
<div class="page-header">
  <div>
    <div class="page-title">Compras a Proveedores</div>
    <div class="page-subtitle">Registra entradas de mercancía</div>
  </div>
  <button class="btn btn-primary" onclick="openModal('modal-compra')">+ Nueva compra</button>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Fecha</th><th>Proveedor</th><th>Total</th><th>Acciones</th></tr></thead>
      <tbody>
      <?php foreach($compras as $c): ?>
        <tr>
          <td><span style="font-family:var(--mono)">#<?= $c['id_compra'] ?></span></td>
          <td><?= date('d/m/Y H:i', strtotime($c['fecha'])) ?></td>
          <td><?= htmlspecialchars($c['proveedor']) ?></td>
          <td><strong style="font-family:var(--mono)">$<?= number_format($c['total'],2) ?></strong></td>
          <td><a href="<?= BASE_URL ?>compra_detalle.php?id=<?= $c['id_compra'] ?>" class="btn btn-outline btn-sm">Ver</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if(empty($compras)): ?>
        <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:30px">Sin compras registradas</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- MODAL NUEVA COMPRA -->
<div class="modal-overlay" id="modal-compra">
  <div class="modal" style="width:680px">
    <div class="modal-header">
      <span class="modal-title">Nueva compra</span>
      <button class="modal-close" onclick="closeModal('modal-compra')">✕</button>
    </div>
    <form method="POST">
      <div class="form-group" style="margin-bottom:16px">
        <label>Proveedor *</label>
        <select name="id_proveedor" required>
          <option value="">Seleccionar proveedor</option>
          <?php foreach($proveedores as $p): ?>
            <option value="<?= $p['id_proveedor'] ?>"><?= htmlspecialchars($p['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="card-title">Productos</div>
      <table style="width:100%;margin-bottom:12px;font-size:13px">
        <thead><tr><th>Producto</th><th>Cantidad</th><th>Precio compra</th><th></th></tr></thead>
        <tbody id="compra-rows">
          <tr id="row-template" style="display:none">
            <td><select name="prod_id[]" style="width:100%;padding:6px 8px;border:1px solid var(--border);border-radius:var(--radius);font-family:var(--font);font-size:13px">
              <option value="">— Seleccionar —</option>
              <?php foreach($productos as $p): ?>
                <option value="<?= $p['id_producto'] ?>" data-price="<?= $p['precio_compra'] ?>"><?= htmlspecialchars($p['nombre']) ?></option>
              <?php endforeach; ?>
            </select></td>
            <td><input type="number" name="prod_qty[]" min="1" value="1" style="width:80px;padding:6px 8px;border:1px solid var(--border);border-radius:var(--radius)"></td>
            <td><input type="number" name="prod_price[]" step="0.01" value="0" style="width:100px;padding:6px 8px;border:1px solid var(--border);border-radius:var(--radius)"></td>
            <td><button type="button" onclick="this.closest('tr').remove()" class="btn btn-danger btn-sm btn-icon">✕</button></td>
          </tr>
        </tbody>
      </table>
      <button type="button" class="btn btn-outline btn-sm" onclick="addRow()">+ Agregar producto</button>

      <div class="form-actions" style="margin-top:20px">
        <button type="submit" class="btn btn-primary">Registrar compra</button>
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-compra')">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<script>
function addRow() {
  const template = document.getElementById('row-template').cloneNode(true);
  template.id = '';
  template.style.display = '';
  // auto-fill price on select
  template.querySelector('select').addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    this.closest('tr').querySelector('input[name="prod_price[]"]').value = opt.dataset.price || 0;
  });
  document.getElementById('compra-rows').appendChild(template);
}
// Add one row by default
document.addEventListener('DOMContentLoaded', addRow);
</script>

<?php ?></div><!-- .main-body -->
<?php require_once __DIR__ . '/includes/footer.php'; ?>