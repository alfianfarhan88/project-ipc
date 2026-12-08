<?php
/*
 * Ubah tiket (CCR/CO) dan tambah/ubah data toko.
 * GET: t = tiket|toko, id (kosong + t=toko = tambah toko, reg = regional awal), kembali = halaman asal (halaman_aman).
 * Ubah status cepat dari laci detail juga dikirim ke sini (form #form-status di layout_bottom.php).
 */
require_once __DIR__ . '/includes/auth.php';
wajib_login();
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/komponen.php';

$t = $_GET['t'] ?? '';
$id = $_GET['id'] ?? '';
$kembali = halaman_aman($_GET['kembali'] ?? '');
$tambah = ($t === 'toko' && $id === '');

function pergi($pesan, $kembali, $jenis = 'salah', $judul_toast = '') { flash($pesan, $jenis, $judul_toast); header('Location: ' . $kembali); exit; }

if ($t === 'tiket') {
    if (!bisa_input()) pergi('Akun ini tidak boleh mengubah data.', $kembali);
    $rec = cari_data('tiket', $id);
    if (!$rec) pergi('Data tidak ditemukan.', $kembali);
    $fields = field_tiket($rec['jenis'], true);
    $judul = 'Ubah ' . $rec['no'];
    $nama = 'tiket';
} elseif ($t === 'toko') {
    if (!bisa_kelola()) pergi('Hanya admin yang bisa mengelola data toko.', $kembali);
    $fields = field_toko();
    if (!$tambah) {
        $rec = cari_data('toko', $id);
        if (!$rec) pergi('Data tidak ditemukan.', $kembali);
        $rec = toko_lengkapi($rec);
        $judul = 'Ubah Toko ' . $rec['kode'];
    } else {
        $rec = ['id' => '', 'regional' => max(1, min(4, (int)($_GET['reg'] ?? 1))), 'kode' => '', 'nama' => '', 'cabang' => '', 'status' => 'Up', 'latency' => '0 ms',
                'snmp' => '', 'ip_lan' => ''];
        $judul = 'Tambah Toko';
    }
    $nama = 'toko';
} else {
    pergi('Halaman tidak dikenal.', $kembali);
}

$galat = '';
$nilai = $rec;
if ($nama === 'toko') {
    $nilai['latency'] = (int)$rec['latency'];
    $nilai['koordinat'] = isset($rec['lat'], $rec['lng']) ? $rec['lat'] . ', ' . $rec['lng'] : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        $galat = 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        $in = ambil_input($fields, $galat);
        $nilai = $in + $nilai;
        if ($galat === '' && $nama === 'toko') {
            foreach (store_baca('toko') as $x) {
                if ($x['kode'] === $in['kode'] && $x['id'] !== $rec['id']) { $galat = 'Kode toko ' . $in['kode'] . ' sudah dipakai toko lain.'; break; }
            }
        }
        if ($galat === '') {
            $lama = $rec;
            $rec = $in + $rec;
            if ($nama === 'tiket') {
                $status_lama = $lama['status'];
                $status_baru = $rec['status'];
                $label = array_column($fields, 0, 1);
                $beda = [];
                foreach ($in as $k => $v) {
                    if ((string)($lama[$k] ?? '') !== (string)$v) $beda[] = $label[$k];
                }
                if (!$beda) pergi('Data tiket masih sama, tidak ada yang disimpan.', $kembali, 'info', 'Tidak ada perubahan');

                // Nama pengubah dan penutup tiket terisi otomatis dari akun yang login.
                if (!berjalan($rec)) {
                    if (empty($rec['selesai'])) $rec['selesai'] = date('Y-m-d');
                    if ($status_lama !== $status_baru || empty($rec['ditutup_oleh'])) $rec['ditutup_oleh'] = $_SESSION['nama'] ?? '';
                } else {
                    $rec['selesai'] = '';
                    $rec['ditutup_oleh'] = '';
                }
                riwayat_tambah($rec, $status_lama !== $status_baru ? 'Status: ' . $status_lama . ' -> ' . $status_baru : 'Data diubah: ' . implode(', ', $beda));
            } else {
                $rec['latency'] = (int)$rec['latency'] . ' ms';
                $rec['regional'] = region_cabang($rec['cabang']);
                [$rec['lat'], $rec['lng']] = parse_koordinat($in['koordinat']);
                unset($rec['koordinat']);
                if ($rec['id'] === '') $rec['id'] = baru_id();
                // Mulai down dicatat saat status berubah ke Down (untuk "lama down" di dashboard dan map).
                if ($rec['status'] !== 'Down') unset($rec['down_sejak']);
                elseif ($lama['status'] !== 'Down' || empty($rec['down_sejak'])) $rec['down_sejak'] = date('Y-m-d H:i:s');
            }
            if (simpan_data($nama, $rec)) {
                if ($nama === 'tiket') {
                    $peristiwa = ['Resolved' => 'Close', 'Close' => 'Close', 'Cancel' => 'Cancel', 'Waiting Approval' => 'Waiting Approval'];
                    if ($status_lama !== $status_baru) {
                        $aksi_log = ($peristiwa[$status_baru] ?? 'Ubah status') . ' ' . $rec['jenis'];
                        $detail = $rec['no'] . ', ' . $status_lama . ' -> ' . $status_baru;
                    } else {
                        $aksi_log = 'Ubah ' . $rec['jenis'];
                        $detail = $rec['no'];
                    }
                    catat_log($aksi_log, $detail . ', oleh ' . ($_SESSION['nama'] ?? ''));
                    if ($status_lama !== $status_baru) pergi('Tiket ' . $rec['no'] . ' sekarang ' . $status_baru . '.', $kembali, 'ok', 'Status diubah');
                    pergi('Tiket ' . $rec['no'] . ' sudah diperbarui.', $kembali, 'ok', 'Data tersimpan');
                }
                catat_log($tambah ? 'Tambah toko' : 'Ubah toko', $rec['kode'] . ' ' . $rec['nama']);
                pergi($tambah ? 'Toko ' . $rec['kode'] . ' ditambahkan.' : 'Toko ' . $rec['kode'] . ' sudah diperbarui.', $kembali, 'ok', 'Data tersimpan');
            }
            $galat = 'Gagal menulis ke folder data. Pastikan folder data bisa ditulis.';
        }
    }
}

