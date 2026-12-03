<?php

declare(strict_types=1);

/** Endpoint JSON: simpan titik jemput/tujuan sebagai lokasi tersimpan penumpang. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_lokasi.php';

$pengguna = api_wajib_masuk('penumpang');
api_wajib_post_csrf();

$nama = trim(preg_replace('/\s+/', ' ', (string) ($_POST['nama'] ?? '')));
$alamat = trim(preg_replace('/\s+/', ' ', (string) ($_POST['alamat'] ?? '')));
$lat = filter_var($_POST['lat'] ?? null, FILTER_VALIDATE_FLOAT);
$lng = filter_var($_POST['lng'] ?? null, FILTER_VALIDATE_FLOAT);

if (mb_strlen($nama) < 2 || mb_strlen($nama) > 40) {
    kirim_json(['ok' => false, 'pesan' => 'Nama lokasi 2–40 karakter.'], 422);
}
if (mb_strtolower($nama) === 'rumah') {
    kirim_json(['ok' => false, 'pesan' => 'Alamat rumah diatur di halaman Profil.'], 422);
}
if ($lat === false || $lng === false || $lat === null || abs($lat) > 90 || abs($lng) > 180) {
    kirim_json(['ok' => false, 'pesan' => 'Titik lokasi tidak valid.'], 422);
}
$alamat = mb_substr($alamat !== '' ? $alamat : sprintf('%.6f, %.6f', $lat, $lng), 0, 255);

try {
    $galat = simpan_lokasi_tersimpan((int) $pengguna['id'], $nama, $alamat, (float) $lat, (float) $lng);
    if ($galat !== null) {
        kirim_json(['ok' => false, 'pesan' => $galat], 422);
    }
    kirim_json(['ok' => true, 'pesan' => 'Lokasi "' . $nama . '" disimpan.', 'lokasi' => daftar_lokasi_tersimpan((int) $pengguna['id'])]);
} catch (Throwable $e) {
    kirim_json(['ok' => false, 'pesan' => pesan_galat_db($e)], 500);
}
