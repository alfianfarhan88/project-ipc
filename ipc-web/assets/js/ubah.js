// Form ubah lengkap (ubah.php): periksa isian sebelum dikirim, lalu minta konfirmasi bila status tiket berubah.
// Server tetap memeriksa ulang (ambil_input di includes/komponen.php). Butuh app.js ($, $$, TIKET, konfirmasiStatus).
var uForm = $('#u-form');
// "-7.2575, 112.7521" -> benar bila dua angka dalam batas lintang/bujur (sama dengan parse_koordinat di PHP).
function koorBenar(v) { var p = v.split(','); if (p.length !== 2 || p.some(function (x) { return !x.trim() || isNaN(x); })) return false; p = p.map(Number); return Math.abs(p[0]) <= 90 && Math.abs(p[1]) <= 180; }
uForm.addEventListener('input', function (e) { var g = $('#' + e.target.id + '-galat'); if (g) { g.hidden = true; e.target.removeAttribute('aria-invalid'); } });
uForm.addEventListener('submit', function (e) {
  var salah = null;
  $$('[name]', uForm).forEach(function (el) {
    var g = $('#' + el.id + '-galat'); if (!g) return;
    var v = el.value.trim(), pesan = '';
    if (el.required && !v) pesan = 'Wajib diisi.';
    else if (el.name === 'latency' && !/^\d+$/.test(v)) pesan = 'Harus berupa angka.';
    else if (el.name === 'koordinat' && !koorBenar(v)) pesan = 'Tulis sebagai "lat, lng", contoh: -7.2575, 112.7521.';
    else if (v && el.pattern && !new RegExp('^(?:' + el.pattern + ')$').test(v)) pesan = el.title;   // isian IP (SNMP, IP LAN)
    g.textContent = pesan; g.hidden = !pesan;
    if (pesan) { el.setAttribute('aria-invalid', 'true'); salah = salah || el; } else el.removeAttribute('aria-invalid');
  });
  if (salah) { e.preventDefault(); salah.focus(); return; }
  var lama = uForm.dataset.status, baru = uForm.elements.status ? uForm.elements.status.value : '';
  if (lama && baru !== lama) {
    e.preventDefault();
    konfirmasiStatus(TIKET[uForm.dataset.tiket], baru, function () { uForm.submit(); }); // submit() tidak memicu event ini lagi
  }
});
