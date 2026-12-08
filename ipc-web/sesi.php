<?php
// Kabar "masih dipakai" dari app.js (logout otomatis): pengguna aktif membaca atau mengetik tanpa pindah halaman.
// sudah_login() memperbarui waktu aktif sesi; 401 bila sesi sudah berakhir.
require_once __DIR__ . '/includes/auth.php';
http_response_code(sudah_login() ? 204 : 401);
