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
