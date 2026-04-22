<?php
define('BASE_URL', '/abarrotes/');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();

// Solo administradores pueden gestionar usuarios
if (!isAdmin()) {
    setFlash('error', 'Acceso denegado.');
    header('Location: ' . BASE_URL . 'index.php'); exit;
}

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['id_usuario'] ?? 0);
    $nom    = trim($_POST['nombre'] ?? '');
    $usu    = trim($_POST['usuario'] ?? '');
    $pass   = trim($_POST['password'] ?? '');
    $rol    = trim($_POST['rol'] ?? 'cajero');
    $activo = isset($_POST['activo']) ? 1 : 0;

    if ($id) {
        if ($pass !== '') {
            // Actualizar contraseña también
            $stmt = $db->prepare("UPDATE usuarios SET nombre=?, usuario=?, password=?, rol=?, activo=? WHERE id_usuario=?");
            $stmt->bind_param('ssssii', $nom, $usu, $pass, $rol, $activo, $id);
        } else {
            // Sin cambiar contraseña
            $stmt = $db->prepare("UPDATE usuarios SET nombre=?, usuario=?, rol=?, activo=? WHERE id_usuario=?");
            $stmt->bind_param('sssii', $nom, $usu, $rol, $activo, $id);
        }
        $stmt->execute();
        setFlash('success', 'Usuario actualizado.');
    } else {
        $stmt = $db->prepare("INSERT INTO usuarios (nombre, usuario, password, rol, activo) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('ssssi', $nom, $usu, $pass, $rol, $activo);
        $stmt->execute();
        setFlash('success', 'Usuario agregado.');
    }
    header('Location: ' . BASE_URL . 'usuarios.php'); exit;
}

if (isset($_GET['toggle_activo'])) {
    $id = (int)$_GET['toggle_activo'];
    if ($id !== $_SESSION['usuario_id']) { // No desactivarse a sí mismo
        $db->query("UPDATE usuarios SET activo = NOT activo WHERE id_usuario = $id");
        setFlash('success', 'Estado del usuario actualizado.');
    } else {
        setFlash('error', 'No puedes cambiar tu propio estado de actividad.');
    }
    header('Location: ' . BASE_URL . 'usuarios.php'); exit;
}

