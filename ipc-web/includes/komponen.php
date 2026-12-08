<?php
// Potongan tampilan yang dipakai berulang. Markup dan kelas mengikuti _mockup/redesign.html (assets/css/style.css).
require_once __DIR__ . '/tabel.php';

const BULAN_PENDEK = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const BULAN_PANJANG = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
// Urutan status untuk pengurutan tabel. CO: Open s.d. Cancel, CCR: Open dan Close.
const STATUS_TIKET = ['Open', 'Inprogress', 'Waiting Approval', 'Resolved', 'Close', 'Cancel'];

/* ---------- angka dan waktu ---------- */

function angka($n) { return number_format((float)$n, 0, ',', '.'); }

// Dibulatkan ke bawah supaya 4.999 dari 5.000 tampil 99,9%, bukan 100%.
function persen($a, $b) {
    if (!$b) return '-';
    $x = floor($a / $b * 1000) / 10;
    return number_format($x, $x == floor($x) ? 0 : 1, ',', '.') . '%';
}

function tanggal_id() {
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    return $hari[(int)date('w')] . ', ' . date('j') . ' ' . BULAN_PANJANG[date('n') - 1] . ' ' . date('Y');
}

// "2026-12" -> "Desember 2026" (pilihan periode tabel CCR).
function bulan_tahun($ym) { return BULAN_PANJANG[(int)substr($ym, 5, 2) - 1] . ' ' . substr($ym, 0, 4); }

// "2026-12-06 08:12:00" -> "6 Des 2026 08:12". $jam = false: tanpa jam, $tahun = false: tanpa tahun.
function tgl_id($waktu, $jam = true, $tahun = true) {
    $t = strtotime((string)$waktu);
    if (!$t) return '-';
    return date('j', $t) . ' ' . BULAN_PENDEK[date('n', $t) - 1] . ($tahun ? date(' Y', $t) : '') . ($jam ? date(' H:i', $t) : '');
}

// Waktu catatan: "Hari ini, 07:55", "Kemarin, 23:10", atau "4 Des, 10:00".
function waktu_hari($waktu) {
    $t = strtotime((string)$waktu);
    $hari = (int)(new DateTime(date('Y-m-d', $t)))->diff(new DateTime('today'))->format('%r%a');
    return ($hari === 0 ? 'Hari ini' : ($hari === 1 ? 'Kemarin' : tgl_id($waktu, false, date('Y', $t) !== date('Y')))) . date(', H:i', $t);
}

// Waktu aktivitas: "Baru saja", "5 menit lalu", "2 jam lalu", lalu seperti waktu_hari().
function waktu_lalu($waktu) {
    $menit = intdiv(time() - strtotime((string)$waktu), 60);
    if ($menit < 1) return 'Baru saja';
    if ($menit < 60) return $menit . ' menit lalu';
    if (date('Y-m-d', strtotime($waktu)) === date('Y-m-d')) return intdiv($menit, 60) . ' jam lalu';
    return waktu_hari($waktu);
}

// Lama dalam menit -> "45 mnt", "14 jam", "3 hari".
function lama_teks($m) { return $m < 60 ? $m . ' mnt' : ($m < 1440 ? intdiv($m, 60) . ' jam' : intdiv($m, 1440) . ' hari'); }

/* ---------- ikon: satu sumber untuk PHP dan JS (sprite dicetak sekali di layout, dipakai lewat <use>) ---------- */

