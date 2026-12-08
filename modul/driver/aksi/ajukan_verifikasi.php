<?php

declare(strict_types=1);

/** Driver mengunggah dokumen verifikasi (SIM, STNK, foto kendaraan, foto wajah) lalu mengajukan ke admin. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__, 2) . '/akun/data/kueri_pengguna.php';

wajib_masuk('driver');
$halaman = url('akun', 'profil') . '#verifikasi';
wajib_post_csrf($halaman);

const DOKUMEN_DRIVER = ['sim' => 'Foto SIM', 'stnk' => 'Foto STNK', 'foto_kendaraan' => 'Foto kendaraan', 'foto_wajah' => 'Foto wajah'];

$id = (int) $_SESSION['pengguna']['id'];
$baru = [];
try {
    $v = verifikasi_driver($id);
    if ($v['status'] === 'aktif' && empty($v['catatan'])) {
        kembali_galat('Akunmu sudah terverifikasi.', $halaman);
    }
    foreach (DOKUMEN_DRIVER as $kolom => $label) {
        if (($_FILES[$kolom]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $baru[$kolom] = simpan_unggahan($_FILES[$kolom], false, $label);
        }
    }
    $hasil = array_merge(array_intersect_key($v, DOKUMEN_DRIVER), $baru);
    $kurang = array_keys(array_filter($hasil, fn ($f) => empty($f)));
    if ($kurang) {
        foreach ($baru as $f) { hapus_unggahan($f, false); }
        kembali_galat('Lengkapi dulu: ' . implode(', ', array_map(fn ($k) => strtolower(DOKUMEN_DRIVER[$k]), $kurang)) . '.', $halaman);
    }

    $stmt = db()->prepare(
        "INSERT INTO verifikasi_driver (id_driver, status, sim, stnk, foto_kendaraan, foto_wajah, diajukan, alasan)
         VALUES (?, 'menunggu', ?, ?, ?, ?, NOW(), NULL)
         ON DUPLICATE KEY UPDATE status = 'menunggu', sim = VALUES(sim), stnk = VALUES(stnk),
             foto_kendaraan = VALUES(foto_kendaraan), foto_wajah = VALUES(foto_wajah), diajukan = NOW(), alasan = NULL"
    );
    $stmt->bind_param('issss', $id, $hasil['sim'], $hasil['stnk'], $hasil['foto_kendaraan'], $hasil['foto_wajah']);
    $stmt->execute();
    // Dokumen lama yang diganti dihapus dari server.
    foreach ($baru as $kolom => $f) {
        if (!empty($v[$kolom]) && $v[$kolom] !== $f) {
            hapus_unggahan($v[$kolom], false);
        }
    }
    // Foto wajah sekalian jadi foto profil kalau driver belum punya.
    if (isset($baru['foto_wajah']) && empty($_SESSION['pengguna']['foto'])) {
        $sumber = folder_unggah(false) . '/' . $baru['foto_wajah'];
        $salinan = bin2hex(random_bytes(16)) . '.' . pathinfo($baru['foto_wajah'], PATHINFO_EXTENSION);
        if (@copy($sumber, folder_unggah(true) . '/' . $salinan)) {
            ubah_foto_pengguna($id, $salinan);
        }
    }
    $mati = db()->prepare('UPDATE status_driver SET online = 0 WHERE id_driver = ?');
    $mati->bind_param('i', $id);
    $mati->execute();
    simpan_sesi_pengguna(cari_pengguna_id($id));
} catch (RuntimeException $e) {
    foreach ($baru as $f) { hapus_unggahan($f, false); }
    kembali_galat($e->getMessage(), $halaman);
} catch (Throwable $e) {
    foreach ($baru as $f) { hapus_unggahan($f, false); }
    kembali_galat(pesan_galat_db($e), $halaman);
}

flash_sukses('Dokumen terkirim. Admin akan memeriksa dan mengaktifkan akunmu.');
alihkan($halaman);
