<?php
/*
 * Tabel data di server: cari, urutkan, potong per halaman, plus kontrolnya (chip, urutan, jumlah baris, halaman).
 * Parameter GET: q (cari), urut (indeks pilihan urutan), per (baris per halaman), hal (halaman).
 * Nanti dengan database: tabel_cari = WHERE ... LIKE, tabel_halaman = ORDER BY ... LIMIT/OFFSET, parameternya sama.
 */

const PER_HALAMAN = [10, 25, 50, 100];

// Saring $baris dengan kata kunci ?q=. $teks($r) = gabungan kolom yang boleh dicari.
function tabel_cari(array $baris, callable $teks) {
    $q = mb_strtolower(trim((string)($_GET['q'] ?? '')));
    if ($q === '') return $baris;
    return array_filter($baris, function ($r) use ($teks, $q) { return mb_strpos(mb_strtolower($teks($r)), $q) !== false; });
}

/*
 * Urutkan lalu ambil satu halaman.
 * $urut = [[label, fn($r) => nilai pembanding, turun], ...]; indeks 0 = urutan bawaan.
 * Hasil: isi (baris halaman ini), jml (semua yang cocok), hal, n (jumlah halaman), awal, per, urut.
 */
function tabel_halaman(array $baris, array $urut, $per_bawaan) {
    $u = (int)($_GET['urut'] ?? 0);
    if (!isset($urut[$u])) $u = 0;
    $per = (int)($_GET['per'] ?? $per_bawaan);
    if (!in_array($per, PER_HALAMAN, true)) $per = $per_bawaan;
    $f = $urut[$u][1];
    $turun = !empty($urut[$u][2]);
    usort($baris, function ($a, $b) use ($f, $turun) {
        $x = $f($a);
        $y = $f($b);
        $h = is_string($x) ? strnatcasecmp($x, $y) : $x <=> $y;
        return $turun ? -$h : $h;
    });
    $jml = count($baris);
    $n = max(1, (int)ceil($jml / $per));
    $hal = min(max(1, (int)($_GET['hal'] ?? 1)), $n);
    $awal = ($hal - 1) * $per;
    return ['isi' => array_slice($baris, $awal, $per), 'jml' => $jml, 'hal' => $hal, 'n' => $n, 'awal' => $awal, 'per' => $per, 'urut' => $u];
}

/* ---------- kontrol tabel (semua di dalam satu <form method="get">, lihat render.php) ---------- */

// Chip saringan = tombol submit. $status (opsional) memberi titik dan warna status.
function chip($nama, $nilai, $teks, $jumlah, $aktif, $status = '') {
    $k = $status !== '' ? ' class="s-' . kelas_status($status) . '"' : '';
    return '<button type="submit" name="' . $nama . '" value="' . e($nilai) . '"' . $k . ' aria-pressed="' . ($aktif ? 'true' : 'false') . '">'
         . ($k ? '<i></i>' : '') . e($teks) . ' <span>' . angka($jumlah) . '</span></button>';
}

// Kotak cari + pilihan urutan + jumlah baris. Perubahan pilihan langsung dikirim (data-kirim, app.js).
// $label = aria-label kotak cari; $pintasan = tampilkan petunjuk tombol "/".
function cari_urut_per($placeholder, $label, array $urut, array $h, $pintasan = false) {
    $o = '';
    foreach ($urut as $i => $x) $o .= '<option value="' . $i . '"' . ($i === $h['urut'] ? ' selected' : '') . '>' . e($x[0]) . '</option>';
    $p = '';
    foreach (PER_HALAMAN as $n) $p .= '<option' . ($n === $h['per'] ? ' selected' : '') . '>' . $n . '</option>';
    return '<label class="cari">' . ikon('search') . '<input type="search" name="q" id="cari" value="' . e($_GET['q'] ?? '') . '" placeholder="' . e($placeholder) . '" aria-label="' . e($label) . '" data-cari>' . ($pintasan ? '<kbd>/</kbd>' : '') . '</label>'
         . '<label class="pilih">Urutkan<select name="urut" data-kirim>' . $o . '</select></label>'
         . '<label class="pilih">Tampilkan<select name="per" data-kirim>' . $p . '</select></label>';
}

