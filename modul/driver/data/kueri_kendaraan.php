<?php

declare(strict_types=1);

/** Kumpulan query database untuk data kendaraan. */

require_once dirname(__DIR__, 3) . '/inti/db.php';

function ambil_kendaraan_driver(int $idDriver): ?array
{
    $stmt = db()->prepare('SELECT * FROM kendaraan WHERE id_driver = ? LIMIT 1');
    $stmt->bind_param('i', $idDriver);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/** Tambah atau perbarui kendaraan milik driver (satu driver satu kendaraan). */
function simpan_kendaraan_driver(int $idDriver, string $jenis, string $merek, string $warna, string $plat, int $kursi): void
{
    $stmt = db()->prepare(
        'INSERT INTO kendaraan (id_driver, jenis, merek, warna, plat, kursi) VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE jenis = VALUES(jenis), merek = VALUES(merek), warna = VALUES(warna),
                                 plat = VALUES(plat), kursi = VALUES(kursi)'
    );
    $stmt->bind_param('issssi', $idDriver, $jenis, $merek, $warna, $plat, $kursi);
    $stmt->execute();
}
