<?php

declare(strict_types=1);

/** Kumpulan query database untuk pesanan. */

require_once dirname(__DIR__, 3) . '/inti/db.php';

/** Pesanan "menunggu" lebih lama dari ini dianggap tidak dapat driver dan dibatalkan sistem. */
const BATAS_MENUNGGU_MENIT = 15;
const STATUS_AKTIF = ['menunggu', 'menuju_jemput', 'tiba', 'berjalan'];

/** Rumus jarak (km) haversine dalam SQL antara kolom lat/lng dan titik ?,?. */
function sql_jarak_km(string $kolomLat, string $kolomLng): string
{
    return "(6371 * 2 * ASIN(SQRT(POWER(SIN(RADIANS($kolomLat - ?) / 2), 2) + COS(RADIANS(?)) * COS(RADIANS($kolomLat)) * POWER(SIN(RADIANS($kolomLng - ?) / 2), 2))))";
}

function kedaluwarsakan_pesanan(): void
{
    db()->query("UPDATE pesanan SET status = 'dibatalkan', dibatalkan_oleh = 'sistem', alasan_batal = 'Tidak ada driver yang dipilih'
                 WHERE status = 'menunggu' AND dibuat < NOW() - INTERVAL " . BATAS_MENUNGGU_MENIT . " MINUTE");
}

function buat_pesanan(int $idPenumpang, array $d): int
{
    $stmt = db()->prepare(
        'INSERT INTO pesanan (id_penumpang, layanan, jemput, jemput_lat, jemput_lng, tujuan, tujuan_lat, tujuan_lng, jarak_km, harga_tawaran)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'issddsdddi',
        $idPenumpang, $d['layanan'], $d['jemput'], $d['jemput_lat'], $d['jemput_lng'],
        $d['tujuan'], $d['tujuan_lat'], $d['tujuan_lng'], $d['jarak_km'], $d['harga_tawaran']
    );
    $stmt->execute();
    return (int) db()->insert_id;
}

/** Pesanan lengkap dengan data penumpang, driver, dan kendaraan driver. */
function ambil_pesanan(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT p.*,
                pp.nama AS nama_penumpang, pp.no_hp AS hp_penumpang, pp.rating AS rating_penumpang_akun, pp.foto AS foto_penumpang,
                pd.nama AS nama_driver, pd.no_hp AS hp_driver, pd.rating AS rating_driver_akun, pd.foto AS foto_driver,
                (SELECT COUNT(*) FROM pesanan x WHERE x.id_driver = p.id_driver AND x.status = \'selesai\') AS perjalanan_driver,
                k.merek, k.warna, k.plat, k.jenis AS jenis_kendaraan,
                sd.lat AS driver_lat, sd.lng AS driver_lng
         FROM pesanan p
         JOIN pengguna pp ON pp.id = p.id_penumpang
         LEFT JOIN pengguna pd ON pd.id = p.id_driver
         LEFT JOIN kendaraan k ON k.id_driver = p.id_driver
         LEFT JOIN status_driver sd ON sd.id_driver = p.id_driver
         WHERE p.id = ? LIMIT 1'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/** Pesanan yang sedang berjalan milik penumpang/driver (paling baru). */
function pesanan_aktif(int $idPengguna, string $peran): ?array
{
    kedaluwarsakan_pesanan();
    $kolom = $peran === 'driver' ? 'id_driver' : 'id_penumpang';
    $stmt = db()->prepare("SELECT id FROM pesanan WHERE $kolom = ? AND status IN ('menunggu','menuju_jemput','tiba','berjalan') ORDER BY id DESC LIMIT 1");
    $stmt->bind_param('i', $idPengguna);
    $stmt->execute();
    $baris = $stmt->get_result()->fetch_assoc();
    return $baris ? ambil_pesanan((int) $baris['id']) : null;
}

/**
 * Order "menunggu" untuk driver: sesuai jenis layanan, dalam radius (kalau lokasi driver diketahui),
 * beserta tawaran driver ini (kalau ada).
 */
/** Normalisasi daftar layanan untuk pencarian order: kode driver XL juga mencakup mobil biasa. */
function layanan_dilayani_daftar(string|array $layanan): array
{
    if (is_array($layanan)) {
        return $layanan;
    }
    return function_exists('layanan_dilayani') ? layanan_dilayani($layanan) : [$layanan];
}

function pesanan_sekitar(int $idDriver, string|array $layanan, ?float $lat, ?float $lng, float $radiusKm, int $batasTawaranDetik): array
{
    kedaluwarsakan_pesanan();
    $layanan = implode(',', layanan_dilayani_daftar($layanan));
    $adaLokasi = $lat !== null && $lng !== null;
    $jarak = $adaLokasi ? sql_jarak_km('p.jemput_lat', 'p.jemput_lng') : 'NULL';
    $sql = "SELECT p.*, pp.nama AS nama_penumpang, pp.rating AS rating_penumpang_akun, pp.foto AS foto_penumpang,
                   $jarak AS jarak_jemput_km,
                   TIMESTAMPDIFF(MINUTE, p.dibuat, NOW()) AS menit_lalu,
                   t.id AS id_tawaran_saya, t.harga AS harga_tawaran_saya, t.jenis AS jenis_tawaran_saya, t.status AS status_tawaran_saya,
                   (? - TIMESTAMPDIFF(SECOND, t.dibuat, NOW())) AS sisa_tawaran_saya
            FROM pesanan p
            JOIN pengguna pp ON pp.id = p.id_penumpang
            LEFT JOIN tawaran t ON t.id_pesanan = p.id AND t.id_driver = ?
            WHERE p.status = 'menunggu' AND FIND_IN_SET(p.layanan, ?) AND p.id_penumpang <> ?
              AND (t.id IS NULL OR t.status = 'menunggu')";
    if ($adaLokasi) {
        $sql .= ' HAVING jarak_jemput_km <= ? ORDER BY jarak_jemput_km ASC';
    } else {
        $sql .= ' ORDER BY p.dibuat DESC';
    }
    $sql .= ' LIMIT 30';
    $stmt = db()->prepare($sql);
    if ($adaLokasi) {
        $stmt->bind_param('dddiisid', $lat, $lat, $lng, $batasTawaranDetik, $idDriver, $layanan, $idDriver, $radiusKm);
    } else {
        $stmt->bind_param('iisi', $batasTawaranDetik, $idDriver, $layanan, $idDriver);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Ubah status hanya bila status sekarang sesuai (mencegah lompat tahap). */
function ubah_status_pesanan(int $id, int $idDriver, string $dari, string $ke, string $kolomWaktu): bool
{
    // Nama kolom tidak bisa diikat sebagai parameter, jadi dibatasi daftar izin.
    if (!in_array($kolomWaktu, ['diterima_pada', 'tiba_pada', 'mulai_pada', 'selesai_pada'], true)) {
        return false;
    }
    $stmt = db()->prepare("UPDATE pesanan SET status = ?, $kolomWaktu = NOW() WHERE id = ? AND id_driver = ? AND status = ?");
    $stmt->bind_param('siis', $ke, $id, $idDriver, $dari);
    $stmt->execute();
    return db()->affected_rows === 1;
}

function selesaikan_pesanan(int $id, int $idDriver): bool
{
    $stmt = db()->prepare("UPDATE pesanan SET status = 'selesai', selesai_pada = NOW() WHERE id = ? AND id_driver = ? AND status = 'berjalan'");
    $stmt->bind_param('ii', $id, $idDriver);
    $stmt->execute();
    return db()->affected_rows === 1;
}

/** Batalkan pesanan. Penumpang boleh sebelum perjalanan dimulai; driver boleh sebelum penumpang naik. */
function batalkan_pesanan(int $id, int $idPengguna, string $peran, string $alasan): bool
{
    db()->begin_transaction();
    try {
        if ($peran === 'driver') {
            $stmt = db()->prepare("UPDATE pesanan SET status = 'dibatalkan', dibatalkan_oleh = 'driver', alasan_batal = ?
                                   WHERE id = ? AND id_driver = ? AND status IN ('menuju_jemput','tiba')");
        } else {
            $stmt = db()->prepare("UPDATE pesanan SET status = 'dibatalkan', dibatalkan_oleh = 'penumpang', alasan_batal = ?
                                   WHERE id = ? AND id_penumpang = ? AND status IN ('menunggu','menuju_jemput','tiba')");
        }
        $stmt->bind_param('sii', $alasan, $id, $idPengguna);
        $stmt->execute();
        $ok = db()->affected_rows === 1;
        if ($ok) {
            $t = db()->prepare("UPDATE tawaran SET status = 'dibatalkan' WHERE id_pesanan = ? AND status = 'menunggu'");
            $t->bind_param('i', $id);
            $t->execute();
        }
        db()->commit();
        return $ok;
    } catch (Throwable $e) {
        db()->rollback();
        throw $e;
    }
}

/** Simpan rating untuk lawan perjalanan dan perbarui rata-rata rating di akun lawan. */
function beri_rating(int $id, int $idPengguna, string $peran, int $nilai, ?string $komentar = null): bool
{
    $nilai = max(1, min(5, $nilai));
    $komentar = $komentar !== null && trim($komentar) !== '' ? mb_substr(trim($komentar), 0, 500) : null;
    if ($peran === 'driver') {
        $stmt = db()->prepare("UPDATE pesanan SET rating_penumpang = ?, komentar_penumpang = ?, ulasan_pada = COALESCE(ulasan_pada, NOW())
                               WHERE id = ? AND id_driver = ? AND status = 'selesai' AND rating_penumpang IS NULL");
    } else {
        $stmt = db()->prepare("UPDATE pesanan SET rating_driver = ?, komentar_driver = ?, ulasan_pada = NOW()
                               WHERE id = ? AND id_penumpang = ? AND status = 'selesai' AND rating_driver IS NULL");
    }
    $stmt->bind_param('isii', $nilai, $komentar, $id, $idPengguna);
    $stmt->execute();
    if (db()->affected_rows !== 1) {
        return false;
    }
    $p = ambil_pesanan($id);
    if ($peran === 'driver') {
        $q = db()->prepare("UPDATE pengguna SET rating = (SELECT ROUND(AVG(rating_penumpang), 1) FROM pesanan WHERE id_penumpang = ? AND rating_penumpang IS NOT NULL) WHERE id = ?");
        $lawan = (int) $p['id_penumpang'];
    } else {
        $q = db()->prepare("UPDATE pengguna SET rating = (SELECT ROUND(AVG(rating_driver), 1) FROM pesanan WHERE id_driver = ? AND rating_driver IS NOT NULL) WHERE id = ?");
        $lawan = (int) $p['id_driver'];
    }
    $q->bind_param('ii', $lawan, $lawan);
    $q->execute();
    return true;
}

/** Riwayat perjalanan pengguna (terbaru dulu). */
function riwayat_pesanan(int $idPengguna, string $peran, int $batas = 100): array
{
    kedaluwarsakan_pesanan();
    if ($peran === 'driver') {
        $sql = 'SELECT p.*, pp.nama AS lawan FROM pesanan p JOIN pengguna pp ON pp.id = p.id_penumpang
                WHERE p.id_driver = ? ORDER BY p.dibuat DESC LIMIT ?';
    } else {
        $sql = 'SELECT p.*, pd.nama AS lawan FROM pesanan p LEFT JOIN pengguna pd ON pd.id = p.id_driver
                WHERE p.id_penumpang = ? ORDER BY p.dibuat DESC LIMIT ?';
    }
    $stmt = db()->prepare($sql);
    $stmt->bind_param('ii', $idPengguna, $batas);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Semua tawaran yang pernah masuk untuk sebuah pesanan (riwayat tawar-menawar). */
function riwayat_tawaran_pesanan(int $idPesanan): array
{
    $stmt = db()->prepare(
        'SELECT t.harga, t.jenis, t.status, t.dibuat, u.nama AS driver
         FROM tawaran t JOIN pengguna u ON u.id = t.id_driver
         WHERE t.id_pesanan = ? ORDER BY t.dibuat ASC'
    );
    $stmt->bind_param('i', $idPesanan);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Token acak untuk link "Bagikan perjalanan" (hanya penumpang pemilik pesanan). */
function token_bagi_pesanan(int $idPesanan, int $idPenumpang): ?string
{
    $stmt = db()->prepare('SELECT token_bagi FROM pesanan WHERE id = ? AND id_penumpang = ? LIMIT 1');
    $stmt->bind_param('ii', $idPesanan, $idPenumpang);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    if (!$r) {
        return null;
    }
    if ($r['token_bagi']) {
        return $r['token_bagi'];
    }
    $token = bin2hex(random_bytes(16));
    $u = db()->prepare('UPDATE pesanan SET token_bagi = ? WHERE id = ? AND id_penumpang = ?');
    $u->bind_param('sii', $token, $idPesanan, $idPenumpang);
    $u->execute();
    return $token;
}

function pesanan_dari_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
        return null;
    }
    $stmt = db()->prepare('SELECT id FROM pesanan WHERE token_bagi = ? LIMIT 1');
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    return $r ? ambil_pesanan((int) $r['id']) : null;
}

/** Simpan laporan pengguna terhadap lawan perjalanannya. */
function simpan_laporan(int $idPesanan, int $idPelapor, int $idTerlapor, string $kategori, ?string $catatan): void
{
    $stmt = db()->prepare('INSERT INTO laporan (id_pesanan, id_pelapor, id_terlapor, kategori, catatan) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('iiiss', $idPesanan, $idPelapor, $idTerlapor, $kategori, $catatan);
    $stmt->execute();
}

/** Penumpang menaikkan tawaran saat belum ada driver yang merespons. */
function naikkan_tawaran(int $idPesanan, int $idPenumpang, int $hargaBaru): bool
{
    $stmt = db()->prepare("UPDATE pesanan SET harga_tawaran = ?, dibuat = NOW()
                           WHERE id = ? AND id_penumpang = ? AND status = 'menunggu' AND harga_tawaran < ?");
    $stmt->bind_param('iiii', $hargaBaru, $idPesanan, $idPenumpang, $hargaBaru);
    $stmt->execute();
    return db()->affected_rows === 1;
}

function kategori_laporan(): array
{
    return [
        'Perilaku tidak sopan', 'Mengemudi berbahaya', 'Identitas/kendaraan tidak sesuai',
        'Meminta bayaran lebih', 'Pelecehan', 'Tidak datang / menghilang', 'Lainnya',
    ];
}
