-- Data awal/dummy untuk pengujian lokal.
-- Semua akun contoh memakai kata sandi: rahasia123

INSERT IGNORE INTO pengguna (id, nama, email, no_hp, kata_sandi, peran, rating, dibuat) VALUES
(1, 'Rina Kartika',  'rina@contoh.id',  '081234567890', '$2y$10$BdovC56WSKl5vYKJfUrgBePduNeVJD4lWo42wKntVt2pgtg2rK/B2', 'penumpang', 5.0, '2026-09-14 10:00:00'),
(2, 'Budi Santoso',  'budi@contoh.id',  '085711223344', '$2y$10$BdovC56WSKl5vYKJfUrgBePduNeVJD4lWo42wKntVt2pgtg2rK/B2', 'driver',    4.8, '2026-08-02 09:00:00'),
(3, 'Rizky Hidayat', 'rizky@contoh.id', '087812345678', '$2y$10$BdovC56WSKl5vYKJfUrgBePduNeVJD4lWo42wKntVt2pgtg2rK/B2', 'driver',    4.9, '2026-07-21 08:00:00');

INSERT IGNORE INTO kendaraan (id_driver, jenis, merek, warna, plat, kursi) VALUES
(2, 'mobil', 'Toyota Avanza',   'Silver', 'AB 1234 XY', 6),
(3, 'mobil', 'Honda Brio',      'Merah',  'L 4521 RF', 4);
