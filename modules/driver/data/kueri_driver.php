<?php

declare(strict_types=1);

/** Memastikan tabel driver_profiles tersedia agar kompatibel dengan database lama. */
function pastikan_tabel_profil_driver(mysqli $db): void
{
    static $sudahDicek = false;
    if ($sudahDicek) {
        return;
    }

    $db->query(
        'CREATE TABLE IF NOT EXISTS driver_profiles (
            driver_id INT UNSIGNED PRIMARY KEY,
            is_online TINYINT(1) NOT NULL DEFAULT 1,
            rating DECIMAL(3, 2) NOT NULL DEFAULT 4.80,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $sudahDicek = true;
}

/** Mengambil status online dan rating driver. */
function ambil_status_driver(mysqli $db, int $driverId): array
{
    pastikan_tabel_profil_driver($db);

    $query = $db->prepare(
        'SELECT is_online, rating FROM driver_profiles WHERE driver_id = ? LIMIT 1'
    );
    $query->bind_param('i', $driverId);
    $query->execute();
    $row = $query->get_result()->fetch_assoc();

    if ($row === null) {
        $insert = $db->prepare('INSERT IGNORE INTO driver_profiles (driver_id) VALUES (?)');
        $insert->bind_param('i', $driverId);
        $insert->execute();

        return ['is_online' => true, 'rating' => 4.80];
    }

    return [
        'is_online' => (bool) $row['is_online'],
        'rating' => (float) $row['rating'],
    ];
}

/** Mengubah status online/offline driver. */
function ubah_status_driver(mysqli $db, int $driverId, bool $isOnline): void
{
    pastikan_tabel_profil_driver($db);
    $nilai = $isOnline ? 1 : 0;

    $query = $db->prepare(
        'INSERT INTO driver_profiles (driver_id, is_online)
         VALUES (?, ?)
         ON DUPLICATE KEY UPDATE is_online = VALUES(is_online), updated_at = CURRENT_TIMESTAMP'
    );
    $query->bind_param('ii', $driverId, $nilai);
    $query->execute();
}
