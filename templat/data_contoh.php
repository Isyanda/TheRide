<?php

declare(strict_types=1);

/**
 * Data contoh untuk pratinjau tampilan sebelum backend dan database siap.
 * Backend cukup mengisi variabel dengan nama yang sama sebelum file tampilan dipanggil,
 * maka data contoh ini otomatis tidak dipakai.
 */

return [
    'pengguna_penumpang' => [
        'id' => 1,
        'nama' => 'Rina Kartika',
        'email' => 'rina@contoh.id',
        'no_hp' => '081234567890',
        'peran' => 'penumpang',
        'bergabung' => '2026-09-14',
    ],
    'pengguna_driver' => [
        'id' => 2,
        'nama' => 'Budi Santoso',
        'email' => 'budi@contoh.id',
        'no_hp' => '085711223344',
        'peran' => 'driver',
        'bergabung' => '2026-08-02',
        'rating' => 4.8,
    ],
    'kendaraan' => [
        'jenis' => 'mobil',
        'merek' => 'Toyota Avanza',
        'warna' => 'Silver',
        'plat' => 'AB 1234 XY',
        'tahun' => 2021,
        'kursi' => 6,
    ],
    'kendaraan_motor' => [
        'jenis' => 'motor',
        'merek' => 'Honda Vario 160',
        'warna' => 'Hitam',
        'plat' => 'AB 4521 RF',
        'tahun' => 2023,
        'kursi' => 1,
    ],
    'pesanan_aktif' => [
        'id' => 1042,
        'layanan' => 'mobil',
        'jemput' => 'Stasiun Tugu Yogyakarta',
        'tujuan' => 'Kampus UGM, Bulaksumur',
        'jemput_lat' => -7.7893,
        'jemput_lng' => 110.3636,
        'tujuan_lat' => -7.7713,
        'tujuan_lng' => 110.3776,
        'jarak_km' => 3.4,
        'harga_tawaran' => 15000,
        'dibuat' => time() - 25,
    ],
    'tawaran' => [
        ['id' => 1, 'driver' => 'Budi Santoso', 'rating' => 4.8, 'perjalanan' => 312, 'layanan' => 'mobil', 'mobil' => 'Toyota Avanza · Silver', 'plat' => 'AB 1234 XY', 'harga' => 15000, 'eta_menit' => 4, 'jarak_km' => 1.1, 'sisa_detik' => 95],
        ['id' => 2, 'driver' => 'Agus Prasetyo', 'rating' => 4.9, 'perjalanan' => 870, 'layanan' => 'mobil', 'mobil' => 'Honda Brio · Putih', 'plat' => 'AB 8812 KC', 'harga' => 18000, 'eta_menit' => 2, 'jarak_km' => 0.6, 'sisa_detik' => 110],
        ['id' => 3, 'driver' => 'Wahyu Nugroho', 'rating' => 4.6, 'perjalanan' => 128, 'layanan' => 'mobil', 'mobil' => 'Daihatsu Xenia · Hitam', 'plat' => 'AB 1530 TF', 'harga' => 17000, 'eta_menit' => 7, 'jarak_km' => 2.3, 'sisa_detik' => 64],
    ],
    'tawaran_motor' => [
        ['id' => 11, 'driver' => 'Rizky Hidayat', 'rating' => 4.9, 'perjalanan' => 1204, 'layanan' => 'motor', 'mobil' => 'Honda Vario 160 · Hitam', 'plat' => 'AB 4521 RF', 'harga' => 8000, 'eta_menit' => 2, 'jarak_km' => 0.4, 'sisa_detik' => 104],
        ['id' => 12, 'driver' => 'Dedi Kurniawan', 'rating' => 4.7, 'perjalanan' => 433, 'layanan' => 'motor', 'mobil' => 'Yamaha NMAX · Biru', 'plat' => 'AB 3310 UG', 'harga' => 9000, 'eta_menit' => 3, 'jarak_km' => 0.9, 'sisa_detik' => 88],
    ],
    'riwayat' => [
        ['id' => 1042, 'layanan' => 'mobil', 'tanggal' => '2026-12-02 13:40', 'jemput' => 'Stasiun Tugu Yogyakarta', 'tujuan' => 'Kampus UGM, Bulaksumur', 'harga' => 15000, 'tawaran_awal' => 15000, 'status' => 'menunggu', 'lawan' => null],
        ['id' => 1031, 'layanan' => 'motor', 'tanggal' => '2026-11-30 19:12', 'jemput' => 'Malioboro Mall', 'tujuan' => 'Jl. Kaliurang Km 5', 'harga' => 12000, 'tawaran_awal' => 10000, 'status' => 'selesai', 'lawan' => 'Agus Prasetyo'],
        ['id' => 1018, 'layanan' => 'mobil', 'tanggal' => '2026-11-27 07:05', 'jemput' => 'Kos Pogung Baru', 'tujuan' => 'Bandara YIA', 'harga' => 165000, 'tawaran_awal' => 150000, 'status' => 'selesai', 'lawan' => 'Budi Santoso'],
        ['id' => 1009, 'layanan' => 'motor', 'tanggal' => '2026-11-25 16:48', 'jemput' => 'Ambarrukmo Plaza', 'tujuan' => 'Tugu Yogyakarta', 'harga' => 11000, 'tawaran_awal' => 11000, 'status' => 'dibatalkan', 'lawan' => null],
    ],
    'pesanan_sekitar' => [
        ['id' => 1042, 'layanan' => 'mobil', 'penumpang' => 'Rina K.', 'jemput' => 'Stasiun Tugu Yogyakarta', 'tujuan' => 'Kampus UGM, Bulaksumur', 'jarak_km' => 3.4, 'jarak_jemput_km' => 1.1, 'harga' => 15000, 'lat' => -7.7893, 'lng' => 110.3636, 'menit_lalu' => 1],
        ['id' => 1043, 'layanan' => 'mobil', 'penumpang' => 'Dimas A.', 'jemput' => 'Jl. Malioboro', 'tujuan' => 'Terminal Giwangan', 'jarak_km' => 6.2, 'jarak_jemput_km' => 1.8, 'harga' => 28000, 'lat' => -7.7926, 'lng' => 110.3658, 'menit_lalu' => 2],
        ['id' => 1044, 'layanan' => 'mobil', 'penumpang' => 'Sekar P.', 'jemput' => 'Galeria Mall', 'tujuan' => 'Prambanan', 'jarak_km' => 16.5, 'jarak_jemput_km' => 2.6, 'harga' => 70000, 'lat' => -7.7830, 'lng' => 110.3810, 'menit_lalu' => 4],
        ['id' => 1045, 'layanan' => 'motor', 'penumpang' => 'Fajar R.', 'jemput' => 'Kos Karangmalang', 'tujuan' => 'Kampus UNY', 'jarak_km' => 1.9, 'jarak_jemput_km' => 0.8, 'harga' => 8000, 'lat' => -7.7760, 'lng' => 110.3870, 'menit_lalu' => 1],
        ['id' => 1046, 'layanan' => 'motor', 'penumpang' => 'Nadia S.', 'jemput' => 'Pasar Kranggan', 'tujuan' => 'Jl. Kaliurang Km 7', 'jarak_km' => 5.4, 'jarak_jemput_km' => 1.4, 'harga' => 13000, 'lat' => -7.7835, 'lng' => 110.3620, 'menit_lalu' => 3],
    ],
    'statistik_driver' => [
        'perjalanan_hari_ini' => 6,
        'pendapatan_hari_ini' => 187000,
        'tawaran_diterima' => '6 dari 9',
    ],
];
