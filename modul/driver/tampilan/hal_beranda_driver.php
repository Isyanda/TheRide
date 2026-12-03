<?php

declare(strict_types=1);

/** Beranda driver: status online, statistik, dan order di sekitar (diperbarui otomatis). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';

wajib_masuk('driver');

require_once dirname(__DIR__, 2) . '/pesanan/data/kueri_pesanan.php';
require_once dirname(__DIR__, 2) . '/tawaran/data/kueri_tawaran.php';

try {
    $d = konteks_driver();
    // Kalau sedang ada perjalanan, driver langsung diarahkan ke halaman perjalanan.
    if (pesanan_aktif($d['id'], 'driver')) {
        alihkan(url('pesanan', 'perjalanan'));
    }
    $konfig = konfigurasi_aplikasi();
    $radius = rtrim(rtrim(number_format($d['radius'], 1, '.', ''), '0'), '.');
    $batasDetik = (int) ($konfig['batas_waktu_tawaran_detik'] ?? 120);
    $statistik = statistik_driver($d['id']);
    $periode = in_array($_GET['periode'] ?? '', ['hari', 'minggu', 'bulan'], true) ? $_GET['periode'] : 'hari';
    $potonganPersen = (float) ($konfig['potongan_aplikasi_persen'] ?? 0);
    $rekap = rekap_pendapatan($d['id'], $periode, $potonganPersen);
    $ringkasTawaran = ringkasan_tawaran_driver($d['id']);
    $online = $d['status']['online'];
    $daftarOrder = order_untuk_driver($d, $batasDetik);
} catch (Throwable $e) {
    mulai_halaman('Beranda driver', ['peran' => 'driver', 'aktif' => 'beranda']);
    echo '<div class="wadah"><div class="kartu kosong"><strong>Data belum bisa dimuat</strong>' . e(pesan_galat_db($e)) . '</div></div>';
    selesai_halaman();
    return;
}

$pengguna = $_SESSION['pengguna'];
$kendaraan = $d['kendaraan'];
$layananDriver = $d['layanan'];
$kendaraanLengkap = $d['lengkap'];
$namaDepan = explode(' ', (string) $pengguna['nama'])[0];
$jam = (int) date('G');
$salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
$maksGrafik = max(1, max($statistik['grafik']));

$aksi = '<a class="tombol tombol-sekunder" href="' . e(url('peta', 'driver')) . '">' . ikon('peta', 16) . ' Buka peta order</a>';
mulai_halaman('Beranda driver', ['peran' => 'driver', 'aktif' => 'beranda', 'peta' => 'leaflet', 'pita' => [
    'sapaan' => $salam . ', ' . $namaDepan,
    'judul' => $online ? 'Selamat narik, hati-hati di jalan' : 'Siap narik hari ini?',
    'keterangan' => tanggal_id(time(), false, true) . ($kendaraanLengkap ? ' · ' . $kendaraan['merek'] . ' ' . $kendaraan['plat'] : ''),
    'aksi' => $aksi,
]]);
?>
<div class="wadah">
    <?php if (!$d['aktif']):
        [$labelV, $warnaV] = label_verifikasi($d['verifikasi']['status']); ?>
    <div class="kartu peringatan peringatan-<?= e($warnaV) ?>">
        <span class="ikon-kotak kuning"><?= ikon('perisai', 20) ?></span>
        <div><strong><?= e($labelV) ?></strong><span><?= match ($d['verifikasi']['status']) {
            'menunggu' => e($d['verifikasi']['catatan'] ?: 'Dokumenmu sedang diperiksa admin. Kamu bisa online setelah disetujui.'),
            'ditolak' => 'Alasan: ' . e($d['verifikasi']['alasan'] ?: '-') . '. Perbaiki dokumen lalu ajukan lagi.',
            default => 'Unggah SIM, STNK, foto kendaraan, dan foto wajah supaya akunmu bisa menerima order.',
        } ?></span></div>
        <a class="tombol tombol-utama tombol-kecil" href="<?= e(url('akun', 'profil') . '#verifikasi') ?>"><?= $d['verifikasi']['status'] === 'menunggu' ? 'Lihat dokumen' : 'Unggah dokumen' ?></a>
    </div>
    <?php endif; ?>
    <?php if (!$kendaraanLengkap): ?>
    <div class="kartu peringatan">
        <span class="ikon-kotak kuning"><?= ikon($layananDriver['kode'], 20) ?></span>
        <div><strong>Lengkapi data kendaraanmu</strong><span>Kamu baru bisa online setelah merek, warna, dan plat <?= e(nama_layanan_kecil($layananDriver['nama'])) ?> diisi.</span></div>
        <a class="tombol tombol-utama tombol-kecil" href="<?= e(url('akun', 'profil')) ?>">Lengkapi sekarang</a>
    </div>
    <?php endif; ?>

    <div class="statistik">
        <div class="stat sorot">
            <span class="ikon-kotak"><?= ikon('dompet') ?></span>
            <div><span class="stat-label">Pendapatan hari ini</span>
                <span class="stat-nilai"><?= e(format_rupiah($statistik['pendapatan_hari_ini'])) ?></span>
                <span class="stat-catatan">Grafik 7 hari terakhir</span></div>
            <span class="stat-grafik" aria-hidden="true"><?php foreach ($statistik['grafik'] as $nilai): ?><i style="height:<?= max(8, (int) round($nilai / $maksGrafik * 100)) ?>%"></i><?php endforeach; ?></span>
        </div>
        <div class="stat">
            <span class="ikon-kotak biru"><?= ikon('rute') ?></span>
            <div><span class="stat-label">Perjalanan selesai hari ini</span>
                <span class="stat-nilai"><?= $statistik['perjalanan_hari_ini'] ?></span>
                <span class="stat-catatan">Total <?= $statistik['perjalanan_total'] ?> perjalanan</span></div>
        </div>
        <div class="stat">
            <span class="ikon-kotak kuning"><?= ikon('bintang') ?></span>
            <div><span class="stat-label">Rating</span>
                <span class="stat-nilai"><?= e(number_format((float) ($pengguna['rating'] ?? 5), 1, ',', '')) ?></span>
                <span class="stat-catatan">Tawaran dipilih hari ini: <?= $ringkasTawaran['dipilih'] ?> dari <?= $ringkasTawaran['dikirim'] ?> · <a href="<?= e(url('akun', 'profil') . '#ulasan') ?>">Lihat ulasan</a></span></div>
        </div>
    </div>

    <section class="kartu kartu-pendapatan" aria-labelledby="judul-pendapatan">
        <div class="kartu-kepala">
            <div><h2 id="judul-pendapatan">Pendapatan</h2><p><?= $potonganPersen > 0 ? 'Potongan aplikasi ' . e(rtrim(rtrim(number_format($potonganPersen, 1, ',', ''), '0'), ',')) . '% dari setiap perjalanan.' : 'Tanpa potongan aplikasi.' ?></p></div>
            <nav class="tab-periode" aria-label="Periode rekap">
                <?php foreach (['hari' => 'Hari ini', 'minggu' => '7 hari', 'bulan' => '30 hari'] as $k => $t): ?>
                <a href="<?= e(url('driver', 'beranda', ['periode' => $k]) . '#judul-pendapatan') ?>" <?= $periode === $k ? 'aria-current="page"' : '' ?>><?= e($t) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="pendapatan-isi">
            <dl class="pendapatan-angka">
                <div><dt>Pendapatan kotor</dt><dd><?= e(format_rupiah($rekap['kotor'])) ?></dd></div>
                <div><dt>Potongan aplikasi</dt><dd>− <?= e(format_rupiah($rekap['potongan'])) ?></dd></div>
                <div class="bersih"><dt>Pendapatan bersih</dt><dd><?= e(format_rupiah($rekap['bersih'])) ?></dd></div>
                <div><dt>Perjalanan</dt><dd><?= $rekap['jumlah'] ?> · <?= e(number_format($rekap['km'], 1, ',', '')) ?> km</dd></div>
            </dl>
            <figure class="grafik-batang" aria-label="Pendapatan kotor 7 hari terakhir">
                <figcaption>7 hari terakhir</figcaption>
                <div class="grafik-batang-isi">
                <?php $namaHari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
                foreach ($statistik['grafik'] as $i => $nilai):
                    $waktu = strtotime('-' . (6 - $i) . ' day'); ?>
                    <div class="batang<?= $i === 6 ? ' kini' : '' ?>" title="<?= e(tanggal_id($waktu, false) . ': ' . format_rupiah($nilai)) ?>">
                        <span class="batang-nilai"><?= $nilai > 0 ? e(number_format($nilai / 1000, 0, ',', '.')) . 'rb' : '–' ?></span>
                        <span class="batang-tiang"><i style="height:<?= max(3, (int) round($nilai / $maksGrafik * 100)) ?>%"></i></span>
                        <span class="batang-hari"><?= $i === 6 ? 'Hari ini' : e($namaHari[(int) date('w', $waktu)]) ?></span>
                    </div>
                <?php endforeach; ?>
                </div>
            </figure>
        </div>
    </section>

    <div class="tata-dua">
        <section aria-labelledby="judul-order">
            <form class="sakelar-status<?= $online ? ' aktif' : '' ?>" method="post" action="<?= e(url('driver', 'aksi_status')) ?>"
                  id="form-status" data-interval="<?= (int) ($konfig['interval_polling_detik'] ?? 5) ?>"
                  data-api-lokasi="<?= e(url('peta', 'api_simpan_lokasi')) ?>"
                  data-api-order="<?= e(url('peta', 'api_pesanan_sekitar')) ?>"
                  data-radius="<?= $radius ?>" data-ada-posisi="<?= $d['status']['lat'] !== null ? '1' : '0' ?>">
                <?= input_csrf() ?>
                <span class="ikon-kotak"><?= ikon('sinyal', 20) ?></span>
                <div>
                    <h2 id="teks-status"><?= $online ? 'Kamu sedang online' : 'Kamu sedang offline' ?></h2>
                    <p id="keterangan-status"><?= $online
                        ? 'Order ' . e(nama_layanan_kecil($layananDriver['nama'])) . ' dalam radius ' . $radius . ' km muncul otomatis.'
                        : 'Aktifkan untuk mulai menerima order.' ?></p>
                </div>
                <label class="sakelar">
                    <span class="sr-only">Status online</span>
                    <input type="checkbox" name="online" value="1" id="sakelar-online" <?= $online ? 'checked' : '' ?> <?= $kendaraanLengkap && $d['aktif'] ? '' : 'disabled' ?>>
                    <span></span>
                </label>
                <noscript><button class="tombol tombol-kecil tombol-sekunder" type="submit">Simpan</button></noscript>
            </form>
            <p class="lokasi-driver" id="lokasi-driver" <?= $online ? '' : 'hidden' ?>>
                <?= ikon('lokasi-saya', 14) ?>
                <span><?= $d['status']['lat'] !== null ? 'Lokasimu terkirim. Order diurutkan dari yang paling dekat.' : 'Mengambil lokasimu… izinkan akses lokasi supaya order terdekat muncul duluan.' ?></span>
            </p>

            <div class="judul-bagian">
                <h2 id="judul-order">Order <?= e(nama_layanan_kecil($layananDriver['nama'])) ?> di sekitar<span class="angka-kecil" id="jumlah-order"><?= count($daftarOrder) ?></span></h2>
                <span class="judul-aksi">
                    <button type="button" class="tombol tombol-hantu tombol-kecil" data-tombol-suara aria-pressed="false">Aktifkan suara order</button>
                    <a href="<?= e(url('peta', 'driver')) ?>">Lihat di peta <?= ikon('kanan', 15) ?></a>
                </span>
            </div>

            <div id="daftar-order" aria-live="polite">
                <?php require dirname(__DIR__, 3) . '/templat/bagian_daftar_order.php'; ?>
            </div>
        </section>

        <aside>
          <div class="kartu">
            <div class="kartu-kepala">
                <div><h2>Lokasimu</h2><p>Titik kendaraan = posisimu sekarang. Label oranye = order.</p></div>
                <a class="tombol tombol-hantu tombol-kecil" href="<?= e(url('peta', 'driver')) ?>">Perbesar</a>
            </div>
            <div class="peta-mini">
                <?php
                $petaId = 'peta-beranda';
                $petaMode = 'order';
                $petaPusat = $d['status']['lat'] !== null ? [$d['status']['lat'], $d['status']['lng']] : null;
                $petaData = [
                    'driver' => $d['status']['lat'] !== null ? [$d['status']['lat'], $d['status']['lng']] : null,
                    'radius_km' => $radius,
                    'jenis' => $layananDriver['kode'],
                    'order' => array_map(fn ($o) => ['id' => (int) $o['id'], 'lat' => (float) $o['jemput_lat'], 'lng' => (float) $o['jemput_lng'],
                        'label' => format_rupiah((int) $o['harga_tawaran']), 'judul' => $o['jemput'] . ' → ' . $o['tujuan']], $daftarOrder),
                ];
                require dirname(__DIR__, 2) . '/peta/tampilan/bagian_peta.php';
                ?>
            </div>
          </div>
          <form class="kartu" method="post" action="<?= e(url('driver', 'aksi_pengaturan')) ?>">
            <?= input_csrf() ?>
            <div class="kartu-kepala"><div><h2>Pengaturan kerja</h2><p>Atur jangkauan order yang muncul.</p></div></div>
            <div class="kartu-isi">
                <div class="isian">
                    <label for="radius_km">Radius order</label>
                    <select class="masukan" id="radius_km" name="radius_km">
                        <?php foreach ([1, 2, 3, 4, 5] as $r): ?>
                        <option value="<?= $r ?>" <?= (int) round($d['radius']) === $r ? 'selected' : '' ?>><?= $r ?> km</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <label class="centang-baris">
                    <input type="checkbox" name="arah_pulang" value="1" <?= $d['arah_pulang'] ? 'checked' : '' ?> <?= $d['rumah'] ? '' : 'disabled' ?>>
                    <span><strong>Mode arah pulang</strong>
                        <small><?= $d['rumah'] ? 'Hanya tampilkan order yang tujuannya searah rumahmu.' : 'Isi alamat rumah di Profil dulu untuk memakai mode ini.' ?></small></span>
                </label>
            </div>
            <div class="kartu-kaki"><button class="tombol tombol-utama tombol-kecil" type="submit">Simpan pengaturan</button></div>
          </form>
          <div class="kartu">
            <div class="kartu-kepala">
                <div><h2>Kendaraan aktif</h2><p>Dilihat penumpang saat memilih driver.</p></div>
                <a class="tombol tombol-hantu tombol-kecil" href="<?= e(url('akun', 'profil')) ?>">Ubah</a>
            </div>
            <?php if ($kendaraanLengkap): ?>
            <div class="kendaraan-gambar">
                <?= ilustrasi_kendaraan($layananDriver['kode'], 170, $layananDriver['kode'] === 'motor' ? '#e4572e' : '#12756e') ?>
                <span class="plat"><?= e($kendaraan['plat']) ?></span>
            </div>
            <?php endif; ?>
            <div class="kartu-isi">
                <ul class="daftar-ikon">
                    <li><?= ikon('label', 16) ?><span>Layanan</span><strong><?= lencana_layanan($layananDriver['kode']) ?></strong></li>
                    <li><?= ikon($layananDriver['kode'], 16) ?><span><?= e($layananDriver['nama']) ?></span><strong><?= e($kendaraan['merek'] ?: '–') ?></strong></li>
                    <li><?= ikon('palet', 16) ?><span>Warna</span><strong><?= e($kendaraan['warna'] ?: '–') ?></strong></li>
                    <li><?= ikon('penumpang', 16) ?><span>Kapasitas</span><strong><?= (int) ($layananDriver['kode'] === 'motor' ? 1 : $kendaraan['kursi']) ?> penumpang</strong></li>
                </ul>
            </div>
            <div class="kartu-kaki" style="justify-content:flex-start;gap:12px">
                <span class="ikon-kotak" style="width:32px;height:32px"><?= ikon('perisai', 16) ?></span>
                <span class="kecil redup">Selalu cocokkan nama penumpang sebelum berangkat.</span>
            </div>
          </div>
        </aside>
    </div>
</div>
<?php
selesai_halaman(['tawar.js', 'peta_init.js', 'polling_lokasi.js']);
