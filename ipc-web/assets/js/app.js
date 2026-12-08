// Perilaku bersama semua halaman: menu, tema, jam, auto refresh, toast, konfirmasi, laci detail tiket, hapus,
// palet pencarian (Ctrl+K), catatan serah terima, dan tabel (saring/urut/halaman tanpa muat ulang).
// Sumber tampilan: _mockup/redesign.html. Ditulis ES5 supaya jalan di browser kantor yang lama.
var APP = JSON.parse(document.getElementById('data-app').textContent);
function $(s, el) { return (el || document).querySelector(s); }
function $$(s, el) { return (el || document).querySelectorAll(s); }
function p2(n) { return (n < 10 ? '0' : '') + n; }
function fmt(n) { return Number(n).toLocaleString('id-ID'); }
// Jam dan tanggal di layar selalu WIB seperti server (includes/config.php), apa pun zona waktu komputer pengguna.
var JAM = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' });
var TGL = new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });   // = tanggal_id() di PHP
function esc(x) { return String(x).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
function ikon(n) { return '<svg class="ikon" aria-hidden="true"><use href="#' + n + '"/></svg>'; }
var STATUS = { CCR: ['Open', 'Close'], CO: ['Open', 'Inprogress', 'Waiting Approval', 'Resolved', 'Cancel'] };   // sama dengan includes/data.php
var KLS = { 'Open': 'open', 'Inprogress': 'inprogress', 'Waiting Approval': 'waiting', 'Resolved': 'resolved', 'Close': 'resolved', 'Cancel': 'cancel' };
function pill(s) { return '<span class="pill s-' + KLS[s] + '">' + esc(s) + '</span>'; }
// Halaman ini beserta saringannya, untuk kembali sesudah simpan/hapus (diperiksa lagi oleh halaman_aman di server).
function halamanIni() { return location.pathname.split('/').pop() + location.search; }
function isiForm(f, isi) { for (var k in isi) f.elements[k].value = isi[k]; }

// ---------- toast (juga untuk pesan flash dari server) ----------
var JENIS = { ok: ['s-open', 'resolved'], info: ['s-resolved', 'copy'], gagal: ['s-cancel', 'alert'], salah: ['s-cancel', 'alert'] };
function toast(judul, isi, jenis) {
  var j = JENIS[jenis || 'ok'], t = document.createElement('div');
  t.className = 'toast ' + j[0];
  t.innerHTML = '<span class="toast-ikon">' + ikon(j[1]) + '</span><div><b>' + esc(judul) + '</b><p>' + esc(isi) + '</p></div><button class="ikon-tombol" type="button" aria-label="Tutup">' + ikon('cancel') + '</button>';
  t.querySelector('button').onclick = function () { t.remove(); };
  $('#toast-wadah').appendChild(t);
  setTimeout(function () { t.remove(); }, 5000);
}
(function () { var f = $('#toast-wadah').dataset.flash; if (f) { f = JSON.parse(f); toast(f[2], f[1], f[0]); } })();

// ---------- konfirmasi (ubah status, hapus) ----------
var kLanjut = null;
function konfirmasi(o) {
  $('#konfirmasi').classList.toggle('bahaya', !!o.bahaya);
  $('#k-ikon').setAttribute('href', o.bahaya ? '#trash' : '#alert');
  $('#k-judul').textContent = o.judul; $('#k-isi').innerHTML = o.isi; $('#k-ubah').innerHTML = o.ubah; $('#k-ya').textContent = o.ya;
  kLanjut = o.lanjut; $('#konfirmasi').showModal();
}
// Lewat submit (langsung saat tombol diklik), bukan event close yang bisa terlambat atau tidak datang.
$('#konfirmasi form').onsubmit = function (e) { var f = kLanjut; kLanjut = null; if (e.submitter && e.submitter.value === 'ya' && f) f(); };
function konfirmasiStatus(t, baru, lanjut) {
  konfirmasi({ judul: 'Ubah status tiket?', isi: 'Tiket <b class="mono">' + esc(t.no) + '</b> &middot; ' + esc(t.cab + ' ' + t.nama),
    ubah: pill(t.status) + ikon('arrow') + pill(baru), ya: 'Ya, ubah ke ' + baru, lanjut: lanjut });
}

// Hapus tiket/toko: tombol [data-hapus="t|id"] -> konfirmasi -> form POST ke hapus.php.
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-hapus]'); if (!b || !$('#form-hapus')) return;
  var p = b.dataset.hapus.split('|');
  konfirmasi({ bahaya: 1, judul: b.dataset.judul, isi: 'Data yang dihapus tidak bisa dikembalikan.', ubah: b.dataset.ringkas, ya: 'Ya, hapus', lanjut: function () {
    var f = $('#form-hapus'); isiForm(f, { t: p[0], id: p[1], kembali: b.dataset.kembali || halamanIni() }); f.submit();
  } });
});

