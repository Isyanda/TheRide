// Lapisan dasar peta untuk semua peta Leaflet di aplikasi.
// Memakai peta vektor OpenFreeMap (gratis, tanpa API key) yang digambar oleh MapLibre GL:
// tajam di semua zoom dan layar HiDPI. Warna disesuaikan dengan tema TawarJalan.
// Kalau WebGL/MapLibre tidak tersedia, otomatis kembali ke ubin raster OpenStreetMap.
(function () {
    'use strict';

    const TJ = (window.TawarJalan = window.TawarJalan || {});
    const GAYA = 'https://tiles.openfreemap.org/styles/liberty';
    const ATRIBUSI = '<a href="https://openfreemap.org" target="_blank" rel="noopener">OpenFreeMap</a> '
        + '&copy; <a href="https://www.openmaptiles.org/" target="_blank" rel="noopener">OpenMapTiles</a> '
        + 'Data dari <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>';

    function adaWebGL() {
        try {
            const c = document.createElement('canvas');
            return !!(window.WebGLRenderingContext && (c.getContext('webgl2') || c.getContext('webgl')));
        } catch (e) { return false; }
    }

    /**
     * Gaya peta "TawarJalan": bersih dan kalem ala aplikasi ojol.
     * Daratan abu hangat, jalan putih bertepi halus, jalan utama krem lembut,
     * POI kecil disembunyikan supaya penanda dan rute aplikasi yang menonjol.
     */
    const WARNA = {
        darat: '#f3f3ef', hunian: '#eceee8', gedung: '#e0e3dc', tepiGedung: '#d2d6cf',
        taman: '#b9e3bf', hutan: '#a9d9b2', air: '#86c8ec', pasir: '#f4ebd2',
        rsSekolah: '#f1ecdd', jalan: '#ffffff', tepiJalan: '#d0d6da',
        utama: '#ffe9a6', tepiUtama: '#efc24e', tol: '#ffcb6e', tepiTol: '#e39a2c',
        teks: '#3f4c53', teksKota: '#1d2a30', halo: '#ffffff',
    };

    function rapikanGaya(gl) {
        const lapisan = gl.getStyle().layers;
        const ada = function (id) { return !!gl.getLayer(id); };
        const cat = function (id, sifat, nilai) { if (ada(id)) { try { gl.setPaintProperty(id, sifat, nilai); } catch (e) { /* abaikan */ } } };
        const sembunyi = function (id) { if (ada(id)) { try { gl.setLayoutProperty(id, 'visibility', 'none'); } catch (e) { /* abaikan */ } } };

        // Bidang
        cat('background', 'background-color', WARNA.darat);
        sembunyi('natural_earth');
        cat('landuse_residential', 'fill-color', WARNA.hunian);
        cat('park', 'fill-color', WARNA.taman); cat('park', 'fill-opacity', 1);
        cat('park_outline', 'line-opacity', 0);
        cat('landcover_grass', 'fill-color', WARNA.taman);
        cat('landcover_wood', 'fill-color', WARNA.hutan);
        cat('landcover_wetland', 'fill-color', WARNA.taman);
        cat('landcover_sand', 'fill-color', WARNA.pasir);
        cat('landuse_pitch', 'fill-color', WARNA.taman);
        cat('landuse_cemetery', 'fill-color', WARNA.taman);
        cat('landuse_hospital', 'fill-color', '#fbe0e0');
        cat('landuse_school', 'fill-color', WARNA.rsSekolah);
        cat('water', 'fill-color', WARNA.air);
        ['waterway_river', 'waterway_other', 'waterway_tunnel'].forEach(function (id) { cat(id, 'line-color', WARNA.air); });
        if (ada('building')) { try { gl.setLayerZoomRange('building', 13, 24); } catch (e) { /* abaikan */ } }
        cat('building', 'fill-color', WARNA.gedung);
        cat('building', 'fill-opacity', 1);
        cat('building', 'fill-outline-color', WARNA.tepiGedung);

        // Jalan: warnai menurut kelasnya, untuk jalan biasa, jembatan, dan terowongan.
        lapisan.forEach(function (l) {
            if (l.type === 'fill-extrusion') { sembunyi(l.id); return; }
            if (l.type !== 'line' || !/^(road|bridge|tunnel)_/.test(l.id)) return;
            if (/rail|path_pedestrian/.test(l.id)) return;
            const tepi = /_casing$/.test(l.id);
            let isi = WARNA.jalan, garis = WARNA.tepiJalan;
            if (/motorway/.test(l.id)) { isi = WARNA.tol; garis = WARNA.tepiTol; }
            else if (/trunk_primary/.test(l.id)) { isi = WARNA.utama; garis = WARNA.tepiUtama; }
            cat(l.id, 'line-color', tepi ? garis : isi);
            if (/^tunnel_/.test(l.id)) cat(l.id, 'line-opacity', 0.6);
        });
        // Rel dan jalan setapak dibuat samar.
        lapisan.forEach(function (l) {
            if (/rail/.test(l.id) && l.type === 'line') { cat(l.id, 'line-color', '#c9ccd0'); cat(l.id, 'line-opacity', 0.7); }
            if (/path_pedestrian$/.test(l.id)) { cat(l.id, 'line-color', '#d3d6d9'); }
        });
        sembunyi('road_area_pattern');
        sembunyi('road_one_way_arrow');
        sembunyi('road_one_way_arrow_opposite');
        ['boundary_2', 'boundary_3', 'boundary_disputed'].forEach(function (id) { cat(id, 'line-color', '#c3c7cc'); });

        // Label: tenang, satu warna, halo putih tebal biar terbaca.
        sembunyi('poi_r20');
        sembunyi('highway-shield-non-us');
        sembunyi('highway-shield-us-interstate');
        sembunyi('road_shield_us');
        lapisan.forEach(function (l) {
            if (l.type !== 'symbol') return;
            const kota = /label_(city|town|state|country)/.test(l.id);
            const air = /water|waterway/.test(l.id);
            cat(l.id, 'text-color', air ? '#2c78a8' : (kota ? WARNA.teksKota : WARNA.teks));
            cat(l.id, 'text-halo-color', WARNA.halo);
            cat(l.id, 'text-halo-width', 1.6);
            cat(l.id, 'text-halo-blur', 0.2);
            if (/^poi_/.test(l.id)) { cat(l.id, 'icon-opacity', 1); cat(l.id, 'text-color', '#5d6a70'); }
        });
    }

    /**
     * Garis rute bergaya aplikasi ojol: garis tebal hijau bertepi putih dan berbayang tipis,
     * supaya terbaca jelas di atas peta. Hasilnya L.featureGroup (punya getBounds/remove).
     */
    TJ.garisRute = function (koordinat, opsi) {
        opsi = opsi || {};
        const warna = opsi.warna || '#12756e';
        const tebal = opsi.tebal || 6;
        const pudar = opsi.pudar ? 0.45 : 1;
        return L.featureGroup([
            L.polyline(koordinat, { color: '#0b3532', weight: tebal + 7, opacity: 0.12 * pudar, lineCap: 'round', lineJoin: 'round', interactive: false }),
            L.polyline(koordinat, { color: '#ffffff', weight: tebal + 4, opacity: pudar, lineCap: 'round', lineJoin: 'round', interactive: false }),
            L.polyline(koordinat, { color: warna, weight: tebal, opacity: pudar, lineCap: 'round', lineJoin: 'round', interactive: false }),
        ]);
    };

    /** Ruang kiri yang tertutup panel melayang (desktop), dipakai saat fitBounds. */
    TJ.paddingPanel = function (peta) {
        const wadah = peta.getContainer().closest('.layar-peta');
        const panel = wadah && wadah.querySelector('.panel-peta');
        if (!panel || window.innerWidth <= 720) return [40, 40];
        return [panel.getBoundingClientRect().width + 56, 40];
    };

    /** Pin jemput/tujuan bergaya aplikasi ojol, lengkap dengan label kecil di atasnya. */
    TJ.ikonPin = function (jenis, label) {
        const tujuan = jenis === 'tujuan';
        const teks = label === undefined ? (tujuan ? 'Tujuan' : 'Jemput') : label;
        return L.divIcon({
            className: '',
            iconSize: null,
            html: '<div class="pin ' + (tujuan ? 'pin-tujuan' : 'pin-jemput') + '">'
                + (teks ? '<span class="pin-label">' + teks + '</span>' : '')
                + '<span class="pin-kepala"><i></i></span></div>',
        });
    };

    /** Tombol "Lokasiku": kembali ke titik GPS pengguna. */
    TJ.tombolLokasiku = function (peta) {
        const Kontrol = L.Control.extend({
            options: { position: 'bottomright' },
            onAdd: function () {
                const b = L.DomUtil.create('button', 'tombol-lokasiku');
                b.type = 'button';
                b.title = 'Ke lokasiku';
                b.setAttribute('aria-label', 'Ke lokasiku');
                b.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3.2"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/><circle cx="12" cy="12" r="7.5"/></svg>';
                L.DomEvent.disableClickPropagation(b);
                L.DomEvent.on(b, 'click', function () {
                    const ke = function (ll) { peta.flyTo(ll, Math.max(peta.getZoom(), 16), { duration: .6 }); };
                    if (TJ.lokasiSaya) { ke(TJ.lokasiSaya); return; }
                    if (!navigator.geolocation) return;
                    b.classList.add('memuat');
                    navigator.geolocation.getCurrentPosition(function (pos) {
                        b.classList.remove('memuat');
                        ke([pos.coords.latitude, pos.coords.longitude]);
                    }, function () {
                        b.classList.remove('memuat');
                        if (TJ.toast) TJ.toast('Izinkan akses lokasi di browser dulu.');
                    }, { enableHighAccuracy: true, timeout: 15000 });
                });
                return b;
            },
        });
        return new Kontrol().addTo(peta);
    };

    /** Tambahkan lapisan dasar ke peta Leaflet. */
    TJ.lapisDasar = function (peta) {
        if (window.L && L.maplibreGL && window.maplibregl && adaWebGL()) {
            try {
                const lapis = L.maplibreGL({ style: GAYA, attribution: ATRIBUSI, interactive: false }).addTo(peta);
                const gl = lapis.getMaplibreMap();
                if (gl.isStyleLoaded()) rapikanGaya(gl); else gl.once('style.load', function () { rapikanGaya(gl); });
                // Pastikan ukuran peta benar setelah tata letak halaman selesai (sidebar + grid).
                const segarkan = function () {
                    const kotak = peta.getContainer();
                    if (!kotak.clientWidth || !kotak.clientHeight) return;
                    peta.invalidateSize(false);
                    try { gl.resize(); if (lapis._update) lapis._update(); gl.triggerRepaint(); } catch (e) { /* abaikan */ }
                };
                gl.once('load', segarkan);
                window.addEventListener('load', segarkan);
                if (window.ResizeObserver) new ResizeObserver(segarkan).observe(peta.getContainer());
                return lapis;
            } catch (e) { /* lanjut ke cadangan */ }
        }
        return L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            maxZoom: 19,
            detectRetina: true,
        }).addTo(peta);
    };
})();
