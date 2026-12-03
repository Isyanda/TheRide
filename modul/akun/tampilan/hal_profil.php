<?php

declare(strict_types=1);

/** Halaman profil pengguna. Driver juga mengelola data kendaraan. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';

wajib_masuk();

$peran = peran_tampilan();
require_once dirname(__DIR__, 2) . '/pesanan/data/kueri_pesanan.php';
$pengguna = $_SESSION['pengguna'];
$kendaraan ??= kendaraan_aktif();
$jenisKendaraan = info_layanan($kendaraan['jenis'] ?? 'mobil')['kode'];
try {
    $riwayat = array_map(fn ($r) => $r + ['harga' => (int) ($r['harga_akhir'] ?? $r['harga_tawaran']), 'tawaran_awal' => (int) $r['harga_tawaran']],
        riwayat_pesanan((int) $pengguna['id'], $peran));
} catch (Throwable $e) {
    $riwayat = [];
}
$lokasiTersimpan = [];
if ($peran === 'penumpang') {
    require_once dirname(__DIR__, 2) . '/lokasi/data/kueri_lokasi.php';
    try { $lokasiTersimpan = daftar_lokasi_tersimpan((int) $pengguna['id']); } catch (Throwable $e) { $lokasiTersimpan = []; }
}
$verifikasi = null;
$ulasan = [];
if ($peran === 'driver') {
    require_once dirname(__DIR__, 2) . '/driver/data/kueri_driver.php';
    try {
        $verifikasi = verifikasi_driver((int) $pengguna['id']);
        $ulasan = ulasan_driver((int) $pengguna['id']);
    } catch (Throwable $e) {
        $verifikasi = null;
    }
}
$bergabung = strtotime((string) ($pengguna['bergabung'] ?? '')) ?: time();
$jumlahSelesai = count(array_filter($riwayat, fn ($r) => $r['status'] === 'selesai'));

mulai_halaman('Profil', ['peran' => $peran, 'aktif' => 'profil', 'pita' => [
    'judul' => 'Profil',
    'keterangan' => 'Kelola data diri' . ($peran === 'driver' ? ', kendaraan,' : '') . ' dan keamanan akunmu.',
]]);
?>
<div class="wadah">

    <div class="tata-profil">
        <aside class="kartu">
            <div class="identitas">
                <form class="foto-profil" method="post" action="<?= e(url('akun', 'aksi_foto')) ?>" enctype="multipart/form-data" data-foto-profil>
                    <?= input_csrf() ?>
                    <?= avatar((string) $pengguna['nama'], $pengguna['foto'] ?? null, 'avatar-besar') ?>
                    <label class="ganti-foto" title="Ganti foto profil">
                        <?= ikon('palet', 15) ?><span class="sr-only">Ganti foto profil</span>
                        <input type="file" name="foto" accept="image/jpeg,image/png" data-unggah-otomatis>
                    </label>
                    <noscript><button class="tombol tombol-kecil tombol-sekunder" type="submit">Unggah</button></noscript>
                </form>
                <h2><?= e($pengguna['nama']) ?></h2>
                <p><?= ['driver' => 'Driver', 'admin' => 'Admin'][$peran] ?? 'Penumpang' ?> sejak <?= e(tanggal_id($bergabung, false, true)) ?></p>
                <p class="kecil redup"><?= empty($pengguna['foto']) ? ($peran === 'driver' ? 'Pasang foto wajah yang jelas. Penumpang melihatnya demi keamanan.' : 'JPG/PNG, maks 2 MB.') : 'JPG/PNG, maks 2 MB.' ?>
                    <?php if (!empty($pengguna['foto'])): ?>
                    <button class="tautan-kecil" type="submit" form="hapus-foto">Hapus foto</button>
                    <?php endif; ?></p>
                <form id="hapus-foto" method="post" action="<?= e(url('akun', 'aksi_foto')) ?>" hidden><?= input_csrf() ?><input type="hidden" name="hapus" value="1"></form>
            </div>
            <?php if ($peran !== 'admin'): ?>
            <div class="identitas-angka">
                <div><strong><?= $jumlahSelesai ?></strong><span>Perjalanan</span></div>
                <?php if ($peran === 'driver'): ?>
                    <div><strong class="rating" style="justify-content:center;font-size:1.1rem"><?= ikon('bintang', 15) ?> <?= e(number_format((float) ($pengguna['rating'] ?? 0), 1, ',', '')) ?></strong><span>Rating</span></div>
                <?php else: ?>
                    <div><strong><?= e(format_rupiah(array_sum(array_map(fn ($r) => $r['status'] === 'selesai' ? $r['harga'] : 0, $riwayat)))) ?></strong><span>Total ongkos</span></div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <div class="kartu-isi" style="border-top:1px solid var(--warna-garis-lembut)">
                <ul class="daftar-ikon">
                    <li><?= ikon('surel', 16) ?><span>Email</span><strong><?= e($pengguna['email']) ?></strong></li>
                    <li><?= ikon('telepon', 16) ?><span>Nomor HP</span><strong><?= e($pengguna['no_hp']) ?></strong></li>
                    <?php if ($peran !== 'admin'): ?><li class="baris-alamat"><?= ikon('beranda', 16) ?><span>Alamat</span><strong><?= ($pengguna['alamat'] ?? '') !== '' && $pengguna['alamat'] !== null ? e($pengguna['alamat']) : '<em class="kosong">Belum diisi</em>' ?></strong></li><?php endif; ?>
                    <?php if ($peran === 'driver'): ?>
                    <li><?= ikon($jenisKendaraan, 16) ?><span><?= e(info_layanan($jenisKendaraan)['nama']) ?></span><strong><?= e($kendaraan['plat']) ?></strong></li>
                    <?php endif; ?>
                </ul>
            </div>
            <form class="kartu-kaki" method="post" action="<?= e(url('akun', 'aksi_keluar')) ?>" style="justify-content:stretch">
                <?= input_csrf() ?>
                <button class="tombol tombol-bahaya tombol-penuh" type="submit"><?= ikon('keluar', 16) ?> Keluar</button>
            </form>
        </aside>

        <div>
            <form class="kartu" method="post" action="<?= e(url('akun', 'aksi_ubah_profil')) ?>">
                <?= input_csrf() ?>
                <div class="kartu-kepala">
                    <div><h2>Data diri</h2><p><?= $peran === 'admin' ? 'Data akun admin.' : 'Nama dan kontak ini terlihat oleh ' . ($peran === 'driver' ? 'penumpang' : 'driver') . ' saat perjalanan.' ?></p></div>
                </div>
                <div class="kartu-isi">
                    <div class="isian">
                        <label for="nama">Nama lengkap</label>
                        <div class="bidang"><?= ikon('pengguna') ?><input class="masukan" id="nama" name="nama" type="text" value="<?= e($pengguna['nama']) ?>" required></div>
                    </div>
                    <div class="dua-kolom">
                        <div class="isian">
                            <label for="email">Email</label>
                            <div class="bidang"><?= ikon('surel') ?><input class="masukan" id="email" name="email" type="email" value="<?= e($pengguna['email']) ?>" required></div>
                        </div>
                        <div class="isian">
                            <label for="no_hp">Nomor HP</label>
                            <div class="bidang"><?= ikon('telepon') ?><input class="masukan" id="no_hp" name="no_hp" type="tel" inputmode="numeric" value="<?= e($pengguna['no_hp']) ?>" required></div>
                        </div>
                    </div>
                    <?php if ($peran !== 'admin'): ?>
                    <div class="isian">
                        <label for="kontak_darurat">Kontak darurat <span class="redup">(opsional)</span></label>
                        <div class="bidang"><?= ikon('telepon') ?><input class="masukan" id="kontak_darurat" name="kontak_darurat" type="tel" inputmode="numeric"
                            value="<?= e((string) ($pengguna['kontak_darurat'] ?? '')) ?>" placeholder="Nomor WhatsApp keluarga/teman"></div>
                        <small class="bantuan">Dipakai tombol "Kirim lokasi ke kontak darurat" saat perjalanan.</small>
                    </div>
                    <div class="isian" data-alamat>
                        <label for="alamat">Alamat tempat tinggal</label>
                        <div class="bidang bidang-alamat"><?= ikon('beranda') ?>
                            <input class="masukan" id="alamat" name="alamat" type="text" maxlength="255" autocomplete="off"
                                   value="<?= e((string) ($pengguna['alamat'] ?? '')) ?>" placeholder="Contoh: Jl. Raya Rungkut Madya No. 1, Gunung Anyar, Surabaya">
                            <button type="button" class="bidang-aksi" data-alamat-lokasiku title="Isi dari lokasiku sekarang" aria-label="Isi dari lokasiku sekarang"><?= ikon('lokasi-saya') ?></button>
                        </div>
                        <input type="hidden" name="alamat_lat" id="alamat_lat" value="<?= e((string) ($pengguna['alamat_lat'] ?? '')) ?>">
                        <input type="hidden" name="alamat_lng" id="alamat_lng" value="<?= e((string) ($pengguna['alamat_lng'] ?? '')) ?>">
                        <small class="bantuan" data-alamat-status><?= ($pengguna['alamat_lat'] ?? null) !== null
                            ? 'Titik rumah tersimpan. Muncul sebagai pintasan "Rumah" saat memesan.'
                            : 'Tekan ikon lokasi untuk mengisi otomatis, atau ketik alamat lengkap.' ?></small>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="kartu-kaki">
                    <button class="tombol tombol-utama" type="submit">Simpan perubahan</button>
                </div>
            </form>

            <?php if ($peran === 'penumpang'): ?>
            <section class="kartu">
                <div class="kartu-kepala">
                    <div><h2>Lokasi tersimpan</h2><p>Muncul saat kamu mengisi titik jemput atau tujuan. Tambah lewat tombol "Simpan lokasi" di halaman Pesan.</p></div>
                </div>
                <div class="kartu-isi">
                    <?php if ($lokasiTersimpan === []): ?>
                        <p class="bantuan" style="margin:0">Belum ada lokasi tersimpan. Contoh: Kantor, Kampus, Kos.</p>
                    <?php else: ?>
                    <ul class="daftar-lokasi">
                        <?php foreach ($lokasiTersimpan as $l): ?>
                        <li>
                            <span class="ikon-kotak"><?= ikon('peta', 16) ?></span>
                            <div><strong><?= e($l['nama']) ?></strong><span><?= e($l['alamat']) ?></span></div>
                            <form method="post" action="<?= e(url('lokasi', 'aksi_hapus')) ?>" onsubmit="return confirm('Hapus lokasi <?= e(addslashes($l['nama'])) ?>?')">
                                <?= input_csrf() ?>
                                <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
                                <button class="tombol tombol-hantu tombol-kecil" type="submit" aria-label="Hapus lokasi <?= e($l['nama']) ?>">Hapus</button>
                            </form>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
            </section>
            <?php endif; ?>

            <?php if ($peran === 'driver' && $verifikasi !== null):
                [$labelV, $warnaV] = label_verifikasi($verifikasi['status']);
                $dokumen = ['sim' => 'Foto SIM', 'stnk' => 'Foto STNK', 'foto_kendaraan' => 'Foto kendaraan (tampak depan, plat terlihat)', 'foto_wajah' => 'Foto wajah'];
                $bisaAjukan = $verifikasi['status'] !== 'aktif'; ?>
            <form class="kartu" id="verifikasi" method="post" action="<?= e(url('driver', 'aksi_verifikasi')) ?>" enctype="multipart/form-data">
                <?= input_csrf() ?>
                <div class="kartu-kepala">
                    <div><h2>Verifikasi akun driver</h2><p>Admin memeriksa dokumen sebelum kamu bisa menerima order.</p></div>
                    <span class="lencana lencana-<?= e($warnaV) ?>"><?= e($labelV) ?></span>
                </div>
                <?php if ($verifikasi['status'] === 'ditolak'): ?><p class="kartu-isi catatan-verifikasi merah">Ditolak: <?= e($verifikasi['alasan'] ?: '-') ?>. Ganti dokumen yang bermasalah lalu ajukan lagi.</p><?php endif; ?>
                <?php if ($verifikasi['catatan']): ?><p class="kartu-isi catatan-verifikasi"><?= e($verifikasi['catatan']) ?></p><?php endif; ?>
                <div class="kartu-isi unggah-dokumen">
                    <?php foreach ($dokumen as $kolom => $teks): ?>
                    <div class="isian dokumen">
                        <label for="dok-<?= e($kolom) ?>"><?= e($teks) ?></label>
                        <?php if (!empty($verifikasi[$kolom])): ?>
                            <a class="pratinjau-dokumen" href="<?= e(url('admin', 'dokumen', ['id' => (int) $pengguna['id'], 'jenis' => $kolom])) ?>" target="_blank" rel="noopener">
                                <img src="<?= e(url('admin', 'dokumen', ['id' => (int) $pengguna['id'], 'jenis' => $kolom])) ?>" alt="<?= e($teks) ?> tersimpan" loading="lazy"></a>
                        <?php endif; ?>
                        <?php if ($bisaAjukan): ?>
                        <input class="masukan" id="dok-<?= e($kolom) ?>" name="<?= e($kolom) ?>" type="file" accept="image/jpeg,image/png" <?= empty($verifikasi[$kolom]) ? 'required' : '' ?>>
                        <small class="bantuan"><?= empty($verifikasi[$kolom]) ? 'JPG/PNG, maks 2 MB.' : 'Sudah ada. Pilih file baru hanya kalau ingin mengganti.' ?></small>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($bisaAjukan): ?>
                <div class="kartu-kaki">
                    <span class="bantuan"><?= $verifikasi['status'] === 'menunggu' ? 'Pengajuanmu sedang diperiksa. Kamu masih bisa mengganti dokumen.' : 'Dokumen disimpan privat dan hanya dilihat admin.' ?></span>
                    <button class="tombol tombol-utama" type="submit"><?= $verifikasi['status'] === 'menunggu' ? 'Perbarui dokumen' : 'Ajukan verifikasi' ?></button>
                </div>
                <?php endif; ?>
            </form>

            <section class="kartu" id="ulasan" aria-labelledby="judul-ulasan">
                <div class="kartu-kepala">
                    <div><h2 id="judul-ulasan">Ulasan penumpang</h2><p><?= count($ulasan) ?> ulasan terbaru · rating <?= e(number_format((float) ($pengguna['rating'] ?? 5), 1, ',', '')) ?></p></div>
                </div>
                <div class="kartu-isi">
                    <?php if (!$ulasan): ?>
                        <p class="bantuan" style="margin:0">Belum ada ulasan. Ulasan muncul setelah penumpang menilai perjalananmu.</p>
                    <?php else: ?>
                    <ul class="daftar-ulasan">
                        <?php foreach ($ulasan as $u): ?>
                        <li>
                            <?= avatar((string) $u['penumpang'], $u['foto'], 'avatar-kecil avatar-netral') ?>
                            <div>
                                <div class="ulasan-kepala"><strong><?= e($u['penumpang']) ?></strong>
                                    <span class="bintang-baris" aria-label="<?= (int) $u['nilai'] ?> dari 5 bintang"><?= str_repeat('★', (int) $u['nilai']) ?><span class="redup"><?= str_repeat('★', 5 - (int) $u['nilai']) ?></span></span>
                                    <time class="redup kecil"><?= e(tanggal_id(strtotime((string) $u['tanggal']), false)) ?></time></div>
                                <p><?= $u['komentar'] ? e($u['komentar']) : '<span class="redup">Tanpa komentar.</span>' ?></p>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
            </section>
            <?php endif; ?>

            <?php if ($peran === 'driver'): ?>
            <form class="kartu" method="post" action="<?= e(url('driver', 'aksi_kendaraan')) ?>">
                <?= input_csrf() ?>
                <div class="kartu-kepala">
                    <div><h2>Kendaraan</h2><p>Pastikan sesuai STNK. Kamu hanya menerima order sesuai jenis layanan ini.</p></div>
                    <span class="ikon-kotak oranye"><?= ikon($jenisKendaraan) ?></span>
                </div>
                <div class="kartu-isi">
                    <?php if (true): // semua driver memakai mobil; kapasitas ditentukan jumlah kursi ?>
                    <input type="hidden" name="jenis" value="<?= e($jenisKendaraan) ?>">
                    <?php else: ?>
                    <fieldset class="pilihan-jenis" data-pilih-jenis>
                        <legend>Jenis layanan</legend>
                        <?php foreach (daftar_layanan() as $kode => $l): ?>
                        <label>
                            <input type="radio" name="jenis" value="<?= e($kode) ?>" <?= $jenisKendaraan === $kode ? 'checked' : '' ?>>
                            <?= ilustrasi_kendaraan($kode, 72) ?>
                            <?= e($l['nama']) ?>
                        </label>
                        <?php endforeach; ?>
                    </fieldset>
                    <?php endif; ?>
                    <div class="dua-kolom">
                        <div class="isian">
                            <label for="merek">Merek & tipe</label>
                            <div class="bidang"><?= ikon($jenisKendaraan) ?><input class="masukan" id="merek" name="merek" type="text" value="<?= e($kendaraan['merek']) ?>" placeholder="<?= $jenisKendaraan === 'motor' ? 'Honda Vario 160' : 'Toyota Avanza' ?>" required></div>
                        </div>
                        <div class="isian">
                            <label for="plat">Nomor polisi</label>
                            <div class="bidang"><?= ikon('kartu-id') ?><input class="masukan" id="plat" name="plat" type="text" value="<?= e($kendaraan['plat']) ?>" placeholder="AB 1234 XY" style="text-transform:uppercase" required></div>
                        </div>
                        <div class="isian">
                            <label for="warna">Warna</label>
                            <div class="bidang"><?= ikon('palet') ?><input class="masukan" id="warna" name="warna" type="text" value="<?= e($kendaraan['warna']) ?>" required></div>
                        </div>
                        <div class="isian khusus-mobil" <?= $jenisKendaraan === 'motor' ? 'hidden' : '' ?>>
                            <label for="kursi">Kursi penumpang</label>
                            <select class="masukan" id="kursi" name="kursi">
                                <?php foreach ([4 => '4 kursi (Mobil)', 6 => '6 kursi (Mobil XL)'] as $k => $teks): ?>
                                    <option value="<?= $k ?>" <?= ((int) $kendaraan['kursi'] >= 6 ? 6 : 4) === $k ? 'selected' : '' ?>><?= e($teks) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="bantuan">Mobil 6 kursi menerima order Mobil XL dan Mobil biasa.</small>
                        </div>
                    </div>
                </div>
                <div class="kartu-kaki">
                    <button class="tombol tombol-utama" type="submit">Simpan kendaraan</button>
                </div>
            </form>
            <?php endif; ?>

            <form class="kartu" method="post" action="<?= e(url('akun', 'aksi_ubah_profil')) ?>">
                <?= input_csrf() ?>
                <input type="hidden" name="bagian" value="sandi">
                <div class="kartu-kepala">
                    <div><h2>Kata sandi</h2><p>Gunakan minimal 8 karakter yang tidak dipakai di akun lain.</p></div>
                </div>
                <div class="kartu-isi">
                    <div class="dua-kolom">
                        <div class="isian" style="margin-bottom:0">
                            <label for="kata_sandi_lama">Kata sandi sekarang</label>
                            <div class="bidang"><?= ikon('gembok') ?><input class="masukan" id="kata_sandi_lama" name="kata_sandi_lama" type="password" autocomplete="current-password"></div>
                        </div>
                        <div class="isian" style="margin-bottom:0">
                            <label for="kata_sandi_baru">Kata sandi baru</label>
                            <div class="bidang"><?= ikon('gembok') ?><input class="masukan" id="kata_sandi_baru" name="kata_sandi_baru" type="password" autocomplete="new-password" minlength="8">
                                <button class="bidang-aksi" type="button" data-lihat-sandi="kata_sandi_baru" aria-label="Tampilkan kata sandi"><?= ikon('mata') ?></button></div>
                        </div>
                    </div>
                </div>
                <div class="kartu-kaki">
                    <button class="tombol tombol-sekunder" type="submit">Ganti kata sandi</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php
selesai_halaman(['akun.js']);
