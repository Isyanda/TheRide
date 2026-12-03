<?php

declare(strict_types=1);

/** Driver menyelesaikan perjalanan (penumpang sudah sampai tujuan & membayar tunai). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_pesanan.php';
require_once dirname(__DIR__, 2) . '/driver/data/kueri_driver.php';

wajib_masuk('driver');
$halaman = url('pesanan', 'perjalanan');
wajib_post_csrf($halaman);

$id = (int) ($_POST['id_pesanan'] ?? 0);
if (empty($_POST['tunai_diterima'])) {
    kembali_galat('Centang konfirmasi bahwa pembayaran tunai sudah kamu terima.', $halaman);
}
try {
    $p = ambil_pesanan($id);
    if (!$p || (int) $p['id_driver'] !== (int) $_SESSION['pengguna']['id']) {
        kembali_galat('Pesanan tidak ditemukan.', $halaman);
    }
    $cek = cek_posisi_driver((int) $_SESSION['pengguna']['id'], (float) $p['tujuan_lat'], (float) $p['tujuan_lng']);
    if (!$cek['ok']) {
        kembali_galat($cek['pesan'], $halaman);
    }
    if ($cek['manual']) {
        tandai_posisi_manual($id);
    }
    $ok = selesaikan_pesanan($id, (int) $_SESSION['pengguna']['id']);
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $halaman);
}
if (!$ok) {
    kembali_galat('Perjalanan belum dimulai atau sudah selesai.', $halaman);
}

flash_sukses('Perjalanan selesai. Terima kasih!');
alihkan(url('pesanan', 'perjalanan', ['id' => $id]));
