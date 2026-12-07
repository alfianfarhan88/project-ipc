<?php
// Isi otomatis form CCR (assets/js/ccr.js): GET kode -> {toko: {nama, cabang, snmp, ip_lan} | null} dari DB Map VSAT.
require_once __DIR__ . '/includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
if (!sudah_login()) { http_response_code(401); exit('{"toko":null}'); }
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/komponen.php';

$t = toko_kode(trim((string)($_GET['kode'] ?? '')));
echo json_aman(['toko' => $t ? ['nama' => $t['nama'], 'cabang' => $t['cabang'] ?? '', 'snmp' => $t['snmp'] ?? '', 'ip_lan' => $t['ip_lan'] ?? ''] : null]);
