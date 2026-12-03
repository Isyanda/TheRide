<?php

declare(strict_types=1);

/**
 * Halaman perjalanan aktif untuk driver dan penumpang.
 * Tahap: menuju_jemput -> tiba -> berjalan -> selesai (atau dibatalkan).
 * Dengan ?id= menampilkan ringkasan perjalanan yang sudah selesai beserta form rating.
 */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';

wajib_masuk();

require_once dirname(__DIR__) . '/data/kueri_pesanan.php';

$pengguna = $_SESSION['pengguna'];
$idPengguna = (int) $pengguna['id'];
$peran = $pengguna['peran'] === 'driver' ? 'driver' : 'penumpang';
$saya = $peran === 'driver';

try {
    if (isset($_GET['id'])) {
        $p = ambil_pesanan((int) $_GET['id']);
        $milik = $p && ((int) $p['id_penumpang'] === $idPengguna || (int) $p['id_driver'] === $idPengguna);
        if (!$milik) {
            alihkan(url_beranda());
        }
        if (in_array($p['status'], STATUS_AKTIF, true)) {
            alihkan(url('pesanan', 'perjalanan'));
        }
    } else {
        $p = pesanan_aktif($idPengguna, $peran);
        if (!$p) {
            alihkan(url_beranda());
        }
        if ($p['status'] === 'menunggu') {
            alihkan($saya ? url('driver', 'beranda') : url('tawaran', 'masuk'));
        }
    }
} catch (Throwable $e) {
    $_SESSION['flash'] = ['jenis' => 'galat', 'pesan' => pesan_galat_db($e)];
    alihkan(url_beranda());
}

$status = $p['status'];
$layanan = info_layanan($p['layanan']);
$harga = (int) ($p['harga_akhir'] ?? $p['harga_tawaran']);
$aktif = in_array($status, STATUS_AKTIF, true);

// Lawan perjalanan
$lawanNama = (string) ($saya ? $p['nama_penumpang'] : $p['nama_driver']);
$lawanHp = (string) ($saya ? $p['hp_penumpang'] : $p['hp_driver']);
$lawanRating = (float) ($saya ? $p['rating_penumpang_akun'] : $p['rating_driver_akun']);
$namaDepanSaya = explode(' ', (string) $pengguna['nama'])[0];
$pesanWa = $saya
    ? "Halo {$lawanNama}, saya {$namaDepanSaya}, driver TawarJalan untuk pesanan #{$p['id']}. Saya menuju titik jemput: {$p['jemput']}."
    : "Halo {$lawanNama}, saya {$namaDepanSaya}, penumpang TawarJalan pesanan #{$p['id']}. Saya menunggu di: {$p['jemput']}.";

// Tujuan navigasi driver: titik jemput dulu, setelah penumpang naik ke tujuan
$navTitik = in_array($status, ['menuju_jemput', 'tiba'], true) ? $p['jemput_lat'] . ',' . $p['jemput_lng'] : $p['tujuan_lat'] . ',' . $p['tujuan_lng'];
$navUrl = 'https://www.google.com/maps/dir/?api=1&travelmode=' . ($layanan['kode'] === 'motor' ? 'two-wheeler' : 'driving') . '&destination=' . $navTitik;

$judul = match ($status) {
    'menuju_jemput' => $saya ? 'Jemput penumpang' : 'Driver menuju lokasimu',
    'tiba' => $saya ? 'Penumpang sudah diberi tahu' : 'Driver sudah sampai',
    'berjalan' => $saya ? 'Antar ke tujuan' : 'Dalam perjalanan',
    'selesai' => 'Perjalanan selesai',
    default => 'Pesanan dibatalkan',
};
$keterangan = match ($status) {
    'menuju_jemput' => $saya ? 'Menuju ' . $p['jemput'] : $p['nama_driver'] . ' sedang menuju titik jemputmu.',
    'tiba' => $saya ? 'Tunggu penumpang naik, cocokkan namanya, lalu mulai perjalanan.' : 'Temui driver di titik jemput. Cocokkan plat ' . $p['plat'] . '.',
    'berjalan' => 'Menuju ' . $p['tujuan'],
    'selesai' => 'Terima kasih sudah memakai TawarJalan.',
    default => ($p['alasan_batal'] ?: 'Pesanan ini dibatalkan.') . ($p['dibatalkan_oleh'] ? ' (oleh ' . $p['dibatalkan_oleh'] . ')' : ''),
};

