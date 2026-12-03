<?php

declare(strict_types=1);

/** Halaman penumpang: pilih titik jemput & tujuan, lalu ajukan harga tawaran. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';

wajib_masuk('penumpang');

require_once dirname(__DIR__) . '/data/kueri_pesanan.php';
try {
    $aktif = pesanan_aktif((int) $_SESSION['pengguna']['id'], 'penumpang');
    if ($aktif) {
        alihkan($aktif['status'] === 'menunggu' ? url('tawaran', 'masuk') : url('pesanan', 'perjalanan'));
    }
} catch (Throwable $e) {
    $_SESSION['flash'] = ['jenis' => 'galat', 'pesan' => pesan_galat_db($e)];
}

require_once dirname(__DIR__, 2) . '/lokasi/data/kueri_lokasi.php';
$u = $_SESSION['pengguna'];
$dataLokasi = ['rumah' => null, 'tersimpan' => [], 'terakhir' => []];
if (($u['alamat_lat'] ?? null) !== null && ($u['alamat_lng'] ?? null) !== null) {
    $dataLokasi['rumah'] = ['nama' => 'Rumah', 'alamat' => (string) $u['alamat'], 'lat' => (float) $u['alamat_lat'], 'lng' => (float) $u['alamat_lng']];
}
try {
    $dataLokasi['tersimpan'] = daftar_lokasi_tersimpan((int) $u['id']);
    $dataLokasi['terakhir'] = lokasi_terakhir((int) $u['id']);
} catch (Throwable $e) {
    // lokasi tersimpan bersifat tambahan; halaman tetap bisa dipakai
}

$semuaLayanan = daftar_layanan();
$layananDipilih = info_layanan((string) ($_GET['layanan'] ?? 'mobil'))['kode'];

mulai_halaman('Pesan perjalanan', ['peran' => 'penumpang', 'aktif' => 'pesan', 'peta' => true, 'kelas_body' => 'halaman-peta']);
?>
<div class="layar-peta">
    <?php
    $petaId = 'peta-pesan';
    $petaMode = 'pilih';
    require dirname(__DIR__, 2) . '/peta/tampilan/bagian_peta.php';
    ?>

    <form class="panel-peta" id="form-pesan" method="post" action="<?= e(url('pesanan', 'aksi_buat')) ?>"
          data-lokasi="<?= e(json_encode($dataLokasi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"
          data-url-simpan-lokasi="<?= e(url('lokasi', 'api_simpan')) ?>">
        <?= input_csrf() ?>
        <div class="panel-kepala">
            <span class="pita-sapaan">Halo, <?= e(explode(' ', (string) ($_SESSION['pengguna']['nama'] ?? 'kamu'))[0]) ?></span>
            <h1>Mau ke mana hari ini?</h1>
            <p><?= count($semuaLayanan) > 1 ? 'Tentukan rute, pilih kendaraan, lalu ajukan ongkosmu.' : 'Mobil ber-AC, maks. ' . (int) (reset($semuaLayanan)['kapasitas'] ?? 4) . ' penumpang. Tentukan rute, lalu ajukan ongkosmu.' ?></p>
        </div>

        <div class="panel-gulir">
        <div class="panel-bagian">
            <div class="grup-rute">
                <div class="isian-lokasi jemput" data-titik="jemput">
                    <label for="jemput">Titik jemput</label>
                    <input class="masukan" id="jemput" name="jemput" type="text" placeholder="Cari alamat atau klik peta" autocomplete="off" required>
                    <button type="button" class="bidang-aksi" data-lokasi-saya title="Pakai lokasiku sekarang" aria-label="Pakai lokasiku sekarang"><?= ikon('lokasi-saya') ?></button>
                </div>
                <div class="isian-lokasi tujuan" data-titik="tujuan">
                    <label for="tujuan">Tujuan</label>
                    <input class="masukan" id="tujuan" name="tujuan" type="text" placeholder="Cari alamat atau klik peta" autocomplete="off" required>
                    <button type="button" class="bidang-aksi" data-tukar title="Tukar jemput dan tujuan" aria-label="Tukar jemput dan tujuan"><?= ikon('tukar') ?></button>
                </div>
            </div>
            <div class="pintasan-titik" data-pintasan></div>
            <div class="simpan-lokasi" data-simpan-lokasi hidden>
                <p>Simpan <strong data-simpan-target>titik jemput</strong> sebagai</p>
                <div class="pilihan-nama">
                    <?php foreach (['Kantor', 'Kampus', 'Kos', 'Sekolah'] as $n): ?>
                    <button type="button" data-nama="<?= e($n) ?>"><?= e($n) ?></button>
                    <?php endforeach; ?>
                </div>
                <div class="simpan-baris">
                    <input class="masukan" type="text" maxlength="40" placeholder="Nama lain, mis. Rumah Nenek" data-simpan-nama aria-label="Nama lokasi">
                    <button class="tombol tombol-utama tombol-kecil" type="button" data-simpan-kirim>Simpan</button>
                    <button class="tombol tombol-hantu tombol-kecil" type="button" data-simpan-batal>Batal</button>
                </div>
            </div>
            <p class="petunjuk-peta" id="petunjuk-peta"><?= ikon('peta', 14) ?><span>Klik peta untuk menaruh titik jemput.</span></p>

            <input type="hidden" name="jemput_lat" id="jemput_lat">
            <input type="hidden" name="jemput_lng" id="jemput_lng">
            <input type="hidden" name="tujuan_lat" id="tujuan_lat">
            <input type="hidden" name="tujuan_lng" id="tujuan_lng">
            <input type="hidden" name="jarak_km" id="jarak_km">
            <!-- Place ID Google (terisi bila memakai Google Maps dan titik dipilih dari daftar tempat) -->
            <input type="hidden" name="jemput_place_id" id="jemput_place_id">
            <input type="hidden" name="tujuan_place_id" id="tujuan_place_id">
            <!-- Titik gerbang yang dilewati bila jemput/tujuan berada di dalam kawasan (kampus, mal, dll.) -->
            <input type="hidden" name="gerbang_jemput_lat" id="gerbang_jemput_lat">
            <input type="hidden" name="gerbang_jemput_lng" id="gerbang_jemput_lng">
            <input type="hidden" name="gerbang_tujuan_lat" id="gerbang_tujuan_lat">
            <input type="hidden" name="gerbang_tujuan_lng" id="gerbang_tujuan_lng">

            <div class="estimasi ringkas" aria-live="polite">
                <div><?= ikon('rute', 16) ?><span>Jarak</span><strong id="teks-jarak">–</strong></div>
                <div><?= ikon('jam', 16) ?><span>Perkiraan waktu</span><strong id="teks-waktu">–</strong></div>
            </div>
            <p class="info-gerbang" id="info-gerbang" aria-live="polite" hidden><?= ikon('navigasi', 15) ?><span></span></p>
        </div>

        <div class="panel-bagian">
            <fieldset class="pilih-layanan<?= count($semuaLayanan) === 1 ? ' tunggal' : '' ?>">
                <legend><?= count($semuaLayanan) > 1 ? 'Pilih layanan' : 'Kendaraan' ?></legend>
                <?php foreach ($semuaLayanan as $kode => $l): ?>
                <label class="opsi-layanan">
                    <input type="radio" name="layanan" value="<?= e($kode) ?>"
                           data-tarif="<?= (int) $l['tarif_per_km'] ?>" data-minimum="<?= (int) $l['tarif_minimum'] ?>"
                           data-kecepatan="<?= $kode === 'motor' ? 28 : 22 ?>"
                           <?= $kode === $layananDipilih ? 'checked' : '' ?>>
                    <span class="opsi-gambar"><?= ilustrasi_kendaraan($kode, 64, $kode === 'mobil' ? '#12756e' : '#e4572e') ?></span>
                    <span class="opsi-teks">
                        <strong><?= e($l['nama']) ?></strong>
                        <small><?= e($l['keterangan']) ?> · <?= (int) $l['kapasitas'] ?> penumpang</small>
                    </span>
                    <span class="opsi-harga" data-harga-layanan="<?= e($kode) ?>">mulai <?= e(format_rupiah((int) $l['tarif_minimum'])) ?></span>
                </label>
                <?php endforeach; ?>
            </fieldset>
        </div>

        <div class="panel-bagian">
            <div class="judul-penawar">
                <label for="harga_tawaran">Tawaranmu</label>
                <span>Rekomendasi <strong class="angka" id="teks-rekomendasi">–</strong></span>
            </div>
            <div class="penawar" data-penawar data-langkah="1000" data-min="5000" data-persen-min="<?= (float) (konfigurasi_aplikasi()['persen_minimum_tawaran'] ?? 70) ?>">
                <button type="button" data-ubah="-1" aria-label="Kurangi Rp1.000"><?= ikon('kurang', 20) ?></button>
                <div class="penawar-nilai">
                    <input id="harga_tawaran" name="harga_tawaran" type="text" inputmode="numeric" value="Rp0" aria-describedby="saran-harga">
                </div>
                <button type="button" data-ubah="1" aria-label="Tambah Rp1.000"><?= ikon('tambah', 20) ?></button>
            </div>
            <div class="penawar-saran" id="saran-harga">
                <span class="penawar-catatan" id="catatan-harga">Pilih rute dulu untuk melihat harga wajar.</span>
            </div>
            <div class="pilihan-cepat" id="pilihan-cepat" hidden></div>
        </div>
        </div>

        <div class="panel-kaki">
            <button class="tombol tombol-aksi tombol-besar tombol-penuh" type="submit" id="tombol-cari" disabled>Cari driver</button>
            <p><?= ikon('perisai', 14) ?> Driver bisa menerima hargamu atau menawar balik. Kamu yang memilih.</p>
        </div>
    </form>
</div>
<?php
selesai_halaman(mesin_peta() === 'google'
    ? ['tawar.js', 'peta_google.js']
    : ['tawar.js', 'gerbang.js', 'peta_init.js', 'lokasi_tersimpan.js']);
