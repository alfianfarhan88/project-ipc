<?php
// Dashboard: sapaan, kartu tiket CCR/CO, status link toko, perlu perhatian, aktivitas, tren, CO terbaru, dan mode monitor (TV).
// Bagian bertanda data-segar diganti isinya oleh auto refresh (assets/js/app.js); tren dan monitor di assets/js/dashboard.js.
require_once __DIR__ . '/includes/auth.php';
wajib_login();
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/komponen.php';

$judul = 'Dashboard';
$tanpa_kepala = true;
$skrip = ['dashboard.js'];

/* ---------- tiket per status ---------- */
$tiket = store_baca('tiket');
$n = ['CCR' => [], 'CO' => []];
$jalan = ['CCR' => 0, 'CO' => 0];
foreach ($tiket as $r) {
    if (!isset($n[$r['jenis']])) continue;
    $n[$r['jenis']][$r['status']] = ($n[$r['jenis']][$r['status']] ?? 0) + 1;
    if (berjalan($r)) $jalan[$r['jenis']]++;
}
// [ikon, gaya ikon, keterangan, [status => tujuan klik]]
$kartu = [
    'CCR' => ['ticket', '--wash:var(--accent-wash);--w:var(--accent)', 'Laporan masalah VSAT di toko.', [
        'Open' => 'problem_vsat_open.php', 'Close' => 'problem_vsat_close.php']],
    'CO' => ['swap', '--wash:var(--orange-wash);--w:#d9701a', 'Change order perangkat dan layanan VSAT.', [
        'Open' => 'list_co.php?status=Open', 'Inprogress' => 'list_co.php?status=Inprogress', 'Waiting Approval' => 'list_co.php?status=Waiting+Approval',
        'Resolved' => 'co_vsat_closed.php', 'Cancel' => 'co_vsat_cancel.php']],
];
$tren = tren_harian();   // [jenis => [masuk per hari, selesai per hari]], indeks 364 = hari ini; dipakai kartu dan grafik tren
$warna = ['Open' => 'open', 'Inprogress' => 'progress', 'Waiting Approval' => 'waiting', 'Resolved' => 'resolved', 'Close' => 'resolved', 'Cancel' => 'cancel'];

/* ---------- toko ---------- */
$toko = toko_filter();
$down = toko_down($toko);
$nd = count($down);
$total_toko = count($toko);
$up = $total_toko - $nd;
$reg = array_fill_keys(array_keys(REGIONAL), ['t' => 0, 'd' => 0]);
foreach ($toko as $x) {
    $g = toko_regional_dari($x);
    if (!isset($reg[$g])) continue;
    $reg[$g]['t']++;
    if ($x['status'] === 'Down') $reg[$g]['d']++;
}

/* ---------- daftar ---------- */
// Tiket berjalan paling lama: tanggal dibuka paling awal.
$perhatian = array_values(array_filter($tiket, 'berjalan'));
usort($perhatian, function ($a, $b) { return strcmp($a['tanggal'], $b['tanggal']); });
$perhatian = array_slice($perhatian, 0, 5);
$terbaru = array_slice(tiket_filter('CO', ['Open', 'Inprogress', 'Waiting Approval', 'Resolved']), 0, 5);
// Aktivitas kerja saja (tanpa login/logout/unduh/tes), 4 terakhir.
$aktivitas = array_slice(array_reverse(array_values(array_filter(baca_log(), function ($x) {
    return !in_array($x['aksi'], ['Login', 'Logout', 'Unduh Excel', 'Tes database'], true);
}))), 0, 4);
// Nama aksi di log (catat_log) -> kalimat: "Buat CO" -> "membuat CO". strtr mengganti kunci terpanjang lebih dulu.
$kata_kerja = ['Buat' => 'membuat', 'Input' => 'membuat','Ubah status' => 'mengubah status', 'Ubah' => 'mengubah', 'Close' => 'menutup', 'Cancel' => 'membatalkan',
               'Waiting Approval' => 'mengajukan Waiting Approval', 'Tambah' => 'menambah', 'Hapus' => 'menghapus'];

