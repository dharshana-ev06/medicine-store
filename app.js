// ============================================================
//  Online Medicine Store — Main JavaScript (app.js)
// ============================================================

/* ---------- Utility helpers ---------- */
const $ = (sel, ctx = document) => ctx.querySelector(sel);
const $$ = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];
const apiBase = '/php/';

async function api(endpoint, data = null) {
  const opts = { headers: { 'Content-Type': 'application/json' } };
  if (data) { opts.method = 'POST'; opts.body = JSON.stringify(data); }
  const res = await fetch(apiBase + endpoint, opts);
  return res.json();
}

/* ---------- Toast Notifications ---------- */
(function initToast() {
  const el = document.createElement('div');
  el.id = 'toast-container';
  el.style.cssText = 'position:fixed;bottom:1.5rem;right:1.5rem;z-index:9999;display:flex;flex-direction:column;gap:.5rem;';
  document.body.appendChild(el);
})();

function showToast(msg, type = 'info') {
  const colors = { success: '#10b981', danger: '#ef4444', info: '#2563eb', warning: '#f59e0b' };
  const icons  = { success: '✓', danger: '✕', info: 'ℹ', warning: '⚠' };
  const t = document.createElement('div');
  t.style.cssText = `background:${colors[type]};color:#fff;padding:.85rem 1.3rem;border-radius:10px;
    font-family:Inter,sans-serif;font-size:.9rem;font-weight:600;box-shadow:0 4px 20px rgba(0,0,0,.2);
    display:flex;align-items:center;gap:.6rem;transform:translateX(120%);transition:transform .3s ease;min-width:240px;`;
  t.innerHTML = `<span>${icons[type]}</span><span>${msg}</span>`;
  document.getElementById('toast-container').appendChild(t);
  requestAnimationFrame(() => { t.style.transform = 'translateX(0)'; });
  setTimeout(() => { t.style.transform = 'translateX(120%)'; setTimeout(() => t.remove(), 320); }, 3200);
}

/* ---------- Cart Badge ---------- */
async function updateCartBadge() {
  const badge = document.getElementById('cart-count');
  if (!badge) return;
  const data = await api('cart.php?action=count').catch(() => ({ count: 0 }));
  badge.textContent = data.count || 0;
  badge.style.display = data.count > 0 ? 'flex' : 'none';
}

/* ---------- Add to Cart ---------- */
async function addToCart(medicineId, qty = 1) {
  const btn = document.querySelector(`[data-id="${medicineId}"]`);
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...'; }

  const data = await api('cart.php', { action: 'add', medicine_id: medicineId, quantity: qty });

  if (btn) {
    btn.disabled = false;
    btn.innerHTML = btn.dataset.originalText || '<i class="fas fa-cart-plus"></i> Add to Cart';
  }

  if (data.success) {
    showToast('Added to cart!', 'success');
    updateCartBadge();
  } else {
    showToast(data.message || 'Failed to add item. Please log in.', 'danger');
  }
}

/* ---------- Product Search & Filter ---------- */
function initProductFilter() {
  const searchInput = document.getElementById('search-input');
  const categoryPills = $$('.pill[data-category]');
  const cards = $$('.product-card');

  if (!searchInput && !categoryPills.length) return;

  let activeCategory = 'all';

  function filterProducts() {
    const q = searchInput ? searchInput.value.toLowerCase() : '';
    cards.forEach(card => {
      const name = (card.dataset.name || '').toLowerCase();
      const cat  = card.dataset.category || '';
      const matchQ   = name.includes(q);
      const matchCat = activeCategory === 'all' || cat === activeCategory;
      card.closest('.product-col').style.display = (matchQ && matchCat) ? '' : 'none';
    });
  }

  if (searchInput) searchInput.addEventListener('input', filterProducts);

  categoryPills.forEach(pill => {
    pill.addEventListener('click', () => {
      categoryPills.forEach(p => p.classList.remove('active'));
      pill.classList.add('active');
      activeCategory = pill.dataset.category;
      filterProducts();
    });
  });
}

