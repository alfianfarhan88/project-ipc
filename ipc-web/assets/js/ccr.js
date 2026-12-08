// Form CCR (input dan ubah): ketik kode toko -> nama toko, cabang, SNMP, dan IP LAN terisi dari DB Map VSAT (toko_cari.php).
(function () {
  var kode = $('#kode');
  if (!kode) return;
  var info = kode.closest('section').querySelector('.bantuan'), awal = info.textContent;
  var isian = ['nama_toko', 'cabang', 'snmp', 'ip_lan'].map(function (id) { return $('#' + id); });
  var terisi = null;   // nilai yang terakhir diisi otomatis; dikosongkan lagi bila kode diganti ke toko yang tidak dikenal
  var tunda, minta = 0;

  function isi(k, t) {
    var v = t && [t.nama, t.cabang, t.snmp, t.ip_lan];
    isian.forEach(function (el, i) { if (v) el.value = v[i]; else if (terisi && el.value === terisi[i]) el.value = ''; });
    terisi = v || null;
    info.textContent = !k ? awal : t ? 'Data toko ' + k + ' terisi dari DB Map VSAT' + (t.snmp || t.ip_lan ? '.' : ', tapi SNMP dan IP LAN-nya belum ada. Isi manual bila perlu.')
                                     : 'Kode ' + k + ' belum ada di DB Map VSAT. Isi data toko secara manual.';
  }

  kode.addEventListener('input', function () {
    var k = kode.value.trim().toUpperCase(), n = ++minta;
    clearTimeout(tunda);
    if (!k) { isi('', null); return; }
    tunda = setTimeout(function () {
      fetch('toko_cari.php?kode=' + encodeURIComponent(k)).then(function (r) { return r.json(); })
        .then(function (d) { if (n === minta) isi(k, d.toko); })   // jawaban lama diabaikan bila kode sudah diketik ulang
        .catch(function () { if (n === minta) info.textContent = 'Data toko gagal dimuat. Isi data toko secara manual.'; });
    }, 250);
  });
})();

// Ketik nama EDP/Teknisi -> nomor telepon terisi dari kontak yang pernah dipakai (<script id="data-kontak">, kontak_edp() di includes/store.php).
(function () {
  var edp = $('#edp'), telp = $('#telepon'), data = $('#data-kontak');
  if (!edp || !telp || !data) return;
  var kontak = JSON.parse(data.textContent), terisi = '';   // terisi = nomor yang terakhir diisi otomatis
  $('#saran_edp').innerHTML = Object.keys(kontak).map(function (n) { return '<option value="' + esc(n) + '">'; }).join('');
  edp.addEventListener('input', function () {
    var no = kontak[edp.value.trim().toUpperCase()];   // nama disimpan kapital
    if (no) { telp.value = terisi = no; }
    else if (terisi && telp.value === terisi) { telp.value = terisi = ''; }   // nama diganti ke yang tidak dikenal: nomor isian otomatis dikosongkan, ketikan manual dibiarkan
  });
})();
