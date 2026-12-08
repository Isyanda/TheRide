<?php

declare(strict_types=1);

/** Peta driver: posisi driver dan order penumpang di sekitar (data asli). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';

wajib_masuk('driver');
require_once dirname(__DIR__, 2) . '/pesanan/data/kueri_pesanan.php';

try {
    $d = konteks_driver();
    if (pesanan_aktif($d['id'], 'driver')) {
        alihkan(url('pesanan', 'perjalanan'));
    }
    $konfig = konfigurasi_aplikasi();
    $radius = rtrim(rtrim(number_format($d['radius'], 1, '.', ''), '0'), '.');
    $batasDetik = (int) ($konfig['batas_waktu_tawaran_detik'] ?? 120);
    $online = $d['status']['online'];
    $daftarOrder = order_untuk_driver($d, $batasDetik);
} catch (Throwable $e) {
    $_SESSION['flash'] = ['jenis' => 'galat', 'pesan' => pesan_galat_db($e)];
    alihkan(url('driver', 'beranda'));
}

$layananDriver = $d['layanan'];
$posisiDriver = $d['status']['lat'] !== null ? [$d['status']['lat'], $d['status']['lng']]
    : ($daftarOrder ? [(float) $daftarOrder[0]['jemput_lat'], (float) $daftarOrder[0]['jemput_lng']] : null);

mulai_halaman('Peta order', ['peran' => 'driver', 'aktif' => 'peta', 'peta' => 'leaflet', 'kelas_body' => 'halaman-peta']);
?>
<div class="layar-peta" data-api-order="<?= e(url('peta', 'api_pesanan_sekitar')) ?>" data-interval="<?= (int) ($konfig['interval_polling_detik'] ?? 5) ?>">
    <?= input_csrf() ?>
    <?php
    $petaId = 'peta-driver';
    $petaMode = 'order';
    $petaPusat = $posisiDriver;
    $petaData = [
        'driver' => $d['status']['lat'] !== null ? $posisiDriver : null,
        'radius_km' => $radius,
        'jenis' => $layananDriver['kode'],
        'order' => array_map(fn ($o) => [
            'id' => (int) $o['id'],
            'lat' => (float) $o['jemput_lat'],
            'lng' => (float) $o['jemput_lng'],
            'label' => format_rupiah((int) $o['harga_tawaran']),
            'judul' => $o['jemput'] . ' → ' . $o['tujuan'],
        ], $daftarOrder),
    ];
    require __DIR__ . '/bagian_peta.php';
    ?>
    <section class="panel-peta" aria-labelledby="judul-peta-order">
        <div class="panel-kepala">
            <h1 id="judul-peta-order">Order <?= e(nama_layanan_kecil($layananDriver['nama'])) ?> di sekitar</h1>
            <p><?= $online ? count($daftarOrder) . ' order' . ($d['status']['lat'] !== null ? ' dalam radius ' . $radius . ' km' : '') . '. Klik label harga di peta untuk melompat ke ordernya.' : 'Kamu sedang offline. Nyalakan status online di beranda.' ?></p>
        </div>
        <div class="panel-gulir">
            <div class="panel-bagian" id="daftar-order" aria-live="polite">
                <?php require dirname(__DIR__, 3) . '/templat/bagian_daftar_order.php'; ?>
            </div>
        </div>
    </section>
</div>
<?php
selesai_halaman(['tawar.js', 'peta_init.js', 'polling_lokasi.js']);