/* ---------- Cart Page ---------- */
function initCartPage() {
  const cartList = document.getElementById('cart-list');
  if (!cartList) return;

  async function loadCart() {
    const data = await api('cart.php?action=list');
    if (!data.items || !data.items.length) {
      cartList.innerHTML = `
        <div class="text-center" style="padding:4rem 1rem">
          <i class="fas fa-shopping-cart" style="font-size:4rem;color:var(--gray-300);margin-bottom:1rem;display:block;"></i>
          <h3>Your cart is empty</h3>
          <p>Browse our products and add items to your cart.</p>
          <a href="products.html" class="btn btn-primary mt-2">Shop Now</a>
        </div>`;
      updateTotal(0); return;
    }

    cartList.innerHTML = data.items.map(item => `
      <div class="cart-item" id="ci-${item.id}">
        <img class="cart-img" src="${item.image || 'images/default.png'}" alt="${item.name}">
        <div class="cart-item-info">
          <div class="cart-item-name">${item.name}</div>
          <div style="color:var(--gray-500);font-size:.85rem;">${item.manufacturer || ''}</div>
        </div>
        <div class="qty-control">
          <button class="qty-btn" onclick="changeQty(${item.medicine_id}, -1, this)">−</button>
          <input class="qty-input" type="number" value="${item.quantity}" min="1" max="99"
                 onchange="setQty(${item.medicine_id}, this.value, this)">
          <button class="qty-btn" onclick="changeQty(${item.medicine_id}, 1, this)">+</button>
        </div>
        <div class="fw-bold text-primary" style="min-width:80px;text-align:right;">
          ₹${((item.sale_price || item.price) * item.quantity).toFixed(2)}
        </div>
        <button class="btn btn-danger btn-sm" onclick="removeFromCart(${item.medicine_id})">
          <i class="fas fa-trash"></i>
        </button>
      </div>`).join('');

    updateTotal(data.total || 0);
  }

  window.changeQty = async (id, delta, btn) => {
    const input = btn.parentElement.querySelector('.qty-input');
    const newQty = Math.max(1, parseInt(input.value) + delta);
    input.value = newQty;
    await setQty(id, newQty);
  };

  window.setQty = async (id, qty) => {
    await api('cart.php', { action: 'update', medicine_id: id, quantity: parseInt(qty) });
    loadCart(); updateCartBadge();
  };

  window.removeFromCart = async (id) => {
    await api('cart.php', { action: 'remove', medicine_id: id });
    showToast('Item removed', 'info');
    loadCart(); updateCartBadge();
  };

  function updateTotal(total) {
    const el = document.getElementById('cart-total');
    if (el) el.textContent = `₹${parseFloat(total).toFixed(2)}`;
  }

  loadCart();
}

/* ---------- Smooth Scroll & Active Nav ---------- */
function initNav() {
  const path = location.pathname.split('/').pop();
  $$('.nav-link').forEach(link => {
    if (link.getAttribute('href') === path) link.classList.add('active');
  });
}

/* ---------- Modal Helpers ---------- */
function openModal(id) {
  const m = document.getElementById(id);
  if (m) { m.classList.add('open'); document.body.style.overflow = 'hidden'; }
}
function closeModal(id) {
  const m = document.getElementById(id);
  if (m) { m.classList.remove('open'); document.body.style.overflow = ''; }
}
// Close on overlay click
$$('.modal-overlay').forEach(ov => {
  ov.addEventListener('click', e => { if (e.target === ov) closeModal(ov.id); });
});

/* ---------- Initialise ---------- */
document.addEventListener('DOMContentLoaded', () => {
  updateCartBadge();
  initProductFilter();
  initCartPage();
  initNav();

  // Animate cards on scroll
  const observer = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        e.target.style.opacity = '1';
        e.target.style.transform = 'translateY(0)';
      }
    });
  }, { threshold: 0.1 });

  $$('.product-card, .card, .stat-card').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'opacity .5s ease, transform .5s ease';
    observer.observe(el);
  });
});
