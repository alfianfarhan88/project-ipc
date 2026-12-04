<?php
require_once __DIR__ . '/includes/config.php';

if (!empty($_SESSION['login'])) { header('Location: index.php'); exit; }

$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $s = $_POST['password'] ?? '';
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
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="halaman-login">
<main class="kotak-login">
  <div class="kepala-login">
    <?php include __DIR__ . '/includes/logo.php'; ?>
    <p>Monitoring VSAT</p>
  </div>
  <form method="post" class="isian" autocomplete="off">
    <?php if ($galat): ?><div class="pesan salah"><?= e($galat) ?></div><?php endif; ?>
    <label for="username">Username</label>
    <input id="username" name="username" type="text" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" required>
    <div class="baris-tombol"><button class="tombol penuh" type="submit">Masuk</button></div>
  </form>
</main>
</body>
</html>
