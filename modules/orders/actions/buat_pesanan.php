<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/core/sesi.php';
require_once dirname(__DIR__, 3) . '/core/http.php';
require_once dirname(__DIR__, 3) . '/modules/orders/data/kueri_pesanan.php';

if (!request_method('POST')) {
    json_response(['error' => 'Method POST diperlukan.'], 405);
}

$passengerId = require_api_user('passenger');
require_csrf();
$pickupLat = post_float('pickup_lat', -90, 90);
$pickupLng = post_float('pickup_lng', -180, 180);
$destinationLat = post_float('destination_lat', -90, 90);
$destinationLng = post_float('destination_lng', -180, 180);
$pickupAddress = trim((string) ($_POST['pickup_address'] ?? ''));
if ($pickupAddress === '') {
    $pickupAddress = sprintf('Titik jemput (%.5f, %.5f)', $pickupLat, $pickupLng);
}
$pickupAddress = substr($pickupAddress, 0, 255);
$destinationAddress = trim((string) ($_POST['destination_address'] ?? ''));
if ($destinationAddress === '') {
    $destinationAddress = sprintf('Titik tujuan (%.5f, %.5f)', $destinationLat, $destinationLng);
}
$destinationAddress = substr($destinationAddress, 0, 255);
$offeredFare = post_float('offered_fare', 1, 100000000);
$note = isset($_POST['note']) ? trim((string) $_POST['note']) : null;
$note = $note === '' ? null : substr($note, 0, 500);

/** @var mysqli $db */
$db = require dirname(__DIR__, 3) . '/core/koneksi.php';
$orderId = buat_pesanan(
    $db,
    $passengerId,
    $pickupAddress,
    $destinationAddress,
    $pickupLat,
    $pickupLng,
    $destinationLat,
    $destinationLng,
    $offeredFare,
    $note
);

json_response(['message' => 'Pesanan berhasil dibuat.', 'order_id' => $orderId], 201);
