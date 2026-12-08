<?php

declare(strict_types=1);

/** Query untuk halaman admin: verifikasi driver dan laporan pengguna. */

require_once dirname(__DIR__, 3) . '/inti/db.php';

/** Semua driver beserta status verifikasi & kendaraannya. Yang menunggu tampil paling atas. */
function daftar_verifikasi_driver(string $filter = 'menunggu'): array
{
    $sql = "SELECT u.id, u.nama, u.email, u.no_hp, u.foto, u.dibuat, u.rating, u.nonaktif,
                   COALESCE(v.status, 'belum') AS status, v.alasan, v.catatan, v.sim, v.stnk, v.foto_kendaraan, v.foto_wajah,
                   v.diajukan, v.diperiksa, k.merek, k.warna, k.plat, k.kursi
            FROM pengguna u
            LEFT JOIN verifikasi_driver v ON v.id_driver = u.id
            LEFT JOIN kendaraan k ON k.id_driver = u.id
            WHERE u.peran = 'driver'";
    if ($filter !== 'semua') {
        $sql .= " AND COALESCE(v.status, 'belum') = ?";
    }
    $sql .= " ORDER BY FIELD(COALESCE(v.status, 'belum'), 'menunggu', 'ditolak', 'belum', 'aktif'), v.diajukan ASC, u.dibuat DESC LIMIT 200";
    $stmt = db()->prepare($sql);
    if ($filter !== 'semua') {
        $stmt->bind_param('s', $filter);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function hitung_verifikasi_menunggu(): int
{
    return (int) db()->query("SELECT COUNT(*) FROM verifikasi_driver WHERE status = 'menunggu'")->fetch_row()[0];
}

/** Setujui (aktif) atau tolak (dengan alasan) pengajuan driver. */
function putuskan_verifikasi(int $idDriver, bool $setuju, ?string $alasan): bool
{
    if ($setuju && !dokumen_lengkap(verifikasi_driver($idDriver))) {
        return false; // A1: tidak boleh aktif tanpa SIM, STNK, foto kendaraan, dan foto wajah
    }
    $status = $setuju ? 'aktif' : 'ditolak';
    $alasan = $setuju ? null : $alasan;
    $stmt = db()->prepare("UPDATE verifikasi_driver SET status = ?, alasan = ?, catatan = NULL, diperiksa = NOW()
                           WHERE id_driver = ? AND status = 'menunggu'");
    $stmt->bind_param('ssi', $status, $alasan, $idDriver);
    $stmt->execute();
    return db()->affected_rows === 1;
}

function daftar_laporan(string $filter = 'baru'): array
{
    $sql = "SELECT l.*, a.nama AS pelapor, a.peran AS peran_pelapor, a.no_hp AS hp_pelapor, b.nama AS terlapor, b.peran AS peran_terlapor, b.no_hp AS hp_terlapor,
                   (SELECT COUNT(*) FROM laporan x WHERE x.id_terlapor = l.id_terlapor) AS jumlah_terhadap
            FROM laporan l JOIN pengguna a ON a.id = l.id_pelapor JOIN pengguna b ON b.id = l.id_terlapor";
    if ($filter !== 'semua') {
        $sql .= ' WHERE l.status = ?';
    }
    $sql .= ' ORDER BY l.dibuat DESC LIMIT 200';
    $stmt = db()->prepare($sql);
    if ($filter !== 'semua') {
        $stmt->bind_param('s', $filter);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function tinjau_laporan(int $id): void
{
    $stmt = db()->prepare("UPDATE laporan SET status = 'ditinjau' WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
}

/** Cabut verifikasi driver aktif: status jadi ditolak (dengan alasan) dan driver langsung offline. */
function cabut_verifikasi(int $idDriver, string $alasan): bool
{
    $stmt = db()->prepare("UPDATE verifikasi_driver SET status = 'ditolak', alasan = ?, diperiksa = NOW() WHERE id_driver = ? AND status = 'aktif'");
    $stmt->bind_param('si', $alasan, $idDriver);
    $stmt->execute();
    $ok = db()->affected_rows === 1;
    if ($ok) {
        $m = db()->prepare('UPDATE status_driver SET online = 0 WHERE id_driver = ?');
        $m->bind_param('i', $idDriver);
        $m->execute();
    }
    return $ok;
}

/** Nonaktifkan / aktifkan kembali akun penumpang atau driver (admin tidak bisa dinonaktifkan). */
function atur_akun_nonaktif(int $idPengguna, bool $nonaktif, ?string $alasan): bool
{
    $nilai = $nonaktif ? 1 : 0;
    $alasan = $nonaktif ? $alasan : null;
    $stmt = db()->prepare("UPDATE pengguna SET nonaktif = ?, alasan_nonaktif = ? WHERE id = ? AND peran <> 'admin' AND nonaktif <> ?");
    $stmt->bind_param('isii', $nilai, $alasan, $idPengguna, $nilai);
    $stmt->execute();
    $ok = db()->affected_rows === 1;
    if ($ok && $nonaktif) {
        $m = db()->prepare('UPDATE status_driver SET online = 0 WHERE id_driver = ?');
        $m->bind_param('i', $idPengguna);
        $m->execute();
        // Pesanan yang masih mencari driver ikut dibatalkan supaya tidak menggantung.
        $b = db()->prepare("UPDATE pesanan SET status = 'dibatalkan', dibatalkan_oleh = 'sistem', alasan_batal = 'Akun penumpang dinonaktifkan admin'
                            WHERE id_penumpang = ? AND status = 'menunggu'");
        $b->bind_param('i', $idPengguna);
        $b->execute();
    }
    return $ok;
}

function ambil_pengguna_admin(int $id): ?array
{
    $stmt = db()->prepare("SELECT u.*, COALESCE(v.status, IF(u.peran = 'driver', 'belum', NULL)) AS status_verifikasi
                           FROM pengguna u LEFT JOIN verifikasi_driver v ON v.id_driver = u.id WHERE u.id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function log_admin_pengguna(int $idPengguna, int $batas = 20): array
{
    $stmt = db()->prepare('SELECT l.*, a.nama AS admin FROM log_admin l LEFT JOIN pengguna a ON a.id = l.id_admin
                           WHERE l.id_pengguna = ? ORDER BY l.dibuat DESC LIMIT ?');
    $stmt->bind_param('ii', $idPengguna, $batas);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* ---------- Laporan ---------- */

function ambil_laporan(int $id): ?array
{
    $stmt = db()->prepare(
        "SELECT l.*, a.nama AS pelapor, a.peran AS peran_pelapor, a.no_hp AS hp_pelapor, a.email AS email_pelapor, a.foto AS foto_pelapor,
                b.nama AS terlapor, b.peran AS peran_terlapor, b.no_hp AS hp_terlapor, b.email AS email_terlapor, b.foto AS foto_terlapor,
                b.nonaktif AS terlapor_nonaktif, h.nama AS penangan
         FROM laporan l JOIN pengguna a ON a.id = l.id_pelapor JOIN pengguna b ON b.id = l.id_terlapor
         LEFT JOIN pengguna h ON h.id = l.ditangani_oleh WHERE l.id = ? LIMIT 1"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/** Semua laporan terhadap orang yang sama (untuk melihat pola). */
function laporan_terhadap(int $idTerlapor): array
{
    $stmt = db()->prepare("SELECT l.id, l.kategori, l.status, l.tindakan, l.dibuat, l.id_pesanan, a.nama AS pelapor
                           FROM laporan l JOIN pengguna a ON a.id = l.id_pelapor WHERE l.id_terlapor = ? ORDER BY l.dibuat DESC");
    $stmt->bind_param('i', $idTerlapor);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Tutup laporan dengan tindakan (abaikan / peringatan / nonaktifkan) dan catatan admin. */
function tangani_laporan(int $id, int $idAdmin, string $tindakan, ?string $catatan): void
{
    $stmt = db()->prepare("UPDATE laporan SET status = 'ditinjau', tindakan = ?, catatan_admin = ?, ditangani_oleh = ?, ditangani_pada = NOW() WHERE id = ?");
    $stmt->bind_param('ssii', $tindakan, $catatan, $idAdmin, $id);
    $stmt->execute();
}

function hitung_laporan_baru(): int
{
    return (int) db()->query("SELECT COUNT(*) FROM laporan WHERE status = 'baru'")->fetch_row()[0];
}

/* ---------- Dashboard ---------- */

function ringkasan_admin(float $potonganPersen): array
{
    $r = [];
    $r['penumpang'] = (int) db()->query("SELECT COUNT(*) FROM pengguna WHERE peran = 'penumpang'")->fetch_row()[0];
    $d = db()->query(
        "SELECT COUNT(*) AS total,
                SUM(COALESCE(v.status, 'belum') = 'aktif' AND u.nonaktif = 0) AS aktif,
                SUM(COALESCE(v.status, 'belum') = 'menunggu') AS menunggu,
                SUM(u.nonaktif = 1) AS nonaktif,
                SUM(s.online = 1 AND u.nonaktif = 0) AS online
         FROM pengguna u LEFT JOIN verifikasi_driver v ON v.id_driver = u.id LEFT JOIN status_driver s ON s.id_driver = u.id
         WHERE u.peran = 'driver'"
    )->fetch_assoc();
    $r['driver'] = array_map('intval', $d);
    foreach (['hari' => 0, 'minggu' => 6, 'bulan' => 29] as $kunci => $hari) {
        $stmt = db()->prepare(
            "SELECT COUNT(*) AS semua, SUM(status = 'selesai') AS selesai, SUM(status = 'dibatalkan') AS batal,
                    COALESCE(SUM(CASE WHEN status = 'selesai' THEN harga_akhir END), 0) AS nilai
             FROM pesanan WHERE dibuat >= CURDATE() - INTERVAL ? DAY"
        );
        $stmt->bind_param('i', $hari);
        $stmt->execute();
        $p = array_map('intval', $stmt->get_result()->fetch_assoc());
        $p['pendapatan'] = (int) round($p['nilai'] * $potonganPersen / 100);
        $r['pesanan'][$kunci] = $p;
    }
    $r['berjalan'] = (int) db()->query("SELECT COUNT(*) FROM pesanan WHERE status IN ('menunggu','menuju_jemput','tiba','berjalan')")->fetch_row()[0];
    $r['laporan_baru'] = hitung_laporan_baru();
    $r['verifikasi_menunggu'] = hitung_verifikasi_menunggu();
    return $r;
}

/* ---------- Kelola pengguna & pesanan ---------- */

function cari_pengguna_admin(string $cari, string $peran, string $status): array
{
    $sql = "SELECT u.id, u.nama, u.email, u.no_hp, u.peran, u.foto, u.rating, u.dibuat, u.nonaktif, u.alasan_nonaktif,
                   COALESCE(v.status, IF(u.peran = 'driver', 'belum', NULL)) AS status_verifikasi,
                   (SELECT COUNT(*) FROM laporan l WHERE l.id_terlapor = u.id) AS jumlah_laporan,
                   (SELECT COUNT(*) FROM pesanan p WHERE (p.id_penumpang = u.id OR p.id_driver = u.id) AND p.status = 'selesai') AS perjalanan
            FROM pengguna u LEFT JOIN verifikasi_driver v ON v.id_driver = u.id WHERE u.peran <> 'admin'";
    $tipe = '';
    $nilai = [];
    if ($cari !== '') {
        $sql .= ' AND (u.nama LIKE ? OR u.email LIKE ? OR u.no_hp LIKE ?)';
        $pola = '%' . $cari . '%';
        $tipe .= 'sss';
        array_push($nilai, $pola, $pola, $pola);
    }
    if (in_array($peran, ['penumpang', 'driver'], true)) {
        $sql .= ' AND u.peran = ?';
        $tipe .= 's';
        $nilai[] = $peran;
    }
    if ($status === 'aktif') {
        $sql .= ' AND u.nonaktif = 0';
    } elseif ($status === 'nonaktif') {
        $sql .= ' AND u.nonaktif = 1';
    }
    $sql .= ' ORDER BY u.dibuat DESC LIMIT 300';
    $stmt = db()->prepare($sql);
    if ($tipe !== '') {
        $stmt->bind_param($tipe, ...$nilai);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function daftar_pesanan_admin(string $status, ?string $dari, ?string $sampai): array
{
    $sql = "SELECT p.id, p.status, p.layanan, p.jemput, p.tujuan, p.jarak_km, p.harga_tawaran, p.harga_akhir, p.dibuat, p.posisi_manual,
                   pp.nama AS penumpang, pd.nama AS driver
            FROM pesanan p JOIN pengguna pp ON pp.id = p.id_penumpang LEFT JOIN pengguna pd ON pd.id = p.id_driver WHERE 1 = 1";
    $tipe = '';
    $nilai = [];
    $kelompok = [
        'mencari' => "p.status = 'menunggu'",
        'berjalan' => "p.status IN ('menuju_jemput','tiba','berjalan')",
        'selesai' => "p.status = 'selesai'",
        'dibatalkan' => "p.status = 'dibatalkan'",
    ];
    if (isset($kelompok[$status])) {
        $sql .= ' AND ' . $kelompok[$status];
    }
    if ($dari) {
        $sql .= ' AND p.dibuat >= ?';
        $tipe .= 's';
        $nilai[] = $dari . ' 00:00:00';
    }
    if ($sampai) {
        $sql .= ' AND p.dibuat <= ?';
        $tipe .= 's';
        $nilai[] = $sampai . ' 23:59:59';
    }
    $sql .= ' ORDER BY p.dibuat DESC LIMIT 300';
    $stmt = db()->prepare($sql);
    if ($tipe !== '') {
        $stmt->bind_param($tipe, ...$nilai);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function simpan_pengaturan(array $nilai): void
{
    $stmt = db()->prepare('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)');
    foreach ($nilai as $k => $v) {
        $v = (string) $v;
        $stmt->bind_param('ss', $k, $v);
        $stmt->execute();
    }
}
