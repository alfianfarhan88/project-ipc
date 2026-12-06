<?php
// File bantu pratinjau sementara: menampilkan halaman aplikasi pada lebar desktop.
$u = $_GET['u'] ?? 'index.php';
$u = preg_replace('/[^a-zA-Z0-9_.?=&%\-]/', '', $u);
?><!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Pratinjau</title>
<style>html,body{margin:0;background:#888}iframe{display:block;width:1440px;height:1000px;border:0;background:#fff}</style>
</head>
<body><iframe id="pv" src="<?= htmlspecialchars($u, ENT_QUOTES) ?>"></iframe></body>
</html>
