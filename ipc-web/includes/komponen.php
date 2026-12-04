<?php
// Potongan tampilan yang dipakai berulang: tanggal, badge status, kartu angka, form, tabel.

function tanggal_id() {
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $hari[(int)date('w')] . ', ' . date('j') . ' ' . $bulan[(int)date('n')] . ' ' . date('Y');
}

function ikon($nama) {
    $p = [
        'home'    => '<path d="M4 11l8-7 8 7v9H4z"/>',
        'folder'  => '<path d="M3 7h6l2 2h10v10H3z"/>',
        'monitor' => '<rect x="3" y="4" width="18" height="12" rx="1"/><path d="M8 20h8M12 16v4"/>',
        'pin'     => '<path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'db'      => '<path d="M4 6c0-2 16-2 16 0v12c0 2-16 2-16 0zM4 12c0 2 16 2 16 0"/>',
        'edit'    => '<path d="M4 20h4L18 10l-4-4L4 16z"/>',
        'trash'   => '<path d="M5 7h14M9 7V4h6v3M7 7l1 13h8l1-13"/>',
        'refresh' => '<path d="M20 12a8 8 0 1 1-2.3-5.7M20 4v5h-5"/>',
        'plus'    => '<path d="M12 5v14M5 12h14"/>',
        'search'  => '<circle cx="11" cy="11" r="6"/><path d="M16 16l4 4"/>',
        'open'    => '<circle cx="12" cy="12" r="8"/><path d="M12 8v4"/><circle cx="12" cy="16" r=".5"/>',
        'inprogress' => '<circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/>',
        'waiting' => '<path d="M9 6v12M15 6v12"/>',
        'resolved' => '<path d="M5 12l5 5 9-10"/>',
        'cancel'  => '<path d="M6 6l12 12M18 6L6 18"/>',
        'menu'    => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'unduh'   => '<path d="M12 4v10M8 10l4 4 4-4M5 19h14"/>',
        'cetak'   => '<path d="M7 9V4h10v5M7 17H5v-6h14v6h-2M7 14h10v6H7z"/>',
    ];
    return '<svg class="ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$nama] ?? '') . '</svg>';
}

function kelas_status($s) {
    $m = ['Open' => 'open', 'Inprogress' => 'inprogress', 'Waiting Approval' => 'waiting',
          'Resolved' => 'resolved', 'Up' => 'resolved', 'Cancel' => 'cancel', 'Down' => 'cancel'];
    return $m[$s] ?? 'abu';
}

function badge($teks) {
    return '<span class="pill p-' . kelas_status($teks) . '">' . e($teks) . '</span>';
}

function kartu_stat($status, $jumlah, $awalan) {
    $k = kelas_status($status);
    return '<div class="stat s-' . $k . '"><span class="stat-ikon">' . ikon($k) . '</span>'
         . '<div><b>' . (int)$jumlah . '</b><span>' . e($awalan . ' ' . $status) . '</span></div></div>';
}

function tampil_flash() {
    if (!empty($_SESSION['flash'])) {
        [$jenis, $pesan] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="pesan ' . ($jenis === 'ok' ? 'ok' : 'salah') . '">' . e($pesan) . '</div>';
    }
}

// Opsi dropdown bisa berupa daftar biasa ['A','B'] atau kode => tulisan ['G026' => 'G026 - Tangerang'].
function opsi_bertanda(array $o) {
    foreach (array_keys($o) as $k) { if (is_string($k)) return true; }
    return false;
}
function opsi_nilai(array $o) { return opsi_bertanda($o) ? array_map('strval', array_keys($o)) : array_values($o); }

// "-7.2575, 112.7521" -> [lat, lng], atau null kalau bentuknya salah.
function parse_koordinat($v) {
    if (!preg_match('/^\s*(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', (string)$v, $m)) return null;
    $lat = (float)$m[1];
    $lng = (float)$m[2];
    return ($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180) ? [$lat, $lng] : null;
}

