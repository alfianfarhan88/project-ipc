<?php
require_once __DIR__ . '/includes/auth.php';
wajib_login();
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/komponen.php';

$judul = 'Dashboard';
$ccr = array_count_values(array_column(tiket_filter('CCR'), 'status'));
$co  = array_count_values(array_column(tiket_filter('CO'), 'status'));
$toko_down = count(array_filter(store_baca('toko'), function ($x) { return $x['status'] === 'Down'; }));

$terbaru_co = array_slice(tiket_filter('CO', ['Open', 'Inprogress', 'Waiting Approval', 'Resolved']), 0, 5);
$terbaru = ['judul' => 'CO terbaru', 'kolom' => kolom_tiket_lengkap('CO'), 'baris' => array_map('tiket_baris', $terbaru_co)];

require __DIR__ . '/includes/layout_top.php';
tampil_flash();
?>
<div class="deret-stat">
  <?= kartu_stat('Open', $ccr['Open'] ?? 0, 'CCR') ?>
  <?= kartu_stat('Inprogress', $ccr['Inprogress'] ?? 0, 'CCR') ?>
  <?= kartu_stat('Inprogress', $co['Inprogress'] ?? 0, 'CO') ?>
  <?= kartu_stat('Waiting Approval', $co['Waiting Approval'] ?? 0, 'CO') ?>
</div>
<?php cetak_tabel($terbaru, 'baca'); ?>
<p class="ket">Toko dengan link down saat ini: <b><?= $toko_down ?></b>. <a href="map_vsat_toko_ipc.php">Lihat peta VSAT</a></p>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
