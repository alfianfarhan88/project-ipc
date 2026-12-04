<?php
// Halaman diagnosis: cek koneksi ke database dan lihat contoh isi tabel. Khusus admin, hanya membaca.
require_once __DIR__ . '/includes/auth.php';
wajib_login();
if (!bisa_kelola()) {
    flash('Halaman ini khusus admin.', 'salah');
    header('Location: index.php');
    exit;
}
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/komponen.php';
catat_log('Tes database');

$judul = 'Tes Koneksi Database';
$tabel_contoh = ['admin', 'co', 'ccr', 'vsat_reg_1', 'det_co', 'act_taken'];
$kelompok = ['co' => ['stat', 'kat', 'cab'], 'ccr' => ['stat', 'problem', 'cab']];

function potong($v) { $v = (string)$v; return mb_strlen($v) > 60 ? mb_substr($v, 0, 60) . '...' : $v; }
function nama_aman($n) { return '`' . str_replace('`', '', $n) . '`'; }

require __DIR__ . '/includes/layout_top.php';

try {
    $pdo = db();
    $versi = $pdo->query('SELECT VERSION()')->fetchColumn();
    echo '<div class="pesan ok">Terhubung ke database <b>' . e(DB_NAME) . '</b>. Versi server: <b>' . e($versi) . '</b>.</div>';

    // Daftar tabel dan jumlah barisnya
    $semua = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $baris = [];
    foreach ($semua as $t) {
        $n = $pdo->query('SELECT COUNT(*) FROM ' . nama_aman($t))->fetchColumn();
        $baris[] = [$t, number_format((int)$n, 0, ',', '.')];
    }
    cetak_tabel(['judul' => 'Daftar tabel', 'kolom' => ['Tabel', 'Jumlah baris'], 'baris' => $baris]);

    // Contoh isi beberapa tabel (kolom password tidak pernah ditampilkan)
    foreach ($tabel_contoh as $t) {
        if (!in_array($t, $semua, true)) continue;
        $kolom = $pdo->query('SHOW COLUMNS FROM ' . nama_aman($t))->fetchAll(PDO::FETCH_COLUMN);
        $aman = array_values(array_filter($kolom, function ($k) { return !preg_match('/pass|sandi|pwd/i', $k); }));
        $daftar = implode(', ', array_map('nama_aman', $aman));
        $rows = $pdo->query('SELECT ' . $daftar . ' FROM ' . nama_aman($t) . ' LIMIT 5')->fetchAll(PDO::FETCH_NUM);
        cetak_tabel([
            'judul' => 'Contoh isi tabel ' . $t . ' (5 baris pertama)',
            'kolom' => $aman,
            'baris' => array_map(function ($r) { return array_map('potong', $r); }, $rows),
        ]);
        if (count($aman) < count($kolom)) echo '<p class="ket">Kolom password di tabel ' . e($t) . ' sengaja tidak ditampilkan.</p>';

        // Nilai yang dipakai di kolom tertentu, untuk tahu pilihan status/kategori yang sebenarnya
        foreach ($kelompok[$t] ?? [] as $k) {
            if (!in_array($k, $kolom, true)) continue;
            $g = $pdo->query('SELECT ' . nama_aman($k) . ', COUNT(*) AS n FROM ' . nama_aman($t) . ' GROUP BY ' . nama_aman($k) . ' ORDER BY n DESC LIMIT 15')->fetchAll(PDO::FETCH_NUM);
            cetak_tabel([
                'judul' => 'Isi kolom ' . $k . ' di tabel ' . $t . ' (nilai dan jumlahnya)',
                'kolom' => [$k, 'Jumlah'],
                'baris' => array_map(function ($r) { return [potong($r[0]), $r[1]]; }, $g),
            ]);
        }
    }
} catch (Throwable $ex) {
    echo '<div class="pesan salah">Gagal membaca database: ' . e($ex->getMessage()) . '</div>';
    echo '<p class="ket">Pastikan MySQL di XAMPP Control Panel sudah Start (hijau), lalu cek pengaturan user dan password di <b>includes/db.php</b>.</p>';
}

require __DIR__ . '/includes/layout_bottom.php';
