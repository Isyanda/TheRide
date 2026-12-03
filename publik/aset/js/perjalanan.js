// Halaman perjalanan aktif: peta (Leaflet), posisi driver, kirim lokasi driver, dan pembaruan status otomatis.
(function () {
    'use strict';

    const akar = document.getElementById('perjalanan');
    const elPeta = document.querySelector('[data-peta="perjalanan"]');
    if (!akar) return;

    const intervalMs = (parseInt(akar.dataset.interval || '5', 10) || 5) * 1000;
    const csrfEl = akar.querySelector('input[name="csrf"]');
    let penandaDriver = null, peta = null, garisDriver = null;

    function ikon(kelas, html) {
        return L.divIcon({ className: '', html: '<div class="penanda ' + kelas + '">' + (html || '') + '</div>', iconSize: null });
    }

    async function ruteOsrm(a, b) {
        try {
            const url = 'https://router.project-osrm.org/route/v1/driving/' + a[1] + ',' + a[0] + ';' + b[1] + ',' + b[0] + '?overview=full&geometries=geojson';
            const d = await (await fetch(url)).json();
            return d.routes[0].geometry.coordinates.map(function (c) { return [c[1], c[0]]; });
        } catch (e) { return [a, b]; }
    }

    /* ---------- Peta ---------- */
    async function siapkanPeta() {
        if (!elPeta || typeof L === 'undefined') return;
        const isi = JSON.parse(elPeta.dataset.isi || '{}');
        peta = L.map(elPeta, { zoomControl: false, minZoom: 10 }).setView(isi.jemput, 15);
        L.control.zoom({ position: 'bottomright' }).addTo(peta);
        if (window.TawarJalan && TawarJalan.lapisDasar) TawarJalan.lapisDasar(peta);
        else L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap', maxZoom: 19, detectRetina: true }).addTo(peta);
        const pin = window.TawarJalan && TawarJalan.ikonPin;
        L.marker(isi.jemput, { icon: pin ? pin('jemput') : ikon('') }).addTo(peta);
        L.marker(isi.tujuan, { icon: pin ? pin('tujuan') : ikon('tujuan') }).addTo(peta);
        const koordUtama = await ruteOsrm(isi.jemput, isi.tujuan);
        const pudarUtama = isi.status === 'menuju_jemput' || isi.status === 'tiba';
        const utama = (window.TawarJalan && TawarJalan.garisRute
            ? TawarJalan.garisRute(koordUtama, { pudar: pudarUtama })
            : L.polyline(koordUtama, { color: '#12756e', weight: 5, opacity: pudarUtama ? .45 : .9 })).addTo(peta);
        let batas = utama.getBounds();
        if (isi.driver) {
            aturDriver(isi.driver, isi);
            batas = batas.extend(isi.driver);
        }
        peta.fitBounds(batas, { padding: [30, 30] });
    }

    async function aturDriver(pos, isi) {
        if (!peta) return;
        isi = isi || JSON.parse(elPeta.dataset.isi || '{}');
        const simbol = isi.jenis === 'motor'
            ? '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"><circle cx="5.5" cy="17" r="3.5"/><circle cx="18.5" cy="17" r="3.5"/><path d="M5.5 17 9 11h5.5l4 6M14.5 11 13 6h3"/></svg>'
            : '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"><path d="M4 16h16M6 16l2-6h8l2 6"/></svg>';
        if (!penandaDriver) penandaDriver = L.marker(pos, { icon: ikon('driver', simbol), zIndexOffset: 1000 }).addTo(peta);
        else penandaDriver.setLatLng(pos);
        // Driver menuju titik jemput: tampilkan rute driver -> jemput (oranye)
        if (isi.status === 'menuju_jemput') {
            const jalur = await ruteOsrm(pos, isi.jemput);
            if (garisDriver) garisDriver.remove();
            garisDriver = L.polyline(jalur, { color: '#e4572e', weight: 6, dashArray: '1 11', lineCap: 'round' }).addTo(peta);
        }
    }

    /* ---------- Driver: tombol tiba/selesai hanya aktif bila dekat titik (≤ 300 m) ---------- */
    const BATAS_M = 300;
    let posisiManual = false;
    function jarakMeter(a, b) {
        const R = 6371000, rad = function (d) { return d * Math.PI / 180; };
        const dLat = rad(b[0] - a[0]), dLng = rad(b[1] - a[1]);
        const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a[0])) * Math.cos(rad(b[0])) * Math.sin(dLng / 2) ** 2;
        return 2 * R * Math.asin(Math.sqrt(h));
    }
    function aturTombolJarak(pos, gpsGagal) {
        document.querySelectorAll('[data-cek-jarak]').forEach(function (f) {
            const tujuan = f.dataset.cekJarak.split(',').map(Number);
            const tombol = f.querySelector('button[type=submit]');
            const info = f.querySelector('[data-info-jarak]');
            if (gpsGagal || posisiManual) {
                tombol.disabled = false;
                info.textContent = 'GPS tidak tersedia. Kamu tetap bisa lanjut dengan posisi manual, dan perjalanan ini ditandai untuk diperiksa admin.';
                info.dataset.nada = 'peringatan';
                return;
            }
            if (!pos) { tombol.disabled = true; return; }
            const m = Math.round(jarakMeter(pos, tujuan));
            const dekat = m <= BATAS_M;
            tombol.disabled = !dekat;
            info.textContent = dekat
                ? 'Kamu sudah di ' + f.dataset.namaTitik + ' (± ' + m + ' m).'
                : 'Kamu masih ' + (m >= 1000 ? (m / 1000).toFixed(1).replace('.', ',') + ' km' : m + ' m') + ' dari ' + f.dataset.namaTitik + '. Tombol aktif kalau jaraknya di bawah ' + BATAS_M + ' m.';
            info.dataset.nada = dekat ? 'pas' : 'jauh';
        });
    }
    aturTombolJarak(null, !navigator.geolocation);

    /* ---------- Driver: kirim lokasi ---------- */
    let posisi = null;
    if (akar.dataset.apiLokasi && navigator.geolocation) {
        navigator.geolocation.watchPosition(function (pos) {
            const pertama = !posisi;
            posisi = [pos.coords.latitude, pos.coords.longitude];
            posisiManual = false;
            aturTombolJarak(posisi, false);
            if (pertama) { kirim(); aturDriver(posisi); }
            else if (penandaDriver) penandaDriver.setLatLng(posisi);
        }, function () {
            // GPS gagal: driver bisa menandai posisinya dengan klik peta
            if (posisi) return;
            aturTombolJarak(null, true);
            pasangKlikManual(0);
        }, { enableHighAccuracy: true, maximumAge: 5000, timeout: 8000 });
        setInterval(kirim, intervalMs * 2);
    }
    function pasangKlikManual(coba) {
        if (!peta) { if (coba < 40) setTimeout(function () { pasangKlikManual(coba + 1); }, 500); return; }
        if (peta._klikManual) return;
        peta._klikManual = true;
        const info = document.getElementById('info-gps');
        if (info) info.hidden = false;
        peta.on('click', function (ev) {
            posisi = [ev.latlng.lat, ev.latlng.lng];
            posisiManual = true;
            aturDriver(posisi);
            kirim();
        });
    }
    function kirim() {
        if (!posisi) return;
        const data = new FormData();
        data.append('lat', posisi[0]);
        data.append('lng', posisi[1]);
        data.append('csrf', csrfEl ? csrfEl.value : '');
        if (posisiManual) data.append('manual', '1');
        fetch(akar.dataset.apiLokasi, { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json' } }).catch(function () {});
    }

    /* ---------- Status otomatis ---------- */
    if (akar.dataset.apiStatus) {
        setInterval(function () {
            if (document.hidden) return;
            fetch(akar.dataset.apiStatus, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d || !d.ok) return;
                    if (d.alihkan) { window.location.href = d.alihkan; return; }
                    if (d.muat_ulang || (d.status && d.status !== akar.dataset.status)) { window.location.reload(); return; }
                    if (d.driver && !akar.dataset.apiLokasi) aturDriver(d.driver);
                })
                .catch(function () {});
        }, intervalMs);
    }

    siapkanPeta().then(function () {
        // Penumpang: tampilkan titik biru lokasi sendiri (tidak dikirim ke server).
        if (akar.dataset.apiLokasi || !peta || !navigator.geolocation || ['selesai', 'dibatalkan'].indexOf(akar.dataset.status) >= 0) return;
        let titik = null;
        navigator.geolocation.watchPosition(function (pos) {
            const ll = [pos.coords.latitude, pos.coords.longitude];
            if (!titik) titik = L.marker(ll, { icon: L.divIcon({ className: '', html: '<div class="titik-saya" title="Lokasimu"></div>', iconSize: null }), interactive: false }).addTo(peta);
            else titik.setLatLng(ll);
        }, function () {}, { enableHighAccuracy: true, maximumAge: 10000, timeout: 20000 });
    });
})();
