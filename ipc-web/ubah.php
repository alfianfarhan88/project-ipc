<?php
// Ubah tiket (CCR/CO) dan tambah/ubah data toko.
require_once __DIR__ . '/includes/auth.php';
wajib_login();
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/komponen.php';

$t = $_GET['t'] ?? '';
$id = $_GET['id'] ?? '';
$kembali = halaman_aman($_GET['kembali'] ?? '');
$tambah = ($t === 'toko' && $id === '');

function pergi($pesan, $kembali, $jenis = 'salah') { flash($pesan, $jenis); header('Location: ' . $kembali); exit; }

if ($t === 'tiket') {
    if (!bisa_input()) pergi('Akun ini tidak boleh mengubah data.', $kembali);
    $rec = cari_data('tiket', $id);
    if (!$rec) pergi('Data tidak ditemukan.', $kembali);
    $fields = field_tiket($rec['jenis'], true);
    $judul = 'Ubah ' . $rec['no'];
    $nama = 'tiket';
    $riwayat = $rec['riwayat'] ?? [];
} elseif ($t === 'toko') {
    if (!bisa_kelola()) pergi('Hanya admin yang bisa mengelola data toko.', $kembali);
    $fields = field_toko();
    if ($id !== '') {
        $rec = cari_data('toko', $id);
        if (!$rec) pergi('Data tidak ditemukan.', $kembali);
        $rec = toko_lengkapi($rec);
        $judul = 'Ubah Toko ' . $rec['kode'];
    } else {
        $rec = ['id' => '', 'regional' => max(1, min(4, (int)($_GET['reg'] ?? 1))), 'kode' => '', 'nama' => '', 'cabang' => '', 'status' => 'Up', 'latency' => '0 ms'];
        $judul = 'Tambah Toko';
    }
    $nama = 'toko';
} else {
    pergi('Halaman tidak dikenal.', $kembali);
}

$galat = '';
$nilai = $rec;
if ($nama === 'toko') {
    $nilai['latency'] = (int)$rec['latency'];
    $nilai['koordinat'] = isset($rec['lat'], $rec['lng']) ? $rec['lat'] . ', ' . $rec['lng'] : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        $galat = 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        $in = ambil_input($fields, $galat);
        $nilai = $in + $rec;
        if ($galat === '') {
            $lama = $rec;
            $rec = $in + $rec;
            if ($nama === 'tiket') {
                $status_lama = $lama['status'];
                $status_baru = $rec['status'];
                $berubah = false;
                foreach ($in as $k => $v) {
                    if ((string)($lama[$k] ?? '') !== (string)$v) { $berubah = true; break; }
                }
                if (!$berubah) pergi('Tidak ada perubahan yang disimpan.', $kembali, 'ok');

                // Nama pengubah dan penutup tiket terisi otomatis dari akun yang login.
                if (in_array($status_baru, ['Resolved', 'Cancel'], true)) {
                    if (empty($rec['selesai'])) $rec['selesai'] = date('Y-m-d');
                    if ($status_lama !== $status_baru || empty($rec['ditutup_oleh'])) $rec['ditutup_oleh'] = $_SESSION['nama'] ?? '';
                } else {
                    $rec['selesai'] = '';
                    $rec['ditutup_oleh'] = '';
                }
                riwayat_tambah($rec, $status_lama !== $status_baru ? 'Status: ' . $status_lama . ' -> ' . $status_baru : 'Data diubah');
            } else {
                $rec['latency'] = (int)$rec['latency'] . ' ms';
                $rec['regional'] = region_cabang($rec['cabang']);
                [$rec['lat'], $rec['lng']] = parse_koordinat($in['koordinat']);
                unset($rec['koordinat']);
                if ($rec['id'] === '') $rec['id'] = baru_id();
            }
            if (simpan_data($nama, $rec)) {
                if ($nama === 'tiket') {
                    $peristiwa = ['Resolved' => 'Close', 'Cancel' => 'Cancel', 'Waiting Approval' => 'Waiting Approval'];
                    if ($status_lama !== $status_baru) {
                        $aksi_log = ($peristiwa[$status_baru] ?? 'Ubah status') . ' ' . $rec['jenis'];
                        $detail = $rec['no'] . ', ' . $status_lama . ' -> ' . $status_baru;
                    } else {
                        $aksi_log = 'Ubah ' . $rec['jenis'];
                        $detail = $rec['no'];
                    }
                    catat_log($aksi_log, $detail . ', oleh ' . ($_SESSION['nama'] ?? ''));
                } else {
                    catat_log($tambah ? 'Tambah toko' : 'Ubah toko', $rec['kode'] . ' ' . $rec['nama']);
                }
                pergi('Data tersimpan.', $kembali, 'ok');
            }
            $galat = 'Gagal menulis ke folder data. Pastikan folder data bisa ditulis.';
        }
    }
}

require __DIR__ . '/includes/layout_top.php';
if ($galat) echo '<div class="pesan salah">' . e($galat) . '</div>';

if ($nama === 'tiket') {
    echo '<p class="ket">Dibuat oleh <b>' . e($rec['noc'] ?? ($rec['oleh'] ?? '-')) . '</b> pada ' . e($rec['tanggal']);
    if (!empty($rec['diubah_oleh'])) {
        echo '. Terakhir diubah oleh <b>' . e($rec['diubah_oleh']) . '</b> pada ' . e($rec['diubah_pada'] ?? '-');
    }
    if (!empty($rec['ditutup_oleh'])) echo '. Ditutup oleh <b>' . e($rec['ditutup_oleh']) . '</b>';
    echo '.</p>';
}

echo '<form method="post" class="panel isian">' . csrf_field();
if ($nama === 'tiket') {
    echo '<label for="oleh_otomatis">Diubah oleh (otomatis)</label><input id="oleh_otomatis" type="text" value="' . e($_SESSION['nama'] ?? '') . '" disabled>';
    echo '<small class="bantuan">Terisi sesuai akun yang sedang login.</small>';
}
foreach ($fields as $f) cetak_field($f, $nilai[$f[1]] ?? '');
echo '<div class="baris-tombol"><button class="tombol" type="submit">Simpan</button>'
   . '<a class="tombol abu" href="' . e($kembali) . '">Batal</a></div></form>';

if ($nama === 'tiket') {
    echo '<div class="panel"><div class="panel-kepala"><h2>Riwayat tiket</h2></div><div class="gulung"><table class="data">'
       . '<thead><tr><th>Waktu</th><th>Oleh</th><th>Kegiatan</th></tr></thead><tbody>';
    if (!$riwayat) echo '<tr><td colspan="3">Belum ada riwayat.</td></tr>';
    foreach (array_reverse($riwayat) as $h) {
        echo '<tr><td>' . e($h['waktu']) . '</td><td>' . e($h['oleh']) . '</td><td>' . e($h['aksi']) . '</td></tr>';
    }
    echo '</tbody></table></div></div>';
}
require __DIR__ . '/includes/layout_bottom.php';
