<?php

declare(strict_types=1);

/**
 * Migrasi skema bertahap. Nomor versi tersimpan di tabel meta_skema, jadi tiap langkah
 * hanya dijalankan sekali per database. Semua langkah aman diulang (cek dulu sebelum mengubah).
 */

const VERSI_SKEMA = 10;

function ada_kolom(mysqli $k, string $tabel, string $kolom): bool
{
    $stmt = $k->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $stmt->bind_param('ss', $tabel, $kolom);
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_row()[0] > 0;
}

function ada_tabel(mysqli $k, string $tabel): bool
{
    $stmt = $k->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $stmt->bind_param('s', $tabel);
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_row()[0] > 0;
}

function jalankan_migrasi(mysqli $k): void
{
    $k->query('CREATE TABLE IF NOT EXISTS meta_skema (kunci VARCHAR(40) NOT NULL PRIMARY KEY, nilai VARCHAR(40) NOT NULL) ENGINE=InnoDB');
    $baris = $k->query("SELECT nilai FROM meta_skema WHERE kunci = 'versi'")->fetch_row();
    $versi = $baris ? (int) $baris[0] : 0;
    if ($versi >= VERSI_SKEMA) {
        return;
    }

    $langkah = [
        1 => function (mysqli $k): void { // lokasi tersimpan penumpang
            $k->query("CREATE TABLE IF NOT EXISTS lokasi_tersimpan (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT, id_pengguna INT UNSIGNED NOT NULL,
                nama VARCHAR(40) NOT NULL, alamat VARCHAR(255) NOT NULL,
                lat DECIMAL(10,7) NOT NULL, lng DECIMAL(10,7) NOT NULL,
                dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id), UNIQUE KEY uk_lokasi_nama (id_pengguna, nama),
                CONSTRAINT fk_lokasi_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        },
        2 => function (mysqli $k): void { // alamat rumah
            if (!ada_kolom($k, 'pengguna', 'alamat')) {
                $k->query('ALTER TABLE pengguna ADD alamat VARCHAR(255) NULL AFTER rating,
                           ADD alamat_lat DECIMAL(10,7) NULL AFTER alamat, ADD alamat_lng DECIMAL(10,7) NULL AFTER alamat_lat');
            }
        },
        3 => function (mysqli $k): void { // layanan Mobil XL
            $k->query("ALTER TABLE pesanan MODIFY layanan ENUM('motor','mobil','mobil_xl') NOT NULL DEFAULT 'mobil'");
        },
        4 => function (mysqli $k): void { // layanan khusus mobil
            $k->query("UPDATE kendaraan SET jenis = 'mobil', merek = 'Honda Brio', warna = 'Merah', plat = 'L 4521 RF', kursi = 4
                       WHERE id_driver = 3 AND jenis = 'motor' AND merek = 'Honda Vario 160'");
            $k->query("UPDATE kendaraan SET jenis = 'mobil', merek = '', plat = '', kursi = 4 WHERE jenis = 'motor'");
            $k->query("UPDATE pesanan SET status = 'dibatalkan', alasan_batal = 'Layanan motor tidak tersedia lagi'
                       WHERE layanan = 'motor' AND status = 'menunggu'");
        },
        5 => function (mysqli $k): void { // foto profil, kontak darurat, peran admin
            if (!ada_kolom($k, 'pengguna', 'foto')) {
                $k->query('ALTER TABLE pengguna ADD foto VARCHAR(100) NULL AFTER peran');
            }
            if (!ada_kolom($k, 'pengguna', 'kontak_darurat')) {
                $k->query('ALTER TABLE pengguna ADD kontak_darurat VARCHAR(20) NULL AFTER no_hp');
            }
            $k->query("ALTER TABLE pengguna MODIFY peran ENUM('penumpang','driver','admin') NOT NULL DEFAULT 'penumpang'");
            $k->query("INSERT IGNORE INTO pengguna (nama, email, no_hp, kata_sandi, peran, rating)
                       VALUES ('Admin TawarJalan', 'admin@contoh.id', '080000000001',
                               '\$2y\$10\$BdovC56WSKl5vYKJfUrgBePduNeVJD4lWo42wKntVt2pgtg2rK/B2', 'admin', 5.0)");
        },
        6 => function (mysqli $k): void { // pengaturan kerja driver
            if (!ada_kolom($k, 'status_driver', 'radius_km')) {
                $k->query('ALTER TABLE status_driver ADD radius_km DECIMAL(3,1) NULL, ADD arah_pulang TINYINT(1) NOT NULL DEFAULT 0');
            }
        },
        7 => function (mysqli $k): void { // verifikasi driver oleh admin
            $k->query("CREATE TABLE IF NOT EXISTS verifikasi_driver (
                id_driver INT UNSIGNED NOT NULL PRIMARY KEY,
                status ENUM('belum','menunggu','aktif','ditolak') NOT NULL DEFAULT 'belum',
                alasan VARCHAR(255) NULL,
                catatan VARCHAR(255) NULL COMMENT 'mis. perubahan kendaraan yang perlu dicek',
                sim VARCHAR(100) NULL, stnk VARCHAR(100) NULL, foto_kendaraan VARCHAR(100) NULL, foto_wajah VARCHAR(100) NULL,
                diajukan DATETIME NULL, diperiksa DATETIME NULL,
                CONSTRAINT fk_verifikasi_driver FOREIGN KEY (id_driver) REFERENCES pengguna (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            // Akun contoh langsung aktif; driver lain wajib mengunggah dokumen dulu.
            $k->query("INSERT IGNORE INTO verifikasi_driver (id_driver, status, diperiksa)
                       SELECT id, IF(email IN ('budi@contoh.id','rizky@contoh.id'), 'aktif', 'belum'), NOW()
                       FROM pengguna WHERE peran = 'driver'");
            $k->query("UPDATE status_driver s JOIN verifikasi_driver v ON v.id_driver = s.id_driver
                       SET s.online = 0 WHERE v.status <> 'aktif'");
        },
        8 => function (mysqli $k): void { // ulasan & berbagi perjalanan
            if (!ada_kolom($k, 'pesanan', 'komentar_driver')) {
                $k->query('ALTER TABLE pesanan ADD komentar_driver VARCHAR(500) NULL AFTER rating_driver,
                           ADD komentar_penumpang VARCHAR(500) NULL AFTER rating_penumpang,
                           ADD ulasan_pada DATETIME NULL, ADD token_bagi CHAR(32) NULL, ADD UNIQUE KEY uk_token_bagi (token_bagi)');
            }
        },
        9 => function (mysqli $k): void { // laporan pengguna
            $k->query("CREATE TABLE IF NOT EXISTS laporan (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                id_pesanan INT UNSIGNED NULL, id_pelapor INT UNSIGNED NOT NULL, id_terlapor INT UNSIGNED NOT NULL,
                kategori VARCHAR(60) NOT NULL, catatan VARCHAR(500) NULL,
                status ENUM('baru','ditinjau') NOT NULL DEFAULT 'baru',
                dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_laporan_status (status, dibuat),
                CONSTRAINT fk_laporan_pelapor FOREIGN KEY (id_pelapor) REFERENCES pengguna (id) ON DELETE CASCADE,
                CONSTRAINT fk_laporan_terlapor FOREIGN KEY (id_terlapor) REFERENCES pengguna (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        },
        10 => function (mysqli $k): void { // v2: akun nonaktif, log admin, tindak lanjut laporan, posisi manual, pengaturan
            if (!ada_kolom($k, 'pengguna', 'nonaktif')) {
                $k->query('ALTER TABLE pengguna ADD nonaktif TINYINT(1) NOT NULL DEFAULT 0, ADD alasan_nonaktif VARCHAR(255) NULL');
            }
            $k->query("CREATE TABLE IF NOT EXISTS log_admin (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                id_admin INT UNSIGNED NOT NULL, id_pengguna INT UNSIGNED NOT NULL,
                aksi VARCHAR(40) NOT NULL, alasan VARCHAR(255) NULL,
                dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_log_pengguna (id_pengguna, dibuat)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $k->query("CREATE TABLE IF NOT EXISTS pemberitahuan (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                id_pengguna INT UNSIGNED NOT NULL, jenis VARCHAR(20) NOT NULL DEFAULT 'info',
                pesan VARCHAR(500) NOT NULL, dibaca TINYINT(1) NOT NULL DEFAULT 0,
                dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_pemberitahuan (id_pengguna, dibaca),
                CONSTRAINT fk_pemberitahuan_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            if (!ada_kolom($k, 'laporan', 'catatan_admin')) {
                $k->query("ALTER TABLE laporan ADD catatan_admin VARCHAR(500) NULL, ADD tindakan VARCHAR(30) NULL,
                           ADD ditangani_oleh INT UNSIGNED NULL, ADD ditangani_pada DATETIME NULL");
            }
            if (!ada_kolom($k, 'status_driver', 'posisi_manual')) {
                $k->query('ALTER TABLE status_driver ADD posisi_manual TINYINT(1) NOT NULL DEFAULT 0');
            }
            if (!ada_kolom($k, 'pesanan', 'posisi_manual')) {
                $k->query('ALTER TABLE pesanan ADD posisi_manual TINYINT(1) NOT NULL DEFAULT 0');
            }
            $k->query("CREATE TABLE IF NOT EXISTS pengaturan (
                kunci VARCHAR(60) NOT NULL PRIMARY KEY, nilai VARCHAR(60) NOT NULL,
                diubah DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // A1: status aktif hanya sah kalau keempat dokumen ada.
            // Driver contoh (Budi, Rizky) diberi dokumen CONTOH supaya tetap bisa dipakai uji coba.
            $folder = dirname(__DIR__) . '/unggah_privat/dokumen';
            if (!is_dir($folder)) {
                @mkdir($folder, 0775, true);
            }
            if (!is_file(dirname($folder) . '/.htaccess')) {
                @file_put_contents(dirname($folder) . '/.htaccess', "Require all denied\n");
            }
            foreach (['budi@contoh.id' => 'budi', 'rizky@contoh.id' => 'rizky'] as $email => $slug) {
                $stmt = $k->prepare("SELECT u.id FROM pengguna u LEFT JOIN verifikasi_driver v ON v.id_driver = u.id
                                     WHERE u.email = ? AND u.peran = 'driver' AND (v.sim IS NULL OR v.stnk IS NULL OR v.foto_kendaraan IS NULL OR v.foto_wajah IS NULL)");
                $stmt->bind_param('s', $email);
                $stmt->execute();
                $r = $stmt->get_result()->fetch_row();
                if (!$r) {
                    continue;
                }
                $nama = [];
                foreach (['sim', 'stnk', 'foto_kendaraan', 'foto_wajah'] as $jenis) {
                    $sumber = dirname(__DIR__) . "/basisdata/contoh_dokumen/{$slug}_{$jenis}.png";
                    $tujuan = bin2hex(random_bytes(16)) . '.png';
                    $nama[$jenis] = is_file($sumber) && @copy($sumber, $folder . '/' . $tujuan) ? $tujuan : null;
                }
                if (in_array(null, $nama, true)) {
                    continue;
                }
                $id = (int) $r[0];
                $u = $k->prepare("INSERT INTO verifikasi_driver (id_driver, status, sim, stnk, foto_kendaraan, foto_wajah, diajukan, diperiksa)
                                  VALUES (?, 'aktif', ?, ?, ?, ?, NOW(), NOW())
                                  ON DUPLICATE KEY UPDATE status = 'aktif', sim = VALUES(sim), stnk = VALUES(stnk),
                                      foto_kendaraan = VALUES(foto_kendaraan), foto_wajah = VALUES(foto_wajah), diperiksa = NOW()");
                $u->bind_param('issss', $id, $nama['sim'], $nama['stnk'], $nama['foto_kendaraan'], $nama['foto_wajah']);
                $u->execute();
            }
            // Driver lain yang "aktif" tanpa dokumen lengkap dikembalikan ke belum mengajukan.
            $k->query("UPDATE verifikasi_driver SET status = 'belum', catatan = 'Status dicabut otomatis: dokumen belum lengkap.'
                       WHERE status = 'aktif' AND (sim IS NULL OR stnk IS NULL OR foto_kendaraan IS NULL OR foto_wajah IS NULL)");
            $k->query("UPDATE status_driver s JOIN verifikasi_driver v ON v.id_driver = s.id_driver SET s.online = 0 WHERE v.status <> 'aktif'");

            // D1/P3: rapikan data kendaraan lama (Title Case merek & warna, plat huruf besar berspasi).
            $hasil = $k->query('SELECT id_driver, merek, warna, plat FROM kendaraan')->fetch_all(MYSQLI_ASSOC);
            foreach ($hasil as $kd) {
                $merek = mb_convert_case(mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $kd['merek']))), MB_CASE_TITLE);
                $warna = mb_convert_case(mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $kd['warna']))), MB_CASE_TITLE);
                $mentah = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $kd['plat']));
                $plat = preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{0,3})$/', $mentah, $m) ? trim($m[1] . ' ' . $m[2] . ' ' . $m[3]) : (string) $kd['plat'];
                $u = $k->prepare('UPDATE kendaraan SET merek = ?, warna = ?, plat = ? WHERE id_driver = ?');
                $u->bind_param('sssi', $merek, $warna, $plat, $kd['id_driver']);
                $u->execute();
            }

            // P1: alamat rusak (dua alamat tersambung) -> sisakan satu alamat terakhir (yang sesuai titik peta tersimpan).
            $hasil = $k->query("SELECT id, alamat FROM pengguna WHERE alamat IS NOT NULL AND alamat <> ''")->fetch_all(MYSQLI_ASSOC);
            foreach ($hasil as $pg) {
                $bagian = preg_split('/(?<=Indonesia)\s*/u', (string) $pg['alamat'], -1, PREG_SPLIT_NO_EMPTY);
                $bagian = array_values(array_filter(array_map('trim', $bagian), fn ($b) => $b !== '' && $b !== ','));
                if (count($bagian) > 1) {
                    $bersih = mb_substr(ltrim(end($bagian), ', '), 0, 255);
                    $u = $k->prepare('UPDATE pengguna SET alamat = ? WHERE id = ?');
                    $u->bind_param('si', $bersih, $pg['id']);
                    $u->execute();
                }
            }
        },
    ];

    foreach ($langkah as $n => $jalan) {
        if ($n > $versi) {
            $jalan($k);
            $stmt = $k->prepare("INSERT INTO meta_skema (kunci, nilai) VALUES ('versi', ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");
            $v = (string) $n;
            $stmt->bind_param('s', $v);
            $stmt->execute();
        }
    }
}
