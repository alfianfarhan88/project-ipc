<?php
/*
 * Definisi halaman dan data contoh awal.
 * Data contoh hanya dipakai sekali untuk mengisi file di folder data/ pertama kali.
 */
/*
 * MASTER CABANG (Kode Cabang All Region). Format: kode => [nama, region, lat, lng].
 * Region menentukan toko masuk ke Regional I-IV. Koordinat cabang hanya titik pusat kotanya;
 * koordinat toko yang sebenarnya diisi di DB Map VSAT IPC.
 */
$master_cabang = [
    // Region I
    'G026' => ['Tangerang 1', 1, -6.1783, 106.6319], 'G033' => ['Tangerang 2', 1, -6.1783, 106.6319],
    'G107' => ['Parung', 1, -6.4220, 106.7300],      'G113' => ['Bogor 1', 1, -6.5971, 106.8060],
    'G117' => ['Bogor 2', 1, -6.5971, 106.8060],     'G157' => ['Lebak', 1, -6.3547, 106.2500],
    'G295' => ['Sukabumi', 1, -6.9277, 106.9300],
    // Region II
    'G001' => ['Jakarta 1', 2, -6.2088, 106.8456],   'G009' => ['Medan', 2, 3.5952, 98.6722],
    'G027' => ['Bandung', 2, -6.9175, 107.6191],     'G049' => ['Pekanbaru', 2, 0.5071, 101.4478],
    'G080' => ['Purwakarta', 2, -6.5569, 107.4431],  'G105' => ['Bekasi', 2, -6.2383, 106.9756],
    'G116' => ['Batam', 2, 1.0456, 104.0305],        'G137' => ['Jakarta 2', 2, -6.2088, 106.8456],
    'G218' => ['Nias', 2, 1.2890, 97.6150],          'G219' => ['Tanjung Pinang', 2, 0.9186, 104.4586],
    'G257' => ['Stabat', 2, 3.7600, 98.4500],        'G259' => ['Aceh', 2, 5.5483, 95.3238],
    'G289' => ['Bandung 2', 2, -6.9175, 107.6191],
    // Region III
    'G005' => ['Lampung', 3, -5.4292, 105.2610],     'G020' => ['Yogyakarta', 3, -7.7956, 110.3695],
    'G028' => ['Cirebon', 3, -6.7320, 108.5523],     'G029' => ['Palembang', 3, -2.9761, 104.7754],
    'G290' => ['Samarinda', 3, -0.5022, 117.1537],   'G089' => ['Semarang 2', 3, -6.9667, 110.4167],
    'G092' => ['Banjarmasin', 3, -3.3199, 114.5908], 'G245' => ['Pontianak', 3, -0.0263, 109.3425],
    'G143' => ['Jambi', 3, -1.6101, 103.6131],       'G156' => ['Klaten', 3, -7.7058, 110.6006],
    'G165' => ['Bengkulu', 3, -3.8004, 102.2655],    'G801' => ['Semarang', 3, -6.9667, 110.4167],
    'G241' => ['Bulungan', 3, 2.8400, 117.3700],     'G242' => ['Tarakan', 3, 3.3000, 117.6333],
    'G260' => ['Bangka Belitung', 3, -2.1316, 106.1169], 'G309' => ['Purwokerto Supply', 3, -7.4214, 109.2342],
    'G311' => ['Pontianak Supply', 3, -0.0263, 109.3425], 'G312' => ['Banjarmasin Supply', 3, -3.3199, 114.5908],
    'G313' => ['B.Lampung Supply', 3, -5.4292, 105.2610],
    // Region IV
    'G004' => ['Jember', 4, -8.1845, 113.6681],      'G025' => ['Malang', 4, -7.9666, 112.6326],
    'G030' => ['Makassar', 4, -5.1477, 119.4327],    'G034' => ['Bali', 4, -8.6500, 115.2167],
    'G146' => ['Lombok', 4, -8.5833, 116.1167],      'G148' => ['Jombang', 4, -7.5460, 112.2330],
    'G149' => ['Kendari', 4, -3.9985, 122.5130],     'G158' => ['Ambon', 4, -3.6954, 128.1814],
    'G174' => ['Ternate', 4, 0.7833, 127.3667],      'G177' => ['Palopo', 4, -2.9925, 120.1969],
    'G224' => ['Bima', 4, -8.4600, 118.7270],        'G236' => ['Sorong', 4, -0.8762, 131.2558],
    'G237' => ['Kupang', 4, -10.1772, 123.6070],     'G244' => ['Manado', 4, 1.4748, 124.8421],
    'G261' => ['Jombang 2', 4, -7.5460, 112.2330],   'G263' => ['Jayapura', 4, -2.5337, 140.7181],
    'G265' => ['Ende', 4, -8.8430, 121.6620],        'G267' => ['Labuan Bajo', 4, -8.4964, 119.8877],
    'G272' => ['Sumba', 4, -9.6567, 120.2640],       'G273' => ['Manokwari', 4, -0.8615, 134.0620],
    'G283' => ['Merauke', 4, -8.4932, 140.4018],     'G288' => ['Bali 2', 4, -8.6500, 115.2167],
    'G298' => ['Tanjung Alor', 4, -8.2186, 124.5133], 'G301' => ['Surabaya', 4, -7.2575, 112.7521],
    'G305' => ['Gresik', 4, -7.1539, 112.6561],      'G314' => ['Gorontalo', 4, 0.5435, 123.0568],
];

