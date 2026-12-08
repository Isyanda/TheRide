<?php

declare(strict_types=1);

/** Mengambil data kendaraan milik driver. */
function ambil_kendaraan_driver(mysqli $db, int $driverId): array|null
{
    $query = $db->prepare(
        'SELECT id, brand, model, plate_number, color FROM vehicles WHERE driver_id = ? LIMIT 1'
    );
    $query->bind_param('i', $driverId);
    $query->execute();
    $vehicle = $query->get_result()->fetch_assoc();

    return $vehicle ?: null;
}

/** Menyimpan atau memperbarui data kendaraan milik driver. */
function simpan_kendaraan_driver(
    mysqli $db,
    int $driverId,
    string $brand,
    string $model,
    string $plateNumber,
    string $color
): void {
    $existing = ambil_kendaraan_driver($db, $driverId);
    if ($existing === null) {
        $query = $db->prepare(
            'INSERT INTO vehicles (driver_id, brand, model, plate_number, color)
             VALUES (?, ?, ?, ?, ?)'
        );
        $query->bind_param('issss', $driverId, $brand, $model, $plateNumber, $color);
    } else {
        $query = $db->prepare(
            'UPDATE vehicles SET brand = ?, model = ?, plate_number = ?, color = ?
             WHERE driver_id = ?'
        );
        $query->bind_param('ssssi', $brand, $model, $plateNumber, $color, $driverId);
    }
    $query->execute();
}