// Kaki tabel: info jumlah + tombol halaman. Ikut diperbarui saat pindah halaman (data-segar).
function kaki_tabel(array $h, $satuan) {
    $info = $h['jml'] ? 'Menampilkan ' . angka($h['awal'] + 1) . '–' . angka(min($h['awal'] + $h['per'], $h['jml'])) . ' dari ' . angka($h['jml']) . ' ' . $satuan : '';
    return '<div class="halaman-kaki" id="t-kaki" data-segar><span>' . $info . '</span><div class="pager">' . pager($h['hal'], $h['n']) . '</div></div>';
}

function pager($hal, $n) {
    if ($n < 2) return '';
    $b = function ($ke, $isi, $attr = '') { return '<button type="submit" name="hal" value="' . $ke . '"' . $attr . '>' . $isi . '</button>'; };
    $out = $b($hal - 1, '&lsaquo;', ($hal < 2 ? ' disabled' : '') . ' aria-label="Halaman sebelumnya"');
    $daftar = array_unique(array_filter([1, $hal - 1, $hal, $hal + 1, $n], function ($x) use ($n) { return $x >= 1 && $x <= $n; }));
    sort($daftar);
    $akhir = 0;
    foreach ($daftar as $x) {
        if ($x - $akhir > 1) $out .= '<span class="redup">&hellip;</span>';
        $out .= $b($x, $x, $x === $hal ? ' aria-current="page"' : '');
        $akhir = $x;
    }
    return $out . $b($hal + 1, '&rsaquo;', ($hal >= $n ? ' disabled' : '') . ' aria-label="Halaman berikutnya"');
}

// Awal form tabel: tombol kirim bawaan (Enter di kotak cari) supaya bukan chip pertama yang terkirim.
function form_tabel_awal() { return '<button type="submit" class="sr" tabindex="-1" aria-hidden="true">Cari</button>'; }

/*
 * Panel tabel lengkap dalam satu <form method="get" data-tabel>.
 * $saring = isi grup chip (diawali input hidden nilai saringan saat ini), $alat = cari/urut/per + tombol unduh,
 * $kolom = judul kolom (kelas "aksi" untuk kolom Aksi), $baris = <tr> isi tabel, $h = hasil tabel_halaman().
 * Bagian #saring, #t-tabel, #t-kaki diganti app.js saat saringan berubah (data-segar).
 */
function panel_tabel($saring, $label_saring, $alat, array $kolom, $baris, array $h, $satuan) {
    $th = '';
    foreach ($kolom as $k) $th .= $k === 'Aksi' ? '<th class="aksi">Aksi</th>' : '<th>' . e($k) . '</th>';
    return '<form class="panel muncul" method="get" data-tabel>' . form_tabel_awal()
         . '<div class="panel-kepala"><div class="saring" id="saring" role="group" aria-label="' . e($label_saring) . '" data-segar>' . $saring . '</div>'
         . '<div class="alat">' . $alat . '</div></div>' . info_cetak()
         . '<div class="gulung"><table class="data"><thead><tr>' . $th . '</tr></thead><tbody id="t-tabel" data-segar>' . $baris . '</tbody></table></div>'
         . kaki_tabel($h, $satuan) . '</form>';
}

// Tombol unduh Excel (unduh.php) dan PDF (cetak browser, app.js [data-cetak]).
function tombol_excel($slug) { return '<a class="tombol abu kecil" href="unduh.php?s=' . urlencode($slug) . '" title="Unduh sebagai file Excel">' . ikon('unduh') . 'Excel</a>'; }
function tombol_pdf() { return '<button class="tombol abu kecil" type="button" data-cetak title="Cetak, atau pilih Simpan sebagai PDF">' . ikon('cetak') . 'PDF</button>'; }

// Baris "Dicetak oleh ..." yang hanya muncul saat dicetak / simpan PDF.
function info_cetak() { return '<div class="hanya-cetak">Dicetak oleh ' . e($_SESSION['nama'] ?? '') . ', ' . e(tanggal_id()) . ' pukul ' . date('H:i') . '</div>'; }
