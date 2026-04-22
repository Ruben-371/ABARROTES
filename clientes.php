<?php
define('BASE_URL', '/abarrotes/');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id    = (int)($_POST['id_cliente'] ?? 0);
    $nom   = trim($_POST['nombre'] ?? '');
    $tel   = trim($_POST['telefono'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($id) {
        $stmt = $db->prepare("UPDATE clientes SET nombre=?,telefono=?,email=? WHERE id_cliente=?");
        $stmt->bind_param('sssi',$nom,$tel,$email,$id);
        $stmt->execute();
        setFlash('success','Cliente actualizado.');
    } else {
        $stmt = $db->prepare("INSERT INTO clientes (nombre,telefono,email) VALUES (?,?,?)");
        $stmt->bind_param('sss',$nom,$tel,$email);
        $stmt->execute();
        setFlash('success','Cliente agregado.');
    }
    header('Location: ' . BASE_URL . 'clientes.php'); exit;
}
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $db->query("UPDATE ventas SET id_cliente=NULL WHERE id_cliente=$id");
    $db->query("DELETE FROM clientes WHERE id_cliente=$id");
    setFlash('success','Cliente eliminado.');
    header('Location: ' . BASE_URL . 'clientes.php'); exit;
}

$clientes = $db->query("SELECT cl.*, COUNT(v.id_venta) compras, COALESCE(SUM(v.total),0) gastado FROM clientes cl LEFT JOIN ventas v ON v.id_cliente=cl.id_cliente GROUP BY cl.id_cliente ORDER BY cl.nombre")->fetch_all(MYSQLI_ASSOC);
?>

<?php require_once __DIR__ . '/includes/header.php'; ?>
<div class="main-body">
<div class="page-header">
  <div>
    <div class="page-title">Clientes</div>
    <div class="page-subtitle"><?= count($clientes) ?> clientes registrados</div>
  </div>
  <button class="btn btn-primary" onclick="openModal('modal-cliente')">+ Agregar cliente</button>
</div>

<div class="card">
  <div class="search-bar">
    <input type="text" id="search-cl" placeholder="Buscar cliente...">
  </div>
  <div class="table-wrap">
    <table id="tabla-cl">
      <thead><tr><th>Nombre</th><th>Teléfono</th><th>Email</th><th>Compras</th><th>Total gastado</th><th></th></tr></thead>
      <tbody>
      <?php foreach($clientes as $c): ?>
        <tr>
          <td><strong><?= htmlspecialchars($c['nombre']) ?></strong></td>
          <td><?= $c['telefono'] ?: '—' ?></td>
          <td><?= $c['email'] ?: '—' ?></td>
          <td><?= $c['compras'] ?></td>
          <td style="font-family:var(--mono)">$<?= number_format($c['gastado'],2) ?></td>
          <td style="display:flex;gap:6px">
            <button class="btn btn-outline btn-sm" onclick='editCl(<?= json_encode($c) ?>)'>Editar</button>
            <a href="?delete=<?= $c['id_cliente'] ?>" class="btn btn-danger btn-sm" onclick="return confirmDelete()">Eliminar</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal-overlay" id="modal-cliente">
  <div class="modal" style="width:460px">
    <div class="modal-header">
      <span class="modal-title" id="modal-cl-title">Agregar cliente</span>
      <button class="modal-close" onclick="closeModal('modal-cliente')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="id_cliente" id="fcl-id">
      <div class="form-group" style="margin-bottom:14px">
        <label>Nombre *</label>
        <input type="text" name="nombre" id="fcl-nombre" required>
      </div>
      <div class="form-group" style="margin-bottom:14px">
        <label>Teléfono</label>
        <input type="text" name="telefono" id="fcl-tel">
      </div>
      <div class="form-group" style="margin-bottom:16px">
        <label>Email</label>
        <input type="email" name="email" id="fcl-email">
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-cliente')">Cancelar</button>
      </div>
    </form>
  </div>
</div>
<script>
liveSearch('search-cl','tabla-cl');
function editCl(d) {
  document.getElementById('modal-cl-title').textContent = 'Editar cliente';
  document.getElementById('fcl-id').value    = d.id_cliente;
  document.getElementById('fcl-nombre').value= d.nombre;
  document.getElementById('fcl-tel').value   = d.telefono || '';
  document.getElementById('fcl-email').value = d.email || '';
  openModal('modal-cliente');
}
</script>
<?php ?></div><!-- .main-body -->
<?php require_once __DIR__ . '/includes/footer.php'; ?>