// Interaksi tombol dan formulir tawar-menawar harga.
(function () {
    'use strict';

    const TJ = (window.TawarJalan = window.TawarJalan || {});

    TJ.formatRupiah = function (n) {
        return 'Rp' + Math.max(0, Math.round(n)).toLocaleString('id-ID');
    };
    TJ.angkaDari = function (teks) {
        const angka = parseInt(String(teks).replace(/[^\d]/g, ''), 10);
        return Number.isFinite(angka) ? angka : 0;
    };
    TJ.bulatkan = function (n, ke) {
        ke = ke || 1000;
        return Math.round(n / ke) * ke;
    };

    /* ---------- Penawar harga (+/-) di halaman pesan ---------- */
    document.querySelectorAll('[data-penawar]').forEach(function (el) {
        const input = el.querySelector('input');
        const langkah = parseInt(el.dataset.langkah || '1000', 10);
        let min = parseInt(el.dataset.min || '5000', 10);
        const saran = document.getElementById('saran-harga');
        const catatan = document.getElementById('catatan-harga');

        function perbaruiCatatan(nilai) {
            const rek = parseInt(el.dataset.rekomendasi || '0', 10);
            if (!rek || !saran || !catatan) return;
            const rasio = nilai / rek;
            let teks = '';
            let nada = '';
            if (nilai < min) { teks = '● Di bawah batas minimum ' + TJ.formatRupiah(min) + ', tawaran akan ditolak'; nada = 'rendah'; }
            else if (rasio < 0.8) { teks = '● Terlalu rendah, kemungkinan tidak ada driver yang mau'; nada = 'rendah'; }
            else if (rasio < 0.95) { teks = '● Sedikit di bawah rekomendasi'; nada = 'rendah'; }
            else if (rasio <= 1.1) { teks = '● Harga wajar, peluang diterima tinggi'; nada = 'pas'; }
            else { teks = '● Di atas rekomendasi, driver lebih cepat menerima'; nada = 'pas'; }
            catatan.textContent = teks;
            saran.dataset.nada = nada;
        }

        function atur(nilai) {
            nilai = Math.max(min, nilai);
            input.value = TJ.formatRupiah(nilai);
            el.dataset.nilai = String(nilai);
            perbaruiCatatan(nilai);
            document.querySelectorAll('#pilihan-cepat button').forEach(function (b) {
                b.setAttribute('aria-pressed', String(TJ.angkaDari(b.dataset.nilai) === nilai));
            });
        }

        el.querySelectorAll('[data-ubah]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const sekarang = TJ.angkaDari(input.value);
                atur(sekarang + parseInt(btn.dataset.ubah, 10) * langkah);
            });
        });
        input.addEventListener('focus', function () { input.select(); });
        input.addEventListener('input', function () {
            const n = TJ.angkaDari(input.value);
            input.value = n ? TJ.formatRupiah(n) : '';
            perbaruiCatatan(n);
        });
        input.addEventListener('blur', function () { atur(TJ.bulatkan(TJ.angkaDari(input.value), 500)); });
        input.addEventListener('keydown', function (ev) {
            if (ev.key === 'ArrowUp' || ev.key === 'ArrowDown') {
                ev.preventDefault();
                atur(TJ.angkaDari(input.value) + (ev.key === 'ArrowUp' ? langkah : -langkah));
            }
        });

        // Dipanggil peta_init.js setelah jarak diketahui.
        el.setRekomendasi = function (rek, batasBawah) {
            if (batasBawah) { min = batasBawah; el.dataset.min = String(batasBawah); }
            el.dataset.rekomendasi = String(rek);
            atur(rek);
            const wadahCepat = document.getElementById('pilihan-cepat');
            if (!wadahCepat) return;
            wadahCepat.innerHTML = '';
            [0.85, 1, 1.15].forEach(function (f) {
                const nilai = Math.max(min, TJ.bulatkan(rek * f));
                const b = document.createElement('button');
                b.type = 'button';
                b.textContent = TJ.formatRupiah(nilai);
                b.dataset.nilai = String(nilai);
                b.addEventListener('click', function () { atur(nilai); });
                wadahCepat.appendChild(b);
            });
            wadahCepat.hidden = false;
            atur(rek);
        };
    });

    // Kirim angka murni (tanpa "Rp" dan titik) saat form disubmit. Didelegasikan ke document supaya
    // juga berlaku untuk form yang dimuat ulang lewat polling.
    document.addEventListener('submit', function (ev) {
        ev.target.querySelectorAll('[data-penawar] input, [data-rupiah]').forEach(function (inp) {
            inp.value = String(TJ.angkaDari(inp.value));
        });
    }, true);

    /* ---------- Isian rupiah bebas (tawar balik driver) ---------- */
    TJ.pasangRupiah = function (akar) {
        (akar || document).querySelectorAll('[data-rupiah]').forEach(function (inp) {
            if (inp.dataset.rupiahSiap) return;
            inp.dataset.rupiahSiap = '1';
            inp.addEventListener('focus', function () { inp.select(); });
            inp.addEventListener('input', function () {
                const n = TJ.angkaDari(inp.value);
                inp.value = n ? TJ.formatRupiah(n) : '';
            });
        });
    };
    TJ.pasangRupiah(document);

    /* ---------- Hitung mundur kartu tawaran (juga untuk kartu yang dimuat ulang) ---------- */
    function detak() {
        const kini = Date.now();
        document.querySelectorAll('[data-tawaran]').forEach(function (k) {
            if (!k._akhir) k._akhir = kini + parseInt(k.dataset.sisa || '0', 10) * 1000;
            const batas = parseInt(k.dataset.batas || '120', 10);
            const sisa = Math.max(0, Math.ceil((k._akhir - kini) / 1000));
            const teks = k.querySelector('[data-hitung-mundur]');
            if (teks) teks.textContent = Math.floor(sisa / 60) + ':' + String(sisa % 60).padStart(2, '0');
            const cincin = k.querySelector('.cincin .sisa');
            if (cincin) cincin.style.strokeDashoffset = String(169.6 * (1 - sisa / batas));
            k.classList.toggle('hampir-habis', sisa > 0 && sisa <= 20);
            if (sisa === 0 && !k.classList.contains('kedaluwarsa')) {
                k.classList.add('kedaluwarsa');
                const btn = k.querySelector('.tawaran-aksi button');
                if (btn) { btn.disabled = true; btn.textContent = 'Habis'; }
            }
        });
    }
    detak();
    setInterval(detak, 1000);

    /* ---------- Polling umum: elemen [data-poll-url] diperbarui berkala ---------- */
    document.querySelectorAll('[data-poll-url]').forEach(function (el) {
        const url = el.dataset.pollUrl;
        const target = document.getElementById(el.dataset.pollTarget) || el;
        const jeda = (parseInt(el.dataset.pollDetik || '4', 10) || 4) * 1000;
        let tanda = el.dataset.pollTanda || null, sibuk = false;
        function muat() {
            if (sibuk || document.hidden) return;
            sibuk = true;
            fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d || !d.ok) return;
                    if (d.alihkan) { window.location.href = d.alihkan; return; }
                    if (d.muat_ulang) { window.location.reload(); return; }
                    if (d.tanda !== undefined && d.tanda !== tanda) {
                        const pertama = tanda === null;
                        tanda = d.tanda;
                        if (!pertama && d.html !== undefined) {
                            target.innerHTML = d.html;
                            if (TJ.pasangRupiah) TJ.pasangRupiah(target);
                            if (navigator.vibrate) navigator.vibrate(100);
                        }
                    }
                    el.querySelectorAll('[data-poll-jumlah]').forEach(function (j) { if (d.jumlah !== undefined) j.textContent = d.jumlah; });
                })
                .catch(function () {})
                .finally(function () { sibuk = false; });
        }
        setInterval(muat, jeda);
        muat();
    });
})();

