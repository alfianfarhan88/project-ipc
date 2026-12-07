<?php
/*
 * Halaman DB toko (db_map_vsat_ipc.php = semua regional, db_vsat_regional_N.php; $pages tipe 'tabel_db'). Dipanggil render.php dengan $p.
 * Saringan GET: status (Up/Down), q, urut, per, hal (includes/tabel.php). Ubah, hapus, tambah toko khusus admin.
 */
$cocok = tabel_cari(toko_filter($p['reg']), function ($r) {
    return implode(' ', [$r['kode'], $r['nama'], cabang_label($r['cabang'] ?? ''), $r['snmp'] ?? '', $r['ip_lan'] ?? '']);
});
$nd = count(array_filter($cocok, function ($r) { return $r['status'] === 'Down'; }));
$st = in_array($_GET['status'] ?? '', ['Up', 'Down'], true) ? $_GET['status'] : '';
$isi = $st === '' ? $cocok : array_filter($cocok, function ($r) use ($st) { return $r['status'] === $st; });
$urut = [
    ['Kode toko', function ($r) { return $r['kode']; }],
    ['Nama toko A–Z', function ($r) { return $r['nama']; }],
    ['Cabang A–Z', function ($r) { return cabang_label($r['cabang'] ?? ''); }],
    // Up paling bawah, Down yang lamanya tidak diketahui di atas Up.
    ['Paling lama down', function ($r) { return $r['status'] !== 'Down' ? -2 : (toko_down_menit($r) ?? -1); }, true],
    ['Latency tertinggi', function ($r) { return $r['status'] === 'Down' ? -1 : (int)$r['latency']; }, true],
    ['Latency terendah', function ($r) { return $r['status'] === 'Down' ? PHP_INT_MAX : (int)$r['latency']; }],
];
$h = tabel_halaman($isi, $urut, 50);

$file = basename($_SERVER['SCRIPT_NAME']);
$deskripsi .= ' Klik koordinat untuk melihat lokasinya di map.';
$segmen = '<a href="db_map_vsat_ipc.php"' . ($p['reg'] ? '' : ' aria-current="page"') . '>Semua</a>';
foreach (REGIONAL as $r => $nama_reg) $segmen .= '<a href="db_vsat_regional_' . $r . '.php"' . ($p['reg'] === $r ? ' aria-current="page"' : '') . '>' . $nama_reg . '</a>';
$kepala_aksi = '<div class="alat"><nav class="segmen" aria-label="Pilih regional">' . $segmen . '</nav>'
    . (bisa_kelola() ? '<a class="tombol" href="ubah.php?t=toko&amp;reg=' . (int)$p['reg'] . '&amp;kembali=' . e($file) . '">' . ikon('plus') . 'Tambah toko</a>' : '') . '</div>';

require __DIR__ . '/layout_top.php';

$saring = '<input type="hidden" name="status" value="' . e($st) . '">'
    . chip('status', '', 'Semua', count($cocok), $st === '')
    . chip('status', 'Up', 'Up', count($cocok) - $nd, $st === 'Up', 'Up')
    . chip('status', 'Down', 'Down', $nd, $st === 'Down', 'Down');
$baris = '';
foreach ($h['isi'] as $r) $baris .= baris_toko($r);
$kolom = ['Kode', 'Nama toko', 'Cabang', 'SNMP', 'IP LAN', 'Status link', 'Latency', 'Koordinat'];
if (bisa_kelola()) $kolom[] = 'Aksi';
if (!$h['jml']) $baris = baris_kosong(count($kolom), 'Coba kata kunci lain atau pilih status Semua.');

echo panel_tabel($saring, 'Saring status link', cari_urut_per('Cari kode, nama, cabang', 'Cari toko', $urut, $h) . tombol_excel($p['slug']),
                 $kolom, $baris, $h, 'toko');
