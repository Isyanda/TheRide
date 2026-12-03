<?php

declare(strict_types=1);

/** Admin menyetujui atau menolak verifikasi driver. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_admin.php';

wajib_masuk('admin');
$halaman = url('admin', 'verifikasi');
wajib_post_csrf($halaman);

$idDriver = (int) ($_POST['id_driver'] ?? 0);
$setuju = ($_POST['keputusan'] ?? '') === 'setujui';
$alasan = mb_substr(trim((string) ($_POST['alasan'] ?? '')), 0, 255);
if (!$setuju && $alasan === '') {
    kembali_galat('Tulis alasan penolakan supaya driver tahu apa yang harus diperbaiki.', $halaman . '#driver-' . $idDriver);
}

try {
    if ($setuju && !dokumen_lengkap(verifikasi_driver($idDriver))) {
        kembali_galat('Tidak bisa disetujui: SIM, STNK, foto kendaraan, dan foto wajah harus lengkap dulu.', $halaman . '#driver-' . $idDriver);
    }
    $ok = putuskan_verifikasi($idDriver, $setuju, $alasan);
    if ($ok) {
        catat_log_admin($idDriver, $setuju ? 'setujui_verifikasi' : 'tolak_verifikasi', $setuju ? null : $alasan);
        if (!$setuju) {
            kirim_pemberitahuan($idDriver, 'Pengajuan verifikasi ditolak. Alasan: ' . $alasan . '. Ganti dokumen di Profil lalu ajukan lagi.', 'peringatan');
        } else {
            kirim_pemberitahuan($idDriver, 'Akun driver-mu sudah diverifikasi. Kamu bisa online dan menerima order.', 'info');
        }
    }
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $halaman);
}
if (!$ok) {
    kembali_galat('Pengajuan ini sudah diputuskan atau tidak ditemukan.', $halaman);
}
flash_sukses($setuju ? 'Driver disetujui dan sekarang bisa online.' : 'Pengajuan ditolak. Driver akan melihat alasannya.');
alihkan($halaman);