const IKON = [
    'grid'       => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    'ticket'     => '<path d="M4 8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4z"/><path d="M9 6v12"/>',
    'clipboard'  => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9zM8.5 11h7M8.5 15h5"/>',
    'monitor'    => '<rect x="3" y="4" width="18" height="12" rx="1"/><path d="M8 20h8M12 16v4"/>',
    'pin'        => '<path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
    'db'         => '<path d="M4 6c0-2 16-2 16 0v12c0 2-16 2-16 0zM4 12c0 2 16 2 16 0"/>',
    'shield'     => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
    'chevron'    => '<path d="M6 9l6 6 6-6"/>',
    'kanan'      => '<path d="M9 6l6 6-6 6"/>',
    'logout'     => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
    'home'       => '<path d="M4 11l8-7 8 7v9H4z"/>',
    'plus'       => '<path d="M12 5v14M5 12h14"/>',
    'refresh'    => '<path d="M20 12a8 8 0 1 1-2.3-5.7M20 4v5h-5"/>',
    'search'     => '<circle cx="11" cy="11" r="6"/><path d="M16 16l4 4"/>',
    'unduh'      => '<path d="M12 4v10M8 10l4 4 4-4M5 19h14"/>',
    'cetak'      => '<path d="M7 9V4h10v5M7 17H5v-6h14v6h-2M7 14h10v6H7z"/>',
    'edit'       => '<path d="M4 20h4L18 10l-4-4L4 16z"/>',
    'trash'      => '<path d="M5 7h14M9 7V4h6v3M7 7l1 13h8l1-13"/>',
    'alert'      => '<path d="M12 3l9 17H3z"/><path d="M12 9v5M12 17h.01"/>',
    'clock'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'wifi-off'   => '<path d="M2 8.5a16 16 0 0 1 20 0M5 12a11 11 0 0 1 14 0M8.5 15.5a6 6 0 0 1 7 0"/><circle cx="12" cy="19" r="1"/><path d="M3 3l18 18"/>',
    'signal'     => '<path d="M4 20v-4M9 20v-8M14 20V8M19 20V4"/>',
    'resolved'   => '<path d="M5 12l5 5 9-10"/>',
    'cancel'     => '<path d="M6 6l12 12M18 6L6 18"/>',
    'table'      => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11"/>',
    'swap'       => '<path d="M16 4l4 4-4 4M20 8H8M8 20l-4-4 4-4M4 16h12"/>',
    'arrow'      => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    'mata'       => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    'mata-tutup' => '<path d="M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4M6.6 6.6C3.8 8.3 2 12 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
    'bell'       => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/>',
    'moon'       => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
    'sun'        => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    'copy'       => '<rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/>',
    'send'       => '<path d="M22 2L11 13M22 2l-7 20-4-9-9-4z"/>',
    'user'       => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>',
    'menu'       => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    'info'       => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
    'expand'     => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
    'shrink'     => '<path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/>',
];

function ikon($nama, $gaya = '') {
    return '<svg class="ikon" aria-hidden="true"' . ($gaya !== '' ? ' style="' . $gaya . '"' : '') . '><use href="#' . $nama . '"/></svg>';
}

function ikon_sprite() {
    echo '<svg width="0" height="0" style="position:absolute" aria-hidden="true">';
    foreach (IKON as $n => $p) echo '<symbol id="' . $n . '" viewBox="0 0 24 24">' . $p . '</symbol>';
    // Ilustrasi kosong (tabel tanpa hasil).
    echo '<symbol id="ilus-vsat" viewBox="0 0 160 120"><ellipse cx="80" cy="106" rx="54" ry="7" fill="var(--soft)"/>'
       . '<path d="M70 80L58 104M70 80l14 24M64 92h14" stroke="#94a3b8" stroke-width="3" stroke-linecap="round" fill="none"/>'
       . '<g transform="rotate(30 80 58)"><path d="M50 58a30 30 0 0 0 60 0z" fill="var(--accent-wash)" stroke="var(--accent)" stroke-width="3" stroke-linejoin="round"/></g>'
       . '<path d="M80 58l13-22" stroke="var(--accent)" stroke-width="2.5" stroke-linecap="round"/><circle cx="94" cy="34" r="4" fill="#f28a22"/>'
       . '<path d="M104 26a12 12 0 0 1 8 9M107 15a24 24 0 0 1 16 18" stroke="#f28a22" stroke-width="2.5" stroke-linecap="round" fill="none"/>'
       . '<circle cx="30" cy="30" r="2" fill="var(--border-2)"/><circle cx="136" cy="64" r="2.5" fill="var(--border-2)"/><circle cx="44" cy="12" r="1.5" fill="var(--border-2)"/></symbol>';
    echo '</svg>';
}

/* ---------- status, orang, tiket ---------- */

