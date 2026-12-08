<?php
/*
 * Form input tiket baru (open_new_ccr.php, open_new_co.php; $pages tipe 'form'). Dipanggil render.php dengan $p.
 * Nomor tiket dan NOC diisi server. CO: tanggal dan status awal (Open) juga dari server; CCR: tanggal, jam, dan status dari form.
 */
$ccr = $p['jenis'] === 'CCR';
$galat = '';
$nilai = $ccr ? ['tanggal' => date('Y-m-d'), 'jam' => date('H:i'), 'status' => 'Open'] : [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        $galat = 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif (!bisa_input()) {
        $galat = 'Akun Audit hanya bisa melihat data, tidak bisa menyimpan.';
    } else {
        $nilai = ambil_input($p['field'], $galat);
        if ($galat === '') {
            $rec = $nilai + [
                'id' => baru_id(), 'jenis' => $p['jenis'],
                'tanggal' => date('Y-m-d'), 'selesai' => '', 'status' => 'Open', 'oleh' => $_SESSION['username'] ?? '',
                'noc' => $_SESSION['nama'] ?? '', 'ditutup_oleh' => '', 'riwayat' => [],
            ];
            if (!berjalan($rec)) { $rec['selesai'] = date('Y-m-d'); $rec['ditutup_oleh'] = $rec['noc']; }   // CCR langsung Close
            riwayat_tambah($rec, 'Tiket dibuat');
            $no = tiket_buat($rec);
            if ($no !== null) {
                catat_log('Buat ' . $p['jenis'], $no . ', ' . cabang_label($rec['cabang']) . ', toko ' . $rec['kode'] . ', oleh ' . $rec['noc']);
                flash('Tiket ' . $p['jenis'] . ' tersimpan dengan nomor ' . $no . '.', 'ok', 'Tersimpan');
                header('Location: ' . $p['sesudah']);
                exit;
            }
            $galat = 'Gagal menulis ke folder data. Pastikan folder data bisa ditulis.';
        }
    }
}

require __DIR__ . '/layout_top.php';

if ($galat !== '') echo '<div class="pesan-galat" role="alert">' . ikon('alert') . '<span>' . e($galat) . '</span></div>';
if (!bisa_input()) {
    if ($galat === '') echo '<div class="pesan-galat" role="alert">' . ikon('alert') . '<span>Akun ' . e($_SESSION['role']) . ' hanya bisa melihat data, tidak bisa menyimpan.</span></div>';
    return;
}
$f = array_column($p['field'], null, 1);   // isian menurut nama
$co = $p['jenis'] === 'CO';
if ($ccr) $skrip = ['ccr.js'];
?>
<div class="form-tata">
  <form class="panel form-isi muncul" method="post">
    <?= csrf_field() ?>
    <?php if ($ccr): cetak_bagian(BAGIAN_CCR, $f, $nilai); else: ?>
    <section>
      <h2><span>1</span>Lokasi toko</h2>
      <div class="dua"><?php cetak_field($f['cabang'], $nilai['cabang'] ?? ''); cetak_field($f['kode'], $nilai['kode'] ?? '', 'T1A9'); ?></div>
    </section>
    <section>
      <h2><span>2</span><?= $co ? 'Detail change order' : 'Detail masalah' ?></h2>
      <div class="tumpuk"><?php cetak_pilihan($f['kategori'], $nilai['kategori'] ?? ''); cetak_field($f['pic'], $nilai['pic'] ?? '', 'Nama PIC di lapangan');
          cetak_field($f['keterangan'], $nilai['keterangan'] ?? '', 'Gejala, hasil cek awal, atau tindakan yang sudah dilakukan'); ?></div>
    </section>
    <?php endif; ?>
    <div class="form-aksi"><a class="tombol abu" href="<?= e($p['sesudah']) ?>">Batal</a><button class="tombol" type="submit"><?= ikon('resolved') ?><?= e($p['tombol']) ?></button></div>
  </form>
  <aside class="panel form-info muncul" style="--i:1">
    <span class="info-label">Nomor tiket berikutnya</span>
    <b class="no-tiket"><?= e(no_berikut($p['jenis'])) ?></b>
    <dl>
      <dt>NOC</dt><dd><?= orang($nama_pengguna, $foto) ?></dd>
      <?php if (!$ccr): ?><dt>Tanggal</dt><dd><?= e(explode(', ', tanggal_id(), 2)[1]) ?></dd><?php endif; ?>
      <dt>Status awal</dt><dd><?= pill('Open') ?></dd>
    </dl>
    <p class="bantuan"><?= $ccr ? 'NOC terisi otomatis dari akun yang login. Tanggal dan jam open bawaannya sekarang, bisa diubah bila laporan masuk lebih awal.'
                                : 'NOC dan tanggal terisi otomatis dari akun yang login.' ?> Nomor bisa bergeser jika ada tiket lain yang tersimpan lebih dulu.</p>
  </aside>
</div>
<?php if ($ccr) data_json('data-kontak', kontak_edp());   // isi otomatis nomor EDP/Teknisi (assets/js/ccr.js) ?>
