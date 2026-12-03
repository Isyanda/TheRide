<?php

declare(strict_types=1);

/**
 * Konfigurasi umum TawarJalan.
 * Nilai berikut adalah nilai awal dan dapat disesuaikan oleh tim.
 */

return [
    'nama_aplikasi' => 'TawarJalan',
    // Tarif lama (mobil). Dipertahankan agar kode lain yang sudah memakainya tetap jalan.
    'tarif_per_km' => 5000,
    // Layanan yang tersedia: khusus mobil (keputusan tim). Tarif dipakai untuk harga rekomendasi.
    'layanan' => [
        'mobil' => [
            'nama' => 'Mobil',
            'keterangan' => 'Nyaman, ber-AC',
            'tarif_per_km' => 5000,
            'tarif_minimum' => 15000,
            'kapasitas' => 4,
        ],
        // Mobil besar (MPV 6 kursi). Dilayani driver yang mobilnya berkursi 6 ke atas.
        'mobil_xl' => [
            'nama' => 'Mobil XL',
            'keterangan' => 'Lega, muat rombongan',
            'tarif_per_km' => 6500,
            'tarif_minimum' => 20000,
            'kapasitas' => 6,
        ],
    ],
    // Titik tengah peta bawaan sebelum lokasi pengguna diketahui (Surabaya).
    'pusat_peta' => [-7.2575, 112.7521],
    'batas_waktu_tawaran_detik' => 120,
    'radius_driver_km' => 3,
    'interval_polling_detik' => 5,
    // Potongan aplikasi dari setiap perjalanan (persen). 0 = tanpa potongan.
    'potongan_aplikasi_persen' => 10,
];