function region_cabang($kode) { global $master_cabang; return $master_cabang[$kode][1] ?? 0; }

function cabang_label($kode) {
    global $master_cabang;
    return isset($master_cabang[$kode]) ? $kode . ' - ' . $master_cabang[$kode][0] : $kode;
}

// Pilihan untuk dropdown cabang: kode => tulisan.
function cabang_opsi($dengan_region = false) {
    global $master_cabang;
    $romawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];
    $o = [];
    foreach ($master_cabang as $k => $c) {
        $o[$k] = $k . ' - ' . $c[0] . ($dengan_region ? ' (Region ' . $romawi[$c[1]] . ')' : '');
    }
    return $o;
}

$cabang      = array_keys($master_cabang);
$kode_toko   = ['T1A9', 'K4M2', 'B7RW', 'P3XN', 'Q8ZD', 'H5LC', 'W2VE', 'N6YT'];
$pic         = ['Andi Saputra', 'Rina Wijaya', 'Budi Hartono', 'Sari Lestari', 'Dimas Pratama'];
$kategori    = ['VSAT Down', 'VSAT Bad Performance'];  // untuk CCR
$kategori_co = ['VSAT Down', 'VSAT Bad Performance'];                                      // untuk CO

// Koordinat awal toko yang belum punya koordinat: titik cabangnya + sedikit geser supaya tidak menumpuk.
function koordinat_default($kode_cabang, $kode) {
    global $master_cabang;
    $c = $master_cabang[$kode_cabang] ?? [null, 0, -2.5, 118.0];
    $h = crc32($kode);
    $dx = (($h % 1000) / 1000 - 0.5) * 0.08;
    $dy = ((intdiv($h, 1000) % 1000) / 1000 - 0.5) * 0.08;
    return [round($c[2] + $dx, 5), round($c[3] + $dy, 5)];
}

function daftar_tiket($kode, array $status, $n = 8, $kat = null) {
    global $cabang, $kode_toko, $pic, $kategori;
    $kat = $kat ?: $kategori;
    $hasil = [];
    for ($i = 1; $i <= $n; $i++) {
        $hasil[] = [
            sprintf('26%s%07d', $kode, 27300 - $i * 137),
            $cabang[$i % count($cabang)],
            $kode_toko[($i * 3) % count($kode_toko)],
            $pic[$i % count($pic)],
            $kat[$i % count($kat)],
            $status[$i % count($status)],
        ];
    }
    return $hasil;
}

$status_ccr = ['Open', 'Close'];
$status_co  = ['Open', 'Inprogress', 'Waiting Approval', 'Resolved'];

/*
 * ISIAN FORM: [label, nama, jenis, opsi]. jenis: text, number, select, pilihan (kartu), textarea, teks_saran (opsi = saran),
 * ip, date, time, koordinat. Kunci tambahan: 'opsional' => true (boleh kosong), 'contoh' (placeholder), 'penuh' (selebar form),
 * 'kapital' => true (tampil dan disimpan huruf kapital).
 */
