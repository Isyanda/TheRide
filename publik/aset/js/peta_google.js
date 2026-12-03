// Peta berbasis Google Maps Platform (dipakai bila konfigurasi/google.php berisi API key).
//   - Maps JavaScript API       : peta & penanda (Advanced Marker)
//   - Routes (Route.computeRoutes): rute motor (TWO_WHEELER) / mobil (DRIVING) dengan lalu lintas real-time.
//     Bila tujuan berupa tempat (place id), Google mengarahkan ke titik masuk tempat itu,
//     jadi rute ke kampus/mal/stasiun otomatis lewat pintu masuk yang benar.
//   - Places API (New)          : saran alamat saat mengetik
//   - Geocoding                 : nama alamat saat titik dipilih dengan klik/geser
// Mode elemen [data-peta]: "pilih" (halaman pesan) dan "rute" (ringkasan pesanan).
(function () {
    'use strict';

    const TJ = (window.TawarJalan = window.TawarJalan || {});
    const WARNA_RUTE = '#12756e';
    const PADDING = () => (window.innerWidth > 720 ? { top: 40, left: 40, right: 40, bottom: 40 } : { top: 30, left: 30, right: 30, bottom: 30 });

    // Dipanggil Google bila API key ditolak (salah, belum aktif, atau domain tidak diizinkan).
    window.gm_authFailure = function () {
        document.querySelectorAll('[data-peta]').forEach(function (el) {
            el.innerHTML = '<div class="peta-galat"><strong>Google Maps menolak API key.</strong>'
                + '<span>Periksa konfigurasi/google.php: key benar, billing aktif, API Maps JavaScript, Routes, Places (New) '
                + 'dan Geocoding sudah diaktifkan, serta http://localhost/* diizinkan.</span></div>';
        });
    };

    if (!window.google || !google.maps || !google.maps.importLibrary) return;

    let lib = null;
    async function muatLibrary() {
        if (lib) return lib;
        const [maps, marker, routes, places, geocoding] = await Promise.all([
            google.maps.importLibrary('maps'),
            google.maps.importLibrary('marker'),
            google.maps.importLibrary('routes'),
            google.maps.importLibrary('places'),
            google.maps.importLibrary('geocoding'),
        ]);
        lib = { maps, marker, routes, places, geocoding };
        return lib;
    }

    function buatPeta(el) {
        const pusat = JSON.parse(el.dataset.pusat || '[-7.7829,110.3671]');
        return new lib.maps.Map(el, {
            center: { lat: pusat[0], lng: pusat[1] },
            zoom: 14,
            mapId: window.TJ_MAP_ID || 'DEMO_MAP_ID',
            disableDefaultUI: true,
            zoomControl: true,
            clickableIcons: true,
            gestureHandling: 'greedy',
        });
    }

    function elemenPenanda(kelas, html) {
        const el = document.createElement('div');
        el.className = 'penanda ' + kelas;
        el.innerHTML = html || '';
        el.style.transform = 'translateY(50%)'; // titik tengah penanda tepat di koordinat
        return el;
    }

    function keLatLng(p) {
        if (!p) return null;
        if (typeof p.lat === 'function') return { lat: p.lat(), lng: p.lng() };
        return { lat: p.lat, lng: p.lng };
    }

    /** Hitung rute dengan Routes library. titik: {lokasi:{lat,lng}, placeId?} */
    async function hitungRute(asal, tujuan, mode) {
        const titikRute = (t) => (t.placeId ? new lib.places.Place({ id: t.placeId }) : t.lokasi);
        const { routes } = await lib.routes.Route.computeRoutes({
            origin: titikRute(asal),
            destination: titikRute(tujuan),
            travelMode: mode === 'motor' ? 'TWO_WHEELER' : 'DRIVING',
            routingPreference: 'TRAFFIC_AWARE',
            language: 'id',
            region: 'ID',
            fields: ['path', 'distanceMeters', 'durationMillis', 'legs'],
        });
        const r = routes && routes[0];
        if (!r) throw new Error('Rute tidak ditemukan');
        const path = (r.path || []).map(keLatLng);
        return {
            path: path,
            km: (r.distanceMeters || 0) / 1000,
            menit: Math.max(1, Math.round((r.durationMillis || 0) / 60000)),
            akhir: path.length ? path[path.length - 1] : null,
        };
    }

    /* ======================================================================
       Mode "pilih": halaman pesan penumpang
       ====================================================================== */
    async function modePilih(el) {
        const peta = buatPeta(el);
        const form = document.getElementById('form-pesan');
        const penawar = form.querySelector('[data-penawar]');
        const tombol = document.getElementById('tombol-cari');
        const petunjukEl = document.getElementById('petunjuk-peta');
        const petunjuk = petunjukEl.querySelector('span') || petunjukEl;
        const infoRute = document.getElementById('info-gerbang');
        const opsiLayanan = Array.from(form.querySelectorAll('input[name="layanan"]'));
        const geocoder = new lib.geocoding.Geocoder();

        const titik = { jemput: null, tujuan: null };
        const penanda = { jemput: null, tujuan: null };
        let garisRute = null;
        let sedangDipilih = 'jemput';
        let ruteLayanan = {};      // {motor: rute, mobil: rute}
        let nomorHitung = 0;

        function tandaiAktif(nama) {
            sedangDipilih = nama;
            form.querySelectorAll('.isian-lokasi').forEach(function (w) {
                w.classList.toggle('sedang-dipilih', w.dataset.titik === nama);
            });
            petunjuk.textContent = nama === 'jemput' ? 'Ketik alamat atau klik peta untuk titik jemput.' : 'Ketik alamat atau klik peta untuk tujuan.';
        }

        function isiHidden(nama) {
            const t = titik[nama];
            document.getElementById(nama + '_lat').value = t ? t.lokasi.lat.toFixed(7) : '';
            document.getElementById(nama + '_lng').value = t ? t.lokasi.lng.toFixed(7) : '';
            const pid = document.getElementById(nama + '_place_id');
            if (pid) pid.value = t && t.placeId ? t.placeId : '';
        }

        function pasangPenanda(nama) {
            const t = titik[nama];
            if (!penanda[nama]) {
                penanda[nama] = new lib.marker.AdvancedMarkerElement({
                    map: peta,
                    position: t.lokasi,
                    content: elemenPenanda(nama === 'tujuan' ? 'tujuan' : ''),
                    gmpDraggable: true,
                    title: nama === 'tujuan' ? 'Tujuan' : 'Titik jemput',
                });
                penanda[nama].addListener('dragend', function () {
                    aturTitik(nama, { lokasi: keLatLng(penanda[nama].position) }, true);
                });
            } else {
                penanda[nama].position = t.lokasi;
            }
        }

        async function namaAlamat(lokasi) {
            try {
                const { results } = await geocoder.geocode({ location: lokasi, language: 'id', region: 'ID' });
                return results && results[0] ? results[0].formatted_address.replace(/, Indonesia$/, '') : '';
            } catch (e) {
                return lokasi.lat.toFixed(5) + ', ' + lokasi.lng.toFixed(5);
            }
        }

        async function aturTitik(nama, data, cariNama) {
            titik[nama] = data;
            isiHidden(nama);
            pasangPenanda(nama);
            const input = document.getElementById(nama);
            if (data.label) input.value = data.label;
            else if (cariNama) { input.value = 'Mencari alamat…'; input.value = await namaAlamat(data.lokasi); }
            if (nama === 'jemput' && !titik.tujuan) tandaiAktif('tujuan');
            hitung();
        }

        /* ---------- Hitung rute untuk motor & mobil sekaligus ---------- */
        async function hitung() {
            if (!titik.jemput || !titik.tujuan) return;
            const nomor = ++nomorHitung;
            petunjuk.textContent = 'Menghitung rute terbaik dari Google Maps…';
            const hasil = await Promise.all(opsiLayanan.map(function (o) {
                return hitungRute(titik.jemput, titik.tujuan, o.value).catch(function () { return null; });
            }));
            if (nomor !== nomorHitung) return;
            ruteLayanan = {};
            opsiLayanan.forEach(function (o, i) { if (hasil[i]) ruteLayanan[o.value] = hasil[i]; });
            if (!Object.keys(ruteLayanan).length) {
                petunjuk.textContent = 'Rute tidak ditemukan. Coba geser titik ke jalan terdekat.';
                tombol.disabled = true;
                return;
            }
            petunjuk.textContent = 'Geser penanda untuk menyesuaikan titik.';
            tampilkan();
        }

        function layananAktif() {
            return opsiLayanan.find(function (o) { return o.checked; }) || opsiLayanan[0];
        }

        function hargaUntuk(opsi, km) {
            const tarif = parseInt(opsi.dataset.tarif || '5000', 10);
            const minimum = parseInt(opsi.dataset.minimum || '10000', 10);
            return Math.max(minimum, TJ.bulatkan(km * tarif));
        }

        function tampilkan() {
            const opsi = layananAktif();
            const nama = opsi ? opsi.closest('label').querySelector('strong').textContent : '';
            tombol.textContent = 'Cari driver ' + nama.toLowerCase();

            opsiLayanan.forEach(function (o) {
                const r = ruteLayanan[o.value];
                const elHarga = form.querySelector('[data-harga-layanan="' + o.value + '"]');
                if (elHarga && r) elHarga.textContent = TJ.formatRupiah(hargaUntuk(o, r.km));
            });

            const rute = ruteLayanan[opsi.value] || ruteLayanan[Object.keys(ruteLayanan)[0]];
            if (!rute) return;
            document.getElementById('jarak_km').value = rute.km.toFixed(2);
            document.getElementById('teks-jarak').textContent = rute.km.toFixed(1).replace('.', ',') + ' km';
            document.getElementById('teks-waktu').textContent = '± ' + rute.menit + ' menit';

            if (garisRute) garisRute.setMap(null);
            garisRute = new lib.maps.Polyline({ path: rute.path, strokeColor: WARNA_RUTE, strokeOpacity: .9, strokeWeight: 6, map: peta });
            const batas = new google.maps.LatLngBounds();
            rute.path.forEach(function (p) { batas.extend(p); });
            batas.extend(titik.jemput.lokasi);
            batas.extend(titik.tujuan.lokasi);
            peta.fitBounds(batas, PADDING());

            if (infoRute) {
                const teks = titik.tujuan.placeId && titik.tujuan.nama
                    ? 'Rute Google Maps menuju pintu masuk ' + titik.tujuan.nama + '.'
                    : 'Rute Google Maps dengan kondisi lalu lintas saat ini.';
                infoRute.hidden = false;
                infoRute.querySelector('span').textContent = teks;
            }

            const rek = hargaUntuk(opsi, rute.km);
            document.getElementById('teks-rekomendasi').textContent = TJ.formatRupiah(rek);
            if (penawar && penawar.setRekomendasi) penawar.setRekomendasi(rek);
            tombol.disabled = false;
        }

        opsiLayanan.forEach(function (o) { o.addEventListener('change', tampilkan); });

        /* ---------- Klik peta: titik bebas, atau langsung tempat bila klik ikon tempat ---------- */
        peta.addListener('click', async function (ev) {
            const lokasi = keLatLng(ev.latLng);
            if (ev.placeId) {
                ev.stop(); // jangan buka info window bawaan Google
                try {
                    const place = new lib.places.Place({ id: ev.placeId });
                    await place.fetchFields({ fields: ['displayName', 'formattedAddress', 'location'] });
                    aturTitik(sedangDipilih, { lokasi: keLatLng(place.location) || lokasi, placeId: place.id, nama: place.displayName, label: place.displayName }, false);
                    return;
                } catch (e) { /* lanjut sebagai titik biasa */ }
            }
            aturTitik(sedangDipilih, { lokasi: lokasi }, true);
        });

        /* ---------- Saran alamat (Places API New) ---------- */
        form.querySelectorAll('.isian-lokasi').forEach(function (w) {
            const nama = w.dataset.titik;
            const input = w.querySelector('input');
            const daftar = document.createElement('ul');
            daftar.className = 'saran-alamat';
            daftar.setAttribute('role', 'listbox');
            daftar.hidden = true;
            w.appendChild(daftar);
            let token = new lib.places.AutocompleteSessionToken();
            let jeda = null, nomorSaran = 0, pilihanAktif = -1, saranTerakhir = [];

            function tutup() { daftar.hidden = true; pilihanAktif = -1; }

            async function pilih(s) {
                tutup();
                const place = s.placePrediction.toPlace();
                await place.fetchFields({ fields: ['displayName', 'formattedAddress', 'location'] });
                token = new lib.places.AutocompleteSessionToken();
                aturTitik(nama, { lokasi: keLatLng(place.location), placeId: place.id, nama: place.displayName, label: place.displayName }, false);
                peta.panTo(place.location);
            }

            input.addEventListener('focus', function () { tandaiAktif(nama); });
            input.addEventListener('input', function () {
                clearTimeout(jeda);
                const teks = input.value.trim();
                if (teks.length < 3) { tutup(); return; }
                jeda = setTimeout(async function () {
                    const nomor = ++nomorSaran;
                    try {
                        const pusat = peta.getCenter();
                        const { suggestions } = await lib.places.AutocompleteSuggestion.fetchAutocompleteSuggestions({
                            input: teks,
                            sessionToken: token,
                            includedRegionCodes: ['id'],
                            language: 'id',
                            region: 'id',
                            origin: pusat,
                            locationBias: { center: pusat, radius: 30000 },
                        });
                        if (nomor !== nomorSaran) return;
                        saranTerakhir = (suggestions || []).filter(function (s) { return s.placePrediction; }).slice(0, 6);
                        daftar.innerHTML = '';
                        saranTerakhir.forEach(function (s, i) {
                            const p = s.placePrediction;
                            const li = document.createElement('li');
                            li.setAttribute('role', 'option');
                            li.innerHTML = '<strong></strong><span></span>';
                            li.querySelector('strong').textContent = p.mainText ? p.mainText.text : p.text.text;
                            li.querySelector('span').textContent = p.secondaryText ? p.secondaryText.text : '';
                            li.addEventListener('mousedown', function (e) { e.preventDefault(); pilih(saranTerakhir[i]); });
                            daftar.appendChild(li);
                        });
                        daftar.hidden = saranTerakhir.length === 0;
                        pilihanAktif = -1;
                    } catch (e) { tutup(); }
                }, 250);
            });
            input.addEventListener('keydown', function (ev) {
                const item = daftar.querySelectorAll('li');
                if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') {
                    if (daftar.hidden || !item.length) return;
                    ev.preventDefault();
                    pilihanAktif = (pilihanAktif + (ev.key === 'ArrowDown' ? 1 : -1) + item.length) % item.length;
                    item.forEach(function (li, i) { li.classList.toggle('aktif', i === pilihanAktif); });
                } else if (ev.key === 'Enter') {
                    ev.preventDefault();
                    if (!daftar.hidden && saranTerakhir.length) pilih(saranTerakhir[Math.max(0, pilihanAktif)]);
                } else if (ev.key === 'Escape') {
                    tutup();
                }
            });
            input.addEventListener('blur', function () { setTimeout(tutup, 150); });
        });

        /* ---------- Lokasi saya ---------- */
        const tombolLokasi = form.querySelector('[data-lokasi-saya]');
        if (tombolLokasi && navigator.geolocation) {
            tombolLokasi.addEventListener('click', function () {
                petunjuk.textContent = 'Mengambil lokasimu…';
                navigator.geolocation.getCurrentPosition(function (pos) {
                    const lokasi = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                    peta.setCenter(lokasi);
                    peta.setZoom(16);
                    aturTitik('jemput', { lokasi: lokasi }, true);
                }, function () {
                    petunjuk.textContent = 'Lokasi tidak bisa diambil. Izinkan akses lokasi atau klik peta.';
                }, { enableHighAccuracy: true, timeout: 10000 });
            });
        }

        /* ---------- Tukar jemput & tujuan ---------- */
        const tombolTukar = form.querySelector('[data-tukar]');
        if (tombolTukar) {
            tombolTukar.addEventListener('click', function () {
                if (!titik.jemput || !titik.tujuan) return;
                const a = titik.jemput;
                titik.jemput = titik.tujuan;
                titik.tujuan = a;
                const ja = document.getElementById('jemput'), tb = document.getElementById('tujuan');
                const teks = ja.value; ja.value = tb.value; tb.value = teks;
                ['jemput', 'tujuan'].forEach(function (n) { isiHidden(n); pasangPenanda(n); });
                hitung();
            });
        }

        form.addEventListener('submit', function (ev) {
            if (!titik.jemput || !titik.tujuan) {
                ev.preventDefault();
                petunjuk.textContent = 'Tentukan titik jemput dan tujuan dulu.';
            }
        });

        tandaiAktif('jemput');

        // Peta langsung ke kota pengguna (GPS terakhir / perkiraan IP) sebelum GPS didapat.
        let sudahDiarahkan = false;
        if (el.dataset.pusatPasti !== '1' && TJ.perkiraanLokasi) {
            TJ.perkiraanLokasi().then(function (h) {
                if (h && !sudahDiarahkan && !titik.jemput) { peta.setCenter({ lat: h.ll[0], lng: h.ll[1] }); peta.setZoom(h.zoom); }
            });
        }

        // Titik biru "lokasi saya" + titik jemput otomatis di lokasi pengguna.
        if (navigator.geolocation) {
            let titikSaya = null, sudah = false;
            petunjuk.textContent = 'Mencari lokasimu untuk titik jemput…';
            navigator.geolocation.watchPosition(function (pos) {
                const lokasi = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                TJ.lokasiSaya = [lokasi.lat, lokasi.lng];
                sudahDiarahkan = true;
                try { localStorage.setItem('tj_lokasi_terakhir', JSON.stringify({ ll: TJ.lokasiSaya, waktu: Date.now() })); } catch (e) { /* abaikan */ }
                if (!titikSaya) {
                    const el = document.createElement('div');
                    el.className = 'titik-saya';
                    el.style.transform = 'translateY(50%)';
                    titikSaya = new lib.marker.AdvancedMarkerElement({ map: peta, position: lokasi, content: el, title: 'Lokasimu' });
                } else {
                    titikSaya.position = lokasi;
                }
                if (!sudah) {
                    sudah = true;
                    if (!titik.jemput) { peta.setCenter(lokasi); peta.setZoom(17); aturTitik('jemput', { lokasi: lokasi }, true); }
                }
            }, function (err) {
                if (!sudah && !titik.jemput) petunjuk.textContent = err && err.code === 1
                    ? 'Akses lokasi ditolak. Izinkan lokasi di browser, atau ketik alamat jemput.'
                    : 'Lokasi tidak bisa diambil. Ketik alamat atau klik peta untuk titik jemput.';
            }, { enableHighAccuracy: true, maximumAge: 10000, timeout: 20000 });
        }
        tombol.textContent = 'Cari driver ' + (layananAktif().closest('label').querySelector('strong').textContent || '').toLowerCase();
    }

    /* ======================================================================
       Mode "rute": ringkasan pesanan (halaman tawaran)
       ====================================================================== */
    async function modeRute(el) {
        const peta = buatPeta(el);
        const isi = JSON.parse(el.dataset.isi || '{}');
        if (!isi.jemput || !isi.tujuan) return;
        const a = { lokasi: { lat: isi.jemput[0], lng: isi.jemput[1] }, placeId: isi.jemput_place_id || null };
        const b = { lokasi: { lat: isi.tujuan[0], lng: isi.tujuan[1] }, placeId: isi.tujuan_place_id || null };
        new lib.marker.AdvancedMarkerElement({ map: peta, position: a.lokasi, content: elemenPenanda('') });
        new lib.marker.AdvancedMarkerElement({ map: peta, position: b.lokasi, content: elemenPenanda('tujuan') });
        try {
            const rute = await hitungRute(a, b, isi.layanan || 'mobil');
            new lib.maps.Polyline({ path: rute.path, strokeColor: WARNA_RUTE, strokeWeight: 5, map: peta });
            const batas = new google.maps.LatLngBounds();
            rute.path.forEach(function (p) { batas.extend(p); });
            peta.fitBounds(batas, 24);
        } catch (e) {
            const batas = new google.maps.LatLngBounds();
            batas.extend(a.lokasi); batas.extend(b.lokasi);
            peta.fitBounds(batas, 24);
        }
    }

    muatLibrary().then(function () {
        document.querySelectorAll('[data-peta]').forEach(function (el) {
            const mode = el.dataset.peta;
            if (mode === 'pilih') modePilih(el);
            else if (mode === 'rute') modeRute(el);
        });
    }).catch(function (e) {
        document.querySelectorAll('[data-peta]').forEach(function (el) {
            el.innerHTML = '<div class="peta-galat"><strong>Google Maps gagal dimuat.</strong><span>' + String(e && e.message || e) + '</span></div>';
        });
    });
})();
