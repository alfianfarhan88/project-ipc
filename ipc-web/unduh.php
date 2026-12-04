<?php
// Unduh data satu halaman sebagai file Excel (.xlsx). PDF memakai fitur Cetak browser.
require_once __DIR__ . '/includes/auth.php';
wajib_login();
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/ekspor.php';

$s = $_GET['s'] ?? '';
$romawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];

if ($s === 'log_aktivitas') {
    if (!bisa_kelola()) { http_response_code(403); exit('Khusus admin.'); }
    $judul = 'Log Aktivitas';
    $kolom = ['Waktu', 'User', 'Role', 'Aksi', 'Detail', 'IP'];
    $baris = array_map(function ($x) {
        return [$x['waktu'], !empty($x['nama']) ? $x['nama'] . ' (' . $x['user'] . ')' : $x['user'], $x['role'], $x['aksi'], $x['detail'], $x['ip']];
    }, array_reverse(baca_log()));

} elseif (isset($pages[$s]) && $pages[$s]['tipe'] === 'tiket') {
    $p = $pages[$s];
    $judul = $p['judul'];
    $kolom = ['No. ' . $p['awalan'], 'Cabang', 'Kode Toko', 'PIC', 'Kategori', 'Status', 'NOC (Pembuat)', 'Tanggal Open', 'Tanggal Selesai', 'Durasi',
              'Ditutup Oleh', 'Terakhir Diubah Oleh', 'Terakhir Diubah', 'Keterangan', 'Riwayat'];
    $baris = array_map(function ($r) {
        return [$r['no'], cabang_label($r['cabang']), $r['kode'], $r['pic'], $r['kategori'], $r['status'],
                $r['noc'] ?? ($r['oleh'] ?? ''), $r['tanggal'], $r['selesai'], durasi($r),
                $r['ditutup_oleh'] ?? '', $r['diubah_oleh'] ?? '', $r['diubah_pada'] ?? '', $r['keterangan'] ?? '', riwayat_teks($r)];
    }, tiket_filter($p['jenis'], $p['stat']));

} elseif (isset($pages[$s]) && in_array($pages[$s]['tipe'], ['peta', 'tabel_db'], true)) {
    $p = $pages[$s];
    $judul = $p['judul'];
    $kolom = ['Kode', 'Nama Toko', 'Kode Cabang', 'Nama Cabang', 'Regional', 'Status Link', 'Latency', 'Latitude', 'Longitude'];
    $baris = array_map(function ($r) use ($master_cabang, $romawi) {
        $reg = toko_regional_dari($r);
        return [$r['kode'], $r['nama'], $r['cabang'] ?? '', $master_cabang[$r['cabang'] ?? ''][0] ?? '',
                $romawi[$reg] ?? '', $r['status'], $r['latency'], $r['lat'], $r['lng']];
    }, toko_filter($p['reg']));

} else {
    http_response_code(404);
    exit('Halaman tidak dikenal.');
}

catat_log('Unduh Excel', $judul . ' (' . count($baris) . ' baris)');
$nama_file = trim(preg_replace('/[^A-Za-z0-9]+/', '_', $judul), '_') . '_' . date('Y-m-d') . '.xlsx';
xlsx_kirim($nama_file, $judul, $kolom, $baris);
