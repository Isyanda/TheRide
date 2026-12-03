<?php

declare(strict_types=1);

/** Memproses penerimaan harga penumpang oleh driver (tawaran dengan harga yang sama). */

require_once __DIR__ . '/_bersama.php';

try {
    [$d, $pesanan] = siapkan_aksi_tawaran();
    simpan_tawaran((int) $pesanan['id'], $d['id'], (int) $pesanan['harga_tawaran'], 'terima');
} catch (Throwable $e) {
    balas_aksi(false, pesan_galat_db($e), url('driver', 'beranda'));
}

balas_aksi(true, 'Kamu menerima ' . format_rupiah((int) $pesanan['harga_tawaran']) . '. Tunggu penumpang memilihmu.', url('driver', 'beranda'));
