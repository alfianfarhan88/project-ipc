<?php
// Dipakai oleh semua halaman isi. Variabel $slug diisi dari file halamannya.
require_once __DIR__ . '/auth.php';
wajib_login();
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/store.php';
require_once __DIR__ . '/komponen.php';
require_once __DIR__ . '/peta.php';

$p = $pages[$slug];
$p['slug'] = $slug;
$judul = $p['judul'];
$galat = '';
$nilai = [];

// Simpan form Input CCR / Input CO. Nomor tiket dibuat otomatis.
if ($p['tipe'] === 'form' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        $galat = 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif (!bisa_input()) {
        $galat = 'Akun Audit hanya bisa melihat data, tidak bisa menyimpan.';
    } else {
        $nilai = ambil_input($p['field'], $galat);
        if ($galat === '') {
            // NOC (pembuat) terisi otomatis dari akun yang login, tidak bisa diisi dari form.
            $rec = $nilai + [
                'id' => baru_id(), 'jenis' => $p['jenis'],
                'tanggal' => date('Y-m-d'), 'selesai' => '', 'status' => 'Open', 'oleh' => $_SESSION['username'] ?? '',
                'noc' => $_SESSION['nama'] ?? '', 'ditutup_oleh' => '', 'riwayat' => [],
            ];
            riwayat_tambah($rec, 'Tiket dibuat');
            $no = tiket_buat($rec);
            if ($no !== null) {
                catat_log('Buat ' . $p['jenis'], $no . ', ' . cabang_label($rec['cabang']) . ', toko ' . $rec['kode'] . ', oleh ' . $rec['noc']);
                flash('Tersimpan dengan nomor ' . $no . '.');
                header('Location: ' . $p['sesudah']);
                exit;
            }
            $galat = 'Gagal menulis ke folder data. Pastikan folder data bisa ditulis.';
        }
    }
}

require __DIR__ . '/layout_top.php';

tampil_flash();
if ($galat) echo '<div class="pesan salah">' . e($galat) . '</div>';

if ($p['tipe'] === 'form') {
    if (!bisa_input()) {
        echo '<div class="pesan salah">Akun Audit hanya bisa melihat data, tidak bisa menyimpan.</div>';
    } else {
        echo '<form method="post" class="panel isian">' . csrf_field();
        echo '<p class="ket">Nomor tiket terisi otomatis saat disimpan (perkiraan: <b>' . e(no_berikut($p['jenis'])) . '</b>).</p>';
        echo '<label for="noc_otomatis">NOC (otomatis)</label><input id="noc_otomatis" type="text" value="' . e($_SESSION['nama'] ?? '') . '" disabled>';
        echo '<small class="bantuan">Terisi sesuai akun yang sedang login.</small>';
        foreach ($p['field'] as $f) cetak_field($f, $nilai[$f[1]] ?? '');
        echo '<div class="baris-tombol"><button class="tombol" type="submit">' . e($p['tombol']) . '</button></div></form>';
    }

} elseif ($p['tipe'] === 'tiket') {
    $data = tiket_filter($p['jenis'], $p['stat']);
    $p['kolom'] = kolom_tiket_lengkap($p['awalan']);
    $p['baris'] = array_map('tiket_baris', $data);
    $p['ids'] = array_column($data, 'id');
    $p['t'] = 'tiket';
    $hitung = array_count_values(array_column($data, 'status'));
    echo '<div class="deret-stat">';
    foreach ($p['stat'] as $s) echo kartu_stat($s, $hitung[$s] ?? 0, $p['awalan']);
    echo '</div><div class="alat-atas">';
    if (!empty($p['input']) && bisa_input()) echo '<a class="tombol" href="' . $p['input'] . '">' . ikon('plus') . 'Input ' . e($p['awalan']) . '</a>';
    echo '<a class="tombol hijau" href="' . e(basename($_SERVER['SCRIPT_NAME'])) . '">' . ikon('refresh') . 'Refresh</a></div>';
    cetak_tabel($p, 'tiket');

} else {
    $data = toko_filter($p['reg']);
    $p['baris'] = array_map('toko_baris', $data);
    $p['ids'] = array_column($data, 'id');
    $p['t'] = 'toko';
    if ($p['tipe'] === 'peta') {
        cetak_peta($data);
        cetak_tabel($p);
    } else {
        if (bisa_kelola()) {
            echo '<div class="alat-atas"><a class="tombol" href="ubah.php?t=toko&amp;reg=' . (int)$p['reg'] . '&amp;kembali=' . e(basename($_SERVER['SCRIPT_NAME'])) . '">' . ikon('plus') . 'Tambah toko</a></div>';
        }
        cetak_tabel($p, 'db');
    }
}

require __DIR__ . '/layout_bottom.php';
