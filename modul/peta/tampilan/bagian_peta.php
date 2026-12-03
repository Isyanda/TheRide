<?php

declare(strict_types=1);

/**
 * Komponen peta yang dapat digunakan ulang.
 * Variabel opsional sebelum di-require:
 *   $petaId     id elemen (default "peta")
 *   $petaMode   "pilih" (penumpang memilih titik), "rute" (tampil rute), "order" (driver melihat order sekitar)
 *   $petaPusat  [lat, lng]
 *   $petaData   array yang dikirim ke JS sebagai JSON (titik, order, dll.)
 *   $petaKelas  kelas CSS tambahan
 */

$petaId ??= 'peta';
$petaMode ??= 'rute';
// Kalau halaman memberi $petaPusat (dari data asli), peta tidak diarahkan ulang ke perkiraan lokasi pengguna.
$petaPusatPasti = isset($petaPusat);
$petaPusat ??= konfigurasi_aplikasi()['pusat_peta'] ?? [-7.2575, 112.7521];
$petaData ??= [];
$petaKelas ??= '';
?>
<div id="<?= e($petaId) ?>"
     class="peta <?= e($petaKelas) ?>"
     data-peta="<?= e($petaMode) ?>"
     data-pusat="<?= e(json_encode($petaPusat)) ?>"
     data-pusat-pasti="<?= $petaPusatPasti ? '1' : '0' ?>"
     data-isi="<?= e(json_encode($petaData, JSON_UNESCAPED_UNICODE)) ?>"
     role="application"
     aria-label="Peta"></div>
