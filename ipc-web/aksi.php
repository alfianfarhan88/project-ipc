<?php
/*
 * Action Taken tiket CCR (panel di ubah.php). POST: op = tambah | ubah | hapus, id = id tiket, aid = id aksi (ubah/hapus),
 * isian field_aksi() (a_tanggal, a_jam, a_aksi, a_esc), kembali = halaman ubah asal (halaman_aman).
 * Disimpan di tiket: aksi = [{id, tanggal, jam, aksi, noc, esc}], urut tanggal dan jam. NOC = akun yang menambah, tetap saat diubah.
 */
require_once __DIR__ . '/includes/auth.php';
wajib_login();
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/komponen.php';

$kembali = halaman_aman($_POST['kembali'] ?? '');
$op = $_POST['op'] ?? '';
$rec = cari_data('tiket', (string)($_POST['id'] ?? ''));
$galat = '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_cek()) {
    $galat = 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.';
} elseif (!bisa_input()) {
    $galat = 'Akun ini tidak boleh mengubah data.';
} elseif (!$rec || $rec['jenis'] !== 'CCR' || !in_array($op, ['tambah', 'ubah', 'hapus'], true)) {
    $galat = 'Tiket tidak ditemukan.';
} else {
    $aksi = $rec['aksi'] ?? [];
    $i = array_search((string)($_POST['aid'] ?? ''), array_column($aksi, 'id'), true);
    if ($op !== 'tambah' && $i === false) {
        $galat = 'Action taken tidak ditemukan. Mungkin sudah dihapus.';
    } elseif ($op === 'hapus') {
        $teks = $aksi[$i]['aksi'];
        array_splice($aksi, $i, 1);
    } else {
        $in = ambil_input(field_aksi(), $galat);
        if ($galat === '') {
            $teks = $in['a_aksi'];
            $isi = ['tanggal' => $in['a_tanggal'], 'jam' => $in['a_jam'], 'aksi' => $in['a_aksi'], 'esc' => $in['a_esc']];
            if ($op === 'tambah') $aksi[] = ['id' => baru_id()] + $isi + ['noc' => $_SESSION['nama'] ?? ''];
            else $aksi[$i] = $isi + $aksi[$i];
            usort($aksi, function ($a, $b) { return strcmp($a['tanggal'] . $a['jam'], $b['tanggal'] . $b['jam']); });
        }
    }
    if ($galat === '') {
        $rec['aksi'] = $aksi;
        if (simpan_data('tiket', $rec)) {
            $kata = ['tambah' => ['Tambah', 'ditambahkan'], 'ubah' => ['Ubah', 'diperbarui'], 'hapus' => ['Hapus', 'dihapus']][$op];
            catat_log($kata[0] . ' action taken CCR', $rec['no'] . ', ' . $teks . ', oleh ' . ($_SESSION['nama'] ?? ''));
            flash('Action taken tiket ' . $rec['no'] . ' sudah ' . $kata[1] . '.', 'ok', 'Data tersimpan');
            header('Location: ' . $kembali . '#aksi');
            exit;
        }
        $galat = 'Gagal menulis ke folder data. Pastikan folder data bisa ditulis.';
    }
}
flash($galat, 'salah');
header('Location: ' . $kembali . '#aksi');
exit;
