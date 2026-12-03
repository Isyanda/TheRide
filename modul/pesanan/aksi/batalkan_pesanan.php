<?php

declare(strict_types=1);

/** Memproses pembatalan pesanan oleh penumpang atau driver. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_pesanan.php';

wajib_masuk();
$peran = pengguna_memiliki_peran('driver') ? 'driver' : 'penumpang';
$kembali = $peran === 'driver' ? url('pesanan', 'perjalanan') : url('tawaran', 'masuk');
wajib_post_csrf($kembali);

$alasan = mb_substr(trim((string) ($_POST['alasan'] ?? '')), 0, 160);
if ($alasan === '') {
    kembali_galat('Pilih alasan pembatalan dulu.', $kembali);
}

try {
    $ok = batalkan_pesanan((int) ($_POST['id_pesanan'] ?? 0), (int) $_SESSION['pengguna']['id'], $peran, $alasan);
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $kembali);
}
if (!$ok) {
    kembali_galat('Pesanan ini sudah tidak bisa dibatalkan.', $kembali);
}

flash_sukses('Pesanan dibatalkan.');
alihkan($peran === 'driver' ? url('driver', 'beranda') : url('pesanan', 'buat'));
