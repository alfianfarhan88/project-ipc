<?php
/*
 * PETA GOOGLE MAPS untuk halaman Map VSAT.
 *
 * GMAPS_KEY kosong  : pakai peta tanam Google tanpa kunci. Satu lokasi tampil per klik/pencarian.
 * GMAPS_KEY terisi  : pakai Google Maps JavaScript API. Semua toko tampil sekaligus sebagai titik
 *                     (hijau = Up, merah = Down), klik titik atau baris tabel akan memperbesar ke toko itu.
 * Kunci API dibuat di Google Cloud Console (aktifkan "Maps JavaScript API").
 */
const GMAPS_KEY = '';

function cetak_peta(array $toko) {
    $data = array_map(function ($r) {
        return ['kode' => $r['kode'], 'nama' => $r['nama'], 'kota' => cabang_label($r['cabang'] ?? ''), 'status' => $r['status'],
                'lat' => (float)$r['lat'], 'lng' => (float)$r['lng']];
    }, array_values($toko));
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    echo '<div class="peta-kanvas" id="peta" role="region" aria-label="Peta lokasi toko"></div>';
    echo '<script>window.TOKO=' . $json . ';window.GMAPS_KEY=' . json_encode(GMAPS_KEY) . ';</script>';
    echo '<script src="assets/js/peta.js"></script>';
}
