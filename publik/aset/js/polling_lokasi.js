// Driver: status online/offline, pengiriman lokasi berkala, dan pembaruan daftar order otomatis.
(function () {
    'use strict';

    const TJ = (window.TawarJalan = window.TawarJalan || {});
    const form = document.getElementById('form-status') || document.querySelector('[data-api-order]');
    const sakelar = document.getElementById('sakelar-online');
    const intervalMs = (parseInt((form && form.dataset.interval) || '5', 10) || 5) * 1000;

    /* ---------- Pesan singkat (toast) ---------- */
    TJ.toast = TJ.toast || function (pesan, jenis) {
        document.querySelectorAll('[data-flash]').forEach(function (f) { f.remove(); });
        const el = document.createElement('div');
        el.className = 'flash flash-' + (jenis || 'info');
        el.setAttribute('role', 'status');
        el.setAttribute('data-flash', '');
        el.innerHTML = '<span class="flash-ikon"></span><span></span>';
        el.querySelector('span:last-child').textContent = pesan;
        document.body.appendChild(el);
        setTimeout(function () { el.remove(); }, 6000);
    };

    function csrf() {
        const i = document.querySelector('input[name="csrf"]');
        return i ? i.value : '';
    }

    /* ---------- Lokasi driver ---------- */
    let idPantau = null, posisi = null, terakhirKirim = 0, posisiTerkirim = null;
    const infoLokasi = document.getElementById('lokasi-driver');

    function kirimLokasi(paksa) {
        if (!posisi || !form || !form.dataset.apiLokasi) return;
        const berubah = !posisiTerkirim || Math.abs(posisi[0] - posisiTerkirim[0]) + Math.abs(posisi[1] - posisiTerkirim[1]) > 0.00005;
        if (!paksa && !berubah && Date.now() - terakhirKirim < 30000) return;
        const data = new FormData();
        data.append('lat', posisi[0]);
        data.append('lng', posisi[1]);
        data.append('csrf', csrf());
        fetch(form.dataset.apiLokasi, { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (r) { if (r.ok) { terakhirKirim = Date.now(); posisiTerkirim = posisi.slice(); } })
            .catch(function () {});
    }

    function mulaiLokasi() {
        if (!navigator.geolocation || idPantau !== null) return;
        idPantau = navigator.geolocation.watchPosition(function (pos) {
            const pertama = !posisi;
            posisi = [pos.coords.latitude, pos.coords.longitude];
            if (TJ.penandaDriver) TJ.penandaDriver.setLatLng(posisi);
            if (infoLokasi) infoLokasi.querySelector('span').textContent = 'Lokasimu aktif. Order diurutkan dari yang paling dekat.';
            if (pertama) { kirimLokasi(true); setTimeout(muatOrder, 800); }
        }, function (err) {
            if (posisi) return; // sudah punya posisi (GPS sebelumnya / tanda manual)
            if (infoLokasi) infoLokasi.querySelector('span').textContent = form.dataset.adaPosisi === '1'
                ? 'GPS tidak tersedia, memakai posisi terakhir yang tersimpan. Klik "Tandai posisiku" di peta untuk mengubahnya.'
                : (err && err.code === 1 ? 'Akses lokasi ditolak.' : 'GPS tidak tersedia.') + ' Klik "Tandai posisiku" di peta Lokasimu, lalu klik posisimu.';
        }, { enableHighAccuracy: true, maximumAge: 5000, timeout: 8000 });
    }

    function hentikanLokasi() {
        if (idPantau !== null) navigator.geolocation.clearWatch(idPantau);
        idPantau = null;
    }

    // Posisi ditandai manual di peta (cadangan tanpa GPS): langsung pakai untuk order sekitar.
    if (form && form.dataset.apiOrder) TJ.saatPosisiManual = function (ll) {
        posisi = ll.slice();
        posisiTerkirim = ll.slice();
        terakhirKirim = Date.now();
        if (infoLokasi) { infoLokasi.hidden = false; infoLokasi.querySelector('span').textContent = 'Posisi ditandai manual. Order diurutkan dari titik itu.'; }
        tandaTerakhir = 'paksa';
        setTimeout(muatOrder, 300);
    };

    /* ---------- Notifikasi order baru: suara, getar, badge ---------- */
    const KUNCI_SUARA = 'tj_suara_order';
    let ctxAudio = null;
    function suaraAktif() { try { return localStorage.getItem(KUNCI_SUARA) === '1'; } catch (e) { return false; } }
    function siapkanAudio() {
        try {
            ctxAudio = ctxAudio || new (window.AudioContext || window.webkitAudioContext)();
            if (ctxAudio.state === 'suspended') ctxAudio.resume();
        } catch (e) { ctxAudio = null; }
    }
    function bunyikan() {
        if (!suaraAktif()) return;
        siapkanAudio();
        if (!ctxAudio) return;
        const mulai = ctxAudio.currentTime;
        [0, 0.18, 0.36].forEach(function (jeda, i) {
            const osc = ctxAudio.createOscillator(), gain = ctxAudio.createGain();
            osc.type = 'sine';
            osc.frequency.value = i === 2 ? 1175 : 880;
            gain.gain.setValueAtTime(0.0001, mulai + jeda);
            gain.gain.exponentialRampToValueAtTime(0.35, mulai + jeda + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, mulai + jeda + 0.16);
            osc.connect(gain).connect(ctxAudio.destination);
            osc.start(mulai + jeda);
            osc.stop(mulai + jeda + 0.17);
        });
    }
    const tombolSuara = document.querySelector('[data-tombol-suara]');
    function tampilTombolSuara() {
        if (!tombolSuara) return;
        const on = suaraAktif();
        tombolSuara.setAttribute('aria-pressed', on ? 'true' : 'false');
        tombolSuara.textContent = on ? 'Suara order: aktif' : 'Aktifkan suara order';
    }
    if (tombolSuara) {
        tombolSuara.addEventListener('click', function () {
            const on = !suaraAktif();
            try { localStorage.setItem(KUNCI_SUARA, on ? '1' : '0'); } catch (e) { /* abaikan */ }
            tampilTombolSuara();
            if (on) { siapkanAudio(); bunyikan(); }
        });
        tampilTombolSuara();
    }
    // Browser baru mengizinkan audio setelah ada interaksi; siapkan pada klik pertama.
    document.addEventListener('pointerdown', function () { if (suaraAktif()) siapkanAudio(); }, { once: true });

    const judulAsli = document.title;
    function aturBadge(n) {
        document.querySelectorAll('.menu a').forEach(function (a) {
            if (!/[?&]a=driver\b/.test(a.getAttribute('href') || '') && !/Peta order/.test(a.textContent)) return;
            let b = a.querySelector('.badge-order');
            if (!b) { b = document.createElement('span'); b.className = 'badge-order'; a.appendChild(b); }
            b.textContent = n > 9 ? '9+' : String(n);
            b.hidden = n === 0;
        });
        document.title = n > 0 ? '(' + n + ') ' + judulAsli : judulAsli;
    }

    /* ---------- Lewati order (disembunyikan di perangkat ini) ---------- */
    const KUNCI_LEWATI = 'tj_order_dilewati';
    function daftarLewati() { try { return JSON.parse(sessionStorage.getItem(KUNCI_LEWATI) || '[]'); } catch (e) { return []; } }
    function terapkanLewati(akar) {
        const lewati = daftarLewati();
        (akar || document).querySelectorAll('[data-order-id]').forEach(function (k) {
            if (lewati.indexOf(+k.dataset.orderId) >= 0) k.remove();
        });
    }
    document.addEventListener('click', function (ev) {
        const b = ev.target.closest('[data-lewati]');
        if (!b) return;
        const id = +b.dataset.lewati;
        const lewati = daftarLewati();
        if (lewati.indexOf(id) < 0) lewati.push(id);
        try { sessionStorage.setItem(KUNCI_LEWATI, JSON.stringify(lewati.slice(-200))); } catch (e) { /* abaikan */ }
        const kartu = b.closest('[data-order-id]');
        if (kartu) kartu.remove();
        if (jumlah) jumlah.textContent = String(Math.max(0, (parseInt(jumlah.textContent, 10) || 1) - 1));
    });
    terapkanLewati();

    let idDikenal = null;

    /* ---------- Daftar order otomatis ---------- */
    const daftar = document.getElementById('daftar-order');
    const jumlah = document.getElementById('jumlah-order');
    let tandaTerakhir = null, sedangMuat = false;

    function sedangDiisi() {
        return daftar && daftar.contains(document.activeElement) && document.activeElement.tagName === 'INPUT';
    }

    function muatOrder() {
        if (!form || !form.dataset.apiOrder || sedangMuat || document.hidden) return;
        sedangMuat = true;
        fetch(form.dataset.apiOrder, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d || !d.ok) return;
                if (d.alihkan) { window.location.href = d.alihkan; return; }
                const lewati = daftarLewati();
                const titik = (d.titik || []).filter(function (t) { return lewati.indexOf(t.id) < 0; });
                if (jumlah) jumlah.textContent = titik.length;
                if (TJ.perbaruiOrderPeta) TJ.perbaruiOrderPeta(titik);
                aturBadge(titik.length);
                const idBaru = titik.map(function (t) { return t.id; });
                if (idDikenal !== null && idBaru.some(function (i) { return idDikenal.indexOf(i) < 0; })) {
                    bunyikan();
                    if (navigator.vibrate) navigator.vibrate([200, 100, 200]);
                    TJ.toast('Order baru masuk!', 'sukses');
                }
                idDikenal = idBaru;
                if (d.tanda !== tandaTerakhir && !sedangDiisi()) {
                    const lamaAda = tandaTerakhir !== null;
                    tandaTerakhir = d.tanda;
                    if (daftar && (lamaAda || daftar.dataset.dimuat)) {
                        daftar.innerHTML = d.html;
                        terapkanLewati(daftar);
                        if (TJ.pasangRupiah) TJ.pasangRupiah(daftar);
                    }
                    if (daftar) daftar.dataset.dimuat = '1';
                }
            })
            .catch(function () {})
            .finally(function () { sedangMuat = false; });
    }

    /* ---------- Hitung mundur tawaran saya ---------- */
    setInterval(function () {
        document.querySelectorAll('[data-hitung-mundur-order]').forEach(function (b) {
            const sisa = Math.max(0, parseInt(b.dataset.sisa || '0', 10) - 1);
            b.dataset.sisa = String(sisa);
            b.textContent = Math.floor(sisa / 60) + ':' + String(sisa % 60).padStart(2, '0');
        });
    }, 1000);

    if (!form || !sakelar) {
        // Halaman Peta order: posisi dipantau peta_init.js; daftar & notifikasi tetap diperbarui.
        if (form && form.dataset.apiOrder) {
            setInterval(muatOrder, intervalMs);
            muatOrder();
        }
        return;
    }

    function tampilkanStatus(online) {
        form.classList.toggle('aktif', online);
        document.getElementById('teks-status').textContent = online ? 'Kamu sedang online' : 'Kamu sedang offline';
        document.getElementById('keterangan-status').textContent = online
            ? 'Order dalam radius ' + (form.dataset.radius || 3) + ' km muncul otomatis.'
            : 'Aktifkan untuk mulai menerima order.';
        if (infoLokasi) infoLokasi.hidden = !online;
    }

    sakelar.addEventListener('change', function () {
        const online = sakelar.checked;
        tampilkanStatus(online);
        const data = new FormData(form);
        data.set('online', online ? '1' : '0');
        fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (h) {
                if (!h.ok || !h.j.ok) throw new Error(h.j && h.j.pesan);
                TJ.toast(h.j.pesan, 'sukses');
                online ? mulaiLokasi() : hentikanLokasi();
                tandaTerakhir = 'paksa';
                muatOrder();
            })
            .catch(function (e) {
                sakelar.checked = !online;
                tampilkanStatus(!online);
                TJ.toast((e && e.message) || 'Status gagal diubah. Coba lagi.', 'galat');
            });
    });

    tampilkanStatus(sakelar.checked);
    if (sakelar.checked) mulaiLokasi();
    setInterval(function () { if (sakelar.checked) { kirimLokasi(false); } muatOrder(); }, intervalMs);
    muatOrder();
})();