// Penumpang: munculkan opsi "naikkan tawaran / batalkan" kalau lama tidak ada driver yang merespons.
(function () {
    'use strict';
    const kotak = document.querySelector('[data-tampil-setelah]');
    if (!kotak) return;
    const jumlah = document.querySelector('[data-poll-jumlah]');
    const mulai = Date.now() + (parseInt(kotak.dataset.tampilSetelah || '0', 10) || 0) * 1000;
    function periksa() {
        const kosong = !jumlah || (parseInt(jumlah.textContent, 10) || 0) === 0;
        kotak.hidden = !(kosong && Date.now() >= mulai);
    }
    periksa();
    setInterval(periksa, 2000);
})();

// Salin teks dari kolom (mis. link bagikan perjalanan).
document.addEventListener('click', function (ev) {
    const b = ev.target.closest('[data-salin]');
    if (!b) return;
    const el = document.querySelector(b.dataset.salin);
    if (!el) return;
    const selesai = function () { const t = b.textContent; b.textContent = 'Tersalin'; setTimeout(function () { b.textContent = t; }, 1500); };
    if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(el.value).then(selesai);
    else { el.select(); try { document.execCommand('copy'); selesai(); } catch (e) { /* abaikan */ } }
});

// Kirim lokasi darurat: tambahkan titik GPS terkini ke pesan WhatsApp bila tersedia.
document.addEventListener('click', function (ev) {
    const a = ev.target.closest('[data-kirim-lokasi]');
    if (!a || !navigator.geolocation || a.dataset.siap) return;
    ev.preventDefault();
    const buka = function (teks) {
        a.dataset.siap = '1';
        a.href = 'https://wa.me/' + a.dataset.wa + '?text=' + encodeURIComponent(teks);
        window.open(a.href, '_blank', 'noopener');
    };
    navigator.geolocation.getCurrentPosition(function (pos) {
        buka(a.dataset.pesan + ' Lokasi saya sekarang: https://maps.google.com/?q=' + pos.coords.latitude.toFixed(6) + ',' + pos.coords.longitude.toFixed(6));
    }, function () { buka(a.dataset.pesan); }, { enableHighAccuracy: true, timeout: 5000 });
});