function kelas_status($s) {
    $m = ['Open' => 'open', 'Inprogress' => 'inprogress', 'Waiting Approval' => 'waiting',
          'Resolved' => 'resolved', 'Close' => 'resolved', 'Up' => 'resolved', 'Cancel' => 'cancel', 'Down' => 'cancel'];
    return $m[$s] ?? 'abu';
}

function pill($s) { return '<span class="pill s-' . kelas_status($s) . '">' . e($s) . '</span>'; }

function inisial($nama) {
    $k = preg_split('/\s+/', trim((string)$nama));
    return mb_strtoupper(mb_substr($k[0] ?? '', 0, 1) . mb_substr($k[1] ?? '', 0, 1));
}
function nama_depan($nama) { return preg_split('/\s+/', trim((string)$nama))[0]; }
// Foto akun (assets/img/) kalau ada, selain itu inisial nama.
function avatar($nama, $foto = '') {
    return '<span class="avatar">' . ($foto !== '' && is_file(__DIR__ . '/../assets/img/' . $foto) ? '<img src="assets/img/' . e($foto) . '" alt="">' : e(inisial($nama))) . '</span>';
}
function orang($nama, $foto = '') { return '<span class="orang">' . avatar($nama, $foto) . e(nama_depan($nama)) . '</span>'; }
function kode($k) { return '<span class="kode">' . e($k) . '</span>'; }
function cabang_html($kode) { global $master_cabang; return kode($kode) . ' ' . e($master_cabang[$kode][0] ?? ''); }
function kat_html($k) { return '<span class="kat">' . ikon($k === 'VSAT Down' ? 'wifi-off' : 'signal') . e(str_replace('VSAT ', '', $k)) . '</span>'; }
// Isi kosong ditampilkan sebagai tanda strip.
function atau_strip($v, $kelas = '') { return $v !== '' && $v !== null ? '<span class="' . $kelas . '">' . e($v) . '</span>' : '<span class="redup">&ndash;</span>'; }

// Masalah dan orang lapangan tiket: CCR = Problem dan EDP/Teknisi, CO = Kategori dan PIC.
function tiket_masalah(array $r) { return $r['problem'] ?? str_replace('VSAT ', '', $r['kategori'] ?? ''); }
function tiket_pic(array $r) { return $r['edp'] ?? ($r['pic'] ?? ''); }
// Waktu tiket dibuka: CCR punya jam open, CO hanya tanggal.
function tiket_dibuka(array $r, $tahun = true) { return tgl_id($r['tanggal'] . (!empty($r['jam']) ? ' ' . $r['jam'] : ''), !empty($r['jam']), $tahun); }

// Tiket berjalan 7 hari ke atas = lama, 21 hari ke atas = kritis.
function kelas_umur(array $r) { $h = umur_hari($r); return !berjalan($r) ? '' : ($h >= 21 ? 'kritis' : ($h >= 7 ? 'lama' : '')); }
function umur_html(array $r) { return '<span class="umur ' . kelas_umur($r) . '">' . umur_hari($r) . ' hari</span>'; }

// Halaman ini beserta saringannya, untuk kembali sesudah ubah/hapus.
function halaman_ini() {
    $f = basename($_SERVER['SCRIPT_NAME']);
    return halaman_aman($f . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''), $f);
}
function tautan_ubah($t, $id) { return 'ubah.php?t=' . $t . '&id=' . urlencode($id) . '&kembali=' . urlencode(halaman_ini()); }

// Atribut tombol hapus; konfirmasi dan form POST ke hapus.php dibuat assets/js/app.js.
function hapus_attr($t, $id, $judul, $ringkas) {
    return ' data-hapus="' . e($t . '|' . $id) . '" data-judul="' . e($judul) . '" data-ringkas="' . e($ringkas) . '"';
}
function ringkas_tiket(array $r) { return '<b class="mono">' . e($r['no']) . '</b>' . pill($r['status']) . '<span class="redup">' . e(cabang_label($r['cabang'])) . '</span>'; }
function ringkas_toko(array $r) { return kode($r['kode']) . ' ' . e($r['nama']) . ' &middot; ' . e(cabang_label($r['cabang'] ?? '')); }

