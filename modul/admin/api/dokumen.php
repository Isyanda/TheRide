<?php

declare(strict_types=1);

/**
 * Menampilkan dokumen verifikasi driver yang disimpan privat (di luar folder publik).
 * Hanya admin atau driver pemilik dokumen yang boleh melihat.
 */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';

wajib_masuk();
$idDriver = (int) ($_GET['id'] ?? 0);
$jenis = (string) ($_GET['jenis'] ?? '');
$boleh = pengguna_memiliki_peran('admin') || (int) $_SESSION['pengguna']['id'] === $idDriver;
if (!$boleh || !in_array($jenis, ['sim', 'stnk', 'foto_kendaraan', 'foto_wajah'], true)) {
    http_response_code(403);
    exit('Tidak diizinkan.');
}

$v = verifikasi_driver($idDriver);
$nama = (string) ($v[$jenis] ?? '');
$file = folder_unggah(false) . '/' . $nama;
if (!preg_match('/^[a-f0-9]{32}\.(jpg|png)$/', $nama) || !is_file($file)) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}

header('Content-Type: ' . (str_ends_with($nama, '.png') ? 'image/png' : 'image/jpeg'));
header('Content-Length: ' . filesize($file));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');
header('Content-Disposition: inline; filename="' . $jenis . '.' . pathinfo($nama, PATHINFO_EXTENSION) . '"');
readfile($file);
