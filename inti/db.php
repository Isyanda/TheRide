<?php

declare(strict_types=1);

/**
 * Fungsi db(): koneksi MySQLi dari konfigurasi lokal, dibuat sekali per request
 * dan baru tersambung saat pertama kali dipanggil.
 *
 * Untuk memudahkan pengembangan lokal: kalau database atau salah satu tabel wajib
 * belum ada, database dibuat dan basisdata/skema.sql + data_awal.sql dijalankan otomatis.
 */

if (!function_exists('db')) {
    function db(): mysqli
    {
        static $koneksi = null;
        if ($koneksi instanceof mysqli) {
            return $koneksi;
        }

        $configPath = dirname(__DIR__) . '/konfigurasi/basisdata.php';
        if (!is_file($configPath)) {
            throw new RuntimeException(
                'Konfigurasi database belum ada. Salin konfigurasi/basisdata.contoh.php menjadi konfigurasi/basisdata.php.'
            );
        }
        $cfg = require $configPath;

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $koneksi = new mysqli($cfg['host'], $cfg['username'], $cfg['password']);
        $koneksi->set_charset($cfg['charset'] ?? 'utf8mb4');
        // Samakan zona waktu MySQL dengan PHP (WIB) supaya NOW() dan date() selalu cocok.
        $koneksi->query("SET time_zone = '" . (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('P') . "'");

        $nama = str_replace('`', '', (string) $cfg['nama_database']);
        $koneksi->query("CREATE DATABASE IF NOT EXISTS `$nama` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $koneksi->select_db($nama);

        // Migrasi sederhana: kalau ada tabel wajib yang belum ada, jalankan skema (semua CREATE TABLE IF NOT EXISTS)
        // dan data awal (INSERT IGNORE). Aman dijalankan berulang.
        $wajib = ['pengguna', 'kendaraan', 'status_driver', 'pesanan', 'tawaran'];
        $ada = array_map(fn ($b) => $b[0], $koneksi->query('SHOW TABLES')->fetch_all());
        if (array_diff($wajib, $ada) !== []) {
            foreach (['skema.sql', 'data_awal.sql'] as $file) {
                $sql = (string) file_get_contents(dirname(__DIR__) . '/basisdata/' . $file);
                if (trim($sql) === '') {
                    continue;
                }
                $koneksi->multi_query($sql);
                do {
                    if ($hasil = $koneksi->store_result()) {
                        $hasil->free();
                    }
                } while ($koneksi->more_results() && $koneksi->next_result());
            }
        }

        // Perubahan skema setelah versi awal (dijalankan sekali per versi).
        require_once __DIR__ . '/migrasi.php';
        jalankan_migrasi($koneksi);

        return $koneksi;
    }
}
