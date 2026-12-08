<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/log.php';

// Sesi yang diam lebih dari batas_diam() detik diakhiri di sini, jadi berlaku untuk semua halaman dan fetch.
// Setiap permintaan (termasuk auto refresh dan sesi.php dari app.js saat pengguna aktif) memperbarui waktu aktif.
function sudah_login() {
    if (empty($_SESSION['login'])) return false;
    if (batas_diam() && time() - ($_SESSION['aktif'] ?? time()) > batas_diam()) { keluar('diam'); return false; }
    $_SESSION['aktif'] = time();
    return true;
}

// Catat ke log lalu akhiri sesi login. $sebab (manual, diam) dibaca login.php untuk pengumuman "sesi berakhir".
function keluar($sebab) {
    $diam = $sebab === 'diam';
    catat_log($diam ? 'Logout otomatis' : 'Logout', $diam ? 'Web tidak digunakan ' . intdiv(BATAS_DIAM, 60) . ' menit' : '');
    $_SESSION = ['keluar' => $sebab];
    session_regenerate_id(true);
}

function wajib_login() {
    if (!sudah_login()) { header('Location: login.php'); exit; }
    // Catat login satu kali per sesi.
    if (empty($_SESSION['log_masuk'])) {
        $_SESSION['log_masuk'] = 1;
        catat_log('Login');
    }
}

/*
 * HAK AKSES (role di config.php harus salah satu: admin, noc, audit, monitor; besar kecil huruf bebas)
 *   admin   : semuanya, termasuk hapus, kelola toko, dan lihat log aktivitas
 *   noc     : input dan ubah CCR dan CO saja
 *   audit   : hanya melihat
 *   monitor : hanya melihat, tanpa logout otomatis (layar monitor NOC, keluar manual)
 * Role lain yang tidak dikenal diperlakukan seperti audit (hanya melihat).
 */
function role() { return strtolower($_SESSION['role'] ?? ''); }
function bisa_input()  { return in_array(role(), ['admin', 'noc'], true); }
function bisa_kelola() { return role() === 'admin'; }
function batas_diam()  { return role() === 'monitor' ? 0 : BATAS_DIAM; }   // 0 = tidak pernah logout otomatis
// Catatan serah terima boleh dihapus penulisnya sendiri atau admin.
function boleh_hapus_catatan(array $c) { return bisa_kelola() || (bisa_input() && ($c['user'] ?? '') === ($_SESSION['username'] ?? '')); }

function csrf_token() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_cek() {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

// Pesan sesudah pindah halaman, tampil sebagai toast. $jenis: ok, info, salah.
function flash($pesan, $jenis = 'ok', $judul = '') {
    $_SESSION['flash'] = [$jenis, $pesan, $judul !== '' ? $judul : ($jenis === 'salah' ? 'Gagal' : 'Berhasil')];
}

// Hanya menerima nama file PHP di folder ini, boleh dengan query sederhana (saringan tabel),
// supaya tidak bisa dipakai untuk lompat ke alamat lain.
function halaman_aman($nama, $default = 'index.php') {
    return preg_match('/^[a-z0-9_]+\.php(\?[\w\-.=&%+]*)?$/D', (string)$nama) ? $nama : $default;
}
