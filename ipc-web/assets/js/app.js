// Jam berjalan di bagian atas
var jam = document.getElementById('jam');
if (jam) {
  setInterval(function () {
    var d = new Date(), p = function (n) { return String(n).padStart(2, '0'); };
    jam.textContent = p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
  }, 1000);
}

// Kata-kata di bawah jam. Daftar ini bebas diubah atau ditambah.
var PESAN_HARIAN = [
  'Semangat berkarya hari ini. Satu tugas selesai, satu langkah lebih dekat ke target.',
  'Terima kasih atas kontribusi dan kerja sama tim yang solid hari ini.',
  'Cek tiket yang masih open sebelum pergantian shift.',
  'Link down? Pastikan setiap tiket sudah ada PIC yang menangani.'
];
// 'fade'  = ganti pelan-pelan tiap beberapa detik (disarankan, tidak mengganggu baca data)
// 'geser' = berjalan ke kiri, berhenti kalau kursor diarahkan ke tulisan
// 'diam'  = satu kalimat tetap
var GAYA_PESAN = 'geser';
var JEDA_PESAN = 8000;        // milidetik, dipakai gaya 'fade'
var KECEPATAN_GESER = 20;     // piksel per detik, dipakai gaya 'geser' (makin kecil makin pelan)

(function () {
  var waktu = document.querySelector('.atas .waktu');
  if (!waktu || !PESAN_HARIAN.length) return;

  var kotak = document.createElement('div');
  kotak.className = 'pesan-harian';
  var isi = document.createElement('span');
  kotak.appendChild(isi);
  waktu.appendChild(kotak);

  // Cegah baris kata-kata melebarkan bar atas (tombol Keluar jadi tergeser keluar layar).
  var aturan = document.createElement('style');
  aturan.textContent = '.atas .waktu { min-width: 0; } .atas .keluar { flex-shrink: 0; } .pesan-harian { min-width: 0; max-width: 100%; }';
  document.head.appendChild(aturan);

  // Pengguna yang mematikan animasi di perangkatnya tidak diberi tulisan bergerak.
  var tenang = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (GAYA_PESAN === 'geser' && !tenang) {
    // Teks diulang dua kali supaya putarannya mulus, dan sudah terlihat sejak halaman dibuka.
    var gabung = PESAN_HARIAN.join('          •          ') + '          •          ';
    isi.textContent = gabung + gabung;
    var gaya = document.createElement('style');
    gaya.textContent = '@keyframes geser-mulus { to { transform: translateX(-50%); } }';
    document.head.appendChild(gaya);
    var detik = Math.max(15, Math.round(isi.scrollWidth / 2 / KECEPATAN_GESER));
    isi.style.paddingLeft = '0';
    isi.style.animation = 'geser-mulus ' + detik + 's linear infinite';
    kotak.addEventListener('mouseenter', function () { isi.style.animationPlayState = 'paused'; });
    kotak.addEventListener('mouseleave', function () { isi.style.animationPlayState = 'running'; });
    return;
  }

  var n = Math.floor(Math.random() * PESAN_HARIAN.length);
  isi.textContent = PESAN_HARIAN[n];
  if (GAYA_PESAN === 'diam' || PESAN_HARIAN.length < 2) return;

  var jeda = false;
  kotak.addEventListener('mouseenter', function () { jeda = true; });
  kotak.addEventListener('mouseleave', function () { jeda = false; });
  setInterval(function () {
    if (jeda) return;
    kotak.classList.add('pudar');
    setTimeout(function () {
      n = (n + 1) % PESAN_HARIAN.length;
      isi.textContent = PESAN_HARIAN[n];
      kotak.classList.remove('pudar');
    }, 500);
  }, JEDA_PESAN);
})();

// Pencarian cepat di tabel
document.querySelectorAll('input[data-cari]').forEach(function (kotak) {
  kotak.addEventListener('input', function () {
    var kata = kotak.value.toLowerCase();
    document.querySelectorAll('table.data tbody tr').forEach(function (baris) {
      baris.style.display = baris.textContent.toLowerCase().indexOf(kata) > -1 ? '' : 'none';
    });
  });
});

// Buka/tutup menu samping di layar kecil
var tombol = document.getElementById('tombol-menu');
if (tombol) {
  tombol.addEventListener('click', function () {
    document.getElementById('samping').classList.toggle('terbuka');
  });
}
