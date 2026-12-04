<?php
// Halaman induk tiap menu: daftar submenu + angka ringkas.
require_once __DIR__ . '/auth.php';
wajib_login();
$menu = require __DIR__ . '/menu.php';
$item = $menu[$grup];
$judul = $grup;
require __DIR__ . '/layout_top.php';
?>
<p class="ket"><?= e($deskripsi) ?></p>
<ul class="daftar-menu">
<?php foreach ($item as $file => $nama): if ($file === basename($_SERVER['SCRIPT_NAME'])) continue; ?>
  <li><a href="<?= $file ?>"><?= e($nama) ?></a></li>
<?php endforeach; ?>
</ul>
<?php require __DIR__ . '/layout_bottom.php';
