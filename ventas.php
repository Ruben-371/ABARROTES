<?php
define('BASE_URL', '/abarrotes/');
if (session_status() === PHP_SESSION_NONE)
  session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();
$db = getDB();

// Process sale
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cart_data'])) {
  $items = json_decode($_POST['cart_data'], true);
  $id_metodo = (int) ($_POST['id_metodo'] ?? 1);
  $id_cliente = (isset($_POST['id_cliente']) && (int) $_POST['id_cliente'] > 0) ? (int) $_POST['id_cliente'] : null;

  if (is_array($items) && !empty($items)) {
    $db->begin_transaction();
    try {
      $total = 0;
      $valid_items = [];
      
      // First validation loop to ensure all products exist, have stock, and valid prices
      foreach ($items as $item) {
        if (!isset($item['id']) || !isset($item['qty']) || (int)$item['qty'] <= 0) {
          throw new Exception("Datos de artículo inválidos en el carrito.");
        }
        $id_prod = (int)$item['id'];
        $qty = (int)$item['qty'];

        // Get actual product from DB and lock it for update
        $res = $db->query("SELECT nombre, precio_venta, stock FROM productos WHERE id_producto = $id_prod FOR UPDATE");
        $prod = $res->fetch_assoc();

        if (!$prod) {
          throw new Exception("El producto ID $id_prod no existe.");
        }
        if ($prod['stock'] < $qty) {
          throw new Exception("Stock insuficiente para: " . $prod['nombre'] . " (Disponible: " . $prod['stock'] . ")");
        }

        $sub = $prod['precio_venta'] * $qty;
        $total += $sub;

        $valid_items[] = [
          'id' => $id_prod,
          'qty' => $qty,
          'price' => $prod['precio_venta'],
          'subtotal' => $sub
        ];
      }

      if ($total <= 0) {
        throw new Exception("El total de la venta debe ser mayor a 0.");
      }

      $uid = (int) $_SESSION['usuario_id'];
      $stmt = $db->prepare("INSERT INTO ventas (total, id_usuario, id_cliente) VALUES (?,?,?)");
      $stmt->bind_param('dii', $total, $uid, $id_cliente);
      $stmt->execute();
      $id_venta = $db->insert_id;

      $stmtD = $db->prepare("INSERT INTO detalle_venta (id_venta,id_producto,cantidad,precio_unitario,subtotal) VALUES (?,?,?,?,?)");
      $stmtP = $db->prepare("INSERT INTO pagos (id_venta,id_metodo,monto) VALUES (?,?,?)");
      $stmtU = $db->prepare("UPDATE productos SET stock = stock - ? WHERE id_producto = ?");

      foreach ($valid_items as $vi) {
        $stmtD->bind_param('iiidd', $id_venta, $vi['id'], $vi['qty'], $vi['price'], $vi['subtotal']);
        $stmtD->execute();
        
        $stmtU->bind_param('ii', $vi['qty'], $vi['id']);
        $stmtU->execute();
      }

      $stmtP->bind_param('iid', $id_venta, $id_metodo, $total);
      $stmtP->execute();
      
      $db->commit();
      setFlash('success', "Venta #$id_venta registrada por $" . number_format($total, 2));
      header('Location: ' . BASE_URL . 'ventas.php');
      exit;
    } catch (Exception $e) {
      $db->rollback();
      setFlash('error', 'Error al guardar venta: ' . $e->getMessage());
    }
  } else {
    setFlash('error', 'El carrito está vacío o los datos son inválidos.');
  }
}

