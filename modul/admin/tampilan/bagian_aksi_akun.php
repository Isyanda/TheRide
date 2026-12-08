<?php

declare(strict_types=1);

/**
 * Tombol kelola akun untuk admin: cabut verifikasi (driver aktif), nonaktifkan / aktifkan kembali.
 * Butuh: $akun (id, nama, peran, nonaktif, status_verifikasi), $kembali (URL admin).
 */
$idAkun = (int) $akun['id'];
?>
<div class="aksi-akun">
    <?php if ($akun['peran'] === 'driver' && ($akun['status_verifikasi'] ?? '') === 'aktif' && (int) $akun['nonaktif'] === 0): ?>
    <details class="aksi-lipat">
        <summary class="tombol tombol-sekunder tombol-kecil">Cabut verifikasi</summary>
        <form method="post" action="<?= e(url('admin', 'aksi_kelola_akun')) ?>">
            <?= input_csrf() ?><input type="hidden" name="id_pengguna" value="<?= $idAkun ?>"><input type="hidden" name="aksi" value="cabut">
            <input type="hidden" name="kembali" value="<?= e($kembali) ?>">
            <label class="sr-only" for="alasan-cabut-<?= $idAkun ?>">Alasan cabut verifikasi</label>
            <input class="masukan" id="alasan-cabut-<?= $idAkun ?>" name="alasan" maxlength="255" required placeholder="Alasan, mis. SIM kedaluwarsa">
            <button class="tombol tombol-bahaya tombol-kecil" type="submit">Cabut</button>
        </form>
    </details>
    <?php endif; ?>
    <?php if ((int) $akun['nonaktif'] === 1): ?>
    <form method="post" action="<?= e(url('admin', 'aksi_kelola_akun')) ?>">
        <?= input_csrf() ?><input type="hidden" name="id_pengguna" value="<?= $idAkun ?>"><input type="hidden" name="aksi" value="aktifkan">
        <input type="hidden" name="kembali" value="<?= e($kembali) ?>">
        <button class="tombol tombol-utama tombol-kecil" type="submit">Aktifkan kembali</button>
    </form>
    <?php else: ?>
    <details class="aksi-lipat">
        <summary class="tombol tombol-bahaya tombol-kecil">Nonaktifkan akun</summary>
        <form method="post" action="<?= e(url('admin', 'aksi_kelola_akun')) ?>" onsubmit="return confirm('Nonaktifkan akun <?= e(addslashes((string) $akun['nama'])) ?>? Dia tidak bisa masuk sampai diaktifkan lagi.')">
            <?= input_csrf() ?><input type="hidden" name="id_pengguna" value="<?= $idAkun ?>"><input type="hidden" name="aksi" value="nonaktifkan">
            <input type="hidden" name="kembali" value="<?= e($kembali) ?>">
            <label class="sr-only" for="alasan-nonaktif-<?= $idAkun ?>">Alasan menonaktifkan</label>
            <input class="masukan" id="alasan-nonaktif-<?= $idAkun ?>" name="alasan" maxlength="255" required placeholder="Alasan, mis. pelanggaran berulang">
            <button class="tombol tombol-bahaya tombol-kecil" type="submit">Nonaktifkan</button>
        </form>
    </details>
    <?php endif; ?>
</div>