// ---------- laci detail tiket ----------
// Data tiket ada di <script id="data-tiket"> halaman ini (baris yang tampil) dan dari hasil palet pencarian.
var TIKET = {};
function muatTiket() { var el = $('#data-tiket'); if (el) JSON.parse(el.textContent).forEach(function (t) { TIKET[t.no] = t; }); }
muatTiket();
document.addEventListener('segar', muatTiket);
function kat(k) { return '<span class="kat">' + ikon(k === 'VSAT Down' ? 'wifi-off' : 'signal') + esc(k.replace('VSAT ', '')) + '</span>'; }
function kode(k) { return '<span class="kode">' + esc(k) + '</span>'; }
// Isi kosong ditampilkan sebagai tanda strip (sama dengan atau_strip di PHP).
function strip(v, kls) { return v ? '<span class="' + (kls || '') + '">' + esc(v) + '</span>' : '<span class="redup">&ndash;</span>'; }
function kontak(nama, no) { return nama || no ? esc(nama || '-') + (no ? ' <small class="redup mono">' + esc(no) + '</small>' : '') : strip(''); }
var dAktif = null;
function isiDetail(t) {
  $('#d-jenis').textContent = 'Tiket ' + t.jenis;
  $('#d-no').textContent = t.no;
  $('#d-pill').innerHTML = pill(t.status);
  var cabang = ['Cabang', kode(t.cab) + ' ' + esc(t.nama)], umur = ['Durasi', '<span class="umur ' + t.umur + '">' + t.hari + ' hari</span>'];
  $('#d-info').innerHTML = (t.jenis === 'CCR'
    ? [['Toko', kode(t.kode) + ' ' + esc(t.toko)], cabang, ['Problem', '<b>' + esc(t.masalah) + '</b>'], ['No. CO', strip(t.co, 'mono')],
       ['SNMP', strip(t.snmp, 'mono')], ['IP LAN', strip(t.ip, 'mono')], ['EDP/Teknisi', kontak(t.edp, t.telp)],
       ['Escalation', strip(t.esk)], ['NOC', esc(t.noc)], ['Dibuka', esc(t.dibuka)], umur, ['Jenis', t.jenis]]
    : [cabang, ['Kode toko', kode(t.kode)], ['PIC', esc(t.pic)], ['Kategori', kat(t.kat)], ['NOC', esc(t.noc)], ['Dibuka', esc(t.dibuka)], umur, ['Jenis', t.jenis]])
    .map(function (r) { return '<div><dt>' + r[0] + '</dt><dd>' + r[1] + '</dd></div>'; }).join('');
  if ($('#d-status')) $('#d-status').innerHTML = STATUS[t.jenis].map(function (s) { return '<button type="button" class="s-' + KLS[s] + '" aria-pressed="' + (s === t.status) + '" data-st="' + s + '">' + s + '</button>'; }).join('');
  $('#d-ket').textContent = t.ket || '-';
  $('#d-aksi-bagian').hidden = t.jenis !== 'CCR'; $('#d-riwayat-bagian').hidden = t.jenis === 'CCR';   // CCR: Action taken menggantikan Riwayat
  $('#d-aksi').innerHTML = t.aksi.length
    ? '<ol class="garis-waktu">' + t.aksi.map(function (a) { return '<li><b>' + esc(a.a) + '</b><small>' + esc(a.o) + ' &middot; ' + esc(a.w) + (a.e ? ' &middot; Esc ' + esc(a.e) : '') + '</small></li>'; }).join('') + '</ol>'
    : '<p class="redup">Belum ada action taken.</p>';
  $('#d-riwayat').innerHTML = t.riwayat.slice().reverse().map(function (r) { return '<li><b>' + esc(r.a) + '</b><small>' + esc(r.o) + ' &middot; ' + esc(r.w) + '</small></li>'; }).join('');
  $('#d-peta').href = 'map_vsat_toko_ipc.php?q=' + encodeURIComponent('IPC ' + t.nama);
  if ($('#d-ubah')) $('#d-ubah').href = 'ubah.php?t=tiket&id=' + encodeURIComponent(t.id) + '&kembali=' + encodeURIComponent(halamanIni());
}
function bukaDetail(no) { dAktif = TIKET[no]; if (!dAktif) return; isiDetail(dAktif); if (!$('#detail').open) $('#detail').showModal(); }
document.addEventListener('click', function (e) {
  var el = e.target.closest('[data-no]');
  if (el && !e.target.closest('[data-hapus],a')) bukaDetail(el.dataset.no);
});
// Ubah status cepat: konfirmasi lalu kirim form ke ubah.php (validasi, riwayat, dan log tetap di server).
if ($('#d-status')) $('#d-status').onclick = function (e) {
  var b = e.target.closest('button[data-st]'), t = dAktif; if (!b || !t || b.dataset.st === t.status) return;
  var baru = b.dataset.st;
  konfirmasiStatus(t, baru, function () {
    var f = $('#form-status');
    f.action = 'ubah.php?t=tiket&id=' + encodeURIComponent(t.id) + '&kembali=' + encodeURIComponent(halamanIni());
    // Semua isian form ubah dikirim ulang apa adanya, hanya status yang diganti.
    var h = '';
    for (var k in t.isi) h += '<input type="hidden" name="' + esc(k) + '" value="' + esc(k === 'status' ? baru : t.isi[k]) + '">';
    $('[data-isian]', f).innerHTML = h;
    f.submit();
  });
};
function salinTiket(t) {
  var teks = '*' + t.jenis + ' ' + t.no + '*\nStatus: ' + t.status + (t.jenis === 'CCR'
    ? '\nToko: ' + t.kode + ' - ' + t.toko + '\nCabang: ' + t.cab + ' - ' + t.nama + '\nProblem: ' + t.masalah + (t.co ? '\nNo. CO: ' + t.co : '')
      + '\nDibuka: ' + t.dibuka + (t.edp ? '\nEDP/Teknisi: ' + t.edp + (t.telp ? ' (' + t.telp + ')' : '') : '')
    : '\nCabang: ' + t.cab + ' - ' + t.nama + '\nKode toko: ' + t.kode + '\nKategori: ' + t.kat + '\nPIC: ' + t.pic) + '\nDurasi: ' + t.hari + ' hari\nNOC: ' + t.noc;
  (navigator.clipboard ? navigator.clipboard.writeText(teks) : Promise.reject()).then(
    function () { toast('Ringkasan disalin', 'Siap ditempel ke WhatsApp atau email.', 'info'); },
    function () { toast('Gagal menyalin', 'Peramban menolak akses clipboard. Coba lagi.', 'gagal'); });
}
$('#d-salin').onclick = function () { salinTiket(dAktif); };
// Tombol salin di luar laci (kartu info ubah.php): data-salin = nomor tiket.
document.addEventListener('click', function (e) { var b = e.target.closest('[data-salin]'); if (b && TIKET[b.dataset.salin]) salinTiket(TIKET[b.dataset.salin]); });
$$('[data-tutup]').forEach(function (b) { b.onclick = function () { b.closest('dialog').close(); }; });
$$('dialog').forEach(function (d) { d.addEventListener('click', function (e) { if (e.target === d) d.close(); }); });

