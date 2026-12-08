<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/core/sesi.php';
require_once dirname(__DIR__, 3) . '/core/bantu.php';
require_once dirname(__DIR__, 3) . '/core/http.php';
require_once dirname(__DIR__, 3) . '/modules/driver/data/kueri_kendaraan.php';

if (!request_method('POST')) {
    http_response_code(405);
    exit('Method POST diperlukan.');
}

$driverId = require_page_user('driver');
if (!csrf_is_valid()) {
    simpan_pesan('error', 'Sesi formulir kedaluwarsa. Silakan coba lagi.');
    alihkan('?m=akun&a=profil');
}

$brand = trim((string) ($_POST['vehicle_brand'] ?? ''));
$model = trim((string) ($_POST['vehicle_model'] ?? ''));
$plateNumber = strtoupper(trim((string) ($_POST['plate_number'] ?? '')));
$color = trim((string) ($_POST['vehicle_color'] ?? ''));

if (
    $brand === '' || strlen($brand) > 80
    || $model === '' || strlen($model) > 80
    || $plateNumber === '' || strlen($plateNumber) > 20
    || $color === '' || strlen($color) > 40
) {
    simpan_pesan('error', 'Lengkapi merek, model, nomor polisi, dan warna kendaraan dengan benar.');
    alihkan('?m=akun&a=profil');
}

/** @var mysqli $db */
$db = require dirname(__DIR__, 3) . '/core/koneksi.php';
try {
    simpan_kendaraan_driver($db, $driverId, $brand, $model, $plateNumber, $color);
    simpan_pesan('success', 'Data kendaraan berhasil disimpan.');
} catch (mysqli_sql_exception $error) {
    if ((int) $error->getCode() === 1062) {
        simpan_pesan('error', 'Nomor polisi tersebut sudah digunakan kendaraan lain.');
    } else {
        throw $error;
    }
}

alihkan('?m=akun&a=profil');
