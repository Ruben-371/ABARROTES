<?php
define('BASE_URL', '/abarrotes/');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();
$db = getDB();

// CREATE / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['id_producto'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $desc   = trim($_POST['descripcion'] ?? '');
    $pcompra= (float)($_POST['precio_compra'] ?? 0);
    $pventa = (float)($_POST['precio_venta'] ?? 0);
    $stock  = (int)($_POST['stock'] ?? 0);
    $idcat  = (int)($_POST['id_categoria'] ?? 0) ?: null;
    $idprov = (int)($_POST['id_proveedor'] ?? 0) ?: null;
    $barras = trim($_POST['codigo_barras'] ?? '') ?: null;
    $cad    = $_POST['fecha_caducidad'] ?: null;

    if ($id) {
        $stmt = $db->prepare("UPDATE productos SET nombre=?,descripcion=?,precio_compra=?,precio_venta=?,stock=?,id_categoria=?,id_proveedor=?,codigo_barras=?,fecha_caducidad=? WHERE id_producto=?");
        $stmt->bind_param('ssddiisssi',$nombre,$desc,$pcompra,$pventa,$stock,$idcat,$idprov,$barras,$cad,$id);
        $stmt->execute();
        setFlash('success','Producto actualizado correctamente.');
    } else {
        $stmt = $db->prepare("INSERT INTO productos (nombre,descripcion,precio_compra,precio_venta,stock,id_categoria,id_proveedor,codigo_barras,fecha_caducidad) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('ssddiisss',$nombre,$desc,$pcompra,$pventa,$stock,$idcat,$idprov,$barras,$cad);
        $stmt->execute();
        setFlash('success','Producto agregado correctamente.');
    }
    header('Location: ' . BASE_URL . 'productos.php'); exit;
}

// DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $db->query("UPDATE productos SET activo=0 WHERE id_producto=$id");
    setFlash('success','Producto eliminado.');
    header('Location: ' . BASE_URL . 'productos.php'); exit;
}

// Edit prefill
$edit = null;
if (isset($_GET['edit'])) {
    $edit = $db->query("SELECT * FROM productos WHERE id_producto=" . (int)$_GET['edit'])->fetch_assoc();
}

