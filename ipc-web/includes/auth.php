<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/log.php';

function sudah_login() { return !empty($_SESSION['login']); }

function wajib_login() {
    if (!sudah_login()) { header('Location: login.php'); exit; }
    // Catat login satu kali per sesi.
    if (empty($_SESSION['log_masuk'])) {
        $_SESSION['log_masuk'] = 1;
        catat_log('Login');
    }
}

/*
 * HAK AKSES (role di config.php harus salah satu: admin, user, audit)
 *   admin : semuanya, termasuk hapus, kelola toko, dan lihat log aktivitas
 *   user  : input dan ubah CCR dan CO saja
 *   audit : hanya melihat
 * Role lain yang tidak dikenal diperlakukan seperti audit (hanya melihat).
 */
function role() { return strtolower($_SESSION['role'] ?? ''); }
function bisa_input()  { return in_array(role(), ['admin', 'user'], true); }
function bisa_kelola() { return role() === 'admin'; }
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
