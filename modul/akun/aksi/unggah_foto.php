<?php

declare(strict_types=1);

/** Unggah / hapus foto profil (JPG/PNG, maks 2 MB). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_pengguna.php';

wajib_masuk();
$halamanProfil = url('akun', 'profil');
wajib_post_csrf($halamanProfil);

$id = (int) $_SESSION['pengguna']['id'];
$lama = $_SESSION['pengguna']['foto'] ?? null;

try {
    if (!empty($_POST['hapus'])) {
        ubah_foto_pengguna($id, null);
        hapus_unggahan($lama, true);
        $pesan = 'Foto profil dihapus.';
    } else {
        $baru = simpan_unggahan($_FILES['foto'] ?? [], true, 'Foto profil');
        ubah_foto_pengguna($id, $baru);
        hapus_unggahan($lama, true);
        $pesan = 'Foto profil diperbarui.';
    }
    simpan_sesi_pengguna(cari_pengguna_id($id));
} catch (RuntimeException $e) {
    kembali_galat($e->getMessage(), $halamanProfil);
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $halamanProfil);
}

flash_sukses($pesan);
alihkan($halamanProfil);
