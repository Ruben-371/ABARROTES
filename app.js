// Modal helpers
function openModal(id) {
  document.getElementById(id).classList.add('open');
}
function closeModal(id) {
  document.getElementById(id).classList.remove('open');
  const form = document.querySelector('#' + id + ' form');
  if (form) form.reset();
}
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
  }
});

// Confirm delete
function confirmDelete(msg) {
  return confirm(msg || '¿Seguro que deseas eliminar este registro?');
}

// Live table search
function liveSearch(inputId, tableId) {
  const input = document.getElementById(inputId);
  if (!input) return;
  input.addEventListener('input', () => {
    const q = input.value.toLowerCase();
    document.querySelectorAll('#' + tableId + ' tbody tr').forEach(tr => {
      tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}

// Format currency
function fmt(n) {
  return '$' + parseFloat(n || 0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

// POS / Cart logic
const cart = [];

function addToCart(id, name, price, stock) {
  const existing = cart.find(i => i.id === id);
  if (existing) {
    if (existing.qty >= stock) { alert('Sin stock suficiente'); return; }
    existing.qty++;
  } else {
    if (stock <= 0) { alert('Sin stock suficiente'); return; }
    cart.push({ id, name, price: parseFloat(price), qty: 1, stock: parseInt(stock) });
  }
  renderCart();
}

function changeQty(id, delta) {
  const item = cart.find(i => i.id === id);
  if (!item) return;
  if (delta > 0 && item.qty + delta > item.stock) {
    alert('Sin stock suficiente');
    return;
  }
  item.qty += delta;
  if (item.qty <= 0) cart.splice(cart.indexOf(item), 1);
  renderCart();
}

function renderCart() {
  const container = document.getElementById('cart-items');
  const totalEl = document.getElementById('cart-total');
  const btnEl = document.getElementById('btn-cobrar');
  if (!container) return;

  if (cart.length === 0) {
    container.innerHTML = '<p style="color:var(--muted);text-align:center;padding:30px 0;font-size:13px;">Agrega productos al carrito</p>';
    if (totalEl) totalEl.textContent = '$0.00';
    if (btnEl) btnEl.disabled = true;
    return;
  }

  container.innerHTML = cart.map(item => `
    <div class="cart-item">
      <div class="cart-item-name">${item.name}</div>
      <div class="cart-item-qty">
        <button onclick="changeQty(${item.id},-1)">−</button>
        <span>${item.qty}</span>
        <button onclick="changeQty(${item.id},1)">+</button>
      </div>
      <div class="cart-item-sub">${fmt(item.price * item.qty)}</div>
    </div>
  `).join('');

  const total = cart.reduce((s, i) => s + i.price * i.qty, 0);
  if (totalEl) totalEl.textContent = fmt(total);
  if (btnEl) btnEl.disabled = false;

  // sync hidden inputs
  document.getElementById('cart-data').value = JSON.stringify(cart);
}

// POS search
function posSearch(q) {
  q = q.toLowerCase();
  document.querySelectorAll('.pos-product-card').forEach(card => {
    const nameMatch = card.dataset.name.toLowerCase().includes(q);
    const barcode = card.dataset.barras ? card.dataset.barras.toLowerCase() : '';
    const codeMatch = barcode.includes(q);
    card.style.display = (nameMatch || codeMatch) ? '' : 'none';
  });
}