// Kolom Aksi tabel tiket ada kalau akun boleh ubah atau hapus.
function aksi_tiket() { return bisa_input() || bisa_kelola(); }

// Kolom: CCR = No (+No. CO), Dibuka, Toko, Cabang, SNMP, IP LAN, Problem, Status; CO = No, Cabang, Kode toko, PIC, Kategori, Status, NOC, Durasi.
function baris_tiket(array $r, $aksi = false) {
    $h = '<tr data-no="' . e($r['no']) . '" class="s-' . kelas_status($r['status']) . '"><td><button class="tautan-no" type="button">' . e($r['no']) . '</button>';
    if ($r['jenis'] === 'CCR') {
        $h .= ($r['no_co'] !== '' ? '<br><small class="redup mono">CO ' . e($r['no_co']) . '</small>' : '') . '</td>'
            . '<td class="mono">' . e(tiket_dibuka($r, false)) . '</td><td class="lipat">' . kode($r['kode']) . ' ' . e($r['nama_toko']) . '</td><td>' . cabang_html($r['cabang']) . '</td>'
            . '<td>' . atau_strip($r['snmp'], 'mono') . '</td><td>' . atau_strip($r['ip_lan'], 'mono') . '</td><td class="lipat"><b>' . e($r['problem']) . '</b></td><td>' . pill($r['status']) . '</td>';
    } else {
        $h .= '</td><td>' . cabang_html($r['cabang']) . '</td><td>' . kode($r['kode']) . '</td><td>' . e($r['pic']) . '</td><td>' . kat_html($r['kategori']) . '</td>'
            . '<td>' . pill($r['status']) . '</td><td>' . orang($r['noc'] ?? ($r['oleh'] ?? '-')) . '</td><td>' . umur_html($r) . '</td>';
    }
    if ($aksi) {
        $h .= '<td class="aksi"><span class="aksi-grup">';
        if (bisa_input()) $h .= '<a class="tombol-aksi" href="' . e(tautan_ubah('tiket', $r['id'])) . '" title="Ubah status atau data tiket">' . ikon('edit') . 'Ubah</a>';
        if (bisa_kelola()) $h .= '<button class="tombol-aksi hapus" type="button" aria-label="Hapus tiket ' . e($r['no']) . '" title="Hapus"'
            . hapus_attr('tiket', $r['id'], 'Hapus tiket ' . $r['jenis'] . '?', ringkas_tiket($r)) . '>' . ikon('trash') . '</button>';
        $h .= '</span></td>';
    }
    return $h . '</tr>';
}

function baris_toko(array $r) {
    $down = $r['status'] === 'Down';
    $menit = toko_down_menit($r);
    $ms = (int)$r['latency'];
    $h = '<tr' . ($down ? ' class="s-cancel"' : '') . '><td>' . kode($r['kode']) . '</td><td>' . e($r['nama']) . '</td><td>' . e(cabang_label($r['cabang'] ?? '')) . '</td>'
       . '<td>' . atau_strip($r['snmp'] ?? '', 'mono') . '</td><td>' . atau_strip($r['ip_lan'] ?? '', 'mono') . '</td>'
       . '<td>' . ($down ? pill('Down') . ($menit !== null ? ' <small class="redup">' . lama_teks($menit) . '</small>' : '') : pill('Up')) . '</td>'
       . '<td' . (!$down && $ms > 800 ? ' class="lat-tinggi"' : '') . '>' . ($down ? '&ndash;' : $ms . ' ms') . '</td>'
       . '<td><a class="koor" href="map_vsat_toko_ipc.php?kode=' . urlencode($r['kode']) . '" title="Lihat di map">' . e($r['lat'] . ', ' . $r['lng']) . '</a></td>';
    if (bisa_kelola()) {
        $h .= '<td class="aksi"><span class="aksi-grup"><a class="tombol-aksi" href="' . e(tautan_ubah('toko', $r['id'])) . '">' . ikon('edit') . 'Ubah</a>'
            . '<button class="tombol-aksi hapus" type="button" aria-label="Hapus toko ' . e($r['kode']) . '" title="Hapus"'
            . hapus_attr('toko', $r['id'], 'Hapus data toko?', ringkas_toko($r)) . '>' . ikon('trash') . '</button></span></td>';
    }
    return $h . '</tr>';
}

