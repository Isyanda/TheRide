<?php

declare(strict_types=1);

/** JSON ringan untuk halaman bagikan perjalanan: status & posisi driver (tanpa data pribadi lain). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__, 2) . '/pesanan/data/kueri_pesanan.php';

try {
    $p = pesanan_dari_token((string) ($_GET['t'] ?? ''));
} catch (Throwable $e) {
    kirim_json(['ok' => false], 500);
}
if (!$p) {
    kirim_json(['ok' => false], 404);
}
[$label] = label_status($p['status']);
$aktif = in_array($p['status'], STATUS_AKTIF, true);
kirim_json([
    'ok' => true,
    'status' => $p['status'],
    'label' => $label,
    'driver' => $aktif && $p['driver_lat'] !== null ? [(float) $p['driver_lat'], (float) $p['driver_lng']] : null,
]);