$langkah = [
    'menuju_jemput' => $saya ? 'Menuju jemput' : 'Driver menuju',
    'tiba' => 'Sampai di jemput',
    'berjalan' => 'Dalam perjalanan',
    'selesai' => 'Selesai',
];
$urutan = array_keys($langkah);
$posisi = array_search($status, $urutan, true);

$sudahRating = $saya ? $p['rating_penumpang'] !== null : $p['rating_driver'] !== null;
$lawanFoto = $saya ? ($p['foto_penumpang'] ?? null) : ($p['foto_driver'] ?? null);
$tokenBagi = !$saya ? ($p['token_bagi'] ?? null) : null;
$linkBagi = $tokenBagi ? (isset($_SERVER['HTTP_HOST']) ? ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] : '')
    . url('bagi', 'lihat', ['t' => $tokenBagi]) : null;
$kontakDarurat = (string) ($pengguna['kontak_darurat'] ?? '');
$pesanDarurat = 'DARURAT: saya ' . ($saya ? 'driver' : 'penumpang') . ' TawarJalan pesanan #' . $p['id']
    . ' (' . ($saya ? 'penumpang ' . $p['nama_penumpang'] : 'driver ' . $p['nama_driver'] . ', plat ' . $p['plat']) . ').'
    . ' Jemput: ' . $p['jemput'] . '. Tujuan: ' . $p['tujuan'] . '.' . ($linkBagi ? ' Pantau: ' . $linkBagi : '');
try {
    $riwayatTawar = !$aktif ? riwayat_tawaran_pesanan((int) $p['id']) : [];
} catch (Throwable $e) {
    $riwayatTawar = [];
}