// ---------- pencarian global (Ctrl+K) ----------
// Halaman dicari di sini, tiket dan toko lewat cari.php (tanpa kata kunci: tiket berjalan paling lama).
var hasil = [], pilih = 0, tCari = null, dataCari = { tiket: [], toko: [] };
function gambarPalet() {
  var q = $('#palet-q').value.trim().toLowerCase(), out = '';
  hasil = [];
  function item(aksi, ik, isi) { hasil.push(aksi); return '<button type="button" class="palet-item" role="option" id="opsi-' + (hasil.length - 1) + '" data-k="' + (hasil.length - 1) + '">' + ikon(ik) + isi + '</button>'; }
  var tk = dataCari.tiket, ts = dataCari.toko, hl = APP.halaman.filter(function (h) { return !q || h[1].toLowerCase().indexOf(q) > -1; });
  if (tk.length) out += '<div class="palet-grup">' + (q ? 'Tiket' : 'Tiket berjalan paling lama') + '</div>' + tk.map(function (t) { return item(['tiket', t.no], 'ticket', '<span><span class="mono">' + esc(t.no) + '</span><br><small>' + t.jenis + ' &middot; ' + esc(t.cab + ' ' + t.nama) + ' &middot; toko ' + esc(t.kode) + '</small></span>' + pill(t.status)); }).join('');
  if (ts.length) out += '<div class="palet-grup">Toko</div>' + ts.map(function (t) { return item(['toko', t.k], t.down ? 'wifi-off' : 'signal', '<span>' + esc(t.n) + '<br><small>' + esc(t.k) + ' &middot; ' + esc(t.c) + ' &middot; ' + (t.down ? 'down' + (t.lama ? ' ' + esc(t.lama) : '') : 'Up') + '</small></span>'); }).join('');
  if (hl.length) out += '<div class="palet-grup">Halaman</div>' + hl.map(function (h) { return item(['halaman', h[0]], h[2], '<span>' + esc(h[1]) + '</span>'); }).join('');
  $('#palet-hasil').innerHTML = out || '<div class="palet-kosong">Tidak ada hasil untuk &ldquo;' + esc(q) + '&rdquo;.</div>';
  pilih = 0; tandai();
}
function cariServer() {
  var q = $('#palet-q').value.trim();
  fetch('cari.php?q=' + encodeURIComponent(q)).then(function (r) { return r.json(); }).then(function (d) {
    if (q !== $('#palet-q').value.trim()) return; // jawaban untuk ketikan lama
    d.tiket.forEach(function (t) { TIKET[t.no] = t; });
    dataCari = d; gambarPalet();
  });
}
function tandai() {
  $$('.palet-item').forEach(function (b, i) { b.setAttribute('aria-selected', i === pilih); if (i === pilih) b.scrollIntoView({ block: 'nearest' }); });
  $('#palet-q').setAttribute('aria-activedescendant', hasil.length ? 'opsi-' + pilih : '');
}
function jalankan(k) {
  var a = hasil[k]; if (!a) return;
  $('#palet').close();
  if (a[0] === 'tiket') bukaDetail(a[1]);
  else location.href = a[0] === 'toko' ? 'map_vsat_toko_ipc.php?kode=' + encodeURIComponent(a[1]) : a[1];
}
function bukaPalet() {
  if ($('#detail').open) $('#detail').close();
  $('#palet-q').value = ''; dataCari = { tiket: [], toko: [] };
  gambarPalet(); cariServer(); $('#palet').showModal(); $('#palet-q').focus();
}
$('#buka-palet').onclick = bukaPalet;
$('#palet-q').oninput = function () { gambarPalet(); clearTimeout(tCari); tCari = setTimeout(cariServer, 150); };
$('#palet-q').onkeydown = function (e) {
  if (e.key === 'ArrowDown') { e.preventDefault(); pilih = Math.min(pilih + 1, hasil.length - 1); tandai(); }
  else if (e.key === 'ArrowUp') { e.preventDefault(); pilih = Math.max(pilih - 1, 0); tandai(); }
  else if (e.key === 'Enter') { e.preventDefault(); jalankan(pilih); }
};
$('#palet-hasil').onclick = function (e) { var b = e.target.closest('.palet-item'); if (b) jalankan(+b.dataset.k); };

