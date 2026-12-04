<?php
/* Log aktivitas: disimpan di data/log.json (2000 catatan terakhir). */

function catat_log($aksi, $detail = '') {
    $file = __DIR__ . '/../data/log.json';
    if (!is_dir(dirname($file))) { @mkdir(dirname($file), 0777, true); }
    $fp = @fopen($file, 'c+');
    if (!$fp) return;
    flock($fp, LOCK_EX);
    $isi = json_decode((string)stream_get_contents($fp), true);
    if (!is_array($isi)) $isi = [];
    $isi[] = [
        'waktu'  => date('Y-m-d H:i:s'),
        'user'   => $_SESSION['username'] ?? '-',
        'nama'   => $_SESSION['nama'] ?? '',
        'role'   => $_SESSION['role'] ?? '-',
        'aksi'   => $aksi,
        'detail' => $detail,
        'ip'     => $_SERVER['REMOTE_ADDR'] ?? '',
    ];
    if (count($isi) > 2000) $isi = array_slice($isi, -2000);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($isi, JSON_UNESCAPED_UNICODE));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

function baca_log() {
    $file = __DIR__ . '/../data/log.json';
    $isi = is_file($file) ? json_decode((string)file_get_contents($file), true) : [];
    return is_array($isi) ? $isi : [];
}
