// Inisialisasi peta Leaflet untuk semua elemen [data-peta].
// Mode: "pilih" (penumpang menaruh titik jemput/tujuan), "rute" (tampil rute), "order" (driver melihat order).
(function () {
    'use strict';

    if (typeof L === 'undefined') {
        document.querySelectorAll('[data-peta]').forEach(function (el) {
            el.innerHTML = '<p style="padding:20px">Peta gagal dimuat. Periksa koneksi internet atau file Leaflet di aset/pustaka/leaflet/.</p>';
        });
        return;
    }

    const TJ = (window.TawarJalan = window.TawarJalan || {});
    const UBIN = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
    const ATRIBUSI = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';
    const KECEPATAN_RATA_KMJ = 24;

    /* ---------- Perkiraan lokasi awal (seperti aplikasi ojol): peta langsung ke kota pengguna ---------- */
    const KUNCI_LOKASI = 'tj_lokasi_terakhir';

    function simpanLokasiTerakhir(ll) {
        try { localStorage.setItem(KUNCI_LOKASI, JSON.stringify({ ll: ll, waktu: Date.now() })); } catch (e) { /* abaikan */ }
    }

    /** Lokasi GPS terakhir (≤ 7 hari) kalau ada; kalau tidak, perkiraan kota dari alamat IP. */
    TJ.perkiraanLokasi = TJ.perkiraanLokasi || function () {
        try {
            const s = JSON.parse(localStorage.getItem(KUNCI_LOKASI) || 'null');
            if (s && Date.now() - s.waktu < 7 * 24 * 3600 * 1000) return Promise.resolve({ ll: s.ll, zoom: 16, sumber: 'terakhir' });
        } catch (e) { /* abaikan */ }
        try {
            const ip = JSON.parse(sessionStorage.getItem('tj_lokasi_ip2') || 'null');
            if (ip) return Promise.resolve(ip);
        } catch (e) { /* abaikan */ }
        const layanan = [
            ['https://ipwho.is/', function (j) { return j.success !== false && [j.latitude, j.longitude, j.city]; }],
            ['https://ipapi.co/json/', function (j) { return [j.latitude, j.longitude, j.city]; }],
            ['https://get.geojs.io/v1/ip/geo.json', function (j) { return [parseFloat(j.latitude), parseFloat(j.longitude), j.city]; }],
        ];
        const tanya = layanan.map(function (l) {
            const c = new AbortController();
            setTimeout(function () { c.abort(); }, 4000);
            return fetch(l[0], { signal: c.signal }).then(function (r) { return r.json(); }).then(function (j) {
                const h = l[1](j);
                if (!h || !isFinite(h[0]) || !isFinite(h[1]) || !h[2]) throw new Error('kosong'); // tanpa kota = cuma tingkat negara
                const hasil = { ll: [h[0], h[1]], zoom: 13, sumber: 'ip', kota: h[2] || '' };
                try { sessionStorage.setItem('tj_lokasi_ip2', JSON.stringify(hasil)); } catch (e) { /* abaikan */ }
                return hasil;
            });
        });
        return Promise.any(tanya).catch(function () { return null; });
    };

    /** Arahkan peta ke perkiraan lokasi pengguna, kecuali peta sudah diarahkan oleh GPS/pilihan pengguna. */
    function arahkanAwal(peta, el) {
        if (el.dataset.pusatPasti === '1') return;
        TJ.perkiraanLokasi().then(function (h) {
            if (!h || peta._sudahDiarahkan) return;
            peta.setView(h.ll, Math.max(h.zoom || 13, 13));
        });
    }

    function buatPeta(el) {
        const pusat = JSON.parse(el.dataset.pusat || '[-7.7829,110.3671]');
        const peta = L.map(el, { zoomControl: false, minZoom: 10 }).setView(pusat, 14);
        L.control.zoom({ position: 'bottomright' }).addTo(peta);
        if (TJ.tombolLokasiku) TJ.tombolLokasiku(peta);
        if (TJ.lapisDasar) TJ.lapisDasar(peta);
        else L.tileLayer(UBIN, { attribution: ATRIBUSI, maxZoom: 19, detectRetina: true }).addTo(peta);
        el._peta = peta; // memudahkan pengujian/debug dari console
        return peta;
    }

    function ikon(kelas, html) {
        return L.divIcon({ className: '', html: '<div class="penanda ' + kelas + '">' + (html || '') + '</div>', iconSize: null });
    }

    function haversineKm(a, b) {
        const R = 6371;
        const rad = function (d) { return d * Math.PI / 180; };
        const dLat = rad(b[0] - a[0]);
        const dLng = rad(b[1] - a[1]);
        const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a[0])) * Math.cos(rad(b[0])) * Math.sin(dLng / 2) ** 2;
        return 2 * R * Math.asin(Math.sqrt(h));
    }

    /** Rute jalan dari OSRM; kalau gagal, garis lurus × 1,3. */
    /** Rute jalan dari OSRM melewati semua titik (jemput, gerbang..., tujuan); kalau gagal, garis lurus × 1,3. */
    async function ambilRute(a, b, singgah) {
        const jalur = [a].concat(singgah || [], [b]);
        try {
            const koor = jalur.map(function (p) { return p[1] + ',' + p[0]; }).join(';');
            const url = 'https://router.project-osrm.org/route/v1/driving/' + koor + '?overview=full&geometries=geojson&continue_straight=false';
            const res = await fetch(url);
            const data = await res.json();
            const r = data.routes && data.routes[0];
            if (!r) throw new Error('tanpa rute');
            return {
                garis: r.geometry.coordinates.map(function (c) { return [c[1], c[0]]; }),
                km: r.distance / 1000,
                menit: Math.max(1, Math.round(r.duration / 60 * 1.4)),
            };
        } catch (e) {
            let km = 0;
            for (let i = 0; i < jalur.length - 1; i++) km += haversineKm(jalur[i], jalur[i + 1]) * 1.3;
            return { garis: jalur, km: km, menit: Math.max(1, Math.round(km / KECEPATAN_RATA_KMJ * 60)) };
        }
    }

    async function alamatDari(latlng) {
        try {
            const res = await fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=18&accept-language=id&lat=' + latlng[0] + '&lon=' + latlng[1]);
            const d = await res.json();
            const a = d.address || {};
            const bagian = [d.name, a.road, a.suburb || a.village, a.city || a.town || a.county].filter(Boolean);
            return Array.from(new Set(bagian)).slice(0, 3).join(', ') || d.display_name;
        } catch (e) {
            return latlng[0].toFixed(5) + ', ' + latlng[1].toFixed(5);
        }
    }

    /** Cari koordinat alamat. Nominatim dulu; kalau tidak ketemu, Photon (lebih toleran salah ketik/singkatan),
     *  dengan prioritas lokasi di sekitar peta yang sedang dilihat. */
    async function cariAlamat(teks, dekat) {
        try {
            // Utamakan hasil di sekitar peta yang sedang dilihat (mis. "stasiun" -> stasiun di kota pengguna)
            const kotak = dekat ? '&viewbox=' + (dekat[1] - 0.3) + ',' + (dekat[0] + 0.3) + ',' + (dekat[1] + 0.3) + ',' + (dekat[0] - 0.3) + '&bounded=0' : '';
            const res = await fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=id&accept-language=id' + kotak + '&q=' + encodeURIComponent(teks));
            const d = await res.json();
            if (d[0]) return [parseFloat(d[0].lat), parseFloat(d[0].lon)];
        } catch (e) { /* lanjut ke Photon */ }
        try {
            let url = 'https://photon.komoot.io/api/?limit=5&q=' + encodeURIComponent(teks);
            if (dekat) url += '&lat=' + dekat[0] + '&lon=' + dekat[1];
            const res = await fetch(url);
            const d = await res.json();
            const f = (d.features || []).find(function (x) { return x.properties && x.properties.countrycode === 'ID'; });
            if (f) return [f.geometry.coordinates[1], f.geometry.coordinates[0]];
        } catch (e) { /* tidak ketemu */ }
        return null;
    }

    /* ---------- Mode pilih: halaman pesan penumpang ---------- */
    /**
     * Titik "lokasi saya" (biru, dengan lingkaran akurasi) yang terus mengikuti posisi pengguna.
     * opsi.pertama(latlng) dipanggil sekali saat posisi pertama didapat.
     * opsi.penanda(latlng) boleh mengembalikan marker sendiri (mis. ikon kendaraan driver).
     */
    function pantauLokasiSaya(peta, opsi) {
        opsi = opsi || {};
        if (!navigator.geolocation) { if (opsi.gagal) opsi.gagal('tidak didukung'); return; }
        let titik = null, akurasi = null, sudah = false;
        navigator.geolocation.watchPosition(function (pos) {
            const ll = [pos.coords.latitude, pos.coords.longitude];
            TJ.lokasiSaya = ll;
            simpanLokasiTerakhir(ll);
            if (!titik) {
                titik = opsi.penanda ? opsi.penanda(ll) : L.marker(ll, {
                    icon: L.divIcon({ className: '', html: '<div class="titik-saya" title="Lokasimu"></div>', iconSize: null }),
                    zIndexOffset: -500, keyboard: false, interactive: false,
                }).addTo(peta);
                akurasi = L.circle(ll, { radius: pos.coords.accuracy, color: '#1a73e8', weight: 1, opacity: .4, fillColor: '#1a73e8', fillOpacity: .1, interactive: false }).addTo(peta);
            } else {
                titik.setLatLng(ll);
                akurasi.setLatLng(ll).setRadius(pos.coords.accuracy);
            }
            if (!sudah) { sudah = true; peta._sudahDiarahkan = true; if (opsi.pertama) opsi.pertama(ll, pos.coords.accuracy); }
        }, function (err) {
            if (!sudah && opsi.gagal) opsi.gagal(err && err.code === 1 ? 'ditolak' : 'gagal');
        }, { enableHighAccuracy: true, maximumAge: 10000, timeout: 8000 });
    }
    TJ.pantauLokasiSaya = pantauLokasiSaya;

    function modePilih(el) {
        const peta = buatPeta(el);
        arahkanAwal(peta, el);
        peta.on('click', function () { peta._sudahDiarahkan = true; });
        const form = document.getElementById('form-pesan');
        const opsiLayanan = Array.from(form.querySelectorAll('input[name="layanan"]'));
        let ruteTerakhir = null;
        const penawar = form.querySelector('[data-penawar]');
        const tombol = document.getElementById('tombol-cari');
        const petunjukEl = document.getElementById('petunjuk-peta');
        const petunjuk = petunjukEl.querySelector('span') || petunjukEl;
        const titik = { jemput: null, tujuan: null };
        const penanda = { jemput: null, tujuan: null };
        let garisRute = null;
        let sedangDipilih = 'jemput';

        function tandaiAktif(nama) {
            sedangDipilih = nama;
            form.querySelectorAll('.isian-lokasi').forEach(function (w) {
                w.classList.toggle('sedang-dipilih', w.dataset.titik === nama);
            });
            petunjuk.textContent = nama === 'jemput' ? 'Klik peta untuk menaruh titik jemput.' : 'Klik peta untuk menaruh tujuan.';
        }

        async function aturTitik(nama, latlng, isiAlamat) {
            titik[nama] = latlng;
            document.getElementById(nama + '_lat').value = latlng[0].toFixed(7);
            document.getElementById(nama + '_lng').value = latlng[1].toFixed(7);
            if (penanda[nama]) {
                penanda[nama].setLatLng(latlng);
            } else {
                penanda[nama] = L.marker(latlng, { icon: TJ.ikonPin(nama), draggable: true, zIndexOffset: nama === 'tujuan' ? 600 : 700 }).addTo(peta);
                penanda[nama].on('dragend', function (ev) {
                    const p = ev.target.getLatLng();
                    aturTitik(nama, [p.lat, p.lng], true);
                });
            }
            if (isiAlamat) {
                const input = document.getElementById(nama);
                input.value = 'Mencari alamat…';
                input.value = await alamatDari(latlng);
            }
            if (nama === 'jemput' && !titik.tujuan) tandaiAktif('tujuan');
            else if (titik.jemput && titik.tujuan) petunjuk.textContent = 'Geser penanda untuk menyesuaikan titik.';
            hitung();
        }

        // API kecil untuk lokasi_tersimpan.js (pintasan Rumah, lokasi tersimpan, lokasi terakhir).
        TJ.formPesan = {
            atur: function (nama, ll, label) {
                if (label) document.getElementById(nama).value = label;
                peta._sudahDiarahkan = true;
                aturTitik(nama, ll, !label);
                if (!(titik.jemput && titik.tujuan)) peta.setView(ll, 16);
            },
            titik: function () { return { jemput: titik.jemput, tujuan: titik.tujuan }; },
            aktif: function () { return sedangDipilih; },
            fokus: tandaiAktif,
        };

        let penandaGerbang = [];
        let nomorHitung = 0;
        const infoGerbang = document.getElementById('info-gerbang');

        function tampilkanGerbang(daftar) {
            penandaGerbang.forEach(function (m) { m.remove(); });
            penandaGerbang = [];
            ['jemput', 'tujuan'].forEach(function (n) {
                const g = daftar[n];
                document.getElementById('gerbang_' + n + '_lat').value = g ? g.gerbang[0].toFixed(7) : '';
                document.getElementById('gerbang_' + n + '_lng').value = g ? g.gerbang[1].toFixed(7) : '';
                if (!g) return;
                penandaGerbang.push(L.marker(g.gerbang, { icon: ikon('gerbang', 'Gerbang'), zIndexOffset: 500, keyboard: false })
                    .bindTooltip(g.keterangan).addTo(peta));
            });
            if (!infoGerbang) return;
            const teks = ['jemput', 'tujuan'].filter(function (n) { return daftar[n]; }).map(function (n) { return daftar[n].keterangan; });
            infoGerbang.hidden = teks.length === 0;
            infoGerbang.querySelector('span').textContent = teks.join('. ') + (teks.length ? '.' : '');
        }

        async function hitung() {
            if (!titik.jemput || !titik.tujuan) return;
            const nomor = ++nomorHitung;
            const a = titik.jemput, b = titik.tujuan;

            // 1) Tampilkan rute biasa dulu supaya pengguna langsung melihat harga.
            tampilkanGerbang({ jemput: null, tujuan: null });
            gambarRute(await ambilRute(a, b));
            if (nomor !== nomorHitung || !TJ.pilihGerbang) return;

            // 2) Kalau titik ada di dalam kawasan (kampus, mal, stasiun, dll.), rute diperbaiki agar lewat gerbangnya.
            petunjuk.textContent = 'Memeriksa gerbang masuk kawasan…';
            const hasil = await Promise.all([
                TJ.pilihGerbang(a, b, 'jemput').catch(function () { return null; }),
                TJ.pilihGerbang(b, a, 'tujuan').catch(function () { return null; }),
            ]);
            if (nomor !== nomorHitung) return; // titik sudah diubah lagi, abaikan hasil lama
            const gerbang = { jemput: hasil[0], tujuan: hasil[1] };
            petunjuk.textContent = 'Geser penanda untuk menyesuaikan titik.';
            if (!gerbang.jemput && !gerbang.tujuan) return;

            // Kendaraan lewat gerbang. Kalau jalan di dalam kawasan tidak tersambung, kendaraan berhenti di
            // gerbang dan sisa perjalanan ditandai jalan kaki (garis putus-putus).
            let awal = a, akhir = b;
            const singgah = [];
            if (gerbang.jemput) { if (gerbang.jemput.jalanKaki) awal = gerbang.jemput.gerbang; else singgah.push(gerbang.jemput.gerbang); }
            if (gerbang.tujuan) { if (gerbang.tujuan.jalanKaki) akhir = gerbang.tujuan.gerbang; else singgah.push(gerbang.tujuan.gerbang); }
            const rute = await ambilRute(awal, akhir, singgah);
            if (nomor !== nomorHitung) return;
            tampilkanGerbang(gerbang);
            gambarRute(rute);
            if (awal !== a) garisJalanKaki.push(L.polyline([a, awal], GAYA_JALAN_KAKI).addTo(peta));
            if (akhir !== b) garisJalanKaki.push(L.polyline([akhir, b], GAYA_JALAN_KAKI).addTo(peta));
            if (garisJalanKaki.length) {
                const batas = garisRute.getBounds();
                garisJalanKaki.forEach(function (g) { batas.extend(g.getBounds()); });
                peta.fitBounds(batas, { paddingTopLeft: TJ.paddingPanel ? TJ.paddingPanel(peta) : [40, 40], paddingBottomRight: [40, 40] });
            }
        }

        const GAYA_JALAN_KAKI = { color: '#0b3532', weight: 4, opacity: .7, dashArray: '1 9', lineCap: 'round' };
        let garisJalanKaki = [];

        function gambarRute(rute) {
            garisJalanKaki.forEach(function (g) { g.remove(); });
            garisJalanKaki = [];
            if (garisRute) garisRute.remove();
            garisRute = TJ.garisRute(rute.garis).addTo(peta);
            peta.fitBounds(garisRute.getBounds(), { paddingTopLeft: TJ.paddingPanel ? TJ.paddingPanel(peta) : [40, 40], paddingBottomRight: [40, 40] });

            ruteTerakhir = rute;
            perbaruiHarga();
        }

        function layananAktif() {
            return opsiLayanan.find(function (o) { return o.checked; }) || opsiLayanan[0];
        }

        function hargaUntuk(opsi, km) {
            const tarif = parseInt(opsi.dataset.tarif || '5000', 10);
            const minimum = parseInt(opsi.dataset.minimum || '10000', 10);
            return Math.max(minimum, TJ.bulatkan(km * tarif));
        }

        /** Hitung ulang harga semua layanan; harga & waktu ikut layanan yang dipilih. */
        function perbaruiHarga() {
            const opsi = layananAktif();
            const nama = opsi ? opsi.closest('label').querySelector('strong').textContent : '';
            tombol.textContent = 'Cari driver ' + nama.toLowerCase().replace(/\bxl\b/, 'XL');
            if (!ruteTerakhir) return;
            const km = ruteTerakhir.km;
            document.getElementById('jarak_km').value = km.toFixed(2);
            document.getElementById('teks-jarak').textContent = km.toFixed(1).replace('.', ',') + ' km';

            const kecepatan = parseInt(opsi.dataset.kecepatan || '22', 10);
            const menit = Math.max(1, Math.round(km / kecepatan * 60) + 2);
            document.getElementById('teks-waktu').textContent = '± ' + menit + ' menit';

            opsiLayanan.forEach(function (o) {
                const el = form.querySelector('[data-harga-layanan="' + o.value + '"]');
                if (el) el.textContent = TJ.formatRupiah(hargaUntuk(o, km));
            });

            const rek = hargaUntuk(opsi, km);
            document.getElementById('teks-rekomendasi').textContent = TJ.formatRupiah(rek);
            // Batas bawah: tarif minimum layanan atau persen harga wajar dari pengaturan admin (sama dengan validasi di server).
            const persenMin = parseFloat((penawar && penawar.dataset.persenMin) || '70') / 100;
            const batasBawah = Math.max(parseInt(opsi.dataset.minimum || '0', 10), Math.round(rek * persenMin / 500) * 500);
            if (penawar && penawar.setRekomendasi) penawar.setRekomendasi(rek, batasBawah);
            tombol.disabled = false;
        }

        opsiLayanan.forEach(function (o) { o.addEventListener('change', perbaruiHarga); });
        perbaruiHarga();

        peta.on('click', function (ev) {
            aturTitik(sedangDipilih, [ev.latlng.lat, ev.latlng.lng], true);
        });

        form.querySelectorAll('.isian-lokasi').forEach(function (w) {
            const nama = w.dataset.titik;
            const input = w.querySelector('input');
            input.addEventListener('focus', function () { tandaiAktif(nama); });
            const cari = async function () {
                const teks = input.value.trim();
                if (teks.length < 3) return;
                const pusat = peta.getCenter();
                const hasil = await cariAlamat(teks, [pusat.lat, pusat.lng]);
                if (hasil) { aturTitik(nama, hasil, false); peta.setView(hasil, 15); }
                else { petunjuk.textContent = 'Alamat "' + teks + '" tidak ketemu. Coba klik langsung di peta.'; }
            };
            input.addEventListener('keydown', function (ev) {
                if (ev.key === 'Enter') { ev.preventDefault(); cari(); }
            });
            input.addEventListener('change', cari);
        });

        const tombolLokasi = form.querySelector('[data-lokasi-saya]');
        if (tombolLokasi && navigator.geolocation) {
            tombolLokasi.addEventListener('click', function () {
                if (TJ.lokasiSaya) {
                    peta.setView(TJ.lokasiSaya, 17);
                    aturTitik('jemput', TJ.lokasiSaya, true);
                    return;
                }
                petunjuk.textContent = 'Mengambil lokasimu…';
                navigator.geolocation.getCurrentPosition(function (pos) {
                    const ll = [pos.coords.latitude, pos.coords.longitude];
                    peta.setView(ll, 16);
                    aturTitik('jemput', ll, true);
                }, function () {
                    petunjuk.textContent = 'Lokasi tidak bisa diambil. Izinkan akses lokasi atau klik peta.';
                }, { enableHighAccuracy: true, timeout: 10000 });
            });
        }

        const tombolTukar = form.querySelector('[data-tukar]');
        if (tombolTukar) {
            tombolTukar.addEventListener('click', function () {
                if (!titik.jemput || !titik.tujuan) return;
                const a = titik.jemput, b = titik.tujuan;
                const ja = document.getElementById('jemput'), tb = document.getElementById('tujuan');
                const teksA = ja.value; ja.value = tb.value; tb.value = teksA;
                titik.jemput = null; titik.tujuan = null;
                aturTitik('jemput', b, false);
                aturTitik('tujuan', a, false);
            });
        }

        form.addEventListener('submit', function (ev) {
            if (!titik.jemput || !titik.tujuan) {
                ev.preventDefault();
                petunjuk.textContent = 'Tentukan titik jemput dan tujuan dulu.';
            }
        });

        tandaiAktif('jemput');

        // Titik jemput otomatis di lokasi pengguna saat halaman dibuka (bisa digeser/diganti).
        petunjuk.textContent = 'Mencari lokasimu untuk titik jemput…';
        pantauLokasiSaya(peta, {
            pertama: function (ll) {
                if (titik.jemput) return; // pengguna sudah memilih sendiri
                peta.setView(ll, 17);
                aturTitik('jemput', ll, true);
            },
            gagal: function (alasan) {
                if (titik.jemput) return;
                petunjuk.textContent = alasan === 'ditolak'
                    ? 'Akses lokasi ditolak. Izinkan lokasi di browser, atau klik peta untuk titik jemput.'
                    : 'Lokasi tidak bisa diambil. Klik peta atau ketik alamat untuk titik jemput.';
            },
        });
    }

    /* ---------- Mode rute: ringkasan pesanan ---------- */
    async function modeRute(el) {
        const peta = buatPeta(el);
        const isi = JSON.parse(el.dataset.isi || '{}');
        if (!isi.jemput || !isi.tujuan) return;
        L.marker(isi.jemput, { icon: TJ.ikonPin('jemput', '') }).addTo(peta);
        L.marker(isi.tujuan, { icon: TJ.ikonPin('tujuan', '') }).addTo(peta);
        const rute = await ambilRute(isi.jemput, isi.tujuan);
        const garis = TJ.garisRute(rute.garis, { tebal: 5 }).addTo(peta);
        peta.fitBounds(garis.getBounds(), { padding: [24, 24] });
    }

    /* ---------- Mode order: peta driver ---------- */
    function modeOrder(el) {
        const peta = buatPeta(el);
        const isi = JSON.parse(el.dataset.isi || '{}');
        if (!isi.driver && !(isi.order || []).length) arahkanAwal(peta, el);
        const kecil = !el.closest('.layar-peta');
        const titikSemua = [];
        const jalur = isi.jenis === 'motor'
            ? '<circle cx="5.5" cy="17" r="3.5"/><circle cx="18.5" cy="17" r="3.5"/><path d="M5.5 17 9 11h5.5l4 6M14.5 11 13 6h3"/>'
            : '<path d="M4 16h16M6 16l2-6h8l2 6"/>';
        const simbol = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">' + jalur + '</svg>';
        let lingkaran = null;

        function pasangDriver(ll) {
            if (!TJ.penandaDriver) {
                TJ.penandaDriver = L.marker(ll, { icon: ikon('driver', simbol), zIndexOffset: 1000, title: 'Posisimu' }).addTo(peta);
                lingkaran = L.circle(ll, { radius: (isi.radius_km || 3) * 1000, color: '#12756e', weight: 1.5, fillOpacity: .05, dashArray: '6 6', interactive: false }).addTo(peta);
                const asli = TJ.penandaDriver.setLatLng.bind(TJ.penandaDriver);
                TJ.penandaDriver.setLatLng = function (p) { lingkaran.setLatLng(p); return asli(p); };
            } else {
                TJ.penandaDriver.setLatLng(ll);
            }
            return TJ.penandaDriver;
        }

        if (isi.driver) { pasangDriver(isi.driver); titikSemua.push(isi.driver); }

        /* ---- Cadangan tanpa GPS: driver menandai posisinya sendiri dengan klik peta ---- */
        let modeManual = false;
        const KontrolManual = L.Control.extend({
            options: { position: 'topright' },
            onAdd: function () {
                const d = L.DomUtil.create('div', 'kontrol-posisi');
                d.innerHTML = '<button type="button" class="tombol-posisi">Tandai posisiku</button><p class="petunjuk-posisi" hidden></p>';
                L.DomEvent.disableClickPropagation(d);
                d.querySelector('button').addEventListener('click', function () { aturModeManual(!modeManual); });
                return d;
            },
        });
        const kontrol = new KontrolManual().addTo(peta);
        const elKontrol = kontrol.getContainer();
        function aturModeManual(aktif, pesan) {
            modeManual = aktif;
            el.classList.toggle('mode-posisi-manual', aktif);
            elKontrol.querySelector('button').textContent = aktif ? 'Batal' : 'Tandai posisiku';
            const p = elKontrol.querySelector('.petunjuk-posisi');
            p.hidden = !aktif;
            p.textContent = pesan || 'Klik peta di posisimu sekarang.';
        }
        peta.on('click', function (ev) {
            if (!modeManual) return;
            const ll = [ev.latlng.lat, ev.latlng.lng];
            pasangDriver(ll);
            aturModeManual(false);
            TJ.simpanPosisiDriver(ll);
        });

        // Posisi driver langsung dari GPS (lebih baru daripada yang tersimpan di server)
        pantauLokasiSaya(peta, {
            gagal: function (alasan) {
                // Posisi tersimpan di server masih dipakai; mode manual hanya otomatis kalau belum ada posisi.
                if (isi.driver) { if (TJ.saatGpsGagal) TJ.saatGpsGagal(alasan); return; }
                aturModeManual(true, alasan === 'ditolak'
                    ? 'Akses lokasi ditolak. Klik peta di posisimu supaya order sekitar tetap muncul.'
                    : 'GPS tidak tersedia. Klik peta di posisimu supaya order sekitar tetap muncul.');
                if (TJ.saatGpsGagal) TJ.saatGpsGagal(alasan);
            },
            penanda: pasangDriver,
            pertama: function (ll) {
                if (!lapisOrder.getLayers().length) peta.setView(ll, 15);
                else peta.fitBounds(L.latLngBounds([ll].concat(lapisOrder.getLayers().map(function (m) { return m.getLatLng(); }))), { padding: [30, 30], paddingTopLeft: kecil ? [30, 30] : TJ.paddingPanel(peta) });
            },
        });

        const lapisOrder = L.layerGroup().addTo(peta);
        function gambarOrder(daftar) {
            lapisOrder.clearLayers();
            (daftar || []).forEach(function (o) {
                const m = L.marker([o.lat, o.lng], { icon: ikon('order', o.label) });
                m.bindPopup('<strong>' + o.label + '</strong><br>' + String(o.judul).replace(/</g, '&lt;'));
                m.on('click', function () {
                    const kartu = document.getElementById('order-' + o.id);
                    if (kartu) {
                        kartu.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        kartu.style.outline = '3px solid #f2b43a';
                        setTimeout(function () { kartu.style.outline = ''; }, 1600);
                    }
                });
                lapisOrder.addLayer(m);
            });
        }
        gambarOrder(isi.order);
        (isi.order || []).forEach(function (o) { titikSemua.push([o.lat, o.lng]); });
        TJ.perbaruiOrderPeta = gambarOrder;
        if (titikSemua.length > 1) {
            peta.fitBounds(L.latLngBounds(titikSemua), { paddingTopLeft: kecil ? [30, 30] : TJ.paddingPanel(peta), paddingBottomRight: [40, 40] });
        } else if (titikSemua.length === 1) {
            peta.setView(titikSemua[0], 15);
        }
    }

    /** Simpan posisi driver (dari GPS atau tanda manual) ke server supaya filter radius order tetap jalan. */
    TJ.simpanPosisiDriver = function (ll) {
        const token = document.querySelector('input[name="csrf"]');
        const data = new FormData();
        data.append('lat', ll[0]);
        data.append('lng', ll[1]);
        data.append('csrf', token ? token.value : '');
        data.append('manual', '1');
        try { localStorage.setItem(KUNCI_LOKASI, JSON.stringify({ ll: ll, waktu: Date.now() })); } catch (e) { /* abaikan */ }
        return fetch('?m=peta&a=api_simpan_lokasi', { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (!j || !j.ok) throw new Error((j && j.pesan) || 'Posisi gagal disimpan.');
                if (TJ.toast) TJ.toast('Posisimu disimpan. Order sekitar diperbarui.', 'sukses');
                if (TJ.saatPosisiManual) TJ.saatPosisiManual(ll);
                else window.location.reload(); // halaman Peta order: muat ulang daftar order
            })
            .catch(function (e) { if (TJ.toast) TJ.toast(e.message || 'Posisi gagal disimpan.', 'galat'); else alert(e.message); });
    };

    document.querySelectorAll('[data-peta]').forEach(function (el) {
        const mode = el.dataset.peta;
        if (mode === 'pilih') modePilih(el);
        else if (mode === 'order') modeOrder(el);
        else modeRute(el);
    });
})();
