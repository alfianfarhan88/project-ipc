<?php
require_once __DIR__ . '/includes/auth.php';
wajib_login();
require_once __DIR__ . '/includes/komponen.php';

if (!bisa_kelola()) {
    flash('Halaman ini khusus admin.', 'salah');
    header('Location: index.php');
    exit;
}

$judul = 'Log Aktivitas';
$log = array_slice(array_reverse(baca_log()), 0, 500);
$p = [
    'judul' => 'Aktivitas terbaru (maksimal 500)',
    'slug'  => 'log_aktivitas',
    'kolom' => ['Waktu', 'User', 'Role', 'Aksi', 'Detail', 'IP'],
    'baris' => array_map(function ($x) {
        return [$x['waktu'], !empty($x['nama']) ? $x['nama'] . ' (' . $x['user'] . ')' : $x['user'], $x['role'], $x['aksi'], $x['detail'], $x['ip']];
    }, $log),
];

require __DIR__ . '/includes/layout_top.php';
tampil_flash();
cetak_tabel($p, 'baca');
require __DIR__ . '/includes/layout_bottom.php';
