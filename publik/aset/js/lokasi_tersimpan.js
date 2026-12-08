// Lokasi tersimpan di halaman Pesan:
// - daftar pilihan saat kolom jemput/tujuan diklik (Lokasiku, Rumah, lokasi tersimpan, terakhir dipakai)
// - pintasan chip di bawah kolom rute
// - simpan titik jemput/tujuan sebagai lokasi baru (Kantor, Kampus, dll.)
(function () {
    'use strict';

    const TJ = (window.TawarJalan = window.TawarJalan || {});
    const form = document.getElementById('form-pesan');
    if (!form || !form.dataset.lokasi) return;

    TJ.toast = TJ.toast || function (pesan, jenis) {
        document.querySelectorAll('[data-flash]').forEach(function (f) { f.remove(); });
        const el = document.createElement('div');
        el.className = 'flash flash-' + (jenis || 'info');
        el.setAttribute('role', 'status');
        el.setAttribute('data-flash', '');
        el.innerHTML = '<span class="flash-ikon"></span><span></span>';
        el.querySelector('span:last-child').textContent = pesan;
        document.body.appendChild(el);
        setTimeout(function () { el.remove(); }, 5000);
    };

    let data;
    try { data = JSON.parse(form.dataset.lokasi); } catch (e) { return; }
    data.tersimpan = data.tersimpan || [];
    data.terakhir = data.terakhir || [];

    const csrf = (form.querySelector('input[name="csrf"]') || {}).value || '';
    const wadahChip = form.querySelector('[data-pintasan]');
    const kotakSimpan = form.querySelector('[data-simpan-lokasi]');
    const IKON = {
        lokasiku: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M2 12h3M19 12h3M12 2v3M12 19v3"/><circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="3"/></svg>',
        rumah: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>',
        simpan: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>',
        jam: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>',
        tambah: '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
    };

    function teks(s) { const d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
    function api() { return TJ.formPesan; }
    function pakai(nama, l) {
        if (!api()) return;
        api().atur(nama, [l.lat, l.lng], l.alamat || l.nama);
        tutupSemua();
    }

    /* ---------- Daftar pilihan di bawah kolom ---------- */
    const daftar = {};
    form.querySelectorAll('.isian-lokasi').forEach(function (w) {
        const nama = w.dataset.titik;
        const input = w.querySelector('input.masukan');
        const ul = document.createElement('ul');
        ul.className = 'saran-alamat saran-tersimpan';
        ul.setAttribute('role', 'listbox');
        ul.hidden = true;
        w.appendChild(ul);
        daftar[nama] = ul;

        input.addEventListener('focus', function () { isiDaftar(nama); });
        input.addEventListener('input', function () { ul.hidden = input.value.trim().length > 0; });
        input.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') ul.hidden = true; });
        // pilih dengan mousedown supaya terjadi sebelum kolom kehilangan fokus
        ul.addEventListener('mousedown', function (ev) {
            const li = ev.target.closest('li[data-i]');
            if (!li) return;
            ev.preventDefault();
            const item = ul._item[+li.dataset.i];
            if (item.aksi) item.aksi(); else pakai(nama, item);
        });
        input.addEventListener('blur', function () { setTimeout(function () { ul.hidden = true; }, 120); });
    });

    function isiDaftar(nama) {
        const ul = daftar[nama];
        const item = [];
        if (nama === 'jemput') {
            item.push({ kelompok: 'cepat', ikon: 'lokasiku', judul: 'Lokasiku sekarang', ket: 'Pakai GPS perangkat ini', aksi: function () {
                const tombol = form.querySelector('[data-lokasi-saya]');
                if (tombol) tombol.click();
                tutupSemua();
            } });
        }
        if (data.rumah) item.push(Object.assign({ kelompok: 'tersimpan', ikon: 'rumah', judul: 'Rumah', ket: data.rumah.alamat }, data.rumah));
        data.tersimpan.forEach(function (l) { item.push(Object.assign({ kelompok: 'tersimpan', ikon: 'simpan', judul: l.nama, ket: l.alamat }, l)); });
        data.terakhir.forEach(function (l) { item.push(Object.assign({ kelompok: 'terakhir', ikon: 'jam', judul: l.alamat.split(',')[0], ket: l.alamat }, l)); });
        if (!data.rumah) item.push({ kelompok: 'tambah', ikon: 'rumah', judul: 'Atur alamat rumah', ket: 'Simpan di Profil supaya tinggal sekali klik', aksi: function () { window.location.href = '?m=akun&a=profil'; } });

        ul._item = item;
        let html = '', kelompokLalu = '';
        const LABEL = { tersimpan: 'Lokasi tersimpan', terakhir: 'Terakhir dipakai' };
        item.forEach(function (it, i) {
            if (it.kelompok !== kelompokLalu && LABEL[it.kelompok]) html += '<li class="saran-judul" aria-hidden="true">' + LABEL[it.kelompok] + '</li>';
            kelompokLalu = it.kelompok;
            html += '<li role="option" data-i="' + i + '" class="saran-' + it.kelompok + '"><span class="saran-ikon">' + IKON[it.ikon] + '</span>'
                + '<strong>' + teks(it.judul) + '</strong><span>' + teks(it.ket) + '</span></li>';
        });
        ul.innerHTML = html;
        Object.keys(daftar).forEach(function (k) { daftar[k].hidden = k !== nama; });
        ul.hidden = item.length === 0;
    }

    function tutupSemua() { Object.keys(daftar).forEach(function (k) { daftar[k].hidden = true; }); sinkronKelas(); }

    /** Tandai grup rute saat daftar terbuka: kolom lain disembunyikan dan daftar dipaksa di lapisan teratas. */
    const grup = form.querySelector('.grup-rute');
    function sinkronKelas() {
        Object.keys(daftar).forEach(function (k) {
            const buka = !daftar[k].hidden;
            daftar[k].parentElement.classList.toggle('saran-terbuka', buka);
            if (grup) grup.classList.toggle('mencari-' + k, buka);
        });
    }
    // Pantau perubahan atribut hidden dari mana pun (fokus, ketik, blur, pilih)
    if (window.MutationObserver) {
        const pantau = new MutationObserver(sinkronKelas);
        Object.keys(daftar).forEach(function (k) { pantau.observe(daftar[k], { attributes: true, attributeFilter: ['hidden'] }); });
    }

    /* ---------- Chip pintasan ---------- */
    function gambarChip() {
        if (!wadahChip) return;
        const semua = (data.rumah ? [data.rumah] : []).concat(data.tersimpan).slice(0, 4);
        let html = semua.map(function (l, i) {
            return '<button type="button" class="chip-titik" data-chip="' + i + '" title="' + teks(l.alamat) + '">'
                + (i === 0 && data.rumah ? IKON.rumah : IKON.simpan) + '<span>' + teks(l.nama) + '</span></button>';
        }).join('');
        html += '<button type="button" class="chip-titik chip-simpan" data-chip-simpan>' + IKON.tambah + '<span>Simpan lokasi</span></button>';
        wadahChip.innerHTML = html;
        wadahChip._semua = semua;
    }
    if (wadahChip) {
        wadahChip.addEventListener('click', function (ev) {
            const b = ev.target.closest('button');
            if (!b) return;
            if (b.hasAttribute('data-chip-simpan')) { bukaSimpan(); return; }
            const l = wadahChip._semua[+b.dataset.chip];
            if (!l || !api()) return;
            const t = api().titik();
            pakai(t.jemput && api().aktif() === 'tujuan' ? 'tujuan' : (t.jemput ? 'tujuan' : 'jemput'), l);
        });
    }

    /* ---------- Simpan titik sebagai lokasi ---------- */
    let targetSimpan = 'jemput';
    function bukaSimpan() {
        if (!kotakSimpan || !api()) return;
        const t = api().titik();
        const aktif = api().aktif();
        targetSimpan = t[aktif] ? aktif : (t.tujuan ? 'tujuan' : 'jemput');
        if (!t[targetSimpan]) {
            TJ.toast('Pilih titik jemput atau tujuan dulu, lalu simpan.');
            return;
        }
        kotakSimpan.querySelector('[data-simpan-target]').textContent = targetSimpan === 'jemput' ? 'titik jemput' : 'tujuan';
        kotakSimpan.hidden = false;
        kotakSimpan.querySelector('[data-simpan-nama]').focus();
    }
    function kirimSimpan(nama) {
        nama = (nama || '').trim();
        if (nama.length < 2) { kotakSimpan.querySelector('[data-simpan-nama]').focus(); return; }
        const ll = api().titik()[targetSimpan];
        const fd = new FormData();
        fd.append('csrf', csrf);
        fd.append('nama', nama);
        fd.append('alamat', form.querySelector('#' + targetSimpan).value);
        fd.append('lat', ll[0]);
        fd.append('lng', ll[1]);
        fetch(form.dataset.urlSimpanLokasi, { method: 'POST', body: fd, headers: { 'X-CSRF-Token': csrf } })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                TJ.toast(j.pesan || (j.ok ? 'Tersimpan.' : 'Gagal menyimpan.'), j.ok ? 'sukses' : 'galat');
                if (j.ok) {
                    data.tersimpan = j.lokasi || data.tersimpan;
                    kotakSimpan.hidden = true;
                    kotakSimpan.querySelector('[data-simpan-nama]').value = '';
                    gambarChip();
                }
            })
            .catch(function () { TJ.toast('Gagal menyimpan. Periksa koneksi.', 'galat'); });
    }
    if (kotakSimpan) {
        kotakSimpan.addEventListener('click', function (ev) {
            const b = ev.target.closest('button');
            if (!b) return;
            if (b.dataset.nama) kirimSimpan(b.dataset.nama);
            else if (b.hasAttribute('data-simpan-kirim')) kirimSimpan(kotakSimpan.querySelector('[data-simpan-nama]').value);
            else if (b.hasAttribute('data-simpan-batal')) kotakSimpan.hidden = true;
        });
        kotakSimpan.querySelector('[data-simpan-nama]').addEventListener('keydown', function (ev) {
            if (ev.key === 'Enter') { ev.preventDefault(); kirimSimpan(ev.target.value); }
        });
    }

    gambarChip();
})();
