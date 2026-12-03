<?php

declare(strict_types=1);

/** Memproses perubahan profil (data diri atau kata sandi). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_pengguna.php';

wajib_masuk();
$halamanProfil = url('akun', 'profil');
wajib_post_csrf($halamanProfil);

$id = (int) $_SESSION['pengguna']['id'];

try {
    if (($_POST['bagian'] ?? '') === 'sandi') {
        $lama = (string) ($_POST['kata_sandi_lama'] ?? '');
        $baru = (string) ($_POST['kata_sandi_baru'] ?? '');
        $pengguna = cari_pengguna_id($id);
        if ($pengguna === null || !password_verify($lama, $pengguna['kata_sandi'])) {
            kembali_galat('Kata sandi sekarang salah.', $halamanProfil);
        }
        if (strlen($baru) < 8) {
            kembali_galat('Kata sandi baru minimal 8 karakter.', $halamanProfil);
        }
        ubah_kata_sandi($id, $baru);
        flash_sukses('Kata sandi berhasil diganti.');
        alihkan($halamanProfil);
    }

    $nama = trim(preg_replace('/\s+/', ' ', (string) ($_POST['nama'] ?? '')));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $noHp = preg_replace('/\D+/', '', (string) ($_POST['no_hp'] ?? ''));
    $alamat = trim(preg_replace('/\s+/', ' ', (string) ($_POST['alamat'] ?? '')));
    $alamatLat = is_numeric($_POST['alamat_lat'] ?? null) ? (float) $_POST['alamat_lat'] : null;
    $alamatLng = is_numeric($_POST['alamat_lng'] ?? null) ? (float) $_POST['alamat_lng'] : null;
    if ($alamat === '' || $alamatLat === null || $alamatLng === null
        || abs($alamatLat) > 90 || abs($alamatLng) > 180) {
        $alamatLat = $alamatLng = null; // titik peta hanya disimpan bila valid
    }

    if (mb_strlen($nama) < 3) {
        kembali_galat('Nama lengkap minimal 3 huruf.', $halamanProfil);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        kembali_galat('Format email tidak valid.', $halamanProfil);
    }
    $kontakDarurat = preg_replace('/\D+/', '', (string) ($_POST['kontak_darurat'] ?? ''));
    if ($kontakDarurat !== '' && !preg_match('/^(08|628)\d{8,11}$/', $kontakDarurat)) {
        kembali_galat('Nomor kontak darurat harus diawali 08 dan berisi 10–13 angka.', $halamanProfil);
    }
    if ($kontakDarurat !== '' && $kontakDarurat === $noHp) {
        kembali_galat('Kontak darurat harus nomor orang lain, bukan nomormu sendiri.', $halamanProfil);
    }
    if (substr_count(mb_strtolower($alamat), 'indonesia') > 1) {
        kembali_galat('Kolom alamat berisi lebih dari satu alamat. Hapus isinya lalu isi ulang satu alamat saja.', $halamanProfil);
    }
    if (mb_strlen($alamat) > 255) {
        kembali_galat('Alamat terlalu panjang (maksimal 255 karakter).', $halamanProfil);
    }
    if (!preg_match('/^08\d{8,11}$/', $noHp)) {
        kembali_galat('Nomor HP harus diawali 08 dan berisi 10–13 angka.', $halamanProfil);
    }
    $terpakai = kontak_terpakai($email, $noHp, $id);
    if ($terpakai['email'] || $terpakai['no_hp']) {
        kembali_galat(($terpakai['email'] ? 'Email' : 'Nomor HP') . ' sudah dipakai akun lain.', $halamanProfil);
    }

    ubah_data_pengguna($id, $nama, $email, $noHp, $alamat !== '' ? $alamat : null, $alamatLat, $alamatLng);
    ubah_kontak_darurat($id, $kontakDarurat !== '' ? $kontakDarurat : null);
    simpan_sesi_pengguna(cari_pengguna_id($id));
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $halamanProfil);
}

flash_sukses('Data diri berhasil disimpan.');
alihkan($halamanProfil);
