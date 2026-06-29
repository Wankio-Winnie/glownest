/* ═══════════════════════════════════════════════════════════
   GlowNest — App JS
   ═══════════════════════════════════════════════════════════ */

const BASE = 'php/';

// ── Toast Notifications ───────────────────────────────────────
const toastContainer = (() => {
  const el = document.createElement('div');
  el.className = 'toast-container';
  document.body.appendChild(el);
  return el;
})();

function showToast(message, type = '', duration = 3000) {
  const t = document.createElement('div');
  t.className = 'toast' + (type ? ' ' + type : '');
  t.textContent = message;
  toastContainer.appendChild(t);
  setTimeout(() => {
    t.style.animation = 'toast-out .3s ease forwards';
    t.addEventListener('animationend', () => t.remove());
  }, duration);
}

// ── Fetch Helpers ─────────────────────────────────────────────
// Set redirectOnAuth=false to suppress the login redirect (e.g. session checks on public pages)
async function apiFetch(endpoint, options = {}, redirectOnAuth = true) {
  try {
    const res = await fetch(BASE + endpoint, {
      credentials: 'include',
      ...options,
    });
    const data = await res.json();
    if (redirectOnAuth && !data.success && data.error === 'unauthenticated') {
      window.location.href = 'login.html?redirect=' + encodeURIComponent(window.location.pathname);
      return null;
    }
    return data;
  } catch (err) {
    console.error('API error', endpoint, err);
    return null;
  }
}

async function apiPost(endpoint, body) {
  return apiFetch(endpoint, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body),
  });
}

// ── Session Check ─────────────────────────────────────────────
// Never redirects — callers decide what to do when unauthenticated
async function getSession() {
  const res = await apiFetch('check_session.php', {}, false);
  return res && res.success ? res.data : null;
}

// ── Navbar Init ───────────────────────────────────────────────
async function initNavbar() {
  const session = await getSession();
  const authArea = document.getElementById('nav-auth');
  const userArea = document.getElementById('nav-user');
  const cartBadge = document.getElementById('cart-badge');
  const notifBadge = document.getElementById('notif-badge');

  if (authArea && userArea) {
    if (session) {
      authArea.style.display = 'none';
      userArea.style.display = 'flex';
      const nameEl = document.getElementById('nav-username');
      if (nameEl) nameEl.textContent = session.full_name.split(' ')[0];
    } else {
      authArea.style.display = 'flex';
      userArea.style.display = 'none';
    }
  }

  // Cart count
  if (cartBadge && session) {
    const cart = await apiFetch('cart_get.php');
    if (cart && cart.success) {
      const count = cart.data.count;
      cartBadge.textContent = count;
      cartBadge.classList.toggle('hidden', count === 0);
    }
  }

  // Notif count
  if (notifBadge && session) {
    const notifs = await apiFetch('notifications_get.php');
    if (notifs && notifs.success) {
      const unread = notifs.data.unread;
      notifBadge.textContent = unread;
      notifBadge.classList.toggle('hidden', unread === 0);
    }
  }
}

// ── Hamburger Menu ────────────────────────────────────────────
function initHamburger() {
  const btn = document.getElementById('hamburger');
  const menu = document.getElementById('mobile-nav');
  if (!btn || !menu) return;
  btn.addEventListener('click', () => {
    btn.classList.toggle('open');
    menu.classList.toggle('open');
  });
}

// ── Back To Top ───────────────────────────────────────────────
function initBackToTop() {
  const btn = document.getElementById('back-to-top');
  if (!btn) return;
  window.addEventListener('scroll', () => {
    btn.classList.toggle('visible', window.scrollY > 400);
  });
  btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
}

// ── Splash Screen ─────────────────────────────────────────────
function initSplash() {
  const splash = document.getElementById('splash');
  if (!splash) return;
  setTimeout(() => splash.classList.add('hidden'), 1500);
}

// ── Tabs ──────────────────────────────────────────────────────
function initTabs(containerSelector) {
  const containers = document.querySelectorAll(containerSelector || '.tabs-container');
  containers.forEach(container => {
    const tabs = container.querySelectorAll('.tab');
    const panels = container.querySelectorAll('.tab-panel');
    tabs.forEach(tab => {
      tab.addEventListener('click', () => {
        tabs.forEach(t => t.classList.remove('active'));
        panels.forEach(p => p.classList.remove('active'));
        tab.classList.add('active');
        const target = document.getElementById(tab.dataset.tab);
        if (target) target.classList.add('active');
        // Fire custom event for lazy loading
        tab.dispatchEvent(new CustomEvent('tab:activated', { bubbles: true }));
      });
    });
  });
}

