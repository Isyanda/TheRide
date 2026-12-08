<?php

declare(strict_types=1);

/** Memproses pembuatan pesanan perjalanan oleh penumpang. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_pesanan.php';

wajib_masuk('penumpang');
$halamanPesan = url('pesanan', 'buat');
wajib_post_csrf($halamanPesan);

$idPenumpang = (int) $_SESSION['pengguna']['id'];
$angka = fn (string $k): ?float => is_numeric($_POST[$k] ?? null) ? (float) $_POST[$k] : null;

$layanan = info_layanan((string) ($_POST['layanan'] ?? 'mobil'));
$data = [
    'layanan' => $layanan['kode'],
    'jemput' => mb_substr(trim((string) ($_POST['jemput'] ?? '')), 0, 255),
    'tujuan' => mb_substr(trim((string) ($_POST['tujuan'] ?? '')), 0, 255),
    'jemput_lat' => $angka('jemput_lat'),
    'jemput_lng' => $angka('jemput_lng'),
    'tujuan_lat' => $angka('tujuan_lat'),
    'tujuan_lng' => $angka('tujuan_lng'),
    'jarak_km' => round((float) ($angka('jarak_km') ?? 0), 2),
    'harga_tawaran' => (int) preg_replace('/\D+/', '', (string) ($_POST['harga_tawaran'] ?? '')),
];

if (in_array(null, [$data['jemput_lat'], $data['jemput_lng'], $data['tujuan_lat'], $data['tujuan_lng']], true)) {
    kembali_galat('Tentukan titik jemput dan tujuan di peta dulu.', $halamanPesan);
}
if ($data['jemput'] === '' || $data['tujuan'] === '') {
    kembali_galat('Alamat jemput dan tujuan wajib diisi.', $halamanPesan);
}
if (jarak_km($data['jemput_lat'], $data['jemput_lng'], $data['tujuan_lat'], $data['tujuan_lng']) < 0.15) {
    kembali_galat('Titik jemput dan tujuan terlalu dekat.', $halamanPesan);
}
if ($data['jarak_km'] <= 0) {
    $data['jarak_km'] = round(jarak_km($data['jemput_lat'], $data['jemput_lng'], $data['tujuan_lat'], $data['tujuan_lng']) * 1.3, 2);
}
// Batas wajar harga: minimal tarif "mulai" layanan atau 70% harga rekomendasi (mana yang lebih tinggi),
// maksimal 5x harga rekomendasi. Divalidasi di server, tidak hanya di JavaScript.
$rekomendasi = max((int) $layanan['tarif_minimum'], (int) round($data['jarak_km'] * (int) $layanan['tarif_per_km'], -3));
$persenMin = (float) (konfigurasi_aplikasi()['persen_minimum_tawaran'] ?? 70) / 100;
$minimal = max((int) $layanan['tarif_minimum'], (int) (round($rekomendasi * $persenMin / 500) * 500));
if ($data['harga_tawaran'] < $minimal) {
    kembali_galat('Tawaran terlalu rendah. Minimal ' . format_rupiah($minimal) . ' untuk ' . nama_layanan_kecil($layanan['nama'])
        . ' sejauh ' . number_format($data['jarak_km'], 1, ',', '') . ' km (harga wajar ' . format_rupiah($rekomendasi) . ').', $halamanPesan);
}
if ($data['harga_tawaran'] > $rekomendasi * 5) {
    kembali_galat('Tawaran terlalu tinggi dibanding harga wajar ' . format_rupiah($rekomendasi) . '.', $halamanPesan);
}

try {
    if (pesanan_aktif($idPenumpang, 'penumpang')) {
        kembali_galat('Kamu masih punya pesanan yang berjalan.', url('tawaran', 'masuk'));
    }
    buat_pesanan($idPenumpang, $data);
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $halamanPesan);
}

flash_sukses('Pesanan dibuat. Driver di sekitar sedang melihat tawaranmu.');
alihkan(url('tawaran', 'masuk'));