// Satu isian form. $f = [label, nama, jenis, (opsi untuk select)]
function cetak_field($f, $nilai = '') {
    [$label, $nama, $jenis] = $f;
    echo '<label for="' . $nama . '">' . e($label) . '</label>';
    if ($jenis === 'select') {
        echo '<select id="' . $nama . '" name="' . $nama . '" required><option value="">Pilih...</option>';
        $bertanda = opsi_bertanda($f[3]);
        foreach ($f[3] as $v => $teks) {
            $val = $bertanda ? $v : $teks;
            echo '<option value="' . e($val) . '"' . ((string)$val === (string)$nilai ? ' selected' : '') . '>' . e($teks) . '</option>';
        }
        echo '</select>';
    } elseif ($jenis === 'textarea') {
        echo '<textarea id="' . $nama . '" name="' . $nama . '" rows="4">' . e($nilai) . '</textarea>';
    } elseif ($jenis === 'teks_saran') {
        echo '<input id="' . $nama . '" name="' . $nama . '" type="text" list="saran_' . $nama . '" autocomplete="off" value="' . e($nilai) . '" required>';
        echo '<datalist id="saran_' . $nama . '">';
        foreach (function_exists('pic_saran') ? pic_saran() : [] as $o) echo '<option value="' . e($o) . '">';
        echo '</datalist>';
    } elseif ($jenis === 'koordinat') {
        echo '<input id="' . $nama . '" name="' . $nama . '" type="text" placeholder="-7.2575, 112.7521" value="' . e($nilai) . '" required>';
        echo '<small class="bantuan">Di Google Maps, klik kanan titik toko, lalu klik angka koordinat di paling atas menu untuk menyalin. Tempel di sini.</small>';
    } else {
        $min = $jenis === 'number' ? ' min="0"' : '';
        echo '<input id="' . $nama . '" name="' . $nama . '" type="' . $jenis . '"' . $min . ' value="' . e($nilai) . '" required>';
    }
}

// Ambil dan periksa isian dari $_POST. Pesan kesalahan (jika ada) masuk ke $galat.
function ambil_input(array $fields, &$galat) {
    $hasil = [];
    $galat = '';
    foreach ($fields as $f) {
        $v = trim((string)($_POST[$f[1]] ?? ''));
        $v = mb_substr($v, 0, $f[2] === 'textarea' ? 1000 : 100);
        if ($f[2] === 'select' && !in_array($v, opsi_nilai($f[3]), true)) {
            $galat = 'Pilihan "' . $f[0] . '" tidak valid.';
        } elseif ($f[2] === 'number' && !ctype_digit($v)) {
            $galat = 'Kolom "' . $f[0] . '" harus berupa angka.';
        } elseif ($f[2] === 'koordinat' && parse_koordinat($v) === null) {
            $galat = 'Koordinat harus berbentuk "lat, lng", contoh: -7.2575, 112.7521.';
        } elseif ($f[2] !== 'textarea' && $v === '') {
            $galat = 'Kolom "' . $f[0] . '" wajib diisi.';
        }
        $hasil[$f[1]] = $v;
    }
    return $hasil;
}