$productos  = $db->query("SELECT p.*, c.nombre cat, pr.nombre prov FROM productos p LEFT JOIN categorias c ON c.id_categoria=p.id_categoria LEFT JOIN proveedores pr ON pr.id_proveedor=p.id_proveedor WHERE p.activo=1 ORDER BY p.nombre")->fetch_all(MYSQLI_ASSOC);
$categorias = $db->query("SELECT * FROM categorias ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
$proveedores= $db->query("SELECT * FROM proveedores ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
?>

<?php require_once __DIR__ . '/includes/header.php'; ?>
<div class="main-body">
<div class="page-header">
  <div>
    <div class="page-title">Productos</div>
    <div class="page-subtitle"><?= count($productos) ?> productos activos</div>
  </div>
  <button class="btn btn-primary" onclick="openModal('modal-producto')">+ Agregar producto</button>
</div>

<div class="card">
  <div class="search-bar">
    <input type="text" id="search-prod" placeholder="Buscar por nombre, código, categoría...">
  </div>
  <div class="table-wrap">
    <table id="tabla-productos">
      <thead>
        <tr><th>Nombre</th><th>Código</th><th>Categoría</th><th>Proveedor</th><th>Compra</th><th>Venta</th><th>Stock</th><th>Caducidad</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach($productos as $p): ?>
        <tr>
          <td><strong><?= htmlspecialchars($p['nombre']) ?></strong></td>
          <td><span style="font-family:var(--mono);font-size:12px"><?= $p['codigo_barras'] ?: '—' ?></span></td>
          <td><?= $p['cat'] ? '<span class="badge badge-blue">'.htmlspecialchars($p['cat']).'</span>' : '—' ?></td>
          <td><?= $p['prov'] ? htmlspecialchars($p['prov']) : '—' ?></td>
          <td style="font-family:var(--mono)">$<?= number_format($p['precio_compra'],2) ?></td>
          <td style="font-family:var(--mono)"><strong>$<?= number_format($p['precio_venta'],2) ?></strong></td>
          <td>
            <?php
              $cls = $p['stock'] <= 0 ? 'badge-red' : ($p['stock'] < 10 ? 'badge-orange' : 'badge-green');
            ?>
            <span class="badge <?= $cls ?>"><?= $p['stock'] ?></span>
          </td>
          <td>
            <?php if($p['fecha_caducidad']): ?>
              <?php $dias = (strtotime($p['fecha_caducidad']) - time()) / 86400; ?>
              <span class="badge <?= $dias < 0 ? 'badge-red' : ($dias < 30 ? 'badge-orange' : 'badge-gray') ?>">
                <?= date('d/m/Y', strtotime($p['fecha_caducidad'])) ?>
              </span>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td style="display:flex;gap:6px">
            <a href="?edit=<?= $p['id_producto'] ?>" class="btn btn-outline btn-sm" onclick="openModal('modal-producto');return false;" 
               data-edit='<?= htmlspecialchars(json_encode($p)) ?>'>Editar</a>
            <a href="?delete=<?= $p['id_producto'] ?>" class="btn btn-danger btn-sm" onclick="return confirmDelete('¿Eliminar <?= addslashes($p['nombre']) ?>?')">Eliminar</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- MODAL -->
<div class="modal-overlay" id="modal-producto">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title" id="modal-prod-title">Agregar producto</span>
      <button class="modal-close" onclick="closeModal('modal-producto')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="id_producto" id="f-id">
      <div class="form-grid">
        <div class="form-group" style="grid-column:1/-1">
          <label>Nombre *</label>
          <input type="text" name="nombre" id="f-nombre" required>
        </div>
        <div class="form-group">
          <label>Precio compra</label>
          <input type="number" step="0.01" name="precio_compra" id="f-pcompra" value="0">
        </div>
        <div class="form-group">
          <label>Precio venta *</label>
          <input type="number" step="0.01" name="precio_venta" id="f-pventa" required value="0">
        </div>
        <div class="form-group">
          <label>Stock inicial</label>
          <input type="number" name="stock" id="f-stock" value="0">
        </div>
        <div class="form-group">
          <label>Código de barras</label>
          <div style="display:flex;gap:6px">
            <input type="text" name="codigo_barras" id="f-barras" placeholder="Escanea o escribe…" style="flex:1">
            <button type="button" onclick="scanBarcode()" class="btn btn-primary btn-sm" title="Usar cámara para escanear" style="white-space:nowrap;padding:6px 10px;font-size:13px">
              Cam
            </button>
          </div>
        </div>
        <div class="form-group">
          <label>Categoría</label>
          <select name="id_categoria" id="f-cat">
            <option value="">Sin categoría</option>
            <?php foreach($categorias as $c): ?>
              <option value="<?= $c['id_categoria'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Proveedor</label>
          <select name="id_proveedor" id="f-prov">
            <option value="">Sin proveedor</option>
            <?php foreach($proveedores as $p): ?>
              <option value="<?= $p['id_proveedor'] ?>"><?= htmlspecialchars($p['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Fecha caducidad</label>
          <input type="date" name="fecha_caducidad" id="f-cad">
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Descripción</label>
          <textarea name="descripcion" id="f-desc"></textarea>
        </div>
      </div>
      <div class="form-actions" style="margin-top:16px">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-producto')">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<script>
liveSearch('search-prod','tabla-productos');

// Edit button
document.querySelectorAll('[data-edit]').forEach(btn => {
  btn.addEventListener('click', () => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('modal-prod-title').textContent = 'Editar producto';
    document.getElementById('f-id').value      = d.id_producto;
    document.getElementById('f-nombre').value  = d.nombre;
    document.getElementById('f-pcompra').value = d.precio_compra;
    document.getElementById('f-pventa').value  = d.precio_venta;
    document.getElementById('f-stock').value   = d.stock;
    document.getElementById('f-barras').value  = d.codigo_barras || '';
    document.getElementById('f-cat').value     = d.id_categoria || '';
    document.getElementById('f-prov').value    = d.id_proveedor || '';
    document.getElementById('f-cad').value     = d.fecha_caducidad || '';
    document.getElementById('f-desc').value    = d.descripcion || '';
    openModal('modal-producto');
  });
});
</script>
<script src="https://unpkg.com/@zxing/library@latest/umd/index.min.js"></script>
<script src="<?= BASE_URL ?>scanner.js?v=3"></script>
<script>
function scanBarcode() {
  BarcodeScanner.open(function(code) {
    document.getElementById('f-barras').value = code;
    // Flash the field
    const el = document.getElementById('f-barras');
    el.style.borderColor = '#10b981';
    el.style.background = '#f0fdf4';
    setTimeout(() => { el.style.borderColor = ''; el.style.background = ''; }, 2000);
  });
}
</script>

<?php ?></div><!-- .main-body -->
<?php require_once __DIR__ . '/includes/footer.php'; ?>