$jam = (int)date('G');
$salam = 'Selamat ' . ($jam < 11 ? 'pagi' : ($jam < 15 ? 'siang' : ($jam < 18 ? 'sore' : 'malam')));

require __DIR__ . '/includes/layout_top.php';
?>
<div class="dash">
  <div class="panel monitor-bar khusus-monitor">
    <span class="merek-logo"><img src="assets/img/logo-ipc.jpeg" alt="IPC"></span>
    <div><h1>Monitoring VSAT IPC</h1><p><span class="live">Live</span> &middot; diperbarui <span class="mono" id="m-diperbarui"><?= date('H:i') ?></span> &middot; refresh otomatis <span class="mono" id="m-sisa">1:00</span></p></div>
    <div class="monitor-jam"><b id="m-jam"><?= date('H:i:s') ?></b><small id="m-tanggal"><?= tanggal_id() ?></small></div>
    <button class="tombol abu" type="button" id="keluar-monitor"><?= ikon('shrink') ?>Keluar<kbd>Esc</kbd></button>
  </div>

  <div class="panel sapaan muncul">
    <div>
      <span class="garis-ipc"></span>
      <h1><?= $salam ?>, <?= e(nama_depan($_SESSION['nama'] ?? 'Pengguna')) ?></h1>
      <p id="sapaan-angka" data-segar><b><?= angka($jalan['CCR']) ?> tiket CCR</b> dan <b><?= angka($jalan['CO']) ?> tiket CO</b> masih berjalan. <b><?= angka($nd) ?> toko</b> sedang down.</p>
      <p class="pesan"><?= ikon('info') ?><?= e(PESAN_HARIAN[(int)date('z') % count(PESAN_HARIAN)]) ?></p>
    </div>
    <div class="sapaan-aksi"><span class="kaca"><i></i>Diperbarui <span class="mono" id="diperbarui"><?= date('H:i') ?></span></span><button class="tombol abu kecil" type="button" id="refresh-sekarang"><?= ikon('refresh') ?>Refresh</button><button class="tombol kecil" type="button" id="masuk-monitor" title="Tampilkan dashboard layar penuh untuk TV monitoring"><?= ikon('expand') ?>Mode monitor</button></div>
  </div>

  <div class="grid-ringkas">
    <?php $i = 0; foreach ($kartu as $j => [$ik, $gaya, $ket, $tujuan]): $k = strtolower($j); ?>
    <div class="panel kartu k-<?= $k ?> muncul" style="--i:<?= ++$i ?>" id="kartu-<?= $k ?>" data-segar>
      <div class="kartu-kepala"><span class="kartu-ikon" style="<?= $gaya ?>"><?= ikon($ik) ?></span><span><b>Tiket <?= $j ?></b><small><?= $ket ?></small></span></div>
      <div class="donat">
        <?php $seg = []; foreach ($tujuan as $s => $url) $seg[] = [$n[$j][$s] ?? 0, 'var(--' . $warna[$s] . ')', $s, $url]; ?>
        <?= donat_svg($seg, "Tiket $j per status, klik warna untuk membuka daftarnya") ?>
        <div><b><?= angka($jalan[$j]) ?></b><span>masih berjalan</span><small>dari <?= angka(array_sum($n[$j])) ?> tiket</small></div>
      </div>
      <ul class="legenda">
        <?php foreach ($tujuan as $s => $url): ?>
        <li<?= $s === 'Cancel' ? ' class="pisah"' : '' ?>><a class="s-<?= kelas_status($s) ?>" href="<?= e($url) ?>"><span><?= $s ?></span><b><?= angka($n[$j][$s] ?? 0) ?></b><?= ikon('kanan') ?></a></li>
        <?php endforeach; ?>
      </ul>
      <p class="masuk-harian"><span>Masuk hari ini</span><b><?= angka($tren[$j][0][364]) ?></b><small>kemarin <?= angka($tren[$j][0][363]) ?></small></p>
    </div>
    <?php endforeach; ?>
    <div class="panel kartu-gelap muncul" style="--i:3" id="kartu-toko" data-segar>
      <div class="status-toko">
        <div class="donat">
          <?= donat_svg([[$up, '#8fb8ef', 'Up', 'map_vsat_toko_ipc.php'], [$nd, 'var(--down)', 'Down', 'map_vsat_toko_ipc.php']],
                        'Status link toko, ' . persen($up, $total_toko) . ' online. Klik warna untuk membuka map', 'toko') ?>
          <div><b><?= persen($up, $total_toko) ?></b><span>online</span></div>
        </div>
        <b class="angka-down"><?= angka($nd) ?></b>
        <strong>toko sedang down</strong>
        <p>dari <?= angka($total_toko) ?> toko VSAT, <?= angka($up) ?> Up.</p>
        <a class="tombol-peta" href="map_vsat_toko_ipc.php"><?= ikon('pin') ?>Buka map toko down</a>
      </div>
      <div class="regional">
        <h3>Toko down per regional</h3>
        <?php foreach (REGIONAL as $r => $nama_reg): $x = $reg[$r]; ?>
        <a href="vsat_regional_<?= $r ?>.php" title="Buka map <?= $nama_reg ?>"><span><?= $nama_reg ?></span><span class="bar"><i style="width:<?= $x['d'] ? max(2, round($x['d'] / $x['t'] * 100, 1)) : 0 ?>%"></i></span><em><b><?= angka($x['d']) ?></b> / <?= angka($x['t']) ?></em></a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="grid-dua">
    <div class="panel k-perhatian muncul" style="--i:4">
      <div class="panel-kepala"><div class="panel-judul"><?= ikon('clock') ?><h2>Perlu perhatian</h2></div><span class="redup" style="font-size:12.5px">Tiket berjalan paling lama</span></div>
      <ul class="daftar" id="perhatian" data-segar>
        <?php foreach ($perhatian as $r): ?>
        <li><button type="button" data-no="<?= e($r['no']) ?>"><span class="usia <?= kelas_umur($r) ?>"><b><?= umur_hari($r) ?></b>hari</span><span class="perhatian-teks"><span><span class="mono"><?= e($r['no']) ?></span><?= pill($r['status']) ?></span><small><?= $r['jenis'] ?> &middot; <?= e(cabang_label($r['cabang'])) ?> &middot; toko <?= e($r['kode']) ?> &middot; <?= e(tiket_masalah($r)) ?></small></span><?= tiket_pic($r) !== '' ? orang(tiket_pic($r)) : '' ?><?= ikon('kanan') ?></button></li>
        <?php endforeach; ?>
        <?php if (!$perhatian): ?><li class="redup">Tidak ada tiket yang masih berjalan.</li><?php endif; ?>
      </ul>
    </div>
    <div class="panel k-aktivitas muncul" style="--i:5">
      <div class="panel-kepala"><div class="panel-judul"><?= ikon('refresh') ?><h2>Riwayat aktivitas</h2></div><?php if (bisa_kelola()): ?><a class="tombol abu kecil" href="log_aktivitas.php">Lihat log<?= ikon('arrow') ?></a><?php endif; ?></div>
      <ul class="aktivitas" id="aktivitas" data-segar>
        <?php foreach ($aktivitas as $x):
            $nama = !empty($x['nama']) ? $x['nama'] : $x['user'];
            // "26IPC..., Open -> Inprogress, oleh Nama" -> nomor/kode ditebalkan, nama pengubah sudah tampil di depan.
            preg_match('/^([^\s,]*)(.*)$/s', preg_replace('/, oleh .*$/s', '', $x['detail']), $d); ?>
        <li><span class="avatar"><?= e(inisial($nama)) ?></span><div><p><b><?= e(nama_depan($nama)) ?></b> <?= e(strtr($x['aksi'], $kata_kerja)) ?> <b><?= e($d[1]) ?></b><?= e(str_replace(' -> ', ' → ', $d[2])) ?></p><small><?= e(waktu_lalu($x['waktu'])) ?></small></div></li>
        <?php endforeach; ?>
        <?php if (!$aktivitas): ?><li class="redup">Belum ada aktivitas.</li><?php endif; ?>
      </ul>
    </div>
  </div>

  <div class="tren-blok">
    <div class="tren-kepala">
      <h2>Tren tiket<span id="tren-ket"></span></h2>
      <div class="alat">
        <div class="saring" id="tren-rentang" role="group" aria-label="Rentang waktu tren">
          <button type="button" data-r="7">7 hari</button><button type="button" data-r="14">14 hari</button><button type="button" data-r="30">30 hari</button><button type="button" data-r="90">90 hari</button><button type="button" data-r="365">1 tahun</button><button type="button" data-r="atur"><?= ikon('clock') ?>Atur tanggal</button>
        </div>
        <div class="alat" id="tren-atur" hidden>
          <label class="pilih">Dari<input type="date" id="tren-dari"></label>
          <label class="pilih">Sampai<input type="date" id="tren-sampai"></label>
        </div>
      </div>
      <span class="galat" id="tren-galat" aria-live="polite"></span>
    </div>
    <div class="tren-dua k-tren">
      <div class="panel tren-panel muncul" style="--i:6" data-tren="CCR"></div>
      <div class="panel tren-panel muncul" style="--i:7" data-tren="CO"></div>
    </div>
  </div>

  <div class="panel k-terbaru muncul" style="--i:7">
    <div class="panel-kepala"><div class="panel-judul"><h2>CO terbaru</h2><span class="jumlah"><?= count($terbaru) ?></span></div><a class="tombol abu kecil" href="list_co.php">Lihat semua<?= ikon('arrow') ?></a></div>
    <div class="gulung"><table class="data"><thead><tr><th>No. CO</th><th>Cabang</th><th>Kode toko</th><th>PIC</th><th>Kategori</th><th>Status</th><th>NOC</th><th>Durasi</th></tr></thead>
      <tbody id="t-dash" data-segar><?php foreach ($terbaru as $r) echo baris_tiket($r); ?><?= $terbaru ? '' : baris_kosong(8, 'Belum ada tiket CO.') ?></tbody></table></div>
  </div>

  <div class="panel k-down khusus-monitor">
    <div class="panel-kepala"><div class="panel-judul"><?= ikon('wifi-off') ?><h2>Toko down</h2><span class="jumlah" id="mon-down-jumlah" data-segar style="background:var(--cancel-wash);color:var(--cancel-ink)"><?= angka($nd) ?></span></div><span class="redup" style="font-size:12.5px">Paling lama down</span></div>
    <ul class="toko-down" id="toko-down" data-segar>
      <?php foreach (array_slice($down, 0, 30) as $t): $m = toko_down_menit($t); $lama = $m !== null ? lama_teks($m) : ''; ?>
      <li><a href="map_vsat_toko_ipc.php?kode=<?= urlencode($t['kode']) ?>" aria-label="Buka map <?= e($t['nama']) ?><?= $lama ? ', down ' . $lama : '' ?>"><span class="titik"></span><b><?= e($t['nama']) ?></b><span class="kode"><?= e($t['kode']) ?></span><small><?= str_replace('Regional', 'Reg', REGIONAL[toko_regional_dari($t)] ?? '-') ?><?= $lama ? ' &middot; ' . $lama : '' ?></small><?= ikon('pin') ?></a></li>
      <?php endforeach; ?>
      <?php if ($nd > 30): ?><li class="lagi"><a href="map_vsat_toko_ipc.php">+<?= angka($nd - 30) ?> toko down lainnya, buka map</a></li><?php endif; ?>
    </ul>
  </div>
</div>
<?php
data_json('data-tiket', array_map('tiket_json', array_merge($perhatian, $terbaru)));
data_json('data-tren', ['hariIni' => date('Y-m-d')] + $tren);
require __DIR__ . '/includes/layout_bottom.php';
