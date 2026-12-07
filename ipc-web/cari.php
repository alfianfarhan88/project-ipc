<?php
// Hasil pencarian global (Ctrl+K, assets/js/app.js) dalam JSON: {tiket: [tiket_json], toko: [{k, n, c, down, lama}]}.
// Tanpa kata kunci: 5 tiket berjalan paling lama. Dengan kata kunci: 5 tiket terbaru dan 4 toko yang cocok.
require_once __DIR__ . '/includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
if (!sudah_login()) { http_response_code(401); exit('{"tiket":[],"toko":[]}'); }
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/komponen.php';

$q = mb_strtolower(trim((string)($_GET['q'] ?? '')));
function cocok($teks, $q) { return mb_strpos(mb_strtolower($teks), $q) !== false; }

$tiket = store_baca('tiket');
if ($q === '') {
    $tiket = array_filter($tiket, 'berjalan');
    usort($tiket, function ($a, $b) { return strcmp($a['tanggal'], $b['tanggal']); });
} else {
    $tiket = array_filter($tiket, function ($r) use ($q) {
        return cocok(implode(' ', [$r['no'], $r['kode'], $r['nama_toko'] ?? '', cabang_label($r['cabang']), tiket_pic($r), tiket_masalah($r), $r['no_co'] ?? '']), $q);
    });
    usort($tiket, function ($a, $b) { return strcmp($b['tanggal'] . $b['no'], $a['tanggal'] . $a['no']); });
}

$toko = [];
if ($q !== '') {
    foreach (toko_filter() as $t) {
        if (!cocok($t['kode'] . ' ' . $t['nama'] . ' ' . cabang_label($t['cabang'] ?? ''), $q)) continue;
        $m = toko_down_menit($t);
        $toko[] = ['k' => $t['kode'], 'n' => $t['nama'], 'c' => cabang_label($t['cabang'] ?? ''), 'down' => $t['status'] === 'Down', 'lama' => $m !== null ? lama_teks($m) : ''];
        if (count($toko) === 4) break;
    }
}
echo json_aman(['tiket' => array_map('tiket_json', array_slice($tiket, 0, 5)), 'toko' => $toko]);
