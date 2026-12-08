<?php

declare(strict_types=1);

/** Halaman admin: laporan dari penumpang dan driver. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_admin.php';

wajib_masuk('admin');
$filter = in_array($_GET['status'] ?? '', ['baru', 'ditinjau', 'semua'], true) ? $_GET['status'] : 'baru';
try {
    $daftar = daftar_laporan($filter);
} catch (Throwable $e) {
    $daftar = [];
    $_SESSION['flash'] = ['jenis' => 'galat', 'pesan' => pesan_galat_db($e)];
}

mulai_halaman('Laporan', ['peran' => 'admin', 'aktif' => 'laporan', 'pita' => [
    'sapaan' => 'Panel admin',
    'judul' => 'Laporan pengguna',
    'keterangan' => 'Laporan keamanan dari penumpang dan driver. Buka laporan untuk melihat rincian pesanan, mencatat temuan, dan memberi tindakan.',
]]);
?>
<div class="wadah">
    <nav class="tab-filter kartu" aria-label="Filter laporan">
        <?php foreach (['baru' => 'Baru', 'ditinjau' => 'Sudah ditinjau', 'semua' => 'Semua'] as $k => $t): ?>
            <a href="<?= e(url('admin', 'laporan', ['status' => $k])) ?>" <?= $filter === $k ? 'aria-current="page"' : '' ?>><?= e($t) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if (!$daftar): ?>
        <div class="kartu kosong"><strong>Tidak ada laporan</strong>Laporan baru akan muncul di sini.</div>
    <?php else: ?>
    <div class="kartu tabel-wadah">
        <table class="tabel">
            <thead><tr><th>Waktu</th><th>Pelapor</th><th>Terlapor</th><th>Alasan</th><th>Pesanan</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $l): ?>
                <tr>
                    <td><?= e(tanggal_id(strtotime((string) $l['dibuat']))) ?></td>
                    <td><?= e($l['pelapor']) ?> <span class="redup">(<?= e($l['peran_pelapor']) ?>)</span><br><a href="tel:<?= e($l['hp_pelapor']) ?>"><?= e($l['hp_pelapor']) ?></a></td>
                    <td><?= e($l['terlapor']) ?> <span class="redup">(<?= e($l['peran_terlapor']) ?>)</span><br><a href="tel:<?= e($l['hp_terlapor']) ?>"><?= e($l['hp_terlapor']) ?></a></td>
                    <td><strong><?= e($l['kategori']) ?></strong><?= $l['catatan'] ? '<br><span class="redup">' . e($l['catatan']) . '</span>' : '' ?>
                        <?php if ((int) $l['jumlah_terhadap'] > 1): ?><br><span class="lencana lencana-merah"><?= e(explode(' ', (string) $l['terlapor'])[0]) ?> dilaporkan <?= (int) $l['jumlah_terhadap'] ?>×</span><?php endif; ?></td>
                    <td><?= $l['id_pesanan'] ? '<a href="' . e(url('admin', 'pesanan_detail', ['id' => (int) $l['id_pesanan']])) . '">#' . (int) $l['id_pesanan'] . '</a>' : '–' ?></td>
                    <td><?php if ($l['status'] === 'baru'): ?>
                        <a class="tombol tombol-utama tombol-kecil" href="<?= e(url('admin', 'laporan_detail', ['id' => (int) $l['id']])) ?>">Tindak lanjuti</a>
                        <?php else: ?><a class="lencana lencana-hijau" href="<?= e(url('admin', 'laporan_detail', ['id' => (int) $l['id']])) ?>"><?= e(['abaikan' => 'Diabaikan', 'peringatan' => 'Diberi peringatan', 'nonaktifkan' => 'Akun dinonaktifkan'][$l['tindakan'] ?? ''] ?? 'Ditinjau') ?></a><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php
selesai_halaman();
