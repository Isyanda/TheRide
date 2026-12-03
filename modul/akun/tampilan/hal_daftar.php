<?php

declare(strict_types=1);

/** Halaman registrasi pengguna (penumpang atau driver). Form dikirim ke akun/aksi_daftar. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';

if (pengguna_sudah_masuk()) {
    alihkan(url_beranda());
}

$peranLama = $_SESSION['input_lama']['peran'] ?? 'penumpang';
$sloganAkun = 'Satu akun, <em>dua cara jalan.</em>';
$teksAkun = 'Daftar sebagai penumpang untuk menawar ongkos, atau sebagai driver untuk memilih order dengan harga yang sesuai.';

mulai_halaman('Daftar');
?>
<div class="halaman-akun">
    <?php require dirname(__DIR__, 3) . '/templat/bagian_sisi_akun.php'; ?>

    <section class="akun-isi">
        <form class="akun-form" method="post" action="<?= e(url('akun', 'aksi_daftar')) ?>" novalidate>
            <?= input_csrf() ?>
            <h1>Buat akun baru</h1>
            <p>Hanya butuh satu menit. Data bisa diubah nanti di profil.</p>

            <fieldset class="pilihan-peran">
                <legend>Daftar sebagai</legend>
                <label>
                    <input type="radio" name="peran" value="penumpang" <?= $peranLama !== 'driver' ? 'checked' : '' ?>>
                    <span class="ikon-kotak"><?= ikon('pengguna') ?></span>
                    <strong>Penumpang</strong>
                    <span>Pesan mobil, tawar ongkos sendiri</span>
                </label>
                <label>
                    <input type="radio" name="peran" value="driver" <?= $peranLama === 'driver' ? 'checked' : '' ?>>
                    <span class="ikon-kotak oranye"><?= ikon('mobil') ?></span>
                    <strong>Driver</strong>
                    <span>Terima order pakai mobilmu</span>
                </label>
            </fieldset>

            <?php if (true): // semua driver memakai mobil; kapasitas ditentukan jumlah kursi ?>
            <input type="hidden" name="jenis_kendaraan" value="mobil">
            <?php else: ?>
            <fieldset class="pilihan-jenis khusus-driver" <?= $peranLama === 'driver' ? '' : 'hidden' ?>>
                <legend>Kendaraan yang kamu pakai</legend>
                <?php $jenisLama = $_SESSION['input_lama']['jenis_kendaraan'] ?? 'mobil';
                foreach (daftar_layanan() as $kode => $l): ?>
                <label>
                    <input type="radio" name="jenis_kendaraan" value="<?= e($kode) ?>" <?= $jenisLama === $kode ? 'checked' : '' ?>>
                    <?= ilustrasi_kendaraan($kode, 72) ?>
                    <?= e($l['nama']) ?>
                </label>
                <?php endforeach; ?>
            </fieldset>
            <?php endif; ?>

            <div class="isian">
                <label for="nama">Nama lengkap</label>
                <div class="bidang"><?= ikon('pengguna') ?>
                    <input class="masukan" id="nama" name="nama" type="text" autocomplete="name" placeholder="Sesuai KTP" value="<?= lama('nama') ?>" required>
                </div>
            </div>

            <div class="dua-kolom">
                <div class="isian">
                    <label for="email">Email</label>
                    <div class="bidang"><?= ikon('surel') ?>
                        <input class="masukan" id="email" name="email" type="email" autocomplete="email" placeholder="nama@email.com" value="<?= lama('email') ?>" required>
                    </div>
                </div>
                <div class="isian">
                    <label for="no_hp">Nomor HP</label>
                    <div class="bidang"><?= ikon('telepon') ?>
                        <input class="masukan" id="no_hp" name="no_hp" type="tel" inputmode="numeric" autocomplete="tel" placeholder="08xxxxxxxxxx" value="<?= lama('no_hp') ?>" required>
                    </div>
                </div>
            </div>

            <div class="dua-kolom">
                <div class="isian">
                    <label for="kata_sandi">Kata sandi</label>
                    <div class="bidang"><?= ikon('gembok') ?>
                        <input class="masukan" id="kata_sandi" name="kata_sandi" type="password" autocomplete="new-password" minlength="8" placeholder="Min. 8 karakter" required>
                        <button class="bidang-aksi" type="button" data-lihat-sandi="kata_sandi" aria-label="Tampilkan kata sandi"><?= ikon('mata') ?></button>
                    </div>
                </div>
                <div class="isian">
                    <label for="konfirmasi_sandi">Ulangi kata sandi</label>
                    <div class="bidang"><?= ikon('gembok') ?>
                        <input class="masukan" id="konfirmasi_sandi" name="konfirmasi_sandi" type="password" autocomplete="new-password" minlength="8" placeholder="Ketik ulang" required>
                    </div>
                </div>
            </div>

            <button class="tombol tombol-utama tombol-besar tombol-penuh" type="submit">Buat akun</button>

            <p class="akun-bawah">Sudah punya akun? <a href="<?= e(url('akun', 'masuk')) ?>">Masuk</a></p>
        </form>
    </section>
</div>
<?php
unset($_SESSION['input_lama']);
selesai_halaman(['akun.js']);
