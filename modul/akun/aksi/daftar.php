<?php

declare(strict_types=1);

/** Memproses registrasi penumpang atau driver. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_pengguna.php';
require_once dirname(__DIR__, 2) . '/driver/data/kueri_kendaraan.php';

$halamanDaftar = url('akun', 'daftar');
wajib_post_csrf($halamanDaftar);

$nama = trim(preg_replace('/\s+/', ' ', (string) ($_POST['nama'] ?? '')));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$noHp = preg_replace('/\D+/', '', (string) ($_POST['no_hp'] ?? ''));
$kataSandi = (string) ($_POST['kata_sandi'] ?? '');
$konfirmasi = (string) ($_POST['konfirmasi_sandi'] ?? '');
$peran = ($_POST['peran'] ?? '') === 'driver' ? 'driver' : 'penumpang';
$jenis = info_layanan((string) ($_POST['jenis_kendaraan'] ?? 'mobil'))['kode'];
if ($jenis === 'mobil_xl') {
    $jenis = 'mobil';
}

$inputLama = ['nama' => $nama, 'email' => $email, 'no_hp' => $noHp, 'peran' => $peran, 'jenis_kendaraan' => $jenis];

if (mb_strlen($nama) < 3) {
    kembali_galat('Nama lengkap minimal 3 huruf.', $halamanDaftar, $inputLama);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    kembali_galat('Format email tidak valid.', $halamanDaftar, $inputLama);
}
if (!preg_match('/^08\d{8,11}$/', $noHp)) {
    kembali_galat('Nomor HP harus diawali 08 dan berisi 10–13 angka.', $halamanDaftar, $inputLama);
}
if (strlen($kataSandi) < 8) {
    kembali_galat('Kata sandi minimal 8 karakter.', $halamanDaftar, $inputLama);
}
if ($kataSandi !== $konfirmasi) {
    kembali_galat('Ulangi kata sandi tidak sama.', $halamanDaftar, $inputLama);
}

try {
    $terpakai = kontak_terpakai($email, $noHp);
    if ($terpakai['email']) {
        kembali_galat('Email sudah terdaftar. Silakan masuk.', $halamanDaftar, $inputLama);
    }
    if ($terpakai['no_hp']) {
        kembali_galat('Nomor HP sudah terdaftar. Silakan masuk.', $halamanDaftar, $inputLama);
    }

    db()->begin_transaction();
    $id = buat_pengguna($nama, $email, $noHp, $kataSandi, $peran);
    if ($peran === 'driver') {
        simpan_kendaraan_driver($id, $jenis, '', '', '', $jenis === 'motor' ? 1 : 4);
    }
    db()->commit();
    $pengguna = cari_pengguna_id($id);
} catch (Throwable $e) {
    try { db()->rollback(); } catch (Throwable) {}
    kembali_galat(pesan_galat_db($e), $halamanDaftar, $inputLama);
}

session_regenerate_id(true);
simpan_sesi_pengguna($pengguna);
unset($_SESSION['input_lama']);

if ($peran === 'driver') {
    flash_sukses('Akun driver dibuat. Lengkapi data kendaraan dan unggah dokumen verifikasi supaya admin bisa mengaktifkan akunmu.');
    alihkan(url('akun', 'profil'));
}
flash_sukses('Akun berhasil dibuat. Selamat datang, ' . explode(' ', $nama)[0] . '!');
alihkan(url_beranda('penumpang'));
