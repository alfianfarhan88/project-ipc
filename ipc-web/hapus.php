<?php
require_once __DIR__ . '/includes/auth.php';
wajib_login();
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/store.php';

$kembali = halaman_aman($_POST['kembali'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        flash('Sesi form kedaluwarsa. Coba lagi.', 'salah');
    } elseif (!bisa_kelola()) {
        flash('Hanya admin yang bisa menghapus data.', 'salah');
    } else {
        $nama = ($_POST['t'] ?? '') === 'toko' ? 'toko' : 'tiket';
        $id = $_POST['id'] ?? '';
        $rec = cari_data($nama, $id);
        hapus_data($nama, $id);
        catat_log('Hapus ' . $nama, $rec ? ($rec['no'] ?? $rec['kode'] ?? $id) : $id);
        $label = !$rec ? 'Data' : ($nama === 'toko' ? 'Toko ' . $rec['kode'] : 'Tiket ' . $rec['no']);
        flash($label . ' sudah dihapus.', 'ok', 'Data dihapus');
    }
}
header('Location: ' . $kembali);
exit;