// ---------- catatan serah terima (popover lonceng) ----------
// "Belum dibaca" disimpan per browser: catatan orang lain yang lebih baru dari waktu terakhir "Tandai dibaca".
function gambarCatatan() {
  var baca = +localStorage.getItem('catatan-baca') || 0, n = 0;
  $$('#catatan li[data-w]').forEach(function (li) {
    var baru = !li.hasAttribute('data-saya') && +li.dataset.w > baca, em = $('em', li);
    if (baru && !em) $('time', li).insertAdjacentHTML('afterend', '<em>Baru</em>');
    if (!baru && em) em.remove();
    if (baru) n++;
  });
  $('#titik-baru').hidden = !n; $('#titik-baru').textContent = n > 99 ? '99+' : n;   // dibatasi supaya titik tidak menutupi lonceng
  $('.lonceng').setAttribute('aria-label', 'Catatan serah terima' + (n ? ', ' + n + ' belum dibaca' : ''));
}
$('#notif-baca').onclick = function () {
  var w = 0; $$('#catatan li[data-w]').forEach(function (li) { w = Math.max(w, +li.dataset.w); });
  localStorage.setItem('catatan-baca', w); gambarCatatan();
};
if ($('#catatan-form')) {
  $('#catatan-form').onsubmit = function (e) {
    if (!$('#catatan-isi').value.trim()) { e.preventDefault(); $('#catatan-galat').textContent = 'Tulis catatan dulu sebelum mengirim.'; $('#catatan-isi').focus(); return; }
    this.elements.kembali.value = halamanIni();
  };
  $('#catatan-isi').oninput = function () { $('#catatan-galat').textContent = ''; };
}
// Hapus catatan: konfirmasi lalu kirim lewat form catatan (catatan.php memeriksa lagi penulis/admin).
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-hapus-catatan]'), li = b && b.closest('li'); if (!li) return;
  konfirmasi({ bahaya: 1, judul: 'Hapus catatan?', isi: 'Catatan yang dihapus tidak bisa dikembalikan.',
    ubah: '<b>' + esc($('b', li).textContent) + '</b><span class="redup">' + esc($('p', li).textContent.slice(0, 80)) + '</span>', ya: 'Ya, hapus', lanjut: function () {
      var f = $('#catatan-form'); isiForm(f, { hapus: b.dataset.hapusCatatan, kembali: halamanIni() }); f.submit();
    } });
});
gambarCatatan();
document.addEventListener('segar', gambarCatatan);

