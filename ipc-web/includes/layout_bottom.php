  </main>
  <footer class="kaki">&copy; <?= date('Y') ?> IPC. Sistem internal, dibuat oleh Noval Misbakhus beserta Tim NOC.</footer>
</div>

<?php
// Pesan sesudah pindah halaman (flash) tampil sebagai toast.
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$catatan = array_slice(array_reverse(store_baca('catatan')), 0, 20);
// Halaman untuk palet pencarian: [file, label, ikon].
$halaman_palet = [['index.php', 'Dashboard', 'grid']];
foreach ($menu_samping as $grup_menu => $item_menu) {
    foreach ($item_menu as $file_menu => $nama_menu) {
        $halaman_palet[] = [$file_menu, preg_match('/^(Semua|Ringkasan)/', $nama_menu) ? $grup_menu . ' · ' . $nama_menu : $nama_menu,
                            MENU_INFO[$file_menu][0] ?? (IKON_GRUP[$grup_menu] ?? 'grid')];
    }
}
?>
<!-- DETAIL TIKET (diisi app.js dari data tiket di halaman / hasil cari.php) -->
<dialog class="laci" id="detail" aria-labelledby="d-no">
  <div class="laci-kepala">
    <div><span class="d-jenis" id="d-jenis">Tiket</span><h2 id="d-no">-</h2><span id="d-pill"></span></div>
    <button class="ikon-tombol" type="button" data-tutup aria-label="Tutup detail"><?= ikon('cancel') ?></button>
  </div>
  <div class="laci-isi">
    <dl class="info-grid" id="d-info"></dl>
    <?php if (bisa_input()): ?><section><h3>Ubah status cepat</h3><div class="status-cepat" id="d-status" role="group" aria-label="Ubah status"></div></section><?php endif; ?>
    <section><h3>Keterangan</h3><p id="d-ket"></p></section>
    <section id="d-aksi-bagian"><h3>Action taken</h3><div id="d-aksi"></div></section>
    <section id="d-riwayat-bagian"><h3>Riwayat</h3><ol class="garis-waktu" id="d-riwayat"></ol></section>
  </div>
  <div class="laci-kaki">
    <button class="tombol abu" type="button" id="d-salin"><?= ikon('copy') ?>Salin ringkasan</button>
    <a class="tombol abu" id="d-peta" href="map_vsat_toko_ipc.php"><?= ikon('pin') ?>Peta</a>
    <?php if (bisa_input()): ?><a class="tombol" id="d-ubah" href="#"><?= ikon('edit') ?>Ubah lengkap</a><?php endif; ?>
  </div>
</dialog>

<!-- PENCARIAN GLOBAL (Ctrl+K) -->
<dialog class="palet" id="palet" aria-label="Pencarian global">
  <div class="palet-input"><?= ikon('search') ?><input id="palet-q" type="text" autocomplete="off" placeholder="Cari nomor tiket, kode toko, cabang, atau halaman" role="combobox" aria-controls="palet-hasil" aria-expanded="true"><kbd>Esc</kbd></div>
  <div class="palet-hasil" id="palet-hasil" role="listbox"></div>
  <div class="palet-kaki"><span><kbd>&uarr;</kbd><kbd>&darr;</kbd>pilih</span><span><kbd>Enter</kbd>buka</span><span><kbd>Esc</kbd>tutup</span></div>
</dialog>

<!-- NOTIFIKASI: catatan serah terima antar shift -->
<div popover id="notif" class="notif" aria-labelledby="notif-judul">
  <div class="notif-kepala"><div><b id="notif-judul">Catatan serah terima</b><small>Pesan dari shift sebelumnya</small></div><button class="tautan" type="button" id="notif-baca">Tandai dibaca</button></div>
  <ul class="catatan-daftar" id="catatan" data-segar>
    <?php foreach ($catatan as $c): ?>
    <li data-w="<?= strtotime($c['waktu']) ?>"<?= $c['user'] === ($_SESSION['username'] ?? '') ? ' data-saya' : '' ?>><span class="avatar"><?= e(inisial($c['nama'])) ?></span><div><b><?= e($c['nama']) ?></b><time datetime="<?= e($c['waktu']) ?>"><?= e(waktu_hari($c['waktu'])) ?></time><p><?= e($c['teks']) ?></p></div><?php if (boleh_hapus_catatan($c)): ?><button class="ikon-tombol merah" type="button" data-hapus-catatan="<?= e($c['id']) ?>" aria-label="Hapus catatan dari <?= e($c['nama']) ?>" title="Hapus"><?= ikon('trash') ?></button><?php endif; ?></li>
    <?php endforeach; ?>
    <?php if (!$catatan): ?><li><p>Belum ada catatan dari shift sebelumnya.</p></li><?php endif; ?>
  </ul>
  <?php if (bisa_input()): ?>
  <form class="catatan-tulis" id="catatan-form" method="post" action="catatan.php" novalidate>
    <?= csrf_field() ?><input type="hidden" name="kembali" value=""><input type="hidden" name="hapus" value="">
    <textarea id="catatan-isi" name="teks" maxlength="1000" aria-label="Catatan untuk shift berikutnya" placeholder="Tulis catatan untuk shift berikutnya"></textarea>
    <div><span class="galat" id="catatan-galat" role="alert"></span><button class="tombol kecil" type="submit"><?= ikon('send') ?>Kirim</button></div>
  </form>
  <?php endif; ?>
</div>

<!-- KONFIRMASI (ubah status, hapus) -->
<dialog class="konfirmasi" id="konfirmasi" aria-labelledby="k-judul" aria-describedby="k-isi">
  <form method="dialog">
    <span class="konfirmasi-ikon"><svg class="ikon" aria-hidden="true"><use id="k-ikon" href="#alert"/></svg></span>
    <h2 id="k-judul">Ubah status tiket?</h2>
    <p id="k-isi"></p>
    <div class="konfirmasi-ubah" id="k-ubah"></div>
    <div class="konfirmasi-aksi"><button class="tombol abu" value="batal" autofocus>Batal</button><button class="tombol" value="ya" id="k-ya">Ya, ubah</button></div>
  </form>
</dialog>

<div id="toast-wadah" aria-live="polite"<?= $flash ? ' data-flash="' . e(json_aman($flash)) . '"' : '' ?>></div>

<?php if (bisa_kelola()): ?>
<form id="form-hapus" method="post" action="hapus.php" hidden><?= csrf_field() ?><input type="hidden" name="t"><input type="hidden" name="id"><input type="hidden" name="kembali"></form>
<?php endif; ?>
<?php if (bisa_input()): ?>
<form id="form-status" method="post" hidden><?= csrf_field() ?><span data-isian></span></form>
<?php endif; ?>

<script type="application/json" id="data-app"><?= json_aman(['saya' => $_SESSION['nama'] ?? '', 'input' => bisa_input(), 'kelola' => bisa_kelola(), 'diam' => batas_diam(), 'halaman' => $halaman_palet]) ?></script>
<script src="assets/js/app.js"></script>
<?php foreach ($skrip ?? [] as $s): ?><script src="assets/js/<?= $s ?>"></script>
<?php endforeach; ?>
</body>
</html>