function baris_log(array $x) {
    return '<tr><td class="mono">' . e(tgl_id($x['waktu'], true, false)) . '</td><td>' . e(!empty($x['nama']) ? $x['nama'] . ' (' . $x['user'] . ')' : $x['user']) . '</td>'
         . '<td>' . kode($x['role']) . '</td><td>' . e($x['aksi']) . '</td><td>' . e($x['detail']) . '</td><td class="mono redup">' . e($x['ip']) . '</td></tr>';
}

function baris_kosong($kolom, $teks, $tombol = '') {
    return '<tr><td colspan="' . $kolom . '"><div class="kosong"><svg aria-hidden="true"><use href="#ilus-vsat"/></svg><b>Tidak ada data yang cocok</b><span>' . e($teks) . '</span>' . $tombol . '</div></td></tr>';
}

// Data satu tiket untuk laci detail dan palet pencarian (assets/js/app.js).
function tiket_json(array $r) {
    global $master_cabang;
    static $isian = [];
    $isian[$r['jenis']] = $isian[$r['jenis']] ?? array_column(field_tiket($r['jenis'], true), 1);
    return [
        'id' => $r['id'], 'jenis' => $r['jenis'], 'no' => $r['no'], 'status' => $r['status'],
        'cab' => $r['cabang'], 'nama' => $master_cabang[$r['cabang']][0] ?? '', 'kode' => $r['kode'], 'pic' => tiket_pic($r),
        'kat' => $r['kategori'] ?? '', 'masalah' => tiket_masalah($r), 'noc' => $r['noc'] ?? ($r['oleh'] ?? '-'), 'dibuka' => tiket_dibuka($r),
        // Khusus CCR (kosong untuk CO).
        'toko' => $r['nama_toko'] ?? '', 'snmp' => $r['snmp'] ?? '', 'ip' => $r['ip_lan'] ?? '', 'co' => $r['no_co'] ?? '',
        'edp' => $r['edp'] ?? '', 'telp' => $r['telepon'] ?? '', 'esk' => $r['escalation'] ?? '',
        'hari' => umur_hari($r), 'umur' => kelas_umur($r), 'ket' => $r['keterangan'] ?? '',
        'riwayat' => array_map(function ($h) {
            return ['w' => tgl_id($h['waktu']), 'o' => $h['oleh'], 'a' => str_replace(' -> ', ' → ', $h['aksi'])];
        }, $r['riwayat'] ?? []),
        // Action taken CCR (aksi.php), urut waktu seperti tabel di ubah.php.
        'aksi' => array_map(function ($a) {
            return ['w' => tgl_id($a['tanggal'] . ' ' . $a['jam']), 'o' => $a['noc'] ?? '', 'a' => $a['aksi'], 'e' => $a['esc'] ?? ''];
        }, $r['aksi'] ?? []),
        // Semua isian form ubah (nama => nilai), dikirim ulang oleh "ubah status cepat" di laci detail.
        'isi' => array_merge(array_fill_keys($isian[$r['jenis']], ''), array_intersect_key($r, array_flip($isian[$r['jenis']]))),
    ];
}

// JSON yang aman ditaruh di dalam <script> dan atribut HTML.
function json_aman($x) { return json_encode($x, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); }

// <script type="application/json"> dengan id; dibaca JS, ikut diperbarui auto refresh (data-segar).
function data_json($id, $x) { echo '<script type="application/json" id="' . $id . '" data-segar>' . json_aman($x) . '</script>'; }

/* ---------- donat ---------- */

