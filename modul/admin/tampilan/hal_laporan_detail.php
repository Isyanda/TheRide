<?php

declare(strict_types=1);

/** Admin: rincian satu laporan + tindak lanjut (abaikan, peringatan, nonaktifkan). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_admin.php';

wajib_masuk('admin');
try {
    $l = ambil_laporan((int) ($_GET['id'] ?? 0));
    if (!$l) {
        kembali_galat('Laporan tidak ditemukan.', url('admin', 'laporan'));
    }
    $riwayatLaporan = laporan_terhadap((int) $l['id_terlapor']);
    $logTerlapor = log_admin_pengguna((int) $l['id_terlapor'], 10);
    $akunTerlapor = ambil_pengguna_admin((int) $l['id_terlapor']);
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), url('admin', 'laporan'));
}
$sudah = $l['status'] !== 'baru';

mulai_halaman('Laporan #' . (int) $l['id'], ['peran' => 'admin', 'aktif' => 'laporan', 'pita' => [
    'sapaan' => 'Laporan #' . (int) $l['id'] . ' · ' . tanggal_id(strtotime((string) $l['dibuat'])),
    'judul' => $l['kategori'],
    'keterangan' => $l['pelapor'] . ' (' . $l['peran_pelapor'] . ') melaporkan ' . $l['terlapor'] . ' (' . $l['peran_terlapor'] . ').',
    'aksi' => '<a class="tombol tombol-sekunder" href="' . e(url('admin', 'laporan')) . '">Kembali ke daftar</a>',
]]);
?>
<div class="wadah">
    <div class="tata-dua">
        <section>
            <div class="kartu">
                <div class="kartu-kepala"><div><h2>Isi laporan</h2><p><?= $l['id_pesanan'] ? 'Terkait pesanan <a href="' . e(url('admin', 'pesanan_detail', ['id' => (int) $l['id_pesanan']])) . '">#' . (int) $l['id_pesanan'] . '</a>' : 'Tidak terkait pesanan' ?></p></div>
                    <span class="lencana <?= $sudah ? 'lencana-hijau' : 'lencana-kuning' ?>"><?= $sudah ? 'Sudah ditangani' : 'Baru' ?></span></div>
                <div class="kartu-isi">
                    <p class="kutipan-laporan"><?= $l['catatan'] ? e($l['catatan']) : '<span class="redup">Pelapor tidak menulis catatan.</span>' ?></p>
                </div>
                <div class="kartu-isi dua-kolom kontak-laporan">
                    <?php foreach (['pelapor' => 'Pelapor', 'terlapor' => 'Terlapor'] as $k => $t): ?>
                    <div class="lawan-kartu" style="padding:0">
                        <?= avatar((string) $l[$k], $l['foto_' . $k], 'avatar-besar') ?>
                        <div><span class="redup kecil"><?= $t ?> · <?= e($l['peran_' . $k]) ?></span><strong><?= e($l[$k]) ?></strong>
                            <a href="tel:<?= e($l['hp_' . $k]) ?>"><?= e($l['hp_' . $k]) ?></a><span class="kecil redup"><?= e($l['email_' . $k]) ?></span></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <section class="kartu" style="margin-top:16px" aria-labelledby="judul-tindak">
                <div class="kartu-kepala"><div><h2 id="judul-tindak">Tindak lanjut</h2>
                    <p><?= $sudah ? 'Ditangani ' . e((string) $l['penangan']) . ' pada ' . e(tanggal_id(strtotime((string) $l['ditangani_pada']))) : 'Catat temuanmu, lalu pilih tindakan.' ?></p></div></div>
                <?php if ($sudah): ?>
                <div class="kartu-isi">
                    <p><strong><?= e(['abaikan' => 'Diabaikan', 'peringatan' => 'Diberi peringatan', 'nonaktifkan' => 'Akun terlapor dinonaktifkan'][$l['tindakan'] ?? ''] ?? 'Ditinjau') ?></strong></p>
                    <p class="kutipan-laporan"><?= $l['catatan_admin'] ? e($l['catatan_admin']) : '<span class="redup">Tanpa catatan.</span>' ?></p>
                </div>
                <?php else: ?>
                <form class="kartu-isi" method="post" action="<?= e(url('admin', 'aksi_tangani')) ?>">
                    <?= input_csrf() ?><input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
                    <div class="isian">
                        <label for="catatan_admin">Catatan admin</label>
                        <textarea class="masukan" id="catatan_admin" name="catatan_admin" rows="3" maxlength="500" placeholder="Mis. sudah menelepon kedua pihak; driver mengakui meminta tambahan Rp10.000."></textarea>
                        <small class="bantuan">Untuk peringatan & nonaktifkan, catatan ini ikut dikirim ke terlapor sebagai alasan.</small>
                    </div>
                    <div class="pilihan-tindakan">
                        <button class="tombol tombol-sekunder" type="submit" name="tindakan" value="abaikan">Abaikan</button>
                        <button class="tombol tombol-kuning" type="submit" name="tindakan" value="peringatan">Beri peringatan</button>
                        <button class="tombol tombol-bahaya" type="submit" name="tindakan" value="nonaktifkan"
                                onclick="return confirm('Nonaktifkan akun <?= e(addslashes((string) $l['terlapor'])) ?>?')" <?= (int) $l['terlapor_nonaktif'] === 1 ? 'disabled title="Akun sudah nonaktif"' : '' ?>>Nonaktifkan akun terlapor</button>
                    </div>
                </form>
                <?php endif; ?>
            </section>
        </section>

        <aside>
            <div class="kartu">
                <div class="kartu-kepala"><div><h2>Riwayat terlapor</h2>
                    <p><?= e(explode(' ', (string) $l['terlapor'])[0]) ?> sudah dilaporkan <strong><?= count($riwayatLaporan) ?>×</strong><?= (int) $l['terlapor_nonaktif'] === 1 ? ' · akun nonaktif' : '' ?></p></div></div>
                <ul class="daftar-tawar daftar-riwayat-lapor">
                    <?php foreach ($riwayatLaporan as $x): ?>
                    <li class="<?= (int) $x['id'] === (int) $l['id'] ? 'dipilih' : '' ?>">
                        <span><a href="<?= e(url('admin', 'laporan_detail', ['id' => (int) $x['id']])) ?>">#<?= (int) $x['id'] ?></a> · <?= e($x['kategori']) ?> · oleh <?= e($x['pelapor']) ?></span>
                        <strong class="kecil"><?= e(tanggal_id(strtotime((string) $x['dibuat']), false)) ?></strong>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($logTerlapor): ?>
                <div class="kartu-isi" style="border-top:1px solid var(--warna-garis-lembut)">
                    <h3 class="sub-judul" style="margin-top:0">Log admin</h3>
                    <ul class="daftar-tawar">
                        <?php foreach ($logTerlapor as $g): ?>
                        <li><span><?= e(str_replace('_', ' ', $g['aksi'])) ?><?= $g['alasan'] ? ': ' . e($g['alasan']) : '' ?></span><strong class="kecil"><?= e(tanggal_id(strtotime((string) $g['dibuat']))) ?></strong></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                <?php if ($akunTerlapor): ?>
                <div class="kartu-kaki">
                    <?php $akun = $akunTerlapor; $kembali = url('admin', 'laporan_detail', ['id' => (int) $l['id']]); require __DIR__ . '/bagian_aksi_akun.php'; ?>
                </div>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div>
<?php
selesai_halaman();
