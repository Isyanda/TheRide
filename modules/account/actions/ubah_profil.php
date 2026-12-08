<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/core/sesi.php';
require_once dirname(__DIR__, 3) . '/core/bantu.php';
require_once dirname(__DIR__, 3) . '/core/http.php';
require_once dirname(__DIR__, 3) . '/modules/account/data/kueri_pengguna.php';

if (!request_method('POST')) {
    http_response_code(405);
    exit('Method POST diperlukan.');
}

$userId = require_page_user();
if (!csrf_is_valid()) {
    simpan_pesan('error', 'Sesi formulir kedaluwarsa. Silakan coba lagi.');
    alihkan('?m=akun&a=profil');
}

$name = trim((string) ($_POST['name'] ?? ''));
$email = filter_var(strtolower(trim((string) ($_POST['email'] ?? ''))), FILTER_VALIDATE_EMAIL);

if ($name === '' || strlen($name) > 120 || $email === false || strlen((string) $email) > 190) {
    simpan_pesan('error', 'Isi nama lengkap dan email yang valid.');
    alihkan('?m=akun&a=profil');
}

/** @var mysqli $db */
$db = require dirname(__DIR__, 3) . '/core/koneksi.php';
try {
    perbarui_profil_pengguna($db, $userId, $name, $email);
    $_SESSION['pengguna']['nama'] = $name;
    $_SESSION['pengguna']['email'] = $email;
    simpan_pesan('success', 'Profil berhasil diperbarui.');
} catch (mysqli_sql_exception $error) {
    if ((int) $error->getCode() === 1062) {
        simpan_pesan('error', 'Email tersebut sudah digunakan oleh akun lain.');
    } else {
        throw $error;
    }
}

alihkan('?m=akun&a=profil');
