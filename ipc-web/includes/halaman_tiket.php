<?php
/*
 * Halaman daftar tiket (problem_vsat_open.php, list_co.php, dst; $pages tipe 'tiket'). Dipanggil render.php dengan $p.
 * Saringan GET: status (salah satu $p['stat']), saya=1 (tiket yang NOC-nya akun ini), q, urut, per, hal (includes/tabel.php),
 * periode=YYYY-MM (khusus CCR, bulan tanggal open).
 */
$ccr = $p['jenis'] === 'CCR';
$semua = tiket_filter($p['jenis'], $p['stat']);
$bulan_ada = [];
if ($ccr) {
    $bulan_ada = array_unique(array_map(function ($r) { return substr($r['tanggal'], 0, 7); }, $semua));
    rsort($bulan_ada);
}
$periode = in_array($_GET['periode'] ?? '', $bulan_ada, true) ? $_GET['periode'] : '';
if ($periode !== '') $semua = array_filter($semua, function ($r) use ($periode) { return strpos($r['tanggal'], $periode) === 0; });
$saya = $_SESSION['nama'] ?? '';
$st = in_array($_GET['status'] ?? '', $p['stat'], true) ? $_GET['status'] : '';
$hanya_saya = !empty($_GET['saya']);
// Angka chip dihitung dari semua tiket halaman ini (sebelum cari), seperti di mockup.
$n_status = array_count_values(array_column($semua, 'status'));
$n_saya = count(array_filter($semua, function ($r) use ($saya) { return ($r['noc'] ?? '') === $saya; }));

$isi = array_filter($semua, function ($r) use ($st, $hanya_saya, $saya) {
    return ($st === '' || $r['status'] === $st) && (!$hanya_saya || ($r['noc'] ?? '') === $saya);
});
$isi = tabel_cari($isi, $ccr
    ? function ($r) {
        return implode(' ', [$r['no'], $r['no_co'], $r['kode'], $r['nama_toko'], cabang_label($r['cabang']), $r['snmp'], $r['ip_lan'], $r['problem'],
                             $r['status'], $r['nama_acl'], $r['edp'], $r['escalation'] ?? '', $r['noc'] ?? '']);
    }
    : function ($r) {
        return implode(' ', [$r['no'], cabang_label($r['cabang']), $r['kode'], $r['pic'], $r['kategori'], $r['status'], $r['noc'] ?? '', umur_hari($r) . ' hari']);
    });
$dibuka = function ($r) { return $r['tanggal'] . ($r['jam'] ?? '') . $r['no']; };
$urut = [['Terbaru dibuka', $dibuka, true], ['Terlama dibuka', $dibuka], ['No. tiket', function ($r) { return $r['no']; }]];
$urut = array_merge($urut, $ccr ? [
    ['Kode toko', function ($r) { return $r['kode']; }],
    ['Cabang A–Z', function ($r) { return cabang_label($r['cabang']); }],
    ['Problem', function ($r) { return $r['problem']; }],
    ['Status', function ($r) { return (int)array_search($r['status'], STATUS_TIKET, true); }],
] : [
    ['Cabang A–Z', function ($r) { return cabang_label($r['cabang']); }],
    ['Status', function ($r) { return (int)array_search($r['status'], STATUS_TIKET, true); }],
    ['PIC A–Z', function ($r) { return $r['pic']; }],
    ['NOC A–Z', function ($r) { return $r['noc'] ?? ''; }],
]);
$h = tabel_halaman($isi, $urut, 25);
$aksi = aksi_tiket();

$deskripsi .= ' Klik baris untuk melihat detail.';
$kepala_aksi = '<div class="alat"><a class="tombol abu" href="' . e(basename($_SERVER['SCRIPT_NAME'])) . '">' . ikon('refresh') . 'Refresh</a>'
    . (!empty($p['input']) && bisa_input() ? '<a class="tombol" href="' . e($p['input']) . '">' . ikon('plus') . 'Input ' . e($p['awalan']) . '</a>' : '') . '</div>';

require __DIR__ . '/layout_top.php';

$saring = '<input type="hidden" name="status" value="' . e($st) . '"><input type="hidden" name="saya" value="' . ($hanya_saya ? 1 : 0) . '">'
    . chip('status', '', 'Semua', count($semua), $st === '');
if (count($p['stat']) > 1) foreach ($p['stat'] as $s) $saring .= chip('status', $s, $s, $n_status[$s] ?? 0, $st === $s, $s);
$saring .= '<hr><button type="submit" name="saya" value="' . ($hanya_saya ? 0 : 1) . '" class="saya" aria-pressed="' . ($hanya_saya ? 'true' : 'false') . '">'
    . ikon('user') . 'Tiket saya <span>' . angka($n_saya) . '</span></button>';

$kolom = $ccr ? ['No. CCR', 'Dibuka', 'Toko', 'Cabang', 'SNMP', 'IP LAN', 'Problem', 'Status']
              : ['No. ' . $p['awalan'], 'Cabang', 'Kode toko', 'PIC', 'Kategori', 'Status', 'NOC', 'Durasi'];
if ($aksi) $kolom[] = 'Aksi';
$baris = '';
foreach ($h['isi'] as $r) $baris .= baris_tiket($r, $aksi);
if (!$h['jml']) {
    $baris = baris_kosong(count($kolom), 'Coba kata kunci lain atau pilih status Semua.',
        '<a class="tombol abu kecil" href="' . e(basename($_SERVER['SCRIPT_NAME'])) . '" style="margin-top:10px">Hapus pencarian</a>');
}
$pilih_periode = '';
if ($ccr) {
    $o = '<option value="">Semua</option>';
    foreach ($bulan_ada as $b) $o .= '<option value="' . $b . '"' . ($b === $periode ? ' selected' : '') . '>' . bulan_tahun($b) . '</option>';
    $pilih_periode = '<label class="pilih">Periode<select name="periode" data-kirim>' . $o . '</select></label>';
}

echo panel_tabel($saring, 'Saring tiket', $pilih_periode . cari_urut_per('Cari data...', 'Cari data', $urut, $h, true) . tombol_excel($p['slug']) . tombol_pdf(),
                 $kolom, $baris, $h, 'tiket');
data_json('data-tiket', array_map('tiket_json', $h['isi']));