// $seg = [[jumlah, warna, label, tautan], ...]. Segmen kecil tetap terlihat: minimal 1,5% lingkaran, selisihnya diambil dari segmen terbesar.
function donat_svg(array $seg, $label, $satuan = 'tiket') {
    $seg = array_values(array_filter($seg, function ($s) { return $s[0] > 0; }));
    if (!$seg) return '';
    $tot = array_sum(array_column($seg, 0));
    $pr = array_map(function ($s) use ($tot) { return max($s[0] / $tot * 100, 1.5); }, $seg);
    $pr[array_search(max($pr), $pr)] -= array_sum($pr) - 100;
    $cel = count($seg) > 1 ? .8 : 0;
    $p = 0;
    $isi = '';
    foreach ($seg as $i => [$n, $warna, $teks, $url]) {
        $c = '<circle cx="50" cy="50" r="45" pathLength="100" style="stroke:' . $warna . '" stroke-dasharray="' . round($pr[$i] - $cel, 3) . ' ' . round(100 - $pr[$i] + $cel, 3) . '" stroke-dashoffset="' . round(-$p, 3) . '"/>';
        $p += $pr[$i];
        $isi .= '<a href="' . e($url) . '" data-n="' . angka($n) . '" data-label="' . e($teks) . '" aria-label="' . e($teks) . ': ' . angka($n)
              . ($satuan === 'toko' ? ' toko. Buka map' : ' tiket. Buka daftar') . '">' . $c . '</a>';
    }
    return '<svg viewBox="0 0 100 100" role="group" aria-label="' . e($label) . '">' . $isi . '</svg>';
}

/* ---------- form ---------- */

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

// Satu isian form. $f = isian (lihat ISIAN FORM di data.php). Pesan salah per kolom diisi JS (span .galat).
// $contoh = placeholder, bawaannya $f['contoh']; koordinat selalu memakai contoh bawaannya.
function cetak_field($f, $nilai = '', $contoh = '') {
    [$label, $nama, $jenis] = $f;
    if ($jenis === 'pilihan') { cetak_pilihan($f, $nilai); return; }
    $contoh = $contoh !== '' ? $contoh : ($f['contoh'] ?? '');
    $ph = $contoh !== '' ? ' placeholder="' . e($contoh) . '"' : '';
    $wajib = empty($f['opsional']) ? ' required' : '';
    echo '<div class="field' . (in_array($jenis, ['textarea', 'koordinat'], true) || !empty($f['penuh']) ? ' full' : '') . (!empty($f['kapital']) ? ' kapital' : '')
       . '"><label for="' . $nama . '">' . e($label) . '</label>';
    if ($jenis === 'select') {
        echo '<select id="' . $nama . '" name="' . $nama . '"' . $wajib . '><option value="">Pilih...</option>';
        $bertanda = opsi_bertanda($f[3]);
        foreach ($f[3] as $v => $teks) {
            $val = $bertanda ? $v : $teks;
            echo '<option value="' . e($val) . '"' . ((string)$val === (string)$nilai ? ' selected' : '') . '>' . e($teks) . '</option>';
        }
        echo '</select>';
    } elseif ($jenis === 'textarea') {
        echo '<textarea id="' . $nama . '" name="' . $nama . '" rows="4"' . $ph . '>' . e($nilai) . '</textarea>';
    } elseif ($jenis === 'teks_saran') {
        echo '<input id="' . $nama . '" name="' . $nama . '" type="text" list="saran_' . $nama . '" autocomplete="off"' . $ph . ' value="' . e($nilai) . '"' . $wajib . '>';
        echo '<datalist id="saran_' . $nama . '">';
        foreach ($f[3] ?? pic_saran() as $o) echo '<option value="' . e($o) . '">';
        echo '</datalist>';
    } elseif ($jenis === 'koordinat') {
        echo '<input id="' . $nama . '" name="' . $nama . '" type="text" placeholder="-7.2575, 112.7521" value="' . e($nilai) . '" required>';
        echo '<small class="bantuan">Di Google Maps, klik kanan titik toko lalu klik angka koordinat paling atas untuk menyalin.</small>';
    } elseif ($jenis === 'ip') {
        // pattern + title dipakai cek browser (form input) dan assets/js/ubah.js; server memeriksa lagi di ambil_input.
        echo '<input id="' . $nama . '" name="' . $nama . '" type="text" inputmode="decimal" pattern="(\d{1,3}\.){3}\d{1,3}" title="Tulis alamat IP, contoh 10.148.7.2."'
           . $ph . ' value="' . e($nilai) . '"' . $wajib . '>';
    } else {
        echo '<input id="' . $nama . '" name="' . $nama . '" type="' . $jenis . '"' . ($jenis === 'number' ? ' min="0"' : '') . (isset($f['maks']) ? ' maxlength="' . $f['maks'] . '"' : '')
           . $ph . ' value="' . e($nilai) . '"' . $wajib . '>';
    }
    echo '<span class="galat" id="' . $nama . '-galat" role="alert" hidden></span></div>';
}

