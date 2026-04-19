/* ================================================================
   BidVault — main.js
   Счётчики, AJAX ставки, уведомления, анимации
   ================================================================ */

'use strict';

/* ─── ВСПОМОГАТЕЛЬНЫЕ ────────────────────────────────────────── */
const $ = id => document.getElementById(id);
const fmt = n => new Intl.NumberFormat('ru-RU').format(Math.round(n)) + ' ₽';

/* ─── ТОСТЫ ──────────────────────────────────────────────────── */
function showToast(msg, type = 'info', duration = 3500) {
  const container = $('toast-container');
  if (!container) return;
  const t = document.createElement('div');
  t.className = `toast toast-${type}`;
  const icons = { success:'✓', error:'✕', warning:'⚠', info:'ℹ' };
  t.innerHTML = `<span>${icons[type] || 'ℹ'}</span><span>${msg}</span>`;
  container.appendChild(t);
  setTimeout(() => {
    t.style.transition = 'opacity .4s, transform .4s';
    t.style.opacity = '0';
    t.style.transform = 'translateX(20px)';
    setTimeout(() => t.remove(), 400);
  }, duration);
}

/* ─── ТАЙМЕРЫ ОБРАТНОГО ОТСЧЁТА ──────────────────────────────── */
function startCountdowns() {
  const els = document.querySelectorAll('[data-end], .countdown[data-end], #lotTimer[data-end]');
  if (!els.length) return;

  function update(el) {
    const endTime = el.dataset.end;
    if (!endTime) return;
    const diff = Math.floor((new Date(endTime.replace(' ','T')) - Date.now()) / 1000);

    if (diff <= 0) {
      el.textContent = 'Завершён';
      el.classList.add('text-danger');
      el.closest('.timer-block')?.classList.add('timer-urgent');
      return;
    }
    const d = Math.floor(diff / 86400);
    const h = Math.floor((diff % 86400) / 3600);
    const m = Math.floor((diff % 3600) / 60);
    const s = diff % 60;
    const pad = n => String(n).padStart(2,'0');

    if (d > 0)      el.textContent = `${d}д ${h}ч`;
    else if (h > 0) el.textContent = `${h}:${pad(m)}:${pad(s)}`;
    else            el.textContent = `${pad(m)}:${pad(s)}`;

    if (diff < 3600) {
      el.classList.add('pulse');
      el.closest('.timer-block')?.classList.add('timer-urgent');
      el.closest('.lot-badge')?.classList.add('lot-badge-urgent');
    }
  }

  els.forEach(el => update(el));
  setInterval(() => els.forEach(el => update(el)), 1000);
}

/* ─── AJAX СТАВКА ─────────────────────────────────────────────── */
function initBidForm() {
  const form   = $('bidForm');
  if (!form) return;

  form.addEventListener('submit', async e => {
    e.preventDefault();
    const btn     = $('bidBtn');
    const amountEl= $('bidAmount');
    const resultEl= $('bidResult');
    const lotId   = parseInt($('lotId')?.value);
    const amount  = parseFloat(amountEl.value);

    if (!amount || amount <= 0) {
      showToast('Введите корректную сумму', 'warning');
      return;
    }

    btn.disabled = true;
    btn.textContent = '⏳ Отправка...';
    resultEl.innerHTML = '';

    try {
      const depth = window.DEPTH || '../';
      const res  = await fetch(depth + 'api/bid.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ lot_id: lotId, amount })
      });
      const data = await res.json();

      if (data.success) {
        // Обновляем цену на странице
        const priceEl = $('currentPrice');
        if (priceEl) {
          priceEl.textContent = data.new_price_fmt;
          priceEl.classList.add('flash');
          setTimeout(() => priceEl.classList.remove('flash'), 700);
        }

        // Обновляем минимальную ставку в форме
        const min = data.new_price + parseFloat(amountEl.min) - parseFloat(amountEl.value);
        amountEl.value = data.new_price + parseFloat(amountEl.step || 100);
        amountEl.min   = data.new_price + parseFloat(amountEl.step || 100);

        // Обновляем баланс
        const hint = form.querySelector('.bid-hint');
        if (hint) hint.innerHTML = `Ваш баланс: <strong>${data.balance_fmt}</strong>`;

        // Добавляем ставку в список
        updateBidsList(data);

        showToast('🏆 Ставка принята! Вы лидируете', 'success');

        resultEl.innerHTML = `<div class="alert alert-success">
          Ставка ${data.new_price_fmt} принята! Вы ведёте торги.
        </div>`;
      } else {
        showToast(data.error || 'Ошибка ставки', 'error');
        resultEl.innerHTML = `<div class="alert alert-error shake">${data.error}</div>`;
        resultEl.querySelector('.shake')?.addEventListener('animationend', () =>
          resultEl.querySelector('.shake')?.classList.remove('shake'));
      }
    } catch (err) {
      showToast('Ошибка соединения', 'error');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Сделать ставку 🔨';
    }
  });
}

