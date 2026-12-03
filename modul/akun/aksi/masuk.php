<?php

declare(strict_types=1);

/** Memproses autentikasi pengguna (penumpang maupun driver). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_pengguna.php';

$halamanMasuk = url('akun', 'masuk');
wajib_post_csrf($halamanMasuk);

$login = trim((string) ($_POST['email'] ?? ''));
$kataSandi = (string) ($_POST['kata_sandi'] ?? '');
$inputLama = ['email' => $login];

if ($login === '' || $kataSandi === '') {
    kembali_galat('Isi email/nomor HP dan kata sandi.', $halamanMasuk, $inputLama);
}

try {
    $pengguna = cari_pengguna_login($login);
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $halamanMasuk, $inputLama);
}

if ($pengguna === null || !password_verify($kataSandi, $pengguna['kata_sandi'])) {
    kembali_galat('Email/nomor HP atau kata sandi salah.', $halamanMasuk, $inputLama);
}

if ((int) ($pengguna['nonaktif'] ?? 0) === 1) {
    kembali_galat('Akunmu dinonaktifkan admin. Alasan: ' . ($pengguna['alasan_nonaktif'] ?: 'tanpa alasan') . '. Hubungi admin TawarJalan bila ini keliru.', $halamanMasuk, $inputLama);
}

session_regenerate_id(true);
simpan_sesi_pengguna($pengguna);
unset($_SESSION['input_lama']);

if (!empty($_POST['ingat'])) {
    // Perpanjang umur cookie sesi menjadi 30 hari.
    $p = session_get_cookie_params();
    setcookie(session_name(), session_id(), [
        'expires' => time() + 60 * 60 * 24 * 30,
        'path' => $p['path'], 'domain' => $p['domain'], 'secure' => $p['secure'],
        'httponly' => true, 'samesite' => 'Lax',
    ]);
}

flash_sukses('Selamat datang, ' . explode(' ', $pengguna['nama'])[0] . '!');
alihkan(url_beranda($pengguna['peran']));
