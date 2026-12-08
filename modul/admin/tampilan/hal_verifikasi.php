<?php

declare(strict_types=1);

/** Halaman admin: memeriksa dokumen driver lalu menyetujui atau menolak. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_admin.php';

wajib_masuk('admin');

$filter = in_array($_GET['status'] ?? '', ['menunggu', 'aktif', 'ditolak', 'belum', 'semua'], true) ? $_GET['status'] : 'menunggu';
try {
    $daftar = daftar_verifikasi_driver($filter);
    $menunggu = hitung_verifikasi_menunggu();
} catch (Throwable $e) {
    $daftar = [];
    $menunggu = 0;
    $_SESSION['flash'] = ['jenis' => 'galat', 'pesan' => pesan_galat_db($e)];
}
$dokumen = ['sim' => 'SIM', 'stnk' => 'STNK', 'foto_kendaraan' => 'Kendaraan (plat terlihat)', 'foto_wajah' => 'Wajah'];

mulai_halaman('Verifikasi driver', ['peran' => 'admin', 'aktif' => 'verifikasi', 'pita' => [
    'sapaan' => 'Panel admin',
    'judul' => 'Verifikasi driver',
    'keterangan' => $menunggu . ' pengajuan menunggu diperiksa. Cocokkan wajah, SIM, STNK, dan plat kendaraan sebelum menyetujui.',
]]);
?>
<div class="wadah">
    <nav class="tab-filter kartu" aria-label="Filter status">
        <?php foreach (['menunggu' => 'Menunggu', 'ditolak' => 'Ditolak', 'belum' => 'Belum mengajukan', 'aktif' => 'Aktif', 'semua' => 'Semua'] as $k => $t): ?>
            <a href="<?= e(url('admin', 'verifikasi', ['status' => $k])) ?>" <?= $filter === $k ? 'aria-current="page"' : '' ?>><?= e($t) ?><?= $k === 'menunggu' && $menunggu ? ' <span class="angka-kecil">' . $menunggu . '</span>' : '' ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$daftar): ?>
        <div class="kartu kosong"><strong>Tidak ada driver di daftar ini</strong>Pengajuan baru akan muncul di tab Menunggu.</div>
    <?php endif; ?>

    <?php foreach ($daftar as $d): [$label, $warna] = label_verifikasi($d['status']); ?>
    <article class="kartu kartu-verifikasi" id="driver-<?= (int) $d['id'] ?>">
        <div class="kartu-kepala">
            <div class="verifikasi-identitas">
                <?= avatar($d['nama'], $d['foto'], 'avatar-besar') ?>
                <div>
                    <h2><?= e($d['nama']) ?></h2>
                    <p><?= e($d['email']) ?> · <?= e($d['no_hp']) ?> · daftar <?= e(tanggal_id(strtotime((string) $d['dibuat']), false)) ?></p>
                    <p><strong><?= e(trim(($d['merek'] ?? '') . ' ' . ($d['warna'] ?? '')) ?: 'Kendaraan belum diisi') ?></strong>
                        <?php if (!empty($d['plat'])): ?> · <span class="plat plat-kecil"><?= e($d['plat']) ?></span> · <?= (int) $d['kursi'] ?> kursi (<?= (int) $d['kursi'] >= 6 ? 'Mobil XL' : 'Mobil' ?>)<?php endif; ?></p>
                </div>
            </div>
            <span class="lencana-tumpuk">
                <span class="lencana lencana-<?= e($warna) ?>"><?= e($label) ?></span>
                <?php if ((int) $d['nonaktif'] === 1): ?><span class="lencana lencana-merah">Akun nonaktif</span><?php endif; ?>
            </span>
        </div>
        <?php if ($d['catatan']): ?><p class="kartu-isi catatan-verifikasi"><?= ikon('label', 14) ?> <?= e($d['catatan']) ?></p><?php endif; ?>
        <?php if ($d['status'] === 'ditolak' && $d['alasan']): ?><p class="kartu-isi catatan-verifikasi merah">Ditolak: <?= e($d['alasan']) ?></p><?php endif; ?>
        <div class="kartu-isi galeri-dokumen">
            <?php foreach ($dokumen as $kolom => $teks): ?>
            <figure>
                <?php if (!empty($d[$kolom])): $src = url('admin', 'dokumen', ['id' => (int) $d['id'], 'jenis' => $kolom]); ?>
                    <a href="<?= e($src) ?>" target="_blank" rel="noopener" data-lightbox data-judul="<?= e($teks . ' · ' . $d['nama']) ?>"><img src="<?= e($src) ?>" alt="<?= e($teks . ' ' . $d['nama']) ?>" loading="lazy"></a>
                <?php else: ?>
                    <span class="dokumen-kosong">Belum ada</span>
                <?php endif; ?>
                <figcaption><?= e($teks) ?></figcaption>
            </figure>
            <?php endforeach; ?>
        </div>
        <?php $lengkap = dokumen_lengkap($d); if ($d['status'] === 'menunggu'): ?>
        <div class="kartu-kaki aksi-verifikasi">
            <form method="post" action="<?= e(url('admin', 'aksi_putuskan')) ?>">
                <?= input_csrf() ?><input type="hidden" name="id_driver" value="<?= (int) $d['id'] ?>">
                <button class="tombol tombol-utama" type="submit" name="keputusan" value="setujui" <?= $lengkap ? '' : 'disabled title="Dokumen belum lengkap"' ?>><?= ikon('centang', 16) ?> Setujui</button>
                <?php if (!$lengkap): ?><small class="bantuan">Dokumen belum lengkap, hanya bisa ditolak.</small><?php endif; ?>
            </form>
            <form class="form-tolak" method="post" action="<?= e(url('admin', 'aksi_putuskan')) ?>">
                <?= input_csrf() ?><input type="hidden" name="id_driver" value="<?= (int) $d['id'] ?>">
                <label class="sr-only" for="alasan-<?= (int) $d['id'] ?>">Alasan penolakan</label>
                <input class="masukan" id="alasan-<?= (int) $d['id'] ?>" name="alasan" list="alasan-umum" maxlength="255" placeholder="Alasan penolakan, mis. foto SIM buram" required>
                <button class="tombol tombol-bahaya" type="submit" name="keputusan" value="tolak">Tolak</button>
            </form>
        </div>
        <?php endif; ?>
        <div class="kartu-kaki">
            <a class="tombol tombol-hantu tombol-kecil" href="<?= e(url('admin', 'pengguna', ['cari' => $d['email']])) ?>">Lihat di Pengguna</a>
            <?php $akun = $d + ['peran' => 'driver', 'status_verifikasi' => $d['status']]; $kembali = url('admin', 'verifikasi', ['status' => $filter]) . '#driver-' . (int) $d['id'];
            require __DIR__ . '/bagian_aksi_akun.php'; ?>
        </div>
    </article>
    <?php endforeach; ?>
    <datalist id="alasan-umum">
        <option value="Foto SIM buram atau tidak terbaca">
        <option value="SIM sudah habis masa berlaku">
        <option value="Nama di STNK/SIM tidak sesuai">
        <option value="Plat kendaraan tidak terlihat di foto">
        <option value="Foto wajah tidak jelas">
        <option value="Kapasitas kendaraan tidak sesuai data">
    </datalist>
</div>
<?php
selesai_halaman(['admin.js']);
