// Form ubah lengkap (ubah.php): periksa isian sebelum dikirim, lalu minta konfirmasi bila status tiket berubah.
// Panel Action Taken (tiket CCR): tombol Ubah mengisi form di bawah tabel, Hapus minta konfirmasi; disimpan aksi.php.
// Server tetap memeriksa ulang (ambil_input di includes/komponen.php). Butuh app.js ($, $$, esc, TIKET, konfirmasi, konfirmasiStatus).
var uForm = $('#u-form'), aForm = $('#aksi-form');
// "-7.2575, 112.7521" -> benar bila dua angka dalam batas lintang/bujur (sama dengan parse_koordinat di PHP).
function koorBenar(v) { var p = v.split(','); if (p.length !== 2 || p.some(function (x) { return !x.trim() || isNaN(x); })) return false; p = p.map(Number); return Math.abs(p[0]) <= 90 && Math.abs(p[1]) <= 180; }
// Tandai isian yang salah di form f (pesan di span #<id>-galat); hasilnya isian salah pertama (sudah difokuskan) atau null.
function periksa(f) {
  var salah = null;
  $$('[name]', f).forEach(function (el) {
    var g = $('#' + el.id + '-galat'); if (!g) return;
    var v = el.value.trim(), pesan = '';
    if (el.required && !v) pesan = 'Wajib diisi.';
    else if (el.name === 'latency' && !/^\d+$/.test(v)) pesan = 'Harus berupa angka.';
    else if (el.name === 'koordinat' && !koorBenar(v)) pesan = 'Tulis sebagai "lat, lng", contoh: -7.2575, 112.7521.';
    else if (v && el.pattern && !new RegExp('^(?:' + el.pattern + ')$').test(v)) pesan = el.title;   // isian IP (SNMP, IP LAN)
    g.textContent = pesan; g.hidden = !pesan;
    if (pesan) { el.setAttribute('aria-invalid', 'true'); salah = salah || el; } else el.removeAttribute('aria-invalid');
  });
  if (salah) salah.focus();
  return salah;
}
[uForm, aForm].forEach(function (f) {
  if (f) f.addEventListener('input', function (e) { var g = $('#' + e.target.id + '-galat'); if (g) { g.hidden = true; e.target.removeAttribute('aria-invalid'); } });
});
uForm.addEventListener('submit', function (e) {
  if (periksa(uForm)) { e.preventDefault(); return; }
  var lama = uForm.dataset.status, baru = uForm.elements.status ? uForm.elements.status.value : '';
  if (lama && baru !== lama) {
    e.preventDefault();
    konfirmasiStatus(TIKET[uForm.dataset.tiket], baru, function () { uForm.submit(); }); // submit() tidak memicu event ini lagi
  }
});

if (aForm) {
  var aksiAwal = { tanggal: aForm.a_tanggal.value, jam: aForm.a_jam.value, aksi: '', esc: '' };
  // a = aksi yang diubah (data tombol Ubah di tabel); null = kembali ke tambah aksi baru.
  var modeAksi = function (a) {
    var v = a || aksiAwal;
    aForm.elements.op.value = a ? 'ubah' : 'tambah'; aForm.elements.aid.value = a ? a.id : '';
    ['tanggal', 'jam', 'aksi', 'esc'].forEach(function (k) { aForm.elements['a_' + k].value = v[k]; });
    $('#aksi-tombol').textContent = a ? 'Simpan perubahan' : 'Tambah aksi';
    $('#aksi-batal').hidden = !a;
    if (a) aForm.elements.a_aksi.focus();
  };
  aForm.addEventListener('submit', function (e) { if (periksa(aForm)) e.preventDefault(); });
  $('#aksi-batal').onclick = function () { modeAksi(null); };
  $('#aksi').addEventListener('click', function (e) {
    var u = e.target.closest('[data-ubah-aksi]'), h = e.target.closest('[data-hapus-aksi]');
    if (u) modeAksi(JSON.parse(u.dataset.ubahAksi));
    if (h) konfirmasi({ bahaya: 1, judul: 'Hapus action taken?', isi: 'Aksi yang dihapus tidak bisa dikembalikan.', ubah: '<b>' + esc(h.closest('tr').cells[3].textContent) + '</b>', ya: 'Ya, hapus',
      lanjut: function () { aForm.elements.op.value = 'hapus'; aForm.elements.aid.value = h.dataset.hapusAksi; aForm.submit(); } });
  });
}