/* ---------- tampilan ---------- */
$ccr = $nama === 'tiket' && $rec['jenis'] === 'CCR';
$deskripsi = $ccr ? 'Perbarui data dan status tiket CCR.'
    : ($nama === 'tiket' ? 'Perbarui status dan detail tiket. Kolom Keterangan boleh kosong.' : 'Perbarui data master toko. SNMP dan IP LAN boleh kosong.');
// Menu samping dan tautan kembali mengikuti halaman asal.
$halaman_aktif = strtok($kembali, '?');
$slug_asal = basename($halaman_aktif, '.php');
$judul_asal = $halaman_aktif === 'index.php' ? 'Dashboard' : ($pages[$slug_asal]['judul'] ?? ($halaman_aktif === 'log_aktivitas.php' ? 'Log Aktivitas' : 'halaman sebelumnya'));
$kepala_atas = '<a class="tautan kembali" href="' . e($kembali) . '">' . ikon('kanan') . 'Kembali ke ' . e($judul_asal) . '</a>';
$skrip = $ccr ? ['ubah.js', 'ccr.js'] : ['ubah.js'];

$f = array_column($fields, null, 1);
$bagian = $ccr ? BAGIAN_CCR : ($nama === 'tiket'
    ? [['Lokasi toko', ['cabang', 'kode']], ['Detail change order', ['pic', 'kategori', 'status', 'keterangan']]]
    : [['Data toko', ['kode', 'nama', 'cabang', 'koordinat']], ['Jaringan', ['snmp', 'ip_lan']], ['Status link', ['status', 'latency']]]);

// Isi kartu info di samping form: [label, html].
function info_dl(array $baris) {
    $h = '<dl>';
    foreach ($baris as [$dt, $dd]) $h .= '<dt>' . $dt . '</dt><dd>' . $dd . '</dd>';
    return $h . '</dl>';
}

