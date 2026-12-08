<?php
session_start();
date_default_timezone_set('Asia/Jakarta');   // semua tanggal dan jam aplikasi WIB, tidak bergantung php.ini server (jam di browser ikut: assets/js/app.js)

define('APP_NAME', 'Monitoring VSAT IPC');

/*
 * KONEKSI DATABASE
 * Isi setelah database dari kantor diberikan, lalu hapus tanda komentar.
 */
// define('DB_HOST', 'localhost');
// define('DB_USER', '');
// define('DB_PASS', '');
// define('DB_NAME', '');
//
// function db() {
//     static $pdo = null;
//     if ($pdo === null) {
//         $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
//             PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
//         ]);
//     }
//     return $pdo;
// }

// Logout otomatis sesudah sekian detik web tidak digunakan (includes/auth.php, assets/js/app.js). Akun Monitor dikecualikan.
define('BATAS_DIAM', 15 * 60);

// Akun sementara. Nanti diganti dengan tabel user dari database.
// role: Admin, NOC, Audit, Monitor (hak akses masing-masing di includes/auth.php). Ditulis seperti ini, tampil apa adanya di menu samping.
$AKUN = [
    'Noval' => ['sandi' => 'noval123', 'nama' => 'Noval Misbakhus Sururi', 'role' => 'Admin', 'foto' => 'noval.jpg'],
    'Fadhil' => ['sandi' => 'fadhil123', 'nama' => 'Fadhil Ramdhani',      'role' => 'Audit'],
    'Imam'  => ['sandi' => 'imam123',  'nama' => 'Imam Romdhoni',   'role' => 'NOC'],
    'Amar' => ['sandi' => 'amar123', 'nama' => 'Amar Habib Ramadhani',  'role' => 'NOC'],
    'Affan' => ['sandi' => 'affan123', 'nama' => 'Affan Maruf',  'role' => 'NOC'],
    'Monitor' => ['sandi' => 'monitor123', 'nama' => 'Layar Monitor NOC', 'role' => 'Monitor'],
];

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
