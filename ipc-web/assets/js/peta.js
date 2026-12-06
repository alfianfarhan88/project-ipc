// Halaman map toko (includes/halaman_peta.php): daftar toko down (cari, per 100 baris) dan fokus peta ke toko yang diklik.
// Butuh app.js ($, $$, fmt, esc, ikon). Data dari <script id="data-peta">, diperbarui auto refresh (data-segar).
var PETA, pt = { q: '', batas: 100, pilih: '' }, fokusApi = null;
function muatPeta() { PETA = JSON.parse($('#data-peta').textContent); }
function sematan(la, ln, z) { return 'https://www.google.com/maps?q=' + la + ',' + ln + '&z=' + z + '&hl=id&output=embed'; }

function gambarDown() {
  var q = pt.q.toLowerCase(), cocok = q ? PETA.down.filter(function (t) { return (t.k + ' ' + t.n + ' ' + t.c).toLowerCase().indexOf(q) > -1; }) : PETA.down;
  $('#daftar-down').innerHTML = cocok.length ? cocok.slice(0, pt.batas).map(function (t) {
    return '<li><button type="button" data-kode="' + esc(t.k) + '" aria-pressed="' + (t.k === pt.pilih) + '"><span class="titik"></span><span><b>' + esc(t.n) + '</b><small><span class="kode">' + esc(t.k) + '</span> ' + esc(t.c) + ' &middot; down' + (t.l ? ' ' + t.l : '') + '</small></span>' + ikon('pin') + '</button></li>';
  }).join('') : '<li class="kosong-kecil">' + (q ? 'Tidak ada toko down yang cocok dengan &ldquo;' + esc(pt.q) + '&rdquo;.' : 'Tidak ada toko down di ' + esc(PETA.reg) + '.') + '</li>';
  $('#down-kaki').hidden = !cocok.length; $('#down-lagi').hidden = cocok.length <= pt.batas;
  $('#down-info').textContent = 'Menampilkan ' + fmt(Math.min(pt.batas, cocok.length)) + ' dari ' + fmt(cocok.length);
}
function fokusToko(kode) {
  var t = PETA.down.filter(function (x) { return x.k === kode; })[0]; if (!t) return;
  pt.pilih = kode;
  if (fokusApi) fokusApi(t); else $('#peta').src = sematan(t.la, t.ln, 13);
  $$('#daftar-down button').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.kode === kode); });
}
$('#daftar-down').onclick = function (e) { var b = e.target.closest('button[data-kode]'); if (b) fokusToko(b.dataset.kode); };
$('#cari-down').oninput = function () { pt.q = this.value; pt.batas = 100; gambarDown(); };
$('#down-lagi').onclick = function () { pt.batas += 100; gambarDown(); };

// Mode Google Maps JavaScript API (GMAPS_KEY di halaman_peta.php terisi): semua toko jadi titik di satu peta.
function pakaiApi() {
  window.initPeta = function () {
    var peta = new google.maps.Map($('#peta'), { center: { lat: PETA.pusat[0], lng: PETA.pusat[1] }, zoom: PETA.pusat[2], mapTypeControl: false, streetViewControl: false }),
        info = new google.maps.InfoWindow(), tanda = {};
    function buka(t) {
      peta.panTo({ lat: t.la, lng: t.ln }); peta.setZoom(16);
      var d = document.createElement('div'); d.textContent = t.k + ' - ' + t.n; info.setContent(d); info.open(peta, tanda[t.k]);
    }
    PETA.toko.forEach(function (t) {
      var m = new google.maps.Marker({ position: { lat: t.la, lng: t.ln }, map: peta, title: t.n,
        icon: 'https://maps.google.com/mapfiles/ms/icons/' + (t.s === 'Down' ? 'red' : 'green') + '-dot.png' });
      m.addListener('click', function () { buka(t); });
      tanda[t.k] = m;
    });
    fokusApi = buka;
  };
  var s = document.createElement('script');
  s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(PETA.kunci) + '&callback=initPeta';
  s.async = true; document.head.appendChild(s);
}

muatPeta(); pt.pilih = PETA.pilih; gambarDown();
if (PETA.kunci) pakaiApi();
// Di ponsel tab regional bisa digeser; tab yang aktif dibawa ke area terlihat.
(function () { var a = $('.segmen [aria-current]'); if (a) a.parentNode.scrollLeft = a.offsetLeft - a.parentNode.offsetLeft - 40; })();
// Auto refresh: daftar digambar ulang, peta tidak dimuat ulang.
document.addEventListener('segar', function () { muatPeta(); gambarDown(); });
