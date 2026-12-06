<?php
// Halaman induk tiap grup menu (web_ccr.php, web_co.php, monitor_ccr_co.php): kartu submenu dengan angka ringkas.
// Variabel dari halamannya: $grup (kunci di includes/menu.php) dan $deskripsi. Ikon dan keterangan kartu: MENU_INFO (data.php).
require_once __DIR__ . '/auth.php';
wajib_login();
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/store.php';
require_once __DIR__ . '/komponen.php';

$judul = $grup;
require __DIR__ . '/layout_top.php';
$warna_ikon = ['alert' => 's-open', 'resolved' => 's-resolved', 'cancel' => 's-cancel'];
$aksi_tipe = ['form' => 'Buka form', 'peta' => 'Buka map', 'tabel_db' => 'Lihat data'];
?>
<div class="grid-menu">
  <?php $i = 0; foreach ($menu_samping[$grup] ?? [] as $file => $nama_menu):
      if ($file === basename($_SERVER['SCRIPT_NAME'])) continue;
      [$ik, $ket] = MENU_INFO[$file] ?? [IKON_GRUP[$grup] ?? 'grid', ''];
      $n = jumlah_halaman($file); ?>
  <a class="panel menu-kartu muncul <?= $warna_ikon[$ik] ?? '' ?>" style="--i:<?= $i++ ?>" href="<?= $file ?>">
    <div class="menu-atas"><span class="menu-ikon"><?= ikon($ik) ?></span><?php if ($n !== null): ?><span class="menu-angka"><?= angka($n) ?></span><?php endif; ?></div>
    <span><b><?= e($nama_menu) ?></b><small><?= e($ket) ?></small></span>
    <span class="menu-bawah"><?= $aksi_tipe[$pages[basename($file, '.php')]['tipe'] ?? ''] ?? 'Lihat tiket' ?><?= ikon('arrow') ?></span>
  </a>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/layout_bottom.php';
