<?php
define('BASE_URL', '/abarrotes/');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id    = (int)($_POST['id_categoria'] ?? 0);
    $nombre= trim($_POST['nombre'] ?? '');
    $desc  = trim($_POST['descripcion'] ?? '');
    if ($id) {
        $stmt = $db->prepare("UPDATE categorias SET nombre=?,descripcion=? WHERE id_categoria=?");
        $stmt->bind_param('ssi', $nombre, $desc, $id);
        $stmt->execute();
        setFlash('success','Categoría actualizada.');
    } else {
        $stmt = $db->prepare("INSERT INTO categorias (nombre,descripcion) VALUES (?,?)");
        $stmt->bind_param('ss', $nombre, $desc);
        $stmt->execute();
        setFlash('success','Categoría agregada.');
    }
    header('Location: ' . BASE_URL . 'categorias.php'); exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $used = $db->query("SELECT COUNT(*) c FROM productos WHERE id_categoria=$id AND activo=1")->fetch_assoc()['c'];
    if ($used > 0) { setFlash('error',"No puedes eliminar: hay $used productos en esta categoría."); }
    else { $db->query("DELETE FROM categorias WHERE id_categoria=$id"); setFlash('success','Categoría eliminada.'); }
    header('Location: ' . BASE_URL . 'categorias.php'); exit;
}

$categorias = $db->query("SELECT c.*, COUNT(p.id_producto) total FROM categorias c LEFT JOIN productos p ON p.id_categoria=c.id_categoria AND p.activo=1 GROUP BY c.id_categoria ORDER BY c.nombre")->fetch_all(MYSQLI_ASSOC);
?>

<?php require_once __DIR__ . '/includes/header.php'; ?>
<div class="main-body">
<div class="page-header">
  <div>
    <div class="page-title">Categorías</div>
    <div class="page-subtitle"><?= count($categorias) ?> categorías</div>
  </div>
  <button class="btn btn-primary" onclick="openModal('modal-cat')">+ Agregar categoría</button>
</div>

<div class="card">
  <div class="table-wrap">
    <table id="tabla-cats">
      <thead><tr><th>Nombre</th><th>Descripción</th><th>Productos</th><th></th></tr></thead>
      <tbody>
      <?php foreach($categorias as $c): ?>
        <tr>
          <td><strong><?= htmlspecialchars($c['nombre']) ?></strong></td>
          <td style="color:var(--muted)"><?= $c['descripcion'] ? htmlspecialchars($c['descripcion']) : '—' ?></td>
          <td><span class="badge badge-blue"><?= $c['total'] ?></span></td>
          <td style="display:flex;gap:6px">
            <button class="btn btn-outline btn-sm" onclick='editCat(<?= json_encode($c) ?>)'>Editar</button>
            <a href="?delete=<?= $c['id_categoria'] ?>" class="btn btn-danger btn-sm" onclick="return confirmDelete()">Eliminar</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal-overlay" id="modal-cat">
  <div class="modal" style="width:460px">
    <div class="modal-header">
      <span class="modal-title" id="modal-cat-title">Agregar categoría</span>
      <button class="modal-close" onclick="closeModal('modal-cat')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="id_categoria" id="fc-id">
      <div class="form-group" style="margin-bottom:14px">
        <label>Nombre *</label>
        <input type="text" name="nombre" id="fc-nombre" required>
      </div>
      <div class="form-group" style="margin-bottom:16px">
        <label>Descripción</label>
        <textarea name="descripcion" id="fc-desc"></textarea>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-cat')">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<script>
function editCat(d) {
  document.getElementById('modal-cat-title').textContent = 'Editar categoría';
  document.getElementById('fc-id').value    = d.id_categoria;
  document.getElementById('fc-nombre').value= d.nombre;
  document.getElementById('fc-desc').value  = d.descripcion || '';
  openModal('modal-cat');
}
</script>
<?php ?></div><!-- .main-body -->
<?php require_once __DIR__ . '/includes/footer.php'; ?>