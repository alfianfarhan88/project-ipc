<?php
/*
 * PENYIMPANAN SEMENTARA di file JSON (folder data/).
 * Dipakai sampai database kantor tersedia. Nanti fungsi-fungsi di sini
 * tinggal diganti query database, halaman lain tidak perlu diubah.
 */
require_once __DIR__ . '/data.php';

define('DIR_DATA', __DIR__ . '/../data');

function baru_id() { return bin2hex(random_bytes(5)); }

function seed_awal($nama) {
    global $status_ccr, $kategori_co, $master_cabang;
    $hasil = [];
    if ($nama === 'tiket') {
        $set = [
            'CCR' => ['C', $status_ccr, 12],
            'CO'  => ['L', ['Open', 'Inprogress', 'Waiting Approval', 'Resolved', 'Cancel'], 15],
        ];
        foreach ($set as $jenis => [$kode, $status, $n]) {
            $baris = [];
            foreach (daftar_tiket($kode, $status, $n, $jenis === 'CO' ? $kategori_co : null) as $i => $b) {
                $tgl = date('Y-m-d', strtotime('-' . ($i * 3 + 1) . ' days'));
                $tutup = in_array($b[5], ['Resolved', 'Cancel', 'Close'], true);
                $sel = date('Y-m-d', strtotime("$tgl +" . (2 + $i % 4) . ' days'));
                $pembuat = $i % 2 ? 'Noval Misbakhus Sururi' : 'Amar Habib Ramadhani';
                $riw = [['waktu' => "$tgl 08:00:00", 'oleh' => $pembuat, 'aksi' => 'Tiket dibuat']];
                if ($tutup) { $riw[] = ['waktu' => "$sel 15:00:00", 'oleh' => $pembuat, 'aksi' => 'Status: Open -> ' . $b[5]]; }
                $baris[] = [
                    'id' => "seed-$kode-$i", 'jenis' => $jenis, 'no' => '', 'cabang' => $b[1], 'kode' => $b[2],
                    'pic' => $b[3], 'kategori' => $b[4], 'status' => $b[5], 'tanggal' => $tgl,
                    'selesai' => $tutup ? date('Y-m-d', strtotime("$tgl +" . (2 + $i % 4) . ' days')) : '',
                    'keterangan' => '', 'oleh' => 'sistem', 'noc' => $pembuat,
                    'ditutup_oleh' => $tutup ? $pembuat : '', 'diubah_oleh' => $pembuat,
                    'diubah_pada' => $tutup ? "$sel 15:00:00" : "$tgl 08:00:00", 'riwayat' => $riw,
                ];
            }
            // Nomor berurutan sepanjang tahun: tiket paling lama = 0001.
            usort($baris, function ($a, $b) { return strcmp($a['tanggal'], $b['tanggal']); });
            $urut = [];
            foreach ($baris as $r) {
                $th = date('y', strtotime($r['tanggal']));
                $urut[$th] = ($urut[$th] ?? 0) + 1;
                $r['no'] = awalan_no($r['tanggal']) . sprintf('%04d', $urut[$th]);
                $hasil[] = $r;
            }
        }
    } elseif ($nama === 'toko') {
        // Satu toko contoh per cabang. Regional ikut region cabangnya.
        $n = 0;
        foreach ($master_cabang as $kc => $c) {
            $n++;
            $hasil[] = ['id' => "seed-t$n", 'regional' => $c[1], 'kode' => 'TK' . substr($kc, 1), 'nama' => 'Toko IPC ' . $c[0],
                        'cabang' => $kc, 'status' => $n % 7 === 0 ? 'Down' : 'Up', 'latency' => (90 + $n * 3) . ' ms'];
        }
    }
    return $hasil;
}