const PROBLEM_SARAN = ['VSAT DOWN', 'SQF 0', 'SQF 15', 'TXCODE 13', 'TOKO RENOV'];

// Semua isian teks (text, teks_saran, textarea) di form CCR, CO, dan toko huruf kapital.
function kapital(array $fields) {
    return array_map(function ($f) { return in_array($f[2], ['text', 'teks_saran', 'textarea'], true) ? $f + ['kapital' => true] : $f; }, $fields);
}

// Isian tiket CCR (form input dan ubah). Nama toko, cabang, SNMP, dan IP LAN diisi otomatis dari kode toko (assets/js/ccr.js).
function field_ccr() {
    return kapital([
        ['Kode toko', 'kode', 'text', 'contoh' => 'F79U'],
        ['Nama toko', 'nama_toko', 'text', 'contoh' => 'Randu Belatung'],
        ['Cabang', 'cabang', 'select', cabang_opsi(), 'penuh' => true],
        ['SNMP', 'snmp', 'ip', 'opsional' => true, 'contoh' => 'Contoh 10.148.7.2'],
        ['IP LAN', 'ip_lan', 'ip', 'opsional' => true, 'contoh' => 'Contoh 10.148.7.1'],
        ['Problem', 'problem', 'teks_saran', PROBLEM_SARAN, 'contoh' => 'Pilih atau ketik, contoh VSAT DOWN'],
        ['No. CO', 'no_co', 'text', 'opsional' => true, 'contoh' => 'Contoh 26K0318208'],
        ['Tanggal open', 'tanggal', 'date'],
        ['Jam open', 'jam', 'time'],
        ['Status', 'status', 'pilihan', ['Open', 'Close']],
        ['Keterangan', 'keterangan', 'textarea', 'contoh' => 'Gejala, hasil cek awal, atau tindakan yang sudah dilakukan'],
        // Saran nama diisi assets/js/ccr.js dari kontak_edp() (includes/store.php), nomor telepon ikut terisi.
        ['EDP/Teknisi', 'edp', 'teks_saran', [], 'opsional' => true, 'contoh' => 'Ketik nama EDP atau teknisi'],
        ['No. Telepon', 'telepon', 'text', 'opsional' => true, 'contoh' => '08xx-xxxx-xxxx'],
        ['Escalation', 'escalation', 'text', 'opsional' => true, 'contoh' => 'Tim atau pihak tujuan eskalasi'],
    ]);
}
// Bagian form CCR (input dan ubah): [judul, nama isian, teks bantuan].
const BAGIAN_CCR = [
    ['Lokasi toko', ['kode', 'nama_toko', 'cabang', 'snmp', 'ip_lan'], 'Ketik kode toko: nama toko, cabang, SNMP, dan IP LAN terisi otomatis bila tokonya ada di DB Map VSAT.'],
    ['Detail masalah', ['problem', 'no_co', 'tanggal', 'jam', 'status', 'keterangan'], ''],
    ['Kontak dan eskalasi', ['edp', 'telepon', 'escalation'], 'Ketik nama EDP/teknisi: nomor telepon terisi otomatis bila nama itu pernah dipakai di tiket CCR.'],
];

// Isian Action Taken tiket CCR (panel di ubah.php, disimpan aksi.php). Berawalan a_ supaya tidak bentrok dengan isian tiket di halaman yang sama.
function field_aksi(array $saran_esc = []) {
    return kapital([
        ['Tanggal', 'a_tanggal', 'date'],
        ['Jam', 'a_jam', 'time'],
        ['Action taken', 'a_aksi', 'text', 'maks' => 255, 'contoh' => 'Contoh RESTART MODEM'],
        ['Esc', 'a_esc', 'teks_saran', $saran_esc, 'opsional' => true, 'contoh' => 'Contoh EDP'],
    ]);
}

