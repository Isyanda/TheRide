<?php

declare(strict_types=1);

/** Isi daftar order untuk driver (dipakai halaman beranda & endpoint api_pesanan_sekitar). Butuh: $daftarOrder, $online, $batasDetik, $layananDriver. */
?>
<?php if (!$online): ?>
    <div class="kartu kosong">
        <span class="ikon-kotak netral"><?= ikon('sinyal', 24) ?></span>
        <strong>Kamu sedang offline</strong>
        Nyalakan status online di atas untuk melihat order.
    </div>
<?php elseif ($daftarOrder === []): ?>
    <div class="kartu kosong">
        <span class="ikon-kotak netral"><?= ikon('kotak-masuk', 24) ?></span>
        <strong>Belum ada order <?= e(nama_layanan_kecil($layananDriver['nama'])) ?> di sekitarmu</strong>
        Halaman ini memeriksa order baru setiap beberapa detik. Coba bergerak ke area ramai seperti kampus, stasiun, atau mal.
    </div>
<?php else: ?>
    <?php foreach ($daftarOrder as $order) { require __DIR__ . '/bagian_order.php'; } ?>
<?php endif; ?>
