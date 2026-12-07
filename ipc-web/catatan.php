<?php
// Simpan atau hapus catatan serah terima antar shift (form di popover lonceng, includes/layout_bottom.php).
// Disimpan di data/catatan.json: {id, waktu, user, nama, teks}; hanya 200 catatan terakhir yang disimpan.
// Hapus: field "hapus" berisi id catatan; boleh untuk penulisnya sendiri atau admin (boleh_hapus_catatan di auth.php).
require_once __DIR__ . '/includes/auth.php';
wajib_login();
require_once __DIR__ . '/includes/store.php';

$kembali = halaman_aman($_POST['kembali'] ?? '');
$teks = mb_substr(trim((string)($_POST['teks'] ?? '')), 0, 1000);
$hapus = (string)($_POST['hapus'] ?? '');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_cek()) {
    flash('Sesi form kedaluwarsa. Coba lagi.', 'salah');
} elseif (!bisa_input()) {
    flash('Akun Audit hanya bisa melihat data, tidak bisa menulis catatan.', 'salah');
} elseif ($hapus !== '') {
    $semua = store_baca('catatan');
    $c = current(array_filter($semua, function ($x) use ($hapus) { return $x['id'] === $hapus; }));
    if (!$c) {
        flash('Catatan tidak ditemukan, mungkin sudah dihapus.', 'salah');
    } elseif (!boleh_hapus_catatan($c)) {
        flash('Catatan orang lain hanya bisa dihapus admin.', 'salah');
    } elseif (store_tulis('catatan', array_filter($semua, function ($x) use ($hapus) { return $x['id'] !== $hapus; }))) {
        catat_log('Hapus catatan', $c['user'] . ' "' . mb_substr(preg_replace('/\s+/', ' ', $c['teks']), 0, 60) . '"');
        flash('Catatan sudah dihapus.', 'ok', 'Catatan dihapus');
    } else {
        flash('Gagal menulis ke folder data. Pastikan folder data bisa ditulis.', 'salah');
    }
} elseif ($teks === '') {
    flash('Tulis catatan dulu sebelum mengirim.', 'salah');
} else {
    $semua = store_baca('catatan');
    $semua[] = ['id' => baru_id(), 'waktu' => date('Y-m-d H:i:s'), 'user' => $_SESSION['username'] ?? '', 'nama' => $_SESSION['nama'] ?? '', 'teks' => $teks];
    if (store_tulis('catatan', array_slice($semua, -200))) {
        flash('Shift berikutnya akan melihatnya di notifikasi.', 'ok', 'Catatan terkirim');
    } else {
        flash('Gagal menulis ke folder data. Pastikan folder data bisa ditulis.', 'salah');
    }
}
header('Location: ' . $kembali);
exit;