// ---------- segarkan: ambil ulang halaman, ganti isi bagian [data-segar] (id sama) ----------
// Dipakai auto refresh dan tabel. Fokus, dialog yang terbuka, dan layar penuh (mode monitor) tidak terganggu.
function tandaiDiperbarui() { var t = JAM.format(new Date()).slice(0, 5); $$('#diperbarui,#m-diperbarui').forEach(function (el) { el.textContent = t; }); }
function segarkan(url) {
  return fetch(url || location.href).then(function (r) {
    if (/login\.php/.test(r.url)) { location.href = r.url; throw new Error('sesi habis'); }
    return r.text();
  }).then(function (html) {
    var doc = new DOMParser().parseFromString(html, 'text/html');
    $$('[data-segar]').forEach(function (el) {
      var baru = doc.getElementById(el.id); if (!baru) return;
      el.innerHTML = baru.innerHTML;
      if (baru.title) el.title = baru.title;
    });
    document.documentElement.classList.add('tanpa-animasi');
    tandaiDiperbarui();
    document.dispatchEvent(new Event('segar'));
  });
}
APP.segarkan = segarkan;

// ---------- auto refresh ----------
var sisa = 60, timerAuto = null;
function diMonitor() { return document.body.classList.contains('monitor'); }
function tulisSisa() { var t = Math.floor(sisa / 60) + ':' + p2(sisa % 60); $$('#auto-teks,#m-sisa').forEach(function (el) { el.textContent = t; }); }
function setAuto(on) {
  clearInterval(timerAuto); $('#auto').setAttribute('aria-pressed', on); localStorage.setItem('auto', on ? '1' : '');
  if (!on) { $('#auto-teks').textContent = 'Auto'; return; }
  sisa = 60; tulisSisa();
  timerAuto = setInterval(function () {
    if (--sisa <= 0) {
      sisa = 60;
      segarkan().then(function () { if (!diMonitor()) toast('Data diperbarui', 'Muat ulang otomatis tiap 60 detik.', 'info'); });
    }
    tulisSisa();
  }, 1000);
}
APP.setAuto = setAuto;
$('#auto').onclick = function () { setAuto(this.getAttribute('aria-pressed') !== 'true'); };
if ($('#refresh-sekarang')) $('#refresh-sekarang').onclick = function () {
  segarkan().then(function () { toast('Data diperbarui', 'Angka di dashboard sudah yang terbaru.', 'info'); });
};

