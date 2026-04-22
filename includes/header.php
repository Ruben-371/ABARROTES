<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
$flash = getFlash();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= SISTEMA_NOMBRE ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>styles.css">
</head>
<body>

<!-- Mobile toggle bar -->
<div class="mobile-toggle" style="display:none" id="mobilebar">
  <button onclick="toggleSidebar()" style="background:none;border:none;color:#fff;font-size:22px;cursor:pointer">☰</button>
  <span style="font-size:15px;font-weight:700"><?= SISTEMA_NOMBRE ?></span>
</div>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<nav class="sidebar" id="sidebar">
  <a href="<?= BASE_URL ?>index.php" class="sidebar-brand">
    <span><?= SISTEMA_NOMBRE ?></span>
  </a>
  <ul class="nav-links">
    <li class="nav-section-label">Principal</li>
    <li><a href="<?= BASE_URL ?>index.php" class="<?= $currentPage==='index'?'active':'' ?>">
      <span class="nav-icon"></span> Dashboard
    </a></li>

    <li class="nav-section-label">Punto de Venta</li>
    <li><a href="<?= BASE_URL ?>ventas.php" class="<?= $currentPage==='ventas'?'active':'' ?>">
      <span class="nav-icon"></span> Ventas
    </a></li>

    <li class="nav-section-label">Inventario</li>
    <li><a href="<?= BASE_URL ?>productos.php" class="<?= $currentPage==='productos'?'active':'' ?>">
      <span class="nav-icon"></span> Productos
    </a></li>
    <li><a href="<?= BASE_URL ?>categorias.php" class="<?= $currentPage==='categorias'?'active':'' ?>">
      <span class="nav-icon"></span> Categorías
    </a></li>

    <li class="nav-section-label">Compras</li>
    <li><a href="<?= BASE_URL ?>proveedores.php" class="<?= $currentPage==='proveedores'||$currentPage==='proovedores'?'active':'' ?>">
      <span class="nav-icon"></span> Proveedores
    </a></li>
    <li><a href="<?= BASE_URL ?>compras.php" class="<?= $currentPage==='compras'?'active':'' ?>">
      <span class="nav-icon"></span> Compras
    </a></li>

    <li class="nav-section-label">Clientes</li>
    <li><a href="<?= BASE_URL ?>clientes.php" class="<?= $currentPage==='clientes'?'active':'' ?>">
      <span class="nav-icon"></span> Clientes
    </a></li>

    <li class="nav-section-label">Reportes</li>
    <li><a href="<?= BASE_URL ?>reportes.php" class="<?= $currentPage==='reportes'?'active':'' ?>">
      <span class="nav-icon"></span> Reportes
    </a></li>

    <?php if(isAdmin()): ?>
    <li class="nav-section-label">Admin</li>
    <li><a href="<?= BASE_URL ?>usuarios.php" class="<?= $currentPage==='usuarios'?'active':'' ?>">
      <span class="nav-icon"></span> Usuarios
    </a></li>
    <?php endif; ?>
  </ul>
  <div class="sidebar-footer">
    <div class="user-avatar"><?= strtoupper(substr(currentUser(),0,1)) ?></div>
    <div style="min-width:0">
      <div class="user-name"><?= htmlspecialchars(currentUser()) ?></div>
      <div class="user-role"><?= currentRol() ?></div>
    </div>
    <a href="<?= BASE_URL ?>logout.php" class="btn-logout" title="Salir">X</a>
  </div>
</nav>

<main class="main-content">
<?php if($flash): ?>
<div class="flash flash-<?= $flash['tipo'] ?>"><?= htmlspecialchars($flash['msg']) ?> <button onclick="this.parentElement.remove()">✕</button></div>
<?php endif; ?>
