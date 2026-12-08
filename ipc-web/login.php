<?php
// Halaman masuk. Akun ada di includes/config.php ($AKUN).
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/komponen.php';

if (!empty($_SESSION['login'])) { header('Location: index.php'); exit; }

// Pengumuman sesudah keluar (keluar() di includes/auth.php), tampil sekali.
$pesan_keluar = ['manual' => ['Berhasil keluar.', 'Sesi Anda sudah berakhir.'],
                 'diam'   => ['Sesi berakhir.', 'Anda keluar otomatis karena web tidak digunakan selama ' . intdiv(BATAS_DIAM, 60) . ' menit. Silakan masuk lagi.']][$_SESSION['keluar'] ?? ''] ?? null;
unset($_SESSION['keluar']);
$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $s = $_POST['password'] ?? '';
    // Username tidak membedakan huruf besar/kecil ("noval" = "Noval"); sesi tetap memakai nama akun aslinya.
    foreach (array_keys($AKUN) as $k) { if (strcasecmp($k, $u) === 0) { $u = $k; break; } }
    if (isset($AKUN[$u]) && hash_equals($AKUN[$u]['sandi'], $s)) {
        session_regenerate_id(true);
        $_SESSION['login'] = true;
        $_SESSION['username'] = $u;
        $_SESSION['nama'] = $AKUN[$u]['nama'];
        $_SESSION['role'] = $AKUN[$u]['role'];
        $_SESSION['foto'] = $AKUN[$u]['foto'] ?? '';
        header('Location: index.php');
        exit;
    }
    $galat = 'Username atau password salah.';
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk - <?= APP_NAME ?></title>
<script>if(localStorage.getItem('tema')==='gelap')document.documentElement.dataset.tema='gelap'</script>
<link rel="icon" href="assets/img/logo-ipc.jpeg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php ikon_sprite(); ?>
<main class="login">
  <div class="login-foto">
    <span class="login-chip"><?= ikon('signal', 'width:15px;height:15px') ?>IPC Network Operations</span>
    <h1>Monitoring VSAT</h1>
    <p>Pantau tiket CCR, CO, dan status link toko dalam satu dasbor yang ringkas.</p>
  </div>
  <div class="login-panel"><form class="kotak-login muncul" method="post">
    <img src="assets/img/logo-ipc.jpeg" alt="IPC">
    <h2>Selamat datang</h2><p class="subjudul">Masuk untuk melanjutkan ke dasbor.</p>
    <?php if ($galat): ?><div class="pesan-galat" role="alert" style="margin:20px 0 0"><?= ikon('alert') ?><span><?= e($galat) ?></span></div>
    <?php elseif ($pesan_keluar): ?><div class="pesan-galat info" role="status" style="margin:20px 0 0"><?= ikon('info') ?><span><b><?= e($pesan_keluar[0]) ?></b> <?= e($pesan_keluar[1]) ?></span></div><?php endif; ?>
    <div class="tumpuk">
      <div class="field"><label for="u">Username</label><input id="u" name="username" type="text" autocomplete="username" required autofocus value="<?= e($_POST['username'] ?? '') ?>"></div>
      <div class="field"><label for="p">Password</label><div class="sandi"><input id="p" name="password" type="password" autocomplete="current-password" required><button class="ikon-tombol" type="button" id="lihat-sandi" aria-label="Tampilkan password" aria-pressed="false"><?= ikon('mata') ?></button></div></div>
      <button class="tombol" style="height:44px;margin-top:8px">Masuk</button>
    </div>
    <p class="subjudul" style="margin-top:24px;font-size:12px">&copy; <?= date('Y') ?> IPC. Sistem internal</p>
  </form></div>
</main>
<script>
// Tampilkan / sembunyikan password.
document.getElementById('lihat-sandi').onclick = function () {
  var p = document.getElementById('p'), buka = p.type === 'password';
  p.type = buka ? 'text' : 'password';
  this.setAttribute('aria-pressed', buka);
  this.setAttribute('aria-label', buka ? 'Sembunyikan password' : 'Tampilkan password');
  this.querySelector('use').setAttribute('href', buka ? '#mata-tutup' : '#mata');
};
</script>
</body>
</html>
