// Dashboard (index.php): sorot donat, tren tiket CCR/CO dengan rentang waktu, dan mode monitor (TV).
// Butuh app.js ($, $$, p2, fmt, ikon, toast, APP). Data tren dari <script id="data-tren"> (tren_harian() di includes/store.php).
var BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'], HARI = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

// ---------- donat: arahkan ke segmen -> angka di tengah ----------
function pasangDonat() {
  $$('.donat').forEach(function (el) {
    var tengah = el.lastElementChild, asli = tengah.innerHTML;
    el.querySelectorAll('a').forEach(function (a) {
      a.onmouseenter = a.onfocus = function () { tengah.innerHTML = '<b>' + a.dataset.n + '</b><span>' + a.dataset.label + '</span><small>klik untuk buka</small>'; };
      a.onmouseleave = a.onblur = function () { tengah.innerHTML = asli; };
    });
  });
}

// ---------- tren CCR dan CO, rentang waktu bisa dipilih ----------
// TREN[j] = [masuk per hari, selesai per hari] 365 hari, indeks terakhir = hari ini.
var TREN, HARI_INI;
function muatTren() { TREN = JSON.parse($('#data-tren').textContent); HARI_INI = new Date(TREN.hariIni + 'T00:00'); }
function tgl(n) { var d = new Date(HARI_INI); d.setDate(d.getDate() - n); return d; }
var SERI = [['Masuk', 'masuk'], ['Selesai', 'selesai']];
// Batas atas sumbu Y yang mudah dibaca (2, 4, 12, 40, 2.000, ...); setengahnya selalu bilangan bulat.
function batasAtas(n) { var p = Math.pow(10, Math.floor(Math.log10(Math.max(n, 2)))); return [1, 1.2, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10].map(function (k) { return Math.round(k * p); }).filter(function (v) { return v >= n && v % 2 === 0; })[0]; }
// a dan b = berapa hari lalu (dari, sampai); p = tombol rentang yang aktif.
var rentang = { a: 13, b: 0, p: '14' };
function tglPendek(d) { return d.getDate() + ' ' + BULAN[d.getMonth()]; }
// Tahun akhir ditambahkan pemanggil; tahun awal hanya ditulis bila berbeda.
function rentangTgl(a, b) { return +a === +b ? tglPendek(a) : a.getFullYear() !== b.getFullYear() ? tglPendek(a) + ' ' + a.getFullYear() + ' – ' + tglPendek(b) : a.getMonth() === b.getMonth() ? a.getDate() + '–' + tglPendek(b) : tglPendek(a) + ' – ' + tglPendek(b); }
function isoTgl(d) { return d.getFullYear() + '-' + p2(d.getMonth() + 1) + '-' + p2(d.getDate()); }
function hariLalu(v) { return Math.round((HARI_INI - new Date(v + 'T00:00')) / 864e5); }
// Sampai 31 hari: per hari; sampai 120 hari: per 7 hari (kelompok terakhir = 7 hari terakhir); lebih: per bulan kalender.
function kelompokTren() {
  var n = rentang.a - rentang.b + 1, mode = n <= 31 ? 'hari' : n <= 120 ? 'minggu' : 'bulan', out = [];
  for (var lalu = rentang.a; lalu >= rentang.b; lalu--) {
    var d = tgl(lalu), kunci = mode === 'hari' ? lalu : mode === 'minggu' ? Math.floor((lalu - rentang.b) / 7) : d.getFullYear() * 12 + d.getMonth(), k = out[out.length - 1];
    if (!k || k.kunci !== kunci) out.push(k = { kunci: kunci, awal: d, v: { CCR: [0, 0], CO: [0, 0] } });
    k.akhir = d;
    for (var j in k.v) { k.v[j][0] += TREN[j][0][364 - lalu]; k.v[j][1] += TREN[j][1][364 - lalu]; }
  }
  return { mode: mode, n: n, b: out };
}
function gambarTren() {
  var g = kelompokTren(), nb = g.b.length, langkah = Math.ceil(nb / (g.mode === 'hari' ? 14 : g.mode === 'minggu' ? 7 : 13)),
      nama = (rentang.p === '365' ? '1 tahun' : g.n + ' hari') + (g.mode === 'hari' ? '' : ' · per ' + g.mode);
  $('#tren-ket').textContent = rentangTgl(tgl(rentang.a), tgl(rentang.b)) + ' ' + tgl(rentang.b).getFullYear();
  $$('[data-tren]').forEach(function (p) {
    var j = p.dataset.tren, data = g.b.map(function (k) { return k.v[j]; }),
        maks = batasAtas(Math.max.apply(null, data.map(function (v) { return Math.max(v[0], v[1]); }))),
        tabelOn = !!p.querySelector('[data-tabel][aria-pressed=true]'), plot = '', baris = '';
    function per(v, f) { return SERI.map(function (s, k) { return f(s, v[k]); }).join(''); }
    // Warna ikut jenis tiket: --ccr-masuk, --co-selesai, dst.
    function warna(s) { return 'var(--' + j.toLowerCase() + '-' + s[1] + ')'; }
    g.b.forEach(function (k, i) {
      var d = k.awal, ke = nb - 1 - i, label = g.mode === 'hari' ? HARI[d.getDay()] + ', ' + tglPendek(d) : rentangTgl(k.awal, k.akhir) + (g.mode === 'bulan' ? ' ' + d.getFullYear() : ''),
          sumbu = g.mode === 'hari' ? d.getDate() : g.mode === 'minggu' ? tglPendek(d) : BULAN[d.getMonth()] + (d.getMonth() === 0 ? ' ' + String(d.getFullYear()).slice(2) : '');
      plot += '<div class="tren-hari' + (g.mode === 'hari' && d.getDay() === 0 ? ' libur' : '') + (ke % langkah === 0 && (ke / langkah) % 2 ? ' l2' : '') + '" tabindex="0" data-i="' + i + '" data-label="' + label + '" aria-label="' + label + ': ' + j + ' masuk ' + fmt(data[i][0]) + ', selesai ' + fmt(data[i][1]) + '">'
        + per(data[i], function (s, v) { return '<i style="height:' + v / maks * 100 + '%;background:' + warna(s) + '"></i>'; }) + (ke % langkah === 0 ? '<small>' + sumbu + '</small>' : '') + '</div>';
      baris += '<tr><td>' + label + '</td>' + per(data[i], function (s, v) { return '<td>' + fmt(v) + '</td>'; }) + '</tr>';
    });
    p.innerHTML = '<div class="panel-kepala"><div class="panel-judul">' + ikon(j === 'CCR' ? 'ticket' : 'swap') + '<h2>Tren ' + j + ' <span class="redup">' + nama + '</span></h2></div>'
      + '<button class="tombol abu kecil" type="button" data-tabel aria-pressed="' + tabelOn + '">' + ikon('table') + 'Tabel</button></div>'
      + '<div class="tren-leg">' + SERI.map(function (s, k) { return '<span class="leg"><i style="background:' + warna(s) + '"></i>' + s[0] + ' <b>' + fmt(data.reduce(function (a, v) { return a + v[k]; }, 0)) + '</b></span>'; }).join('') + '</div>'
      + '<div class="tren"' + (tabelOn ? ' hidden' : '') + '><div class="tren-y" data-maks="' + fmt(maks) + '"><span style="top:0">' + fmt(maks) + '</span><span style="top:50%">' + fmt(maks / 2) + '</span><span style="top:100%">0</span></div><div class="tren-plot" style="--n:' + nb + '">' + plot + '</div><div class="tren-tip" hidden></div></div>'
      + '<div class="gulung"' + (tabelOn ? '' : ' hidden') + '><table class="data"><thead><tr><th>' + (g.mode === 'hari' ? 'Tanggal' : 'Periode') + '</th><th>' + j + ' masuk</th><th>' + j + ' selesai</th></tr></thead><tbody>' + baris + '</tbody></table></div>';
    var tren = p.querySelector('.tren'), tip = p.querySelector('.tren-tip');
    p.querySelectorAll('.tren-hari').forEach(function (el) {
      el.onmouseenter = el.onfocus = function () {
        var i = +el.dataset.i, r = el.getBoundingClientRect(), w = tren.getBoundingClientRect(), tinggi = Math.max(data[i][0], data[i][1]);
        tip.innerHTML = '<b>' + el.dataset.label + '</b>' + per(data[i], function (s, v) { return '<div><i style="background:' + warna(s) + '"></i>' + j + ' ' + s[0].toLowerCase() + '<span>' + fmt(v) + '</span></div>'; });
        // Tooltip dijaga tetap di dalam panel, juga untuk batang pertama dan terakhir.
        tip.style.left = Math.min(Math.max(r.left - w.left + r.width / 2, 84), w.width - 84) + 'px'; tip.style.top = (r.top - w.top + Math.min(100 - tinggi / maks * 100, 85) / 100 * r.height - 8) + 'px'; tip.hidden = false;
      };
      el.onmouseleave = el.onblur = function () { tip.hidden = true; };
    });
    p.querySelector('[data-tabel]').onclick = function () { var on = this.getAttribute('aria-pressed') !== 'true'; this.setAttribute('aria-pressed', on); tren.hidden = on; p.querySelector('.gulung').hidden = !on; };
  });
  $$('#tren-rentang [data-r]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.r === rentang.p); });
}
function batasTanggal() {
  $('#tren-dari').min = $('#tren-sampai').min = isoTgl(tgl(364));
  $('#tren-dari').max = $('#tren-sampai').max = isoTgl(HARI_INI);
}
$('#tren-rentang').onclick = function (e) {
  var b = e.target.closest('[data-r]'); if (!b) return;
  rentang.p = b.dataset.r; $('#tren-atur').hidden = rentang.p !== 'atur';
  if (rentang.p === 'atur') { $('#tren-dari').value = isoTgl(tgl(rentang.a)); $('#tren-sampai').value = isoTgl(tgl(rentang.b)); $('#tren-dari').focus(); }
  else { rentang.a = +rentang.p - 1; rentang.b = 0; $('#tren-galat').textContent = ''; }
  gambarTren();
};
$('#tren-atur').onchange = function () {
  var dari = $('#tren-dari'), sampai = $('#tren-sampai'), a = hariLalu(dari.value), b = hariLalu(sampai.value),
      salah = !dari.value || !sampai.value ? 'Isi tanggal dari dan sampai.' : a < b ? 'Tanggal dari harus sebelum tanggal sampai.' : a > 364 || b < 0 ? 'Data tren tersedia untuk 365 hari terakhir.' : '';
  $('#tren-galat').textContent = salah;
  [dari, sampai].forEach(function (el) { if (salah) el.setAttribute('aria-invalid', 'true'); else el.removeAttribute('aria-invalid'); });
  if (!salah) { rentang.a = a; rentang.b = b; gambarTren(); }
};

// ---------- mode monitor (layar penuh untuk TV) ----------
var autoSebelum = false;
function setMonitor(on) {
  if (on === diMonitor()) return;
  document.body.classList.toggle('monitor', on);
  if (on) {
    autoSebelum = $('#auto').getAttribute('aria-pressed') === 'true'; APP.setAuto(true);
    var el = document.documentElement;
    if (el.requestFullscreen) el.requestFullscreen().catch(function () { toast('Layar penuh ditolak browser', 'Tekan F11 untuk layar penuh. Mode monitor tetap aktif.', 'gagal'); });
  } else {
    APP.setAuto(autoSebelum);
    if (document.fullscreenElement) document.exitFullscreen();
  }
}
$('#masuk-monitor').onclick = function () { setMonitor(true); };
$('#keluar-monitor').onclick = function () { setMonitor(false); };
document.addEventListener('fullscreenchange', function () { if (!document.fullscreenElement) setMonitor(false); });
// Esc juga keluar kalau layar penuh ditolak browser (tanpa layar penuh, Esc tidak memicu fullscreenchange).
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMonitor(false); });

// ---------- mulai; auto refresh mengganti isi kartu dan data-tren, jadi dipasang/digambar ulang ----------
function mulai() { pasangDonat(); muatTren(); batasTanggal(); gambarTren(); }
mulai();
document.addEventListener('segar', mulai);
