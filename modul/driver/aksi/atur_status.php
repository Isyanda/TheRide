<?php

declare(strict_types=1);

/** Memproses status online/offline driver. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';

wajib_masuk('driver');
$beranda = url('driver', 'beranda');
ingin_json() ? api_wajib_post_csrf() : wajib_post_csrf($beranda);

try {
    $d = konteks_driver();
    $online = !empty($_POST['online']) && $_POST['online'] !== '0';
    if ($online && !$d['aktif']) {
        balas_aksi(false, $d['verifikasi']['status'] === 'menunggu'
            ? 'Akunmu masih menunggu verifikasi admin. Kamu bisa online setelah disetujui.'
            : 'Unggah SIM, STNK, foto kendaraan, dan foto wajah di Profil supaya akunmu diverifikasi admin.',
            url('akun', 'profil'), ['online' => false]);
    }
    if ($online && !$d['lengkap']) {
        balas_aksi(false, 'Lengkapi data kendaraan dulu sebelum online.', url('akun', 'profil'), ['online' => false]);
    }
    atur_online_driver($d['id'], $online);
} catch (Throwable $e) {
    balas_aksi(false, pesan_galat_db($e), $beranda);
}

balas_aksi(true, $online ? 'Kamu online. Order di sekitarmu akan muncul.' : 'Kamu offline. Tidak menerima order.', $beranda, ['online' => $online]);
