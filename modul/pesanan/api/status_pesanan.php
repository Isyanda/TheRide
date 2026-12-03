<?php

declare(strict_types=1);

/** Endpoint JSON status perjalanan aktif (dipanggil berkala oleh halaman perjalanan). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_pesanan.php';

$pengguna = api_wajib_masuk();
$peran = $pengguna['peran'] === 'driver' ? 'driver' : 'penumpang';

try {
    $id = (int) ($_GET['id'] ?? 0);
    $p = $id > 0 ? ambil_pesanan($id) : null;
    $milik = $p && ((int) $p['id_penumpang'] === (int) $pengguna['id'] || (int) $p['id_driver'] === (int) $pengguna['id']);
    if (!$milik) {
        kirim_json(['ok' => true, 'muat_ulang' => true]);
    }
} catch (Throwable $e) {
    kirim_json(['ok' => false, 'pesan' => pesan_galat_db($e)], 500);
}

// Perjalanan selesai/dibatalkan: arahkan ke ringkasan (rating) pesanan itu.
if (!in_array($p['status'], STATUS_AKTIF, true)) {
    kirim_json(['ok' => true, 'status' => $p['status'], 'alihkan' => url('pesanan', 'perjalanan', ['id' => (int) $p['id']])]);
}

kirim_json([
    'ok' => true,
    'status' => $p['status'],
    'tanda' => $p['status'],
    'driver' => $p['driver_lat'] !== null ? [(float) $p['driver_lat'], (float) $p['driver_lng']] : null,
]);