// ---------- tabel: chip, urutan, jumlah baris, halaman, cari (form GET [data-tabel]) ----------
// Tanpa JS form tetap jalan biasa; dengan JS hanya bagian tabel yang diganti.
var formTabel = $('form[data-tabel]');
if (formTabel) {
  var tundaCari = null;
  var kirimTabel = function (sub) {
    var fd = new FormData(formTabel), q = new URLSearchParams();
    if (sub && sub.name) fd.set(sub.name, sub.value); // hanya tombol pager yang membawa hal, jadi saringan baru mulai dari halaman 1
    fd.forEach(function (v, k) { if (v !== '' && !(k === 'saya' && v === '0')) q.set(k, v); });
    var url = location.pathname + (q.toString() ? '?' + q : '');
    history.replaceState(null, '', url);
    return segarkan(url).then(function () {
      if (sub && sub.name === 'hal') scrollTo({ top: formTabel.getBoundingClientRect().top + scrollY - 84 });
    });
  };
  formTabel.addEventListener('submit', function (e) { e.preventDefault(); kirimTabel(e.submitter); });
  formTabel.addEventListener('change', function (e) { if (e.target.matches('[data-kirim]')) kirimTabel(); });
  formTabel.addEventListener('input', function (e) { if (e.target.matches('[data-cari]')) { clearTimeout(tundaCari); tundaCari = setTimeout(kirimTabel, 300); } });
}
// Tombol PDF: cetak halaman (gaya cetak di style.css), pilih "Simpan sebagai PDF" di dialog browser.
document.addEventListener('click', function (e) { if (e.target.closest('[data-cetak]')) print(); });

// ---------- tema ----------
function setTema(gelap) {
  document.documentElement.dataset.tema = gelap ? 'gelap' : ''; localStorage.setItem('tema', gelap ? 'gelap' : '');
  $('#tema').setAttribute('aria-pressed', gelap); $('#tema').setAttribute('aria-label', gelap ? 'Mode terang' : 'Mode malam');
  $('#tema use').setAttribute('href', gelap ? '#sun' : '#moon');
}
$('#tema').onclick = function () { setTema(document.documentElement.dataset.tema !== 'gelap'); };

// ---------- menu laci (layar 900px ke bawah) ----------
function setMenu(buka) { $('#samping').classList.toggle('terbuka', buka); document.body.classList.toggle('menu-terbuka', buka); $('#tombol-menu').setAttribute('aria-expanded', buka); }
$('#tombol-menu').onclick = function () { setMenu(!$('#samping').classList.contains('terbuka')); };
document.addEventListener('click', function (e) { if ($('#samping').classList.contains('terbuka') && !e.target.closest('#samping,#tombol-menu')) setMenu(false); });
// tooltip nama lengkap hanya untuk label menu yang terpotong "…" (dicek saat disorot, karena lencana dan scrollbar bisa berubah)
$('#samping').addEventListener('mouseover', function (e) { var s = e.target.closest('.submenu a>span:not(.lencana)'); if (s) s.title = s.scrollWidth > s.clientWidth ? s.textContent : ''; });

// ---------- pintasan keyboard ----------
document.addEventListener('keydown', function (e) {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); bukaPalet(); }
  else if (e.key === 'Escape') setMenu(false);
  else if (e.key === '/' && $('#cari') && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) { e.preventDefault(); $('#cari').focus(); }
});

// ---------- logout otomatis ----------
// Keluar sesudah APP.diam detik tanpa gerak mouse, ketik, atau sentuh di semua tab (waktu terakhir di localStorage), lalu login.php
// memberi pengumuman. APP.diam = 0: akun monitor, keluar manual. Server ikut menghitung diam (sudah_login di includes/auth.php),
// jadi selama pengguna aktif tanpa pindah halaman ia dikabari lewat sesi.php paling lama tiap 5 menit.
var DIAM = APP.diam * 1000, tAktif = 0, tKabar = Date.now();
function catatAktif() {
  var n = Date.now(); if (n - tAktif < 5000) return;   // cukup tiap 5 detik
  tAktif = n; localStorage.setItem('aktif', n);
  if (n - tKabar > 300000) { tKabar = n; fetch('sesi.php').then(function (r) { if (r.status === 401) location.href = 'login.php'; }); }
}
function cekDiam() { if (DIAM && Date.now() - (+localStorage.getItem('aktif') || 0) > DIAM) { DIAM = 0; location.href = 'logout.php?diam=1'; } }
if (DIAM) { catatAktif(); ['pointermove', 'pointerdown', 'keydown', 'wheel'].forEach(function (ev) { addEventListener(ev, catatAktif, { passive: true }); }); }

// ---------- mulai ----------
setTema(document.documentElement.dataset.tema === 'gelap');
setAuto(localStorage.getItem('auto') === '1');
tandaiDiperbarui();
setInterval(function () {
  var d = new Date(), t = JAM.format(d), h = TGL.format(d);
  $$('#jam,#m-jam').forEach(function (el) { el.textContent = t; });
  $$('#tanggal,#m-tanggal').forEach(function (el) { el.textContent = h; });   // ikut berganti lewat tengah malam tanpa muat ulang
  cekDiam();
}, 1000);
