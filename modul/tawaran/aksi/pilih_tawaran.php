<?php

declare(strict_types=1);

/** Memproses pilihan tawaran oleh penumpang. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_tawaran.php';

wajib_masuk('penumpang');
$halamanTawaran = url('tawaran', 'masuk');
wajib_post_csrf($halamanTawaran);

try {
    $galat = pilih_tawaran((int) ($_POST['id_tawaran'] ?? 0), (int) $_SESSION['pengguna']['id'], (int) (konfigurasi_aplikasi()['batas_waktu_tawaran_detik'] ?? 120));
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $halamanTawaran);
}
if ($galat !== null) {
    kembali_galat($galat, $halamanTawaran);
}

flash_sukses('Driver dipilih! Driver sedang menuju lokasi jemputmu.');
alihkan(url('pesanan', 'perjalanan'));
