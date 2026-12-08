-- Skema tabel MySQL TawarJalan.
-- Bagian akun (pengguna & kendaraan). Tabel pesanan/tawaran ditambahkan oleh Database Administrator.

CREATE TABLE IF NOT EXISTS pengguna (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL,
    no_hp       VARCHAR(20)  NOT NULL,
    kata_sandi  VARCHAR(255) NOT NULL COMMENT 'hash password_hash()',
    peran       ENUM('penumpang','driver') NOT NULL DEFAULT 'penumpang',
    rating      DECIMAL(2,1) NOT NULL DEFAULT 5.0,
    alamat      VARCHAR(255) NULL COMMENT 'alamat tempat tinggal',
    alamat_lat  DECIMAL(10,7) NULL,
    alamat_lng  DECIMAL(10,7) NULL,
    dibuat      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_pengguna_email (email),
    UNIQUE KEY uk_pengguna_no_hp (no_hp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kendaraan (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_driver   INT UNSIGNED NOT NULL,
    jenis       ENUM('motor','mobil') NOT NULL DEFAULT 'mobil',
    merek       VARCHAR(80)  NOT NULL DEFAULT '',
    warna       VARCHAR(40)  NOT NULL DEFAULT '',
    plat        VARCHAR(20)  NOT NULL DEFAULT '',
    kursi       TINYINT UNSIGNED NOT NULL DEFAULT 1,
    diubah      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_kendaraan_driver (id_driver),
    CONSTRAINT fk_kendaraan_driver FOREIGN KEY (id_driver) REFERENCES pengguna (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Status online & lokasi terakhir driver
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS status_driver (
    id_driver   INT UNSIGNED NOT NULL,
    online      TINYINT(1) NOT NULL DEFAULT 0,
    lat         DECIMAL(10,7) NULL,
    lng         DECIMAL(10,7) NULL,
    diperbarui  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_driver),
    CONSTRAINT fk_status_driver FOREIGN KEY (id_driver) REFERENCES pengguna (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Pesanan perjalanan
-- status: menunggu (cari driver) -> menuju_jemput -> tiba -> berjalan -> selesai | dibatalkan
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pesanan (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_penumpang     INT UNSIGNED NOT NULL,
    id_driver        INT UNSIGNED NULL,
    layanan          ENUM('motor','mobil','mobil_xl') NOT NULL DEFAULT 'mobil',
    jemput           VARCHAR(255) NOT NULL,
    jemput_lat       DECIMAL(10,7) NOT NULL,
    jemput_lng       DECIMAL(10,7) NOT NULL,
    tujuan           VARCHAR(255) NOT NULL,
    tujuan_lat       DECIMAL(10,7) NOT NULL,
    tujuan_lng       DECIMAL(10,7) NOT NULL,
    jarak_km         DECIMAL(6,2) NOT NULL DEFAULT 0,
    harga_tawaran    INT UNSIGNED NOT NULL COMMENT 'harga yang diajukan penumpang',
    harga_akhir      INT UNSIGNED NULL COMMENT 'harga yang disepakati',
    status           ENUM('menunggu','menuju_jemput','tiba','berjalan','selesai','dibatalkan') NOT NULL DEFAULT 'menunggu',
    dibatalkan_oleh  ENUM('penumpang','driver','sistem') NULL,
    alasan_batal     VARCHAR(160) NULL,
    rating_driver    TINYINT UNSIGNED NULL COMMENT 'nilai dari penumpang untuk driver (1-5)',
    rating_penumpang TINYINT UNSIGNED NULL COMMENT 'nilai dari driver untuk penumpang (1-5)',
    dibuat           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    diterima_pada    DATETIME NULL,
    tiba_pada        DATETIME NULL,
    mulai_pada       DATETIME NULL,
    selesai_pada     DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_pesanan_status (status, layanan, dibuat),
    KEY idx_pesanan_penumpang (id_penumpang, status),
    KEY idx_pesanan_driver (id_driver, status),
    CONSTRAINT fk_pesanan_penumpang FOREIGN KEY (id_penumpang) REFERENCES pengguna (id) ON DELETE CASCADE,
    CONSTRAINT fk_pesanan_driver FOREIGN KEY (id_driver) REFERENCES pengguna (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Tawaran driver untuk sebuah pesanan (satu driver satu tawaran per pesanan)
-- jenis: terima (setuju harga penumpang) | tawar (mengajukan harga lain)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tawaran (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pesanan  INT UNSIGNED NOT NULL,
    id_driver   INT UNSIGNED NOT NULL,
    harga       INT UNSIGNED NOT NULL,
    jenis       ENUM('terima','tawar') NOT NULL DEFAULT 'tawar',
    status      ENUM('menunggu','dipilih','ditolak','dibatalkan') NOT NULL DEFAULT 'menunggu',
    dibuat      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_tawaran_pesanan_driver (id_pesanan, id_driver),
    KEY idx_tawaran_driver (id_driver, status),
    CONSTRAINT fk_tawaran_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan (id) ON DELETE CASCADE,
    CONSTRAINT fk_tawaran_driver FOREIGN KEY (id_driver) REFERENCES pengguna (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lokasi tersimpan penumpang (Kantor, Kampus, Kos, ...)
CREATE TABLE IF NOT EXISTS lokasi_tersimpan (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pengguna INT UNSIGNED NOT NULL,
    nama        VARCHAR(40)  NOT NULL,
    alamat      VARCHAR(255) NOT NULL,
    lat         DECIMAL(10,7) NOT NULL,
    lng         DECIMAL(10,7) NOT NULL,
    dibuat      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_lokasi_nama (id_pengguna, nama),
    CONSTRAINT fk_lokasi_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
