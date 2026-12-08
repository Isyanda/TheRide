<?php

declare(strict_types=1);

/** Halaman login pengguna. Form dikirim ke akun/aksi_masuk. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';

if (pengguna_sudah_masuk()) {
    alihkan(pengguna_memiliki_peran('driver') ? url('driver', 'beranda') : url('pesanan', 'buat'));
}

mulai_halaman('Masuk');
?>
<div class="halaman-akun">
    <?php require dirname(__DIR__, 3) . '/templat/bagian_sisi_akun.php'; ?>

    <section class="akun-isi">
        <form class="akun-form" method="post" action="<?= e(url('akun', 'aksi_masuk')) ?>" novalidate>
            <?= input_csrf() ?>
            <h1>Selamat datang kembali</h1>
            <p>Masuk untuk memesan perjalanan atau menerima order.</p>

            <div class="isian">
                <label for="email">Email atau nomor HP</label>
                <div class="bidang">
                    <?= ikon('surel') ?>
                    <input class="masukan" id="email" name="email" type="text" autocomplete="username"
                           placeholder="nama@email.com" value="<?= lama('email') ?>" required>
                </div>
            </div>

            <div class="isian">
                <label for="kata_sandi">Kata sandi</label>
                <div class="bidang">
                    <?= ikon('gembok') ?>
                    <input class="masukan" id="kata_sandi" name="kata_sandi" type="password"
                           autocomplete="current-password" placeholder="Masukkan kata sandi" required>
                    <button class="bidang-aksi" type="button" data-lihat-sandi="kata_sandi" aria-label="Tampilkan kata sandi"><?= ikon('mata') ?></button>
                </div>
            </div>

            <div class="akun-baris">
                <label><input type="checkbox" name="ingat" value="1"> Ingat saya</label>
            </div>

            <button class="tombol tombol-utama tombol-besar tombol-penuh" type="submit">Masuk</button>

            <p class="akun-bawah">Belum punya akun? <a href="<?= e(url('akun', 'daftar')) ?>">Daftar sekarang</a></p>
            <details class="akun-uji">
                <summary>Akun contoh untuk uji coba</summary>
                <p>Kata sandi semua akun: <code>rahasia123</code></p>
                <ul>
                    <li><span>Penumpang</span><code>rina@contoh.id</code></li>
                    <li><span>Driver mobil</span><code>budi@contoh.id</code></li>
                    <li><span>Driver mobil</span><code>rizky@contoh.id</code></li>
                    <li><span>Admin</span><code>admin@contoh.id</code></li>
                </ul>
            </details>
        </form>
    </section>
</div>
<?php
unset($_SESSION['input_lama']);
selesai_halaman(['akun.js']);
