<?php

declare(strict_types=1);

/** Halaman penumpang: daftar tawaran harga dari driver untuk pesanan aktif (diperbarui otomatis). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';

wajib_masuk('penumpang');

require_once dirname(__DIR__, 2) . '/pesanan/data/kueri_pesanan.php';
require_once dirname(__DIR__) . '/data/kueri_tawaran.php';

try {
    $pesanan = pesanan_aktif((int) $_SESSION['pengguna']['id'], 'penumpang');
    if (!$pesanan) {
        $_SESSION['flash'] ??= ['jenis' => 'info', 'pesan' => 'Belum ada pesanan aktif. Buat pesanan dulu.'];
        alihkan(url('pesanan', 'buat'));
    }
    if ($pesanan['status'] !== 'menunggu') {
        alihkan(url('pesanan', 'perjalanan'));
    }
    $batasDetik = (int) (konfigurasi_aplikasi()['batas_waktu_tawaran_detik'] ?? 120);
    $daftarTawaran = daftar_tawaran_pesanan((int) $pesanan['id'], $batasDetik);
} catch (Throwable $e) {
    $_SESSION['flash'] = ['jenis' => 'galat', 'pesan' => pesan_galat_db($e)];
    alihkan(url('pesanan', 'buat'));
}

$layanan = info_layanan($pesanan['layanan']);
$jumlah = count($daftarTawaran);
$tandaAwal = md5(json_encode(array_map(fn ($t) => [$t['id'], $t['harga'], $t['dibuat']], $daftarTawaran)));
$detikLalu = max(0, time() - strtotime((string) $pesanan['dibuat']));
$menitLalu = intdiv($detikLalu, 60);
$batasSepi = 120; // detik tanpa tawaran sebelum muncul opsi naikkan/batalkan
$hargaKini = (int) $pesanan['harga_tawaran'];

mulai_halaman('Tawaran driver', ['peran' => 'penumpang', 'aktif' => 'tawaran', 'peta' => true, 'pita' => [
    'judul' => 'Tawaran untukmu',
    'keterangan' => 'Bandingkan harga, rating, dan waktu tiba. Tawaran berlaku ' . intdiv($batasDetik, 60) . ' menit, lalu hangus otomatis.',
]]);
?>
<div class="wadah">
    <div class="tata-dua">
        <section aria-label="Daftar tawaran"
                 data-poll-url="<?= e(url('tawaran', 'api_daftar')) ?>" data-poll-target="daftar-tawaran"
                 data-poll-detik="<?= (int) (konfigurasi_aplikasi()['interval_polling_detik'] ?? 5) ?>" data-poll-tanda="<?= e($tandaAwal) ?>">
            <div class="langsung" role="status">
                <span class="radar" aria-hidden="true"><?= ikon($layanan['kode'], 24) ?></span>
                <div>
                    <strong>Mencari driver <?= e(nama_layanan_kecil($layanan['nama'])) ?> di sekitarmu</strong>
                    <div class="langsung-angka">
                        <span><b data-poll-jumlah><?= $jumlah ?></b> tawaran masuk</span>
                        <span>dibuat <?= $menitLalu < 1 ? 'baru saja' : $menitLalu . ' menit lalu' ?></span>
                        <span>diperbarui otomatis</span>
                    </div>
                </div>
            </div>

            <div class="kartu tanpa-respons" data-tampil-setelah="<?= max(0, $batasSepi - $detikLalu) ?>" hidden>
                <div class="kartu-isi">
                    <strong>Belum ada driver yang merespons</strong>
                    <p class="redup">Coba naikkan tawaranmu supaya lebih menarik bagi driver, atau batalkan pesanan.</p>
                    <form class="naikkan-tawaran" method="post" action="<?= e(url('pesanan', 'aksi_naikkan')) ?>">
                        <?= input_csrf() ?>
                        <input type="hidden" name="id_pesanan" value="<?= (int) $pesanan['id'] ?>">
                        <?php foreach ([2000, 5000, 10000] as $tambah): ?>
                        <button class="tombol tombol-sekunder tombol-kecil" type="submit" name="harga" value="<?= $hargaKini + $tambah ?>">
                            <?= e(format_rupiah($hargaKini + $tambah)) ?> <span class="redup">(+<?= $tambah / 1000 ?>rb)</span></button>
                        <?php endforeach; ?>
                        <a class="tombol tombol-hantu tombol-kecil" href="#batalkan">Batalkan pesanan</a>
                    </form>
                </div>
            </div>

            <div id="daftar-tawaran" aria-live="polite">
                <?php require __DIR__ . '/bagian_daftar_tawaran.php'; ?>
            </div>
        </section>

        <aside class="kartu">
            <div class="kartu-kepala">
                <div><h2>Pesananmu</h2><p>#<?= (int) $pesanan['id'] ?> · dibuat <?= e(date('H.i', strtotime((string) $pesanan['dibuat']))) ?></p></div>
                <?= lencana_layanan($layanan['kode']) ?>
            </div>
            <div class="peta-bingkai" style="height:180px;border-radius:0;border-width:0 0 1px">
                <?php
                $petaId = 'peta-ringkas';
                $petaMode = 'rute';
                $petaPusat = [(float) $pesanan['jemput_lat'], (float) $pesanan['jemput_lng']];
                $petaData = [
                    'jemput' => [(float) $pesanan['jemput_lat'], (float) $pesanan['jemput_lng']],
                    'tujuan' => [(float) $pesanan['tujuan_lat'], (float) $pesanan['tujuan_lng']],
                    'layanan' => $layanan['kode'],
                ];
                require dirname(__DIR__, 2) . '/peta/tampilan/bagian_peta.php';
                ?>
            </div>
            <div class="kartu-isi">
                <ul class="rute">
                    <li><small>Jemput</small><?= e($pesanan['jemput']) ?></li>
                    <li><small>Tujuan</small><?= e($pesanan['tujuan']) ?></li>
                </ul>
                <dl class="daftar-data" style="margin-top:20px;padding-top:16px;border-top:1px solid var(--warna-garis-lembut)">
                    <dt>Status</dt><dd><?php [$label, $warna] = label_status('menunggu'); ?><span class="lencana lencana-<?= e($warna) ?>"><?= e($label) ?></span></dd>
                    <dt>Jarak</dt><dd><?= e(number_format((float) $pesanan['jarak_km'], 1, ',', '')) ?> km</dd>
                    <dt>Tawaranmu</dt><dd><?= e(format_rupiah((int) $pesanan['harga_tawaran'])) ?></dd>
                    <dt>Pembayaran</dt><dd>Tunai</dd>
                </dl>
            </div>
            <form class="kartu-kaki form-batal" id="batalkan" method="post" action="<?= e(url('pesanan', 'aksi_batalkan')) ?>"
                  onsubmit="return confirm('Batalkan pesanan ini? Semua tawaran driver akan ditolak.')">
                <?= input_csrf() ?>
                <input type="hidden" name="id_pesanan" value="<?= (int) $pesanan['id'] ?>">
                <label class="sr-only" for="alasan-batal">Alasan pembatalan</label>
                <select class="masukan" id="alasan-batal" name="alasan" required>
                    <option value="">Alasan pembatalan…</option>
                    <?php foreach (['Menunggu driver terlalu lama', 'Tawaran driver terlalu mahal', 'Salah memasukkan alamat', 'Rencana berubah', 'Alasan lain'] as $a): ?>
                    <option><?= e($a) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="tombol tombol-bahaya tombol-penuh" type="submit"><?= ikon('silang', 16) ?> Batalkan pesanan</button>
            </form>
        </aside>
    </div>
</div>
<?php
selesai_halaman(['tawar.js', mesin_peta() === 'google' ? 'peta_google.js' : 'peta_init.js']);
