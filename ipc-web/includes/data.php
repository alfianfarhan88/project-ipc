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

function kolom_tiket($awalan) { return ['No. ' . $awalan, 'Cabang', 'Kode Toko', 'PIC', 'Kategori', 'Status', 'Durasi']; }
$kolom_toko = ['Kode', 'Nama Toko', 'Cabang', 'Status Link', 'Latency', 'Koordinat'];

$status_ccr = ['Open', 'Inprogress', 'Resolved'];
$status_co  = ['Open', 'Inprogress', 'Waiting Approval', 'Resolved'];

// $jenis: 'CCR' atau 'CO'. PIC diketik bebas (ada saran dari nama yang pernah dipakai).
function field_tiket($jenis, $dengan_status = false) {
    global $kategori, $kategori_co;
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
    return $f;
}

function field_toko() {
    return [
        ['Kode toko', 'kode', 'text'],
        ['Nama toko', 'nama', 'text'],
        ['Cabang', 'cabang', 'select', cabang_opsi(true)],
        ['Status link', 'status', 'select', ['Up', 'Down']],
        ['Latency (ms)', 'latency', 'number'],
        ['Koordinat (lat, lng)', 'koordinat', 'koordinat'],
    ];
}

$pages = [
    'open_new_ccr' => ['judul' => 'Input CCR Baru', 'tipe' => 'form', 'jenis' => 'CCR', 'sesudah' => 'problem_vsat_open.php',
                       'field' => field_tiket('CCR'), 'tombol' => 'Simpan CCR'],
    'open_new_co'  => ['judul' => 'Input CO Baru', 'tipe' => 'form', 'jenis' => 'CO', 'sesudah' => 'monitor_co.php',
                       'field' => field_tiket('CO'), 'tombol' => 'Simpan CO'],

    'problem_vsat_open'  => ['judul' => 'Problem VSAT Open', 'tipe' => 'tiket', 'jenis' => 'CCR', 'awalan' => 'CCR', 'input' => 'open_new_ccr.php', 'stat' => ['Open', 'Inprogress'], 'kolom' => kolom_tiket('CCR')],
    'problem_vsat_close' => ['judul' => 'Problem VSAT Close', 'tipe' => 'tiket', 'jenis' => 'CCR', 'awalan' => 'CCR', 'stat' => ['Resolved'], 'kolom' => kolom_tiket('CCR')],
    'report_remote'      => ['judul' => 'Report Remote', 'tipe' => 'tiket', 'jenis' => 'CCR', 'awalan' => 'CCR', 'stat' => $status_ccr, 'kolom' => kolom_tiket('CCR')],
    'mon_ccr_xpoll'      => ['judul' => 'Monitoring CCR Xpoll', 'tipe' => 'tiket', 'jenis' => 'CCR', 'awalan' => 'CCR', 'input' => 'open_new_ccr.php', 'stat' => $status_ccr, 'kolom' => kolom_tiket('CCR')],

    'list_co'        => ['judul' => 'List CO', 'tipe' => 'tiket', 'jenis' => 'CO', 'awalan' => 'CO', 'input' => 'open_new_co.php', 'stat' => $status_co, 'kolom' => kolom_tiket('CO')],
    'co_vsat_cancel' => ['judul' => 'CO VSAT Cancel', 'tipe' => 'tiket', 'jenis' => 'CO', 'awalan' => 'CO', 'stat' => ['Cancel'], 'kolom' => kolom_tiket('CO')],
    'co_vsat_closed' => ['judul' => 'CO VSAT Closed', 'tipe' => 'tiket', 'jenis' => 'CO', 'awalan' => 'CO', 'stat' => ['Resolved'], 'kolom' => kolom_tiket('CO')],
    'monitor_co'     => ['judul' => 'Monitoring Web CO VSAT IPC', 'tipe' => 'tiket', 'jenis' => 'CO', 'awalan' => 'CO', 'input' => 'open_new_co.php', 'stat' => $status_co, 'kolom' => kolom_tiket('CO')],

    // reg 0 = semua regional
    'map_vsat_toko_ipc' => ['judul' => 'Map VSAT Toko IPC', 'tipe' => 'peta', 'reg' => 0, 'kolom' => $kolom_toko],
];
$romawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];
foreach ($romawi as $n => $r) {
    $pages["vsat_regional_$n"]    = ['judul' => "VSAT Regional $r",    'tipe' => 'peta',     'reg' => $n, 'kolom' => $kolom_toko];
    $pages["db_vsat_regional_$n"] = ['judul' => "DB VSAT Regional $r", 'tipe' => 'tabel_db', 'reg' => $n, 'kolom' => $kolom_toko];
}
