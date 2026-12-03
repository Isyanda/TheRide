<?php

declare(strict_types=1);

/** Driver memperbarui tahap perjalanan: sudah sampai di titik jemput, lalu mulai perjalanan. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_pesanan.php';
require_once dirname(__DIR__, 2) . '/driver/data/kueri_driver.php';

wajib_masuk('driver');
$halaman = url('pesanan', 'perjalanan');
wajib_post_csrf($halaman);

$tahap = [
    'tiba' => ['dari' => 'menuju_jemput', 'kolom' => 'tiba_pada', 'pesan' => 'Penumpang diberi tahu kamu sudah sampai.'],
    'berjalan' => ['dari' => 'tiba', 'kolom' => 'mulai_pada', 'pesan' => 'Perjalanan dimulai. Hati-hati di jalan!'],
];
$ke = (string) ($_POST['ke'] ?? '');
if (!isset($tahap[$ke])) {
    kembali_galat('Tahap perjalanan tidak dikenal.', $halaman);
}

$idPesanan = (int) ($_POST['id_pesanan'] ?? 0);
$idDriver = (int) $_SESSION['pengguna']['id'];
try {
    if ($ke === 'tiba') {
        $p = ambil_pesanan($idPesanan);
        if (!$p || (int) $p['id_driver'] !== $idDriver) {
            kembali_galat('Pesanan tidak ditemukan.', $halaman);
        }
        $cek = cek_posisi_driver($idDriver, (float) $p['jemput_lat'], (float) $p['jemput_lng']);
        if (!$cek['ok']) {
            kembali_galat($cek['pesan'], $halaman);
        }
        if ($cek['manual']) {
            tandai_posisi_manual($idPesanan);
        }
    }
    $ok = ubah_status_pesanan($idPesanan, $idDriver, $tahap[$ke]['dari'], $ke, $tahap[$ke]['kolom']);
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $halaman);
}
if (!$ok) {
    kembali_galat('Status pesanan sudah berubah. Halaman dimuat ulang.', $halaman);
}

flash_sukses($tahap[$ke]['pesan']);
alihkan($halaman);