// Isian jenis 'pilihan': kartu radio selebar form (kategori CO, status CCR). Tanpa nilai: pilihan pertama.
function cetak_pilihan($f, $nilai = '') {
    $ikon = ['VSAT Down' => 'wifi-off', 'Open' => 'alert', 'Close' => 'resolved'];
    echo '<div class="field full"><span id="' . $f[1] . '-label">' . e($f[0]) . '</span><div class="pilihan" role="radiogroup" aria-labelledby="' . $f[1] . '-label">';
    foreach ($f[3] as $i => $o) {
        $pilih = $nilai === '' ? $i === 0 : $o === $nilai;
        echo '<label><input type="radio" name="' . $f[1] . '" value="' . e($o) . '"' . ($pilih ? ' checked' : '') . '>' . ikon($ikon[$o] ?? 'signal') . e($o) . '</label>';
    }
    echo '</div></div>';
}

// Form bersekat bernomor (form input CCR, ubah.php). $bagian = [[judul, [nama isian], teks bantuan], ...],
// $f = isian menurut nama (array_column($fields, null, 1)), $nilai = nilai awal menurut nama.
function cetak_bagian(array $bagian, array $f, array $nilai) {
    foreach ($bagian as $i => $b) {
        echo '<section><h2><span>' . ($i + 1) . '</span>' . e($b[0]) . '</h2><div class="dua">';
        foreach ($b[1] as $k) cetak_field($f[$k], $nilai[$k] ?? '');
        echo '</div>' . (!empty($b[2]) ? '<p class="bantuan">' . e($b[2]) . '</p>' : '') . '</section>';
    }
}

// Ambil dan periksa isian dari $_POST. Pesan kesalahan (jika ada) masuk ke $galat.
function ambil_input(array $fields, &$galat) {
    $hasil = [];
    $galat = '';
    foreach ($fields as $f) {
        $v = trim((string)($_POST[$f[1]] ?? ''));
        $v = mb_substr($v, 0, $f['maks'] ?? ($f[2] === 'textarea' ? 1000 : 100));
        if (!empty($f['kapital'])) $v = mb_strtoupper($v);
        if ($v === '') {
            if ($f[2] !== 'textarea' && empty($f['opsional'])) $galat = 'Kolom "' . $f[0] . '" wajib diisi.';
        } elseif (in_array($f[2], ['select', 'pilihan'], true) && !in_array($v, opsi_nilai($f[3]), true)) {
            $galat = 'Pilihan "' . $f[0] . '" tidak valid.';
        } elseif ($f[2] === 'number' && !ctype_digit($v)) {
            $galat = 'Kolom "' . $f[0] . '" harus berupa angka.';
        } elseif ($f[2] === 'koordinat' && parse_koordinat($v) === null) {
            $galat = 'Koordinat harus berbentuk "lat, lng", contoh: -7.2575, 112.7521.';
        } elseif ($f[2] === 'ip' && !filter_var($v, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $galat = 'Kolom "' . $f[0] . '" harus alamat IP, contoh 10.148.7.2.';
        } elseif ($f[2] === 'date' && (!($d = DateTime::createFromFormat('!Y-m-d', $v)) || $d->format('Y-m-d') !== $v)) {
            $galat = 'Kolom "' . $f[0] . '" harus tanggal yang benar.';
        } elseif ($f[2] === 'time' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $v)) {
            $galat = 'Kolom "' . $f[0] . '" harus jam yang benar, contoh 10:13.';
        }
        $hasil[$f[1]] = $f[2] === 'time' ? substr($v, 0, 5) : $v;
    }
    return $hasil;
}
