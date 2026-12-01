(function () {
  'use strict';
  var C = window.POS; if (!C) return;
  var $ = function (id) { return document.getElementById(id); };
  var rp = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
  var cart = {}, cat = '', token = C.token, busy = false;
  var byId = {}; C.products.forEach(function (p) { byId[p.id] = p; });

  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

  function renderProducts() {
    var q = $('q').value.trim().toLowerCase(), html = '', n = 0;
    C.products.forEach(function (p) {
      if (cat && p.kategori !== cat) return;
      if (q && (p.nama + ' ' + p.kategori).toLowerCase().indexOf(q) < 0) return;
      n++;
      var low = p.stok < p.min;
      html += '<button type="button" class="prod" data-id="' + p.id + '"' + (p.stok <= 0 ? ' disabled' : '') + '>' +
        '<span class="pi">' + esc(p.nama.charAt(0).toUpperCase()) + '</span><span class="pn">' + esc(p.nama) + '</span>' +
        '<span class="pp">' + rp(p.harga) + '</span>' +
        '<span class="ps">' + esc(p.kategori) + ' &middot; Stok ' + p.stok + '</span>' +
        (p.stok <= 0 ? '<span class="badge danger">Habis</span>' : (low ? '<span class="badge warning">Stok rendah</span>' : '')) + '</button>';
    });
    $('prodGrid').innerHTML = html;
    $('prodEmpty').hidden = n > 0;
  }

  function subtotal() { var s = 0; for (var id in cart) s += byId[id].harga * cart[id]; return s; }
  function diskon(sub) {
    var v = parseInt($('dVal').value, 10); if (isNaN(v) || v < 0) v = 0;
    return $('dTipe').value === 'persen' ? Math.floor(sub * v / 100) : v;
  }

  function showErr(m) { var e = $('err'); e.textContent = m || ''; e.hidden = !m; }

  function renderCart() {
    var ids = Object.keys(cart), html = '';
    ids.forEach(function (id) {
      var p = byId[id], q = cart[id];
      html += '<div class="cart-item"><div><div class="nm">' + esc(p.nama) + '</div><small class="muted">' + rp(p.harga) + ' &times; ' + q + '</small></div>' +
        '<div class="sub">' + rp(p.harga * q) + '</div>' +
        '<div class="qty"><button type="button" data-act="dec" data-id="' + id + '">-</button>' +
        '<input type="number" min="1" max="' + p.stok + '" value="' + q + '" data-act="set" data-id="' + id + '">' +
        '<button type="button" data-act="inc" data-id="' + id + '">+</button></div>' +
        '<div class="right"><button type="button" class="rm" data-act="rm" data-id="' + id + '">Hapus</button></div></div>';
    });
    $('cartItems').innerHTML = html;
    $('cartEmpty').hidden = ids.length > 0;
    recalc();
  }

  function recalc() {
    var sub = subtotal(), d = diskon(sub), err = '';
    $('diskonRow').hidden = !C.diskonAktif;
    if (!C.diskonAktif) { $('dVal').value = 0; d = 0; }
    if (d > sub * C.diskonMaks / 100) err = 'Diskon melebihi batas maksimum ' + C.diskonMaks + '% dari subtotal.';
    var total = Math.max(0, sub - d);
    var cashless = $('metode').value === 'Cashless';
    $('uang').disabled = cashless;
    if (cashless) $('uang').value = total || '';
    var uang = parseInt($('uang').value, 10); if (isNaN(uang)) uang = 0;
    var kemb = uang - total;
    $('sSub').textContent = rp(sub); $('sDisk').textContent = '- ' + rp(d); $('sTotal').textContent = rp(total);
    var kr = $('kembRow');
    kr.classList.toggle('neg', kemb < 0); kr.classList.toggle('ok', kemb >= 0 && total > 0);
    $('sKemb').textContent = kemb < 0 ? 'Kurang ' + rp(-kemb) : rp(kemb);
    if (!err && Object.keys(cart).length && kemb < 0) err = 'Uang yang diterima masih kurang.';
    showErr(Object.keys(cart).length ? err : '');
    $('btnPay').disabled = busy || !Object.keys(cart).length || !!err;
    var q = $('quick'), opts = [total, 5000, 10000, 20000, 50000, 100000].filter(function (v, i, a) { return v > 0 && (i === 0 || v >= total) && a.indexOf(v) === i; });
    q.innerHTML = cashless ? '' : opts.slice(0, 5).map(function (v, i) { return '<button type="button" class="chip" data-quick="' + v + '">' + (i === 0 ? 'Uang pas' : rp(v)) + '</button>'; }).join('');
  }

  function add(id, n) {
    var p = byId[id]; if (!p) return;
    var q = (cart[id] || 0) + n;
    if (q <= 0) { delete cart[id]; }
    else if (q > p.stok) { window.toast('Stok ' + p.nama + ' hanya ' + p.stok + '.', 'warning'); q = p.stok; cart[id] = q; }
    else cart[id] = q;
    renderCart();
  }

  $('prodGrid').addEventListener('click', function (e) { var b = e.target.closest('.prod'); if (b && !b.disabled) add(b.getAttribute('data-id'), 1); });
  $('cartItems').addEventListener('click', function (e) {
    var b = e.target.closest('[data-act]'); if (!b || b.tagName === 'INPUT') return;
    var id = b.getAttribute('data-id'), a = b.getAttribute('data-act');
    if (a === 'inc') add(id, 1); else if (a === 'dec') add(id, -1); else if (a === 'rm') { delete cart[id]; renderCart(); }
  });
  $('cartItems').addEventListener('change', function (e) {
    var i = e.target; if (i.getAttribute('data-act') !== 'set') return;
    var id = i.getAttribute('data-id'), v = parseInt(i.value, 10), p = byId[id];
    if (isNaN(v) || v < 1) { delete cart[id]; }
    else if (v > p.stok) { window.toast('Stok ' + p.nama + ' hanya ' + p.stok + '.', 'warning'); cart[id] = p.stok; }
    else cart[id] = v;
    renderCart();
  });
  $('cats').addEventListener('click', function (e) {
    var b = e.target.closest('.chip'); if (!b) return;
    cat = b.getAttribute('data-cat');
    Array.prototype.forEach.call($('cats').children, function (c) { c.classList.toggle('active', c === b); });
    renderProducts();
  });
  $('quick').addEventListener('click', function (e) { var b = e.target.closest('[data-quick]'); if (b) { $('uang').value = b.getAttribute('data-quick'); recalc(); } });
  ['q'].forEach(function (id) { $(id).addEventListener('input', renderProducts); });
  ['dVal', 'dTipe', 'metode', 'uang'].forEach(function (id) { $(id).addEventListener('input', recalc); $(id).addEventListener('change', recalc); });
  $('btnClear').addEventListener('click', function () { cart = {}; $('uang').value = ''; $('dVal').value = 0; renderCart(); });

  $('btnPay').addEventListener('click', function () {
    if (busy) return;
    var items = Object.keys(cart).map(function (id) { return { id: parseInt(id, 10), qty: cart[id] }; });
    if (!items.length) return;
    busy = true; $('btnPay').disabled = true; $('btnPay').textContent = 'Memproses...';
    fetch(C.endpoint, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': C.csrf },
      body: JSON.stringify({ token: token, items: items, diskon_tipe: $('dTipe').value, diskon_nilai: C.diskonAktif ? (parseInt($('dVal').value, 10) || 0) : 0,
        metode: $('metode').value, uang: parseInt($('uang').value, 10) || 0 })
    }).then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Respons server tidak valid.' }; }); })
      .then(function (res) {
        if (res.ok) {
          window.toast('Transaksi #' + res.id + ' berhasil disimpan.', 'success');
          if (res.low && res.low.length) window.toast('Stok rendah: ' + res.low.map(function (l) { return l.nama + ' (' + l.stok + ')'; }).join(', '), 'warning');
          setTimeout(function () { window.location.href = res.receipt; }, res.low && res.low.length ? 1800 : 500);
        } else {
          busy = false; $('btnPay').textContent = 'Proses Transaksi'; showErr(res.error || 'Transaksi gagal.'); window.toast(res.error || 'Transaksi gagal.', 'error');
          $('btnPay').disabled = false;
          if (res.refresh) setTimeout(function () { window.location.reload(); }, 2500);
        }
      }).catch(function () {
        busy = false; $('btnPay').disabled = false; $('btnPay').textContent = 'Proses Transaksi';
        window.toast('Tidak dapat terhubung ke server.', 'error');
      });
  });

  renderProducts(); renderCart();
})();
