/**
 * Yatta Municipality – Main JavaScript
 */

/* ── Sidebar Toggle (Mobile) ─────────────────────────────────── */
function toggleSidebar() {
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('sidebarOverlay');
  if (!sidebar) return;
  sidebar.classList.toggle('open');
  if (overlay) overlay.classList.toggle('open');
}

/* ── Flash Message Auto-dismiss ──────────────────────────────── */
(function () {
  var flash = document.getElementById('flash-message');
  if (!flash) return;
  setTimeout(function () {
    flash.style.transition = 'opacity 0.4s ease';
    flash.style.opacity = '0';
    setTimeout(function () { if (flash.parentNode) flash.parentNode.removeChild(flash); }, 400);
  }, 4500);
})();

/* ── Modal Helpers ───────────────────────────────────────────── */
function openModal(id) {
  var m = document.getElementById(id);
  if (m) { m.classList.add('open'); document.body.style.overflow = 'hidden'; }
}
function closeModal(id) {
  var m = document.getElementById(id);
  if (m) { m.classList.remove('open'); document.body.style.overflow = ''; }
}
// Close modal on overlay click
document.addEventListener('click', function (e) {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
    document.body.style.overflow = '';
  }
});
// Close modal on Escape key
document.addEventListener('keydown', function (e) {
  if (e.key === 'Escape') {
    var open = document.querySelector('.modal-overlay.open');
    if (open) { open.classList.remove('open'); document.body.style.overflow = ''; }
  }
});

/* ── Confirm Delete / Destructive Actions ────────────────────── */
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (!confirm(el.getAttribute('data-confirm'))) { e.preventDefault(); }
    });
  });
});

/* ── Active nav highlight fallback ──────────────────────────── */
document.addEventListener('DOMContentLoaded', function () {
  // Already handled server-side; this adds hover accessibility
  var navItems = document.querySelectorAll('.nav-item');
  navItems.forEach(function (item) {
    item.setAttribute('tabindex', '0');
    item.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { window.location.href = item.href; }
    });
  });
});

/* ── Toggle Password Visibility ──────────────────────────────── */
function togglePassword(fieldId, iconId) {
  fieldId = fieldId || 'password';
  var field = document.getElementById(fieldId);
  if (!field) return;
  field.type = field.type === 'password' ? 'text' : 'password';
}

/* ── Table Row Click ─────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.table-hover [data-href]').forEach(function (row) {
    row.style.cursor = 'pointer';
    row.addEventListener('click', function () {
      window.location.href = row.getAttribute('data-href');
    });
  });
});

/* ── Auto-submit filters on select change ────────────────────── */
document.addEventListener('DOMContentLoaded', function () {
  var filterForm = document.querySelector('.filter-form');
  if (!filterForm) return;
  filterForm.querySelectorAll('select').forEach(function (sel) {
    sel.addEventListener('change', function () {
      filterForm.submit();
    });
  });
});

/* ── Format phone numbers as LTR inline ─────────────────────── */
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[dir="ltr"]').forEach(function (el) {
    el.style.textAlign = 'left';
    el.style.direction = 'ltr';
  });
});

/* ── Responsive table wrapper ────────────────────────────────── */
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('table:not(.in-wrapper)').forEach(function (t) {
    if (!t.closest('.table-responsive')) {
      var wrap = document.createElement('div');
      wrap.className = 'table-responsive';
      t.parentNode.insertBefore(wrap, t);
      wrap.appendChild(t);
      t.classList.add('in-wrapper');
    }
  });
});
