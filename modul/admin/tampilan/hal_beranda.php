<?php

declare(strict_types=1);

/** Dashboard admin: ringkasan pengguna, pesanan, pendapatan aplikasi, dan hal yang perlu ditangani. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_admin.php';

wajib_masuk('admin');
$potongan = (float) (konfigurasi_aplikasi()['potongan_aplikasi_persen'] ?? 0);
try {
    $r = ringkasan_admin($potongan);
} catch (Throwable $e) {
    mulai_halaman('Beranda admin', ['peran' => 'admin', 'aktif' => 'beranda']);
    echo '<div class="wadah"><div class="kartu kosong"><strong>Data belum bisa dimuat</strong>' . e(pesan_galat_db($e)) . '</div></div>';
    selesai_halaman();
    return;
}
$namaDepan = explode(' ', (string) $_SESSION['pengguna']['nama'])[0];

mulai_halaman('Beranda admin', ['peran' => 'admin', 'aktif' => 'beranda', 'pita' => [
    'sapaan' => 'Halo, ' . $namaDepan,
    'judul' => 'Ringkasan TawarJalan',
    'keterangan' => tanggal_id(time(), false, true) . ' · potongan aplikasi ' . rtrim(rtrim(number_format($potongan, 1, ',', ''), '0'), ',') . '%',
]]);
?>
<div class="wadah">
    <?php if ($r['verifikasi_menunggu'] || $r['laporan_baru']): ?>
    <div class="perlu-ditangani">
        <?php if ($r['verifikasi_menunggu']): ?>
        <a class="kartu peringatan" href="<?= e(url('admin', 'verifikasi')) ?>">
            <span class="ikon-kotak kuning"><?= ikon('perisai', 20) ?></span>
            <div><strong><?= $r['verifikasi_menunggu'] ?> pengajuan verifikasi menunggu</strong><span>Periksa dokumen driver lalu setujui atau tolak.</span></div>
        </a>
        <?php endif; ?>
        <?php if ($r['laporan_baru']): ?>
        <a class="kartu peringatan peringatan-merah" href="<?= e(url('admin', 'laporan')) ?>">
            <span class="ikon-kotak kuning"><?= ikon('label', 20) ?></span>
            <div><strong><?= $r['laporan_baru'] ?> laporan baru</strong><span>Tindak lanjuti laporan keamanan dari pengguna.</span></div>
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="statistik statistik-4">
        <a class="stat" href="<?= e(url('admin', 'pengguna', ['peran' => 'penumpang'])) ?>">
            <span class="ikon-kotak biru"><?= ikon('penumpang') ?></span>
            <div><span class="stat-label">Penumpang</span><span class="stat-nilai"><?= $r['penumpang'] ?></span><span class="stat-catatan">akun terdaftar</span></div>
        </a>
        <a class="stat" href="<?= e(url('admin', 'pengguna', ['peran' => 'driver'])) ?>">
            <span class="ikon-kotak"><?= ikon('mobil') ?></span>
            <div><span class="stat-label">Driver</span><span class="stat-nilai"><?= $r['driver']['total'] ?></span>
                <span class="stat-catatan"><?= $r['driver']['aktif'] ?> aktif · <?= $r['driver']['menunggu'] ?> menunggu · <?= $r['driver']['nonaktif'] ?> nonaktif</span></div>
        </a>
        <div class="stat">
            <span class="ikon-kotak kuning"><?= ikon('sinyal') ?></span>
            <div><span class="stat-label">Driver online</span><span class="stat-nilai"><?= $r['driver']['online'] ?></span><span class="stat-catatan"><?= $r['berjalan'] ?> pesanan sedang berjalan</span></div>
        </div>
        <div class="stat sorot">
            <span class="ikon-kotak"><?= ikon('dompet') ?></span>
            <div><span class="stat-label">Pendapatan aplikasi · 30 hari</span><span class="stat-nilai"><?= e(format_rupiah($r['pesanan']['bulan']['pendapatan'])) ?></span>
                <span class="stat-catatan">dari nilai perjalanan <?= e(format_rupiah($r['pesanan']['bulan']['nilai'])) ?></span></div>
        </div>
    </div>

    <section class="kartu" style="margin-top:20px" aria-labelledby="judul-pesanan">
        <div class="kartu-kepala"><div><h2 id="judul-pesanan">Pesanan</h2><p>Dihitung dari waktu pesanan dibuat.</p></div>
            <a class="tombol tombol-hantu tombol-kecil" href="<?= e(url('admin', 'pesanan')) ?>">Semua pesanan</a></div>
        <div class="tabel-wadah">
            <table class="tabel">
                <thead><tr><th>Periode</th><th class="kanan">Semua</th><th class="kanan">Selesai</th><th class="kanan">Dibatalkan</th><th class="kanan">Nilai perjalanan</th><th class="kanan">Pendapatan aplikasi</th></tr></thead>
                <tbody>
                <?php foreach (['hari' => 'Hari ini', 'minggu' => '7 hari', 'bulan' => '30 hari'] as $k => $t): $p = $r['pesanan'][$k]; ?>
                    <tr><td><strong><?= e($t) ?></strong></td><td class="kanan"><?= $p['semua'] ?></td><td class="kanan"><?= $p['selesai'] ?></td><td class="kanan"><?= $p['batal'] ?></td>
                        <td class="kanan"><?= e(format_rupiah($p['nilai'])) ?></td><td class="kanan"><strong><?= e(format_rupiah($p['pendapatan'])) ?></strong></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php
selesai_halaman();
