<?php

declare(strict_types=1);

/** Memberi rating untuk lawan perjalanan setelah selesai. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_pesanan.php';

wajib_masuk();
$peran = pengguna_memiliki_peran('driver') ? 'driver' : 'penumpang';
$id = (int) ($_POST['id_pesanan'] ?? 0);
$kembali = url('pesanan', 'perjalanan', ['id' => $id]);
wajib_post_csrf($kembali);

$nilai = (int) ($_POST['nilai'] ?? 0);
if ($nilai < 1 || $nilai > 5) {
    kembali_galat('Pilih 1 sampai 5 bintang.', $kembali);
}

try {
    beri_rating($id, (int) $_SESSION['pengguna']['id'], $peran, $nilai, (string) ($_POST['komentar'] ?? ''));
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $kembali);
}

flash_sukses('Terima kasih atas penilaianmu!');
alihkan(url_beranda($peran));
