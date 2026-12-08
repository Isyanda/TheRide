<?php

declare(strict_types=1);

/**
 * Validasi bersama untuk aksi tawaran driver (terima harga / tawar balik).
 * Mengembalikan [konteksDriver, pesanan]; menghentikan aksi bila tidak memenuhi syarat.
 */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__, 2) . '/pesanan/data/kueri_pesanan.php';
require_once dirname(__DIR__) . '/data/kueri_tawaran.php';

function siapkan_aksi_tawaran(): array
{
    wajib_masuk('driver');
    $beranda = url('driver', 'beranda');
    ingin_json() ? api_wajib_post_csrf() : wajib_post_csrf($beranda);

    $d = konteks_driver();
    if (!$d['lengkap']) {
        balas_aksi(false, 'Lengkapi data kendaraan dulu sebelum menerima order.', url('akun', 'profil'));
    }
    if (!$d['status']['online']) {
        balas_aksi(false, 'Nyalakan status online dulu.', $beranda);
    }
    if (!$d['aktif']) {
        balas_aksi(false, 'Akunmu belum terverifikasi admin, jadi belum bisa menerima order.', url('akun', 'profil'));
    }
    if (pesanan_aktif($d['id'], 'driver')) {
        balas_aksi(false, 'Selesaikan perjalananmu yang sedang berjalan dulu.', url('pesanan', 'perjalanan'));
    }
    $pesanan = ambil_pesanan((int) ($_POST['id_pesanan'] ?? 0));
    if (!$pesanan || $pesanan['status'] !== 'menunggu') {
        balas_aksi(false, 'Order ini sudah tidak tersedia.', $beranda);
    }
    if (!in_array($pesanan['layanan'], $d['dilayani'], true)) {
        balas_aksi(false, 'Order ini untuk layanan ' . nama_layanan_kecil(info_layanan($pesanan['layanan'])['nama']) . ', tidak sesuai kendaraanmu.', $beranda);
    }
    return [$d, $pesanan];
}
