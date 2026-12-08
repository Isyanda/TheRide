<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/core/sesi.php';
require_once dirname(__DIR__, 3) . '/core/http.php';
require_once dirname(__DIR__, 3) . '/modules/driver/data/kueri_driver.php';

if (!request_method('POST')) {
    json_response(['error' => 'Method POST diperlukan.'], 405);
}

$driverId = require_api_user('driver');
require_csrf();

$rawStatus = (string) ($_POST['is_online'] ?? '');
if (!in_array($rawStatus, ['0', '1'], true)) {
    json_response(['error' => 'Status online tidak valid.'], 422);
}

$isOnline = $rawStatus === '1';

/** @var mysqli $db */
$db = require dirname(__DIR__, 3) . '/core/koneksi.php';
ubah_status_driver($db, $driverId, $isOnline);

json_response([
    'message' => $isOnline ? 'Status driver aktif (Online).' : 'Status driver nonaktif (Offline).',
    'is_online' => $isOnline,
]);