// $jenis: 'CCR' atau 'CO'. PIC CO diketik bebas (ada saran dari nama yang pernah dipakai).
function field_tiket($jenis, $dengan_status = false) {
    global $kategori, $kategori_co;
    if ($jenis === 'CCR') return field_ccr();
    $f = [
        ['Cabang', 'cabang', 'select', cabang_opsi()],
        ['Kode toko', 'kode', 'text'],
        ['PIC', 'pic', 'teks_saran'],
        $jenis === 'CO' ? ['Kategori CO', 'kategori', 'select', $kategori_co]
                        : ['Kategori masalah', 'kategori', 'select', $kategori],
    ];
    if ($dengan_status) {
        $f[] = ['Status', 'status', 'select', ['Open', 'Inprogress', 'Waiting Approval', 'Resolved', 'Cancel']];
    }
    $f[] = ['Keterangan', 'keterangan', 'textarea'];
    return kapital($f);
}

function field_toko() {
    return kapital([
        ['Kode toko', 'kode', 'text'],
        ['Nama toko', 'nama', 'text'],
        ['Cabang', 'cabang', 'select', cabang_opsi(true)],
        ['Status link', 'status', 'select', ['Up', 'Down']],
        ['Latency (ms)', 'latency', 'number'],
        ['Koordinat (lat, lng)', 'koordinat', 'koordinat'],
        ['SNMP', 'snmp', 'ip', 'opsional' => true, 'contoh' => 'Contoh 10.148.7.2'],
        ['IP LAN', 'ip_lan', 'ip', 'opsional' => true, 'contoh' => 'Contoh 10.148.7.1'],
    ]);
}

$pages = [
    'open_new_ccr' => ['judul' => 'Input CCR Baru', 'deskripsi' => 'Catat masalah VSAT baru. Nomor tiket dibuat otomatis saat disimpan.', 'tipe' => 'form', 'jenis' => 'CCR', 'sesudah' => 'problem_vsat_open.php',
                       'field' => field_tiket('CCR'), 'tombol' => 'Simpan CCR'],
    'open_new_co'  => ['judul' => 'Input CO Baru', 'deskripsi' => 'Catat change order baru. Nomor tiket dibuat otomatis saat disimpan.', 'tipe' => 'form', 'jenis' => 'CO', 'sesudah' => 'monitor_co.php',
                       'field' => field_tiket('CO'), 'tombol' => 'Simpan CO'],

    'problem_vsat_open'  => ['judul' => 'Problem VSAT Open', 'deskripsi' => 'Tiket CCR yang masih Open.', 'tipe' => 'tiket', 'jenis' => 'CCR', 'awalan' => 'CCR', 'input' => 'open_new_ccr.php', 'stat' => ['Open']],
    'problem_vsat_close' => ['judul' => 'Problem VSAT Close', 'deskripsi' => 'Tiket CCR yang sudah Close.', 'tipe' => 'tiket', 'jenis' => 'CCR', 'awalan' => 'CCR', 'stat' => ['Close']],
    'report_remote'      => ['judul' => 'Report Remote', 'deskripsi' => 'Seluruh tiket CCR beserta status dan durasinya.', 'tipe' => 'tiket', 'jenis' => 'CCR', 'awalan' => 'CCR', 'stat' => $status_ccr],
    'mon_ccr_xpoll'      => ['judul' => 'Monitoring CCR Xpoll', 'deskripsi' => 'Pemantauan tiket CCR lintas status.', 'tipe' => 'tiket', 'jenis' => 'CCR', 'awalan' => 'CCR', 'input' => 'open_new_ccr.php', 'stat' => $status_ccr],

    'list_co'        => ['judul' => 'List CO', 'deskripsi' => 'Seluruh tiket CO beserta status dan durasinya.', 'tipe' => 'tiket', 'jenis' => 'CO', 'awalan' => 'CO', 'input' => 'open_new_co.php', 'stat' => $status_co],
    'co_vsat_cancel' => ['judul' => 'CO VSAT Cancel', 'deskripsi' => 'Tiket CO yang dibatalkan.', 'tipe' => 'tiket', 'jenis' => 'CO', 'awalan' => 'CO', 'stat' => ['Cancel']],
    'co_vsat_closed' => ['judul' => 'CO VSAT Closed', 'deskripsi' => 'Tiket CO yang sudah selesai.', 'tipe' => 'tiket', 'jenis' => 'CO', 'awalan' => 'CO', 'stat' => ['Resolved']],
    'monitor_co'     => ['judul' => 'Monitoring Web CO VSAT IPC', 'deskripsi' => 'Pemantauan tiket CO lintas status.', 'tipe' => 'tiket', 'jenis' => 'CO', 'awalan' => 'CO', 'input' => 'open_new_co.php', 'stat' => $status_co],

    // reg 0 = semua regional
    'map_vsat_toko_ipc' => ['judul' => 'Map VSAT Toko IPC', 'deskripsi' => 'Sebaran lokasi dan status link toko seluruh IPC.', 'tipe' => 'peta', 'reg' => 0],
    'db_map_vsat_ipc'   => ['judul' => 'DB Map VSAT IPC', 'deskripsi' => 'Data master toko dan VSAT seluruh regional.', 'tipe' => 'tabel_db', 'reg' => 0],
];
$romawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];
foreach ($romawi as $n => $r) {
    $pages["vsat_regional_$n"]    = ['judul' => "VSAT Regional $r", 'deskripsi' => "Sebaran lokasi dan status link toko di Regional $r.", 'tipe' => 'peta', 'reg' => $n];
    $pages["db_vsat_regional_$n"] = ['judul' => "DB VSAT Regional $r", 'deskripsi' => "Data master toko dan VSAT di Regional $r.", 'tipe' => 'tabel_db', 'reg' => $n];
}