function updateBidsList(data) {
  const list = $('bidsList');
  if (!list) return;

  // Снимаем top-статус у предыдущего лидера
  list.querySelector('.bid-item-top')?.classList.remove('bid-item-top');

  const name = document.querySelector('.user-name')?.textContent || 'Вы';
  const now  = new Date();
  const pad  = n => String(n).padStart(2,'0');
  const time = `${pad(now.getDate())}.${pad(now.getMonth()+1)} ${pad(now.getHours())}:${pad(now.getMinutes())}`;

  const item = document.createElement('div');
  item.className = 'bid-item bid-item-top';
  item.style.animation = 'fadeUp .3s ease';
  item.innerHTML = `
    <div class="bid-user">
      <span class="bid-avatar">${name[0]}</span>
      <span>${name}</span>
    </div>
    <div class="bid-right">
      <span class="bid-amount">${data.new_price_fmt}</span>
      <span class="bid-time">${time}</span>
    </div>`;
  list.prepend(item);

  // Обновляем бейдж
  const badge = list.closest('.bids-history')?.querySelector('.badge');
  if (badge) badge.textContent = (parseInt(badge.textContent)||0) + 1;
}

/* ─── WATCHLIST ───────────────────────────────────────────────── */
function initWatchBtn() {
  const btn = $('watchBtn');
  if (!btn) return;

  btn.addEventListener('click', async () => {
    const lotId = parseInt(btn.dataset.lot);
    try {
      const depth = window.DEPTH || '../';
      const res  = await fetch(depth + 'api/watchlist.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ lot_id: lotId })
      });
      const data = await res.json();
      if (data.success) {
        const added = data.action === 'added';
        btn.textContent = added ? '❤️ В избранном' : '🤍 В избранное';
        btn.classList.toggle('watched', added);
        showToast(added ? 'Добавлено в избранное' : 'Удалено из избранного', 'info');
      }
    } catch (e) {
      showToast('Ошибка', 'error');
    }
  });
}

/* ─── УВЕДОМЛЕНИЯ ─────────────────────────────────────────────── */
function initNotifications() {
  const btn      = $('notifBtn');
  const dropdown = $('notifDropdown');
  if (!btn || !dropdown) return;

  let loaded = false;

  const depth = window.DEPTH || '../';
  const render = (data) => {
    if (!data.notifications.length) {
      dropdown.innerHTML = '<div class="notif-empty">Нет уведомлений</div>';
      return;
    }

    dropdown.innerHTML = `
      <div class="notif-actions">
        <button type="button" id="notifMarkReadBtn" class="notif-action-btn">Прочитать всё</button>
        <button type="button" id="notifClearAllBtn" class="notif-action-btn notif-action-danger">Очистить всё</button>
      </div>
      ${data.notifications.map(n => `
        <div class="notif-item ${n.is_read ? '' : 'unread'}" data-id="${n.id}">
          <div class="notif-msg">${n.message}</div>
          <div class="notif-time">${formatDate(n.created_at)}</div>
          <button type="button" class="notif-remove" data-id="${n.id}" aria-label="Удалить">✕</button>
        </div>`).join('')}
    `;
  };

  const refresh = async () => {
    try {
      const res  = await fetch(depth + 'api/notifications.php');
      const data = await res.json();
      render(data);

      const oldBadge = btn.querySelector('.notif-badge');
      if (data.unread > 0) {
        if (!oldBadge) {
          const b = document.createElement('span');
          b.className = 'notif-badge';
          b.textContent = data.unread;
          btn.appendChild(b);
        } else {
          oldBadge.textContent = data.unread;
        }
      } else {
        oldBadge?.remove();
      }
    } catch {
      dropdown.innerHTML = '<div class="notif-empty">Ошибка загрузки</div>';
    }
  };

  btn.addEventListener('click', async e => {
    e.stopPropagation();
    dropdown.classList.toggle('open');

    if (dropdown.classList.contains('open') && !loaded) {
      loaded = true;
      await refresh();
    }
  });

  dropdown.addEventListener('click', async e => {
    const target = e.target;
    if (!(target instanceof HTMLElement)) return;

    if (target.id === 'notifMarkReadBtn') {
      await fetch(depth + 'api/notifications.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'mark_all_read' })
      });
      await refresh();
      return;
    }

    if (target.id === 'notifClearAllBtn') {
      await fetch(depth + 'api/notifications.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'clear_all' })
      });
      await refresh();
      return;
    }

    if (target.classList.contains('notif-remove')) {
      const id = Number(target.dataset.id || '0');
      if (!id) return;
      await fetch(depth + 'api/notifications.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete_one', id })
      });
      await refresh();
    }
  });

  document.addEventListener('click', e => {
    if (!btn.contains(e.target) && !dropdown.contains(e.target))
      dropdown.classList.remove('open');
  });
}

