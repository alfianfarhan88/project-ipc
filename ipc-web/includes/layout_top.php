<?php
require_once __DIR__ . '/komponen.php';
$menu = require __DIR__ . '/menu.php';
$aktif = basename($_SERVER['SCRIPT_NAME']);
$ikon_grup = ['Web CCR' => 'folder', 'Web CO' => 'folder', 'Monitor CCR-CO' => 'monitor', 'Map VSAT Toko IPC' => 'pin', 'DB Map VSAT IPC' => 'db'];
$inisial = strtoupper(substr($_SESSION['nama'], 0, 1));
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'Beranda') ?> - <?= APP_NAME ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<aside class="samping" id="samping">
  <a class="merek" href="index.php"><?php include __DIR__ . '/logo.php'; ?><span>CCR</span></a>
  <div class="profil">
    <span class="avatar"><?php if (!empty($_SESSION['foto']) && is_file(__DIR__ . '/../assets/img/' . $_SESSION['foto'])): ?><img src="assets/img/<?= e($_SESSION['foto']) ?>" alt=""><?php else: ?><?= e($inisial) ?><?php endif; ?></span>
    <div><b><?= e($_SESSION['nama']) ?></b><small><?= e(ucfirst($_SESSION['role'])) ?></small></div>
  </div>
  <nav>
    <a class="<?= $aktif === 'index.php' ? 'aktif' : '' ?>" href="index.php"><?= ikon('home') ?>Dashboard</a>
    <?php foreach ($menu as $grup => $item): ?>
      <details <?= isset($item[$aktif]) ? 'open' : '' ?>>
        <summary><?= ikon($ikon_grup[$grup] ?? 'folder') ?><?= e($grup) ?></summary>
        <?php foreach ($item as $file => $nama): ?>
          <a class="<?= $file === $aktif ? 'aktif' : '' ?>" href="<?= $file ?>"><?= e($nama) ?></a>
        <?php endforeach; ?>
      </details>
    <?php endforeach; ?>
  </nav>
</aside>
<div class="utama">
  <header class="atas">
    <button class="tombol-menu" id="tombol-menu" type="button" aria-label="Buka menu"><?= ikon('menu') ?></button>
    <div class="waktu"><span><?= tanggal_id() ?></span><span id="jam"><?= date('H:i:s') ?></span></div>
    <a class="keluar" href="logout.php">Keluar</a>
  </header>
  <main class="isi">
  <h1><?= e($judul ?? 'Beranda') ?></h1>
