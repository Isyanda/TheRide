// Admin: perbesar foto dokumen (lightbox) tanpa meninggalkan halaman.
(function () {
    'use strict';
    let dialog = null;
    function buka(src, judul) {
        if (!dialog) {
            dialog = document.createElement('dialog');
            dialog.className = 'lightbox';
            dialog.innerHTML = '<figure><img alt=""><figcaption></figcaption></figure><button type="button" class="lightbox-tutup" aria-label="Tutup">×</button>';
            dialog.addEventListener('click', function (ev) { if (ev.target === dialog || ev.target.closest('.lightbox-tutup')) dialog.close(); });
            document.body.appendChild(dialog);
        }
        dialog.querySelector('img').src = src;
        dialog.querySelector('img').alt = judul || 'Dokumen';
        dialog.querySelector('figcaption').textContent = judul || '';
        dialog.showModal();
    }
    document.addEventListener('click', function (ev) {
        const a = ev.target.closest('[data-lightbox]');
        if (!a || !window.HTMLDialogElement) return;
        ev.preventDefault();
        buka(a.href, a.dataset.judul);
    });
})();
