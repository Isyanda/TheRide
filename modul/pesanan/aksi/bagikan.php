<?php

declare(strict_types=1);

/** Membuat link "Bagikan perjalanan" (hanya-baca, token acak) untuk keluarga/teman. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_pesanan.php';

wajib_masuk('penumpang');
$halaman = url('pesanan', 'perjalanan');
wajib_post_csrf($halaman);

try {
    $token = token_bagi_pesanan((int) ($_POST['id_pesanan'] ?? 0), (int) $_SESSION['pengguna']['id']);
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $halaman);
}
if ($token === null) {
    kembali_galat('Pesanan tidak ditemukan.', $halaman);
}
flash_sukses('Link perjalanan siap dibagikan.');
alihkan($halaman . '#keamanan');
