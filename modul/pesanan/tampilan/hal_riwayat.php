<?php

declare(strict_types=1);

/** Riwayat pesanan, dipakai penumpang maupun driver. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';

wajib_masuk();

require_once dirname(__DIR__) . '/data/kueri_pesanan.php';

$peran = peran_tampilan();
try {
    $riwayat = array_map(fn (array $r): array => $r + [
        'tanggal' => $r['dibuat'],
        'harga' => (int) ($r['harga_akhir'] ?? $r['harga_tawaran']),
        'tawaran_awal' => (int) $r['harga_tawaran'],
    ], riwayat_pesanan((int) $_SESSION['pengguna']['id'], $peran));
} catch (Throwable $e) {
    $riwayat = [];
    $_SESSION['flash'] = ['jenis' => 'galat', 'pesan' => pesan_galat_db($e)];
}

$kelompok = [
    'semua' => fn (array $r): bool => true,
    'berjalan' => fn (array $r): bool => in_array($r['status'], STATUS_AKTIF, true),
    'selesai' => fn (array $r): bool => $r['status'] === 'selesai',
    'dibatalkan' => fn (array $r): bool => $r['status'] === 'dibatalkan',
];
$labelKelompok = ['semua' => 'Semua', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
$saringan = (string) ($_GET['status'] ?? 'semua');
if (!isset($kelompok[$saringan])) {
    $saringan = 'semua';
}
$tampil = array_filter($riwayat, $kelompok[$saringan]);

$selesai = array_filter($riwayat, $kelompok['selesai']);
$selesai = array_values($selesai);
$totalSelesai = array_sum(array_column($selesai, 'harga'));
$rataRata = count($selesai) ? (int) round($totalSelesai / count($selesai)) : 0;
$hasilTawar = array_sum(array_map(fn ($r) => (int) $r['harga'] - (int) $r['tawaran_awal'], $selesai));
// D3: pendapatan driver dihitung dengan rumus yang sama seperti Beranda (kotor - potongan aplikasi = bersih), seluruh waktu.
$rekapDriver = null;
if ($peran === 'driver') {
    require_once dirname(__DIR__, 2) . '/driver/data/kueri_driver.php';
    $potonganPersen = (float) (konfigurasi_aplikasi()['potongan_aplikasi_persen'] ?? 0);
    try {
        $rekapDriver = rekap_pendapatan((int) $_SESSION['pengguna']['id'], 'semua', $potonganPersen);
    } catch (Throwable $e) {
        $rekapDriver = null;
    }
}

$aksi = $peran === 'driver' ? '' : '<a class="tombol tombol-kuning" href="' . e(url('pesanan', 'buat')) . '">' . ikon('tambah', 16) . ' Pesan perjalanan</a>';
mulai_halaman('Riwayat', ['peran' => $peran, 'aktif' => 'riwayat', 'pita' => [
    'judul' => 'Riwayat perjalanan',
    'keterangan' => 'Semua pesanan beserta harga akhir hasil tawar-menawar.',
    'aksi' => $aksi,
]]);
?>
<div class="wadah">

    <div class="statistik">
        <?php if ($rekapDriver !== null): $jml = max(1, $rekapDriver['jumlah']); ?>
        <div class="stat sorot">
            <span class="ikon-kotak"><?= ikon('dompet') ?></span>
            <div><span class="stat-label">Pendapatan bersih (semua waktu)</span>
                <span class="stat-nilai"><?= e(format_rupiah($rekapDriver['bersih'])) ?></span>
                <span class="stat-catatan">Kotor <?= e(format_rupiah($rekapDriver['kotor'])) ?> − potongan <?= e(rtrim(rtrim(number_format($potonganPersen, 1, ',', ''), '0'), ',')) ?>% <?= e(format_rupiah($rekapDriver['potongan'])) ?> · <?= $rekapDriver['jumlah'] ?> perjalanan</span></div>
        </div>
        <div class="stat">
            <span class="ikon-kotak biru"><?= ikon('rute') ?></span>
            <div><span class="stat-label">Rata-rata bersih per perjalanan</span>
                <span class="stat-nilai"><?= e(format_rupiah($rekapDriver['jumlah'] ? (int) round($rekapDriver['bersih'] / $jml) : 0)) ?></span>
                <span class="stat-catatan">Rata-rata kotor <?= e(format_rupiah($rekapDriver['jumlah'] ? (int) round($rekapDriver['kotor'] / $jml) : 0)) ?> (harga yang dibayar penumpang)</span></div>
        </div>
        <?php else: ?>
        <div class="stat sorot">
            <span class="ikon-kotak"><?= ikon('dompet') ?></span>
            <div><span class="stat-label">Total pengeluaran</span>
                <span class="stat-nilai"><?= e(format_rupiah($totalSelesai)) ?></span>
                <span class="stat-catatan">Dari <?= count($selesai) ?> perjalanan selesai</span></div>
        </div>
        <div class="stat">
            <span class="ikon-kotak biru"><?= ikon('rute') ?></span>
            <div><span class="stat-label">Rata-rata ongkos per perjalanan</span>
                <span class="stat-nilai"><?= e(format_rupiah($rataRata)) ?></span>
                <span class="stat-catatan">Harga akhir yang disepakati</span></div>
        </div>
        <?php endif; ?>
        <div class="stat">
            <span class="ikon-kotak oranye"><?= ikon('label') ?></span>
            <div><span class="stat-label">Selisih dari tawaran awal</span>
                <span class="stat-nilai"><?= $hasilTawar >= 0 ? '+' : '−' ?><?= e(format_rupiah(abs($hasilTawar))) ?></span>
                <span class="stat-catatan"><?= $peran === 'driver' ? 'Tambahan dari tawar balik' : 'Kenaikan setelah tawar balik driver' ?></span></div>
        </div>
    </div>

 <div class="kartu" style="margin-top:16px">
        <div class="kartu-kepala">
            <h2>Daftar perjalanan</h2>
            <nav class="segmen" aria-label="Saring status">
                <?php foreach ($labelKelompok as $kunci => $label):
                    $param = ['status' => $kunci] + ($peran === 'driver' ? ['sebagai' => 'driver'] : []); ?>
                    <a href="<?= e(url('pesanan', 'riwayat', $param)) ?>" <?= $kunci === $saringan ? 'aria-current="true"' : '' ?>>
                        <?= e($label) ?> <span class="jumlah"><?= count(array_filter($riwayat, $kelompok[$kunci])) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>

        <?php if ($tampil === []): ?>
            <div class="kosong">
                <span class="ikon-kotak netral"><?= ikon('kotak-masuk', 24) ?></span>
                <strong>Belum ada perjalanan di sini</strong>
                <?= $peran === 'driver' ? 'Nyalakan status online di beranda untuk mulai menerima order.' : 'Perjalanan yang kamu pesan akan tercatat di halaman ini.' ?>
                <?php if ($peran !== 'driver'): ?><a class="tombol tombol-utama" href="<?= e(url('pesanan', 'buat')) ?>">Pesan perjalanan</a><?php endif; ?>
            </div>
        <?php else: ?>
            <table class="tabel">
                <thead>
                    <tr>
                        <th scope="col">Waktu</th>
                        <th scope="col">Layanan</th>
                        <th scope="col">Rute</th>
                        <th scope="col"><?= $peran === 'driver' ? 'Penumpang' : 'Driver' ?></th>
                        <th scope="col">Status</th>
                        <th scope="col" class="kanan">Harga</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($tampil as $r):
                    [$label, $warna] = label_status($r['status']);
                    $waktu = strtotime($r['tanggal']) ?: time();
                $tautan = in_array($r['status'], STATUS_AKTIF, true)
                    ? ($r['status'] === 'menunggu' ? ($peran === 'driver' ? url('driver', 'beranda') : url('tawaran', 'masuk')) : url('pesanan', 'perjalanan'))
                    : url('pesanan', 'perjalanan', ['id' => (int) $r['id']]); ?>
                    <tr class="baris-tautan" onclick="if (!event.target.closest('a')) location.href=this.dataset.href" data-href="<?= e($tautan) ?>">
                        <td class="waktu"><a href="<?= e($tautan) ?>"><strong><?= e(tanggal_id($waktu, false)) ?></strong></a><small><?= e(date('H.i', $waktu)) ?> · #<?= (int) $r['id'] ?></small></td>
                        <td><?= lencana_layanan($r['layanan'] ?? 'mobil') ?></td>
                        <td>
                            <ul class="rute" style="gap:8px">
                                <li><?= e($r['jemput']) ?></li>
                                <li><?= e($r['tujuan']) ?></li>
                            </ul>
                        </td>
                        <td>
                            <?php if (!empty($r['lawan'])): ?>
                                <span class="lawan"><span class="avatar avatar-kecil"><?= e(inisial($r['lawan'])) ?></span><?= e($r['lawan']) ?></span>
                            <?php else: ?>
                                <span class="redup">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="status"><span class="lencana lencana-<?= e($warna) ?>"><?= e($label) ?></span>
                            <?php if ($r['status'] === 'dibatalkan' && !empty($r['alasan_batal'])): ?><small class="alasan-batal"><?= $r['dibatalkan_oleh'] ? 'Oleh ' . e($r['dibatalkan_oleh']) . ': ' : '' ?><?= e($r['alasan_batal']) ?></small><?php endif; ?>
                            <?php if ($r['status'] === 'selesai'): ?><small class="lihat-rincian">Lihat rincian</small><?php endif; ?></td>
                        <td class="kanan harga">
                            <?= e(format_rupiah((int) $r['harga'])) ?>
                            <?php if ((int) $r['harga'] !== (int) $r['tawaran_awal']): ?>
                                <small>Awal <?= e(format_rupiah((int) $r['tawaran_awal'])) ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
<?php
selesai_halaman();
