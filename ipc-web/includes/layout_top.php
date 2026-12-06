<?php
/*
 * Kerangka atas halaman: menu samping, bar atas, judul halaman.
 * Variabel dari halaman: $judul, $deskripsi, $kepala_aksi (HTML di kanan judul), $kepala_atas (HTML di atas judul),
 * $tanpa_kepala (dashboard), $halaman_aktif (menu yang ditandai, bawaan = file ini).
 */
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/store.php';
require_once __DIR__ . '/komponen.php';
$menu_samping = require __DIR__ . '/menu.php';
$halaman_aktif = $halaman_aktif ?? basename($_SERVER['SCRIPT_NAME']);
$nama_pengguna = $_SESSION['nama'] ?? 'Pengguna';
$foto = $_SESSION['foto'] ?? '';

// Lencana angka di menu: halaman tiket dan peta. Merah untuk tiket yang masih open dan toko down.
function lencana($file) {
    global $pages;
    $p = $pages[basename($file, '.php')] ?? null;
    if (!$p || !in_array($p['tipe'], ['tiket', 'peta'], true)) return '';
    $n = jumlah_halaman($file);
    $waspada = in_array($file, ['problem_vsat_open.php', 'map_vsat_toko_ipc.php'], true);
    // Dibatasi 999+ supaya ribuan toko down tidak merusak lebar menu; angka lengkap di tooltip.
    return '<span class="lencana' . ($waspada ? ' waspada' : '') . '" id="l-' . basename($file, '.php') . '" data-segar title="' . angka($n) . ($p['tipe'] === 'peta' ? ' toko down' : ' tiket') . '">'
         . ($n > 999 ? '999+' : $n) . '</span>';
}
$ada_grup_aktif = false;
foreach ($menu_samping as $item_menu) { if (isset($item_menu[$halaman_aktif])) $ada_grup_aktif = true; }
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - <?= APP_NAME ?></title>
<script>if(localStorage.getItem('tema')==='gelap')document.documentElement.dataset.tema='gelap'</script>
<link rel="icon" href="assets/img/logo-ipc.jpeg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php ikon_sprite(); ?>
<a class="lewati" href="#isi">Lewati ke konten</a>
<aside class="samping" id="samping" aria-label="Menu samping">
  <a class="merek" href="index.php"><span class="merek-logo"><img src="assets/img/logo-ipc.jpeg" alt="IPC"></span><span><b>Monitoring VSAT</b><small>Network Operations</small></span></a>
  <nav class="nav" aria-label="Navigasi utama">
    <span class="nav-label">Menu utama</span>
    <a<?= $halaman_aktif === 'index.php' ? ' class="aktif" aria-current="page"' : '' ?> href="index.php"><?= ikon('grid') ?>Dashboard</a>
    <?php foreach ($menu_samping as $grup_menu => $item_menu):
        $buka = isset($item_menu[$halaman_aktif]) || (!$ada_grup_aktif && $grup_menu === 'Web CCR'); ?>
    <?php if ($grup_menu === 'Admin'): ?><span class="nav-label">Admin</span><?php endif; ?>
    <details<?= $buka ? ' open' : '' ?>><summary><?= ikon(IKON_GRUP[$grup_menu] ?? 'grid') ?><?= e($grup_menu) ?><svg class="ikon chev" aria-hidden="true"><use href="#chevron"/></svg></summary><div class="submenu">
      <?php foreach ($item_menu as $file_menu => $nama_menu): ?>
      <a<?= $file_menu === $halaman_aktif ? ' class="aktif" aria-current="page"' : '' ?> href="<?= $file_menu ?>"><?= e($nama_menu) ?><?= lencana($file_menu) ?></a>
      <?php endforeach; ?>
    </div></details>
    <?php endforeach; ?>
  </nav>
  <div class="pengguna">
    <?= avatar($nama_pengguna, $foto) ?>
    <span><b><?= e($nama_pengguna) ?></b><span class="peran"><?= e(ucfirst(role() ?: 'pengguna')) ?></span></span>
    <a class="keluar" href="logout.php" aria-label="Keluar" title="Keluar"><?= ikon('logout') ?></a>
  </div>
</aside>

<div class="utama">
  <header class="atas">
    <button class="ikon-tombol tombol-menu" type="button" id="tombol-menu" aria-label="Buka menu" aria-controls="samping" aria-expanded="false"><?= ikon('menu') ?></button>
    <div class="remah"><?= ikon('home', 'width:16px;height:16px') ?><span>Monitoring VSAT</span><span>/</span><b><?= e($judul) ?></b></div>
    <button class="cari-global" type="button" id="buka-palet"><?= ikon('search') ?><span>Cari tiket, toko, atau halaman</span><kbd>Ctrl K</kbd></button>
    <div class="waktu"><span><?= tanggal_id() ?></span><span class="jam" id="jam"><?= date('H:i:s') ?></span></div>
    <div class="aksi-atas">
      <button class="chip-auto" type="button" id="auto" aria-pressed="false" title="Muat ulang data otomatis tiap 60 detik"><?= ikon('refresh') ?><span id="auto-teks">Auto</span></button>
      <button class="ikon-tombol lonceng" type="button" popovertarget="notif" aria-label="Catatan serah terima"><?= ikon('bell') ?><span class="titik-baru" id="titik-baru" hidden></span></button>
      <button class="ikon-tombol" type="button" id="tema" aria-label="Mode malam" aria-pressed="false"><?= ikon('moon') ?></button>
    </div>
  </header>

  <main class="isi" id="isi">
  <?php if (empty($tanpa_kepala)): ?>
  <div class="kepala-halaman">
    <div><?= $kepala_atas ?? '' ?><h1><?= e($judul) ?></h1><?php if (!empty($deskripsi)): ?><p class="subjudul"><?= e($deskripsi) ?></p><?php endif; ?></div>
    <?= $kepala_aksi ?? '' ?>
  </div>
  <?php endif; ?>
