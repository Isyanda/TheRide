<?php

declare(strict_types=1);

/**
 * Kartu satu order penumpang untuk driver.
 * Butuh: $order (baris dari pesanan_sekitar()), $batasDetik (int).
 */

$batasDetik ??= 120;
$idOrder = (int) $order['id'];
$harga = (int) $order['harga_tawaran'];
$jarakKm = (float) $order['jarak_km'];
$jarakJemput = $order['jarak_jemput_km'] !== null ? (float) $order['jarak_jemput_km'] : null;
$sudahMenawar = !empty($order['id_tawaran_saya']) && (int) ($order['sisa_tawaran_saya'] ?? 0) > 0;
$sisaSaya = max(0, (int) ($order['sisa_tawaran_saya'] ?? 0));
$saranTawar = $harga + max(1000, (int) round($harga * 0.15, -3));
?>
<article class="order<?= $sudahMenawar ? ' sudah-menawar' : '' ?>" id="order-<?= $idOrder ?>" data-order-id="<?= $idOrder ?>">
    <div class="order-kepala">
        <?= avatar((string) $order['nama_penumpang'], $order['foto_penumpang'] ?? null, 'avatar-kecil avatar-netral') ?>
        <div><strong><?= e($order['nama_penumpang']) ?></strong>
            <span class="rating"><?= ikon('bintang', 12) ?><?= e(number_format((float) ($order['rating_penumpang_akun'] ?? 5), 1, ',', '')) ?></span>
            <span class="redup">· <?= (int) $order['menit_lalu'] < 1 ? 'baru saja' : (int) $order['menit_lalu'] . ' menit lalu' ?></span></div>
        <span style="margin-left:auto"><?= lencana_layanan($order['layanan'] ?? 'mobil') ?></span>
    </div>
    <div class="order-isi">
        <ul class="rute">
            <li><small>Jemput<?= $jarakJemput !== null ? ' · ' . e(number_format($jarakJemput, 1, ',', '')) . ' km darimu' : '' ?></small><?= e($order['jemput']) ?></li>
            <li><small>Tujuan</small><?= e($order['tujuan']) ?></li>
        </ul>
        <div class="order-harga">
            <strong class="harga-tiket"><?= e(format_rupiah($harga)) ?></strong>
            <span>Tawaran penumpang</span>
        </div>
        <div class="info-baris">
            <span><?= ikon('rute', 15) ?><?= e(number_format($jarakKm, 1, ',', '')) ?> km perjalanan</span>
            <?php if ($jarakKm > 0): ?><span><?= ikon('dompet', 15) ?><?= e(format_rupiah((int) round($harga / $jarakKm, -2))) ?>/km</span><?php endif; ?>
            <span><?= ikon('label', 15) ?>Tunai</span>
            <a href="https://www.google.com/maps/dir/?api=1&amp;origin=<?= e($order['jemput_lat'] . ',' . $order['jemput_lng']) ?>&amp;destination=<?= e($order['tujuan_lat'] . ',' . $order['tujuan_lng']) ?>&amp;travelmode=driving" target="_blank" rel="noopener"><?= ikon('peta', 15) ?>Lihat rute</a>
        </div>
    </div>

    <?php if ($sudahMenawar): ?>
    <div class="order-status-tawaran">
        <?= ikon('jam', 16) ?>
        <span>Tawaranmu <strong><?= e(format_rupiah((int) $order['harga_tawaran_saya'])) ?></strong> menunggu dipilih penumpang
            · sisa <b class="angka" data-hitung-mundur-order data-sisa="<?= $sisaSaya ?>"><?= intdiv($sisaSaya, 60) ?>:<?= str_pad((string) ($sisaSaya % 60), 2, '0', STR_PAD_LEFT) ?></b></span>
    </div>
    <?php endif; ?>

    <div class="order-aksi">
        <form method="post" action="<?= e(url('tawaran', 'aksi_terima')) ?>" data-aksi-order>
            <?= input_csrf() ?>
            <input type="hidden" name="id_pesanan" value="<?= $idOrder ?>">
            <button class="tombol tombol-utama tombol-penuh" type="submit"><?= ikon('centang', 16) ?> <?= $sudahMenawar && $order['jenis_tawaran_saya'] === 'terima' ? 'Sudah diterima' : 'Terima ' . e(format_rupiah($harga)) ?></button>
        </form>
        <form class="order-tawar" method="post" action="<?= e(url('tawaran', 'aksi_kirim')) ?>" data-aksi-order>
            <?= input_csrf() ?>
            <input type="hidden" name="id_pesanan" value="<?= $idOrder ?>">
            <label class="sr-only" for="tawar-<?= $idOrder ?>">Harga tawaranmu untuk order <?= $idOrder ?></label>
            <input class="masukan" id="tawar-<?= $idOrder ?>" name="harga" type="text" inputmode="numeric" data-rupiah
                   value="<?= e(format_rupiah($sudahMenawar && $order['jenis_tawaran_saya'] === 'tawar' ? (int) $order['harga_tawaran_saya'] : $saranTawar)) ?>">
            <button class="tombol tombol-sekunder" type="submit"><?= $sudahMenawar ? 'Ubah tawaran' : 'Tawar balik' ?></button>
        </form>
        <form class="tawar-cepat" method="post" action="<?= e(url('tawaran', 'aksi_kirim')) ?>">
            <?= input_csrf() ?>
            <input type="hidden" name="id_pesanan" value="<?= $idOrder ?>">
            <span class="redup kecil">Tawar cepat</span>
            <?php foreach ([2000, 5000, 10000] as $tambah): ?>
            <button class="chip-tawar" type="submit" name="harga" value="<?= $harga + $tambah ?>" title="Tawar <?= e(format_rupiah($harga + $tambah)) ?>">+<?= e(number_format($tambah / 1000, 0)) ?>rb</button>
            <?php endforeach; ?>
            <button class="chip-lewati" type="button" data-lewati="<?= $idOrder ?>">Lewati</button>
        </form>
    </div>
</article>
