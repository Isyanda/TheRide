<?php

declare(strict_types=1);

/** Admin: kelola pengguna (penumpang & driver) — cari, filter, nonaktifkan / aktifkan kembali. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_admin.php';

wajib_masuk('admin');
$cari = mb_substr(trim((string) ($_GET['cari'] ?? '')), 0, 80);
$peran = in_array($_GET['peran'] ?? '', ['penumpang', 'driver'], true) ? $_GET['peran'] : 'semua';
$status = in_array($_GET['status'] ?? '', ['aktif', 'nonaktif'], true) ? $_GET['status'] : 'semua';
try {
    $daftar = cari_pengguna_admin($cari, $peran, $status);
} catch (Throwable $e) {
    $daftar = [];
    $_SESSION['flash'] = ['jenis' => 'galat', 'pesan' => pesan_galat_db($e)];
}
$kembali = url('admin', 'pengguna', array_filter(['cari' => $cari, 'peran' => $peran !== 'semua' ? $peran : null, 'status' => $status !== 'semua' ? $status : null]));

mulai_halaman('Kelola pengguna', ['peran' => 'admin', 'aktif' => 'pengguna', 'pita' => [
    'sapaan' => 'Panel admin', 'judul' => 'Kelola pengguna',
    'keterangan' => count($daftar) . ' akun ditemukan. Akun nonaktif tidak bisa masuk sampai diaktifkan kembali.',
]]);
?>
<div class="wadah">
    <form class="kartu filter-admin" method="get" action="<?= e(url_dasar() . '/') ?>">
        <input type="hidden" name="m" value="admin"><input type="hidden" name="a" value="pengguna">
        <div class="isian"><label for="cari">Cari</label>
            <input class="masukan" id="cari" name="cari" type="search" value="<?= e($cari) ?>" placeholder="Nama, email, atau nomor HP"></div>
        <div class="isian"><label for="peran">Peran</label>
            <select class="masukan" id="peran" name="peran"><?php foreach (['semua' => 'Semua', 'penumpang' => 'Penumpang', 'driver' => 'Driver'] as $k => $t): ?><option value="<?= $k ?>" <?= $peran === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
        <div class="isian"><label for="status">Status akun</label>
            <select class="masukan" id="status" name="status"><?php foreach (['semua' => 'Semua', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $k => $t): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
        <button class="tombol tombol-utama" type="submit">Terapkan</button>
    </form>

    <?php if (!$daftar): ?>
        <div class="kartu kosong"><strong>Tidak ada pengguna yang cocok</strong>Coba kata kunci atau filter lain.</div>
    <?php else: ?>
    <div class="kartu tabel-wadah">
        <table class="tabel tabel-pengguna">
            <thead><tr><th>Pengguna</th><th>Peran</th><th>Status</th><th class="kanan">Perjalanan</th><th class="kanan">Laporan</th><th>Tindakan</th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $u): ?>
                <tr>
                    <td><span class="lawan"><?= avatar((string) $u['nama'], $u['foto'], 'avatar-kecil') ?><span><strong><?= e($u['nama']) ?></strong><br>
                        <small class="redup"><?= e($u['email']) ?> · <a href="tel:<?= e($u['no_hp']) ?>"><?= e($u['no_hp']) ?></a></small></span></span></td>
                    <td><?= $u['peran'] === 'driver' ? 'Driver' : 'Penumpang' ?></td>
                    <td>
                        <?php if ((int) $u['nonaktif'] === 1): ?>
                            <span class="lencana lencana-merah">Nonaktif</span><small class="alasan-batal"><?= e((string) $u['alasan_nonaktif']) ?></small>
                        <?php else: ?>
                            <span class="lencana lencana-hijau">Aktif</span>
                        <?php endif; ?>
                        <?php if ($u['peran'] === 'driver'): [$lv, $wv] = label_verifikasi((string) $u['status_verifikasi']); ?>
                            <br><a class="lencana lencana-<?= e($wv) ?>" href="<?= e(url('admin', 'verifikasi', ['status' => $u['status_verifikasi']]) . '#driver-' . (int) $u['id']) ?>"><?= e($lv) ?></a>
                        <?php endif; ?>
                    </td>
                    <td class="kanan"><?= (int) $u['perjalanan'] ?></td>
                    <td class="kanan"><?= (int) $u['jumlah_laporan'] > 0 ? '<span class="lencana lencana-merah">' . (int) $u['jumlah_laporan'] . '</span>' : '0' ?></td>
                    <td><?php $akun = $u; require __DIR__ . '/bagian_aksi_akun.php'; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php
selesai_halaman();
