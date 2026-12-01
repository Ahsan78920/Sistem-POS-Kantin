// Grafik penjualan: memakai Chart.js bila tersedia (CDN), jika tidak memakai gambar canvas native (offline).
(function () {
  'use strict';
  function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
  function native(cv, labels, values) {
    var box = cv.parentNode, dpr = window.devicePixelRatio || 1;
    var W = box.clientWidth, H = box.clientHeight;
    cv.width = W * dpr; cv.height = H * dpr; cv.style.width = W + 'px'; cv.style.height = H + 'px';
    var c = cv.getContext('2d'); c.scale(dpr, dpr); c.clearRect(0, 0, W, H);
    var max = Math.max.apply(null, values.concat([1]));
    var pl = 56, pb = 28, pt = 10, pr = 8, cw = W - pl - pr, ch = H - pb - pt;
    c.font = '11px Segoe UI, Arial'; c.fillStyle = '#6b7589'; c.strokeStyle = '#e5e9f1'; c.textAlign = 'right';
    for (var i = 0; i <= 4; i++) {
      var y = pt + ch - (ch * i / 4);
      c.beginPath(); c.moveTo(pl, y); c.lineTo(W - pr, y); c.stroke();
      var v = max * i / 4; c.fillText(v >= 1000 ? Math.round(v / 1000) + 'rb' : Math.round(v), pl - 6, y + 4);
    }
    var n = values.length, bw = Math.max(4, cw / n * 0.62);
    c.textAlign = 'center';
    var step = Math.ceil(n / Math.max(1, Math.floor(cw / 60)));
    values.forEach(function (val, k) {
      var x = pl + cw / n * k + (cw / n - bw) / 2, h = ch * val / max;
      c.fillStyle = '#4f46e5'; c.fillRect(x, pt + ch - h, bw, h);
      if (k % step === 0) { c.fillStyle = '#6b7589'; c.fillText(labels[k], x + bw / 2, H - 9); }
    });
  }
  function draw(cv) {
    var labels = JSON.parse(cv.getAttribute('data-labels') || '[]');
    var values = JSON.parse(cv.getAttribute('data-values') || '[]').map(Number);
    if (window.Chart) {
      new Chart(cv.getContext('2d'), {
        type: 'bar',
        data: { labels: labels, datasets: [{ label: 'Omzet', data: values, backgroundColor: '#4f46e5', borderRadius: 6 }] },
        options: { responsive: true, maintainAspectRatio: false,
          plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (x) { return rp(x.parsed.y); } } } },
          scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return v >= 1000 ? (v / 1000) + 'rb' : v; } } } } }
      });
    } else {
      native(cv, labels, values);
      window.addEventListener('resize', function () { native(cv, labels, values); });
    }
  }
  document.addEventListener('DOMContentLoaded', function () {
    Array.prototype.forEach.call(document.querySelectorAll('canvas[data-chart]'), draw);
  });
})();
