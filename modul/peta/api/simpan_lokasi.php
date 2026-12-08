<?php

declare(strict_types=1);

/** Endpoint JSON untuk menyimpan lokasi driver (dikirim berkala dari polling_lokasi.js). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__, 2) . '/driver/data/kueri_driver.php';

$pengguna = api_wajib_masuk('driver');
api_wajib_post_csrf();

$lat = filter_var($_POST['lat'] ?? null, FILTER_VALIDATE_FLOAT);
$lng = filter_var($_POST['lng'] ?? null, FILTER_VALIDATE_FLOAT);
if ($lat === false || $lng === false || $lat === null || abs($lat) > 90 || abs($lng) > 180) {
    kirim_json(['ok' => false, 'pesan' => 'Koordinat tidak valid.'], 422);
}

try {
    simpan_lokasi_driver((int) $pengguna['id'], (float) $lat, (float) $lng, ($_POST['manual'] ?? '') === '1');
} catch (Throwable $e) {
    kirim_json(['ok' => false, 'pesan' => pesan_galat_db($e)], 500);
}
kirim_json(['ok' => true]);
