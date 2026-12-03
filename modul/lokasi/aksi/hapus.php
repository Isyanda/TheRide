<?php

declare(strict_types=1);

/** Hapus satu lokasi tersimpan (dari halaman Profil). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_lokasi.php';

wajib_masuk('penumpang');
$halamanProfil = url('akun', 'profil');
wajib_post_csrf($halamanProfil);

try {
    $ok = hapus_lokasi_tersimpan((int) $_SESSION['pengguna']['id'], (int) ($_POST['id'] ?? 0));
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $halamanProfil);
}
if (!$ok) {
    kembali_galat('Lokasi tidak ditemukan.', $halamanProfil);
}
flash_sukses('Lokasi tersimpan dihapus.');
alihkan($halamanProfil);