// Ikon dan keterangan tiap halaman menu (kartu ringkasan menu dan palet pencarian). Tanpa entri: ikon grupnya.
const MENU_INFO = [
    'open_new_ccr.php'       => ['plus', 'Catat tiket CCR baru'],
    'open_new_co.php'        => ['plus', 'Catat change order baru'],
    'problem_vsat_open.php'  => ['alert', 'Tiket yang masih berjalan'],
    'problem_vsat_close.php' => ['resolved', 'Tiket yang sudah selesai'],
    'report_remote.php'      => ['table', 'Laporan seluruh tiket CCR'],
    'list_co.php'            => ['table', 'Seluruh tiket CO'],
    'co_vsat_cancel.php'     => ['cancel', 'Tiket CO yang dibatalkan'],
    'co_vsat_closed.php'     => ['resolved', 'Tiket CO yang sudah selesai'],
    'mon_ccr_xpoll.php'      => ['refresh', 'Pantauan tiket CCR'],
    'monitor_co.php'         => ['monitor', 'Pantauan tiket CO'],
    'map_vsat_toko_ipc.php'  => ['pin', 'Peta sebaran seluruh toko'],
    'vsat_regional_1.php'    => ['pin', 'Peta sebaran Regional I'],
    'vsat_regional_2.php'    => ['pin', 'Peta sebaran Regional II'],
    'vsat_regional_3.php'    => ['pin', 'Peta sebaran Regional III'],
    'vsat_regional_4.php'    => ['pin', 'Peta sebaran Regional IV'],
    'db_map_vsat_ipc.php'    => ['db', 'Data master seluruh toko'],
    'db_vsat_regional_1.php' => ['db', 'Data master Regional I'],
    'db_vsat_regional_2.php' => ['db', 'Data master Regional II'],
    'db_vsat_regional_3.php' => ['db', 'Data master Regional III'],
    'db_vsat_regional_4.php' => ['db', 'Data master Regional IV'],
    'log_aktivitas.php'      => ['clock', 'Riwayat aktivitas pengguna'],
    'tes_db.php'             => ['db', 'Pemeriksaan koneksi database'],
];
const IKON_GRUP = [
    'Web CCR' => 'ticket', 'Web CO' => 'clipboard', 'Monitor CCR-CO' => 'monitor',
    'Map VSAT Toko IPC' => 'pin', 'DB Map VSAT IPC' => 'db', 'Admin' => 'shield',
];
const REGIONAL = [1 => 'Regional I', 2 => 'Regional II', 3 => 'Regional III', 4 => 'Regional IV'];

// Pesan di kartu sapaan dashboard, berganti tiap hari. Daftar ini bebas diubah atau ditambah.
const PESAN_HARIAN = [
    'Semangat berkarya hari ini. Satu tugas selesai, satu langkah lebih dekat ke target.',
    'Terima kasih atas kontribusi dan kerja sama tim yang solid hari ini.',
    'Cek tiket yang masih open sebelum pergantian shift.',
    'Link down? Pastikan setiap tiket sudah ada PIC yang menangani.',
];