require __DIR__ . '/includes/layout_top.php';
if ($galat) echo '<div class="pesan-galat" role="alert">' . ikon('alert') . '<span>' . e($galat) . '</span></div>';
?>
<div class="form-tata">
  <div class="tumpuk">
    <form class="panel form-isi muncul" method="post" novalidate id="u-form"<?= $nama === 'tiket' ? ' data-tiket="' . e($rec['no']) . '" data-status="' . e($rec['status']) . '"' : '' ?>>
      <?= csrf_field() ?>
      <?php cetak_bagian($bagian, $f, $nilai); ?>
      <div class="form-aksi">
        <?php if (!$tambah && bisa_kelola()): ?>
        <button class="tombol abu bahaya" type="button"<?= $nama === 'tiket'
            ? hapus_attr('tiket', $rec['id'], 'Hapus tiket ' . $rec['jenis'] . '?', ringkas_tiket($rec))
            : hapus_attr('toko', $rec['id'], 'Hapus data toko?', ringkas_toko($rec)) ?> data-kembali="<?= e($kembali) ?>"><?= ikon('trash') ?>Hapus</button>
        <?php endif; ?>
        <a class="tombol abu" href="<?= e($kembali) ?>">Batal</a>
        <button class="tombol" type="submit"><?= ikon('resolved') ?>Simpan</button>
      </div>
    </form>
    <?php if ($ccr): $aksi = $rec['aksi'] ?? []; $fa = array_column(field_aksi(esc_saran()), null, 1); // Action Taken: tambah/ubah/hapus lewat aksi.php, tombol diatur assets/js/ubah.js ?>
    <div class="panel muncul" id="aksi">
      <div class="panel-kepala"><div class="panel-judul"><?= ikon('resolved') ?><h2>Action taken</h2><span class="jumlah"><?= count($aksi) ?> aksi</span></div></div>
      <div class="gulung"><table class="data"><thead><tr><th>No</th><th>Tanggal</th><th>Jam</th><th>Action taken</th><th>NOC</th><th>Esc</th><th>Aksi</th></tr></thead><tbody>
        <?php foreach ($aksi as $i => $a): ?>
        <tr><td><?= $i + 1 ?></td><td class="mono"><?= e(tgl_id($a['tanggal'], false)) ?></td><td class="mono"><?= e($a['jam']) ?></td><td class="lipat"><?= e($a['aksi']) ?></td><td title="<?= e($a['noc']) ?>"><?= e(nama_depan($a['noc'])) ?></td><td class="lipat"><?= atau_strip($a['esc']) ?></td>
          <td class="aksi"><span class="aksi-grup"><button class="tombol-aksi" type="button" data-ubah-aksi="<?= e(json_aman($a)) ?>"><?= ikon('edit') ?>Ubah</button><button class="tombol-aksi hapus" type="button" data-hapus-aksi="<?= e($a['id']) ?>" aria-label="Hapus action taken nomor <?= $i + 1 ?>" title="Hapus"><?= ikon('trash') ?></button></span></td></tr>
        <?php endforeach; ?>
        <?= $aksi ? '' : baris_kosong(7, 'Aksi yang dilakukan untuk tiket ini akan tercatat di sini.') ?>
      </tbody></table></div>
      <form class="aksi-form" id="aksi-form" method="post" action="aksi.php" novalidate>
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($rec['id']) ?>"><input type="hidden" name="op" value="tambah"><input type="hidden" name="aid" value="">
        <input type="hidden" name="kembali" value="<?= e('ubah.php?t=tiket&id=' . urlencode($rec['id']) . '&kembali=' . urlencode($kembali)) ?>">
        <div class="aksi-isian"><?php cetak_field($fa['a_tanggal'], date('Y-m-d')); cetak_field($fa['a_jam'], date('H:i')); cetak_field($fa['a_aksi']); cetak_field($fa['a_esc']); ?></div>
        <div class="form-aksi"><button class="tombol abu" type="button" id="aksi-batal" hidden>Batal ubah</button><button class="tombol" type="submit"><?= ikon('plus') ?><span id="aksi-tombol">Tambah aksi</span></button></div>
      </form>
    </div>
    <?php endif; ?>
    <?php if ($nama === 'tiket' && !$ccr): $riwayat = $rec['riwayat'] ?? []; // CCR tidak menampilkan riwayat (diganti Action taken); riwayat tetap dicatat untuk Excel dan "Terakhir diubah" ?>
    <div class="panel muncul">
      <div class="panel-kepala"><div class="panel-judul"><?= ikon('clock') ?><h2>Riwayat tiket</h2><span class="jumlah"><?= count($riwayat) ?> catatan</span></div></div>
      <div class="gulung"><table class="data"><thead><tr><th>Waktu</th><th>Oleh</th><th>Kegiatan</th></tr></thead><tbody>
        <?php foreach (array_reverse($riwayat) as $x): ?>
        <tr><td class="mono"><?= e(tgl_id($x['waktu'])) ?></td><td><?= e($x['oleh']) ?></td><td><?= e(str_replace(' -> ', ' → ', $x['aksi'])) ?></td></tr>
        <?php endforeach; ?>
        <?= $riwayat ? '' : baris_kosong(3, 'Perubahan tiket akan tercatat di sini.') ?>
      </tbody></table></div>
    </div>
    <?php endif; ?>
  </div>
  <aside class="panel form-info muncul" style="--i:1">
    <?php if ($nama === 'tiket'):
        $riw = $rec['riwayat'] ?? [];
        $akhir = end($riw);
        $regional = ['Regional', REGIONAL[region_cabang($rec['cabang'])] ?? '-'];
        $noc = e($rec['noc'] ?? ($rec['oleh'] ?? '-'));
        $info = $ccr
            ? [['Status', pill($rec['status'])], ['Toko', kode($rec['kode']) . ' ' . e($rec['nama_toko'])], ['Cabang', cabang_html($rec['cabang'])], $regional,
               ['Problem', '<b>' . e($rec['problem']) . '</b>'], ['No. CO', atau_strip($rec['no_co'], 'mono')], ['Escalation', atau_strip($rec['escalation'] ?? '')], ['NOC', $noc], ['Dibuka', e(tiket_dibuka($rec))]]
            : [['Status', pill($rec['status'])], ['Kategori', kat_html($rec['kategori'])], ['Cabang', cabang_html($rec['cabang'])], $regional,
               ['Kode toko', kode($rec['kode'])], ['PIC', e($rec['pic'])], ['Dibuat oleh', $noc], ['Dibuka', e(tgl_id($riw[0]['waktu'] ?? $rec['tanggal'], isset($riw[0])))]];
        $info[] = ['Durasi', umur_html($rec)];
        $info[] = ['Terakhir diubah', count($riw) > 1 ? e(nama_depan($akhir['oleh']) . ', ' . tgl_id($akhir['waktu'])) : 'Belum pernah'];
        if (!berjalan($rec)) {
            $info[] = ['Ditutup oleh', e($rec['ditutup_oleh'] ?: '-')];
            $info[] = ['Tanggal selesai', e(tgl_id($rec['selesai'], false))];
        }
        $info[] = ['Diubah oleh', orang($nama_pengguna, $foto)]; ?>
    <span class="info-label">Tiket <?= $rec['jenis'] ?></span>
    <b class="no-tiket"><?= e($rec['no']) ?></b>
    <?= info_dl($info) ?>
    <p class="bantuan">Nama pengubah dan penutup tiket terisi otomatis dari akun yang login.</p>
    <div class="u-aksi"><button class="tombol abu kecil" type="button" data-salin="<?= e($rec['no']) ?>"><?= ikon('copy') ?>Salin ringkasan</button></div>
    <?php elseif ($tambah): ?>
    <span class="info-label">Toko baru</span>
    <b class="no-tiket">&ndash;</b>
    <p class="bantuan">Regional terisi otomatis dari cabang yang dipilih. Koordinat dipakai untuk titik toko di map.</p>
    <?php else:
        $down = $rec['status'] === 'Down';
        $m = toko_down_menit($rec);
        $ms = (int)$rec['latency'];
        $jalan = count(array_filter(store_baca('tiket'), function ($x) use ($rec) { return berjalan($x) && $x['cabang'] === ($rec['cabang'] ?? ''); }));
        $peta = 'map_vsat_toko_ipc.php?kode=' . urlencode($rec['kode']); ?>
    <span class="info-label">Toko VSAT</span>
    <b class="no-tiket"><?= e($rec['kode']) ?></b>
    <?= info_dl([['Nama', e($rec['nama'])], ['Cabang', e(cabang_label($rec['cabang'] ?? ''))], ['Regional', REGIONAL[toko_regional_dari($rec)] ?? '-'],
                 ['SNMP', atau_strip($rec['snmp'] ?? '', 'mono')], ['IP LAN', atau_strip($rec['ip_lan'] ?? '', 'mono')], ['Status link', pill($rec['status'])], ['Lama down', $down && $m !== null ? lama_teks($m) : '&ndash;'],
                 ['Latency', $down ? '&ndash;' : '<span' . ($ms > 800 ? ' class="lat-tinggi"' : '') . '>' . $ms . ' ms</span>'],
                 ['Koordinat', '<a class="koor" href="' . e($peta) . '">' . e($rec['lat'] . ', ' . $rec['lng']) . '</a>'], ['Tiket berjalan di cabang', angka($jalan)]]) ?>
    <div class="u-aksi"><a class="tombol abu kecil" href="<?= e($peta) ?>"><?= ikon('pin') ?>Lihat di map</a></div>
    <?php endif; ?>
  </aside>
</div>
<?php
if ($nama === 'tiket') data_json('data-tiket', [tiket_json($rec)]);
if ($ccr) data_json('data-kontak', kontak_edp());   // isi otomatis nomor EDP/Teknisi (assets/js/ccr.js)
require __DIR__ . '/includes/layout_bottom.php';
