// Interaksi kecil di halaman akun: tampilkan/sembunyikan kata sandi.
(function () {
    'use strict';
    document.querySelectorAll('[data-lihat-sandi]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById(btn.dataset.lihatSandi);
            if (!input) return;
            const tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            btn.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            btn.style.color = tampil ? 'var(--warna-utama)' : '';
        });
    });
})();

// Daftar: pilihan jenis kendaraan hanya muncul untuk driver.
(function () {
    'use strict';
    const khusus = document.querySelector('.khusus-driver');
    if (!khusus) return;
    document.querySelectorAll('input[name="peran"]').forEach(function (r) {
        r.addEventListener('change', function () { khusus.hidden = !(r.checked && r.value === 'driver'); });
    });
})();

// Profil driver: kursi penumpang hanya untuk mobil.
(function () {
    'use strict';
    const grup = document.querySelector('[data-pilih-jenis]');
    const kursi = document.querySelector('.khusus-mobil');
    const merek = document.getElementById('merek');
    if (!grup) return;
    grup.querySelectorAll('input').forEach(function (r) {
        r.addEventListener('change', function () {
            const motor = r.value === 'motor';
            if (kursi) kursi.hidden = motor;
            if (merek) merek.placeholder = motor ? 'Honda Vario 160' : 'Toyota Avanza';
        });
    });
})();

// Profil: alamat tempat tinggal + titik peta (untuk pintasan "Rumah" saat memesan).
(function () {
    'use strict';
    const wadah = document.querySelector('[data-alamat]');
    if (!wadah) return;
    const input = wadah.querySelector('#alamat');
    const lat = wadah.querySelector('#alamat_lat');
    const lng = wadah.querySelector('#alamat_lng');
    const status = wadah.querySelector('[data-alamat-status]');
    const tombol = wadah.querySelector('[data-alamat-lokasiku]');
    const form = input.form;
    const NOMINATIM = 'https://nominatim.openstreetmap.org/';
    let sedangKirim = false;

    function tulis(teks) { if (status) status.textContent = teks; }
    function ambil(url) {
        const c = new AbortController();
        setTimeout(function () { c.abort(); }, 6000);
        return fetch(url, { signal: c.signal, headers: { 'Accept-Language': 'id' } }).then(function (r) { return r.json(); });
    }

    /**
     * Cari titik dari alamat ketikan. Nominatim ketat, jadi dicoba bertahap:
     * alamat utuh -> tanpa "Jl./Jalan Raya/No. x" -> buang bagian depan satu per satu -> Photon (lebih luwes).
     */
    async function cariTitik(teks) {
        const bersih = teks.replace(/\b(jl|jln|jalan)\.?\s*(raya\s+)?/gi, '').replace(/\b(no|nomor)\.?\s*\d+[a-z]?/gi, '')
            .replace(/\b(rt|rw)\.?\s*\d+/gi, '').replace(/\s+,/g, ',').replace(/\s{2,}/g, ' ').trim();
        const bagian = bersih.split(',').map(function (x) { return x.trim(); }).filter(Boolean);
        const calon = [teks, bersih];
        for (let i = 1; i < bagian.length - 1 && calon.length < 4; i++) calon.push(bagian.slice(i).join(', '));
        if (bagian.length >= 2) calon.splice(2, 0, bagian[0] + ', ' + bagian[bagian.length - 1]);
        const unik = calon.filter(function (c, i) { return c && calon.indexOf(c) === i; }).slice(0, 4);
        for (const q of unik) {
            try {
                const d = await ambil(NOMINATIM + 'search?format=jsonv2&limit=1&countrycodes=id&q=' + encodeURIComponent(q));
                if (d && d[0]) return [+d[0].lat, +d[0].lon];
            } catch (e) { /* coba berikutnya */ }
        }
        try {
            const p = await ambil('https://photon.komoot.io/api/?limit=1&lat=-7.2575&lon=112.7521&q=' + encodeURIComponent(bersih || teks));
            const f = p && p.features && p.features[0];
            if (f) return [f.geometry.coordinates[1], f.geometry.coordinates[0]];
        } catch (e) { /* abaikan */ }
        return null;
    }

    input.addEventListener('input', function () {
        lat.value = ''; lng.value = '';
        tulis('Titik rumah akan dicari otomatis dari alamat saat disimpan.');
    });

    tombol.addEventListener('click', function () {
        if (!navigator.geolocation) { tulis('Browser tidak mendukung lokasi. Ketik alamat secara manual.'); return; }
        tulis('Mengambil lokasimu…');
        navigator.geolocation.getCurrentPosition(function (pos) {
            const la = pos.coords.latitude, lo = pos.coords.longitude;
            lat.value = la.toFixed(7); lng.value = lo.toFixed(7);
            ambil(NOMINATIM + 'reverse?format=jsonv2&zoom=18&lat=' + la + '&lon=' + lo).then(function (d) {
                // Selalu MENGGANTI isi kolom (bukan menambahkan) supaya autofill berulang tetap satu alamat.
                input.value = '';
                input.value = (d && d.display_name ? d.display_name : la.toFixed(6) + ', ' + lo.toFixed(6)).slice(0, 255);
                tulis('Alamat terisi dari lokasimu. Periksa lagi, lalu tekan Simpan perubahan.');
            }).catch(function () {
                input.value = '';
                input.value = la.toFixed(6) + ', ' + lo.toFixed(6);
                tulis('Titik tersimpan, tapi nama jalan tidak ditemukan. Kamu bisa mengetiknya sendiri.');
            });
        }, function (err) {
            tulis(err && err.code === 1 ? 'Akses lokasi ditolak. Izinkan lokasi di browser atau ketik alamat.' : 'Lokasi tidak bisa diambil. Ketik alamat secara manual.');
        }, { enableHighAccuracy: true, timeout: 15000 });
    });

    // Sebelum disimpan: kalau alamat diketik manual, cari titik petanya dulu.
    form.addEventListener('submit', function (ev) {
        if (sedangKirim || !input.value.trim() || (lat.value && lng.value)) return;
        ev.preventDefault();
        sedangKirim = true;
        tulis('Mencari titik alamat di peta…');
        cariTitik(input.value.trim())
            .then(function (ll) { if (ll) { lat.value = ll[0].toFixed(7); lng.value = ll[1].toFixed(7); } })
            .catch(function () { /* simpan tanpa titik */ })
            .finally(function () { form.submit(); });
    });
})();

// Profil: foto langsung diunggah setelah dipilih (dicek ukuran & jenisnya dulu).
(function () {
    'use strict';
    document.querySelectorAll('[data-unggah-otomatis]').forEach(function (input) {
        input.addEventListener('change', function () {
            const f = input.files && input.files[0];
            if (!f) return;
            if (['image/jpeg', 'image/png'].indexOf(f.type) < 0) { alert('Foto harus JPG atau PNG.'); input.value = ''; return; }
            if (f.size > 2 * 1024 * 1024) { alert('Foto terlalu besar. Maksimal 2 MB.'); input.value = ''; return; }
            input.form.submit();
        });
    });
})();
