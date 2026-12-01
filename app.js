(function () {
  'use strict';
  // Toast
  window.toast = function (msg, type) {
    var box = document.getElementById('toasts');
    if (!box) { alert(msg); return; }
    var t = document.createElement('div');
    t.className = 'toast ' + (type || 'success');
    t.textContent = msg;
    box.appendChild(t);
    setTimeout(function () { t.style.opacity = '0'; t.style.transition = 'opacity .3s'; setTimeout(function () { t.remove(); }, 300); }, 4200);
  };
  if (window.__flash) window.toast(window.__flash.msg, window.__flash.type);

  // Sidebar mobile
  var sb = document.getElementById('sidebar'), bd = document.getElementById('backdrop'), mb = document.getElementById('menuBtn');
  if (mb) {
    mb.addEventListener('click', function () { sb.classList.toggle('open'); bd.classList.toggle('open'); });
    bd.addEventListener('click', function () { sb.classList.remove('open'); bd.classList.remove('open'); });
  }

  // Modal
  function openModal(id) { var m = document.getElementById(id); if (m) m.classList.add('open'); }
  function closeModal(m) { m.classList.remove('open'); }
  document.addEventListener('click', function (ev) {
    var o = ev.target.closest('[data-modal-open]');
    if (o) {
      var m = document.getElementById(o.getAttribute('data-modal-open'));
      if (!m) return;
      // isi field dari atribut data-fill-*
      Array.prototype.forEach.call(o.attributes, function (a) {
        if (a.name.indexOf('data-fill-') === 0) {
          var f = m.querySelector('[name="' + a.name.replace('data-fill-', '') + '"]');
          if (f) f.value = a.value;
        }
      });
      var tt = o.getAttribute('data-title'); if (tt) { var h = m.querySelector('[data-modal-title]'); if (h) h.textContent = tt; }
      var ct = o.getAttribute('data-confirm-text'); if (ct) { var c = m.querySelector('[data-confirm-text]'); if (c) c.textContent = ct; }
      openModal(m.id);
      var first = m.querySelector('input:not([type=hidden]),select'); if (first) setTimeout(function () { first.focus(); }, 50);
      return;
    }
    var c = ev.target.closest('[data-modal-close]');
    if (c) { closeModal(c.closest('.modal')); return; }
    if (ev.target.classList && ev.target.classList.contains('modal')) closeModal(ev.target);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') Array.prototype.forEach.call(document.querySelectorAll('.modal.open'), closeModal);
  });

  // Toggle password
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-toggle-pw]');
    if (!b) return;
    var i = document.getElementById(b.getAttribute('data-toggle-pw'));
    var show = i.type === 'password';
    i.type = show ? 'text' : 'password';
    b.textContent = show ? 'Sembunyikan' : 'Tampilkan';
  });

  // Validasi form sederhana (kenyamanan; server tetap memvalidasi ulang)
  document.addEventListener('submit', function (ev) {
    var f = ev.target;
    if (!f.hasAttribute('data-validate')) return;
    var ok = true;
    Array.prototype.forEach.call(f.querySelectorAll('[required]'), function (i) {
      var old = i.parentNode.querySelector('.field-error'); if (old) old.remove();
      i.classList.remove('invalid');
      var bad = i.value.trim() === '';
      if (!bad && i.type === 'number') {
        var v = Number(i.value);
        if (isNaN(v) || (i.min !== '' && v < Number(i.min))) bad = true;
      }
      if (bad) {
        ok = false; i.classList.add('invalid');
        var p = document.createElement('p'); p.className = 'field-error';
        p.textContent = i.getAttribute('data-msg') || 'Kolom ini wajib diisi dengan benar.';
        i.parentNode.appendChild(p);
      }
    });
    if (!ok) ev.preventDefault();
  });

  // Konfirmasi hapus via modal global
  document.addEventListener('click', function (ev) {
    var d = ev.target.closest('[data-delete]');
    if (!d) return;
    var m = document.getElementById('deleteModal'); if (!m) return;
    m.querySelector('[name="id"]').value = d.getAttribute('data-delete');
    var s = m.querySelector('[data-delete-name]'); if (s) s.textContent = d.getAttribute('data-name') || '';
    m.classList.add('open');
  });
})();
