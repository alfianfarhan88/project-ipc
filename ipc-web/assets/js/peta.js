// Peta toko: klik baris tabel, klik titik, atau ketik di kolom cari, peta langsung menuju toko itu.
document.addEventListener('DOMContentLoaded', function () {
  var kanvas = document.getElementById('peta');
  if (!kanvas) return;

  var toko = window.TOKO || [];
  var kunci = window.GMAPS_KEY || '';
  var baris = Array.prototype.slice.call(document.querySelectorAll('table.data tbody tr[data-i]'));
  var fokus = function () {};

  function tandai(i) {
    baris.forEach(function (b) {
      b.classList.toggle('terpilih', Number(b.getAttribute('data-i')) === i);
    });
  }

  // Dengan kunci API: semua toko jadi titik di satu peta.
  function pakaiApi() {
    window.initPeta = function () {
      var peta = new google.maps.Map(kanvas, {
        center: { lat: -2.5, lng: 118 }, zoom: 5, mapTypeControl: false, streetViewControl: false
      });
      var info = new google.maps.InfoWindow();
      var batas = new google.maps.LatLngBounds();
      var tanda = toko.map(function (t, i) {
        var m = new google.maps.Marker({
          position: { lat: t.lat, lng: t.lng }, map: peta, title: t.nama,
          icon: 'https://maps.google.com/mapfiles/ms/icons/' + (t.status === 'Down' ? 'red' : 'green') + '-dot.png'
        });
        m.addListener('click', function () { fokus(i); });
        batas.extend(m.getPosition());
        return m;
      });
      if (toko.length > 1) {
        peta.fitBounds(batas);
      } else if (toko.length === 1) {
        peta.setCenter({ lat: toko[0].lat, lng: toko[0].lng });
        peta.setZoom(14);
      }
      fokus = function (i) {
        var t = toko[i];
        if (!t) return;
        peta.panTo({ lat: t.lat, lng: t.lng });
        peta.setZoom(16);
        var d = document.createElement('div');
        d.textContent = t.kode + ' - ' + t.nama + ' (' + t.status + ')';
        info.setContent(d);
        info.open(peta, tanda[i]);
        tandai(i);
      };
    };
    var s = document.createElement('script');
    s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(kunci) + '&callback=initPeta';
    s.async = true;
    document.head.appendChild(s);
  }

  // Tanpa kunci: peta tanam Google, satu lokasi per klik.
  function pakaiTanam() {
    var f = document.createElement('iframe');
    f.title = 'Peta lokasi toko';
    f.loading = 'lazy';
    f.referrerPolicy = 'no-referrer-when-downgrade';
    kanvas.appendChild(f);
    function buka(t, zoom) {
      f.src = 'https://www.google.com/maps?q=' + t.lat + ',' + t.lng + '&z=' + zoom + '&hl=id&output=embed';
    }
    if (toko.length) {
      buka(toko[0], 9);
    } else {
      f.src = 'https://www.google.com/maps?q=Indonesia&z=4&hl=id&output=embed';
    }
    fokus = function (i) {
      var t = toko[i];
      if (!t) return;
      buka(t, 17);
      tandai(i);
    };
  }

  baris.forEach(function (b) {
    b.classList.add('bisa-klik');
    b.addEventListener('click', function (e) {
      if (e.target.closest('a, button, form')) return;
      fokus(Number(b.getAttribute('data-i')));
    });
  });

  // Ketik di kolom cari: peta menuju toko pertama yang cocok.
  var cari = document.querySelector('input[data-cari]');
  var tunda;
  if (cari) {
    cari.addEventListener('input', function () {
      clearTimeout(tunda);
      tunda = setTimeout(function () {
        var kata = cari.value.trim().toLowerCase();
        if (!kata) return;
        for (var k = 0; k < baris.length; k++) {
          if (baris[k].textContent.toLowerCase().indexOf(kata) > -1) {
            fokus(Number(baris[k].getAttribute('data-i')));
            return;
          }
        }
      }, 400);
    });
  }

  if (kunci) { pakaiApi(); } else { pakaiTanam(); }
});
