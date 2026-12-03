<?php

declare(strict_types=1);

/** Penumpang menaikkan tawaran karena belum ada driver yang merespons. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_pesanan.php';

wajib_masuk('penumpang');
$halaman = url('tawaran', 'masuk');
wajib_post_csrf($halaman);

$id = (int) ($_POST['id_pesanan'] ?? 0);
$harga = (int) preg_replace('/\D+/', '', (string) ($_POST['harga'] ?? ''));

try {
    $p = ambil_pesanan($id);
    if (!$p || (int) $p['id_penumpang'] !== (int) $_SESSION['pengguna']['id'] || $p['status'] !== 'menunggu') {
        kembali_galat('Pesanan ini sudah tidak menunggu driver.', url('pesanan', 'buat'));
    }
    $lama = (int) $p['harga_tawaran'];
    $layanan = info_layanan($p['layanan']);
    $rekomendasi = max((int) $layanan['tarif_minimum'], (int) round((float) $p['jarak_km'] * (int) $layanan['tarif_per_km'], -3));
    if ($harga <= $lama) {
        kembali_galat('Tawaran baru harus lebih tinggi dari ' . format_rupiah($lama) . '.', $halaman);
    }
    if ($harga > $rekomendasi * 5) {
        kembali_galat('Tawaran terlalu tinggi dibanding harga wajar ' . format_rupiah($rekomendasi) . '.', $halaman);
    }
    if (!naikkan_tawaran($id, (int) $_SESSION['pengguna']['id'], $harga)) {
        kembali_galat('Tawaran gagal dinaikkan. Muat ulang halaman.', $halaman);
    }
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $halaman);
}

flash_sukses('Tawaran dinaikkan jadi ' . format_rupiah($harga) . '. Driver di sekitar melihat harga barumu.');
alihkan($halaman);
