<?php

declare(strict_types=1);

/** Kumpulan query database untuk tawaran. */

require_once dirname(__DIR__, 3) . '/inti/db.php';

/** Simpan/perbarui tawaran driver untuk sebuah pesanan; masa berlaku dihitung ulang dari sekarang. */
function simpan_tawaran(int $idPesanan, int $idDriver, int $harga, string $jenis): void
{
    $stmt = db()->prepare(
        "INSERT INTO tawaran (id_pesanan, id_driver, harga, jenis, status, dibuat) VALUES (?, ?, ?, ?, 'menunggu', NOW())
         ON DUPLICATE KEY UPDATE harga = VALUES(harga), jenis = VALUES(jenis), status = 'menunggu', dibuat = NOW()"
    );
    $stmt->bind_param('iiis', $idPesanan, $idDriver, $harga, $jenis);
    $stmt->execute();
}

/** Tawaran yang masih berlaku untuk sebuah pesanan, termurah dulu, lengkap dengan data driver. */
function daftar_tawaran_pesanan(int $idPesanan, int $batasDetik): array
{
    $stmt = db()->prepare(
        "SELECT t.*, (? - TIMESTAMPDIFF(SECOND, t.dibuat, NOW())) AS sisa_detik,
                u.nama AS driver, u.rating, u.no_hp, u.foto,
                k.merek, k.warna, k.plat, k.jenis AS layanan,
                (SELECT COUNT(*) FROM pesanan x WHERE x.id_driver = t.id_driver AND x.status = 'selesai') AS perjalanan,
                sd.lat AS driver_lat, sd.lng AS driver_lng
         FROM tawaran t
         JOIN pengguna u ON u.id = t.id_driver
         LEFT JOIN kendaraan k ON k.id_driver = t.id_driver
         LEFT JOIN status_driver sd ON sd.id_driver = t.id_driver
         WHERE t.id_pesanan = ? AND t.status = 'menunggu' AND t.dibuat > NOW() - INTERVAL ? SECOND
           AND u.nonaktif = 0 AND EXISTS (SELECT 1 FROM verifikasi_driver v WHERE v.id_driver = t.id_driver AND v.status = 'aktif')
         ORDER BY t.harga ASC, t.dibuat ASC"
    );
    $stmt->bind_param('iii', $batasDetik, $idPesanan, $batasDetik);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Penumpang memilih tawaran. Dalam satu transaksi:
 * pesanan -> menuju_jemput + driver + harga akhir, tawaran terpilih -> dipilih, tawaran lain -> ditolak,
 * tawaran lain milik driver itu di pesanan lain -> dibatalkan (driver sudah sibuk).
 * @return string|null pesan galat, atau null bila berhasil
 */
function pilih_tawaran(int $idTawaran, int $idPenumpang, int $batasDetik): ?string
{
    db()->begin_transaction();
    try {
        $stmt = db()->prepare(
            "SELECT t.*, p.id_penumpang, p.status AS status_pesanan
             FROM tawaran t JOIN pesanan p ON p.id = t.id_pesanan
             WHERE t.id = ? FOR UPDATE"
        );
        $stmt->bind_param('i', $idTawaran);
        $stmt->execute();
        $t = $stmt->get_result()->fetch_assoc();

        if (!$t || (int) $t['id_penumpang'] !== $idPenumpang) {
            db()->rollback();
            return 'Tawaran tidak ditemukan.';
        }
        if ($t['status_pesanan'] !== 'menunggu') {
            db()->rollback();
            return 'Pesanan ini sudah tidak menunggu driver.';
        }
        if ($t['status'] !== 'menunggu' || strtotime((string) $t['dibuat']) < time() - $batasDetik - 5) {
            db()->rollback();
            return 'Tawaran ini sudah habis waktunya. Pilih tawaran lain.';
        }
        // Driver harus masih terverifikasi & akunnya aktif saat dipilih.
        $sah = db()->prepare("SELECT COUNT(*) FROM pengguna u JOIN verifikasi_driver v ON v.id_driver = u.id
                              WHERE u.id = ? AND u.nonaktif = 0 AND v.status = 'aktif'
                                AND v.sim IS NOT NULL AND v.stnk IS NOT NULL AND v.foto_kendaraan IS NOT NULL AND v.foto_wajah IS NOT NULL");
        $sah->bind_param('i', $t['id_driver']);
        $sah->execute();
        if ((int) $sah->get_result()->fetch_row()[0] === 0) {
            $tolak = db()->prepare("UPDATE tawaran SET status = 'dibatalkan' WHERE id = ?");
            $tolak->bind_param('i', $idTawaran);
            $tolak->execute();
            db()->commit();
            return 'Driver ini sedang tidak bisa menerima order. Pilih tawaran lain.';
        }
        $sibuk = db()->prepare("SELECT COUNT(*) FROM pesanan WHERE id_driver = ? AND status IN ('menuju_jemput','tiba','berjalan')");
        $sibuk->bind_param('i', $t['id_driver']);
        $sibuk->execute();
        if ((int) $sibuk->get_result()->fetch_row()[0] > 0) {
            $tolak = db()->prepare("UPDATE tawaran SET status = 'dibatalkan' WHERE id = ?");
            $tolak->bind_param('i', $idTawaran);
            $tolak->execute();
            db()->commit();
            return 'Driver ini baru saja mendapat penumpang lain. Pilih tawaran lain.';
        }

        $up = db()->prepare("UPDATE pesanan SET status = 'menuju_jemput', id_driver = ?, harga_akhir = ?, diterima_pada = NOW() WHERE id = ? AND status = 'menunggu'");
        $up->bind_param('iii', $t['id_driver'], $t['harga'], $t['id_pesanan']);
        $up->execute();

        $q = db()->prepare("UPDATE tawaran SET status = IF(id = ?, 'dipilih', 'ditolak') WHERE id_pesanan = ? AND status = 'menunggu'");
        $q->bind_param('ii', $idTawaran, $t['id_pesanan']);
        $q->execute();

        $q = db()->prepare("UPDATE tawaran SET status = 'dibatalkan' WHERE id_driver = ? AND id_pesanan <> ? AND status = 'menunggu'");
        $q->bind_param('ii', $t['id_driver'], $t['id_pesanan']);
        $q->execute();

        db()->commit();
        return null;
    } catch (Throwable $e) {
        db()->rollback();
        throw $e;
    }
}

/** Ringkasan tawaran driver hari ini: total dikirim & dipilih. */
function ringkasan_tawaran_driver(int $idDriver): array
{
    $stmt = db()->prepare("SELECT COUNT(*) AS dikirim, SUM(status = 'dipilih') AS dipilih FROM tawaran WHERE id_driver = ? AND DATE(dibuat) = CURDATE()");
    $stmt->bind_param('i', $idDriver);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    return ['dikirim' => (int) $r['dikirim'], 'dipilih' => (int) $r['dipilih']];
}
