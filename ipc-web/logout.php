<?php
require_once __DIR__ . '/includes/auth.php';
if (sudah_login()) { catat_log('Logout'); }
$_SESSION = [];
session_destroy();
header('Location: login.php');
exit;
