<?php

declare(strict_types=1);

/** Memproses tawaran harga balik dari driver. */

require_once __DIR__ . '/_bersama.php';

try {
    [$d, $pesanan] = siapkan_aksi_tawaran();
    $harga = (int) preg_replace('/\D+/', '', (string) ($_POST['harga'] ?? ''));
    $hargaPenumpang = (int) $pesanan['harga_tawaran'];
    $maks = max($hargaPenumpang * 3, $hargaPenumpang + 50000);

    if ($harga < $hargaPenumpang) {
        balas_aksi(false, 'Tawaran balik tidak boleh di bawah harga penumpang. Pakai tombol Terima untuk harga ' . format_rupiah($hargaPenumpang) . '.', url('driver', 'beranda'));
    }
    if ($harga > $maks) {
        balas_aksi(false, 'Tawaran terlalu tinggi. Maksimal ' . format_rupiah($maks) . ' untuk order ini.', url('driver', 'beranda'));
    }
    $harga = (int) (round($harga / 500) * 500);
    simpan_tawaran((int) $pesanan['id'], $d['id'], $harga, $harga === $hargaPenumpang ? 'terima' : 'tawar');
} catch (Throwable $e) {
    balas_aksi(false, pesan_galat_db($e), url('driver', 'beranda'));
}

balas_aksi(true, 'Tawaran ' . format_rupiah($harga) . ' terkirim. Tunggu penumpang memilih.', url('driver', 'beranda'));
