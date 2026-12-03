<?php

declare(strict_types=1);

/** Admin: semua pesanan dengan filter status & tanggal. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_admin.php';

wajib_masuk('admin');
$status = in_array($_GET['status'] ?? '', ['mencari', 'berjalan', 'selesai', 'dibatalkan'], true) ? $_GET['status'] : 'semua';
$tanggal = fn (string $k): ?string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET[$k] ?? '')) ? $_GET[$k] : null;
$dari = $tanggal('dari');
$sampai = $tanggal('sampai');
try {
    $daftar = daftar_pesanan_admin($status, $dari, $sampai);
} catch (Throwable $e) {
    $daftar = [];
    $_SESSION['flash'] = ['jenis' => 'galat', 'pesan' => pesan_galat_db($e)];
}
$nilai = array_sum(array_map(fn ($p) => $p['status'] === 'selesai' ? (int) $p['harga_akhir'] : 0, $daftar));

mulai_halaman('Kelola pesanan', ['peran' => 'admin', 'aktif' => 'pesanan', 'pita' => [
    'sapaan' => 'Panel admin', 'judul' => 'Pesanan',
    'keterangan' => count($daftar) . ' pesanan · nilai perjalanan selesai ' . format_rupiah($nilai) . '.',
]]);
?>
<div class="wadah">
    <form class="kartu filter-admin" method="get" action="<?= e(url_dasar() . '/') ?>">
        <input type="hidden" name="m" value="admin"><input type="hidden" name="a" value="pesanan">
        <div class="isian"><label for="status">Status</label>
            <select class="masukan" id="status" name="status">
                <?php foreach (['semua' => 'Semua', 'mencari' => 'Mencari driver', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $k => $t): ?>
                <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
        <div class="isian"><label for="dari">Dari tanggal</label><input class="masukan" id="dari" name="dari" type="date" value="<?= e((string) $dari) ?>"></div>
        <div class="isian"><label for="sampai">Sampai tanggal</label><input class="masukan" id="sampai" name="sampai" type="date" value="<?= e((string) $sampai) ?>"></div>
        <button class="tombol tombol-utama" type="submit">Terapkan</button>
    </form>

    <?php if (!$daftar): ?>
        <div class="kartu kosong"><strong>Tidak ada pesanan</strong>Ubah filter status atau tanggal.</div>
    <?php else: ?>
    <div class="kartu tabel-wadah">
        <table class="tabel">
            <thead><tr><th>Pesanan</th><th>Rute</th><th>Penumpang / Driver</th><th>Status</th><th class="kanan">Harga</th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $p): [$label, $warna] = label_status($p['status']); $tautan = url('admin', 'pesanan_detail', ['id' => (int) $p['id']]); ?>
                <tr class="baris-tautan" onclick="if (!event.target.closest('a')) location.href=this.dataset.href" data-href="<?= e($tautan) ?>">
                    <td class="waktu"><a href="<?= e($tautan) ?>"><strong>#<?= (int) $p['id'] ?></strong></a><small><?= e(tanggal_id(strtotime((string) $p['dibuat']))) ?></small><?= lencana_layanan($p['layanan']) ?></td>
                    <td><ul class="rute" style="gap:6px"><li><?= e($p['jemput']) ?></li><li><?= e($p['tujuan']) ?></li></ul><small class="redup"><?= e(number_format((float) $p['jarak_km'], 1, ',', '')) ?> km</small></td>
                    <td><?= e($p['penumpang']) ?><br><small class="redup"><?= $p['driver'] ? e($p['driver']) : 'belum ada driver' ?></small></td>
                    <td><span class="lencana lencana-<?= e($warna) ?>"><?= e($label) ?></span><?= (int) $p['posisi_manual'] === 1 ? '<br><span class="lencana lencana-kuning" title="Driver memakai posisi manual saat tiba/selesai">Posisi manual</span>' : '' ?></td>
                    <td class="kanan harga"><?= e(format_rupiah((int) ($p['harga_akhir'] ?? $p['harga_tawaran']))) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php
selesai_halaman();