$productos = $db->query("SELECT p.id_producto, p.nombre, p.precio_venta, p.stock, p.codigo_barras, c.nombre cat FROM productos p LEFT JOIN categorias c ON c.id_categoria=p.id_categoria WHERE p.activo=1 AND p.stock>0 ORDER BY p.nombre")->fetch_all(MYSQLI_ASSOC);
$categorias = $db->query("SELECT * FROM categorias ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
$metodos = $db->query("SELECT * FROM metodos_pago ORDER BY id_metodo")->fetch_all(MYSQLI_ASSOC);
$clientes = $db->query("SELECT id_cliente, nombre FROM clientes ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
// recent sales
$ventas = $db->query("SELECT v.id_venta, v.fecha, v.total, u.nombre cajero, c.nombre cliente FROM ventas v JOIN usuarios u ON u.id_usuario=v.id_usuario LEFT JOIN clientes c ON c.id_cliente=v.id_cliente ORDER BY v.fecha DESC LIMIT 30")->fetch_all(MYSQLI_ASSOC);
?>

<?php require_once __DIR__ . '/includes/header.php'; ?>
<div class="main-body">
  <div class="page-header">
    <div>
      <div class="page-title">Punto de Venta</div>
      <div class="page-subtitle">Registra una nueva venta</div>
    </div>
    <button class="btn btn-outline"
      onclick="document.getElementById('tab-historial').scrollIntoView({behavior:'smooth'})">Ver historial</button>
  </div>

  <form method="POST" id="pos-form">
    <input type="hidden" name="cart_data" id="cart-data" value="[]">
    <div class="pos-grid">
      <!-- Products panel -->
      <div>
        <div class="search-bar" style="margin-bottom:10px">
          <input type="text" id="pos-search-input" placeholder="Buscar producto o código de barras..."
            oninput="posSearch(this.value)" autofocus style="flex:1">
          <button type="button" class="btn btn-primary" onclick="openPosScanner()"
            title="Escanear código de barras con cámara" style="white-space:nowrap;gap:6px">
            <span style="font-size:16px"></span> Escanear
          </button>
          <select id="filter-cat" onchange="filterCat(this.value)" style="max-width:180px">
            <option value="">Todas las categorías</option>
            <?php foreach ($categorias as $c): ?>
              <option value="<?= htmlspecialchars($c['nombre']) ?>"><?= htmlspecialchars($c['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <!-- Banner ayuda escáner pistola: el input de búsqueda también acepta pistola USB -->
        <div
          style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:8px 12px;margin-bottom:12px;font-size:12px;color:#1e40af;display:flex;align-items:center;gap:8px">
          <span>*</span>
          <span>Con pistola USB: apunta al código y dispara — se agrega al carrito automáticamente. Con cámara: presiona
            <strong>Escanear</strong>.</span>
        </div>
        <!-- Feedback de escaneo -->
        <div id="barcode-feedback" style="
        display:none; align-items:center; gap:8px;
        padding:9px 14px; border-radius:8px; border:1px solid;
        margin-bottom:10px; font-size:13px;
      "></div>
        <div class="pos-products" id="pos-products">
          <?php foreach ($productos as $p): ?>
            <div class="pos-product-card" data-name="<?= htmlspecialchars($p['nombre']) ?>"
              data-cat="<?= htmlspecialchars($p['cat']) ?>"
              data-barras="<?= htmlspecialchars($p['codigo_barras'] ?? '') ?>"
              onclick="addToCart(<?= $p['id_producto'] ?>,'<?= addslashes($p['nombre']) ?>',<?= $p['precio_venta'] ?>,<?= $p['stock'] ?>)">
              <div class="prod-name"><?= htmlspecialchars($p['nombre']) ?></div>
              <div class="prod-price">$<?= number_format($p['precio_venta'], 2) ?></div>
              <div class="prod-stock">Stock: <?= $p['stock'] ?></div>
            </div>
          <?php endforeach; ?>
          <?php if (empty($productos)): ?>
            <p style="color:var(--muted);font-size:13px;grid-column:1/-1">No hay productos con stock disponible.</p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Cart panel -->
      <div class="card" style="height:fit-content;position:sticky;top:20px">
        <div class="card-title">Carrito</div>
        <div class="cart-items" id="cart-items">
          <p style="color:var(--muted);text-align:center;padding:30px 0;font-size:13px;">Agrega productos al carrito</p>
        </div>
        <div class="cart-total" style="margin-top:12px">
          <div class="cart-total-row"><span>Total</span><span id="cart-total">$0.00</span></div>
        </div>
        <div class="divider"></div>
        <div class="form-group" style="margin-bottom:10px">
          <label>Método de pago</label>
          <select name="id_metodo">
            <?php foreach ($metodos as $m): ?>
              <option value="<?= $m['id_metodo'] ?>"><?= htmlspecialchars($m['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group" style="margin-bottom:14px">
          <label>Cliente (opcional)</label>
          <select name="id_cliente">
            <option value="">Sin cliente</option>
            <?php foreach ($clientes as $c): ?>
              <option value="<?= $c['id_cliente'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" id="btn-cobrar" class="btn btn-success" disabled
          style="width:100%;justify-content:center;padding:12px;font-size:15px">
          Cobrar
        </button>
      </div>
    </div>
  </form>

  <div class="divider"></div>
  <div id="tab-historial">
    <div class="card-title">Últimas ventas</div>
    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Fecha</th>
              <th>Cajero</th>
              <th>Cliente</th>
              <th>Total</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($ventas as $v): ?>
              <tr>
                <td><span style="font-family:var(--mono)">#<?= $v['id_venta'] ?></span></td>
                <td><?= date('d/m/Y H:i', strtotime($v['fecha'])) ?></td>
                <td><?= htmlspecialchars($v['cajero']) ?></td>
                <td><?= $v['cliente'] ? htmlspecialchars($v['cliente']) : '<span style="color:var(--muted)">—</span>' ?>
                </td>
                <td><strong style="font-family:var(--mono)">$<?= number_format($v['total'], 2) ?></strong></td>
                <td><a href="<?= BASE_URL ?>venta_detalle.php?id=<?= $v['id_venta'] ?>"
                    class="btn btn-outline btn-sm">Ver</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <script src="https://unpkg.com/@zxing/library@latest/umd/index.min.js"></script>
  <script src="<?= BASE_URL ?>scanner.js?v=3"></script>
  <script>
    function filterCat(cat) {
      document.querySelectorAll('.pos-product-card').forEach(c => {
        c.style.display = (!cat || c.dataset.cat === cat) ? '' : 'none';
      });
    }

    // ── Abrir escáner de cámara para ventas ──
    function openPosScanner() {
      BarcodeScanner.open(function (barcode) {
        handleBarcodeResult(barcode);
      });
    }

    // ── Cuando llega un código (de cámara o pistola USB) ──
    function handleBarcodeResult(code) {
      code = code.trim();
      if (!code) return;

      // 1. Buscar entre los productos cargados en la página por código de barras
      const card = document.querySelector(`.pos-product-card[data-barras="${CSS.escape(code)}"]`);
      if (card) {
        card.click();
        flashBarcodeFound(code, card.dataset.name);
        return;
      }

      // 2. Si no lo encuentra localmente, hacer búsqueda por nombre/código igual
      const searchInput = document.getElementById('pos-search-input');
      if (searchInput) {
        searchInput.value = code;
        posSearch(code);
        searchInput.focus();
      }
      showBarcodeNotFound(code);
    }

    function flashBarcodeFound(code, name) {
      const el = document.getElementById('barcode-feedback');
      if (!el) return;
      el.innerHTML = `Producto agregado: <strong>${name}</strong> <span style="opacity:.6">(${code})</span>`;
      el.style.background = '#d1fae5'; el.style.color = '#065f46'; el.style.borderColor = '#6ee7b7';
      el.style.display = 'flex';
      clearTimeout(el._timer);
      el._timer = setTimeout(() => el.style.display = 'none', 3000);
    }

    function showBarcodeNotFound(code) {
      const el = document.getElementById('barcode-feedback');
      if (!el) return;
      el.innerHTML = `Código <strong>${code}</strong> no encontrado en productos. Busca arriba ↑`;
      el.style.background = '#fef3c7'; el.style.color = '#92400e'; el.style.borderColor = '#fcd34d';
      el.style.display = 'flex';
      clearTimeout(el._timer);
      el._timer = setTimeout(() => el.style.display = 'none', 4000);
    }

    // ── Soporte para pistola USB/Bluetooth ──
    // Las pistolas mandan teclas rápidas seguidas de Enter
    (function () {
      let buffer = '';
      let timer;
      document.addEventListener('keydown', function (e) {
        // Solo capturar si el foco no está en un input de texto editable
        const tag = document.activeElement.tagName;
        const isEditable = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT';

        // Si está en el input de búsqueda del POS, no interceptar
        if (document.activeElement.id === 'pos-search-input') return;

        if (isEditable) return;

        if (e.key === 'Enter') {
          if (buffer.length >= 3) {
            handleBarcodeResult(buffer);
          }
          buffer = '';
          clearTimeout(timer);
          return;
        }

        if (e.key.length === 1) {
          buffer += e.key;
          clearTimeout(timer);
          // Si no hay Enter en 100ms, limpiar buffer (no es pistola)
          timer = setTimeout(() => { buffer = ''; }, 150);
        }
      });
    })();
  </script>

  <?php ?>
</div><!-- .main-body -->
<?php require_once __DIR__ . '/includes/footer.php'; ?>