// ── Add to Cart ───────────────────────────────────────────────
async function addToCart(btn) {
  btn.disabled = true;
  const original = btn.innerHTML;
  btn.innerHTML = '⏳ Adding…';

  const session = await getSession();
  if (!session) {
    window.location.href = 'login.html';
    return;
  }

  const payload = {
    item_type:  btn.dataset.type,
    item_id:    btn.dataset.id,
    item_name:  btn.dataset.name,
    unit_price: parseFloat(btn.dataset.price),
    quantity:   1,
  };

  const res = await apiPost('cart_add.php', payload);
  if (res && res.success) {
    showToast('Added to cart! 🛒', 'success');
    // Update cart badge
    const badge = document.getElementById('cart-badge');
    if (badge) {
      const cur = parseInt(badge.textContent) || 0;
      badge.textContent = cur + 1;
      badge.classList.remove('hidden');
    }
    btn.innerHTML = '✓ Added';
    setTimeout(() => { btn.innerHTML = original; btn.disabled = false; }, 2000);
  } else {
    showToast(res?.error || 'Could not add to cart', 'error');
    btn.innerHTML = original;
    btn.disabled = false;
  }
}

// ── Render Service/Product Card ───────────────────────────────
function renderItemCard(item, type) {
  const emoji = type === 'service' ? categoryEmoji(item.category) : productEmoji(item.category);
  const imgHtml = item.image_url
    ? `<img class="card-img" src="${escHtml(item.image_url)}" alt="${escHtml(item.name)}" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">`
    + `<div class="card-img-placeholder" style="display:none">${emoji}</div>`
    : `<div class="card-img-placeholder">${emoji}</div>`;

  return `
    <div class="service-card">
      ${imgHtml}
      <div class="card-body">
        <div class="card-cat">${escHtml(item.category)}</div>
        <div class="card-name">${escHtml(item.name)}</div>
        <div class="card-desc">${escHtml(item.description || '')}</div>
        <div class="card-footer">
          <span class="price">KSh ${Number(item.price).toLocaleString()}</span>
          <button class="btn btn-primary btn-sm"
            onclick="addToCart(this)"
            data-type="${type}"
            data-id="${item.id}"
            data-name="${escHtml(item.name)}"
            data-price="${item.price}">
            🛒 Add
          </button>
        </div>
      </div>
    </div>`;
}

// ── Render Provider Card ──────────────────────────────────────
function renderProviderCard(p, compact = false) {
  const stars = renderStars(parseFloat(p.rating) || 0);
  return `
    <div class="provider-card">
      <img class="provider-avatar" src="${escHtml(p.profile_image || '')}"
           alt="${escHtml(p.full_name)}"
           onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(p.full_name)}&background=FCE4EC&color=C2185B&size=80'">
      <div class="provider-name">${escHtml(p.full_name)}</div>
      <div class="provider-specialty">${escHtml(p.specialty || '')}</div>
      ${!compact ? `<div class="provider-bio">${escHtml(p.bio || '')}</div>` : ''}
      <div class="stars">${stars} <span class="rating-val">${Number(p.rating).toFixed(1)}</span></div>
      <a href="messages.html?provider_id=${p.id}&name=${encodeURIComponent(p.full_name)}"
         class="btn btn-outline btn-sm w-100">💬 Message</a>
    </div>`;
}

function renderStars(rating) {
  let html = '';
  for (let i = 1; i <= 5; i++) {
    html += i <= Math.round(rating) ? '★' : '☆';
  }
  return html;
}

// ── Skeleton Cards ────────────────────────────────────────────
function renderSkeletons(count = 4) {
  return Array.from({ length: count }, () =>
    `<div class="skeleton skeleton-card"></div>`).join('');
}

// ── Category emoji map ────────────────────────────────────────
function categoryEmoji(cat) {
  const map = {
    'Hairstyler': '💆‍♀️',
    'Pedicure & Manicure': '💅',
    'Haircut': '✂️',
    'Waxing': '🪮',
    'Spa & Steaming': '🧖‍♀️',
    'Massage': '💆',
  };
  return map[cat] || '✨';
}

function productEmoji(cat) {
  const map = {
    'Hair Products': '🧴',
    'Nail Products': '💅',
    'Hair / Braids': '💇‍♀️',
  };
  return map[cat] || '🛍️';
}

// ── HTML Escape ───────────────────────────────────────────────
function escHtml(str) {
  return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── Date Formatter ────────────────────────────────────────────
function fmtDate(dateStr) {
  if (!dateStr) return '';
  return new Date(dateStr).toLocaleDateString('en-KE', { day: 'numeric', month: 'short', year: 'numeric' });
}
function fmtDateTime(dateStr) {
  if (!dateStr) return '';
  return new Date(dateStr).toLocaleString('en-KE', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
}

// ── URL Params ────────────────────────────────────────────────
function getParam(name) {
  return new URLSearchParams(window.location.search).get(name) || '';
}

// ── Global Init ───────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  initSplash();
  initNavbar();
  initHamburger();
  initBackToTop();
  initTabs();
});
