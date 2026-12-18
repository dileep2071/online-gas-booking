/* GasConnect browser interactions — no libraries, CDNs, or external requests. */
(() => {
  'use strict';

  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));
  const money = (value) => `₹${Number(value || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  const statusClass = (status) => ({
    delivered: 'success', paid: 'success', active: 'success', read: 'success', replied: 'success',
    confirmed: 'info', packed: 'info', processing: 'info',
    out_for_delivery: 'warning', pending: 'warning', new: 'warning',
    cancelled: 'danger', failed: 'danger', blocked: 'danger',
    refunded: 'secondary'
  }[status] || 'neutral');
  const label = (status) => String(status || '').replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());

  function initNavigation() {
    const toggle = $('[data-nav-toggle]');
    const nav = $('[data-nav]');
    if (!toggle || !nav) return;
    const close = () => {
      nav.classList.remove('open');
      toggle.setAttribute('aria-expanded', 'false');
    };
    toggle.addEventListener('click', () => {
      const open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(open));
    });
    $$('a', nav).forEach((link) => link.addEventListener('click', close));
    document.addEventListener('click', (event) => {
      if (!nav.contains(event.target) && !toggle.contains(event.target)) close();
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') close();
    });
  }

  function initFlashes() {
    $$('[data-flash]').forEach((flash) => {
      const dismiss = () => {
        flash.style.opacity = '0';
        flash.style.transform = 'translateY(-8px)';
        window.setTimeout(() => flash.remove(), 180);
      };
      const button = $('[data-dismiss]', flash);
      if (button) button.addEventListener('click', dismiss);
      window.setTimeout(dismiss, 6500);
    });
  }

  function initBackToTop() {
    const button = $('[data-back-top]');
    if (!button) return;
    const update = () => button.classList.toggle('visible', window.scrollY > 500);
    window.addEventListener('scroll', update, { passive: true });
    update();
    button.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
  }

  function initPasswords() {
    $$('[data-password-toggle]').forEach((button) => {
      button.addEventListener('click', () => {
        const input = $('input', button.parentElement);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.textContent = show ? 'Hide' : 'Show';
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      });
    });
    const password = $('[data-register-password]');
    const confirmation = $('[data-register-confirmation]');
    if (password && confirmation) {
      const validate = () => confirmation.setCustomValidity(
        confirmation.value && confirmation.value !== password.value ? 'The password confirmation does not match.' : ''
      );
      password.addEventListener('input', validate);
      confirmation.addEventListener('input', validate);
    }
  }

  function initDemoLogins() {
    const accounts = {
      customer: { email: 'student@example.com', password: 'Student@123' },
      admin: { email: 'admin@gasconnect.local', password: 'Admin@123' }
    };
    $$('[data-demo-login]').forEach((button) => {
      button.addEventListener('click', () => {
        const account = accounts[button.dataset.demoLogin];
        const form = button.closest('.auth-card')?.querySelector('form');
        if (!account || !form) return;
        const email = $('[data-login-email]', form);
        const password = $('[data-login-password]', form);
        if (email) email.value = account.email;
        if (password) password.value = account.password;
        form.requestSubmit();
      });
    });
  }

  function initTrackingShortcuts() {
    $$('[data-fill-track]').forEach((button) => {
      button.addEventListener('click', () => {
        const form = button.closest('form') || button.closest('.track-form-card')?.querySelector('form');
        if (!form) return;
        const value = button.dataset.fillTrack;
        const isIdentity = value.includes('@') || /^[0-9+ -]+$/.test(value);
        const input = form.elements.namedItem(isIdentity ? 'identity' : 'reference');
        if (input) {
          input.value = value;
          input.focus();
        }
      });
    });
  }

  function initConfirmations() {
    $$('form[data-confirm]').forEach((form) => {
      form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm || 'Are you sure?')) {
          event.preventDefault();
          event.stopImmediatePropagation();
        }
      });
    });
  }

  function initAutoSubmit() {
    $$('[data-auto-submit]').forEach((select) => {
      select.addEventListener('change', () => select.form?.requestSubmit());
    });
  }

  function initBookingCalculator() {
    const form = $('[data-booking-form]');
    if (!form) return;
    const quantity = $('[data-booking-quantity]', form);
    const date = form.elements.namedItem('preferred_date');
    const slot = form.elements.namedItem('delivery_slot');
    const fee = Number(form.dataset.deliveryFee || 0);
    const feeOutput = $('[data-summary-fee]', form);
    if (feeOutput) feeOutput.textContent = money(fee);

    const update = () => {
      const selected = $('[data-cylinder-option]:checked', form);
      $$('.cylinder-option', form).forEach((option) => {
        option.classList.toggle('selected', $('input', option)?.checked || false);
      });
      const count = Math.max(1, Math.min(10, Number(quantity?.value || 1)));
      const unitPrice = selected ? Number(selected.dataset.price || 0) : 0;
      const name = $('[data-summary-name]', form);
      const quantityOutput = $('[data-summary-quantity]', form);
      const priceOutput = $('[data-summary-price]', form);
      const totalOutput = $('[data-summary-total]', form);
      if (name) name.textContent = selected ? selected.dataset.cylinderName : 'Select a cylinder';
      if (quantityOutput) quantityOutput.textContent = `Quantity: ${count}`;
      if (priceOutput) priceOutput.textContent = money(unitPrice * count);
      if (totalOutput) totalOutput.textContent = money(selected ? unitPrice * count + fee : 0);
      const dateOutput = $('[data-summary-date]', form);
      const slotOutput = $('[data-summary-slot]', form);
      if (dateOutput && date?.value) {
        const parsed = new Date(`${date.value}T00:00:00`);
        dateOutput.textContent = Number.isNaN(parsed.getTime()) ? date.value : parsed.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
      }
      if (slotOutput && slot) slotOutput.textContent = slot.value;
    };
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
  }

  function initAvatarValidation() {
    const input = $('[data-avatar-input]');
    if (!input) return;
    input.addEventListener('change', () => {
      const file = input.files?.[0];
      if (!file) return;
      const allowed = ['image/jpeg', 'image/png', 'image/webp'];
      if (!allowed.includes(file.type) || file.size > 2 * 1024 * 1024) {
        window.alert('Please choose a JPG, PNG, or WebP image smaller than 2 MB.');
        input.value = '';
      }
    });
  }

  function renderTimeline(container, events) {
    if (!container) return;
    container.replaceChildren();
    events.forEach((event) => {
      const item = document.createElement('div');
      item.className = 'timeline-item';
      const dot = document.createElement('span');
      dot.className = 'timeline-dot';
      const body = document.createElement('div');
      const title = document.createElement('strong');
      title.textContent = event.label || label(event.status);
      const note = document.createElement('p');
      note.textContent = event.note || 'Status updated';
      const date = document.createElement('small');
      date.textContent = event.date || '';
      body.append(title, note, date);
      item.append(dot, body);
      container.append(item);
    });
  }

  function updateTrackingProgress(root, status) {
    const progress = $('.track-progress', root);
    if (!progress) return;
    const statuses = ['pending', 'confirmed', 'packed', 'out_for_delivery', 'delivered'];
    const current = statuses.indexOf(status);
    $$('.track-step', progress).forEach((step, index) => {
      const complete = current >= index;
      step.classList.toggle('complete', complete);
      const circle = $('span', step);
      if (circle) circle.textContent = current > index ? '✓' : '';
    });
  }

  async function fetchJson(url) {
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 10000);
    try {
      const response = await fetch(url, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
        cache: 'no-store',
        signal: controller.signal
      });
      if (!response.ok) throw new Error(`Request failed: ${response.status}`);
      return await response.json();
    } finally {
      window.clearTimeout(timeout);
    }
  }

  function initLiveBookings() {
    $$('[data-live-booking]').forEach((root) => {
      let busy = false;
      const refresh = async () => {
        if (busy || document.hidden || !root.dataset.apiUrl) return;
        busy = true;
        try {
          const data = await fetchJson(root.dataset.apiUrl);
          if (!data.success || !data.booking) return;
          const booking = data.booking;
          $$('[data-booking-status]', root).forEach((badge) => {
            const large = badge.classList.contains('badge-lg') ? 'badge-lg ' : '';
            badge.className = `badge ${large}badge-${booking.status_class || statusClass(booking.status)}`;
            badge.textContent = booking.status_label || label(booking.status);
          });
          $$('[data-booking-status-text]', root).forEach((node) => { node.textContent = booking.status_label || label(booking.status); });
          $$('[data-booking-payment]', root).forEach((node) => { node.textContent = booking.payment_label || label(booking.payment_status); });
          $$('[data-booking-payment-badge]', root).forEach((badge) => {
            badge.className = `badge badge-${statusClass(booking.payment_status)}`;
            badge.textContent = booking.payment_label || label(booking.payment_status);
          });
          $$('[data-booking-updated]', root).forEach((node) => { node.textContent = booking.updated_at || ''; });
          $$('[data-booking-timeline]', root).forEach((timeline) => renderTimeline(timeline, data.history || []));
          updateTrackingProgress(root, booking.status);
          root.dataset.lastStatus = booking.status;
        } catch (error) {
          // A temporary local-server interruption should not break the page.
          console.warn('GasConnect live update paused:', error.message);
        } finally {
          busy = false;
        }
      };
      window.setInterval(refresh, 8000);
      window.setTimeout(refresh, 2500);
    });
  }

  function adminRow(booking) {
    const row = document.createElement('tr');
    const values = [
      { text: booking.booking_ref, className: 'mono', strong: true, subtitle: booking.created_at },
      { text: booking.customer_name },
      { text: money(booking.total_amount), strong: true }
    ];
    values.forEach((value) => {
      const cell = document.createElement('td');
      const content = document.createElement(value.strong ? 'strong' : 'span');
      content.textContent = value.text || '';
      if (value.className) content.className = value.className;
      cell.append(content);
      if (value.subtitle) {
        const small = document.createElement('small');
        small.className = 'cell-subtitle';
        small.textContent = value.subtitle;
        cell.append(small);
      }
      row.append(cell);
    });
    const statusCell = document.createElement('td');
    const badge = document.createElement('span');
    badge.className = `badge badge-${statusClass(booking.status)}`;
    badge.textContent = label(booking.status);
    statusCell.append(badge);
    row.append(statusCell);
    const actionCell = document.createElement('td');
    const link = document.createElement('a');
    link.className = 'table-link';
    link.href = `index.php?r=admin-booking-details&id=${encodeURIComponent(booking.id)}`;
    link.textContent = 'View →';
    actionCell.append(link);
    row.append(actionCell);
    return row;
  }

  function initAdminLive() {
    const root = $('[data-admin-live]');
    if (!root) return;
    let busy = false;
    const refresh = async () => {
      if (busy || document.hidden || !root.dataset.apiUrl) return;
      busy = true;
      try {
        const data = await fetchJson(root.dataset.apiUrl);
        if (!data.success) return;
        $$('[data-live-stat]', root).forEach((node) => {
          const value = data.stats?.[node.dataset.liveStat] ?? 0;
          node.textContent = node.dataset.money === 'true' ? money(value) : Number(value).toLocaleString('en-IN');
        });
        const time = $('[data-admin-time]', root);
        if (time) time.textContent = data.server_time || 'just now';
        const unread = $('[data-live-unread]', root);
        if (unread) unread.textContent = Number(data.unread_messages || 0).toLocaleString('en-IN');
        const recent = $('[data-admin-recent]', root);
        if (recent && Array.isArray(data.recent)) {
          recent.replaceChildren(...data.recent.map(adminRow));
        }
      } catch (error) {
        console.warn('GasConnect admin live update paused:', error.message);
      } finally {
        busy = false;
      }
    };
    window.setInterval(refresh, 10000);
    window.setTimeout(refresh, 3000);
  }

  function initPrint() {
    $$('[data-print]').forEach((button) => button.addEventListener('click', () => window.print()));
    if (new URLSearchParams(window.location.search).get('print') === '1') {
      window.setTimeout(() => window.print(), 400);
    }
  }

  function init() {
    initNavigation();
    initFlashes();
    initBackToTop();
    initPasswords();
    initDemoLogins();
    initTrackingShortcuts();
    initConfirmations();
    initAutoSubmit();
    initBookingCalculator();
    initAvatarValidation();
    initLiveBookings();
    initAdminLive();
    initPrint();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
