// Halaman bagikan perjalanan: perbarui status & posisi driver secara berkala.
(function () {
    'use strict';
    const akar = document.getElementById('bagi');
    if (!akar || !akar.dataset.api) return;
    let penanda = null;
    function peta() { const el = document.querySelector('[data-peta]'); return el && el._peta; }
    function muat() {
        if (document.hidden) return;
        fetch(akar.dataset.api, { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d || !d.ok) return;
                const s = document.getElementById('status-bagi');
                if (s) s.textContent = d.label;
                if (d.status !== akar.dataset.status && ['selesai', 'dibatalkan'].indexOf(d.status) >= 0) {
                    const info = document.getElementById('info-bagi');
                    if (info) info.textContent = 'Perjalanan ini sudah ' + d.label.toLowerCase() + '.';
                }
                const p = peta();
                if (!p || !window.L) return;
                if (d.driver) {
                    if (!penanda) {
                        penanda = L.marker(d.driver, {
                            icon: L.divIcon({ className: '', html: '<div class="penanda driver"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"><path d="M4 16h16M6 16l2-6h8l2 6"/></svg></div>', iconSize: null }),
                            zIndexOffset: 1000, title: 'Posisi driver',
                        }).addTo(p);
                    } else penanda.setLatLng(d.driver);
                } else if (penanda) { penanda.remove(); penanda = null; }
            })
            .catch(function () {});
    }
    setTimeout(muat, 1500);
    setInterval(muat, 8000);
})();
