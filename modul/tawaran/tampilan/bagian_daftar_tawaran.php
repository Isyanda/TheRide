<?php

declare(strict_types=1);

/** Daftar tawaran untuk penumpang (dipakai halaman & endpoint polling). Butuh: $daftarTawaran, $pesanan, $batasDetik. */
?>
<?php if ($daftarTawaran === []): ?>
    <div class="kartu kosong">
        <span class="ikon-kotak netral"><?= ikon('kotak-masuk', 24) ?></span>
        <strong>Belum ada tawaran masuk</strong>
        Driver di sekitar sedang melihat pesananmu. Halaman ini diperbarui otomatis. Kalau lama tidak ada yang menawar, batalkan lalu pesan lagi dengan harga sedikit lebih tinggi.
    </div>
<?php else: ?>
    <div class="daftar-tawaran">
        <?php foreach ($daftarTawaran as $i => $tawaran) {
            $terbaik = $i === 0 && count($daftarTawaran) > 1;
            require __DIR__ . '/bagian_kartu_tawaran.php';
        } ?>
    </div>
<?php endif; ?>
