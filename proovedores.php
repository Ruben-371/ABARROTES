<?php
define('BASE_URL', '/abarrotes/');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = (int)($_POST['id_proveedor'] ?? 0);
    $nom  = trim($_POST['nombre'] ?? '');
    $tel  = trim($_POST['telefono'] ?? '');
    $email= trim($_POST['email'] ?? '');
    $dir  = trim($_POST['direccion'] ?? '');
    if ($id) {
        $stmt = $db->prepare("UPDATE proveedores SET nombre=?,telefono=?,email=?,direccion=? WHERE id_proveedor=?");
        $stmt->bind_param('ssssi',$nom,$tel,$email,$dir,$id);
        $stmt->execute();
        setFlash('success','Proveedor actualizado.');
    } else {
        $stmt = $db->prepare("INSERT INTO proveedores (nombre,telefono,email,direccion) VALUES (?,?,?,?)");
        $stmt->bind_param('ssss',$nom,$tel,$email,$dir);
        $stmt->execute();
        setFlash('success','Proveedor agregado.');
    }
    header('Location: ' . BASE_URL . 'proveedores.php'); exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $db->query("UPDATE proveedores SET nombre=CONCAT(nombre,' [ELIMINADO]') WHERE id_proveedor=$id");
    $db->query("UPDATE productos SET id_proveedor=NULL WHERE id_proveedor=$id");
    setFlash('success','Proveedor eliminado.');
    header('Location: ' . BASE_URL . 'proveedores.php'); exit;
}

$proveedores = $db->query("SELECT pr.*, COUNT(p.id_producto) prods FROM proveedores pr LEFT JOIN productos p ON p.id_proveedor=pr.id_proveedor AND p.activo=1 GROUP BY pr.id_proveedor ORDER BY pr.nombre")->fetch_all(MYSQLI_ASSOC);
?>

<?php require_once __DIR__ . '/includes/header.php'; ?>
<div class="main-body">
<div class="page-header">
  <div>
    <div class="page-title">Proveedores</div>
    <div class="page-subtitle"><?= count($proveedores) ?> proveedores</div>
  </div>
  <button class="btn btn-primary" onclick="openModal('modal-prov')">+ Agregar proveedor</button>
</div>

<div class="card">
  <div class="search-bar">
    <input type="text" id="search-prov" placeholder="Buscar proveedor...">
  </div>
  <div class="table-wrap">
    <table id="tabla-prov">
      <thead><tr><th>Nombre</th><th>Teléfono</th><th>Email</th><th>Dirección</th><th>Productos</th><th></th></tr></thead>
      <tbody>
      <?php foreach($proveedores as $p): ?>
        <tr>
          <td><strong><?= htmlspecialchars($p['nombre']) ?></strong></td>
          <td><?= $p['telefono'] ?: '—' ?></td>
          <td><?= $p['email'] ?: '—' ?></td>
          <td style="color:var(--muted);max-width:200px"><?= $p['direccion'] ? htmlspecialchars($p['direccion']) : '—' ?></td>
          <td><span class="badge badge-blue"><?= $p['prods'] ?></span></td>
          <td style="display:flex;gap:6px">
            <button class="btn btn-outline btn-sm" onclick='editProv(<?= json_encode($p) ?>)'>Editar</button>
            <a href="?delete=<?= $p['id_proveedor'] ?>" class="btn btn-danger btn-sm" onclick="return confirmDelete()">Eliminar</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal-overlay" id="modal-prov">
  <div class="modal" style="width:500px">
    <div class="modal-header">
      <span class="modal-title" id="modal-prov-title">Agregar proveedor</span>
      <button class="modal-close" onclick="closeModal('modal-prov')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="id_proveedor" id="fp-id">
      <div class="form-grid">
        <div class="form-group" style="grid-column:1/-1">
          <label>Nombre *</label>
          <input type="text" name="nombre" id="fp-nombre" required>
        </div>
        <div class="form-group">
          <label>Teléfono</label>
          <input type="text" name="telefono" id="fp-tel">
        </div>
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" id="fp-email">
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Dirección</label>
          <textarea name="direccion" id="fp-dir" style="min-height:60px"></textarea>
        </div>
      </div>
      <div class="form-actions" style="margin-top:14px">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-prov')">Cancelar</button>
      </div>
    </form>
  </div>
</div>
<script>
liveSearch('search-prov','tabla-prov');
function editProv(d) {
  document.getElementById('modal-prov-title').textContent = 'Editar proveedor';
  document.getElementById('fp-id').value    = d.id_proveedor;
  document.getElementById('fp-nombre').value= d.nombre;
  document.getElementById('fp-tel').value   = d.telefono || '';
  document.getElementById('fp-email').value = d.email || '';
  document.getElementById('fp-dir').value   = d.direccion || '';
  openModal('modal-prov');
}
</script>
<?php ?></div><!-- .main-body -->
<?php require_once __DIR__ . '/includes/footer.php'; ?>