<?php

declare(strict_types=1);

/** Melaporkan lawan perjalanan (penumpang -> driver atau driver -> penumpang). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_pesanan.php';

wajib_masuk();
$id = (int) ($_POST['id_pesanan'] ?? 0);
$kembali = url('pesanan', 'perjalanan', ['id' => $id]);
wajib_post_csrf($kembali);

$kategori = (string) ($_POST['kategori'] ?? '');
$catatan = trim((string) ($_POST['catatan'] ?? ''));
if (!in_array($kategori, kategori_laporan(), true)) {
    kembali_galat('Pilih kategori laporan.', $kembali);
}

try {
    $p = ambil_pesanan($id);
    $saya = (int) $_SESSION['pengguna']['id'];
    if (!$p || ((int) $p['id_penumpang'] !== $saya && (int) $p['id_driver'] !== $saya) || !$p['id_driver']) {
        kembali_galat('Pesanan tidak ditemukan.', url_beranda());
    }
    $terlapor = (int) $p['id_penumpang'] === $saya ? (int) $p['id_driver'] : (int) $p['id_penumpang'];
    simpan_laporan($id, $saya, $terlapor, $kategori, $catatan !== '' ? mb_substr($catatan, 0, 500) : null);
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $kembali);
}

flash_sukses('Laporan terkirim ke admin. Terima kasih sudah membantu menjaga keamanan.');
alihkan(in_array($p['status'], STATUS_AKTIF, true) ? url('pesanan', 'perjalanan') : $kembali);
