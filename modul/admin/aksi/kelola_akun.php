<?php

declare(strict_types=1);

/** Admin: cabut verifikasi driver, nonaktifkan akun, atau aktifkan kembali. Semua tindakan dicatat di log_admin. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_admin.php';

wajib_masuk('admin');
$kembali = (string) ($_POST['kembali'] ?? '');
if (!str_starts_with($kembali, url_dasar() . '/?m=admin&')) {
    $kembali = url('admin', 'pengguna');
}
wajib_post_csrf($kembali);

$id = (int) ($_POST['id_pengguna'] ?? 0);
$aksi = (string) ($_POST['aksi'] ?? '');
$alasan = mb_substr(trim((string) ($_POST['alasan'] ?? '')), 0, 255);

if (!in_array($aksi, ['cabut', 'nonaktifkan', 'aktifkan'], true)) {
    kembali_galat('Tindakan tidak dikenal.', $kembali);
}
if ($aksi !== 'aktifkan' && $alasan === '') {
    kembali_galat('Tulis alasannya dulu. Alasan ditampilkan ke pengguna dan dicatat di log.', $kembali);
}

try {
    $u = ambil_pengguna_admin($id);
    if (!$u || $u['peran'] === 'admin') {
        kembali_galat('Pengguna tidak ditemukan.', $kembali);
    }
    $ok = match ($aksi) {
        'cabut' => $u['peran'] === 'driver' && cabut_verifikasi($id, $alasan),
        'nonaktifkan' => atur_akun_nonaktif($id, true, $alasan),
        'aktifkan' => atur_akun_nonaktif($id, false, null),
    };
    if (!$ok) {
        kembali_galat('Tindakan tidak bisa dilakukan untuk status akun ini sekarang.', $kembali);
    }
    catat_log_admin($id, $aksi === 'cabut' ? 'cabut_verifikasi' : $aksi, $alasan !== '' ? $alasan : null);
    if ($aksi === 'cabut') {
        kirim_pemberitahuan($id, 'Verifikasi akun driver-mu dicabut admin. Alasan: ' . $alasan . '. Perbaiki dokumen di Profil lalu ajukan lagi.', 'peringatan');
    } elseif ($aksi === 'aktifkan') {
        kirim_pemberitahuan($id, 'Akunmu sudah diaktifkan kembali oleh admin.', 'info');
    }
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $kembali);
}

flash_sukses(match ($aksi) {
    'cabut' => 'Verifikasi ' . $u['nama'] . ' dicabut. Driver langsung offline.',
    'nonaktifkan' => 'Akun ' . $u['nama'] . ' dinonaktifkan.',
    'aktifkan' => 'Akun ' . $u['nama'] . ' aktif kembali.',
});
alihkan($kembali);