$usuarios = $db->query("SELECT * FROM usuarios ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
?>

<?php require_once __DIR__ . '/includes/header.php'; ?>
<div class="main-body">
<div class="page-header">
  <div>
    <div class="page-title">Usuarios</div>
    <div class="page-subtitle"><?= count($usuarios) ?> usuarios registrados en el sistema</div>
  </div>
  <button class="btn btn-primary" onclick="openModal('modal-usuario')">+ Agregar usuario</button>
</div>

<div class="card">
  <div class="search-bar">
    <input type="text" id="search-us" placeholder="Buscar usuario...">
  </div>
  <div class="table-wrap">
    <table id="tabla-us">
      <thead><tr><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr></thead>
      <tbody>
      <?php foreach($usuarios as $u): ?>
        <tr>
          <td><strong><?= htmlspecialchars($u['nombre']) ?></strong></td>
          <td><?= htmlspecialchars($u['usuario']) ?></td>
          <td>
             <?php
               $badge = 'bg-gray-100 text-gray-800';
               if ($u['rol'] === 'admin') $badge = 'bg-red-100 text-red-800';
               else if ($u['rol'] === 'cajero') $badge = 'bg-blue-100 text-blue-800';
               else if ($u['rol'] === 'almacenista') $badge = 'bg-orange-100 text-orange-800';
             ?>
             <span class="badge" style="padding:4px 8px;border-radius:4px;font-size:12px;<?= strpos($badge, 'red') !== false ? 'background:#fee2e2;color:#991b1b' : (strpos($badge, 'blue') !== false ? 'background:#dbeafe;color:#1e40af' : 'background:#ffedd5;color:#9a3412') ?>"><?= ucfirst(htmlspecialchars($u['rol'])) ?></span>
          </td>
          <td>
              <?php if($u['activo']): ?>
                 <span style="color:#059669;font-weight:500;font-size:14px">● Activo</span>
              <?php else: ?>
                 <span style="color:#dc2626;font-weight:500;font-size:14px">● Inactivo</span>
              <?php endif; ?>
          </td>
          <td style="display:flex;gap:6px">
            <button class="btn btn-outline btn-sm" onclick='editUs(<?= json_encode([
              "id_usuario" => $u["id_usuario"],
              "nombre" => $u["nombre"],
              "usuario" => $u["usuario"],
              "rol" => $u["rol"],
              "activo" => $u["activo"]
            ]) ?>)'>Editar</button>
            <?php if ($u['id_usuario'] != $_SESSION['usuario_id']): ?>
              <a href="?toggle_activo=<?= $u['id_usuario'] ?>" class="btn <?= $u['activo'] ? 'btn-danger' : 'btn-success' ?> btn-sm">
                <?= $u['activo'] ? 'Desactivar' : 'Activar' ?>
              </a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal-overlay" id="modal-usuario">
  <div class="modal" style="width:460px">
    <div class="modal-header">
      <span class="modal-title" id="modal-us-title">Agregar usuario</span>
      <button class="modal-close" onclick="closeModal('modal-usuario')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="id_usuario" id="fus-id">
      
      <div class="form-group" style="margin-bottom:14px">
        <label>Nombre de la persona *</label>
        <input type="text" name="nombre" id="fus-nombre" required placeholder="Ej. Juan Pérez">
      </div>
      
      <div class="form-group" style="margin-bottom:14px">
        <label>Usuario para iniciar sesión *</label>
        <input type="text" name="usuario" id="fus-usuario" required placeholder="Ej. juan">
      </div>
      
      <div class="form-group" style="margin-bottom:14px">
        <label>Contraseña</label>
        <input type="password" name="password" id="fus-password" placeholder="Dejar en blanco para no cambiar">
        <div style="font-size:12px;color:var(--muted);margin-top:4px" id="fus-pass-hint">Para nuevos usuarios, la contraseña es obligatoria.</div>
      </div>
      
      <div class="form-group" style="margin-bottom:14px">
        <label>Rol</label>
        <select name="rol" id="fus-rol" required>
            <option value="cajero">Cajero</option>
            <option value="admin">Administrador</option>
            <option value="almacenista">Almacenista</option>
        </select>
      </div>

      <div class="form-group" style="margin-bottom:16px;display:flex;align-items:center;gap:8px">
        <input type="checkbox" name="activo" id="fus-activo" value="1" checked style="width:auto">
        <label for="fus-activo" style="margin:0">Usuario activo</label>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-usuario')">Cancelar</button>
      </div>
    </form>
  </div>
</div>
<script>
liveSearch('search-us','tabla-us');
function editUs(d) {
  document.getElementById('modal-us-title').textContent = 'Editar usuario';
  document.getElementById('fus-id').value       = d.id_usuario;
  document.getElementById('fus-nombre').value   = d.nombre;
  document.getElementById('fus-usuario').value  = d.usuario;
  document.getElementById('fus-rol').value      = d.rol;
  document.getElementById('fus-activo').checked = (d.activo == 1);
  
  const passInp = document.getElementById('fus-password');
  passInp.required = false; 
  passInp.value = '';
  document.getElementById('fus-pass-hint').textContent = 'Dejar en blanco para no cambiar la contraseña.';
  
  openModal('modal-usuario');
}

// Reset form tweaks when opening for create
const originalOpenModal = window.openModal;
window.openModal = function(id) {
  if (id === 'modal-usuario' && !document.getElementById('fus-id').value) {
    document.getElementById('modal-us-title').textContent = 'Agregar usuario';
    const passInp = document.getElementById('fus-password');
    passInp.required = true;
    document.getElementById('fus-pass-hint').textContent = 'Obligatorio para nuevos usuarios.';
    document.getElementById('fus-activo').checked = true;
  }
  originalOpenModal(id);
}

// Ensure clearing hidden id on close
const originalCloseModal = window.closeModal;
window.closeModal = function(id) {
  if (id === 'modal-usuario') {
    document.getElementById('fus-id').value = '';
  }
  originalCloseModal(id);
}
</script>
<?php ?></div><!-- .main-body -->
<?php require_once __DIR__ . '/includes/footer.php'; ?>
