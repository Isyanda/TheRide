<?php

declare(strict_types=1);

/**
 * Komponen kartu satu tawaran driver.
 * Butuh: $tawaran (baris daftar_tawaran_pesanan()), $pesanan, $batasDetik (int), $terbaik (bool, opsional)
 */

$terbaik ??= false;
$hargaPenumpang = (int) $pesanan['harga_tawaran'];
$selisih = (int) $tawaran['harga'] - $hargaPenumpang;
$sisa = max(0, (int) ($tawaran['sisa_detik'] ?? $batasDetik));
$layananTawaran = info_layanan($tawaran['layanan'] ?? $pesanan['layanan']);
$jarakJemput = ($tawaran['driver_lat'] ?? null) !== null
    ? jarak_km((float) $tawaran['driver_lat'], (float) $tawaran['driver_lng'], (float) $pesanan['jemput_lat'], (float) $pesanan['jemput_lng'])
    : null;
$eta = $jarakJemput !== null ? perkiraan_menit($jarakJemput, $layananTawaran['kode']) : null;
$tawarBalik = ($tawaran['jenis'] ?? '') === 'tawar' && $selisih > 0;
?>
<article class="tawaran<?= $terbaik ? ' terbaik' : '' ?><?= $tawarBalik ? ' tawar-balik' : ' terima-harga' ?>" data-tawaran data-sisa="<?= $sisa ?>" data-batas="<?= (int) $batasDetik ?>">
    <span class="tawaran-foto" aria-hidden="true">
        <svg class="cincin" viewBox="0 0 58 58"><circle class="jejak" cx="29" cy="29" r="27"/><circle class="sisa" cx="29" cy="29" r="27" stroke-dasharray="169.6" stroke-dashoffset="<?= round(169.6 * (1 - $sisa / max(1, (int) $batasDetik)), 1) ?>"/></svg>
        <?= avatar((string) $tawaran['driver'], $tawaran['foto'] ?? null) ?>
    </span>
    <div class="tawaran-driver">
        <div class="tawaran-nama">
            <strong><?= e($tawaran['driver']) ?></strong>
            <span class="rating"><?= ikon('bintang', 13) ?><?= e(number_format((float) $tawaran['rating'], 1, ',', '')) ?></span>
            <span class="label-jenis <?= $tawarBalik ? 'tawar' : 'terima' ?>"><?= $tawarBalik ? 'Tawar balik' : 'Menerima hargamu' ?></span>
            <?php if ($terbaik): ?><span class="label-terbaik">Harga terendah</span><?php endif; ?>
        </div>
        <div class="info-baris">
            <span><?= ikon($layananTawaran['kode'], 15) ?><?= e(trim($tawaran['merek'] . ' · ' . $tawaran['warna'], ' ·')) ?> · <?= e($tawaran['plat']) ?></span>
            <span><?= ikon('navigasi', 14) ?><?= $eta !== null ? e(number_format($jarakJemput, 1, ',', '')) . ' km · tiba ± ' . $eta . ' mnt' : 'Jarak belum diketahui' ?></span>
            <span><?= ikon('rute', 14) ?><?= (int) ($tawaran['perjalanan'] ?? 0) ?> perjalanan</span>
            <span class="waktu-sisa"><?= ikon('jam', 14) ?><b data-hitung-mundur><?= intdiv($sisa, 60) ?>:<?= str_pad((string) ($sisa % 60), 2, '0', STR_PAD_LEFT) ?></b></span>
        </div>
    </div>
    <div class="tawaran-harga">
        <strong class="harga-tiket"><?= e(format_rupiah((int) $tawaran['harga'])) ?></strong>
        <?php if ($selisih === 0): ?>
            <span class="sama">Sesuai tawaranmu</span>
        <?php else: ?>
            <span class="naik"><?= $selisih > 0 ? '+' : '−' ?><?= e(format_rupiah(abs($selisih))) ?> dari tawaranmu</span>
        <?php endif; ?>
    </div>
    <form class="tawaran-aksi" method="post" action="<?= e(url('tawaran', 'aksi_pilih')) ?>">
        <?= input_csrf() ?>
        <input type="hidden" name="id_tawaran" value="<?= (int) $tawaran['id'] ?>">
        <button class="tombol <?= $terbaik ? 'tombol-aksi' : 'tombol-sekunder' ?>" type="submit">Pilih</button>
    </form>
</article>