function formatDate(str) {
  if (!str) return '';
  const d = new Date(str.replace(' ','T'));
  const now = new Date();
  const diff = (now - d) / 1000;
  if (diff < 60)   return 'только что';
  if (diff < 3600) return `${Math.floor(diff/60)} мин. назад`;
  if (diff < 86400)return `${Math.floor(diff/3600)} ч. назад`;
  return `${String(d.getDate()).padStart(2,'0')}.${String(d.getMonth()+1).padStart(2,'0')}`;
}

/* ─── МЕНЮ ПОЛЬЗОВАТЕЛЯ ───────────────────────────────────────── */
function initUserMenu() {
  const btn      = $('userBtn');
  const dropdown = $('userDropdown');
  if (!btn || !dropdown) return;

  btn.addEventListener('click', e => {
    e.stopPropagation();
    dropdown.classList.toggle('open');
    $('notifDropdown')?.classList.remove('open');
  });
  document.addEventListener('click', () => dropdown.classList.remove('open'));
}

/* ─── БУРГЕР МЕНЮ ─────────────────────────────────────────────── */
function initBurger() {
  const btn  = $('burger');
  const menu = $('mobileMenu');
  if (!btn || !menu) return;
  btn.addEventListener('click', () => {
    menu.classList.toggle('open');
    const spans = btn.querySelectorAll('span');
    const open  = menu.classList.contains('open');
    spans[0].style.transform = open ? 'rotate(45deg) translate(5px,5px)' : '';
    spans[1].style.opacity   = open ? '0' : '1';
    spans[2].style.transform = open ? 'rotate(-45deg) translate(5px,-5px)' : '';
  });
}

/* ─── INTERSECTION OBSERVER (fade-in при скролле) ─────────────── */
function initScrollAnimations() {
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.animationPlayState = 'running';
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1 });

  document.querySelectorAll('.animate-fadeUp:not(.anim-on-load)').forEach(el => {
    el.style.animationPlayState = 'paused';
    observer.observe(el);
  });
}

/* ─── ЧАСТИЦЫ (hero) ──────────────────────────────────────────── */
function initParticles() {
  const container = $('particles');
  if (!container) return;
  const count = 18;
  for (let i = 0; i < count; i++) {
    const p = document.createElement('div');
    p.className = 'particle';
    const size = Math.random() * 4 + 2;
    p.style.cssText = `
      left: ${Math.random()*100}%;
      top: ${20 + Math.random()*70}%;
      width: ${size}px; height: ${size}px;
      animation-duration: ${4 + Math.random()*6}s;
      animation-delay: ${Math.random()*5}s;
      opacity: ${.3 + Math.random()*.5};
      background: ${Math.random() > .5 ? 'var(--accent-light)' : 'var(--gold)'};
    `;
    container.appendChild(p);
  }
}

/* ─── FLASH АВТО-СКРЫТИЕ ──────────────────────────────────────── */
function initFlash() {
  document.querySelectorAll('.flash').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .5s, transform .5s';
      el.style.opacity = '0';
      el.style.transform = 'translateY(-10px)';
      setTimeout(() => el.remove(), 500);
    }, 4000);
  });
}

/* ─── ПОКАЗАТЬ/СКРЫТЬ ПАРОЛЬ ──────────────────────────────────── */
function initPasswordToggle() {
  document.querySelectorAll('.toggle-pass').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.target);
      if (!input) return;
      input.type = input.type === 'password' ? 'text' : 'password';
      btn.textContent = input.type === 'password' ? '👁' : '🙈';
    });
  });
}

/* ─── ИНИЦИАЛИЗАЦИЯ ───────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  initBurger();
  initUserMenu();
  initNotifications();
  initBidForm();
  initWatchBtn();
  startCountdowns();
  initParticles();
  initScrollAnimations();
  initFlash();
  initPasswordToggle();
});
