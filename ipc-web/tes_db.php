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
$deskripsi = 'Pemeriksaan koneksi dan isi tabel. Hanya membaca, tidak mengubah data.';
$kepala_aksi = '<div class="alat"><a class="tombol abu" href="tes_db.php?ulang=1">' . ikon('refresh') . 'Tes ulang</a></div>';
$tabel_contoh = ['vsat_reg_1', 'admin', 'co', 'ccr', 'det_co', 'act_taken']; // contoh pertama tampil di samping daftar tabel
$kelompok = ['co' => ['stat', 'kat', 'cab'], 'ccr' => ['stat', 'problem', 'cab']];

function potong($v) { $v = (string)$v; return mb_strlen($v) > 60 ? mb_substr($v, 0, 60) . '...' : $v; }
function nama_aman($n) { return '`' . str_replace('`', '', $n) . '`'; }

// Satu panel berisi tabel. $o: ikon, ket (kanan atas), bawah (catatan), hitung (kolom terakhir angka rata kanan), mono (kolom pertama).
function panel_tes($judul, array $kolom, array $baris, array $o = []) {
    static $i = 0;
    $akhir = count($kolom) - 1;
    $sel = function ($tag, $v, $j) use ($o, $akhir) {
        return '<' . $tag . (!empty($o['hitung']) && $j === $akhir ? ' style="text-align:right"' : '')
             . ($tag === 'td' && $j === 0 && !empty($o['mono']) ? ' class="mono"' : '') . '>' . e($v) . '</' . $tag . '>';
    };
    $th = '';
    foreach ($kolom as $j => $k) $th .= $sel('th', $k, $j);
    $tb = '';
    foreach ($baris as $r) {
        $tb .= '<tr>';
        foreach (array_values($r) as $j => $v) $tb .= $sel('td', $v, $j);
        $tb .= '</tr>';
    }
    if ($tb === '') $tb = '<tr><td colspan="' . count($kolom) . '" class="redup">Tabel masih kosong.</td></tr>';
    return '<div class="panel muncul" style="--i:' . $i++ . '"><div class="panel-kepala"><div class="panel-judul">'
         . (isset($o['ikon']) ? ikon($o['ikon']) : '') . '<h2>' . e($judul) . '</h2></div>'
         . (isset($o['ket']) ? '<span class="redup" style="font-size:12.5px">' . e($o['ket']) . '</span>' : '') . '</div>'
         . '<div class="gulung"><table class="data"><thead><tr>' . $th . '</tr></thead><tbody>' . $tb . '</tbody></table></div>'
         . (isset($o['bawah']) ? '<p class="bantuan" style="margin:0;padding:12px 18px">' . e($o['bawah']) . '</p>' : '') . '</div>';
}

$panel = [];
$galat = '';
try {
    $mulai = microtime(true);
    $pdo = db();
    $versi = $pdo->query('SELECT VERSION()')->fetchColumn();
    $ms = max(1, (int)round((microtime(true) - $mulai) * 1000));

    // Daftar tabel dan jumlah barisnya
    $semua = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $baris = [];
    foreach ($semua as $t) $baris[] = [$t, angka($pdo->query('SELECT COUNT(*) FROM ' . nama_aman($t))->fetchColumn())];
    $panel[] = panel_tes('Daftar tabel', ['Tabel', 'Jumlah baris'], $baris, ['ikon' => 'db', 'hitung' => true, 'mono' => true]);

    // Contoh isi beberapa tabel (kolom password tidak pernah ditampilkan)
    foreach ($tabel_contoh as $t) {
        if (!in_array($t, $semua, true)) continue;
        $kolom = $pdo->query('SHOW COLUMNS FROM ' . nama_aman($t))->fetchAll(PDO::FETCH_COLUMN);
        $aman = array_values(array_filter($kolom, function ($k) { return !preg_match('/pass|sandi|pwd/i', $k); }));
        $rows = $pdo->query('SELECT ' . implode(', ', array_map('nama_aman', $aman)) . ' FROM ' . nama_aman($t) . ' LIMIT 5')->fetchAll(PDO::FETCH_NUM);
        $panel[] = panel_tes('Contoh isi ' . $t, $aman, array_map(function ($r) { return array_map('potong', $r); }, $rows), [
            'ket' => '5 baris pertama',
            'bawah' => count($panel) === 1 ? 'Kolom password tidak pernah ditampilkan.'
                     : (count($aman) < count($kolom) ? 'Kolom password di tabel ' . $t . ' sengaja tidak ditampilkan.' : null),
        ]);

        // Nilai yang dipakai di kolom tertentu, untuk tahu pilihan status/kategori yang sebenarnya
        foreach ($kelompok[$t] ?? [] as $k) {
            if (!in_array($k, $kolom, true)) continue;
            $g = $pdo->query('SELECT ' . nama_aman($k) . ', COUNT(*) AS n FROM ' . nama_aman($t) . ' GROUP BY ' . nama_aman($k) . ' ORDER BY n DESC LIMIT 15')->fetchAll(PDO::FETCH_NUM);
            $panel[] = panel_tes('Isi kolom ' . $k . ' di tabel ' . $t, [$k, 'Jumlah'], array_map(function ($r) { return [potong($r[0]), angka($r[1])]; }, $g), ['ket' => 'nilai dan jumlahnya', 'hitung' => true]);
        }
    }
    if (isset($_GET['ulang'])) flash('Database terhubung dan bisa dibaca.', 'ok', 'Koneksi baik');
} catch (Throwable $ex) {
    $galat = $ex->getMessage();
}

require __DIR__ . '/includes/layout_top.php';
if ($galat === ''): ?>
<div class="pesan-ok muncul"><?= ikon('resolved') ?><span><b>Terhubung ke database <?= e(DB_NAME) ?>.</b> Versi server <?= e($versi) ?>, waktu respons <?= $ms ?> ms.</span></div>
<div class="grid-dua"><?= implode('', array_slice($panel, 0, 2)) ?></div>
<div class="tumpuk"><?= implode('', array_slice($panel, 2)) ?></div>
<?php else: ?>
<div class="pesan-galat muncul" role="alert"><?= ikon('alert') ?><span><b>Gagal membaca database.</b> <?= e($galat) ?></span></div>
<p class="bantuan">Pastikan MySQL di XAMPP Control Panel sudah Start (hijau), lalu cek pengaturan user dan password di <b>includes/db.php</b>.</p>
<?php endif;
require __DIR__ . '/includes/layout_bottom.php';
