<?php
session_start();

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

// Akun sementara. Nanti diganti dengan tabel user dari database.
$AKUN = [
    'Noval' => ['sandi' => 'noval123', 'nama' => 'Noval Misbakhus Sururi', 'role' => 'Admin', 'foto' => 'noval.jpg'],
    'Fadhil' => ['sandi' => 'fadhil123', 'nama' => 'Fadhil Ramdhani',      'role' => 'audit'],
    'Imam'  => ['sandi' => 'imam123',  'nama' => 'Imam Romdhoni',   'role' => 'User'],
    'Amar' => ['sandi' => 'amar123', 'nama' => 'Amar Habib Ramadhani',  'role' => 'User'],
    'Affan' => ['sandi' => 'affan123', 'nama' => 'Affan Maruf',  'role' => 'User'],
];

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