// Gaya tombol unduh dan gaya cetak (PDF). Dikeluarkan sekali per halaman.
function gaya_tabel() {
    static $sudah = false;
    if ($sudah) return;
    $sudah = true;
    echo '<style>
.panel-alat { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
.tombol.kecil { padding: 6px 12px; font-size: 13px; }
.hanya-cetak { display: none; }
@media print {
  @page { size: A4 landscape; margin: 12mm; }
  body { display: block; background: #fff; }
  .utama { display: block; }
  .samping, .atas, .kaki, .alat-atas, .panel-alat, .peta-kanvas, .pesan, .rata-tengah, td.aksi { display: none !important; }
  .isi { padding: 0; }
  h1 { font-size: 16px; margin-bottom: 6px; }
  .hanya-cetak { display: block; margin-bottom: 8px; font-size: 12px; color: #444; }
  .panel, .stat { box-shadow: none; border-radius: 0; }
  .gulung { overflow: visible; }
  table.data th, table.data td { white-space: normal; padding: 4px 6px; font-size: 11px; border: 1px solid #bbb; }
  table.data thead { display: table-header-group; }
  table.data tr { break-inside: avoid; }
}
</style>';
}

/*
 * $p['baris'] = isi tabel, $p['ids'] = id tiap baris, $p['t'] = 'tiket' atau 'toko'.
 * mode: 'tiket' (ubah untuk yang boleh input, hapus untuk admin),
 *       'db' (ubah dan hapus khusus admin), 'baca' (tanpa aksi).
 */
function cetak_tabel($p, $mode = 'baca') {
    $ubah  = ($mode === 'tiket' && bisa_input()) || ($mode === 'db' && bisa_kelola());
    $hapus = in_array($mode, ['tiket', 'db'], true) && bisa_kelola();
    $aksi = $ubah || $hapus;
    $kembali = basename($_SERVER['SCRIPT_NAME']);

    gaya_tabel();
    echo '<div class="hanya-cetak">Dicetak oleh ' . e($_SESSION['nama'] ?? '') . ', ' . e(tanggal_id()) . ' pukul ' . date('H:i') . '</div>';
    echo '<div class="panel"><div class="panel-kepala"><h2>' . e($p['judul']) . '</h2><div class="panel-alat">';
    echo '<label class="cari">' . ikon('search') . '<input type="search" data-cari placeholder="Cari data..." aria-label="Cari data"></label>';
    if (!empty($p['slug'])) {
        echo '<a class="tombol abu kecil" href="unduh.php?s=' . urlencode($p['slug']) . '" title="Unduh sebagai file Excel">' . ikon('unduh') . 'Excel</a>';
        echo '<button type="button" class="tombol abu kecil" onclick="window.print()" title="Cetak, atau pilih Simpan sebagai PDF">' . ikon('cetak') . 'PDF</button>';
    }
    echo '</div></div>';
    echo '<div class="gulung"><table class="data"><thead><tr>';
    foreach ($p['kolom'] as $k) echo '<th>' . e($k) . '</th>';
    if ($aksi) echo '<th class="rata-tengah">Aksi</th>';
    echo '</tr></thead><tbody>';

    if (!$p['baris']) {
        echo '<tr><td colspan="' . (count($p['kolom']) + ($aksi ? 1 : 0)) . '">Belum ada data.</td></tr>';
    }
    foreach ($p['baris'] as $n => $b) {
        echo '<tr data-i="' . $n . '">';
        foreach ($b as $i => $sel) {
            $judul_kolom = $p['kolom'][$i] ?? '';
            echo '<td>' . (strpos($judul_kolom, 'Status') === 0 ? badge($sel) : e($sel)) . '</td>';
        }
        if ($aksi) {
            $id = $p['ids'][$n] ?? '';
            echo '<td class="aksi">';
            if ($ubah) {
                echo '<a class="ikon-tombol biru" title="Ubah" href="ubah.php?t=' . e($p['t']) . '&amp;id=' . urlencode($id) . '&amp;kembali=' . e($kembali) . '">' . ikon('edit') . '</a>';
            }
            if ($hapus) {
                echo '<form method="post" action="hapus.php" onsubmit="return confirm(\'Hapus data ini?\')">' . csrf_field()
                   . '<input type="hidden" name="t" value="' . e($p['t']) . '">'
                   . '<input type="hidden" name="id" value="' . e($id) . '">'
                   . '<input type="hidden" name="kembali" value="' . e($kembali) . '">'
                   . '<button class="ikon-tombol merah" type="submit" title="Hapus">' . ikon('trash') . '</button></form>';
            }
            echo '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div></div>';
}
