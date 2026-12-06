<?php
// Log aktivitas (khusus admin): 500 aktivitas terbaru dengan saringan jenis aktivitas, cari, urutan, jumlah baris, halaman.
require_once __DIR__ . '/includes/auth.php';
wajib_login();
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/komponen.php';

if (!bisa_kelola()) {
    flash('Halaman ini khusus admin.', 'salah');
    header('Location: index.php');
    exit;
}

$judul = 'Log Aktivitas';
$deskripsi = 'Jejak aktivitas pengguna dan perubahan data, 500 aktivitas terbaru.';

// Nama aksi di catat_log() -> kelompok chip. Aksi lain (unduh, tes database, ubah data tiket) hanya tampil di Semua.
function grup_log($aksi) {
    if ($aksi === 'Login' || $aksi === 'Logout') return 'Login';
    if (preg_match('/^(Ubah status|Close|Cancel|Waiting Approval) /', $aksi)) return 'Ubah status';
    if (preg_match('/^(Buat|Input) /', $aksi)) return 'Input tiket';
    if ($aksi === 'Tambah toko' || $aksi === 'Ubah toko') return 'Ubah toko';
    return strpos($aksi, 'Hapus') === 0 ? 'Hapus' : '';
}
const GRUP_LOG = ['Login', 'Ubah status', 'Input tiket', 'Ubah toko', 'Hapus'];

$cocok = tabel_cari(array_slice(array_reverse(baca_log()), 0, 500), function ($x) {
    return implode(' ', [tgl_id($x['waktu'], true, false), $x['nama'] ?? '', $x['user'], $x['role'], $x['aksi'], $x['detail'], $x['ip']]);
});
$a = in_array($_GET['a'] ?? '', GRUP_LOG, true) ? $_GET['a'] : '';
$n_grup = array_count_values(array_map(function ($x) { return grup_log($x['aksi']); }, $cocok));
$isi = $a === '' ? $cocok : array_filter($cocok, function ($x) use ($a) { return grup_log($x['aksi']) === $a; });
$urut = [
    ['Terbaru', function ($x) { return $x['waktu']; }, true],
    ['Terlama', function ($x) { return $x['waktu']; }],
    ['User A–Z', function ($x) { return !empty($x['nama']) ? $x['nama'] : $x['user']; }],
    ['Aksi A–Z', function ($x) { return $x['aksi']; }],
];
$h = tabel_halaman($isi, $urut, 50);

require __DIR__ . '/includes/layout_top.php';

$saring = '<input type="hidden" name="a" value="' . e($a) . '">' . chip('a', '', 'Semua', count($cocok), $a === '');
foreach (GRUP_LOG as $g) $saring .= chip('a', $g, $g, $n_grup[$g] ?? 0, $a === $g);
$baris = '';
foreach ($h['isi'] as $x) $baris .= baris_log($x);
if (!$h['jml']) $baris = baris_kosong(6, 'Coba kata kunci lain atau pilih Semua.');

echo panel_tabel($saring, 'Saring jenis aktivitas', cari_urut_per('Cari user, aksi, detail', 'Cari log', $urut, $h) . tombol_excel('log_aktivitas'),
                 ['Waktu', 'User', 'Role', 'Aksi', 'Detail', 'IP'], $baris, $h, 'aktivitas');
require __DIR__ . '/includes/layout_bottom.php';
