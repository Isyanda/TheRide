<?php

declare(strict_types=1);

/**
 * Halaman publik hanya-baca untuk keluarga/teman: status perjalanan, driver, plat, dan posisi driver.
 * Diakses lewat token acak dari tombol "Bagikan perjalanan"; tidak perlu login.
 */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__, 2) . '/pesanan/data/kueri_pesanan.php';

$token = (string) ($_GET['t'] ?? '');
try {
    $p = pesanan_dari_token($token);
} catch (Throwable $e) {
    $p = null;
}
header('X-Robots-Tag: noindex');
header('Referrer-Policy: no-referrer');

if (!$p) {
    http_response_code(404);
    mulai_halaman('Link tidak ditemukan');
    echo '<div class="wadah" style="padding:48px 0"><div class="kartu kosong"><strong>Link perjalanan tidak ditemukan</strong>Link mungkin salah ketik atau sudah tidak berlaku.</div></div>';
    selesai_halaman();
    return;
}

[$label, $warna] = label_status($p['status']);
$aktif = in_array($p['status'], STATUS_AKTIF, true);
$namaDepan = explode(' ', (string) $p['nama_penumpang'])[0];

mulai_halaman('Perjalanan ' . $namaDepan, ['peta' => 'leaflet', 'pita' => [
    'sapaan' => 'Dibagikan oleh ' . $namaDepan,
    'judul' => 'Pantau perjalanan ' . $namaDepan,
    'keterangan' => 'Halaman ini hanya bisa dilihat, diperbarui otomatis tiap beberapa detik.',
]]);
?>
<div class="wadah" id="bagi" data-api="<?= e(url('bagi', 'api', ['t' => $token])) ?>" data-status="<?= e($p['status']) ?>">
    <div class="tata-dua">
        <section class="kartu">
            <div class="peta-bingkai" style="height:380px;border:0;border-radius:var(--radius-kartu) var(--radius-kartu) 0 0">
                <?php
                $petaId = 'peta-bagi';
                $petaMode = 'rute';
                $petaPusat = [(float) $p['jemput_lat'], (float) $p['jemput_lng']];
                $petaData = [
                    'jemput' => [(float) $p['jemput_lat'], (float) $p['jemput_lng']],
                    'tujuan' => [(float) $p['tujuan_lat'], (float) $p['tujuan_lng']],
                ];
                require dirname(__DIR__, 2) . '/peta/tampilan/bagian_peta.php';
                ?>
            </div>
            <div class="kartu-isi">
                <ul class="rute">
                    <li><small>Jemput</small><?= e($p['jemput']) ?></li>
                    <li><small>Tujuan</small><?= e($p['tujuan']) ?></li>
                </ul>
            </div>
        </section>
        <aside class="kartu">
            <div class="kartu-kepala"><div><h2>Status</h2><p>Pesanan #<?= (int) $p['id'] ?></p></div>
                <span class="lencana lencana-<?= e($warna) ?>" id="status-bagi"><?= e($label) ?></span></div>
            <?php if ($p['nama_driver']): ?>
            <div class="lawan-kartu">
                <?= avatar((string) $p['nama_driver'], $p['foto_driver'] ?? null, 'avatar-besar') ?>
                <div><strong><?= e($p['nama_driver']) ?></strong>
                    <span class="rating"><?= ikon('bintang', 14) ?><?= e(number_format((float) $p['rating_driver_akun'], 1, ',', '')) ?></span></div>
            </div>
            <div class="kendaraan-gambar" style="padding-top:0">
                <span class="plat"><?= e($p['plat'] ?: '–') ?></span>
                <span class="kecil redup"><?= e(trim($p['merek'] . ' · ' . $p['warna'], ' ·')) ?></span>
            </div>
            <?php endif; ?>
            <div class="kartu-isi" style="border-top:1px solid var(--warna-garis-lembut)">
                <p class="kecil redup" id="info-bagi"><?= $aktif ? 'Posisi driver ditandai di peta dan diperbarui otomatis.' : 'Perjalanan ini sudah ' . e(strtolower($label)) . '.' ?></p>
                <a class="tombol tombol-sos tombol-penuh" href="tel:112"><?= ikon('telepon', 16) ?> Darurat · 112</a>
            </div>
        </aside>
    </div>
</div>
<?php
selesai_halaman(['peta_init.js', 'bagi.js']);
