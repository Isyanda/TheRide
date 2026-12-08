<?php

declare(strict_types=1);

/** Admin: rincian satu pesanan — rute, timeline, tawar-menawar, penilaian kedua pihak, laporan terkait. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__, 2) . '/pesanan/data/kueri_pesanan.php';
require_once dirname(__DIR__) . '/data/kueri_admin.php';

wajib_masuk('admin');
try {
    $p = ambil_pesanan((int) ($_GET['id'] ?? 0));
    if (!$p) {
        kembali_galat('Pesanan tidak ditemukan.', url('admin', 'pesanan'));
    }
    $tawar = riwayat_tawaran_pesanan((int) $p['id']);
    $stmt = db()->prepare('SELECT l.id, l.kategori, l.status, a.nama AS pelapor FROM laporan l JOIN pengguna a ON a.id = l.id_pelapor WHERE l.id_pesanan = ?');
    $id = (int) $p['id'];
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $laporan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), url('admin', 'pesanan'));
}
[$label, $warna] = label_status($p['status']);
$durasi = $p['mulai_pada'] && $p['selesai_pada'] ? max(1, (int) round((strtotime($p['selesai_pada']) - strtotime($p['mulai_pada'])) / 60)) : null;
// Durasi terlalu singkat dibanding jarak (rata-rata > 80 km/jam) ditandai mencurigakan.
$curiga = $durasi !== null && (float) $p['jarak_km'] / ($durasi / 60) > 80;

mulai_halaman('Pesanan #' . (int) $p['id'], ['peran' => 'admin', 'aktif' => 'pesanan', 'peta' => 'leaflet', 'pita' => [
    'sapaan' => 'Pesanan #' . (int) $p['id'] . ' · ' . info_layanan($p['layanan'])['nama'],
    'judul' => $p['jemput'] . ' → ' . $p['tujuan'],
    'keterangan' => 'Dibuat ' . tanggal_id(strtotime((string) $p['dibuat'])) . ' · ' . number_format((float) $p['jarak_km'], 1, ',', '') . ' km',
    'aksi' => '<a class="tombol tombol-sekunder" href="' . e(url('admin', 'pesanan')) . '">Semua pesanan</a>',
]]);
?>
<div class="wadah">
    <div class="tata-dua">
        <section>
            <?php if ((int) $p['posisi_manual'] === 1 || $curiga): ?>
            <div class="kartu peringatan peringatan-merah" style="margin-bottom:16px">
                <span class="ikon-kotak kuning"><?= ikon('perisai', 20) ?></span>
                <div><strong>Perlu dicek</strong><span><?= (int) $p['posisi_manual'] === 1 ? 'Driver memakai posisi manual (bukan GPS) saat tiba atau menyelesaikan perjalanan. ' : '' ?><?= $curiga ? 'Perjalanan ' . number_format((float) $p['jarak_km'], 1, ',', '') . ' km selesai dalam ' . $durasi . ' menit, tidak wajar.' : '' ?></span></div>
            </div>
            <?php endif; ?>
            <div class="kartu">
                <div class="peta-bingkai" style="height:300px;border:0;border-radius:var(--radius-kartu) var(--radius-kartu) 0 0">
                    <?php
                    $petaId = 'peta-admin';
                    $petaMode = 'rute';
                    $petaPusat = [(float) $p['jemput_lat'], (float) $p['jemput_lng']];
                    $petaData = ['jemput' => [(float) $p['jemput_lat'], (float) $p['jemput_lng']], 'tujuan' => [(float) $p['tujuan_lat'], (float) $p['tujuan_lng']]];
                    require dirname(__DIR__, 2) . '/peta/tampilan/bagian_peta.php';
                    ?>
                </div>
                <div class="kartu-isi">
                    <ol class="linimasa">
                        <?php foreach (['dibuat' => 'Pesanan dibuat', 'diterima_pada' => 'Driver dipilih', 'tiba_pada' => 'Driver tiba di jemput', 'mulai_pada' => 'Perjalanan dimulai', 'selesai_pada' => 'Sampai tujuan'] as $kolom => $teks):
                            if (empty($p[$kolom])) { continue; } ?>
                        <li><time><?= e(date('H.i', strtotime((string) $p[$kolom]))) ?></time><span><?= e($teks) ?> <span class="redup kecil"><?= e(tanggal_id(strtotime((string) $p[$kolom]), false)) ?></span></span></li>
                        <?php endforeach; ?>
                        <?php if ($p['status'] === 'dibatalkan'): ?><li class="batal"><time>–</time><span>Dibatalkan<?= $p['dibatalkan_oleh'] ? ' oleh ' . e($p['dibatalkan_oleh']) : '' ?>: <?= e($p['alasan_batal'] ?: '-') ?></span></li><?php endif; ?>
                    </ol>
                    <h3 class="sub-judul">Tawar-menawar</h3>
                    <ul class="daftar-tawar">
                        <li><span>Tawaran awal penumpang</span><strong><?= e(format_rupiah((int) $p['harga_tawaran'])) ?></strong></li>
                        <?php foreach ($tawar as $t): ?>
                        <li class="<?= $t['status'] === 'dipilih' ? 'dipilih' : '' ?>"><span><?= e($t['driver']) ?> · <?= $t['jenis'] === 'tawar' ? 'tawar balik' : 'menerima' ?> · <?= e($t['status']) ?> · <?= e(date('H.i', strtotime((string) $t['dibuat']))) ?></span><strong><?= e(format_rupiah((int) $t['harga'])) ?></strong></li>
                        <?php endforeach; ?>
                        <?php if ($p['harga_akhir'] !== null): ?><li class="akhir"><span>Harga akhir</span><strong><?= e(format_rupiah((int) $p['harga_akhir'])) ?></strong></li><?php endif; ?>
                    </ul>
                    <h3 class="sub-judul">Penilaian</h3>
                    <ul class="daftar-tawar">
                        <li><span>Penumpang → driver<?= $p['komentar_driver'] ? ': “' . e($p['komentar_driver']) . '”' : '' ?></span><strong><?= $p['rating_driver'] !== null ? str_repeat('★', (int) $p['rating_driver']) : '–' ?></strong></li>
                        <li><span>Driver → penumpang<?= $p['komentar_penumpang'] ? ': “' . e($p['komentar_penumpang']) . '”' : '' ?></span><strong><?= $p['rating_penumpang'] !== null ? str_repeat('★', (int) $p['rating_penumpang']) : '–' ?></strong></li>
                    </ul>
                </div>
            </div>
        </section>
        <aside class="kartu">
            <div class="kartu-kepala"><div><h2>Pihak terlibat</h2><p>Status: <span class="lencana lencana-<?= e($warna) ?>"><?= e($label) ?></span></p></div></div>
            <div class="kartu-isi">
                <dl class="daftar-data">
                    <dt>Penumpang</dt><dd><?= e($p['nama_penumpang']) ?><br><a href="tel:<?= e($p['hp_penumpang']) ?>"><?= e($p['hp_penumpang']) ?></a></dd>
                    <dt>Driver</dt><dd><?= $p['nama_driver'] ? e($p['nama_driver']) . '<br><a href="tel:' . e($p['hp_driver']) . '">' . e($p['hp_driver']) . '</a>' : '–' ?></dd>
                    <?php if ($p['plat']): ?><dt>Kendaraan</dt><dd><?= e(trim($p['merek'] . ' ' . $p['warna'])) ?><br><span class="plat plat-kecil"><?= e($p['plat']) ?></span></dd><?php endif; ?>
                    <dt>Durasi</dt><dd><?= $durasi !== null ? $durasi . ' menit' : '–' ?></dd>
                    <dt>Posisi driver</dt><dd><?= (int) $p['posisi_manual'] === 1 ? 'Manual (perlu dicek)' : 'GPS' ?></dd>
                </dl>
            </div>
            <?php if ($laporan): ?>
            <div class="kartu-isi" style="border-top:1px solid var(--warna-garis-lembut)">
                <h3 class="sub-judul" style="margin-top:0">Laporan terkait</h3>
                <ul class="daftar-tawar">
                    <?php foreach ($laporan as $x): ?>
                    <li><span><a href="<?= e(url('admin', 'laporan_detail', ['id' => (int) $x['id']])) ?>">#<?= (int) $x['id'] ?></a> · <?= e($x['kategori']) ?> · <?= e($x['pelapor']) ?></span><strong class="kecil"><?= e($x['status']) ?></strong></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
        </aside>
    </div>
</div>
<?php
selesai_halaman(['peta_init.js']);
