<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
define('BASE_URL', '/abarrotes/');
require_once __DIR__ . '/config.php';

if (!empty($_SESSION['usuario_id'])) {
  header('Location: ' . BASE_URL . 'index.php');
  exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $u = trim($_POST['usuario'] ?? '');
  $p = trim($_POST['password'] ?? '');
  $db = getDB();
  $stmt = $db->prepare("SELECT id_usuario, nombre, password, rol FROM usuarios WHERE usuario = ? AND activo = 1");
  $stmt->bind_param('s', $u);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  if ($row && $p == $row['password']) {
    $_SESSION['usuario_id'] = $row['id_usuario'];
    $_SESSION['usuario_nombre'] = $row['nombre'];
    $_SESSION['rol'] = $row['rol'];
    header('Location: ' . BASE_URL . 'index.php');
    exit;
  } else {
    $error = 'Usuario o contraseña incorrectos.';
  }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Iniciar sesión — AbarrotesSystem</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>styles.css">
</head>

<body>
  <div class="login-wrap">
    <div class="login-box">
      <div class="login-title">🏪 AbarrotesSystem</div>
      <div class="login-sub">Ingresa tus credenciales para continuar</div>
      <?php if ($error): ?>
        <div class="flash flash-error" style="margin-bottom:16px"><?= $error ?></div>
      <?php endif; ?>
      <form method="POST">
        <div class="form-group" style="margin-bottom:14px">
          <label>Usuario</label>
          <input type="text" name="usuario" autofocus required placeholder="admin">
        </div>
        <div class="form-group" style="margin-bottom:20px">
          <label>Contraseña</label>
          <input type="password" name="password" required placeholder="••••••••">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:10px">
          Ingresar
        </button>
      </form>

    </div>
  </div>
</body>

</html>