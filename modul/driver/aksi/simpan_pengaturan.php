<?php

declare(strict_types=1);

/** Menyimpan pengaturan kerja driver: radius order dan mode arah pulang. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_driver.php';

wajib_masuk('driver');
$beranda = url('driver', 'beranda');
wajib_post_csrf($beranda);

$radius = (float) ($_POST['radius_km'] ?? 3);
if ($radius < 1 || $radius > 5) {
    kembali_galat('Radius order harus 1 sampai 5 km.', $beranda);
}
$arahPulang = !empty($_POST['arah_pulang']);
if ($arahPulang && ($_SESSION['pengguna']['alamat_lat'] ?? null) === null) {
    kembali_galat('Isi alamat rumah di Profil dulu untuk memakai mode arah pulang.', url('akun', 'profil'));
}

try {
    simpan_pengaturan_driver((int) $_SESSION['pengguna']['id'], $radius, $arahPulang);
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $beranda);
}
flash_sukses('Pengaturan disimpan: radius ' . rtrim(rtrim(number_format($radius, 1, ',', ''), '0'), ',') . ' km' . ($arahPulang ? ', mode arah pulang aktif.' : '.'));
alihkan($beranda);
