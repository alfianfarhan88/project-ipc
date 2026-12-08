<?php
$menu_utama = [
    'Web CCR' => [
        'web_ccr.php'            => 'Ringkasan CCR',
        'open_new_ccr.php'       => 'Open New CCR',
        'problem_vsat_open.php'  => 'Problem VSAT Open',
        'problem_vsat_close.php' => 'Problem VSAT Close',
        'report_remote.php'      => 'Report Remote',
    ],
    'Web CO' => [
        'web_co.php'             => 'Ringkasan CO',
        'open_new_co.php'        => 'Open New CO',
        'list_co.php'            => 'List CO',
        'co_vsat_cancel.php'     => 'CO VSAT Cancel',
        'co_vsat_closed.php'     => 'CO VSAT Closed',
    ],
    'Monitor CCR-CO' => [
        'monitor_ccr_co.php'     => 'Ringkasan Monitor',
        'mon_ccr_xpoll.php'      => 'Mon CCR Xpoll',
        'monitor_co.php'         => 'Monitor CO',
    ],
    'Map VSAT Toko IPC' => [
        'map_vsat_toko_ipc.php'  => 'Semua Regional',
        'vsat_regional_1.php'    => 'VSAT Regional I',
        'vsat_regional_2.php'    => 'VSAT Regional II',
        'vsat_regional_3.php'    => 'VSAT Regional III',
        'vsat_regional_4.php'    => 'VSAT Regional IV',
    ],
    'DB Map VSAT IPC' => [
        'db_map_vsat_ipc.php'    => 'Semua Regional',
        'db_vsat_regional_1.php' => 'DB VSAT Regional I',
        'db_vsat_regional_2.php' => 'DB VSAT Regional II',
        'db_vsat_regional_3.php' => 'DB VSAT Regional III',
        'db_vsat_regional_4.php' => 'DB VSAT Regional IV',
    ],
];

// Akun yang hanya melihat (audit, monitor) tidak perlu menu input.
if (function_exists('bisa_input') && !bisa_input()) {
    unset($menu_utama['Web CCR']['open_new_ccr.php'], $menu_utama['Web CO']['open_new_co.php']);
}
// Log aktivitas hanya untuk admin.
if (function_exists('bisa_kelola') && bisa_kelola()) {
    $menu_utama['Admin'] = [
        'log_aktivitas.php' => 'Log Aktivitas',
        'tes_db.php'        => 'Tes Database',
    ];
}
return $menu_utama;
