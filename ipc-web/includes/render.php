<?php
// Dipakai oleh semua halaman isi di $pages (includes/data.php). Variabel $slug diisi dari file halamannya.
// Isi tiap jenis halaman ada di includes/halaman_{tipe}.php: tiket, form, peta, tabel_db.
// File itu menyiapkan data, mengisi $kepala_aksi bila perlu, memanggil layout_top.php, lalu mencetak isi.
require_once __DIR__ . '/auth.php';
wajib_login();
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/store.php';
require_once __DIR__ . '/komponen.php';

$p = $pages[$slug] + ['slug' => $slug];
$judul = $p['judul'];
$deskripsi = $p['deskripsi'] ?? '';

require __DIR__ . '/halaman_' . $p['tipe'] . '.php';
require __DIR__ . '/layout_bottom.php';
