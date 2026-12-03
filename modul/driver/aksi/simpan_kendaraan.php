<?php

declare(strict_types=1);

/** Memproses data kendaraan driver (jenis layanan, merek, warna, plat, kursi). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_kendaraan.php';

wajib_masuk('driver');
$halamanProfil = url('akun', 'profil');
wajib_post_csrf($halamanProfil);

$jenis = info_layanan((string) ($_POST['jenis'] ?? 'mobil'))['kode'];
if ($jenis === 'mobil_xl') {
    $jenis = 'mobil'; // XL ditentukan dari jumlah kursi, jenis kendaraannya tetap mobil
}
// Rapikan input: "toyota  fortuner" -> "Toyota Fortuner", "l1234ab" -> "L 1234 AB".
$rapikan = fn (string $t): string => trim(preg_replace('/\s+/', ' ', $t));
$merek = mb_convert_case(mb_strtolower($rapikan((string) ($_POST['merek'] ?? ''))), MB_CASE_TITLE);
$merek = preg_replace_callback('/\b(Cr-V|Hr-V|Br-V|Wr-V|Cx-\d|Bmw|Mpv|Suv|Gt|Rs|Gr)\b/u', fn ($m) => mb_strtoupper($m[0]), $merek);
$warna = mb_convert_case(mb_strtolower($rapikan((string) ($_POST['warna'] ?? ''))), MB_CASE_TITLE);
$platMentah = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($_POST['plat'] ?? '')));
$kursi = $jenis === 'motor' ? 1 : ((int) ($_POST['kursi'] ?? 4) >= 6 ? 6 : 4);

if ($merek === '' || $warna === '') {
    kembali_galat('Merek dan warna kendaraan wajib diisi.', $halamanProfil);
}
if (!preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{0,3})$/', $platMentah, $m)) {
    kembali_galat('Format nomor polisi tidak valid. Contoh: L 1234 AB.', $halamanProfil);
}
$plat = trim($m[1] . ' ' . $m[2] . ' ' . $m[3]);

$id = (int) $_SESSION['pengguna']['id'];
$perluTinjau = false;
try {
    $lama = ambil_kendaraan_driver($id);
    $v = verifikasi_driver($id);
    // Driver yang sudah terverifikasi: ganti kendaraan/kapasitas harus disetujui admin lagi.
    if ($v['status'] === 'aktif' && $lama && trim((string) $lama['merek']) !== ''
        && ((int) $lama['kursi'] !== $kursi || strcasecmp((string) $lama['plat'], $plat) !== 0 || strcasecmp((string) $lama['merek'], $merek) !== 0)) {
        $perluTinjau = true;
        $catatan = 'Perubahan kendaraan: ' . $lama['merek'] . ' ' . $lama['plat'] . ' (' . (int) $lama['kursi'] . ' kursi) → '
            . $merek . ' ' . $plat . ' (' . $kursi . ' kursi). Unggah ulang STNK & foto kendaraan bila kendaraannya berbeda.';
        $stmt = db()->prepare("UPDATE verifikasi_driver SET status = 'menunggu', catatan = ?, diajukan = NOW() WHERE id_driver = ?");
        $stmt->bind_param('si', $catatan, $id);
        $stmt->execute();
        $mati = db()->prepare('UPDATE status_driver SET online = 0 WHERE id_driver = ?');
        $mati->bind_param('i', $id);
        $mati->execute();
    }
    simpan_kendaraan_driver($id, $jenis, $merek, $warna, $plat, $kursi);
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $halamanProfil);
}

flash_sukses($perluTinjau
    ? 'Perubahan kendaraan disimpan dan menunggu persetujuan admin. Sementara itu kamu belum bisa online.'
    : 'Data kendaraan disimpan. Kamu akan menerima order ' . nama_layanan_kecil(info_layanan(layanan_driver(['jenis' => $jenis, 'kursi' => $kursi]))['nama']) . '.');
alihkan($halamanProfil);
