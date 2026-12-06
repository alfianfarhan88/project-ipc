<?php
/*
 * Halaman map toko (map_vsat_toko_ipc.php = semua regional, vsat_regional_N.php; $pages tipe 'peta'). Dipanggil render.php dengan $p.
 * GET: kode = langsung ke satu toko (dari DB, palet cari, dashboard), q = cari lokasi bebas (tombol Peta di detail tiket).
 * Daftar toko down digambar assets/js/peta.js per 100 baris (paling lama down di atas) supaya ribuan toko tetap ringan.
 *
 * GMAPS_KEY kosong : peta tanam Google tanpa kunci, satu lokasi per klik.
 * GMAPS_KEY terisi : Google Maps JavaScript API, semua toko tampil sebagai titik (hijau Up, merah Down).
 *                    Kunci dibuat di Google Cloud Console (aktifkan "Maps JavaScript API").
 */
const GMAPS_KEY = '';
// Titik tengah dan zoom awal: 0 = semua regional, 1-4 = regional.
const PUSAT_PETA = [0 => [-2.5, 118, 5], 1 => [-6.6, 106.7, 8], 2 => [-1.5, 102.5, 5], 3 => [-3, 111, 5], 4 => [-5, 124, 5]];

$toko = toko_filter($p['reg']);
$down = toko_down($toko);
$kode = (string)($_GET['kode'] ?? '');
$pilih = null;
if ($kode !== '') {
    foreach ($p['reg'] ? toko_filter() : $toko as $t) { if ($t['kode'] === $kode) { $pilih = $t; break; } }
}
$c = PUSAT_PETA[$p['reg']] ?? PUSAT_PETA[0];
$q = trim((string)($_GET['q'] ?? ''));
$src = 'https://www.google.com/maps?q=' . ($pilih ? $pilih['lat'] . ',' . $pilih['lng'] . '&z=13'
     : ($q !== '' ? urlencode($q) . '&z=12' : $c[0] . ',' . $c[1] . '&z=' . $c[2])) . '&hl=id&output=embed';

$deskripsi .= ' Klik toko untuk melihat lokasinya.';
$segmen = '<a href="map_vsat_toko_ipc.php"' . ($p['reg'] ? '' : ' aria-current="page"') . '>Semua</a>';
foreach (REGIONAL as $r => $nama_reg) $segmen .= '<a href="vsat_regional_' . $r . '.php"' . ($p['reg'] === $r ? ' aria-current="page"' : '') . '>' . $nama_reg . '</a>';
$kepala_aksi = '<nav class="segmen" aria-label="Pilih regional">' . $segmen . '</nav>';
$skrip = ['peta.js'];

require __DIR__ . '/layout_top.php';
?>
<div class="peta-tata">
  <div class="panel peta-kanvas muncul">
    <?php if (GMAPS_KEY === ''): ?>
    <iframe id="peta" title="Peta lokasi toko" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="<?= e($src) ?>"></iframe>
    <?php else: ?>
    <div id="peta" style="position:relative;width:100%;height:100%" role="region" aria-label="Peta lokasi toko"></div>
    <?php endif; ?>
    <div class="peta-legenda" id="peta-legenda" data-segar><span class="kaca s-resolved"><i></i>Up <b><?= angka(count($toko) - count($down)) ?></b></span><span class="kaca s-cancel"><i></i>Down <b><?= angka(count($down)) ?></b></span></div>
  </div>
  <div class="panel daftar-down muncul" style="--i:1">
    <div class="panel-kepala"><div class="panel-judul"><h2>Toko down</h2><span class="jumlah" id="down-jumlah" data-segar style="background:var(--cancel-wash);color:var(--cancel-ink)"><?= angka(count($down)) ?></span></div><span class="redup" style="font-size:12.5px">Paling lama di atas</span></div>
    <label class="cari"><?= ikon('search') ?><input type="search" id="cari-down" placeholder="Cari kode, nama, atau cabang" aria-label="Cari toko down"></label>
    <ul id="daftar-down"></ul>
    <div class="daftar-kaki" id="down-kaki"><span id="down-info"></span><button class="tombol abu kecil" type="button" id="down-lagi">Tampilkan 100 lagi</button></div>
  </div>
</div>
<?php
// k kode, n nama, c cabang, l lama down (teks, kosong = tidak diketahui), la/ln koordinat.
data_json('data-peta', [
    'reg' => REGIONAL[$p['reg']] ?? 'semua regional', 'pilih' => $pilih ? $pilih['kode'] : '', 'kunci' => GMAPS_KEY,
    'down' => array_map(function ($t) {
        $m = toko_down_menit($t);
        return ['k' => $t['kode'], 'n' => $t['nama'], 'c' => cabang_label($t['cabang'] ?? ''), 'l' => $m !== null ? lama_teks($m) : '', 'la' => (float)$t['lat'], 'ln' => (float)$t['lng']];
    }, $down),
    // Titik semua toko hanya untuk mode Maps JavaScript API.
    'toko' => GMAPS_KEY === '' ? [] : array_map(function ($t) {
        return ['k' => $t['kode'], 'n' => $t['nama'], 's' => $t['status'], 'la' => (float)$t['lat'], 'ln' => (float)$t['lng']];
    }, $toko),
    'pusat' => $pilih ? [(float)$pilih['lat'], (float)$pilih['lng'], 13] : $c,
]);