function store_tulis($nama, array $data) {
    if (!is_dir(DIR_DATA)) { @mkdir(DIR_DATA, 0777, true); }
    $json = json_encode(array_values($data), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    return @file_put_contents(DIR_DATA . "/$nama.json", $json, LOCK_EX) !== false;
}

function store_baca($nama) {
    $file = DIR_DATA . "/$nama.json";
    if (!is_file($file)) {
        $isi = seed_awal($nama);
        store_tulis($nama, $isi);
    } else {
        $isi = json_decode((string)file_get_contents($file), true);
        if (!is_array($isi)) return [];
    }
    return $nama === 'tiket' ? array_map('tiket_normal', $isi) : $isi;
}

// Tiket CCR versi lama -> isian CCR sekarang: status Open/Close (bukan Inprogress/Resolved), problem (bukan kategori),
// dan satu kontak EDP/Teknisi (dulu Nama EDP + Nama ACL; dua nama berbeda digabung " / " supaya tidak hilang).
// shortcut: disesuaikan setiap dibaca dan tersimpan sendiri saat ada tiket yang disimpan; hapus setelah data pindah ke database.
function tiket_normal(array $r) {
    if (($r['jenis'] ?? '') !== 'CCR') return $r;
    if (!isset($r['problem'])) {
        $r['status'] = in_array($r['status'] ?? '', ['Resolved', 'Cancel', 'Close'], true) ? 'Close' : 'Open';
        $r['problem'] = mb_strtoupper($r['kategori'] ?? '');
        $r['nama_acl'] = $r['pic'] ?? '';
        $r['jam'] = substr($r['riwayat'][0]['waktu'] ?? '', 11, 5) ?: '00:00';
        unset($r['kategori'], $r['pic']);
        $r += ['nama_toko' => '', 'snmp' => '', 'ip_lan' => '', 'no_co' => '', 'edp' => '', 'telepon' => '', 'escalation' => ''];
    }
    if (array_key_exists('nama_acl', $r)) {
        foreach (['edp' => 'nama_acl', 'telepon' => 'no_acl'] as $baru => $lama) {
            $r[$baru] = implode(' / ', array_unique(array_filter([$r[$baru] ?? '', $r[$lama] ?? ''], 'strlen')));
        }
        unset($r['nama_acl'], $r['no_acl']);
    }
    return $r;
}

function cari_data($nama, $id) {
    foreach (store_baca($nama) as $x) { if ($x['id'] === $id) return $x; }
    return null;
}

function simpan_data($nama, array $rec) {
    $d = store_baca($nama);
    $ketemu = false;
    foreach ($d as &$x) {
        if ($x['id'] === $rec['id']) { $x = $rec; $ketemu = true; }
    }
    unset($x);
    if (!$ketemu) { $d[] = $rec; }
    return store_tulis($nama, $d);
}

function hapus_data($nama, $id) {
    $d = array_filter(store_baca($nama), function ($x) use ($id) { return $x['id'] !== $id; });
    return store_tulis($nama, $d);
}

/* ---------- tiket (CCR dan CO) ---------- */

function tiket_filter($jenis, array $status = []) {
    $d = array_filter(store_baca('tiket'), function ($x) use ($jenis, $status) {
        return $x['jenis'] === $jenis && (!$status || in_array($x['status'], $status, true));
    });
    usort($d, function ($a, $b) {
        return strcmp($b['tanggal'] . ($b['jam'] ?? '') . $b['no'], $a['tanggal'] . ($a['jam'] ?? '') . $a['no']);
    });
    return $d;
}

// Kontak EDP/teknisi untuk isi otomatis form CCR: [NAMA => nomor telepon terbaru yang pernah diisi].
// Nanti dengan database kontak cukup fungsi ini yang diganti, misalnya SELECT nama, telepon FROM kontak.
function kontak_edp() {
    $k = [];
    foreach (tiket_filter('CCR') as $r) {   // terbaru dulu; nama tanpa nomor tetap jadi saran
        $n = mb_strtoupper($r['edp'] ?? '');   // isian kapital; data lama bisa huruf campuran
        if ($n !== '' && empty($k[$n])) $k[$n] = $r['telepon'] ?? '';
    }
    ksort($k);
    return $k;
}

// Isian kolom Esc yang pernah dipakai di Action Taken, untuk saran saat mengetik.
function esc_saran() {
    $s = [];
    foreach (store_baca('tiket') as $r) foreach ($r['aksi'] ?? [] as $a) if ($a['esc'] !== '') $s[$a['esc']] = true;
    ksort($s);
    return array_keys($s);
}

// Nama PIC yang pernah dipakai, untuk saran saat mengetik.
function pic_saran() {
    // PIC disimpan kapital (field_tiket), saran ikut kapital supaya nama lama dan baru tidak dobel.
    $nama = array_filter(array_unique(array_map('mb_strtoupper', array_column(store_baca('tiket'), 'pic'))));
    sort($nama);
    return $nama;
}

/*
 * NOMOR TIKET OTOMATIS: TTIPCDDMMNNNN
 *   TT   = 2 digit tahun, IPC = tetap, DD = tanggal, MM = bulan,
 *   NNNN = nomor urut laporan yang terus berjalan sepanjang tahun (tidak kembali ke 0001 tiap hari).
 *          Mulai dari 0001 di awal tahun, dan kembali ke 0001 saat tahun berganti.
 *          CCR dan CO dihitung terpisah.
 * Contoh: 27IPC01010001 (laporan pertama), 27IPC02010002 (laporan kedua, besoknya).
 * Ubah '%04d' di bawah kalau mau 3 digit.
 */
function awalan_no($tgl = 'today') {
    $t = strtotime($tgl);
    return date('y', $t) . 'IPC' . date('d', $t) . date('m', $t);
}

function no_berikut($jenis) {
    $tahun = date('y') . 'IPC';
    $maks = 0;
    foreach (store_baca('tiket') as $x) {
        if ($x['jenis'] === $jenis && strpos($x['no'], $tahun) === 0) {
            $maks = max($maks, (int)substr($x['no'], 9));   // 2 (tahun) + 3 (IPC) + 2 (hari) + 2 (bulan) = 9
        }
    }
    return awalan_no() . sprintf('%04d', $maks + 1);
}

// Simpan tiket baru dengan nomor otomatis. Dikunci supaya dua orang yang menyimpan bersamaan tidak dapat nomor sama.
// Mengembalikan nomor tiket, atau null kalau gagal.
function tiket_buat(array $rec) {
    if (!is_dir(DIR_DATA)) { @mkdir(DIR_DATA, 0777, true); }
    $kunci = @fopen(DIR_DATA . '/.kunci', 'c');
    if (!$kunci) return null;
    flock($kunci, LOCK_EX);
    $rec['no'] = no_berikut($rec['jenis']);
    $ok = simpan_data('tiket', $rec);
    flock($kunci, LOCK_UN);
    fclose($kunci);
    return $ok ? $rec['no'] : null;
}

function durasi($r) {
    $mulai = new DateTime($r['tanggal']);
    $akhir = new DateTime(!empty($r['selesai']) ? $r['selesai'] : 'today');
    $d = $mulai->diff($akhir);
    return ($d->y * 12 + $d->m) . ' bulan, ' . $d->d . ' hari';
}

// Tiket yang belum selesai: CO belum Resolved/Cancel, CCR belum Close.
function berjalan(array $r) { return !in_array($r['status'], ['Resolved', 'Cancel', 'Close'], true); }

// Lama tiket dalam hari: dari tanggal dibuka sampai selesai (atau hari ini kalau masih berjalan).
function umur_hari(array $r) {
    return (int)(new DateTime($r['tanggal']))->diff(new DateTime(!empty($r['selesai']) ? $r['selesai'] : 'today'))->days;
}

// Tren dashboard: jumlah tiket masuk (tanggal) dan selesai (selesai) per hari, 365 hari terakhir.
// Hasil: ['CCR' => [masuk[365], selesai[365]], 'CO' => ...], indeks 364 = hari ini.
// Nanti dengan database: SELECT tanggal, COUNT(*) ... WHERE tanggal >= ? GROUP BY jenis, tanggal (begitu juga selesai).
function tren_harian() {
    $kosong = [array_fill(0, 365, 0), array_fill(0, 365, 0)];
    $out = ['CCR' => $kosong, 'CO' => $kosong];
    $hari_ini = strtotime('today');
    foreach (store_baca('tiket') as $r) {
        if (!isset($out[$r['jenis']])) continue;
        foreach (['tanggal', 'selesai'] as $i => $k) {
            if (empty($r[$k])) continue;
            $lalu = (int)round(($hari_ini - strtotime($r[$k])) / 86400);
            if ($lalu >= 0 && $lalu < 365) $out[$r['jenis']][$i][364 - $lalu]++;
        }
    }
    return $out;
}

// Catat kegiatan pada tiket. Nama diambil otomatis dari akun yang sedang login.
function riwayat_tambah(array &$rec, $aksi) {
    $nama = $_SESSION['nama'] ?? '-';
    $rec['riwayat'] = $rec['riwayat'] ?? [];
    $rec['riwayat'][] = ['waktu' => date('Y-m-d H:i:s'), 'oleh' => $nama, 'aksi' => $aksi];
    $rec['diubah_oleh'] = $nama;
    $rec['diubah_pada'] = date('Y-m-d H:i:s');
}

function riwayat_teks($r) {
    $t = [];
    foreach ($r['riwayat'] ?? [] as $h) { $t[] = $h['waktu'] . ' ' . $h['oleh'] . ': ' . $h['aksi']; }
    return implode('; ', $t);
}


/* ---------- toko ---------- */

// Toko yang belum punya koordinat diberi koordinat awal dari cabangnya.
function toko_lengkapi($r) {
    if (!isset($r['lat'], $r['lng'])) {
        [$r['lat'], $r['lng']] = koordinat_default($r['cabang'] ?? '', $r['kode'] ?? '');
    }
    return $r;
}

// Regional mengikuti region cabang. $reg = 0 berarti semua regional.
function toko_regional_dari($r) {
    return region_cabang($r['cabang'] ?? '') ?: (int)($r['regional'] ?? 0);
}

// Satu toko menurut kode (huruf besar/kecil sama), atau null. Dipakai isi otomatis form CCR (toko_cari.php).
function toko_kode($kode) {
    foreach (store_baca('toko') as $t) { if (strcasecmp($t['kode'], $kode) === 0) return $t; }
    return null;
}

function toko_filter($reg = 0) {
    $d = array_filter(store_baca('toko'), function ($x) use ($reg) { return !$reg || toko_regional_dari($x) === (int)$reg; });
    $d = array_map('toko_lengkapi', $d);
    usort($d, function ($a, $b) { return strcmp($a['kode'], $b['kode']); });
    return $d;
}

// Lama toko down dalam menit, dari down_sejak (diisi saat status diubah ke Down). null = tidak diketahui.
function toko_down_menit(array $r) {
    if ($r['status'] !== 'Down' || empty($r['down_sejak'])) return null;
    return max(0, intdiv(time() - strtotime($r['down_sejak']), 60));
}

// Toko down, paling lama down di atas; yang lamanya tidak diketahui di bawah.
function toko_down(array $toko) {
    $d = array_values(array_filter($toko, function ($x) { return $x['status'] === 'Down'; }));
    usort($d, function ($a, $b) { return [empty($a['down_sejak']), $a['down_sejak'] ?? ''] <=> [empty($b['down_sejak']), $b['down_sejak'] ?? '']; });
    return $d;
}

/* ---------- angka menu (lencana menu samping dan kartu ringkasan) ---------- */

// Jumlah data di halaman menu: tiket = jumlah tiket di halaman itu, peta = toko down, DB = semua toko. null = tanpa angka.
function jumlah_halaman($file) {
    global $pages;
    static $tiket = null, $toko = [];
    $p = $pages[basename($file, '.php')] ?? null;
    if (!$p) return null;
    if ($p['tipe'] === 'tiket') {
        $tiket = $tiket ?? store_baca('tiket');
        return count(array_filter($tiket, function ($x) use ($p) { return $x['jenis'] === $p['jenis'] && in_array($x['status'], $p['stat'], true); }));
    }
    if ($p['tipe'] === 'peta' || $p['tipe'] === 'tabel_db') {
        $toko[$p['reg']] = $toko[$p['reg']] ?? toko_filter($p['reg']);
        return $p['tipe'] === 'peta' ? count(toko_down($toko[$p['reg']])) : count($toko[$p['reg']]);
    }
    return null;
}
