<?php
// Keluar. ?diam=1 dikirim app.js sesudah web tidak digunakan BATAS_DIAM detik (logout otomatis).
// Sesi yang sudah habis di server diakhiri sudah_login() sendiri (pengumuman "diam").
require_once __DIR__ . '/includes/auth.php';
if (sudah_login()) keluar(isset($_GET['diam']) ? 'diam' : 'manual');
header('Location: login.php');
exit;