mulai_halaman($judul, ['peran' => $peran, 'aktif' => $saya ? 'beranda' : 'tawaran', 'peta' => 'leaflet', 'pita' => [
    'sapaan' => 'Pesanan #' . (int) $p['id'] . ' · ' . $layanan['nama'],
    'judul' => $judul,
    'keterangan' => $keterangan,
    'aksi' => $aktif && $saya ? '<a class="tombol tombol-kuning" href="' . e($navUrl) . '" target="_blank" rel="noopener">' . ikon('navigasi', 16) . ' Buka navigasi</a>' : '',
]]);
?>
<div class="wadah" id="perjalanan"
     data-status="<?= e($status) ?>"
     <?php if ($aktif): ?>data-api-status="<?= e(url('pesanan', 'api_status', ['id' => (int) $p['id']])) ?>"<?php endif; ?>
     <?php if ($aktif && $saya): ?>data-api-lokasi="<?= e(url('peta', 'api_simpan_lokasi')) ?>"<?php endif; ?>
     data-interval="<?= (int) (konfigurasi_aplikasi()['interval_polling_detik'] ?? 5) ?>">
    <?= input_csrf() ?>
    <div class="tata-dua">
        <section>
            <?php if ($posisi !== false): ?>
            <ol class="tahapan" aria-label="Tahapan perjalanan">
                <?php foreach ($urutan as $i => $kode): ?>
                    <li class="<?= $i < $posisi ? 'lewat' : ($i === $posisi ? 'kini' : '') ?>"><span><?= $i + 1 ?></span><?= e($langkah[$kode]) ?></li>
                <?php endforeach; ?>
            </ol>
            <?php endif; ?>

            <?php if (!$saya && in_array($status, ['menuju_jemput', 'tiba'], true)): ?>
            <div class="pengingat-plat" role="note">
                <span class="plat"><?= e($p['plat'] ?: '–') ?></span>
                <div><strong>Cocokkan plat nomor sebelum naik</strong>
                    <span><?= e(trim($p['merek'] . ' · ' . $p['warna'], ' ·')) ?> · driver <?= e($p['nama_driver']) ?>. Jangan naik kalau plat atau wajah driver berbeda.</span></div>
            </div>
            <?php endif; ?>

            <div class="kartu">
                <div class="peta-bingkai" style="height:340px;border:0;border-radius:var(--radius-kartu) var(--radius-kartu) 0 0">
                    <?php
                    $petaId = 'peta-perjalanan';
                    $petaMode = 'perjalanan';
                    $petaPusat = [(float) $p['jemput_lat'], (float) $p['jemput_lng']];
                    $petaData = [
                        'jemput' => [(float) $p['jemput_lat'], (float) $p['jemput_lng']],
                        'tujuan' => [(float) $p['tujuan_lat'], (float) $p['tujuan_lng']],
                        'driver' => $p['driver_lat'] !== null && $aktif ? [(float) $p['driver_lat'], (float) $p['driver_lng']] : null,
                        'jenis' => $layanan['kode'],
                        'status' => $status,
                    ];
                    require dirname(__DIR__, 2) . '/peta/tampilan/bagian_peta.php';
                    ?>
                </div>
                <?php if ($aktif && $saya): ?>
                <p class="info-gps" id="info-gps" hidden><?= ikon('lokasi-saya', 14) ?> GPS tidak tersedia. Klik peta di posisimu supaya penumpang bisa melihat kamu.</p>
                <?php endif; ?>
                <div class="kartu-isi">
                    <ul class="rute">
                        <li><small>Jemput</small><?= e($p['jemput']) ?></li>
                        <li><small>Tujuan</small><?= e($p['tujuan']) ?></li>
                    </ul>
                </div>

                <?php if ($aktif): ?>
                <div class="kartu-isi kontak-cepat">
                    <span class="redup kecil">Hubungi <?= $saya ? 'penumpang' : 'driver' ?> · <?= e($lawanNama) ?></span>
                    <a class="tombol tombol-utama tombol-kecil" href="tel:<?= e(preg_replace('/[^\d+]/', '', $lawanHp)) ?>"><?= ikon('telepon', 15) ?> Telepon</a>
                    <a class="tombol tombol-sekunder tombol-kecil" href="https://wa.me/<?= e(nomor_wa($lawanHp)) ?>?text=<?= e(rawurlencode($pesanWa)) ?>" target="_blank" rel="noopener"><?= ikon('surel', 15) ?> WhatsApp</a>
                </div>
                <div class="kartu-kaki aksi-perjalanan">
                    <?php if ($saya && $status === 'menuju_jemput'): ?>
                        <form method="post" action="<?= e(url('pesanan', 'aksi_status')) ?>" class="aksi-utama"
                              data-cek-jarak="<?= e($p['jemput_lat'] . ',' . $p['jemput_lng']) ?>" data-nama-titik="titik jemput">
                            <?= input_csrf() ?><input type="hidden" name="id_pesanan" value="<?= (int) $p['id'] ?>"><input type="hidden" name="ke" value="tiba">
                            <p class="info-jarak" data-info-jarak>Mengecek posisimu…</p>
                            <button class="tombol tombol-aksi tombol-besar tombol-penuh" type="submit"><?= ikon('lokasi-saya', 18) ?> Saya sudah sampai di titik jemput</button>
                        </form>
                    <?php elseif ($saya && $status === 'tiba'): ?>
                        <form method="post" action="<?= e(url('pesanan', 'aksi_status')) ?>" class="aksi-utama">
                            <?= input_csrf() ?><input type="hidden" name="id_pesanan" value="<?= (int) $p['id'] ?>"><input type="hidden" name="ke" value="berjalan">
                            <button class="tombol tombol-aksi tombol-besar tombol-penuh" type="submit"><?= ikon('navigasi', 18) ?> Penumpang sudah naik, mulai perjalanan</button>
                        </form>
                    <?php elseif ($saya && $status === 'berjalan'): ?>
                        <form method="post" action="<?= e(url('pesanan', 'aksi_selesaikan')) ?>" class="aksi-utama"
                              data-cek-jarak="<?= e($p['tujuan_lat'] . ',' . $p['tujuan_lng']) ?>" data-nama-titik="tujuan">
                            <p class="info-jarak" data-info-jarak>Mengecek posisimu…</p>
                            <?= input_csrf() ?><input type="hidden" name="id_pesanan" value="<?= (int) $p['id'] ?>">
                            <label class="konfirmasi-tunai">
                                <input type="checkbox" name="tunai_diterima" value="1" required>
                                <span>Saya sudah menerima pembayaran tunai <strong><?= e(format_rupiah($harga)) ?></strong> dari penumpang.</span>
                            </label>
                            <button class="tombol tombol-aksi tombol-besar tombol-penuh" type="submit"><?= ikon('centang', 18) ?> Selesaikan perjalanan</button>
                        </form>
                    <?php else: ?>
                        <p class="status-tunggu"><span class="radar radar-kecil" aria-hidden="true"></span>
                            <?= $status === 'berjalan' ? 'Selamat menikmati perjalanan. Bayar tunai ' . e(format_rupiah($harga)) . ' saat sampai.' : 'Status diperbarui otomatis.' ?></p>
                    <?php endif; ?>

                    <?php if (in_array($status, ['menuju_jemput', 'tiba'], true)): ?>
                    <details class="batal">
                        <summary>Batalkan pesanan</summary>
                        <form method="post" action="<?= e(url('pesanan', 'aksi_batalkan')) ?>" onsubmit="return confirm('Yakin batalkan pesanan ini?')">
                            <?= input_csrf() ?><input type="hidden" name="id_pesanan" value="<?= (int) $p['id'] ?>">
                            <label class="sr-only" for="alasan">Alasan</label>
                            <select class="masukan" id="alasan" name="alasan" required>
                                <option value="">Pilih alasan…</option>
                                <?php foreach ($saya
                                    ? ['Penumpang tidak bisa dihubungi', 'Penumpang tidak ada di titik jemput', 'Kendaraan bermasalah', 'Lokasi jemput tidak bisa dijangkau', 'Alasan lain']
                                    : ['Driver terlalu lama', 'Driver minta dibatalkan', 'Salah memasukkan alamat', 'Rencana berubah', 'Alasan lain'] as $a): ?>
                                    <option><?= e($a) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="tombol tombol-bahaya" type="submit">Batalkan</button>
                        </form>
                    </details>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($status === 'selesai'): ?>
            <div class="kartu" style="margin-top:16px">
                <div class="kartu-kepala"><div><h2><?= $sudahRating ? 'Terima kasih atas penilaianmu' : 'Beri nilai ' . ($saya ? 'penumpang' : 'driver') ?></h2>
                    <p><?= $sudahRating ? 'Penilaian membantu menjaga kualitas TawarJalan.' : 'Bagaimana perjalananmu bersama ' . e($lawanNama) . '?' ?></p></div></div>
                <?php if (!$sudahRating): ?>
                <form class="kartu-isi form-rating" method="post" action="<?= e(url('pesanan', 'aksi_rating')) ?>">
                    <?= input_csrf() ?><input type="hidden" name="id_pesanan" value="<?= (int) $p['id'] ?>">
                    <fieldset class="bintang-pilih">
                        <legend class="sr-only">Nilai</legend>
                        <?php for ($n = 5; $n >= 1; $n--): ?>
                            <input type="radio" id="bintang-<?= $n ?>" name="nilai" value="<?= $n ?>" <?= $n === 5 ? 'checked' : '' ?>>
                            <label for="bintang-<?= $n ?>" title="<?= $n ?> bintang"><?= ikon('bintang', 34) ?></label>
                        <?php endfor; ?>
                    </fieldset>
                    <div class="isian">
                        <label for="komentar">Ulasan <span class="redup">(opsional)</span></label>
                        <textarea class="masukan" id="komentar" name="komentar" rows="3" maxlength="500"
                                  placeholder="<?= $saya ? 'Contoh: penumpang ramah dan tepat waktu' : 'Contoh: driver ramah, mobil bersih, nyetirnya aman' ?>"></textarea>
                    </div>
                    <button class="tombol tombol-utama" type="submit">Kirim penilaian</button>
                </form>
                <?php else: ?>
                <div class="kartu-isi"><a class="tombol tombol-utama" href="<?= e(url_beranda()) ?>"><?= $saya ? 'Kembali ke beranda' : 'Pesan perjalanan lagi' ?></a></div>
                <?php endif; ?>
            </div>
            <?php elseif ($status === 'dibatalkan'): ?>
            <div class="kartu" style="margin-top:16px"><div class="kartu-isi"><a class="tombol tombol-utama" href="<?= e(url_beranda()) ?>"><?= $saya ? 'Kembali ke beranda' : 'Pesan perjalanan lagi' ?></a></div></div>
            <?php endif; ?>

            <?php if ($aktif): ?>
            <section class="kartu kartu-keamanan" id="keamanan" aria-labelledby="judul-keamanan">
                <div class="kartu-kepala"><div><h2 id="judul-keamanan">Keamanan</h2><p>Gunakan bila ada keadaan darurat atau hal yang membuatmu tidak nyaman.</p></div></div>
                <div class="kartu-isi aksi-keamanan">
                    <a class="tombol tombol-sos" href="tel:112"><?= ikon('telepon', 16) ?> SOS · Telepon 112</a>
                    <?php if ($kontakDarurat !== ''): ?>
                    <a class="tombol tombol-sekunder" data-kirim-lokasi href="https://wa.me/<?= e(nomor_wa($kontakDarurat)) ?>?text=<?= e(rawurlencode($pesanDarurat)) ?>"
                       data-pesan="<?= e($pesanDarurat) ?>" data-wa="<?= e(nomor_wa($kontakDarurat)) ?>" target="_blank" rel="noopener"><?= ikon('lokasi-saya', 16) ?> Kirim lokasi ke kontak darurat</a>
                    <?php else: ?>
                    <a class="tombol tombol-sekunder" href="<?= e(url('akun', 'profil') . '#kontak_darurat') ?>"><?= ikon('telepon', 16) ?> Atur kontak darurat</a>
                    <?php endif; ?>
                </div>
                <?php if (!$saya): ?>
                <div class="kartu-isi bagikan-perjalanan">
                    <?php if ($linkBagi): ?>
                    <label for="link-bagi"><strong>Bagikan perjalanan</strong> <span class="redup">· keluarga bisa memantau tanpa login</span></label>
                    <div class="salin-baris">
                        <input class="masukan" id="link-bagi" type="text" readonly value="<?= e($linkBagi) ?>">
                        <button class="tombol tombol-sekunder tombol-kecil" type="button" data-salin="#link-bagi">Salin</button>
                        <a class="tombol tombol-utama tombol-kecil" href="https://wa.me/?text=<?= e(rawurlencode('Pantau perjalanan TawarJalan saya: ' . $linkBagi)) ?>" target="_blank" rel="noopener">WhatsApp</a>
                    </div>
                    <?php else: ?>
                    <form method="post" action="<?= e(url('pesanan', 'aksi_bagikan')) ?>">
                        <?= input_csrf() ?><input type="hidden" name="id_pesanan" value="<?= (int) $p['id'] ?>">
                        <button class="tombol tombol-sekunder" type="submit"><?= ikon('rute', 16) ?> Bagikan perjalanan ke keluarga</button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php require __DIR__ . '/bagian_laporkan.php'; ?>
            </section>
            <?php else: ?>
            <section class="kartu" style="margin-top:16px" aria-labelledby="judul-rincian">
                <div class="kartu-kepala"><div><h2 id="judul-rincian">Rincian perjalanan</h2><p>Waktu, tawar-menawar, dan penilaian.</p></div></div>
                <div class="kartu-isi">
                    <ol class="linimasa">
                        <?php foreach ([
                            'dibuat' => 'Pesanan dibuat', 'diterima_pada' => 'Driver dipilih', 'tiba_pada' => 'Driver tiba di jemput',
                            'mulai_pada' => 'Perjalanan dimulai', 'selesai_pada' => 'Sampai tujuan',
                        ] as $kolom => $teks): if (empty($p[$kolom])) { continue; } ?>
                        <li><time><?= e(date('H.i', strtotime((string) $p[$kolom]))) ?></time><span><?= e($teks) ?></span></li>
                        <?php endforeach; ?>
                        <?php if ($status === 'dibatalkan'): ?><li class="batal"><time>–</time><span>Dibatalkan<?= $p['dibatalkan_oleh'] ? ' oleh ' . e($p['dibatalkan_oleh']) : '' ?>: <?= e($p['alasan_batal'] ?: '-') ?></span></li><?php endif; ?>
                    </ol>
                    <h3 class="sub-judul">Tawar-menawar</h3>
                    <ul class="daftar-tawar">
                        <li><span>Tawaran awal penumpang</span><strong><?= e(format_rupiah((int) $p['harga_tawaran'])) ?></strong></li>
                        <?php foreach ($riwayatTawar as $t): ?>
                        <li class="<?= $t['status'] === 'dipilih' ? 'dipilih' : '' ?>"><span><?= e($t['driver']) ?> · <?= $t['jenis'] === 'tawar' ? 'tawar balik' : 'menerima' ?> · <?= e(date('H.i', strtotime((string) $t['dibuat']))) ?></span>
                            <strong><?= e(format_rupiah((int) $t['harga'])) ?><?= $t['status'] === 'dipilih' ? ' ✓' : '' ?></strong></li>
                        <?php endforeach; ?>
                        <?php if ($p['harga_akhir'] !== null): ?><li class="akhir"><span>Harga akhir</span><strong><?= e(format_rupiah((int) $p['harga_akhir'])) ?></strong></li><?php endif; ?>
                    </ul>
                    <?php if ($p['rating_driver'] !== null || $p['rating_penumpang'] !== null): ?>
                    <h3 class="sub-judul">Penilaian</h3>
                    <ul class="daftar-tawar">
                        <?php if ($p['rating_driver'] !== null): ?><li><span>Penumpang → driver<?= $p['komentar_driver'] ? ': “' . e($p['komentar_driver']) . '”' : '' ?></span><strong><?= str_repeat('★', (int) $p['rating_driver']) ?></strong></li><?php endif; ?>
                        <?php if ($p['rating_penumpang'] !== null): ?><li><span>Driver → penumpang<?= $p['komentar_penumpang'] ? ': “' . e($p['komentar_penumpang']) . '”' : '' ?></span><strong><?= str_repeat('★', (int) $p['rating_penumpang']) ?></strong></li><?php endif; ?>
                    </ul>
                    <?php endif; ?>
                </div>
                <?php if ($p['id_driver']) { require __DIR__ . '/bagian_laporkan.php'; } ?>
            </section>
            <?php endif; ?>
        </section>

        <aside class="kartu">
            <div class="kartu-kepala"><div><h2><?= $saya ? 'Penumpang' : 'Driver' ?></h2><p><?= $saya ? 'Cocokkan nama sebelum berangkat.' : 'Cocokkan plat nomor sebelum naik.' ?></p></div></div>
            <div class="lawan-kartu">
                <?= avatar($lawanNama, $lawanFoto, 'avatar-besar') ?>
                <div>
                    <strong><?= e($lawanNama) ?></strong>
                    <span class="rating"><?= ikon('bintang', 14) ?><?= e(number_format($lawanRating, 1, ',', '')) ?><?php if (!$saya): ?> <span class="redup">· <?= (int) ($p['perjalanan_driver'] ?? 0) ?> perjalanan</span><?php endif; ?></span>
                </div>
            </div>
            <?php if (!$saya): ?>
            <div class="kendaraan-gambar" style="padding-top:0">
                <?= ilustrasi_kendaraan($layanan['kode'], 150, $layanan['kode'] === 'motor' ? '#e4572e' : '#12756e') ?>
                <span class="plat"><?= e($p['plat'] ?: '–') ?></span>
                <span class="kecil redup"><?= e(trim($p['merek'] . ' · ' . $p['warna'], ' ·')) ?></span>
            </div>
            <?php endif; ?>
            <?php if ($aktif): ?>
            <div class="kontak">
                <a class="tombol tombol-sekunder" href="tel:<?= e(preg_replace('/[^\d+]/', '', $lawanHp)) ?>"><?= ikon('telepon', 16) ?> Telepon</a>
                <a class="tombol tombol-sekunder" href="https://wa.me/<?= e(nomor_wa($lawanHp)) ?>?text=<?= e(rawurlencode($pesanWa)) ?>" target="_blank" rel="noopener"><?= ikon('surel', 16) ?> WhatsApp</a>
            </div>
            <?php endif; ?>
            <div class="kartu-isi" style="border-top:1px solid var(--warna-garis-lembut)">
                <dl class="daftar-data">
                    <dt>Harga disepakati</dt><dd><?= e(format_rupiah($harga)) ?></dd>
                    <?php if ((int) $p['harga_tawaran'] !== $harga): ?><dt>Tawaran awal</dt><dd><?= e(format_rupiah((int) $p['harga_tawaran'])) ?></dd><?php endif; ?>
                    <dt>Jarak</dt><dd><?= e(number_format((float) $p['jarak_km'], 1, ',', '')) ?> km</dd>
                    <dt>Pembayaran</dt><dd>Tunai</dd>
                    <?php if ($p['mulai_pada'] && $p['selesai_pada']): ?><dt>Lama perjalanan</dt><dd><?= max(1, (int) round((strtotime($p['selesai_pada']) - strtotime($p['mulai_pada'])) / 60)) ?> menit</dd><?php endif; ?>
                </dl>
            </div>
        </aside>
    </div>
</div>
<?php
selesai_halaman(['tawar.js', 'perjalanan.js']);
